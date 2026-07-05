<?php
/**
 * Self-updater via public GitHub releases (no token).
 *
 * Reads releases/latest, caches for 12 hours, and offers the release asset
 * zip through the normal WordPress update flow.
 *
 * @package WS_Flow_Mailer
 */

defined( 'ABSPATH' ) || exit;

class WSFM_Updater {

	const CACHE_KEY = 'wsfm_github_release';
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/** @var string plugin basename, e.g. ws-flow-mailer/ws-flow-mailer.php */
	private $basename;

	public function __construct() {
		$this->basename = plugin_basename( WSFM_PLUGIN_FILE );

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugins_api' ), 10, 3 );
	}

	/**
	 * Fetch the latest release from GitHub, cached 12h.
	 *
	 * @return object|false Object with version + package url, or false.
	 */
	private function get_latest_release() {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) {
			return $cached;
		}

		$response = wp_remote_get(
			'https://api.github.com/repos/' . WSFM_GITHUB_REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array( 'Accept' => 'application/vnd.github+json' ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			// Cache the failure briefly so a broken API doesn't slow wp-admin.
			set_transient( self::CACHE_KEY, 0, HOUR_IN_SECONDS );
			return false;
		}

		$release = json_decode( wp_remote_retrieve_body( $response ) );
		if ( empty( $release->tag_name ) ) {
			set_transient( self::CACHE_KEY, 0, HOUR_IN_SECONDS );
			return false;
		}

		// Prefer the built zip asset; fall back to the source zipball.
		$package = ! empty( $release->zipball_url ) ? $release->zipball_url : '';
		if ( ! empty( $release->assets ) ) {
			foreach ( $release->assets as $asset ) {
				if ( ! empty( $asset->browser_download_url ) && substr( $asset->name, -4 ) === '.zip' ) {
					$package = $asset->browser_download_url;
					break;
				}
			}
		}

		$data = (object) array(
			'version' => ltrim( $release->tag_name, 'v' ),
			'package' => $package,
			'url'     => ! empty( $release->html_url ) ? $release->html_url : 'https://github.com/' . WSFM_GITHUB_REPO,
			'body'    => ! empty( $release->body ) ? $release->body : '',
		);

		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );
		return $data;
	}

	/**
	 * Inject our update into the plugins update transient.
	 *
	 * @param object $transient Update transient.
	 * @return object
	 */
	public function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$release = $this->get_latest_release();
		if ( ! $release || ! $release->package ) {
			return $transient;
		}

		if ( version_compare( $release->version, WSFM_VERSION, '>' ) ) {
			$transient->response[ $this->basename ] = (object) array(
				'slug'        => dirname( $this->basename ),
				'plugin'      => $this->basename,
				'new_version' => $release->version,
				'url'         => $release->url,
				'package'     => $release->package,
			);
		}

		return $transient;
	}

	/**
	 * Provide details for the "View version x.y.z details" popup.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   API args.
	 * @return false|object
	 */
	public function plugins_api( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || dirname( $this->basename ) !== $args->slug ) {
			return $result;
		}

		$release = $this->get_latest_release();
		if ( ! $release ) {
			return $result;
		}

		return (object) array(
			'name'          => 'WS Flow Mailer',
			'slug'          => $args->slug,
			'version'       => $release->version,
			'homepage'      => $release->url,
			'download_link' => $release->package,
			'sections'      => array(
				'description' => wpautop( esc_html( $release->body ) ),
			),
		);
	}
}
