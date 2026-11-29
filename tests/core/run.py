"""Run Core, Component and Panel acceptance against a private WordPress install and socket-only MariaDB."""
import argparse
import getpass
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import time
import zipfile


HERE = Path(__file__).resolve().parent
PROJECT = HERE.parent.parent


def provision_site(site, core, socket):
    # WordPress checks the root index file's permissions during plugin installation.
    site.mkdir()
    (site / "index.php").write_text("<?php\n")
    # Copy the two bootstrap files because wp-load.php derives ABSPATH from __DIR__.
    for name in ("wp-load.php", "wp-settings.php"):
        shutil.copyfile(core / name, site / name)
    # Native HTTP entry points use __DIR__ to find wp-load.php. Their physical
    # paths must belong to the disposable site as well as their URLs.
    for name in ("wp-admin", "wp-includes"):
        shutil.copytree(core / name, site / name)
    content = site / "wp-content"
    plugins = content / "plugins"
    theme = content / "themes" / "core-client"
    plugins.mkdir(parents=True)
    theme.mkdir(parents=True)
    (plugins / "sheyda-panel").symlink_to(PROJECT, target_is_directory=True)
    # A theme or plugin can bundle an incomplete copy before the installed plugin loads.
    incomplete = plugins / "incomplete-copy"
    (incomplete / "Core").mkdir(parents=True)
    shutil.copyfile(PROJECT / "Init.php", incomplete / "Init.php")
    shutil.copyfile(PROJECT / "Core" / "Loader.php", incomplete / "Core" / "Loader.php")
    mu = content / "mu-plugins"
    mu.mkdir()
    (mu / "early-copy.php").write_text(r"""<?php
if ( 'first' === getenv( 'SHEYDA_PANEL_TEST_STAGE' ) ) {
    include WP_PLUGIN_DIR . '/incomplete-copy/Init.php';
    include WP_PLUGIN_DIR . '/incomplete-copy/Init.php';
    $GLOBALS['sheyda_panel_test_incomplete'] = ! defined( 'SHEYDA_PANEL_FILE' )
        && 10 === has_action( 'admin_notices', array( \Sheyda\Panel\Core\Loader::class, 'missing_dependencies' ) );
}
""")
    (plugins / "core-client.php").write_text("""<?php
/* Plugin Name: Phase One Plugin Client */
add_action( 'plugins_loaded', static function () {
    $app = \\Sheyda\\Panel\\Core\\Application::instance();
    $app->init();
    $app->panel_manager()->register( new \\Sheyda\\Panel\\Panel\\Panel( array( 'name' => 'Plugin_A', 'page_title' => 'First client' ) ) );
} );
""")
    (theme / "style.css").write_text("/*\nTheme Name: Core Test Client\n*/\n")
    (theme / "index.php").write_text("<?php\n")
    (theme / "functions.php").write_text("""<?php
add_action( 'after_setup_theme', static function () {
    $manager = \\Sheyda\\Panel\\Core\\Application::instance()->panel_manager();
    $manager->register( new \\Sheyda\\Panel\\Panel\\Panel( array( 'name' => 'Theme_A' ) ) );
    if ( in_array( getenv( 'SHEYDA_PANEL_TEST_STAGE' ), array( 'first', 'repeat', 'recurrence' ), true ) ) {
        $GLOBALS['sheyda_panel_test_conflict'] = $manager->register( new \\Sheyda\\Panel\\Panel\\Panel( array( 'name' => 'Plugin_A', 'page_title' => '<b>Second client</b>' ) ) );
    }
} );
""")
    (site / "wp-config.php").write_text(f"""<?php
define( 'DB_NAME', 'phase_one' );
define( 'DB_USER', 'root' );
define( 'DB_PASSWORD', '' );
define( 'DB_HOST', 'localhost:{socket}' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'DISABLE_WP_CRON', true );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
define( 'WP_DEBUG', true );
define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEFAULT_THEME', 'core-client' );
define( 'SHEYDA_PANEL_TEST_SITE', true );
$table_prefix = 'fixture_';
require ABSPATH . 'wp-settings.php';
""")


def run(args):
    core = args.wordpress.resolve(strict=True)
    with tempfile.TemporaryDirectory(prefix="sheyda-core-") as directory:
        tmp = Path(directory)
        database = tmp / "data"
        socket = tmp / "mariadb.sock"
        client = ["mariadb", "--no-defaults", "--protocol=socket", f"--socket={socket}", "-uroot"]
        subprocess.run(["mariadb-install-db", "--no-defaults", f"--datadir={database}", f"--tmpdir={tmp}",
                        "--auth-root-authentication-method=normal", "--skip-test-db"],
                       check=True, stdout=subprocess.DEVNULL)
        error_log = tmp / "mariadb.log"
        daemon = subprocess.Popen(["mariadbd", "--no-defaults", f"--user={getpass.getuser()}",
                                   f"--datadir={database}", f"--tmpdir={tmp}", f"--socket={socket}", "--skip-networking",
                                   f"--pid-file={tmp / 'mariadb.pid'}", f"--log-error={error_log}"])
        try:
            for _ in range(150):
                if daemon.poll() is not None:
                    raise RuntimeError(error_log.read_text())
                if socket.exists() and subprocess.run(client + ["-e", "SELECT 1"], capture_output=True).returncode == 0:
                    break
                time.sleep(0.1)
            else:
                raise RuntimeError("Private database startup timed out")
            subprocess.run(client + ["-e", "CREATE DATABASE phase_one"], check=True)
            site = tmp / "wordpress"
            provision_site(site, core, socket)
            if args.package:
                package_site = tmp / "package-site"
                provision_site(package_site, core, socket)
                config = package_site / "wp-config.php"
                config.write_text(config.read_text().replace("fixture_", "package_"))
                (package_site / "wp-content/plugins/sheyda-panel").unlink()
                (package_site / "wp-content/themes/core-client/functions.php").write_text("<?php\n")
                older = tmp / "previous.zip"
                with zipfile.ZipFile(older, "w") as fixture:
                    fixture.writestr("sheyda-panel/Init.php",
                                     "<?php\n/*\nPlugin Name: Sheyda Panel\nVersion: 0.9.0\n*/\n"
                                     "define('SHEYDA_PACKAGE_FIXTURE', true);")
                for step in ("install", "deactivate", "baseline", "upgrade", "verify"):
                    subprocess.run([args.php, str(HERE.parent / "release/lifecycle.php"), str(package_site),
                                    step, str(args.package.resolve(strict=True)), str(older)], check=True)
                runtime = site / "wp-content/plugins/sheyda-panel"
                runtime.unlink()
                shutil.copytree(package_site / "wp-content/plugins/sheyda-panel", runtime)
            for stage in ("install", "first", "repeat", "resolved", "recurrence"):
                env = dict(os.environ, SHEYDA_PANEL_TEST_STAGE=stage)
                subprocess.run([args.php, str(HERE / "acceptance.php"), str(site)],
                               env=env, check=True)
            subprocess.run([args.php, str(HERE.parent / "components" / "acceptance.php"), str(site)], check=True)
            subprocess.run([args.php, str(HERE.parent / "components" / "frontend.php"), str(site)], check=True)
            with (site / "wp-content/themes/core-client/functions.php").open("a") as theme:
                theme.write("require_once WP_PLUGIN_DIR . '/sheyda-panel/Examples/MixedPanel.php';\n")
            shutil.copyfile(HERE.parent / "panel" / "client.php", site / "wp-content/mu-plugins/panel-client.php")
            subprocess.run([args.php, str(HERE.parent / "panel" / "acceptance.php"), str(site)], check=True)
            subprocess.run([args.php, str(HERE.parent / "features" / "acceptance.php"), str(site)], check=True)
            with (site / "wp-content/plugins/core-client.php").open("a") as client:
                for example in ("PluginPanel", "PostCredit"):
                    client.write(f"require_once WP_PLUGIN_DIR . '/sheyda-panel/Examples/{example}.php';\n")
            shutil.copyfile(HERE / "translation-timing.php", site / "wp-content/mu-plugins/translation-timing.php")
            for flags in ([], ["debug-off"]):
                subprocess.run([args.php, str(HERE.parent / "extensibility" / "acceptance.php"), str(site), *flags],
                               check=True)
            if args.browser:
                sys.dont_write_bytecode = True
                sys.path.insert(0, str(HERE.parent / "panel"))
                from panel_http import package_runtime, run_panel_browser
                if not args.package:
                    package_runtime(site)
                sys.path.insert(0, str(HERE.parent / "components"))
                from browser import browser_test
                browser_test(site, args.php, args.browser, tmp / "browser-profile")
                run_panel_browser(site, args.php, args.browser, tmp / "panel-profile")
            features = HERE.parent / "features"
            if args.polylang:
                with zipfile.ZipFile(args.polylang) as archive:
                    archive.extractall(site / "wp-content/plugins")
                for step in ("activate", "verify"):
                    subprocess.run([args.php, str(features / "polylang-live.php"), str(site), step], check=True)
            subprocess.run([args.php, str(features / "network.php"), str(site), "install"], check=True)
            config = site / "wp-config.php"
            constants = """define( 'MULTISITE', true );
define( 'SUBDOMAIN_INSTALL', false );
define( 'DOMAIN_CURRENT_SITE', 'example.test' );
define( 'PATH_CURRENT_SITE', '/' );
define( 'SITE_ID_CURRENT_SITE', 1 );
define( 'BLOG_ID_CURRENT_SITE', 1 );
"""
            config.write_text(config.read_text().replace("require ABSPATH", constants + "require ABSPATH"))
            subprocess.run([args.php, str(features / "network.php"), str(site), "verify"], check=True)
        finally:
            daemon.terminate()
            daemon.wait(timeout=30)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--wordpress", type=Path, default=PROJECT.parents[2],
                        help="WordPress core directory (only read wp-admin, wp-includes and bootstrap files)")
    parser.add_argument("--php", default="php", help="PHP CLI with mysqli")
    parser.add_argument("--package", type=Path, help="Exercise install, activation, deactivation and ZIP upgrade")
    parser.add_argument("--browser", help="Chrome executable for the Component DOM and WordPress editor suite")
    parser.add_argument("--polylang", type=Path, help="Optional official Polylang release zip for live provider checks")
    run(parser.parse_args())
