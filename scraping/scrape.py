"""Collect tourist visa requirements from official pages into scraping/data/<country>.json.

    pip install -r scraping/requirements.txt
    python scraping/scrape.py            all sites
    python scraping/scrape.py sweden     only one

The website reads the saved files, so visitors never wait for an embassy's site.
When a page fails or looks wrong, the last good file is kept and the reason is printed.

When an official list changes, the difference is printed. The tick lists in checklists.json are written by hand, so
compare them, correct them, and then copy the printed number into "reviewed". Until then the site warns visitors.
"""
import difflib
import hashlib
import json
import re
import sys
from concurrent.futures import ThreadPoolExecutor
from datetime import date
from pathlib import Path

import requests
from bs4 import BeautifulSoup, NavigableString

HERE = Path(__file__).resolve().parent
DATA = HERE / "data"

# What to read from each site. The country pages read this file too, for the link to the official page.
#   area     the part of the page to read, as a CSS selector
#   keep     (start, end) patterns. Only the lines from a start up to its end are kept
#   purpose  canada.ca only, see drop_other_purposes()
#   lines    the page breaks its lines by hand, see join_lines()
#   step     Australia only, see read_embedded_step()
SOURCES = json.loads((HERE / "sources.json").read_text(encoding="utf-8"))
HEADINGS = ["h1", "h2", "h3", "h4", "h5", "h6"]
BLOCKS = HEADINGS + ["p", "li", "td", "th", "dt", "summary"]


class ScrapeError(Exception):
    pass


def tidy(text):
    return re.sub(r"\s+", " ", text).strip()


def read_blocks(area):
    """Turn HTML into a flat list: headings, paragraphs and list items with their depth."""
    blocks = []
    for tag in area.find_all(BLOCKS):
        # Text that belongs to a block inside this one is read when we reach that block.
        own = [s for s in tag.find_all(string=True) if type(s) is NavigableString and s.find_parent(BLOCKS) is tag]
        text = tidy("".join(own))
        if not text:
            continue
        bold = tidy("".join(s for s in own if s.find_parent(["strong", "b"])))
        # Some sites wrap each list item's text in a paragraph: <li><p>text</p></li>.
        wraps = tag.name == "p" and tag.parent.name == "li" and not tidy("".join(tag.parent.find_all(string=True, recursive=False))) and tag.parent.find(True) is tag
        if tag.name == "li" or wraps:
            depth = len([p for p in tag.parents if p.name in ("ul", "ol") and area in p.parents])
            block = {"type": "item", "depth": max(depth, 1), "text": text}
        elif tag.name in HEADINGS or tag.name == "dt" or bold == text:
            block = {"type": "heading", "text": text}
        else:
            block = {"type": "text", "text": text}
        if not blocks or blocks[-1]["text"] != text:
            blocks.append(block)
    return blocks


def drop_other_purposes(page, purpose):
    """canada.ca asks why you are visiting, then reveals the parts for that answer. Each answer lists its parts
    in data-wb-fieldflow. Remove the parts that other answers reveal and this one does not. Without this, a
    tourist would be told to bring a Seaman's Book."""
    shown, others = set(), set()
    for answer in page.select("li[data-wb-fieldflow]"):
        steps = json.loads(answer["data-wb-fieldflow"])
        steps = steps if isinstance(steps, list) else [steps]
        parts = {x.strip() for step in steps if step.get("action") == "removeClass" for x in step["source"].split(",")}
        (shown if tidy(answer.get_text()) == purpose else others).update(parts)
    if not shown:
        raise ScrapeError(f"the answer {purpose!r} is gone, so the page has probably changed")
    for selector in others - shown:
        for part in page.select(selector):
            part.decompose()


def join_lines(area):
    """The EU list was pasted from a PDF: every printed line ends in <br>, even mid-sentence, and bullets are typed
    characters. Join the broken sentences and turn the bullets into real list items."""
    lines = []
    for paragraph in area.find_all("p"):
        for line in map(tidy, paragraph.get_text().split("\n")):
            if not line:
                continue
            starts = re.match(r"\uf02d|\([a-z]\) |[0-9]+\. |[IV]+\. ", line)
            if starts or not lines or lines[-1][-1] in ".:;" or re.match(r"[0-9]+\. ", lines[-1]):
                lines.append(line)
            else:
                lines[-1] += " " + line
    blocks = []
    for line in lines:
        if line[0] == "\uf02d":
            blocks.append({"type": "item", "depth": 1, "text": line[1:].strip()})
        else:
            kind = "heading" if re.match(r"([0-9]+|[IV]+)\. ", line) else "text"
            blocks.append({"type": kind, "text": line})
    return blocks


def read_embedded_step(area, title):
    """Australia's page is built in the browser from JSON kept in a hidden field. Find one step of its guide and
    turn it back into HTML."""
    def to_html(step):
        inner = "".join(map(to_html, step.get("steps") or []))
        if not inner and not step.get("description"):
            return ""  # the site keeps some empty steps
        return f"<h3>{step['title']}</h3>{step.get('description') or ''}{inner}"

    try:
        steps = json.loads(area["value"])["applicant"]["stepGuide"]["steps"]
        step = next(s for s in steps if tidy(s["title"]) == title)
    except (KeyError, ValueError, StopIteration) as error:
        raise ScrapeError(f"the step {title!r} is gone, so the page has probably changed") from error
    return BeautifulSoup("".join(map(to_html, step["steps"])), "html.parser")


def keep_parts(blocks, parts):
    kept = []
    for start, end in parts:
        found = [i for i, b in enumerate(blocks) if re.match(start, b["text"])]
        # Prefer the heading: a table of contents can repeat its words as a list item.
        first = next((i for i in found if blocks[i]["type"] == "heading"), found[0] if found else None)
        if first is None:
            raise ScrapeError(f"the section {start!r} is gone, so the page has probably changed")
        last = next((i for i in range(first + 1, len(blocks)) if re.match(end, blocks[i]["text"])), None)
        if last is None:
            raise ScrapeError(f"the end of section {start!r} is gone, so the page has probably changed")
        kept += blocks[first:last]
    return kept


def parse(html, source):
    page = BeautifulSoup(html, "html.parser")
    if "purpose" in source:
        drop_other_purposes(page, source["purpose"])
    for hidden in page.select(".wb-inv"):  # words for screen readers only, such as "(opens in a new tab)"
        hidden.decompose()
    area = page.select_one(source["area"])
    if area is None:
        raise ScrapeError(f"nothing matches {source['area']!r}, so the page has probably changed")
    if "step" in source:
        area = read_embedded_step(area, source["step"])
    blocks = join_lines(area) if source.get("lines") else read_blocks(area)
    if "keep" in source:
        blocks = keep_parts(blocks, source["keep"])
    # A list inside a layout list starts deeper than 1. Move everything up so each list starts at 1.
    base = 1
    for i, block in enumerate(blocks):
        if block["type"] == "item":
            if i == 0 or blocks[i - 1]["type"] != "item":
                base = block["depth"]
            block["depth"] = max(1, block["depth"] - base + 1)
    text = " ".join(b["text"] for b in blocks)
    if len(text) < 300 or "passport" not in text.lower():
        raise ScrapeError("the text found does not look like visa requirements")
    return blocks


def scrape(country):
    source = SOURCES[country]
    try:
        response = requests.get(source["url"], timeout=30)
        response.raise_for_status()
    except requests.RequestException as error:
        raise ScrapeError(f"could not open the page: {error}") from error
    # Bytes, not response.text: requests guesses the wrong encoding when a site does not state one.
    blocks = parse(response.content, source)
    file = DATA / f"{country}.json"
    lines = [b["text"] for b in blocks]
    before = [b["text"] for b in json.loads(file.read_text(encoding="utf-8"))["blocks"]] if file.exists() else lines
    changes = [x for x in difflib.unified_diff(before, lines, lineterm="", n=0) if not re.match(r"---|\+\+\+|@@", x)]
    # includes/checklists.php calculates the same number.
    number = hashlib.sha256("\n".join(lines).encode()).hexdigest()
    checklist = json.loads((HERE.parent / "checklists.json").read_text(encoding="utf-8"))["lists"].get(country)
    if checklist and checklist["reviewed"] != number:
        changes.append(f'Review checklists.json, then set "reviewed" of {country} to {number}')
    result = {"url": source["url"], "checked": date.today().isoformat(), "blocks": blocks}
    DATA.mkdir(exist_ok=True)
    temporary = DATA / f"{country}.tmp"
    temporary.write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding="utf-8")
    temporary.replace(file)
    return len(blocks), changes


def main():
    countries = sys.argv[1:] or list(SOURCES)
    unknown = [c for c in countries if c not in SOURCES]
    if unknown:
        sys.exit(f"Unknown: {', '.join(unknown)}. Choose from {', '.join(SOURCES)}.")
    failed = False
    with ThreadPoolExecutor() as pool:  # all sites at once; each gets only one request
        jobs = {country: pool.submit(scrape, country) for country in countries}
    for country, job in jobs.items():
        try:
            count, changes = job.result()
            print(f"{country}: saved {count} lines")
            for change in changes:
                print(f"    {change}")
        except ScrapeError as error:
            failed = True
            old = "kept the last good copy" if (DATA / f"{country}.json").exists() else "nothing saved yet"
            print(f"{country}: FAILED, {old}. {error}")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
