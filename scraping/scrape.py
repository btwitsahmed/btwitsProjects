"""Collect tourist visa requirements from official pages into scraping/data/<country>.json.

    pip install -r scraping/requirements.txt
    python -m playwright install chromium     once, for the sites that need a browser
    python scraping/scrape.py            all sites
    python scraping/scrape.py sweden     only one

The website reads the saved files, so visitors never wait for an embassy's site.
When a page fails or looks wrong, the last good file is kept and the reason is printed.

When an official list changes, the difference is printed. The tick lists in checklists.json are written by hand, so
compare them, correct them, and then copy the printed number into "reviewed". Until then the site warns visitors.
"""
import difflib
import hashlib
import io
import json
import re
import sys
from concurrent.futures import ThreadPoolExecutor
from datetime import date
from pathlib import Path
from urllib.parse import urljoin

import pdfplumber
import requests
from bs4 import BeautifulSoup, NavigableString
from requests.adapters import HTTPAdapter
from urllib3.util.retry import Retry

HERE = Path(__file__).resolve().parent
DATA = HERE / "data"

# What to read from each site. The country pages read this file too, for the link to the official page.
#   area     the part of the page to read, as a CSS selector
#   keep     (start, end) patterns. Only the lines from a start up to its end are kept
#   purpose  canada.ca only, see drop_other_purposes()
#   lines    the page breaks its lines by hand, see join_lines()
#   step     Australia only, see read_embedded_step()
#   browser  a CSS selector. The page is empty without JavaScript, so open it in a real browser and wait for this
#   link     the list is behind a link on the page. A pattern for the link's text and address
#   pdf      the list is a PDF: "lines" for normal text, or the left edge of the second column, see read_pdf()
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


def read_pdf(content, layout):
    """A PDF has no paragraphs or lists, only words at a position. Rebuild them from the bullets and the gaps."""
    with pdfplumber.open(io.BytesIO(content)) as pdf:
        pages = [page.extract_words(y_tolerance=2, extra_attrs=["fontname"]) for page in pdf.pages]
    blocks = []

    def add(line, bullets, always_join=False):
        # Arabic is stored in the order it is drawn, so it comes out backwards.
        text = re.sub(r"[\u0600-\u06ff]+(?: +[\u0600-\u06ff]+)*", lambda m: m[0][::-1], tidy(line))
        text = re.sub(r" +([,;:.])", r"\1", text)
        depth = next((i + 1 for i, marks in enumerate(bullets) if text[:1] and text[0] in marks), 0)
        if depth:
            blocks.append({"type": "item", "depth": depth, "text": tidy(text[1:])})
        elif blocks and blocks[-1]["type"] != "heading" and (always_join or not re.search(r"[.:]$", blocks[-1]["text"])):
            blocks[-1]["text"] += " " + text  # the sentence goes on
        else:
            blocks.append({"type": "text", "text": text})

    for words in pages:
        rows = []
        for word in sorted(words, key=lambda w: w["bottom"]):
            if rows and word["bottom"] - rows[-1][0]["bottom"] < 4:
                rows[-1].append(word)
            else:
                rows.append([word])
        rows = [sorted(row, key=lambda w: w["x0"]) for row in rows]

        if layout == "lines":
            for row in rows:
                text = " ".join(w["text"] for w in row)
                numbered = re.match(r"\d+ +(.*)", text)
                if all("Bold" in w["fontname"] for w in row if not w["text"].isdigit()):
                    blocks.append({"type": "heading", "text": numbered[1] if numbered else text})
                elif numbered or (blocks and re.match(r"For [A-Z]", text)):
                    blocks.append({"type": "item", "depth": 1, "text": numbered[1] if numbered else text})
                else:
                    add(text, ["✓", "-"])
            continue

        # Two columns: labels on the left, their items on the right. Labels are separated by a gap.
        labels, right = [], []
        for row in rows:
            top = row[0]["bottom"]
            left = " ".join(w["text"] for w in row if w["x0"] < layout)
            rest = " ".join(w["text"] for w in row if w["x0"] >= layout)
            if left and labels and top - labels[-1]["last"] < 14:
                labels[-1]["text"] += " " + left
                labels[-1]["last"] = top
            elif left:
                labels.append({"text": left, "first": top, "last": top})
            if rest:
                right.append((top, rest))
        for i, label in enumerate(labels):
            # Some labels sit one line lower than the text they belong to, never higher.
            start = label["first"] - 14
            end = labels[i + 1]["first"] - 14 if i + 1 < len(labels) else float("inf")
            blocks.append({"type": "heading", "text": tidy(label["text"])})
            for top, rest in right:
                if start < top <= end:
                    add(rest, ["➢", "•"], always_join=True)
    return blocks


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


def parse(content, source):
    if "pdf" in source:
        blocks = read_pdf(content, source["pdf"])
    else:
        blocks = read_page(content, source)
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

def read_page(html, source):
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
    return join_lines(area) if source.get("lines") else read_blocks(area)


def download(url):
    """Try again after a hiccup, but not after a refusal: then the site does not want automatic visits."""
    session = requests.Session()
    session.mount("https://", HTTPAdapter(max_retries=Retry(2, backoff_factor=2, status_forcelist=[500, 502, 503, 504], raise_on_status=False)))
    try:
        response = session.get(url, timeout=30)
        check_status(response.status_code)
    except requests.RequestException as error:
        raise ScrapeError(f"could not open the page: {error}") from error
    # Bytes, not response.text: requests guesses the wrong encoding when a site does not state one.
    return response.content


def check_status(status):
    if status in (401, 403, 429):
        raise ScrapeError(f"the site refuses automatic visits (status {status}). Try it from a home connection, or check this country by hand")
    if status == 404:
        raise ScrapeError("the page is gone (status 404), so look for its new address")
    if status >= 400:
        raise ScrapeError(f"the site has a problem (status {status}), so try again later")


def open_in_browser(url, selector):
    try:
        from playwright.sync_api import Error, sync_playwright
    except ImportError as error:
        raise ScrapeError("this site needs a browser. Run: pip install playwright") from error
    try:
        with sync_playwright() as playwright:
            browser = playwright.chromium.launch()
            try:
                page = browser.new_page()
                response = page.goto(url, wait_until="domcontentloaded", timeout=30000)
                check_status(response.status)
                page.wait_for_selector(selector, state="attached", timeout=20000)
                return page.content()
            finally:
                browser.close()
    except Error as error:
        first = str(error).splitlines()[0]
        if "Executable doesn't exist" in first:
            first = "the browser is not installed. Run: python -m playwright install chromium"
        raise ScrapeError(f"the browser could not read the page: {first}") from error


def find_link(html, url, pattern):
    for link in BeautifulSoup(html, "html.parser").select("a[href]"):
        if re.search(pattern, f"{tidy(link.get_text())} {link['href']}"):
            return urljoin(url, link["href"])
    raise ScrapeError(f"the link {pattern!r} is gone, so the page has probably changed")


def scrape(country):
    source = SOURCES[country]
    url = source["url"]
    content = open_in_browser(url, source["browser"]) if "browser" in source else download(url)
    if "link" in source:
        content = download(find_link(content, url, source["link"]))
    blocks = parse(content, source)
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
