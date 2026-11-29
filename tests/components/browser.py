"""Serve the disposable static fixture on loopback and inspect Chrome's test result."""
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from threading import Thread
import subprocess

class QuietHandler(SimpleHTTPRequestHandler):
    def log_message(self, *args):
        pass

def browser_test(site, php, executable, profile):
    subprocess.run([php, str(Path(__file__).with_name('browser.php')), str(site)], check=True)
    with ThreadingHTTPServer(('127.0.0.1', 0), partial(QuietHandler, directory=str(site))) as server:
        thread = Thread(target=server.serve_forever, daemon=True)
        thread.start()
        try:
            with subprocess.Popen([executable, '--headless', '--disable-gpu', '--disable-dev-shm-usage',
                                   '--disable-background-networking', '--disable-extensions',
                                   '--remote-debugging-address=127.0.0.1', '--remote-debugging-port=0',
                                   '--user-data-dir=' + str(profile), 'about:blank'],
                                  stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as chrome:
                try:
                    subprocess.run(['node', str(Path(__file__).with_name('chrome.mjs')), str(profile),
                                    'http://127.0.0.1:' + str(server.server_port) + '/fixture.html'],
                                   check=True, timeout=40)
                finally:
                    chrome.terminate()
        finally:
            server.shutdown()
            thread.join()
