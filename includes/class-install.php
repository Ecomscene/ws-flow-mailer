<?php
/**
 * Activation / schema installer for WS Flow Mailer.
 *
 * Creates the four plugin tables via dbDelta and tracks a db version so
 * schema changes in future releases can run without re-activation.
 *
 * @package WS_Flow_Mailer
 */

defined( 'ABSPATH' ) || exit;

class WSFM_Install {

	/**
	 * Bump this when the schema below changes.
	 */
	const DB_VERSION = '1';

	/**
	 * Activation hook: create tables and store versions.
	 */
	public static function activate() {
		self::create_tables();
		update_option( 'wsfm_db_version', self::DB_VERSION );
		update_option( 'wsfm_plugin_version', WSFM_VERSION );
	}

	/**
	 * Re-run dbDelta when the stored db version is behind (plugin updated
	 * via the updater, which does not fire the activation hook).
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'wsfm_db_version' ) !== self::DB_VERSION ) {
			self::activate();
		}
	}

	/**
	 * Create or update all plugin tables via dbDelta.
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		// Flow definitions. `steps` holds a JSON array of
		// { wait_minutes, template_id, stop_condition } objects.
		$sql_flows = "CREATE TABLE {$prefix}wsfm_flows (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL DEFAULT '',
			trigger_type VARCHAR(40) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT 'paused',
			steps LONGTEXT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY trigger_type (trigger_type),
			KEY status (status)
		) $charset_collate;";

		// Active flow instances (one row per customer per triggered flow).
		$sql_queue = "CREATE TABLE {$prefix}wsfm_queue (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			flow_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			order_id BIGINT UNSIGNED NULL DEFAULT NULL,
			cart_hash VARCHAR(64) NULL DEFAULT NULL,
			customer_email VARCHAR(190) NOT NULL DEFAULT '',
			current_step INT UNSIGNED NOT NULL DEFAULT 0,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
			scheduled_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY flow_id (flow_id),
			KEY customer_email (customer_email),
			KEY status_scheduled (status, scheduled_at)
		) $charset_collate;";

		// Send history / delivery log.
		$sql_log = "CREATE TABLE {$prefix}wsfm_log (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			queue_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			template_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
			recipient VARCHAR(190) NOT NULL DEFAULT '',
			status VARCHAR(20) NOT NULL DEFAULT '',
			provider_message_id VARCHAR(190) NULL DEFAULT NULL,
			sent_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY queue_id (queue_id),
			KEY status (status),
			KEY sent_at (sent_at)
		) $charset_collate;";

		// E-mail templates.
		$sql_templates = "CREATE TABLE {$prefix}wsfm_templates (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL DEFAULT '',
			subject VARCHAR(255) NOT NULL DEFAULT '',
			html_body LONGTEXT NULL,
			merge_tags_used TEXT NULL,
			created_at DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id)
		) $charset_collate;";

		dbDelta( $sql_flows );
		dbDelta( $sql_queue );
		dbDelta( $sql_log );
		dbDelta( $sql_templates );
	}
}
