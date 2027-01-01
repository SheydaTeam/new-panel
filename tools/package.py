"""Build the WordPress.org distribution from locked PHP and browser dependencies."""
import argparse
import json
import os
import shutil
import subprocess
from pathlib import Path
import re
import tempfile
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
SLUG = "sheyda-panel"


def distribution():
    files = set()

    def add(name):
        file = ROOT / name
        if not file.is_file() or file.is_symlink():
            raise ValueError(f"Missing distribution file: {name}")
        files.add(file.relative_to(ROOT))

    def tree(name, predicate):
        for file in (ROOT / name).rglob("*"):
            if file.is_file() and predicate(file.relative_to(ROOT / name)):
                add(file.relative_to(ROOT))

    for name in ("Init.php", "Includes.php", "Utils.php", "AJAX.php",
                 "LICENSE", "readme.txt", "TDD.md", "Libs/composer.json", "Libs/composer.lock",
                 "Libs/WpormCompatibility.php"):
        add(name)
    for name in ("Core", "Components", "Panel", "Form", "Debug", "Utils", "Templates", "Examples"):
        tree(name, lambda path: path.suffix == ".php")
    tree("Components/Select/data", lambda path: path.suffix == ".json" or path.name in {"LICENSE", "COPYRIGHT"})
    tree("docs", lambda path: len(path.parts) == 1 and path.suffix in {".html", ".js", ".css", ".md"})
    for name in ("generator.html", "generator.css", "generator.js", "generator-source.js",
                 "component-catalog.js", "registration.js", "condition-editor.js", "date-calendar.js", "generator-help.js",
                 "icon-picker.js", "icon-picker.css"):
        add("tools/" + name)
    tree("assets/icons", lambda path: len(path.parts) == 1 and path.suffix == ".svg")
    for name in ("css", "scss", "js/backend"):
        tree("assets/" + name, lambda path: path.suffix in {".scss", ".js", ".css", ".map"})
    for extension in ("eot", "woff2", "woff", "ttf", "svg"):
        add("assets/fonts/icon/iconly." + extension)
    for name in ("package.json", "package-lock.json", "build.mjs", "COMPONENT-LIBRARIES.md",
                 "licenses/persian-datepicker.txt"):
        add("assets/libs/" + name)
    add("Libs/vendor/autoload.php")
    tree("Libs/vendor/composer", lambda path: path.suffix in {".json", ".php"} or path.name == "LICENSE")
    for dependency in json.loads((ROOT / "Libs/composer.lock").read_text())["packages"]:
        name = "Libs/vendor/" + dependency["name"]
        add(name + "/LICENSE")
        tree(name, lambda path: not any(p.lower() in {"example", "examples", "tests", "test", "graphify-out"}
                                        or p.startswith(".") for p in path.parts)
             and (path.suffix in {".php", ".mo", ".po", ".pot"} or path.name == "composer.json"))
    return sorted(files)


def build(output):
    output = output.resolve()
    output.parent.mkdir(parents=True, exist_ok=True)
    with tempfile.TemporaryDirectory(dir=output.parent) as directory:
        archive = Path(directory) / output.name
        with tempfile.TemporaryDirectory(prefix="sheyda-package-") as staging:
            stage = Path(staging)
            for file in distribution():
                destination = stage / file
                destination.parent.mkdir(parents=True, exist_ok=True)
                shutil.copyfile(ROOT / file, destination)
            version = re.search(r'^ \* Version: (.+)$', (stage / "Init.php").read_text(), re.M)[1]
            subprocess.run(["composer", "--working-dir=" + str(stage / "Libs"), "dump-autoload",
                            "--no-dev", "--no-plugins", "--quiet"], check=True,
                           env=dict(os.environ, COMPOSER_ROOT_VERSION=version, COMPOSER_DISABLE_NETWORK="1"))
            # Build from the lockfile installation. Include every required bundle, mode, theme and license.
            subprocess.run(["node", str(ROOT / "assets/libs/build.mjs"), str(stage / "assets/libs")], check=True)
            verification = """$loader = require $argv[1]; foreach ($loader->getClassMap() as $file) {
                if (!is_file($file)) { fwrite(STDERR, "Missing Composer class file\n"); exit(1); }
            }"""
            subprocess.run(["php", "-r", verification, str(stage / "Libs/vendor/autoload.php")], check=True)
            with ZipFile(archive, "w") as zipfile:
                for file in sorted(f for f in stage.rglob("*") if f.is_file()):
                    info = ZipInfo(f"{SLUG}/{file.relative_to(stage).as_posix()}")
                    info.create_system = 3
                    info.external_attr = 0o100644 << 16
                    info.compress_type = ZIP_DEFLATED
                    zipfile.writestr(info, file.read_bytes())
        with ZipFile(archive) as zipfile:
            if zipfile.testzip():
                raise ValueError("Corrupt plugin archive")
            version = re.search(r'^ \* Version: (.+)$', zipfile.read(f"{SLUG}/Init.php").decode(), re.M)[1]
            if f"Stable tag: {version}\n" not in zipfile.read(f"{SLUG}/readme.txt").decode():
                raise ValueError("Mismatched release versions")
            print(f"{len(zipfile.namelist())} files; version {version}; {output}")
        archive.replace(output)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("output", nargs="?", type=Path, default=ROOT / "dist/sheyda-panel.zip")
    build(parser.parse_args().output)
