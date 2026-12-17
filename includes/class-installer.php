<?php
namespace WebsiteAdsManager;

defined( 'ABSPATH' ) || exit;

class Installer {
	public static function activate(): void {
		self::create_tables();
		self::upgrade();

		global $wpdb;
		$p = $wpdb->prefix . 'wam_';
		add_option( 'wam_settings', array( 'start_mode' => 'payment', 'inventory_model' => 'package', 'link_target' => '_blank', 'sponsored' => 1, 'require_approval' => 1 ) );
		add_role( 'advertiser', __( 'Advertiser', 'website-ads-manager' ), array( 'read' => true ) );

		if ( $role = get_role( 'administrator' ) ) {
			foreach ( array( 'wam_manage_placements', 'wam_manage_packages', 'wam_manage_ads', 'wam_manage_inventory', 'wam_view_logs' ) as $cap ) {
				$role->add_cap( $cap );
			}
		}

		if ( ! $wpdb->get_var( "SELECT COUNT(*) FROM {$p}durations" ) ) {
			$wpdb->insert( $p . 'durations', array( 'label' => '7 days', 'days' => 7 ) );
			$wpdb->insert( $p . 'durations', array( 'label' => '30 days', 'days' => 30 ) );
		}
	}

	public static function upgrade(): void {
		self::create_tables();
		self::ensure_placement_columns();

		$settings = (array) get_option( 'wam_settings', array() );
		if ( ! array_key_exists( 'require_approval', $settings ) ) {
			$settings['require_approval'] = 1;
			update_option( 'wam_settings', $settings );
		}

		update_option( 'wam_db_version', WAM_VERSION );
	}

	private static function create_tables(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix . 'wam_';

		dbDelta( "CREATE TABLE {$p}placements (
id bigint unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL,
slug varchar(100) NOT NULL,
description text NULL,
status varchar(20) NOT NULL DEFAULT 'active',
desktop_width int unsigned NOT NULL DEFAULT 0,
desktop_height int unsigned NOT NULL DEFAULT 0,
mobile_width int unsigned NOT NULL DEFAULT 0,
mobile_height int unsigned NOT NULL DEFAULT 0,
max_file_size bigint unsigned NOT NULL DEFAULT 5242880,
allowed_types varchar(255) NOT NULL DEFAULT 'image/jpeg,image/png,image/webp',
min_quantity int unsigned NOT NULL DEFAULT 1,
max_quantity int unsigned NOT NULL DEFAULT 100,
inventory int NOT NULL DEFAULT 0,
rotation varchar(20) NOT NULL DEFAULT 'random',
display_mode varchar(30) NOT NULL DEFAULT 'manual',
paragraph_after int unsigned NOT NULL DEFAULT 2,
label_text varchar(100) NOT NULL DEFAULT 'Advertisement',
device_target varchar(20) NOT NULL DEFAULT 'all',
mobile_required tinyint(1) NOT NULL DEFAULT 0,
alt_required tinyint(1) NOT NULL DEFAULT 1,
PRIMARY KEY  (id),
UNIQUE KEY slug (slug),
KEY status (status),
KEY display_mode (display_mode)
) $c;" );

		dbDelta( "CREATE TABLE {$p}durations (
id bigint unsigned NOT NULL AUTO_INCREMENT,
label varchar(100) NOT NULL,
days int unsigned NOT NULL,
status varchar(20) NOT NULL DEFAULT 'active',
PRIMARY KEY  (id),
UNIQUE KEY days (days)
) $c;" );

		dbDelta( "CREATE TABLE {$p}prices (
id bigint unsigned NOT NULL AUTO_INCREMENT,
placement_id bigint unsigned NOT NULL,
duration_id bigint unsigned NOT NULL,
price decimal(19,4) NOT NULL,
sale_price decimal(19,4) NULL,
sale_start datetime NULL,
sale_end datetime NULL,
discount_percent decimal(7,2) NOT NULL DEFAULT 0,
PRIMARY KEY  (id),
UNIQUE KEY placement_duration (placement_id,duration_id)
) $c;" );

		dbDelta( "CREATE TABLE {$p}packages (
id bigint unsigned NOT NULL AUTO_INCREMENT,
user_id bigint unsigned NOT NULL,
order_id bigint unsigned NOT NULL,
order_item_id bigint unsigned NOT NULL,
placement_id bigint unsigned NOT NULL,
quantity int unsigned NOT NULL,
duration_days int unsigned NOT NULL,
price decimal(19,4) NOT NULL,
status varchar(20) NOT NULL DEFAULT 'pending',
purchased_at datetime NOT NULL,
activated_at datetime NULL,
starts_at datetime NULL,
expires_at datetime NULL,
previous_package_id bigint unsigned NULL,
PRIMARY KEY  (id),
UNIQUE KEY order_item (order_item_id),
KEY user_status (user_id,status),
KEY placement_status (placement_id,status),
KEY expiry (expires_at)
) $c;" );

		dbDelta( "CREATE TABLE {$p}slots (
id bigint unsigned NOT NULL AUTO_INCREMENT,
package_id bigint unsigned NOT NULL,
placement_id bigint unsigned NOT NULL,
ad_id bigint unsigned NULL,
status varchar(20) NOT NULL DEFAULT 'available',
PRIMARY KEY  (id),
KEY package_status (package_id,status),
KEY ad (ad_id)
) $c;" );

		dbDelta( "CREATE TABLE {$p}analytics (
id bigint unsigned NOT NULL AUTO_INCREMENT,
ad_id bigint unsigned NOT NULL,
event_date date NOT NULL,
impressions bigint unsigned NOT NULL DEFAULT 0,
clicks bigint unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (id),
UNIQUE KEY ad_day (ad_id,event_date),
KEY event_date (event_date)
) $c;" );

		dbDelta( "CREATE TABLE {$p}plans (
id bigint unsigned NOT NULL AUTO_INCREMENT,
name varchar(191) NOT NULL,
slug varchar(100) NOT NULL,
placement_id bigint unsigned NOT NULL,
duration_id bigint unsigned NOT NULL,
quantity int unsigned NOT NULL DEFAULT 1,
price decimal(19,4) NOT NULL DEFAULT 0,
status varchar(20) NOT NULL DEFAULT 'active',
description text NULL,
PRIMARY KEY  (id),
UNIQUE KEY slug (slug),
KEY status (status)
) $c;" );
	}

	private static function ensure_placement_columns(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'wam_placements';
		$columns = array(
			'display_mode'    => "ALTER TABLE {$table} ADD COLUMN display_mode varchar(30) NOT NULL DEFAULT 'manual' AFTER rotation",
			'paragraph_after' => "ALTER TABLE {$table} ADD COLUMN paragraph_after int unsigned NOT NULL DEFAULT 2 AFTER display_mode",
			'label_text'      => "ALTER TABLE {$table} ADD COLUMN label_text varchar(100) NOT NULL DEFAULT 'Advertisement' AFTER paragraph_after",
			'device_target'   => "ALTER TABLE {$table} ADD COLUMN device_target varchar(20) NOT NULL DEFAULT 'all' AFTER label_text",
		);

		foreach ( $columns as $column => $sql ) {
			if ( ! self::column_exists( $table, $column ) ) {
				$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
		}
	}

	private static function column_exists( string $table, string $column ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $table . ' LIKE %s', $column ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'wam_daily_maintenance' );
	}
}
