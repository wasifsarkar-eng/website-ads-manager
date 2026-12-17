<?php
namespace WebsiteAdsManager;
defined( 'ABSPATH' ) || exit;

class Plugin {
	public function boot(): void {
		Installer::upgrade();
		load_plugin_textdomain( 'website-ads-manager', false, dirname( plugin_basename( WAM_FILE ) ) . '/languages' );
		( new Admin() )->hooks();
		( new Woo() )->hooks();
		( new Frontend() )->hooks();
		( new Analytics() )->hooks();
		add_action( 'init', array( $this, 'post_type' ) );
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( 'wam_daily_maintenance', array( $this, 'expire' ) );
	}
	public function post_type(): void { register_post_type( 'wam_ad', array( 'label' => __( 'Advertisements', 'website-ads-manager' ), 'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'supports' => array( 'title', 'thumbnail' ), 'capability_type' => 'post', 'map_meta_cap' => true ) ); }
	public function schedule(): void { if ( ! wp_next_scheduled( 'wam_daily_maintenance' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wam_daily_maintenance' ); } }
	public function expire(): void { global $wpdb; $p = $wpdb->prefix . 'wam_'; $now = current_time( 'mysql', true ); $ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$p}packages WHERE status='active' AND expires_at < %s", $now ) ); foreach ( $ids as $id ) { $wpdb->update( $p . 'packages', array( 'status' => 'expired' ), array( 'id' => $id ) ); $ads = $wpdb->get_col( $wpdb->prepare( "SELECT ad_id FROM {$p}slots WHERE package_id=%d AND ad_id IS NOT NULL", $id ) ); foreach ( $ads as $ad ) { update_post_meta( $ad, '_wam_status', 'expired' ); wp_update_post( array( 'ID' => $ad, 'post_status' => 'draft' ) ); do_action( 'wam_ad_expired', $ad ); } } }
}
