<?php
/**
 * Theme updates from GitHub releases.
 *
 * WordPress asks every installed theme for updates about twice a day. This
 * adds one server-side request to the GitHub API for the latest published
 * release of the theme's repository. When its tag (for example "1.5.6" or
 * "v1.5.6") is newer than the installed version, the normal Update button
 * appears under Dashboard > Updates and Appearance > Themes. Visitors' browsers
 * never contact GitHub, and nothing about the site is sent beyond a plain
 * request with a generic User-Agent.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! defined( 'IAO_UPDATE_REPO' ) ) {
    define( 'IAO_UPDATE_REPO', 'pkohtz/ink-and-ornament' );
}

/**
 * Latest published GitHub release, cached. Returns an array with version,
 * package and url, or an empty array when there is none or GitHub failed.
 */
function iao_latest_release( $force = false ) {
    $cache_key = 'iao_github_release';
    if ( ! $force ) {
        $cached = get_site_transient( $cache_key );
        if ( is_array( $cached ) ) { return $cached; }
    }

    $release  = array();
    $response = wp_remote_get(
        'https://api.github.com/repos/' . IAO_UPDATE_REPO . '/releases/latest',
        array(
            'timeout' => 10,
            'headers' => array(
                'Accept'     => 'application/vnd.github+json',
                'User-Agent' => 'Ink-and-Ornament-theme-updater',
            ),
        )
    );

    if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( is_array( $data ) && ! empty( $data['tag_name'] ) && ! empty( $data['zipball_url'] )
            && empty( $data['draft'] ) && empty( $data['prerelease'] ) ) {
            $version = ltrim( (string) $data['tag_name'], 'vV' );
            if ( preg_match( '/^\d+(\.\d+)*$/', $version ) ) {
                $release = array(
                    'version' => $version,
                    'package' => esc_url_raw( $data['zipball_url'] ),
                    'url'     => isset( $data['html_url'] ) ? esc_url_raw( $data['html_url'] ) : '',
                );
            }
        }
    }

    // Recheck sooner after a failure so a GitHub hiccup does not hide an update for long.
    set_site_transient( $cache_key, $release, $release ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
    return $release;
}

/** Adds this theme to WordPress's list of available theme updates. */
function iao_check_for_update( $transient ) {
    if ( ! is_object( $transient ) ) { return $transient; }

    $slug    = get_template();
    $current = wp_get_theme( $slug )->get( 'Version' );
    // "Check again" on Dashboard > Updates should not wait for the cache.
    $force   = is_admin() && isset( $_GET['force-check'] ); // phpcs:ignore WordPress.Security.NonceVerification
    $release = iao_latest_release( $force );

    if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) { $transient->response = array(); }
    if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) { $transient->no_update = array(); }

    // Never let a same-named theme from WordPress.org replace this one.
    unset( $transient->response[ $slug ], $transient->no_update[ $slug ] );

    $item = array(
        'theme'        => $slug,
        'new_version'  => $current,
        'url'          => 'https://github.com/' . IAO_UPDATE_REPO,
        'package'      => '',
        'requires'     => '',
        'requires_php' => '',
    );

    if ( $release && version_compare( $release['version'], $current, '>' ) ) {
        $item['new_version'] = $release['version'];
        $item['package']     = $release['package'];
        if ( $release['url'] ) { $item['url'] = $release['url']; }
        $transient->response[ $slug ] = $item;
    } else {
        $transient->no_update[ $slug ] = $item;
    }
    return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'iao_check_for_update' );

/**
 * GitHub's zip unpacks into a folder like "pkohtz-ink-and-ornament-1a2b3c4".
 * Rename it to the installed theme's folder so the update replaces this theme
 * instead of installing a second copy.
 */
function iao_fix_update_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
    global $wp_filesystem;
    if ( is_wp_error( $source ) || empty( $hook_extra['theme'] ) || get_template() !== $hook_extra['theme'] ) {
        return $source;
    }
    $wanted = trailingslashit( $remote_source ) . $hook_extra['theme'];
    if ( untrailingslashit( $source ) === $wanted ) { return $source; }
    if ( ! $wp_filesystem || ! $wp_filesystem->move( untrailingslashit( $source ), $wanted, true ) ) {
        return new WP_Error( 'iao_update_folder', __( 'The theme update could not be unpacked into the right folder.', 'ink-and-ornament' ) );
    }
    return trailingslashit( $wanted );
}
add_filter( 'upgrader_source_selection', 'iao_fix_update_folder', 10, 4 );

/** After an update installs, forget the cached release so the notice clears. */
function iao_clear_update_cache( $upgrader, $options ) {
    if ( isset( $options['type'] ) && 'theme' === $options['type'] ) {
        delete_site_transient( 'iao_github_release' );
    }
}
add_action( 'upgrader_process_complete', 'iao_clear_update_cache', 10, 2 );
