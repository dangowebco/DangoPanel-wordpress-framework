<?php
/**
 * Demo content page referenced by options.php via 'content_file' => 'demo-content.php'.
 *
 * Shows how a content page is loaded from the host's contents/ directory.
 * Inside this file, $this (DWCOSettingsSetup) and $options (flat values) are available.
 */

defined('ABSPATH') || exit();
?>
<div class="dwco-demo-content">
    <p style="margin:0 0 12px; font-weight:600;">
        <?php echo esc_html__('This tab is loaded from contents/demo-content.php', 'dango-panel'); ?>
    </p>
    <p style="margin:0 0 12px; opacity:.85;">
        <?php
        $demo_title = isset($options['site_title']) && $options['site_title'] !== ''
            ? $options['site_title']
            : __('(no value saved yet)', 'dango-panel');
        echo esc_html__('Example — reading a saved option: ', 'dango-panel') . esc_html($demo_title);
        ?>
    </p>
    <p style="margin:0; opacity:.85;">
        <?php echo esc_html__('You can render anything here: shortcodes, forms, dashboards, help pages…', 'dango-panel'); ?>
    </p>
</div>