"""Prototype dev server (Baianati).

Serves the project folder on 127.0.0.1 like `python -m http.server`, but tells the browser never to reuse a stale
copy (Cache-Control: no-cache), so every page always loads the latest menu, styles and scripts. Without it the
browser kept an old menu.html (and through it the old styles) when visitors came from the home page.

Usage: python -I prototype/tools/serve.py [port]   (run from the project folder; default port 8765)
"""
import functools
import http.server
import os
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))


class NoCacheHandler(http.server.SimpleHTTPRequestHandler):
    # HTTP/1.1 keep-alive: with HTTP/1.0 the server closed the socket after each file, and on this Windows machine
    # the browser pane then often saw larger files (data.js, JPEGs) cut off with ERR_CONNECTION_RESET.
    protocol_version = "HTTP/1.1"
    extensions_map = {
        **http.server.SimpleHTTPRequestHandler.extensions_map,
        ".webp": "image/webp", ".jpg": "image/jpeg", ".jpeg": "image/jpeg", ".png": "image/png",
        ".js": "text/javascript", ".css": "text/css", ".json": "application/json", ".svg": "image/svg+xml",
        ".mp4": "video/mp4",
    }

    def end_headers(self):
        self.send_header("Cache-Control", "no-cache, must-revalidate")
        super().end_headers()


def main():
    port = int(sys.argv[1]) if len(sys.argv) > 1 else 8765
    handler = functools.partial(NoCacheHandler, directory=ROOT)
    server = http.server.ThreadingHTTPServer(("127.0.0.1", port), handler)
    print(f"Serving {ROOT} at http://127.0.0.1:{port}/prototype/index.html", flush=True)
    server.serve_forever()


if __name__ == "__main__":
    main()
