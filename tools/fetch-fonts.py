#!/usr/bin/env python3
"""下载 Google Fonts 字体到本地 assets/vendor/fonts/ 并生成 fonts.css
用法：python fetch-fonts.py
下载：Quicksand 400/500/600/700 + Noto Serif SC 400/700（woff2 分片）
"""
import re
import pathlib
import urllib.request

CSS_URL = (
    "https://fonts.loli.net/css2"
    "?family=Quicksand:wght@400;500;600;700"
    "&family=Noto+Serif+SC:wght@400;700"
    "&display=swap"
)

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")

OUT = pathlib.Path(__file__).resolve().parent.parent / "assets" / "vendor" / "fonts"
OUT.mkdir(parents=True, exist_ok=True)


def fetch(url, path):
    req = urllib.request.Request(url, headers={"User-Agent": UA, "Referer": "https://fonts.loli.net/"})
    data = urllib.request.urlopen(req, timeout=60).read()
    path.write_bytes(data)


def main():
    req = urllib.request.Request(CSS_URL, headers={"User-Agent": UA})
    css = urllib.request.urlopen(req, timeout=60).read().decode("utf-8")

    blocks = re.findall(r"@font-face\s*\{(.*?)\}", css, re.S)
    if not blocks:
        print("未解析到 @font-face，可能网络失败")
        return 1

    css_lines = []
    count = 0
    for i, b in enumerate(blocks):
        fam_m = re.search(r"font-family:\s*'([^']+)'", b)
        w_m = re.search(r"font-weight:\s*(\d+)", b)
        url_m = re.search(r"url\((https://[^)]+\.woff2)\)", b)
        range_m = re.search(r"unicode-range:\s*([^;]+);", b)
        if not (fam_m and w_m and url_m):
            continue
        fam = fam_m.group(1)
        weight = w_m.group(1)
        fname = f"{fam.replace(' ', '')}-{weight}-{i}.woff2"
        try:
            fetch(url_m.group(1), OUT / fname)
        except Exception as e:
            print(f"下载失败 {fname}: {e}")
            continue
        urange = f"unicode-range:{range_m.group(1)};" if range_m else ""
        css_lines.append(
            f"@font-face{{font-family:'{fam}';font-style:normal;font-weight:{weight};"
            f"font-display:swap;src:url('{fname}') format('woff2');{urange}}}"
        )
        count += 1

    (OUT / "fonts.css").write_text("\n".join(css_lines), encoding="utf-8")
    total = sum(f.stat().st_size for f in OUT.glob("*.woff2"))
    print(f"完成：下载 {count} 个分片，共 {total/1024/1024:.2f} MB")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
