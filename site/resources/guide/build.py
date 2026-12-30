"""Prints user-guide-ar.html to user-guide-ar.pdf in the look of Baianati's documents.

Needs Chrome and `pip install pypdf`. Chrome prints the text, then a full page with the corners, logo and page number,
one for each, is laid under it: print margins cannot hold them.
"""
import pathlib
import subprocess
import sys
import tempfile

from pypdf import PdfReader, PdfWriter

HERE = pathlib.Path(__file__).resolve().parent
CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe'


def chrome(source: pathlib.Path, target: pathlib.Path, profile: str) -> None:
    subprocess.run([CHROME, '--headless', '--disable-gpu', f'--user-data-dir={profile}', '--no-pdf-header-footer',
                    '--virtual-time-budget=8000', f'--print-to-pdf={target}', source.as_uri()], check=True, capture_output=True)


def frame(number: int, count: int) -> str:
    return f'''<section>
<svg style="top:0;right:0" width="24mm" height="26mm" viewBox="0 0 130 124" preserveAspectRatio="none"><path d="M0 0H130V124C100 60 60 22 0 0Z"/></svg>
<svg style="bottom:0;left:0" width="22mm" height="23mm" viewBox="0 0 118 110" preserveAspectRatio="none"><path d="M0 0C24 48 60 88 118 110H0Z"/></svg>
<img src="{(HERE / 'baianati-logo.png').as_uri()}"><b>بياناتي | دليل المستخدم</b>
<footer><span dir="ltr">{number:02d} / {count:02d}</span><span>أزهار فلوريستا</span><span dir="ltr">baianati.com | info@baianati.com</span></footer></section>'''


with tempfile.TemporaryDirectory(ignore_cleanup_errors=True) as folder:
    tmp = pathlib.Path(folder)
    chrome(HERE / 'user-guide-ar.html', tmp / 'text.pdf', folder + '/chrome')
    text = PdfReader(tmp / 'text.pdf')
    count = len(text.pages)
    (tmp / 'frame.html').write_text('''<!DOCTYPE html><html lang="ar" dir="rtl"><meta charset="utf-8">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&display=swap">
<style>@page{size:A4;margin:0}body{margin:0;font:9pt Almarai,"Segoe UI",sans-serif;color:#8d8896}
section{position:relative;width:210mm;height:297mm;overflow:hidden;break-after:page}section:last-child{break-after:auto}
section>*{position:absolute}path{fill:#8a77b3}img{top:8mm;left:15mm;width:38mm}b{top:13mm;right:25mm;color:#8a77b3;font-size:10pt}
footer{bottom:9mm;left:15mm;right:15mm;border-top:1px solid #e4dfec;padding-top:2.5mm;display:flex;justify-content:space-between}</style>'''
                                    + ''.join(frame(n + 1, count) for n in range(count)), encoding='utf-8')
    chrome(tmp / 'frame.html', tmp / 'frame.pdf', folder + '/chrome')
    frames = PdfReader(tmp / 'frame.pdf')
    if len(frames.pages) != count:
        sys.exit('The frame has another number of pages than the text.')
    out = PdfWriter(clone_from=text)
    for page, under in zip(out.pages, frames.pages):
        page.merge_page(under, over=False)
    out.compress_identical_objects()
    out.write(HERE / 'user-guide-ar.pdf')
    print(count, 'pages')
