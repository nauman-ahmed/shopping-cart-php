#!/usr/bin/env python3
"""
Builds docs/shopping-cart-book.pdf from the chapter files in docs/book/chapters/.

Code samples are NOT copied by hand. A chapter writes
    <code-ref tag="stage-2" path="src/Kernel.php" from="public function handle" to="^    }"></code-ref>
and this script takes the real lines from `git show stage-2:src/Kernel.php`,
from the first line containing `from` to the next line containing `to`
(a value starting with ^ must match the start of the line, after the ^).
If a marker is not found, the build fails -> the book can never drift from the code.

Two Chrome passes: the first finds on which page each heading lands,
the second prints the table of contents with those page numbers.
"""
from __future__ import annotations

import html
import re
import subprocess
import sys
import textwrap
from pathlib import Path

from pygments import highlight
from pygments.formatters import HtmlFormatter
from pygments.lexers import get_lexer_by_name
from pypdf import PdfReader

BOOK = Path(__file__).resolve().parent
REPO = BOOK.parent.parent
OUT_HTML = BOOK / "build" / "book.html"
OUT_PDF = REPO / "docs" / "shopping-cart-book.pdf"
CHROME = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"

ATTR = re.compile(r'(\w+)="([^"]*)"')


def git_file(tag: str, path: str) -> list[str]:
    try:
        out = subprocess.run(["git", "show", f"{tag}:{path}"], cwd=REPO, check=True, capture_output=True, text=True).stdout
    except subprocess.CalledProcessError as e:
        sys.exit(f"git show {tag}:{path} failed: {e.stderr.strip()}")
    return out.split("\n")


def line_matches(line: str, marker: str) -> bool:
    if marker.startswith("^"):
        return line.startswith(marker[1:])
    return marker in line


def find(lines: list[str], marker: str, start: int, where: str) -> int:
    for i in range(start, len(lines)):
        if line_matches(lines[i], marker):
            return i
    sys.exit(f"Marker not found: {marker!r} in {where}")


def render_code(attrs: dict[str, str]) -> str:
    tag, path = attrs["tag"], attrs["path"]
    lines = git_file(tag, path)
    where = f"{tag}:{path}"
    first = find(lines, attrs["from"], 0, where) if "from" in attrs else 0
    if "nth" in attrs:  # skip earlier matches of `from`
        for _ in range(int(attrs["nth"]) - 1):
            first = find(lines, attrs["from"], first + 1, where)
    last = find(lines, attrs["to"], first + (0 if attrs.get("same") else 1), where) if "to" in attrs else len(lines) - 1
    while last > first and lines[last].strip() == "":
        last -= 1
    snippet = textwrap.dedent("\n".join(lines[first:last + 1]))

    lang = attrs.get("lang") or {"php": "php", "yaml": "yaml", "sql": "sql", "json": "json", "xml": "xml"}.get(path.rsplit(".", 1)[-1], "text")
    lexer = get_lexer_by_name(lang, startinline=True) if lang == "php" else get_lexer_by_name(lang)
    formatter = HtmlFormatter(linenos="inline", linenostart=first + 1, cssclass="hl", wrapcode=True)
    code = highlight(snippet, lexer, formatter)

    caption = f'<span class="tag">{tag}</span> <span class="path">{html.escape(path)}</span> <span class="lines">lines {first + 1}–{last + 1}</span>'
    note = f'<div class="code-note">{attrs["note"]}</div>' if "note" in attrs else ""
    return f'<figure class="code"><figcaption>{caption}</figcaption>{code}{note}</figure>'


def render_inline_code_blocks(text: str) -> str:
    """<pre class="php"> ... </pre> written in a chapter -> highlighted (for small made-up examples)."""
    def repl(m: re.Match) -> str:
        lang, body = m.group(1), html.unescape(m.group(2))
        body = textwrap.dedent(body).strip("\n")
        lexer = get_lexer_by_name(lang, startinline=True) if lang == "php" else get_lexer_by_name(lang)
        return f'<figure class="code small">{highlight(body, lexer, HtmlFormatter(cssclass="hl", wrapcode=True))}</figure>'

    return re.sub(r'<pre class="(php|sql|yaml|json|bash|text|diff)">(.*?)</pre>', repl, text, flags=re.S)


def slug(text: str) -> str:
    return re.sub(r"[^a-z0-9]+", "-", re.sub(r"<[^>]+>", "", text).lower()).strip("-")


def assemble(page_numbers: dict[str, int] | None) -> str:
    parts = [p.read_text() for p in sorted((BOOK / "chapters").glob("*.html"))]
    body = "\n".join(parts)
    # attributes are matched as name="value" pairs, so a ">" inside a value (e.g. "->" or a <code> note) is fine
    body = re.sub(r'<code-ref((?:\s+\w+="[^"]*")*)\s*></code-ref>', lambda m: render_code({k: html.unescape(v) for k, v in ATTR.findall(m.group(1))}), body)
    if "<code-ref" in body:
        sys.exit("Unprocessed <code-ref> left in the book: " + body[body.index("<code-ref"):][:200])
    body = render_inline_code_blocks(body)

    # give every h1/h2 an id and collect the table of contents
    toc: list[tuple[int, str, str, str]] = []
    seen: set[str] = set()

    def heading(m: re.Match) -> str:
        level, attrs, title = int(m.group(1)), m.group(2) or "", m.group(3)
        hid_match = re.search(r'id="([^"]+)"', attrs)
        hid = hid_match.group(1) if hid_match else slug(title)
        while hid in seen:
            hid += "-x"
        seen.add(hid)
        label_match = re.search(r'toc="([^"]+)"', attrs)
        if "notoc" not in attrs:
            toc.append((level, hid, title, label_match.group(1) if label_match else title))
        attrs = re.sub(r'\s*(id|toc)="[^"]+"', "", attrs)
        return f'<h{level} id="{hid}"{attrs}>{title}</h{level}>'

    body = re.sub(r"<h([12])((?:\s[^>]*)?)>(.*?)</h\1>", heading, body, flags=re.S)

    rows = []
    for level, hid, title, label in toc:
        num = page_numbers.get(hid, "") if page_numbers else "00"
        rows.append(f'<li class="toc{level}"><a href="#{hid}"><span class="t">{label}</span><span class="dots"></span><span class="n">{num}</span></a></li>')
    body = body.replace("<toc></toc>", f'<ol class="toc">{"".join(rows)}</ol>')

    css = (BOOK / "style.css").read_text() + HtmlFormatter(style="friendly").get_style_defs(".hl")
    page = f'<!doctype html><html lang="en"><head><meta charset="utf-8"><title>From Messy PHP to Strict DDD on Symfony</title><style>{css}</style></head><body>{body}</body></html>'
    return page, toc


def print_pdf() -> None:
    OUT_PDF.parent.mkdir(parents=True, exist_ok=True)
    subprocess.run([CHROME, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", "--generate-pdf-document-outline",
                    f"--print-to-pdf={OUT_PDF}", OUT_HTML.as_uri()], check=True, capture_output=True)


def norm(s: str) -> str:
    return re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", "", s))).strip().lower()


def locate_headings(toc: list[tuple[int, str, str, str]]) -> dict[str, int]:
    """Use the PDF outline (bookmarks) Chrome builds from the headings: exact page per heading."""
    reader = PdfReader(str(OUT_PDF))
    flat: list[tuple[str, int]] = []

    def walk(items) -> None:
        for item in items:
            if isinstance(item, list):
                walk(item)
            else:
                flat.append((norm(item.title).replace(' ', ''), reader.get_destination_page_number(item) + 1))  # Chrome drops spaces at line wraps

    walk(reader.outline)
    result, pos = {}, 0
    for _, hid, title, _label in toc:
        wanted = norm(title).replace(' ', '')
        for i in range(pos, len(flat)):
            if flat[i][0] == wanted:
                result[hid], pos = flat[i][1], i + 1
                break
        else:
            print(f"warning: heading not found in PDF outline: {title}")
    return result


def main() -> None:
    OUT_HTML.parent.mkdir(exist_ok=True)
    page, toc = assemble(None)
    OUT_HTML.write_text(page)
    print_pdf()
    numbers = locate_headings(toc)
    page, _ = assemble(numbers)
    OUT_HTML.write_text(page)
    print_pdf()
    print(f"{OUT_PDF}  ({len(PdfReader(str(OUT_PDF)).pages)} pages)")


if __name__ == "__main__":
    main()
