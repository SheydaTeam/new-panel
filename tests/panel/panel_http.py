"""Exercise native WordPress admin and admin-ajax on a disposable loopback site."""
from pathlib import Path
import json
import socket
import subprocess
import sys
import time
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import Request, urlopen

HERE = Path(__file__).resolve().parent


def package_runtime(site):
    # Expose only a packaged runtime, never workspace or Git files through HTTP.
    plugin = site / "wp-content/plugins/sheyda-panel"
    source = plugin.resolve()
    plugin.unlink()
    from tempfile import TemporaryDirectory
    from zipfile import ZipFile
    import sys
    with TemporaryDirectory() as temp:
        archive = Path(temp) / "sheyda-panel.zip"
        subprocess.run([sys.executable, str(source / "tools/package.py"), str(archive)], check=True)
        with ZipFile(archive) as package:
            package.extractall(plugin.parent)
    assert (site / "wp-admin/admin-ajax.php").resolve().parent.parent == site


def run_panel_browser(site, php, executable, profile):
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", 0))
        address = "127.0.0.1:" + str(probe.getsockname()[1])
    origin = "http://" + address

    def session(user=None):
        args = [php, str(HERE / "session.php"), str(site), origin]
        if user:
            args.append(user)
        return subprocess.check_output(args)

    session()
    admin = json.loads(session("administrator"))
    subscriber = json.loads(session("subscriber"))
    with subprocess.Popen([php, "-S", address, "-t", str(site)],
                          stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as server:
        try:
            for _ in range(80):
                try:
                    with socket.create_connection(("127.0.0.1", int(address.split(":")[1])), timeout=0.5):
                        break
                except OSError:
                    time.sleep(0.05)

            def post(user, fields, status):
                payload = {"action": "sheyda_panel_save", "nonce": user["nonce"],
                           "sheyda_panel_complete": "1", "sheyda_panel_submission[panel]": "Mixed",
                           "sheyda_panel_submission[pages][about][__page_present]": "1"}
                payload.update(fields)
                cookie = "; ".join(k + "=" + v for k, v in user["cookies"].items())
                request = Request(origin + "/wp-admin/admin-ajax.php", data=urlencode(payload).encode(),
                                  headers={"Cookie": cookie})
                try:
                    response = urlopen(request, timeout=15)
                except HTTPError as error:
                    response = error
                with response:
                    data = response.read()
                    assert response.status == status, (response.status, status, data[:120])
                    return json.loads(data)
            assert not post(admin, {"nonce": "invalid"}, 403)["success"]
            assert not post(subscriber, {}, 403)["success"]
            assert not post(admin, {"sheyda_panel_complete": "0"}, 400)["success"]
            assert not post(admin, {"sheyda_panel_submission[pages][forged][__page_present]": "1"}, 400)["success"]
            assert not post(subscriber, {"action": "sheyda_panel_reset", "sheyda_panel_reset[scope]": "panel"}, 403)["success"]
            assert post(admin, {}, 200)["data"]["pages"]["about"]["status"] == "skipped"
            assert post(admin, {"action": "sheyda_panel_reset", "sheyda_panel_reset[scope]": "page",
                                "sheyda_panel_reset[page_id]": "details"}, 200)["success"]
            client_action = {"action": "sheyda_dismiss_notice", "nonce": admin["notice_nonce"]}
            assert not post(admin, client_action, 200)["success"]
            assert post(admin, dict(client_action, id="17"), 200)["data"]["dismissed"] == 17
            for operation in ("export", "import_preview", "import_apply"):
                assert not post(subscriber, {"action": "sheyda_panel_" + operation}, 403)["success"]
                assert not post(admin, {"action": "sheyda_panel_" + operation, "nonce": "invalid"}, 403)["success"]
            print("Panel HTTP: 15 authenticated AJAX checks passed", flush=True)
            profile = Path(profile)
            profile.mkdir(parents=True, exist_ok=True)
            chrome_log = Path(str(profile) + ".log")
            with open(chrome_log, "wb") as log:
                try:
                    with subprocess.Popen([executable, "--headless", "--no-sandbox", "--no-first-run",
                                           "--no-default-browser-check", "--disable-gpu", "--disable-dev-shm-usage",
                                           "--disable-background-networking", "--disable-extensions",
                                           "--remote-debugging-address=127.0.0.1", "--remote-debugging-port=0",
                                           "--user-data-dir=" + str(profile), "about:blank"],
                                          stdout=subprocess.DEVNULL, stderr=log) as chrome:
                        try:
                            subprocess.run(["node", str(HERE / "browser.mjs"), str(profile), origin],
                                           input=json.dumps(admin["cookies"]), text=True, check=True, timeout=70)
                            docs = HERE.parent.parent / "docs/index.html"
                            output = profile.parent / "generated-registration.php"
                            subprocess.run(["node", str(HERE.parent / "extensibility/builders.mjs"), str(profile),
                                            docs.as_uri(), str(output)], check=True, timeout=45)
                            subprocess.run([php, str(HERE.parent / "extensibility/snippets.php"), str(site), str(output)], check=True)
                            downloads = profile.parent / "generator-downloads"
                            downloads.mkdir()
                            generator = site / "wp-content/plugins/sheyda-panel/tools/generator.html"
                            subprocess.run(["node", str(HERE.parent / "extensibility/generator.mjs"), str(profile),
                                            generator.as_uri(), str(downloads)], check=True, timeout=45)
                            for stage in ("install", "verify"):
                                subprocess.run([php, str(HERE.parent / "extensibility/generator.php"),
                                                str(site), str(downloads), stage], check=True)
                        finally:
                            chrome.terminate()
                except (subprocess.CalledProcessError, subprocess.TimeoutExpired):
                    print(chrome_log.read_text(errors="replace"), file=sys.stderr)
                    raise
        finally:
            server.terminate()
