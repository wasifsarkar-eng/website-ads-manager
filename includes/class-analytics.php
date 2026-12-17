<?php
namespace WebsiteAdsManager;
defined( 'ABSPATH' ) || exit;

/** Aggregated ad analytics. No IP address, cookie, user agent, or visitor profile is stored. */
class Analytics {
	public function hooks(): void {
		add_action( 'wp_ajax_wam_track_ad', array( $this, 'track' ) );
		add_action( 'wp_ajax_nopriv_wam_track_ad', array( $this, 'track' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}
	public function assets(): void {
		wp_enqueue_script( 'wam-analytics', plugins_url( 'assets/wam-analytics.js', WAM_FILE ), array(), WAM_VERSION, true );
		wp_localize_script( 'wam-analytics', 'wamAnalytics', array( 'url' => admin_url( 'admin-ajax.php' ) ) );
	}
	public function track(): void {
		$ad_id = absint( $_POST['ad_id'] ?? 0 );
		if ( ! $ad_id && ! empty( $_POST['attachment_id'] ) ) {
			$ads = get_posts( array( 'post_type' => 'wam_ad', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wam_desktop', 'value' => absint( $_POST['attachment_id'] ) ) ) ) );
			$ad_id = $ads ? (int) $ads[0] : 0;
		}
		$type  = sanitize_key( $_POST['event'] ?? '' );
		if ( ! in_array( $type, array( 'impression', 'click' ), true ) || 'wam_ad' !== get_post_type( $ad_id ) || 'active' !== get_post_meta( $ad_id, '_wam_status', true ) ) {
			wp_send_json_error( null, 400 );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'wam_analytics';
		$today = current_time( 'Y-m-d', true );
		$column = 'click' === $type ? 'clicks' : 'impressions';
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (ad_id, event_date, {$column}) VALUES (%d, %s, 1) ON DUPLICATE KEY UPDATE {$column} = {$column} + 1", $ad_id, $today ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		wp_send_json_success();
	}
}
