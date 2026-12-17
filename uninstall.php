<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
if ( ! get_option( 'wam_delete_data' ) ) { return; }
global $wpdb;
$prefix = $wpdb->prefix . 'wam_';
foreach ( array( 'placements', 'durations', 'prices', 'packages', 'slots', 'analytics' ) as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$prefix}{$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
delete_option( 'wam_settings' );
delete_option( 'wam_product_id' );
delete_option( 'wam_db_version' );
