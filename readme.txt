=== Sheyda Panel ===
Tags: settings, administration, framework
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build WordPress settings panels with automatic settings pages, custom pages and reusable form components.

== Description ==

Sheyda Panel is a framework for theme and plugin developers. A client registers a panel and chooses its menu location and capability. Each panel submits its pages together. Automatic pages store settings in a site-local WordPress option. A custom page's save callback owns its data.

The framework supports PHP 7.4 through 8.5.

== Installation ==

1. Install the built sheyda-panel ZIP using Plugins > Add New > Upload Plugin.
2. Activate Sheyda Panel.
3. Open tools/generator.html in your browser to design a Panel or Meta Box and download its installable client plugin. The generator can also export one Component for use in an existing form. For PHP registrations, see Examples and docs/index.html.

== Source and licenses ==

Sheyda Team licenses its original plugin code, documentation and UI under the GNU General Public License, version 2 or any later version. See LICENSE for the terms. Bundled third-party works retain their own notices and licenses.

Local browser libraries, their exact versions, sources, build instructions and modifications are listed in assets/libs/COMPONENT-LIBRARIES.md. This includes Swapy under GPL version 3. Composer dependency versions and source references are in Libs/composer.lock. The MJ libraries and PSR Log are MIT-licensed. Their notices accompany the installed code. Geographic data attribution and license terms are in Components/Select/data/COPYRIGHT and LICENSE.

The bundled WPORM 4.6.0.0 SchemaBuilder constructor declares its optional database connection explicitly nullable for PHP 8.4 and 8.5. Composer applies this change during installation and packaging.

== Changelog ==

= 1.0.0.0 =
* Initial framework distribution.

== Building from a checkout ==

Run composer --working-dir=Libs install --no-dev, npm --prefix assets/libs ci --ignore-scripts, npm --prefix assets/libs run build, and python3 tools/package.py. The ZIP in dist contains the runtime and developer examples.
