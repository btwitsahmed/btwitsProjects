"""Collect tourist visa requirements from official pages into Scraping/data/<country>.json.

    pip install -r Scraping/requirements.txt
    python Scraping/scrape.py            all countries
    python Scraping/scrape.py sweden     only one

The website reads the saved files, so visitors never wait for an embassy's site.
When a page fails or looks wrong, the last good file is kept and the reason is printed.
"""
import json
import re
import sys
from datetime import date
from pathlib import Path

import requests
from bs4 import BeautifulSoup, NavigableString

DATA = Path(__file__).resolve().parent / "data"

# area: the part of the page to read, as a CSS selector.
# keep: optional (start, end) patterns. Only the lines from a start up to its end are kept.
SOURCES = {
    "canada": {
        "url": "https://www.canada.ca/en/immigration-refugees-citizenship/services/visit-canada/apply-visitor-visa.html",
        "area": "main",
        # The page shows each visitor a different list. See drop_other_purposes().
        "purpose": "To visit as a tourist",
        "keep": [(r"Gather your required documents", r"Check if your local"), (r"Travel documents", r"Where are you applying"), (r"Gather the rest", r"Pay your fees")],
    },
    "sweden": {
        "url": "https://www.swedenabroad.se/en/about-sweden-non-swedish-citizens/egypt/going-to-sweden/visiting-sweden/tourist-visit/",
        "area": ".article-page__body",
    },
    "thailand": {
        "url": "https://cairo.thaiembassy.org/en/page/68399-visa-application?menu=5d81bfb415e39c24dc003581",
        "area": "table",
    },
    "china": {
        "url": "https://eg.china-embassy.gov.cn/eng/ywzn/lsyw/bszn/1/201810/t20181031_7257780.htm",
        "area": "#News_Body_Txt_A",
        # The page covers 16 kinds of visa. L is the tourist one.
        "keep": [(r"Here are the documents", r"3\.\s*Qualification"), (r"L\s+Foreigners", r"M\s+Foreigners"), (r"Special Reminder", r"Important instruction")],
    },
}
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
        if tag.name == "li":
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
    blocks = read_blocks(area)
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
    result = {"url": source["url"], "checked": date.today().isoformat(), "blocks": blocks}
    DATA.mkdir(exist_ok=True)
    temporary = DATA / f"{country}.tmp"
    temporary.write_text(json.dumps(result, ensure_ascii=False, indent=1), encoding="utf-8")
    temporary.replace(DATA / f"{country}.json")
    return len(blocks)


def main():
    countries = sys.argv[1:] or list(SOURCES)
    unknown = [c for c in countries if c not in SOURCES]
    if unknown:
        sys.exit(f"Unknown: {', '.join(unknown)}. Choose from {', '.join(SOURCES)}.")
    failed = False
    for country in countries:
        try:
            print(f"{country}: saved {scrape(country)} lines")
        except ScrapeError as error:
            failed = True
            old = "kept the last good copy" if (DATA / f"{country}.json").exists() else "nothing saved yet"
            print(f"{country}: FAILED, {old}. {error}")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
