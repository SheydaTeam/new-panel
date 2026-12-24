"""Serve the disposable static fixture on loopback and inspect Chrome's test result."""
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from threading import Thread
from urllib.parse import urlsplit
import shutil
import subprocess
import sys

class QuietHandler(SimpleHTTPRequestHandler):
    def send_head(self):
        # This server only returns the generated document, its driver and static media.
        path = urlsplit(self.path).path
        filename = Path(self.translate_path(path)).resolve()
        if (not filename.is_relative_to(Path(self.directory).resolve())
                or not filename.is_file()
                or (path not in ("/fixture.html", "/fixture.js") and
                    filename.suffix.lower() not in {".js", ".css", ".png", ".jpg", ".gif", ".svg", ".woff", ".woff2", ".ttf", ".ico"})):
            self.send_error(404)
            return None
        return super().send_head()

    def log_message(self, *args):
        pass

def browser_test(site, php, executable, profile):
    subprocess.run([php, str(Path(__file__).with_name('browser.php')), str(site)], check=True)
    shutil.copyfile(Path(__file__).with_name("browser.js"), site / "fixture.js")
    Path(profile).mkdir(parents=True, exist_ok=True)
    chrome_log = Path(str(profile) + '.log')
    with ThreadingHTTPServer(('127.0.0.1', 0), partial(QuietHandler, directory=str(site))) as server:
        thread = Thread(target=server.serve_forever, daemon=True)
        thread.start()
        try:
            with open(chrome_log, 'wb') as log:
                try:
                    with subprocess.Popen([executable, '--headless', '--no-sandbox', '--no-first-run',
                                           '--no-default-browser-check', '--disable-gpu', '--disable-dev-shm-usage',
                                           '--disable-background-networking', '--disable-extensions',
                                           '--remote-debugging-address=127.0.0.1', '--remote-debugging-port=0',
                                           '--user-data-dir=' + str(profile), 'about:blank'],
                                          stdout=subprocess.DEVNULL, stderr=log) as chrome:
                        try:
                            subprocess.run(['node', str(Path(__file__).with_name('chrome.mjs')), str(profile),
                                            'http://127.0.0.1:' + str(server.server_port) + '/fixture.html'],
                                           check=True, timeout=60)
                        finally:
                            chrome.terminate()
                except (subprocess.CalledProcessError, subprocess.TimeoutExpired):
                    print(chrome_log.read_text(errors='replace'), file=sys.stderr)
                    raise
        finally:
            server.shutdown()
            thread.join()
