<?php
defined('ABSPATH') || exit();

/**
 * DWCO Settings Framework - Main Setup Class
 *
 * @package DWCOFramework
 */

if (!defined('DWCO_PANEL_VERSION')) {
    define('DWCO_PANEL_VERSION', '1.0.0');
}

// Load the public API early so host plugins can use it before any instance exists.
if (!class_exists('DWCOPanel') && file_exists(__DIR__ . '/DWCOAPI.php')) {
    require_once __DIR__ . '/DWCOAPI.php';
}

if (class_exists('DWCOSettingsSetup')) {
    return;
}

class DWCOSettingsSetup
{
    /** @var string */
    public $version = '1.0.0';

    /** @var string */
    public $panelTitle = '';

    /** @var string */
    public $panelDescription = '';

    /** @var string */
    private $textdomain = 'dango-panel';

    /** @var string */
    private $pageTitle;

    /** @var string */
    private $pageSlug;

    /** @var string */
    private $menuTitle;

    /** @var string */
    private $capability;

    /** @var string */
    private $iconUrl;

    /** @var int|null */
    private $position;

    /** @var string|null */
    private $parentSlug;

    /** @var string Host config directory containing options.php and contents/. */
    private $baseDir;

    /** @var string Framework directory containing classes, template and assets. */
    private $frameworkDir;

    /** @var string */
    private $optionsFile;

    /** @var string */
    private $contentsDir;

    /** @var string */
    private $templatePath;

    /** @var string */
    private $assetsUrl;

    /** @var string */
    private $optionName;

    /** @var bool */
    private $autoSave = false;

    /** @var string */
    private $tabsPosition = 'side';

    /**
     * Number of DWCOSettingsSetup instances created in this request.
     *
     * Used by the standalone plugin to avoid rendering the demo page when a
     * host plugin already created its own instance.
     *
     * @var int
     */
    private static $instances = 0;

    /**
     * Whether this instance is the built-in demo.
     *
     * @var bool
     */
    private $isDemo = false;

    /** @var string */
    public $accentColor = '#0071e3';

    /** @var string */
    public $ajaxAction;

    /** @var string */
    public $ajaxActionExport;

    /** @var string */
    public $ajaxActionImport;

    /** @var string */
    public $ajaxActionReset;

    /** @var array|null Per-instance flattened fields config cache. */
    private $fieldsConfig = null;

    /**
     * @param array $args Configuration arguments.
     */
    public function __construct($args)
    {
        $this->baseDir       = trailingslashit(wp_normalize_path($args['baseDir'] ?? ''));
        $this->frameworkDir  = trailingslashit(wp_normalize_path($args['frameworkDir'] ?? $this->baseDir));
        $this->optionsFile   = $this->baseDir . 'options.php';
        $this->contentsDir   = $this->baseDir . 'contents/';

        $this->loadDependencies();

        $this->textdomain       = $args['textdomain'] ?? 'dango-panel';
        $this->panelTitle       = $args['panelTitle'] ?? $this->__('Settings');
        $this->panelDescription = $args['panelDescription'] ?? '';
        $this->pageTitle        = $args['pageTitle'] ?? $this->__('Settings');
        $this->pageSlug         = $args['pageSlug'] ?? 'dwco_settings';
        $this->menuTitle        = $args['menuTitle'] ?? $this->__('Settings');
        $this->capability       = $args['capability'] ?? 'manage_options';
        $this->iconUrl          = $args['iconUrl'] ?? 'dashicons-admin-generic';
        $this->position         = $args['position'] ?? null;
        $this->parentSlug       = $args['parentSlug'] ?? null;
        $this->optionName       = $args['optionName'] ?? 'dwco_main_settings';
        $this->autoSave         = $args['auto_save'] ?? false;
        $this->tabsPosition     = $args['tabs_position'] ?? 'side';
        $this->accentColor      = $args['accent_color'] ?? '#0071e3';

        $this->version = defined('DWCO_PANEL_VERSION') ? DWCO_PANEL_VERSION : $this->version;

        $actionHash = md5($this->optionName);
        $this->ajaxAction       = 'dwco_save_' . $actionHash;
        $this->ajaxActionExport = 'dwco_export_' . $actionHash;
        $this->ajaxActionImport = 'dwco_import_' . $actionHash;
        $this->ajaxActionReset  = 'dwco_reset_' . $actionHash;

        add_action('wp_ajax_' . $this->ajaxAction, array($this, 'saveSettings'));
        add_action('wp_ajax_' . $this->ajaxActionExport, array($this, 'exportSettings'));
        add_action('wp_ajax_' . $this->ajaxActionImport, array($this, 'importSettings'));
        add_action('wp_ajax_' . $this->ajaxActionReset, array($this, 'resetSettings'));

        add_action('admin_head', array($this, 'removeAdminNotices'), 1);

        DWCOFields::setOptionName($this->optionName);
        DWCOFields::setTextdomain($this->textdomain);

        $this->templatePath = $this->frameworkDir . 'template/template.php';
        $this->assetsUrl    = $this->detectAssetsUrl();

        $this->isDemo = !empty($args['is_demo']);

        // Only host instances count toward hasInstances(); demo instances do not,
        // so a host plugin always suppresses the demo on the standalone plugin.
        if (!$this->isDemo) {
            self::$instances++;
        }

        // Always register the admin menu (disable_demo no longer suppresses it).
        add_action('admin_menu', array($this, 'adminMenu'));
        add_action('admin_enqueue_scripts', array($this, 'adminEnqueueScripts'));
    }

    /**
     * Return the framework directory this class was loaded from.
     *
     * @return string Trailing-slashed normalized path.
     */
    public static function frameworkDir()
    {
        return trailingslashit(wp_normalize_path(dirname(__FILE__)));
    }

    /**
     * Return the number of instances created so far in this request.
     *
     * @return int
     */
    public static function instanceCount()
    {
        return self::$instances;
    }

    /**
     * Whether at least one instance has been created in this request.
     *
     * @return bool
     */
    public static function hasInstances()
    {
        return self::$instances > 0;
    }

    /**
     * Resolve the assets base URL from the framework directory location.
     *
     * @return string Trailing-slashed URL.
     */
    private function detectAssetsUrl()
    {
        $normalizedFrameworkDir = wp_normalize_path($this->frameworkDir);
        $normalizedPluginDir    = wp_normalize_path(WP_PLUGIN_DIR);
        $normalizedThemeDir     = wp_normalize_path(get_stylesheet_directory());

        if (strpos($normalizedFrameworkDir, $normalizedPluginDir) !== false) {
            $pluginRelativePath = str_replace($normalizedPluginDir, '', $normalizedFrameworkDir);
            return trailingslashit(plugins_url($pluginRelativePath . 'assets'));
        }

        if (strpos($normalizedFrameworkDir, $normalizedThemeDir) !== false) {
            $themeRelativePath = str_replace($normalizedThemeDir, '', $normalizedFrameworkDir);
            return trailingslashit(get_stylesheet_directory_uri() . $themeRelativePath . 'assets');
        }

        // Last-resort fallback: derive a URL from the framework dir itself.
        $fallback = plugins_url('assets', $this->frameworkDir . 'index.php');
        if ($fallback) {
            return trailingslashit($fallback);
        }

        return trailingslashit(plugins_url('assets', __FILE__));
    }

    /**
     * Load required framework files from the framework directory.
     */
    private function loadDependencies()
    {
        $fieldsFile = $this->frameworkDir . 'DWCOFields.php';
        if (file_exists($fieldsFile) && !class_exists('DWCOFields')) {
            require_once $fieldsFile;
        }

        $apiFile = $this->frameworkDir . 'DWCOAPI.php';
        if (file_exists($apiFile) && !class_exists('DWCOPanel')) {
            require_once $apiFile;
        }

        $iconsFile = $this->frameworkDir . 'assets/icons.php';
        if (file_exists($iconsFile) && !class_exists('DWCOIcons')) {
            require_once $iconsFile;
        }
    }

    /**
     * Translate a string using the configured textdomain.
     *
     * This is a deliberate translation proxy so host plugins can reuse the
     * framework's configured domain; the sniff requires literals inline, which
     * is impossible for a wrapper that forwards caller-supplied strings.
     *
     * @param string $string
     * @return string
     */
    public function __($string)
    {
        return __($string, $this->textdomain); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText,WordPress.WP.I18n.NonSingularStringLiteralDomain -- Translation proxy method: callers pass literal strings and the domain is configured per instance.
    }

    /**
     * Register the admin menu page.
     */
    public function adminMenu()
    {
        if ($this->parentSlug) {
            add_submenu_page(
                $this->parentSlug,
                $this->pageTitle,
                $this->menuTitle,
                $this->capability,
                $this->pageSlug,
                array($this, 'adminRenderPage'),
                $this->position
            );
        } else {
            add_menu_page(
                $this->pageTitle,
                $this->menuTitle,
                $this->capability,
                $this->pageSlug,
                array($this, 'adminRenderPage'),
                $this->iconUrl,
                $this->position
            );
        }
    }

    /**
     * Enqueue admin scripts and styles on the settings page.
     *
     * @param string $hook Current admin page hook.
     */
    public function adminEnqueueScripts($hook)
    {
        $page_hook_suffix = $this->parentSlug
            ? get_plugin_page_hookname($this->pageSlug, $this->parentSlug)
            : 'toplevel_page_' . $this->pageSlug;

        if ($hook !== $page_hook_suffix) {
            return;
        }

        DWCOFields::setOptionName($this->optionName);

        wp_enqueue_style('dwco-settings', $this->assetsUrl . 'css/dwco-settings.css', array(), $this->version);

        $this->enqueueAccentStyles();
        $this->enqueueVendorAssets();

        wp_enqueue_media();

        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_script('jquery-ui-sortable');

        wp_enqueue_script(
            'dwco-settings',
            $this->assetsUrl . 'js/dwco-settings.js',
            array('jquery', 'jquery-ui-datepicker', 'jquery-ui-sortable', 'pickr', 'jalalidatepicker'),
            $this->version,
            true
        );

        wp_localize_script('dwco-settings', 'dwcoSettings', $this->getLocalizedSettings());
    }

    /**
     * Inject accent color and dark-mode overrides as inline CSS.
     */
    private function enqueueAccentStyles()
    {
        $accent        = $this->accentColor;
        $accent_hover  = self::adjustBrightness($accent, 10);
        $accent_active = self::adjustBrightness($accent, -10);

        $css = "
        #dwco-plugin-wrapper {
            --dwco-primary: {$accent};
            --dwco-primary-hover: {$accent_hover};
            --dwco-primary-active: {$accent_active};
            --dwco-border-focus: {$accent};
            --dwco-link: {$accent};
            --dwco-nav-active-text: {$accent};
            --dwco-nav-active-bg: {$accent}1a;
            --dwco-nav-hover-bg: {$accent}0f;
        }
        #dwco-plugin-wrapper .dwco-btn-primary { background-color: {$accent} !important; box-shadow: 0 2px 8px {$accent}4d !important; }
        #dwco-plugin-wrapper .dwco-btn-primary:hover { background-color: {$accent_hover} !important; box-shadow: 0 4px 14px {$accent}66 !important; }
        #dwco-plugin-wrapper .dwco-btn-primary:active { background-color: {$accent_active} !important; }
        #dwco-plugin-wrapper .dwco-nav-active > .dwco-nav-link { background-color: {$accent}1a; color: {$accent}; }
        #dwco-plugin-wrapper .dwco-floating-save-btn .dwco-btn { box-shadow: 0 4px 20px {$accent}59 !important; }
        #dwco-plugin-wrapper .dwco-floating-save-btn .dwco-btn:hover { box-shadow: 0 6px 24px {$accent}73 !important; }
        #dwco-plugin-wrapper .dwco-range-fill { background-color: {$accent}; }
        #dwco-plugin-wrapper .dwco-range-thumb { border-color: {$accent}; }
        #dwco-plugin-wrapper .dwco-input:focus,
        #dwco-plugin-wrapper .dwco-textarea:focus,
        #dwco-plugin-wrapper .dwco-select:focus,
        #dwco-plugin-wrapper .dwco-search-input:focus {
            border-color: {$accent} !important;
            box-shadow: 0 0 0 4px {$accent}26 !important;
        }
        #dwco-plugin-wrapper .dwco-repeater-add-btn:hover,
        #dwco-plugin-wrapper .dwco-settings-footer-actions .dwco-btn:hover { border-color: {$accent} !important; color: {$accent} !important; }
        #dwco-plugin-wrapper .dwco-code-copy:hover { color: {$accent} !important; }
        #dwco-plugin-wrapper .dwco-gallery-add:hover { border-color: {$accent} !important; background-color: {$accent}0f !important; }
        #dwco-plugin-wrapper .dwco-gallery-add:hover .dwco-gallery-add-inner { color: {$accent}; }
        #dwco-plugin-wrapper .dwco-checkbox-label:hover,
        #dwco-plugin-wrapper .dwco-radio-label:hover { color: {$accent}; }
        #dwco-plugin-wrapper .dwco-switch input:checked + .dwco-switch-slider { background-color: {$accent}; }
        #dwco-plugin-wrapper .ui-datepicker-calendar td.ui-datepicker-current-day a { background-color: {$accent} !important; }
        #dwco-plugin-wrapper .dwco-icon-item:hover { border-color: {$accent}; color: {$accent}; }
        #dwco-plugin-wrapper .dwco-icon-item.dwco-icon-selected { border-color: {$accent}; background-color: {$accent}1a; color: {$accent}; }

        body.dwco-dark-mode-active #dwco-plugin-wrapper {
            --dwco-bg: #1c1c1e;
            --dwco-card-bg: #2c2c2e;
            --dwco-text: #f5f5f7;
            --dwco-text-secondary: #98989d;
            --dwco-heading: #ffffff;
            --dwco-border: #48484a;
            --dwco-input-bg: #3a3a3c;
            --dwco-input-border: #48484a;
            --dwco-placeholder: #636366;
            --dwco-switch-off: #48484a;
        }
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-settings-layout { background-color: #2c2c2e; }
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-input,
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-textarea,
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-select {
            background-color: #3a3a3c;
            color: #f5f5f7;
            border-color: #48484a;
        }
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-btn-primary { background-color: {$accent_hover} !important; }
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-nav-active > .dwco-nav-link { color: {$accent_hover}; }
        body.dwco-dark-mode-active #dwco-plugin-wrapper .dwco-switch input:checked + .dwco-switch-slider { background-color: {$accent_hover}; }
        ";

        wp_add_inline_style('dwco-settings', $css);
    }

    /**
     * Enqueue third-party assets used by the framework.
     */
    private function enqueueVendorAssets()
    {
        wp_enqueue_style('pickr', $this->assetsUrl . 'css/classic.min.css', array(), '1.9.1');
        wp_enqueue_script('pickr', $this->assetsUrl . 'js/pickr.min.js', array(), '1.9.1', true);

        wp_enqueue_style('jalalidatepicker', $this->assetsUrl . 'css/jalalidatepicker.min.css', array(), '1.0.0');
        wp_enqueue_script('jalalidatepicker', $this->assetsUrl . 'js/jalalidatepicker.min.js', array(), '1.0.0', true);
    }

    /**
     * Build the localized settings payload passed to the admin script.
     *
     * @return array
     */
    private function getLocalizedSettings()
    {
        return array(
            'ajax_url'     => admin_url('admin-ajax.php'),
            'saveAction'   => $this->ajaxAction,
            'exportAction' => $this->ajaxActionExport,
            'importAction' => $this->ajaxActionImport,
            'resetAction'  => $this->ajaxActionReset,
            'saveNonce'    => wp_create_nonce('dwco-save-nonce'),
            'optionName'   => $this->optionName,
            'assetsUrl'    => $this->assetsUrl,
            'autoSave'     => $this->autoSave,
            'messages'     => array(
                'saved'            => $this->__('Settings saved successfully.'),
                'noChange'         => $this->__('No changes were made.'),
                'error'            => $this->__('Error saving settings.'),
                'confirmDelete'    => $this->__('Are you sure you want to delete this item?'),
                'selectImage'      => $this->__('Select Image'),
                'selectImages'     => $this->__('Select Images'),
                'useImage'         => $this->__('Use this image'),
                'addImages'        => $this->__('Add Images'),
                'replaceImage'     => $this->__('Replace image'),
                'noImage'          => $this->__('No image selected'),
                'requiredField'    => $this->__('This field is required.'),
                'invalidEmail'     => $this->__('Please enter a valid email address.'),
                'invalidField'     => $this->__('Invalid value.'),
                'validationError'  => $this->__('Please fix the errors before saving.'),
                'exportSuccess'    => $this->__('Settings exported successfully.'),
                'importSuccess'    => $this->__('Settings imported successfully. Reloading...'),
                'resetConfirm'     => $this->__('Are you sure you want to reset all settings to default?'),
                'importConfirm'    => $this->__('Are you sure you want to import settings?'),
                'resetSuccess'     => $this->__('Settings reset to default. Reloading...'),
                'autoSaved'        => $this->__('Settings auto-saved.'),
                'unsavedChanges'   => $this->__('You have unsaved changes.'),
                'maxItemsReached'  => $this->__('Maximum items reached.'),
                'minItemsRequired' => $this->__('Minimum items required.'),
                'newItem'          => $this->__('New item'),
                'chooseIcon'       => $this->__('Choose Icon'),
                'removeImage'      => $this->__('Remove'),
                'copyCode'         => $this->__('Copy code'),
                'copySuccessful'   => $this->__('Copy completed successfully.'),
                'copyFailed'       => $this->__('Copy failed.'),
            ),
        );
    }

    /**
     * Remove admin notices on this plugin's settings page only.
     */
    public function removeAdminNotices()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (!$screen || $screen->id !== $this->getCurrentScreenId()) {
            return;
        }

        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        // Do not remove network_admin_notices: in multisite, network-level notices
        // are usually critical and should remain visible.
    }

    /**
     * Return the screen ID of this instance's settings page.
     *
     * @return string
     */
    private function getCurrentScreenId()
    {
        return $this->parentSlug
            ? get_plugin_page_hookname($this->pageSlug, $this->parentSlug)
            : 'toplevel_page_' . $this->pageSlug;
    }

    /**
     * Render the settings page.
     */
    public function adminRenderPage()
    {
        if (!current_user_can($this->capability)) {
            return;
        }

        do_action('dwco_before_render');

        $options = get_option($this->optionName, array());
        if (!is_array($options)) {
            $options = array();
        }

        DWCOFields::setOptionName($this->optionName);

        if (file_exists($this->templatePath)) {
            include $this->templatePath;
        } else {
            echo '<div class="notice notice-error"><p>' . esc_html($this->__('Settings template file not found.')) . '</p></div>';
        }

        do_action('dwco_after_render');
    }

    /**
     * Render form fields from a configuration array.
     *
     * @param array $fieldsArray Field configurations.
     * @param array $options     Current option values.
     */
    public function renderFields($fieldsArray, $options)
    {
        if (empty($fieldsArray) || !is_array($fieldsArray)) {
            return;
        }

        if (!is_array($options)) {
            $options = array();
        }

        $field_types = self::getFieldTypes();

        foreach ($fieldsArray as $field) {
            $id   = $field['id'] ?? '';
            $type = $field['type'] ?? 'text';

            // Support flat keys produced by template.php (e.g. "group][field").
            $value = $options[$id] ?? null;

            if ($type === 'switch') {
                $type = 'switch_field';
            }

            if (isset($field_types[$type]) && is_callable($field_types[$type])) {
                call_user_func($field_types[$type], $field, $value);
                echo '<hr class="dwco-divider">';
            } elseif (method_exists('DWCOFields', $type)) {
                DWCOFields::$type($field, $value);
                echo '<hr class="dwco-divider">';
            }
        }
    }

    /**
     * Return the registered field types.
     *
     * @return array<string, callable>
     */
    public static function getFieldTypes()
    {
        $default_types = array(
            'text'        => array('DWCOFields', 'text'),
            'url'         => array('DWCOFields', 'url'),
            'number'      => array('DWCOFields', 'number'),
            'textarea'    => array('DWCOFields', 'textarea'),
            'switch'      => array('DWCOFields', 'switch_field'),
            'select'      => array('DWCOFields', 'select'),
            'checkbox'    => array('DWCOFields', 'checkbox'),
            'radio'       => array('DWCOFields', 'radio'),
            'color'       => array('DWCOFields', 'color'),
            'icon'        => array('DWCOFields', 'icon'),
            'image'       => array('DWCOFields', 'image'),
            'editor'      => array('DWCOFields', 'editor'),
            'system_info' => array('DWCOFields', 'system_info'),
            'repeater'    => array('DWCOFields', 'repeater'),
            'date'        => array('DWCOFields', 'date'),
            'multiselect' => array('DWCOFields', 'multiselect'),
            'gallery'     => array('DWCOFields', 'gallery'),
            'range'       => array('DWCOFields', 'range'),
            'password'    => array('DWCOFields', 'password'),
            'info'        => array('DWCOFields', 'info'),
            'code'        => array('DWCOFields', 'code'),
            'time'        => array('DWCOFields', 'time'),
            'heading'     => array('DWCOFields', 'heading'),
            'button'      => array('DWCOFields', 'button'),
            'banner'      => array('DWCOFields', 'banner'),
            'html'        => array('DWCOFields', 'html'),
        );

        return apply_filters('dwco_field_types', $default_types);
    }

    /**
     * Render the navigation menu from a configuration array.
     *
     * @param array $menu_items_array
     * @param bool  $is_sub_menu
     */
    public function renderMenu($menu_items_array, $is_sub_menu = false)
    {
        if (empty($menu_items_array) || !is_array($menu_items_array)) {
            return;
        }

        $menu_class = $is_sub_menu ? 'dwco-nav-sub' : 'dwco-nav';
        echo '<ul class="' . esc_attr($menu_class) . '">';

        $first_item = true;
        foreach ($menu_items_array as $key => $section) {
            $menu_title   = $section['menu']['title'] ?? '';
            $icon         = $section['menu']['icon'] ?? 'settings';
            $has_sub_menu = isset($section['sub_menu']) && !empty($section['sub_menu']);

            $parent_class = $has_sub_menu ? 'dwco-nav-parent' : '';
            $active_class = ($first_item && !$is_sub_menu) ? ' dwco-nav-active' : '';

            echo '<li class="' . esc_attr($parent_class) . esc_attr($active_class) . '">';

            if ($has_sub_menu) {
                echo '<a href="#" class="dwco-nav-link dwco-nav-parent-link">';
                echo '<span class="dwco-nav-icon">';
                self::printIcon($icon);
                echo '</span>';
                echo '<span class="dwco-nav-title">' . esc_html($menu_title) . '</span>';
                echo '<span class="dwco-nav-arrow">&#9664;</span>';
                echo '</a>';
                $this->renderMenu($section['sub_menu'], true);
            } else {
                echo '<a href="#" class="dwco-nav-link" data-id="dwco-' . esc_attr($key) . '">';
                echo '<span class="dwco-nav-icon">';
                self::printIcon($icon);
                echo '</span>';
                echo '<span class="dwco-nav-title">' . esc_html($menu_title) . '</span>';
                echo '</a>';
            }

            echo '</li>';
            $first_item = false;
        }

        echo '</ul>';
    }

    /**
     * Print an icon from the framework's own DWCOIcons library.
     *
     * The icons are static SVG snippets shipped with the framework (never user
     * input), and wp_kses() would lowercase the case-sensitive viewBox
     * attribute they rely on, so the markup is printed as is.
     *
     * @param string $name
     */
    private static function printIcon($name)
    {
        echo DWCOIcons::getIcon($name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted static SVG from the DWCOIcons library; wp_kses() would break the case-sensitive viewBox attribute.
    }

    /**
     * Find a field configuration by ID, searching into repeater fields.
     *
     * @param string $field_id
     * @return array|null
     */
    private function getFieldConfig($field_id)
    {
        return $this->findFieldById($this->getFieldsConfig(), $field_id);
    }

    /**
     * Recursively locate a field configuration by ID.
     *
     * @param array  $fields
     * @param string $field_id
     * @return array|null
     */
    private function findFieldById($fields, $field_id)
    {
        foreach ($fields as $field) {
            if (($field['id'] ?? '') === $field_id) {
                return $field;
            }
            if (($field['type'] ?? '') === 'repeater' && !empty($field['fields'])) {
                $found = $this->findFieldById($field['fields'], $field_id);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    /**
     * AJAX: save settings.
     */
    public function saveSettings()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dwco-save-nonce')) {
            wp_send_json_error(array('message' => $this->__('Security check failed.')));
        }

        if (!current_user_can($this->capability)) {
            wp_send_json_error(array('message' => $this->__('You do not have permission to do this.')));
        }

        if (!isset($_POST['data']) || !is_string($_POST['data'])) {
            wp_send_json_error(array('message' => $this->__('No data received.')));
        }

        parse_str(wp_unslash($_POST['data']), $formData);
        $allFormData = isset($formData[$this->optionName]) && is_array($formData[$this->optionName])
            ? $formData[$this->optionName]
            : array();

        $validation_errors = $this->validateFields($allFormData);
        if (!empty($validation_errors)) {
            wp_send_json_error(array(
                'message' => implode('<br>', array_column($validation_errors, 'message')),
                'errors'  => $validation_errors,
            ));
        }

        $fields_config = $this->getFieldsConfig();
        $allFormData   = $this->handleSwitchFields($allFormData, $fields_config);
        $field_types_map = $this->buildFieldTypesMapFromNested($this->fieldsConfig);
        $sanitizedData = $this->sanitizeDataRecursive($allFormData, $field_types_map);
        $oldValue         = get_option($this->optionName, array());

        do_action('dwco_before_save', $sanitizedData, $oldValue, $allFormData);

        $saved = update_option($this->optionName, $sanitizedData);

        if ($saved) {
            do_action('dwco_after_save', $sanitizedData, $oldValue);
            wp_send_json_success(array('message' => $this->__('Settings saved successfully.')));
        }

        if ($oldValue === $sanitizedData) {
            wp_send_json_success(array('message' => $this->__('No changes were made.')));
        }

        wp_send_json_error(array('message' => $this->__('Error saving settings.')));
    }

    /**
     * Recursively sanitize submitted data based on field types.
     *
     * Walks the nested form data and uses the dotted path (e.g.
     * "general.hide_admin_bar") to look up each field's type. Unknown keys are
     * dropped so only configured fields are persisted.
     *
     * @param mixed  $data
     * @param array  $field_types_map
     * @param string $prefix
     * @return mixed
     */
    private function sanitizeDataRecursive($data, $field_types_map, $prefix = '')
    {
        if (!is_array($data)) {
            return $data;
        }

        $sanitized = array();
        foreach ($data as $key => $value) {
            $full_key = $prefix !== '' ? $prefix . '][' . $key : (string) $key;

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeDataRecursive($value, $field_types_map, $full_key);
                continue;
            }

            $field_type = $field_types_map[$full_key] ?? $field_types_map[$key] ?? null;
            if (null === $field_type) {
                continue;
            }

            if (in_array($field_type, array('editor', 'code'), true)) {
                $sanitized[$key] = wp_kses_post($value);
            } elseif ($field_type === 'url') {
                $sanitized[$key] = esc_url_raw($value);
            } elseif (in_array($field_type, array('gallery', 'image'), true)) {
                $sanitized[$key] = absint($value);
            } elseif ($field_type === 'number' || $field_type === 'range') {
                $sanitized[$key] = is_numeric($value) ? $value + 0 : 0;
            } elseif ($field_type === 'password') {
                $sanitized[$key] = (string) $value;
            } else {
                $sanitized[$key] = apply_filters(
                    "dwco_sanitize_field_{$key}",
                    sanitize_text_field($value),
                    $key
                );
            }
        }
        return $sanitized;
    }

    /**
     * Build a dotted field path => type map from the nested fields config.
     *
     * Unlike buildFieldTypesMap(), this method preserves section names so that
     * "general.hide_admin_bar" is registered alongside the leaf key.
     *
     * @param array  $fields_array
     * @param string $prefix
     * @return array<string, string>
     */
    private function buildFieldTypesMapFromNested($fields_array, $prefix = '')
    {
        $map = array();
        if (!is_array($fields_array)) {
            return $map;
        }

        foreach ($fields_array as $key => $section) {
            $section_prefix = $prefix !== '' ? $prefix . '][' . $key : (string) $key;

            // Direct field with an 'id'.
            if (isset($section['id'])) {
                $id   = $section['id'];
                $type = $section['type'] ?? 'text';

                // Register the id as-is, with a ][ prefix, and with a . prefix.
                $map[$id] = $type;
                if ($prefix !== '') {
                    $map[$prefix . '][' . $id] = $type;
                    $map[$prefix . '.' . $id] = $type;
                }

                if ($type === 'repeater' && !empty($section['fields'])) {
                    $map = array_merge($map, $this->buildFieldTypesMapFromNested($section['fields'], $id));
                }
                continue;
            }

            // Section with 'fields'.
            if (isset($section['fields']) && is_array($section['fields'])) {
                $map = array_merge($map, $this->buildFieldTypesMapFromNested($section['fields'], $section_prefix));
            }

            // Section with 'sub_menu'.
            if (isset($section['sub_menu']) && is_array($section['sub_menu'])) {
                $map = array_merge($map, $this->buildFieldTypesMapFromNested($section['sub_menu'], $section_prefix));
            }
        }

        return $map;
    }

    /**
     * Ensure switch fields are stored as '1' or '0'.
     *
     * @param array  $data
     * @param array  $fields_config
     * @param string $prefix
     * @return array
     */
    private function handleSwitchFields($data, $fields_config, $prefix = '')
    {
        if (!is_array($data)) {
            return $data;
        }

        foreach ($fields_config as $field) {
            $type = $field['type'] ?? '';
            $id   = $field['id'] ?? '';

            if ($id === '') {
                continue;
            }

            $full_id = $prefix !== '' ? $prefix . '][' . $id : $id;

            if ($type === 'switch') {
                $this->setDefaultForMissingSwitch($data, $full_id);
            }

            if ($type === 'repeater' && !empty($field['fields'])) {
                $items = isset($data[$id]) && is_array($data[$id]) ? $data[$id] : array();
                foreach ($items as $item_index => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $data[$id][$item_index] = $this->handleSwitchFields(
                        $item,
                        $field['fields'],
                        $full_id . '][' . $item_index
                    );
                }
            }
        }

        return $data;
    }

    /**
     * Set a switch field's value to '0' when missing.
     *
     * @param array  $data    Data array (modified by reference).
     * @param string $full_id Full dot/bracket path (e.g. "team][0][enabled").
     */
    private function setDefaultForMissingSwitch(&$data, $full_id)
    {
        $keys     = explode('][', $full_id);
        $last_key = array_pop($keys);
        $ref      = &$data;

        foreach ($keys as $k) {
            if (!isset($ref[$k]) || !is_array($ref[$k])) {
                $ref[$k] = array();
            }
            $ref = &$ref[$k];
        }

        if (is_array($ref) && !array_key_exists($last_key, $ref)) {
            $ref[$last_key] = '0';
        }

        unset($ref);
    }

    /**
     * Validate fields against their configuration.
     *
     * @param array $formData
     * @return array
     */
    private function validateFields($formData)
    {
        return $this->validateFieldSet($this->getFieldsConfig(), $formData, '');
    }

    /**
     * Validate a set of fields (recurses into repeater fields).
     *
     * @param array  $fields_config
     * @param array  $formData
     * @param string $path_prefix
     * @return array
     */
    private function validateFieldSet($fields_config, $formData, $path_prefix)
    {
        $errors = array();

        foreach ($fields_config as $field) {
            $field_id   = $field['id'] ?? '';
            $field_type = $field['type'] ?? 'text';
            $full_id    = $path_prefix ? $path_prefix . '][' . $field_id : $field_id;

            if ($field_type === 'repeater' && !empty($field['fields'])) {
                $items = isset($formData[$field_id]) && is_array($formData[$field_id]) ? $formData[$field_id] : array();
                foreach ($items as $item_index => $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $errors = array_merge(
                        $errors,
                        $this->validateFieldSet($field['fields'], $item, $full_id . '][' . $item_index)
                    );
                }
                continue;
            }

            $validate = $field['validate'] ?? array();
            if (empty($validate)) {
                continue;
            }

            if ($this->isFieldConditionallyHidden($field, $formData)) {
                continue;
            }

            $validate = apply_filters("dwco_validation_rules_{$field_id}", $validate, $field);
            $validate = apply_filters('dwco_validation_rules', $validate, $field_id, $field);

            $value = $formData[$field_id] ?? '';

            if (!empty($validate['required']) && (empty($value) && $value !== '0')) {
                $errors[] = array(
                    'field'   => $full_id,
                    'message' => $validate['message'] ?? sprintf('%s is required.', $field['label'] ?? $field_id),
                );
                continue;
            }

            if (empty($value)) {
                continue;
            }

            $type = $validate['type'] ?? '';
            if ($type === 'email' && !is_email($value)) {
                $errors[] = array('field' => $full_id, 'message' => $validate['message'] ?? $this->__('Please enter a valid email address.'));
            }
            if ($type === 'url' && !filter_var($value, FILTER_VALIDATE_URL)) {
                $errors[] = array('field' => $full_id, 'message' => $validate['message'] ?? $this->__('Please enter a valid URL.'));
            }
            if ($type === 'number' && !is_numeric($value)) {
                $errors[] = array('field' => $full_id, 'message' => $validate['message'] ?? $this->__('Please enter a valid number.'));
            }

            if (!empty($validate['pattern']) && !preg_match($validate['pattern'], $value)) {
                $errors[] = array('field' => $full_id, 'message' => $validate['message'] ?? $this->__('Invalid format.'));
            }
        }

        return $errors;
    }

    /**
     * Determine whether a field is hidden by its conditional logic.
     *
     * @param array $field
     * @param array $formData
     * @return bool
     */
    private function isFieldConditionallyHidden($field, $formData)
    {
        $condition = $field['condition'] ?? array();
        if (empty($condition)) {
            return false;
        }

        $source_field   = $condition['field'] ?? '';
        $operator       = $condition['operator'] ?? '==';
        $expected_value = $condition['value'] ?? '';
        $current_value  = $formData[$source_field] ?? '';

        if (is_array($current_value)) {
            $expected = is_array($expected_value) ? $expected_value : array($expected_value);
            $expected = array_map('strval', $expected);
            $current  = array_map('strval', $current_value);

            switch ($operator) {
                case '!=':
                    return count(array_intersect($current, $expected)) > 0;
                case 'not_in':
                    return count(array_intersect($current, $expected)) > 0;
                case 'empty':
                    return !empty($current);
                case 'not_empty':
                    return empty($current);
                case '==':
                case 'contains':
                case 'in':
                default:
                    return count(array_intersect($current, $expected)) === 0;
            }
        }

        switch ($operator) {
            case '!=':
                return (string) $current_value === (string) $expected_value;
            case '>':
                return (float) $current_value <= (float) $expected_value;
            case '<':
                return (float) $current_value >= (float) $expected_value;
            case '>=':
                return (float) $current_value < (float) $expected_value;
            case '<=':
                return (float) $current_value > (float) $expected_value;
            case 'contains':
                return strpos((string) $current_value, (string) $expected_value) === false;
            case 'in':
                return is_array($expected_value)
                    ? !in_array((string) $current_value, array_map('strval', $expected_value), true)
                    : (string) $current_value !== (string) $expected_value;
            case 'not_in':
                return is_array($expected_value)
                    ? in_array((string) $current_value, array_map('strval', $expected_value), true)
                    : (string) $current_value === (string) $expected_value;
            case 'empty':
                return !empty($current_value) && $current_value !== '0';
            case 'not_empty':
                return empty($current_value) || $current_value === '0';
            case '==':
            default:
                return (string) $current_value !== (string) $expected_value;
        }
    }

    /**
     * Return the flattened fields configuration for this instance.
     *
     * @return array
     */
    private function getFieldsConfig()
    {
        if (is_array($this->fieldsConfig)) {
            return $this->flattenFieldsForValidation($this->fieldsConfig);
        }

        // If already published, use it.
        if (isset($GLOBALS['dwco_settings_fields']) && is_array($GLOBALS['dwco_settings_fields'])) {
            $this->fieldsConfig = $GLOBALS['dwco_settings_fields'];
            return $this->flattenFieldsForValidation($this->fieldsConfig);
        }

        // First load: require the file, then publish.
        $options_file = !empty($this->optionsFile) ? $this->optionsFile : $this->baseDir . 'options.php';
        if (file_exists($options_file)) {
            require_once $options_file;
        }

        if (!is_array($dwco_settings_fields)) {
            return array();
        }

        $GLOBALS['dwco_settings_fields'] = $dwco_settings_fields;
        $this->fieldsConfig = $dwco_settings_fields;  // nested

        return $this->flattenFieldsForValidation($this->fieldsConfig);
    }

    /**
     * Flatten nested fields config (merges sub_menus into a single list).
     *
     * @param array $fields_array
     * @return array
     */
    private function flattenFieldsForValidation($fields_array)
    {
        $flat = array();
        foreach ($fields_array as $section) {
            if (isset($section['fields']) && is_array($section['fields'])) {
                $flat = array_merge($flat, $section['fields']);
            }
            if (isset($section['sub_menu']) && is_array($section['sub_menu'])) {
                $flat = array_merge($flat, $this->flattenFieldsForValidation($section['sub_menu']));
            }
        }
        return $flat;
    }

    /**
     * AJAX: export settings as JSON.
     */
    public function exportSettings()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dwco-save-nonce')) {
            wp_send_json_error(array('message' => $this->__('Security check failed.')));
        }
        if (!current_user_can($this->capability)) {
            wp_send_json_error(array('message' => $this->__('You do not have permission to do this.')));
        }

        $settings = get_option($this->optionName, array());
        $filename = 'dwco-settings-' . gmdate('Y-m-d-H-i-s') . '.json';
        $settings = apply_filters('dwco_export_data', $settings, $filename);

        wp_send_json_success(array('settings' => $settings, 'filename' => $filename));
    }

    /**
     * AJAX: import settings from an uploaded JSON file.
     */
    public function importSettings()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dwco-save-nonce')) {
            wp_send_json_error(array('message' => $this->__('Security check failed.')));
        }
        if (!current_user_can($this->capability)) {
            wp_send_json_error(array('message' => $this->__('You do not have permission to do this.')));
        }
        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array('message' => $this->__('Error uploading file.')));
        }

        $file_content = file_get_contents($_FILES['import_file']['tmp_name']);
        $import_data  = json_decode($file_content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($import_data)) {
            wp_send_json_error(array('message' => $this->__('Invalid JSON file.')));
        }

        $sanitizedData = $this->recursiveSanitizeImport($import_data);
        $sanitizedData = apply_filters('dwco_import_data', $sanitizedData, $import_data);

        $updated = update_option($this->optionName, $sanitizedData);

        if (!$updated) {
            wp_send_json_error(array('message' => $this->__('Could not save imported settings.')));
        }

        wp_send_json_success(array('message' => $this->__('Settings imported successfully.')));
    }

    /**
     * Recursively sanitize imported data based on field configuration.
     *
     * @param array $data
     * @return array
     */
    private function recursiveSanitizeImport($data)
    {
        if (!is_array($data)) {
            return array();
        }

        $sanitized = array();
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->recursiveSanitizeImport($value);
                continue;
            }

            $field_config = $this->getFieldConfig($key);
            $field_type   = $field_config['type'] ?? 'text';

            if (in_array($field_type, array('editor', 'code'), true)) {
                $sanitized[$key] = wp_kses_post($value);
            } elseif ($field_type === 'url') {
                $sanitized[$key] = esc_url_raw($value);
            } elseif (in_array($field_type, array('gallery', 'image'), true)) {
                $sanitized[$key] = absint($value);
            } elseif ($field_type === 'number' || $field_type === 'range') {
                $sanitized[$key] = is_numeric($value) ? $value + 0 : 0;
            } elseif ($field_type === 'password') {
                $sanitized[$key] = (string) $value;
            } else {
                $sanitized[$key] = sanitize_text_field($value);
            }
        }
        return $sanitized;
    }

    /**
     * AJAX: reset settings to defaults.
     */
    public function resetSettings()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dwco-save-nonce')) {
            wp_send_json_error(array('message' => $this->__('Security check failed.')));
        }
        if (!current_user_can($this->capability)) {
            wp_send_json_error(array('message' => $this->__('You do not have permission to do this.')));
        }

        delete_option($this->optionName);

        wp_send_json_success(array('message' => $this->__('Settings reset to default.')));
    }

    /**
     * Adjust a hex color's brightness.
     *
     * @param string $hex
     * @param int    $steps Positive = lighter, negative = darker.
     * @return string
     */
    private static function adjustBrightness($hex, $steps)
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        $r = max(0, min(255, hexdec(substr($hex, 0, 2)) + $steps));
        $g = max(0, min(255, hexdec(substr($hex, 2, 2)) + $steps));
        $b = max(0, min(255, hexdec(substr($hex, 4, 2)) + $steps));

        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT)
            . str_pad(dechex($g), 2, '0', STR_PAD_LEFT)
            . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }
}
