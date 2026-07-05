<?php
/**
 * Plugin Name: WS Flow Mailer
 * Plugin URI: https://github.com/Ecomscene/ws-flow-mailer
 * Description: WooCommerce e-mail automation flows (abandoned cart, order follow-up) via een configureerbare provider (Amazon SES, later Brevo/Resend).
 * Version: 0.1.0
 * Author: Ecomscene
 * Text Domain: ws-flow-mailer
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 *
 * @package WS_Flow_Mailer
 */

defined( 'ABSPATH' ) || exit;

define( 'WSFM_VERSION', '0.1.0' );
define( 'WSFM_PLUGIN_FILE', __FILE__ );
define( 'WSFM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WSFM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'WSFM_GITHUB_REPO' ) ) {
	define( 'WSFM_GITHUB_REPO', 'Ecomscene/ws-flow-mailer' );
}

// Core includes.
require_once WSFM_PLUGIN_DIR . 'includes/class-install.php';
require_once WSFM_PLUGIN_DIR . 'includes/class-credentials.php';
require_once WSFM_PLUGIN_DIR . 'includes/class-mail-provider.php';
require_once WSFM_PLUGIN_DIR . 'includes/class-sigv4.php';
require_once WSFM_PLUGIN_DIR . 'includes/providers/class-provider-ses.php';
require_once WSFM_PLUGIN_DIR . 'includes/providers/class-provider-brevo.php';
require_once WSFM_PLUGIN_DIR . 'includes/class-admin-settings.php';
require_once WSFM_PLUGIN_DIR . 'includes/class-updater.php';

register_activation_hook( __FILE__, array( 'WSFM_Install', 'activate' ) );

/**
 * Declare compatibility with WooCommerce HPOS (custom order tables).
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Bootstrap the plugin after all plugins are loaded.
 */
function wsfm_init() {
	// Run schema upgrades when the plugin was updated without re-activation.
	WSFM_Install::maybe_upgrade();

	// Updater hooks must also run outside wp-admin so cron-based update
	// checks (wp_update_plugins) can see new releases.
	new WSFM_Updater();

	if ( is_admin() ) {
		new WSFM_Admin_Settings();
	}
}
add_action( 'plugins_loaded', 'wsfm_init' );

/**
 * Warn (non-blocking) when WooCommerce is not active. The settings page
 * still works so credentials can be configured up front.
 */
function wsfm_woocommerce_missing_notice() {
	if ( class_exists( 'WooCommerce' ) ) {
		return;
	}
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'WS Flow Mailer: WooCommerce is niet actief. Flows worden pas uitgevoerd zodra WooCommerce actief is.', 'ws-flow-mailer' );
	echo '</p></div>';
}
add_action( 'admin_notices', 'wsfm_woocommerce_missing_notice' );
