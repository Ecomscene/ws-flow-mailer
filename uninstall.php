<?php
/**
 * Uninstall handler.
 *
 * WordPress cannot ask a question during uninstall, so this respects the
 * "Verwijder alle data bij deïnstallatie" checkbox on the settings page.
 * Default is OFF: tables and options are kept unless the user opted in.
 *
 * @package WS_Flow_Mailer
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wsfm_settings = get_option( 'wsfm_settings', array() );

if ( empty( $wsfm_settings['delete_on_uninstall'] ) ) {
	// User did not opt in to data removal — leave everything in place.
	return;
}

global $wpdb;

// Drop plugin tables.
foreach ( array( 'wsfm_flows', 'wsfm_queue', 'wsfm_log', 'wsfm_templates', 'wsfm_suppression', 'wsfm_cart_tracking', 'wsfm_identity_map' ) as $wsfm_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$wsfm_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Remove options (incl. encrypted secrets) and transients.
delete_option( 'wsfm_settings' );
delete_option( 'wsfm_secrets' );
delete_option( 'wsfm_db_version' );
delete_option( 'wsfm_plugin_version' );
delete_option( 'wsfm_sns_subscribe_url' );
delete_option( 'wsfm_sns_status' );
delete_transient( 'wsfm_github_release' );

// Unschedule any Action Scheduler hooks registered by the flow engine.
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'wsfm_process_queue' );
	as_unschedule_all_actions( 'wsfm_check_abandoned_carts' );
}
