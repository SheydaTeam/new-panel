# Getting started with Sheyda Panel

Sheyda Panel lets a WordPress plugin or theme add its own settings screen to the admin menu. In this guide you’ll create a **Site bulletin** menu with one editable announcement, save it, and check that it survives a reload.

## 1. Install the framework

Use WordPress 6.0 or later with PHP 7.4–8.5. If you have the built `sheyda-panel.zip`, go to **Plugins → Add New → Upload Plugin**, choose the ZIP, click **Install Now**, and activate **Sheyda Panel**. The ZIP includes the PHP dependencies and local browser assets. Your plugin or theme adds the menu when it registers a Panel.

If you’re starting from a source checkout, run these commands from the repository root with Composer, Node.js, npm and Python 3 installed. Then upload `dist/sheyda-panel.zip` as described above.

```sh
composer --working-dir=Libs install --no-dev
npm --prefix assets/libs ci --ignore-scripts
npm --prefix assets/libs run build
python3 tools/package.py
```

## Build a Panel without writing PHP

Open [the HTML generator](tools/generator.html) from the checkout or extracted framework ZIP in your browser. It runs offline.

1. Choose **Panel**. Select a Panel, Section, or Page in **Structure** to rename it or add a child. Select a Component to choose its type, label, choices and attributes. The starter already has a **Site title** field.
2. Choose **Download plugin ZIP**. With Sheyda Panel active, upload and activate the generated ZIP through **Plugins → Add New → Upload Plugin**.
3. Open your new menu, edit a field, click **Save settings** and reload. The generated Pages use Automatic storage. Keep the Panel, Page and field IDs stable when you update the design.

Choose **Standalone Component** for a field in an existing settings screen. Download its JSON config, or open **View generated output** and copy the PHP render example into your host form. You can supply its current value in `$component['args']['value']` before rendering. Run the snippet inside the settings screen’s render callback. The host handles saving and any enhanced widget scripts.

Choose **Meta Box** to build a group of native controls for an existing post type. Download and activate its plugin, open a post of that type, and use the editor’s normal **Update** or **Save** action. The generated plugin uses the framework Form builder and saves its validated values in post metadata.

## 2. Register your first Panel in PHP

Create `wp-content/plugins/site-bulletin/site-bulletin.php` with the following contents. This small plugin owns the Panel definition. Register on WordPress `init` so translation calls such as `__()` run after the framework sets up its textdomains. This hook runs for both the settings screen and its AJAX save request.

```php
<?php
/**
 * Plugin Name: Site Bulletin
 * Description: A first settings screen built with Sheyda Panel.
 */

use Sheyda\Panel\Core\Application;
use Sheyda\Panel\Panel\Panel;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    if ( ! defined( 'SHEYDA_PANEL_FILE' ) ) {
        return;
    }

    $panel = new Panel( array(
        'name'         => 'site_bulletin',
        'page_title'   => 'Site bulletin',
        'menu_title'   => 'Site bulletin',
        'options_name' => 'site_bulletin_settings',
    ) );

    if ( is_wp_error( Application::instance()->panel_manager()->register( $panel ) ) ) {
        return;
    }

    $section = $panel->add_section( array( 'id' => 'content', 'label' => 'Content' ) );
    $page    = $section->add_page( array(
        'id'    => 'general',
        'title' => 'General',
        'type'  => 'automatic',
    ) );
    $page->add_component( 'textarea', array(
        'id'      => 'announcement',
        'label'   => 'Announcement',
        'default' => '',
    ) );
} );
```

## 3. Save and verify a setting

1. Activate **Site Bulletin** under **Plugins**. Sign in with an account that has the `manage_options` capability, such as an administrator.
2. Open **Site bulletin** in the admin menu. Under **Content → General**, enter *Welcome to the site* in **Announcement**.
3. Click **Save settings**, then reload the screen. **Announcement** should still contain *Welcome to the site*.

On an Automatic Page, the framework sanitizes, validates and saves the field. In the default language, this example stores the text in the WordPress option `site_bulletin_settings` at `['general']['announcement']`. The Section ID `content` groups Pages in the sidebar. Keep the Page and Component IDs stable when you rename their visible labels. [Panel storage and save behavior](docs/panel-engine.md#save-and-reset)

## Where to go next

- **Add a custom Component.** The reading-density example extends `AbstractComponent` directly, renders a native select, and validates its three allowed values. The guide shows how to register the type in your Panel and use it on a Page. [ReadingDensity.php](Examples/ReadingDensity.php) · [Registration walkthrough](docs/component-engine.md#register-a-custom-component)
- **Register a Panel from a theme.** The mixed theme example uses `init` to register Automatic and Custom Pages in the same Panel. Both use the shared Save button. On a Custom Page, your callbacks render the content and own loading, validation and persistence. [MixedPanel.php](Examples/MixedPanel.php)
- **Explore the API.** Open the offline developer reference in a browser for Component schemas, registration builders and runnable examples. [Developer reference](docs/index.html)
