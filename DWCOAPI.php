<?php

/**
 * DangoPanel API — dot-notation access to framework options.
 *
 * Provides static helpers to read and write settings of a host plugin from
 * anywhere, with registered defaults.
 *
 * @package DangoPanel
 */

defined('ABSPATH') || exit();

class DWCOPanel
{
    /**
     * Registered defaults keyed by option name.
     *
     * @var array<string, array>
     */
    private static $defaults = [];

    /**
     * Register default values for an option.
     *
     * @param string $option_name Option name.
     * @param array  $defaults    Associative array of default values.
     */
    public static function registerDefaults($option_name, array $defaults)
    {
        self::$defaults[$option_name] = $defaults;
    }

    /**
     * Get a value from an option using dot notation.
     *
     * When the key is missing from the stored option, the value is looked up in
     * the registered defaults for the same option name; if that is also missing,
     * $default is returned.
     *
     * @param string $option_name Option name.
     * @param string $key         Dot-notation key (e.g. "general.title").
     * @param mixed  $default     Fallback value when no stored/default value exists.
     * @return mixed
     */
    public static function get($option_name, $key, $default = null)
    {
        $settings = get_option($option_name, []);

        if (!is_array($settings)) {
            $settings = [];
        }

        // Return the registered default only when the key is genuinely absent,
        // so an intentionally empty stored value is preserved.
        $resolved = self::pluck($settings, $key, '___DWCO_NOT_FOUND___');

        if ($resolved !== '___DWCO_NOT_FOUND___') {
            return $resolved;
        }

        if (isset(self::$defaults[$option_name])) {
            return self::pluck(self::$defaults[$option_name], $key, $default);
        }

        return $default;
    }

    /**
     * Determine whether a key exists in the stored option.
     *
     * @param string $option_name Option name.
     * @param string $key         Dot-notation key.
     * @return bool
     */
    public static function has($option_name, $key)
    {
        $settings = get_option($option_name, []);

        if (!is_array($settings)) {
            return false;
        }

        return self::pluck($settings, $key, '___DWCO_NOT_FOUND___') !== '___DWCO_NOT_FOUND___';
    }

    /**
     * Set a value in an option using dot notation.
     *
     * Missing intermediate segments are created as arrays. Non-array stored
     * options are replaced by an empty array before writing.
     *
     * @param string $option_name Option name.
     * @param string $key         Dot-notation key.
     * @param mixed  $value       Value to store.
     * @return bool
     */
    public static function set($option_name, $key, $value)
    {
        $settings = get_option($option_name, []);

        if (!is_array($settings)) {
            $settings = [];
        }

        $keys = explode('.', $key);
        $ref  = &$settings;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $ref[$k] = $value;
                break;
            }

            if (!isset($ref[$k]) || !is_array($ref[$k])) {
                $ref[$k] = [];
            }

            $ref = &$ref[$k];
        }

        unset($ref);

        return update_option($option_name, $settings);
    }

    /**
     * Delete a key from an option using dot notation.
     *
     * @param string $option_name Option name.
     * @param string $key         Dot-notation key.
     * @return bool True on write, false when the path does not exist.
     */
    public static function delete($option_name, $key)
    {
        $settings = get_option($option_name, []);

        if (!is_array($settings)) {
            return false;
        }

        $keys = explode('.', $key);
        $ref  = &$settings;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                unset($ref[$k]);
                break;
            }

            if (!isset($ref[$k]) || !is_array($ref[$k])) {
                return false;
            }

            $ref = &$ref[$k];
        }

        unset($ref);

        return update_option($option_name, $settings);
    }

    /**
     * Get all settings for an option.
     *
     * @param string $option_name Option name.
     * @return array
     */
    public static function all($option_name)
    {
        $settings = get_option($option_name, []);

        return is_array($settings) ? $settings : [];
    }

    /**
     * Return the running framework version.
     *
     * @return string
     */
    public static function version()
    {
        return defined('DWCO_PANEL_VERSION') ? DWCO_PANEL_VERSION : '1.0.0';
    }

    /**
     * Return the framework directory (trailing-slashed path).
     *
     * Prefers DWCO_PANEL_DIR (defined by the standalone plugin) so that host
     * plugins can locate template/ and assets/ even when they loaded their own
     * copy of the classes.
     *
     * @return string
     */
    public static function frameworkDir()
    {
        if (defined('DWCO_PANEL_DIR')) {
            return trailingslashit(wp_normalize_path(DWCO_PANEL_DIR));
        }

        return trailingslashit(wp_normalize_path(dirname(__FILE__)));
    }

    /**
     * Whether the framework was loaded from the standalone DangoPanel plugin.
     *
     * DWCO_PANEL_FILE is only defined by dango-panel.php, so its presence is a
     * reliable indicator.
     *
     * @return bool
     */
    public static function isStandalone()
    {
        return defined('DWCO_PANEL_FILE');
    }

    /**
     * Ensure the framework classes are loaded and return the framework directory.
     *
     * Resolution order:
     *   1. Classes already loaded (from any source) → return frameworkDir().
     *   2. The host directory contains its own copy → load it, return that path.
     *   3. A DWCOPanelInstaller is available → ask it to ensure(), return frameworkDir().
     *   4. Otherwise → return false so the caller can display an admin notice.
     *
     * @param string $host_dir Host settings directory (with trailing slash).
     * @return string|false Framework directory with trailing slash, or false.
     */
    public static function ensureFramework($host_dir)
    {
        if (class_exists('DWCOSettingsSetup')) {
            return self::frameworkDir();
        }

        $host_dir = trailingslashit(wp_normalize_path($host_dir));
        if (file_exists($host_dir . 'DWCOSettingsSetup.php')) {
            require_once $host_dir . 'DWCOSettingsSetup.php';
            if (class_exists('DWCOSettingsSetup')) {
                return $host_dir;
            }
        }

        if (class_exists('DWCOPanelInstaller')) {
            DWCOPanelInstaller::ensure();
            if (class_exists('DWCOSettingsSetup')) {
                return self::frameworkDir();
            }
        }

        return false;
    }

    /**
     * Read a nested value from an array using dot notation.
     *
     * Returns $default only when a segment is missing; empty strings, null and
     * empty arrays are returned as stored.
     *
     * @param array  $array   Source array.
     * @param string $key     Dot-notation key.
     * @param mixed  $default Fallback when a segment is missing.
     * @return mixed
     */
    private static function pluck($array, $key, $default = null)
    {
        $keys  = explode('.', $key);
        $value = $array;

        foreach ($keys as $k) {
            if (is_array($value) && array_key_exists($k, $value)) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }

        return $value;
    }
}
