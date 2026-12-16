=== DangoPanel — Settings Framework ===
Contributors: dangoweb
Tags: settings, options, framework, admin panel, options page, custom fields, repeater, rtl, jalali
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A multi-instance settings framework for WordPress with 26 field types, full RTL support, and a built-in Jalali calendar.

== Description ==

DangoPanel is a developer-facing settings framework that lets you build rich, native WordPress admin panels without writing HTML or JavaScript by hand. It ships with 26 field types, conditional logic, repeaters, a Jalali date picker, dark mode, and full RTL support — all in a single, lightweight plugin.

The plugin includes a complete live demo page (menu **DangoPanel**) that renders every field type and conditional operator. Use it as living documentation and as a regression test when updating.

**Who is this for?**

DangoPanel is built for developers building one or more WordPress plugins or themes. Instead of reimplementing a settings page for every project, you ship the framework once and reuse it everywhere.

**What you get**

* **26 field types** — text, textarea, URL, number, password, WYSIWYG editor, code editor, switch, select, checkbox, radio, color picker, icon picker, image, gallery, range, date (Gregorian + Jalali), time, repeater, nested repeater, multiselect, heading, info box, button, banner, raw HTML, system info.
* **Multi-instance** — several independent panels can run on the same WordPress install without conflicting. Each instance has its own `optionName`, `pageSlug`, and field configuration.
* **Conditional logic** — show or hide fields based on other field values, with support for `==`, `!=`, `>`, `<`, `>=`, `<=`, `contains`, `in`, `not_in`, `empty`, `not_empty`, and `AND`/`OR` combinations. Evaluated on both the client and the server.
* **Repeater fields** — repeatable groups of fields with drag-and-drop sorting, live titles, and nested repeaters.
* **Jalali date picker** — built in, no extra plugin required. Works alongside the native Gregorian picker.
* **Dark mode and RTL** — every field is designed for right-to-left layouts, and a dark mode toggle is available in the header.
* **Import / export / reset** — save and restore settings as JSON, with filter hooks for customizing the payload (`dwco_export_data`, `dwco_import_data`).
* **Developer API** — read and write options anywhere with dot-notation access via `DWCOPanel::get()`, `DWCOPanel::set()`, and friends.
* **Auto-installable** — host plugins can bundle the auto-installer class to download, install, and activate DangoPanel on activation, with no manual steps.
* **All assets local** — no CDN calls, no external tracking, no third-party requests.

**Works alongside your own plugins**

DangoPanel can be used in three ways:

1. **As a standalone plugin.** Install it like any other plugin and open the **DangoPanel** menu to see the live demo.
2. **As a library for a host plugin.** Ship the framework inside your plugin and instantiate `DWCOSettingsSetup` with your own configuration directory.
3. **As a hybrid.** Install DangoPanel as a plugin, then have your host plugin reference it via `DWCOPanel::ensureFramework()`. The host plugin gets the framework and the demo page automatically steps aside.

Multiple host plugins can use the same installed DangoPanel instance simultaneously.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/dango-panel/` directory, or install the plugin through the **Plugins → Add New** screen directly.
2. Activate the plugin through the **Plugins** screen.
3. Open the **DangoPanel** menu in the admin to see the live demo of every field type.
4. To use DangoPanel in your own plugin or theme, instantiate `DWCOSettingsSetup` with your own `baseDir`, `optionName`, and `pageSlug`. See the **For developers** section below for an example.

== Frequently Asked Questions ==

= Can two of my plugins use DangoPanel at the same time? =

Yes. Each `DWCOSettingsSetup` instance has its own `optionName` and `pageSlug`, so multiple host plugins can share the same framework without conflicts. Since 1.0.0 each instance caches its own field configuration.

= Does uninstalling DangoPanel delete my plugin's settings? =

No. Uninstalling the framework only removes DangoPanel's own metadata and the demo option. Host plugin options are preserved, because those plugins may still be active and depend on their data.

= Does the date field support the Jalali calendar? =

Yes. The Jalali calendar is built in and needs no extra plugin. Every date field can choose between `gregorian` and `jalali` via the `calendar` argument.

= Does DangoPanel work in RTL languages? =

Yes. Every field, layout, and interaction is designed for right-to-left. The admin panel automatically adapts to the WordPress site direction.

= Is the plugin translation-ready? =

Yes. All user-facing strings use the `dwco-framework` text domain, and translation files are loaded from the `languages/` directory.

= Where is the developer documentation? =

The bundled `options.php` is a complete reference configuration that exercises every field type and conditional operator. The **For developers** section below shows the minimal setup for a host plugin.

== Screenshots ==

1. The live demo page, showing the sidebar navigation and a basic text field.
2. A repeater field with drag-and-drop sorting and live titles.
3. The Jalali date picker.
4. The conditional logic demo, showing fields appearing and disappearing in real time.
5. Dark mode with an accent color override.

== For developers ==

= Minimal host plugin setup =

    require_once __DIR__ . '/class-dwco-panel-installer.php';
    DWCOPanelInstaller::bootstrap();

    add_action('init', function () {
        if (!class_exists('DWCOSettingsSetup')) {
            return;
        }

        new DWCOSettingsSetup(array(
            'baseDir'    => plugin_dir_path(__FILE__),
            'optionName' => 'my_plugin_settings',
            'pageSlug'   => 'my-plugin-settings',
            'menuTitle'  => __('My Plugin', 'my-plugin'),
            'panelTitle' => __('My Plugin Settings', 'my-plugin'),
        ));
    });

= Reading options anywhere =

    $value = DWCOPanel::get('my_plugin_settings', 'general.hide_admin_bar', '0');

Register defaults once during `plugins_loaded`:

    DWCOPanel::registerDefaults('my_plugin_settings', array(
        'general' => array(
            'hide_admin_bar' => '0',
        ),
    ));

= Adding a custom field type =

    add_filter('dwco_field_types', function ($types) {
        $types['my_field'] = array('My_Plugin_Fields', 'render_my_field');
        return $types;
    });

= Preventing the demo page =

Define `DWCO_PANEL_DISABLE_DEMO` in `wp-config.php`, or filter `dwco_panel_skip_demo`:

    define('DWCO_PANEL_DISABLE_DEMO', true);

The demo page also steps aside automatically as soon as any host plugin creates its own `DWCOSettingsSetup` instance.

== Changelog ==

= 1.0.1 =
* Added automatic update support.
* Improved plugin update compatibility with WordPress.
* Improved update package download handling.
* Added fallback download server support.
* Improved plugin information and changelog display.


= 1.0.0 =
First public release.

* 26 field types, including text, textarea, URL, number, password, editor, code, switch, select, checkbox, radio, color, icon, image, gallery, range, date (Gregorian + Jalali), time, repeater, nested repeater, multiselect, heading, info, button, banner, HTML, and system info.
* Multi-instance settings framework with per-instance configuration.
* Conditional logic with every common operator and AND/OR combinations, evaluated on both the client and the server.
* Repeater fields with drag-and-drop sorting, live titles, and nested repeaters.
* Built-in Jalali calendar, no external dependency.
* Full RTL and dark mode support.
* Import, export, and reset with JSON, plus filter hooks for customization.
* Developer API with dot-notation access: `DWCOPanel::get()`, `set()`, `delete()`, `has()`, `all()`.
* Bundled auto-installer for host plugins, with validation, admin notices, and safe fallbacks.
* All assets are local — no CDN, no tracking, no third-party requests.

== Upgrade Notice ==

= 1.0.0 =
First public release.

== Credits ==

* Built with [Tabler Icons](https://tabler-icons.io/) (MIT).
* Color picker powered by [Pickr](https://simonwep.github.io/pickr/) (MIT).
* Jalali date picker powered by [jalali-datepicker](https://github.com/majidh1/JalaliDatePicker) (MIT).
* Developed and maintained by [DangoWeb](https://dangoweb.ir).

== License ==

DangoPanel is released under the terms of the GNU General Public License v2 or later.

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.