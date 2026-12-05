<?php
/**
 * Settings page template.
 *
 * @package DWCOFramework
 */

defined('ABSPATH') || exit();

/*
 * Load the host plugin's options.php (or the framework's own demo config).
 * $this (DWCOSettingsSetup) and $options (flat values) are available here.
 */
$config_loaded = false;

if (!empty($this->optionsFile) && file_exists($this->optionsFile)) {
    require_once $this->optionsFile;
    $config_loaded = true;
}

// Accept config exported by the host plugin into the global scope.
if (!$config_loaded && isset($GLOBALS['dwco_settings_fields']) && is_array($GLOBALS['dwco_settings_fields'])) {
    $dwco_settings_fields = $GLOBALS['dwco_settings_fields'];
    $config_loaded = true;
}

if (!$config_loaded || empty($dwco_settings_fields) || !is_array($dwco_settings_fields)) {
    echo '<div class="notice notice-error"><p>' . esc_html__('Settings configuration not found. Please check options.php file.', 'dango-panel') . '</p></div>';
    return;
}

// Publish the config for later consumers (save/validate/import without rendering).
$GLOBALS['dwco_settings_fields'] = $dwco_settings_fields;

/**
 * Flatten nested option values into "parent][child" keys.
 *
 * Sequential (integer-keyed) arrays are kept intact as repeater payloads.
 *
 * @param array  $result
 * @param string $prefix
 * @param array  $array
 */
if (!function_exists('dwco_flatten_options')) {
    function dwco_flatten_options(&$result, $prefix, $array)
    {
        if (!is_array($array)) {
            return;
        }

        $keys         = array_keys($array);
        $all_numeric  = !empty($keys);
        foreach ($keys as $k) {
            if (!is_int($k)) {
                $all_numeric = false;
                break;
            }
        }

        // Sequential arrays (e.g. repeater rows) are stored whole.
        if ($all_numeric) {
            $result[$prefix] = $array;
            return;
        }

        foreach ($array as $key => $value) {
            $new_key = $prefix ? $prefix . '][' . $key : (string) $key;
            if (is_array($value) && !empty($value)) {
                dwco_flatten_options($result, $new_key, $value);
            } else {
                $result[$new_key] = $value;
            }
        }
    }
}

/**
 * Flatten the fields config into a list of tabs that actually render something.
 *
 * @param array $fields_array
 * @return array
 */
if (!function_exists('dwco_flatten_fields')) {
    function dwco_flatten_fields($fields_array)
    {
        $flat_fields = array();
        foreach ($fields_array as $key => $section) {
            if (isset($section['sub_menu']) && is_array($section['sub_menu'])) {
                $flat_fields = array_merge($flat_fields, dwco_flatten_fields($section['sub_menu']));
            }
            if (isset($section['fields']) || isset($section['content']) || isset($section['content_file'])) {
                $flat_fields[$key] = $section;
            }
        }
        return $flat_fields;
    }
}

// Load current option values into a flat array.
$raw_options = get_option($this->optionName, array());
if (!is_array($raw_options)) {
    $raw_options = array();
}

$flat_options = array();
if (!empty($raw_options)) {
    dwco_flatten_options($flat_options, '', $raw_options);
}
$options = $flat_options;

$all_fields   = dwco_flatten_fields($dwco_settings_fields);
$is_first_tab = true;
?>
<div id="dwco-plugin-wrapper" class="wrap<?php echo $this->tabsPosition === 'top' ? ' dwco-tabs-top' : ''; ?>">
    <form id="dwco-settings-form" method="post" enctype="multipart/form-data">
        <div class="dwco-settings-layout">

            <div class="dwco-floating-save-btn">
                <button type="submit" class="dwco-btn dwco-btn-primary dwco-save-button">
                    <span class="dwco-save-text"><?php echo esc_html($this->__('Save Settings')); ?></span>
                    <span class="dwco-saving-text"><?php echo esc_html($this->__('Saving...')); ?></span>
                </button>
            </div>

            <header class="dwco-settings-header">
                <div class="dwco-header-info">
                    <h1><?php echo esc_html($this->panelTitle); ?></h1>
                    <?php if ($this->panelDescription) : ?>
                        <span class="dwco-header-description"><?php echo esc_html($this->panelDescription); ?></span>
                    <?php endif; ?>
                </div>
                <div class="dwco-header-actions">
                    <button type="button" id="dwco-toggle-tabs-btn" class="dwco-icon-btn" title="<?php echo esc_attr($this->__('Toggle menu mode')); ?>">
                        <span class="dwco-icon-menu-open"><?php $this->printIcon('more-vertical'); ?></span>
                        <span class="dwco-icon-menu-collapsed"><?php $this->printIcon('menu'); ?></span>
                    </button>

                    <label class="dwco-dark-mode-switch" title="<?php echo esc_attr($this->__('Toggle dark mode')); ?>">
                        <input type="checkbox" id="dwco-dark-mode-toggle">
                        <span class="dwco-dark-slider"></span>
                        <span class="dwco-dark-icon dwco-dark-moon">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" stroke="none"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" /></svg>
                        </span>
                        <span class="dwco-dark-icon dwco-dark-sun">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5" /><line x1="12" y1="1" x2="12" y2="3" /><line x1="12" y1="21" x2="12" y2="23" /><line x1="4.22" y1="4.22" x2="5.64" y2="5.64" /><line x1="18.36" y1="18.36" x2="19.78" y2="19.78" /><line x1="1" y1="12" x2="3" y2="12" /><line x1="21" y1="12" x2="23" y2="12" /><line x1="4.22" y1="19.78" x2="5.64" y2="18.36" /><line x1="18.36" y1="5.64" x2="19.78" y2="4.22" /></svg>
                        </span>
                    </label>

                    <div class="dwco-search-box">
                        <span class="dwco-search-icon"><?php $this->printIcon('search'); ?></span>
                        <input class="dwco-search-input" type="text" id="dwco-search-input" placeholder="<?php echo esc_attr($this->__('Search settings...')); ?>">
                    </div>
                </div>
            </header>

            <div class="dwco-main-layout" id="dwco-tabs-wrapper">
                <div class="dwco-tabs-nav-col">
                    <?php $this->renderMenu($dwco_settings_fields); ?>
                </div>

                <div class="dwco-tabs-content-col">
                    <div id="dwco-content-switcher">
                        <?php foreach ($all_fields as $key => $section) : ?>
                            <?php
                            $active_class = $is_first_tab ? ' dwco-tab-active' : '';
                            $is_first_tab = false;
                            ?>
                            <div id="dwco-<?php echo esc_attr($key); ?>" class="dwco-tab-content<?php echo esc_attr($active_class); ?>">
                                <div class="dwco-card">
                                    <h3 class="dwco-card-title"><?php echo esc_html($section['menu']['title'] ?? ''); ?></h3>
                                    <div class="dwco-card-body">
                                        <?php
                                        if (!empty($section['content_file'])) {
                                            $contents_dir = !empty($this->contentsDir)
                                                ? $this->contentsDir
                                                : $this->baseDir . 'contents/';
                                            $content_file = $contents_dir . $section['content_file'];
                                            if (file_exists($content_file)) {
                                                include $content_file;
                                            } else {
                                                echo '<p>' . esc_html($this->__('Content file not found.')) . '</p>';
                                            }
                                        } elseif (isset($section['content']) && is_callable($section['content'])) {
                                            call_user_func($section['content']);
                                        } elseif (isset($section['fields'])) {
                                            $this->renderFields($section['fields'], $options);
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <footer class="dwco-settings-footer">
                <div class="dwco-footer-content">
                    <div class="dwco-footer-info">
                        <p class="dwco-footer-name">DangoPanel</p>
                        <p class="dwco-footer-version"><?php echo esc_html('v ' . $this->version); ?></p>
                    </div>
                    <div class="dwco-footer-links">
                        <p class="dwco-footer-credit">Developed by DangoWeb</p>
                        <p class="dwco-footer-copyright">&copy; <?php echo esc_html(wp_date('Y')); ?> All rights reserved.</p>
                    </div>
                </div>
            </footer>
        </div>
    </form>
</div>

<div class="dwco-modal-overlay" id="dwco-icon-modal">
    <div class="dwco-modal dwco-icon-modal-dialog">
        <button type="button" class="dwco-modal-close" onclick="dwcoCloseModal('dwco-icon-modal')"><?php $this->printIcon('x'); ?></button>
        <h3 class="dwco-modal-title"><?php echo esc_html($this->__('Select Icon')); ?></h3>
        <div class="dwco-search-box dwco-icon-search">
            <span class="dwco-search-icon"><?php $this->printIcon('search'); ?></span>
            <input class="dwco-search-input" type="text" id="dwco-icon-search-input" placeholder="<?php echo esc_attr($this->__('Search icons...')); ?>">
        </div>
        <div class="dwco-icon-grid">
            <?php foreach (DWCOIcons::getAllIcons() as $name => $icon) : ?>
                <div class="dwco-icon-item" data-icon="<?php echo esc_attr($name); ?>" onclick="selectIcon('<?php echo esc_attr($name); ?>')" title="<?php echo esc_attr($name); ?>">
                    <?php $this->printIcon($name); ?>
                    <span class="dwco-icon-name"><?php echo esc_html($name); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="dwco-settings-footer-actions">
    <button type="button" id="dwco-export-btn" class="dwco-btn">
        <span class="dwco-btn-icon"><?php $this->printIcon('download'); ?></span>
        <?php echo esc_html($this->__('Export Settings')); ?>
    </button>
    <button type="button" id="dwco-import-btn" class="dwco-btn">
        <span class="dwco-btn-icon"><?php $this->printIcon('upload'); ?></span>
        <?php echo esc_html($this->__('Import Settings')); ?>
    </button>
    <input type="file" id="dwco-import-file" accept=".json" style="display: none;">
    <button type="button" id="dwco-reset-btn" class="dwco-btn dwco-btn-danger">
        <span class="dwco-btn-icon"><?php $this->printIcon('refresh'); ?></span>
        <?php echo esc_html($this->__('Reset Settings')); ?>
    </button>
</div>