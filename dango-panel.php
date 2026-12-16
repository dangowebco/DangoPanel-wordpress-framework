<?php

/**
 * Plugin Name: DangoPanel — Settings Framework
 * Plugin URI: https://dangoweb.ir/docs/dangopanel/?lang=en
 * Description: Multi-instance settings framework for WordPress with 26 field types, full RTL support and a built-in Jalali calendar.
 * Version:     1.0.1
 * Author:      DangoWeb
 * Author URI: https://dangoweb.ir
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dango-panel
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 7.4
 */

defined('ABSPATH') || exit();

require_once plugin_dir_path(__FILE__) . 'updater.php';

if (!defined('DWCO_PANEL_VERSION')) {
    define('DWCO_PANEL_VERSION', '1.0.0');
}
define('DWCO_PANEL_FILE', __FILE__);
define('DWCO_PANEL_URL', plugin_dir_url(__FILE__));
define('DWCO_PANEL_DIR', plugin_dir_path(__FILE__));

// Load the public API early so host plugins can call DWCOPanel::get() from any
// hook (including before init) even when the main class file is loaded from a
// different copy of the framework.
if (!class_exists('DWCOPanel') && file_exists(DWCO_PANEL_DIR . 'DWCOAPI.php')) {
    require_once DWCO_PANEL_DIR . 'DWCOAPI.php';
}

// Load framework classes during the plugin-loading phase so host plugins that
// depend on them in the same phase (e.g. inside their own requires.php) find
// them. The class_exists guard prevents a fatal error when an alphabetically
// earlier host plugin already loaded its own copy of the class.
if (!class_exists('DWCOSettingsSetup') && file_exists(DWCO_PANEL_DIR . 'DWCOSettingsSetup.php')) {
    require_once DWCO_PANEL_DIR . 'DWCOSettingsSetup.php';
}

/**
 * Boot the built-in demo page.
 *
 * The demo is skipped when:
 *   - DWCO_PANEL_DISABLE_DEMO is defined and truthy (global opt-out), or
 *   - the dwco_panel_skip_demo filter returns true (per-site opt-out), or
 *   - a host plugin has already created at least one DWCOSettingsSetup instance
 *     (the host's panel is what the user should see).
 *
 * Runs late (priority 999) so that host plugins registering their own instance
 * on plugins_loaded (priority 10) or init are visible via hasInstances().
 */
function dwco_panel_boot_demo_instance()
{
    if (!class_exists('DWCOSettingsSetup') && file_exists(DWCO_PANEL_DIR . 'DWCOSettingsSetup.php')) {
        require_once DWCO_PANEL_DIR . 'DWCOSettingsSetup.php';
    }
    if (!class_exists('DWCOSettingsSetup')) {
        return;
    }
    if (defined('DWCO_PANEL_DISABLE_DEMO') && DWCO_PANEL_DISABLE_DEMO) {
        return;
    }
    if (apply_filters('dwco_panel_skip_demo', false)) {
        return;
    }
    if (DWCOSettingsSetup::hasInstances()) {
        return;
    }
    new DWCOSettingsSetup(array(
        'baseDir'    => DWCO_PANEL_DIR,
        'textdomain' => 'dango-panel',
        'optionName' => 'dwco_panel_demo',
        'pageSlug'   => 'dango-panel',
        'menuTitle'  => __('DangoPanel', 'dango-panel'),
        'panelTitle' => __('DangoPanel Settings', 'dango-panel'),
        'pageTitle'  => __('DangoPanel Settings', 'dango-panel'),
        'is_demo'    => true,
    ));
}
add_action('init', 'dwco_panel_boot_demo_instance', 999);

/**
 * Register the plugin's translation files.
 */
add_action('init', 'dwco_panel_load_textdomain');
function dwco_panel_load_textdomain()
{
    // WordPress handles translation automatically for plugins hosted on wp.org
}

/**
 * Activation hook: record the framework version.
 */
function dwco_panel_activate()
{
    if (get_option('dwco_panel_version') !== DWCO_PANEL_VERSION) {
        update_option('dwco_panel_version', DWCO_PANEL_VERSION);
        update_option('dwco_panel_activated_at', current_time('mysql'));
    }
}
register_activation_hook(__FILE__, 'dwco_panel_activate');

/**
 * Deactivation hook: keep the recorded version in sync.
 */
function dwco_panel_deactivate()
{
    update_option('dwco_panel_version', DWCO_PANEL_VERSION);
}
register_deactivation_hook(__FILE__, 'dwco_panel_deactivate');
