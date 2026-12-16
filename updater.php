
<?php
/**
 * DangoPanel Auto Updater
 * GitHub Releases + Personal Hosting Fallback
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class DangoPanel_Auto_Updater {

    const PLUGIN_FILE = 'dango-panel/dango-panel.php';
    const PLUGIN_SLUG = 'dango-panel';

    const GITHUB_USER = 'dangowebco';
    const GITHUB_REPO = 'DangoPanel-wordpress-framework';

    const FALLBACK_URL = 'https://dl.dangoweb.ir/dangopanel/dango-panel-{version}.zip';

    const CACHE_KEY = 'dangopanel_updater_release_v3';

    public function __construct() {

        add_filter(
            'pre_set_site_transient_update_plugins',
            [ $this, 'check_update' ]
        );

        add_filter(
            'plugins_api',
            [ $this, 'plugin_info' ],
            20,
            3
        );

        add_filter(
            'upgrader_pre_download',
            [ $this, 'fallback_download' ],
            10,
            4
        );
    }

    /**
     * Read requirements from the main plugin header.
     */
    private function get_plugin_requirements() {

        $plugin_path = WP_PLUGIN_DIR . '/' . self::PLUGIN_FILE;

        if ( ! file_exists( $plugin_path ) ) {
            return [];
        }

        $headers = get_file_data(
            $plugin_path,
            [
                'requires'     => 'Requires at least',
                'requires_php' => 'Requires PHP',
            ],
            'plugin'
        );

        $requirements = [];

        if ( ! empty( $headers['requires'] ) ) {
            $requirements['requires'] = $headers['requires'];
        }

        if ( ! empty( $headers['requires_php'] ) ) {
            $requirements['requires_php'] = $headers['requires_php'];
        }

        return $requirements;
    }

    /**
     * Check for plugin updates.
     */
    public function check_update( $transient ) {

        if ( empty( $transient->checked ) ) {
            return $transient;
        }

        $installed_version = $transient->checked[ self::PLUGIN_FILE ] ?? null;

        if ( ! $installed_version ) {
            return $transient;
        }

        $latest = $this->get_latest_release();

        if ( ! $latest ) {
            return $transient;
        }

        if (
            version_compare(
                $latest['version'],
                $installed_version,
                '<='
            )
        ) {
            return $transient;
        }

        $sources = $this->get_download_sources( $latest );

        if ( empty( $sources ) ) {
            return $transient;
        }

        $update_data = [
            'slug'        => self::PLUGIN_SLUG,
            'plugin'      => self::PLUGIN_FILE,
            'new_version' => $latest['version'],
            'url'         => 'https://github.com/' . self::GITHUB_USER . '/' . self::GITHUB_REPO,
            'package'     => $sources[0],
        ];

        $update_data = array_merge(
            $update_data,
            $this->get_plugin_requirements()
        );

        $transient->response[ self::PLUGIN_FILE ] = (object) $update_data;

        return $transient;
    }

    /**
     * Plugin information modal.
     */
    public function plugin_info( $result, $action, $args ) {

        if (
            'plugin_information' !== $action ||
            empty( $args->slug ) ||
            self::PLUGIN_SLUG !== $args->slug
        ) {
            return $result;
        }

        $latest = $this->get_latest_release();

        if ( ! $latest ) {
            return $result;
        }

        $sources = $this->get_download_sources( $latest );

        if ( empty( $sources ) ) {
            return $result;
        }

        $info = [
            'name'          => 'DangoPanel',
            'slug'          => self::PLUGIN_SLUG,
            'version'       => $latest['version'],

            'author'        => sprintf(
                '<a href="%s">%s</a>',
                esc_url( 'https://github.com/' . self::GITHUB_USER ),
                esc_html__( 'DangoWeb', 'dango-panel' )
            ),

            'homepage'      => 'https://github.com/' . self::GITHUB_USER . '/' . self::GITHUB_REPO,

            'download_link' => $sources[0],

            'sections'      => [
                'description' => __(
                    'Dango Panel Framework; an infrastructure for developing WordPress plugins.',
                    'dango-panel'
                ),

                'changelog'   => ! empty( $latest['body'] )
                    ? wp_kses_post( $latest['body'] )
                    : __( 'Update Dango Panel', 'dango-panel' ),
            ],
        ];

        return (object) array_merge(
            $info,
            $this->get_plugin_requirements()
        );
    }

    /**
     * Get latest GitHub release.
     */
    private function get_latest_release() {

        $cached = get_transient( self::CACHE_KEY );

        if ( false !== $cached ) {
            return $cached ?: null;
        }

        $api_url = sprintf(
            'https://api.github.com/repos/%s/%s/releases/latest',
            self::GITHUB_USER,
            self::GITHUB_REPO
        );

        $response = wp_remote_get(
            $api_url,
            [
                'timeout' => 15,
                'headers' => [
                    'Accept'     => 'application/vnd.github+json',
                    'User-Agent' => 'WordPress-DangoPanel-Updater',
                ],
            ]
        );

        if (
            is_wp_error( $response ) ||
            200 !== wp_remote_retrieve_response_code( $response )
        ) {
            set_transient(
                self::CACHE_KEY,
                false,
                15 * MINUTE_IN_SECONDS
            );

            return null;
        }

        $data = json_decode(
            wp_remote_retrieve_body( $response ),
            true
        );

        if (
            ! is_array( $data ) ||
            empty( $data['tag_name'] ) ||
            ! empty( $data['draft'] ) ||
            ! empty( $data['prerelease'] )
        ) {
            set_transient(
                self::CACHE_KEY,
                false,
                15 * MINUTE_IN_SECONDS
            );

            return null;
        }

        $version = preg_replace(
            '/^v/i',
            '',
            $data['tag_name']
        );

        if (
            ! $version ||
            ! preg_match( '/^[0-9][0-9A-Za-z.+-]*$/', $version )
        ) {
            set_transient(
                self::CACHE_KEY,
                false,
                15 * MINUTE_IN_SECONDS
            );

            return null;
        }

        $release = [
            'version' => $version,
            'assets'  => ! empty( $data['assets'] ) && is_array( $data['assets'] )
                ? $data['assets']
                : [],
            'body'    => $data['body'] ?? '',
        ];

        set_transient(
            self::CACHE_KEY,
            $release,
            6 * HOUR_IN_SECONDS
        );

        return $release;
    }

    /**
     * Check whether a URL is accessible.
     *
     * HEAD is attempted first.
     * If HEAD is unsupported, use a small ranged GET request.
     */
    private function is_url_available( $url ) {

        $response = wp_remote_head(
            $url,
            [
                'timeout'     => 10,
                'redirection' => 5,
                'user-agent'  => 'WordPress-DangoPanel-Updater',
            ]
        );

        if ( ! is_wp_error( $response ) ) {

            $code = wp_remote_retrieve_response_code( $response );

            if ( $code >= 200 && $code < 300 ) {
                return true;
            }

            // A server may not support HEAD.
            if ( ! in_array( $code, [ 403, 405, 501 ], true ) ) {
                return false;
            }
        }

        $response = wp_remote_get(
            $url,
            [
                'timeout'             => 15,
                'redirection'         => 5,
                'limit_response_size' => 1,
                'headers'             => [
                    'Range' => 'bytes=0-0',
                ],
                'user-agent'          => 'WordPress-DangoPanel-Updater',
            ]
        );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $code = wp_remote_retrieve_response_code( $response );

        return in_array( $code, [ 200, 206 ], true );
    }

    /**
     * Get valid download sources.
     *
     * Priority:
     * 1. Exact GitHub Release asset.
     * 2. Personal hosting fallback.
     */
    private function get_download_sources( $release ) {

        $sources = [];

        $version = $release['version'];

        $expected_filename = 'dango-panel-' . $version . '.zip';

        // 1. GitHub Release asset.
        if ( ! empty( $release['assets'] ) ) {

            foreach ( $release['assets'] as $asset ) {

                if (
                    empty( $asset['name'] ) ||
                    empty( $asset['browser_download_url'] ) ||
                    $expected_filename !== $asset['name']
                ) {
                    continue;
                }

                $asset_url = esc_url_raw(
                    $asset['browser_download_url']
                );

                $parsed_url = wp_parse_url( $asset_url );

                if (
                    empty( $parsed_url['scheme'] ) ||
                    'https' !== strtolower( $parsed_url['scheme'] ) ||
                    empty( $parsed_url['host'] ) ||
                    'github.com' !== strtolower( $parsed_url['host'] ) ||
                    empty( $parsed_url['path'] ) ||
                    false === strpos(
                        $parsed_url['path'],
                        '/' . self::GITHUB_USER . '/' . self::GITHUB_REPO . '/releases/download/'
                    )
                ) {
                    continue;
                }

                $sources[] = $asset_url;

                break;
            }
        }

        // 2. Personal hosting fallback.
        $fallback_url = str_replace(
            '{version}',
            rawurlencode( $version ),
            self::FALLBACK_URL
        );

        $fallback_url = esc_url_raw( $fallback_url );

        $parsed_fallback = wp_parse_url( $fallback_url );

        if (
            ! empty( $parsed_fallback['scheme'] ) &&
            'https' === strtolower( $parsed_fallback['scheme'] ) &&
            ! empty( $parsed_fallback['host'] ) &&
            'dl.dangoweb.ir' === strtolower( $parsed_fallback['host'] ) &&
            ! empty( $parsed_fallback['path'] ) &&
            $this->is_url_available( $fallback_url )
        ) {
            $sources[] = $fallback_url;
        }

        return array_values( array_unique( $sources ) );
    }

    /**
     * Try download sources in order.
     *
     * If the primary source fails, try the next source.
     */
    public function fallback_download( $reply, $package, $upgrader, $hook_extra ) {

        if ( ! empty( $reply ) ) {
            return $reply;
        }

        if ( ! $this->is_target_update( $hook_extra ) ) {
            return $reply;
        }

        $latest = $this->get_latest_release();

        if ( ! $latest ) {
            return $reply;
        }

        $sources = $this->get_download_sources( $latest );

        if ( empty( $sources ) ) {
            return $reply;
        }

        // Try the package selected by WordPress first.
        $ordered_sources = [];

        if ( in_array( $package, $sources, true ) ) {
            $ordered_sources[] = $package;
        }

        foreach ( $sources as $source ) {
            if ( ! in_array( $source, $ordered_sources, true ) ) {
                $ordered_sources[] = $source;
            }
        }

        if ( ! function_exists( 'download_url' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $errors = [];

        foreach ( $ordered_sources as $source ) {

            $download = download_url( $source, 300 );

            if ( ! is_wp_error( $download ) ) {
                return $download;
            }

            $errors[] = $download->get_error_message();
        }

        return new WP_Error(
            'dangopanel_download_failed',
            sprintf(
                /* translators: %s: download error messages */
                __( 'DangoPanel update download failed. %s', 'dango-panel' ),
                implode( ' | ', $errors )
            )
        );
    }

    /**
     * Ensure this is an update for DangoPanel.
     */
    private function is_target_update( $hook_extra ) {

        if ( empty( $hook_extra ) || ! is_array( $hook_extra ) ) {
            return false;
        }

        if (
            ! empty( $hook_extra['plugin'] ) &&
            self::PLUGIN_FILE === $hook_extra['plugin']
        ) {
            return true;
        }

        if (
            ! empty( $hook_extra['plugins'] ) &&
            is_array( $hook_extra['plugins'] ) &&
            in_array( self::PLUGIN_FILE, $hook_extra['plugins'], true )
        ) {
            return true;
        }

        return false;
    }
}

/**
 * Initialize updater.
 */
if ( is_admin() ) {
    new DangoPanel_Auto_Updater();
}
