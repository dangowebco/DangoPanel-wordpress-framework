<?php
/**
 * DangoPanel uninstall routine.
 *
 * Conservative by design: the framework never deletes host-plugin options,
 * because those plugins may still be active and depend on their data. Only the
 * framework's own metadata and the built-in demo option are removed.
 */

defined('WP_UNINSTALL_PLUGIN') || exit();

/**
 * Remove framework-owned options for the current site.
 */
function dwco_panel_uninstall_site()
{
    delete_option('dwco_panel_version');
    delete_option('dwco_panel_activated_at');
    delete_option('dwco_panel_demo');
}

if (is_multisite()) {
    $site_ids = get_sites(array('fields' => 'ids', 'number' => 0));
    foreach ($site_ids as $site_id) {
        switch_to_blog($site_id);
        dwco_panel_uninstall_site();
        restore_current_blog();
    }
} else {
    dwco_panel_uninstall_site();
}