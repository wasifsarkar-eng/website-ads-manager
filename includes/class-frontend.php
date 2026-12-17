<?php
namespace WebsiteAdsManager;

defined( 'ABSPATH' ) || exit;

class Frontend {
	public function hooks(): void {
		add_shortcode( 'wam_package_builder', array( $this, 'builder' ) );
		add_shortcode( 'wam_ad_plans', array( $this, 'plans' ) );
		add_shortcode( 'wam_advertiser_dashboard', array( $this, 'dashboard' ) );
		add_shortcode( 'website_ads', array( $this, 'display' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ), 99 );
		add_action( 'wp_footer', array( $this, 'critical_styles' ), 999 );
		add_action( 'template_redirect', array( $this, 'submit' ) );
		add_filter( 'the_content', array( $this, 'auto_insert' ), 20 );
	}

	public function assets(): void {
		if ( ! is_admin() ) {
			wp_enqueue_style( 'wam', plugins_url( 'assets/wam.css', WAM_FILE ), array(), WAM_VERSION );
		}
	}

	public function critical_styles(): void {
		if ( is_admin() ) {
			return;
		}
		echo '<style id="wam-critical-styles">.wam-package-builder,.wam-dashboard{box-sizing:border-box!important;max-width:920px!important;margin:32px auto!important;padding:42px!important;border-radius:28px!important;background:#e9eef5!important;color:#263244!important;box-shadow:16px 16px 34px #c3ccd8,-16px -16px 34px #fff!important}.wam-package-builder *,.wam-dashboard *{box-sizing:border-box!important}.wam-package-builder h2,.wam-dashboard h2{margin:0 0 28px!important;color:#263244!important;font-size:clamp(1.65rem,3vw,2.35rem)!important;font-weight:800!important}.wam-dashboard h3{margin:32px 0 12px!important;color:#263244!important}.wam-package-builder label,.wam-dashboard label{display:block!important;margin:18px 0 7px!important;color:#728096!important;font-size:.75rem!important;font-weight:800!important;text-transform:uppercase!important}.wam-package-builder input,.wam-package-builder select,.wam-dashboard input,.wam-dashboard select,.wam-dashboard textarea{display:block!important;width:100%!important;min-height:52px!important;padding:14px 16px!important;border:0!important;border-radius:14px!important;background:#e9eef5!important;color:#263244!important;box-shadow:inset 5px 5px 10px #c7d0dc,inset -5px -5px 10px #fff!important}.wam-package-builder .button,.wam-dashboard .button,.wam-dashboard button{display:inline-flex!important;align-items:center!important;justify-content:center!important;min-height:52px!important;margin-top:25px!important;padding:0 25px!important;border:0!important;border-radius:14px!important;background:#385ee7!important;color:#fff!important;font-weight:800!important;box-shadow:7px 7px 14px #bdc7d5,-5px -5px 12px #fff!important}.wam-dashboard table{width:100%!important;border-collapse:separate!important;border-spacing:0 9px!important;background:transparent!important}.wam-dashboard th{padding:0 14px 7px!important;color:#728096!important;text-align:left!important;text-transform:uppercase!important}.wam-dashboard td{padding:15px 14px!important;border:0!important;background:#e9eef5!important;color:#263244!important;box-shadow:6px 6px 12px #c3ccd8,-6px -6px 12px #fff!important}.wam-ad-card{display:inline-flex!important;flex-direction:column!important;width:calc(50% - 12px)!important;min-width:250px!important;margin:10px 5px!important;padding:25px!important;border-radius:21px!important;background:#e9eef5!important;box-shadow:9px 9px 18px #c3ccd8,-9px -9px 18px #fff!important}.wam-ad-shell{margin:18px 0!important}.wam-ad-label{display:block!important;margin:0 0 6px!important;color:#7a8495!important;font-size:11px!important;font-weight:800!important;text-transform:uppercase!important;letter-spacing:.08em!important}.wam-ad{display:block!important;margin:0!important;overflow:hidden!important;border-radius:18px!important;box-shadow:10px 10px 21px #bdc8d5,-9px -9px 19px #fff!important}@media(max-width:620px){.wam-package-builder,.wam-dashboard{margin:18px 12px!important;padding:26px 20px!important}.wam-ad-card{width:100%!important;margin:10px 0!important}.wam-package-builder .button,.wam-dashboard .button,.wam-dashboard button{width:100%!important}}</style>';
	}

	public function builder(): string {
		global $wpdb;
		$p      = $wpdb->prefix . 'wam_';
		$places = $wpdb->get_results( "SELECT * FROM {$p}placements WHERE status='active' ORDER BY name" );
		$dur    = $wpdb->get_results( "SELECT * FROM {$p}durations WHERE status='active' ORDER BY days" );

		ob_start();
		?>
		<form class="wam-package-builder" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<h2><?php esc_html_e( 'Build your advertising package', 'website-ads-manager' ); ?></h2>
			<?php wp_nonce_field( 'wam_package', 'wam_nonce' ); ?>
			<input type="hidden" name="wam_package" value="1">
			<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( get_option( 'wam_product_id' ) ); ?>">
			<label><?php esc_html_e( 'Placement', 'website-ads-manager' ); ?>
				<select name="placement" required>
					<?php foreach ( $places as $x ) : ?>
						<option value="<?php echo esc_attr( $x->id ); ?>"><?php echo esc_html( trim( $x->name . ' - ' . $x->description, ' -' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Duration', 'website-ads-manager' ); ?>
				<select name="duration" required>
					<?php foreach ( $dur as $x ) : ?>
						<option value="<?php echo esc_attr( $x->id ); ?>"><?php echo esc_html( $x->label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Quantity', 'website-ads-manager' ); ?><input name="quantity" type="number" min="1" value="1" required></label>
			<label><?php esc_html_e( 'Preferred start date', 'website-ads-manager' ); ?><input name="start" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
			<button class="button alt" type="submit"><?php esc_html_e( 'Add to cart', 'website-ads-manager' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	public function dashboard(): string {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Please log in to manage advertisements.', 'website-ads-manager' ) . '</p>';
		}

		global $wpdb;
		$p        = $wpdb->prefix . 'wam_';
		$packages = $wpdb->get_results( $wpdb->prepare( "SELECT k.*,l.name FROM {$p}packages k JOIN {$p}placements l ON l.id=k.placement_id WHERE user_id=%d ORDER BY id DESC", get_current_user_id() ) );
		$notice   = sanitize_key( $_GET['wam_notice'] ?? '' );

		ob_start();
		?>
		<div class="wam-dashboard">
			<h2><?php esc_html_e( 'My advertising packages', 'website-ads-manager' ); ?></h2>
			<?php if ( 'published' === $notice ) : ?>
				<p class="wam-notice"><?php esc_html_e( 'Advertisement submitted. It will appear after approval if moderation is enabled.', 'website-ads-manager' ); ?></p>
			<?php endif; ?>
			<table>
				<thead><tr><th><?php esc_html_e( 'Placement', 'website-ads-manager' ); ?></th><th><?php esc_html_e( 'Slots', 'website-ads-manager' ); ?></th><th><?php esc_html_e( 'Status', 'website-ads-manager' ); ?></th><th><?php esc_html_e( 'Expiry', 'website-ads-manager' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $packages as $k ) : $used = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}slots WHERE package_id=%d AND status='used'", $k->id ) ); ?>
					<tr><td><?php echo esc_html( $k->name ); ?></td><td><?php echo esc_html( $used . '/' . $k->quantity ); ?></td><td><?php echo esc_html( $k->status ); ?></td><td><?php echo esc_html( $k->expires_at ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h3><?php esc_html_e( 'Create advertisement', 'website-ads-manager' ); ?></h3>
			<form method="post" enctype="multipart/form-data">
				<input type="hidden" name="wam_ad_submit" value="1">
				<?php wp_nonce_field( 'wam_ad', 'wam_ad_nonce' ); ?>
				<label><?php esc_html_e( 'Package', 'website-ads-manager' ); ?>
					<select name="package" required>
						<?php foreach ( $packages as $k ) : if ( 'active' === $k->status && strtotime( (string) $k->starts_at ) <= time() ) : ?>
							<option value="<?php echo esc_attr( $k->id ); ?>"><?php echo esc_html( $k->name . ' (#' . $k->id . ')' ); ?></option>
						<?php endif; endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Title', 'website-ads-manager' ); ?><input name="title" required></label>
				<label><?php esc_html_e( 'Destination URL', 'website-ads-manager' ); ?><input name="url" type="url" required></label>
				<label><?php esc_html_e( 'Alt text', 'website-ads-manager' ); ?><input name="alt" required></label>
				<label><?php esc_html_e( 'Desktop image', 'website-ads-manager' ); ?><input name="desktop" type="file" accept="image/*" required></label>
				<label><?php esc_html_e( 'Mobile image', 'website-ads-manager' ); ?><input name="mobile" type="file" accept="image/*"></label>
				<button type="submit" class="button"><?php esc_html_e( 'Submit advertisement', 'website-ads-manager' ); ?></button>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function submit(): void {
		if ( empty( $_POST['wam_ad_submit'] ) ) {
			return;
		}
		if ( ! is_user_logged_in() || ! wp_verify_nonce( $_POST['wam_ad_nonce'] ?? '', 'wam_ad' ) ) {
			wp_die( esc_html__( 'Invalid request.', 'website-ads-manager' ) );
		}

		global $wpdb;
		$p       = $wpdb->prefix . 'wam_';
		$package = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}packages WHERE id=%d AND user_id=%d AND status='active' AND expires_at>%s", absint( $_POST['package'] ), get_current_user_id(), current_time( 'mysql', true ) ) );
		if ( ! $package ) {
			wp_die( esc_html__( 'This package is not available.', 'website-ads-manager' ) );
		}
		$slot = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}slots WHERE package_id=%d AND status='available' LIMIT 1", $package->id ) );
		if ( ! $slot ) {
			wp_die( esc_html__( 'No slots remain in this package.', 'website-ads-manager' ) );
		}
		$url = esc_url_raw( $_POST['url'] ?? '' );
		if ( ! in_array( wp_parse_url( $url, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
			wp_die( esc_html__( 'A valid HTTP(S) URL is required.', 'website-ads-manager' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$settings = (array) get_option( 'wam_settings', array() );
		$status   = ! empty( $settings['require_approval'] ) ? 'pending' : 'active';
		$ad       = wp_insert_post( array( 'post_type' => 'wam_ad', 'post_status' => 'publish', 'post_title' => sanitize_text_field( $_POST['title'] ) ) );
		$desktop  = media_handle_upload( 'desktop', $ad );
		if ( is_wp_error( $desktop ) ) {
			wp_delete_post( $ad, true );
			wp_die( esc_html( $desktop->get_error_message() ) );
		}
		$mobile = ! empty( $_FILES['mobile']['name'] ) ? media_handle_upload( 'mobile', $ad ) : 0;

		update_post_meta( $ad, '_wam_status', $status );
		update_post_meta( $ad, '_wam_package', $package->id );
		update_post_meta( $ad, '_wam_placement', $package->placement_id );
		update_post_meta( $ad, '_wam_url', $url );
		update_post_meta( $ad, '_wam_alt', sanitize_text_field( $_POST['alt'] ) );
		update_post_meta( $ad, '_wam_desktop', $desktop );
		update_post_meta( $ad, '_wam_mobile', $mobile );
		update_post_meta( $ad, '_wam_expiry', $package->expires_at );
		$wpdb->update( $p . 'slots', array( 'status' => 'used', 'ad_id' => $ad ), array( 'id' => $slot->id, 'status' => 'available' ) );
		do_action( 'wam_ad_published', $ad );
		wp_safe_redirect( add_query_arg( 'wam_notice', 'published', wp_get_referer() ) );
		exit;
	}

	public function display( $a ): string {
		$a = shortcode_atts( array( 'placement' => '', 'limit' => 1, 'order' => 'random', 'class' => '', 'device' => '', 'fallback' => '', 'show_empty' => false, 'label' => '' ), $a );
		global $wpdb;
		$p  = $wpdb->prefix . 'wam_';
		$pl = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}placements WHERE slug=%s AND status='active'", sanitize_key( $a['placement'] ) ) );
		if ( ! $pl || ! $this->device_allowed( $a['device'] ?: $pl->device_target ) ) {
			return ! empty( $a['show_empty'] ) ? esc_html( $a['fallback'] ) : '';
		}

		$q = new \WP_Query( array(
			'post_type'      => 'wam_ad',
			'post_status'    => 'publish',
			'posts_per_page' => absint( $a['limit'] ),
			'meta_query'     => array(
				array( 'key' => '_wam_placement', 'value' => $pl->id ),
				array( 'key' => '_wam_status', 'value' => 'active' ),
				array( 'key' => '_wam_expiry', 'value' => current_time( 'mysql', true ), 'compare' => '>', 'type' => 'DATETIME' ),
			),
			'orderby'        => 'random' === $a['order'] ? 'rand' : 'date',
		) );

		ob_start();
		foreach ( $q->posts as $ad ) {
			$id     = (int) get_post_meta( $ad->ID, '_wam_desktop', true );
			$mobile = (int) get_post_meta( $ad->ID, '_wam_mobile', true );
			$url    = get_post_meta( $ad->ID, '_wam_url', true );
			$alt    = get_post_meta( $ad->ID, '_wam_alt', true );
			$label  = $a['label'] ?: $pl->label_text;
			echo '<span class="wam-ad-shell">';
			if ( $label ) {
				echo '<span class="wam-ad-label">' . esc_html( $label ) . '</span>';
			}
			echo '<a class="wam-ad ' . esc_attr( $a['class'] ) . '" data-wam-ad="' . esc_attr( $ad->ID ) . '" href="' . esc_url( $url ) . '" rel="sponsored noopener" target="_blank">';
			if ( $mobile ) {
				echo '<picture><source media="(max-width: 640px)" srcset="' . esc_url( wp_get_attachment_image_url( $mobile, 'large' ) ) . '">';
				echo wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt, 'loading' => 'lazy' ) );
				echo '</picture>';
			} else {
				echo wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt, 'loading' => 'lazy' ) );
			}
			echo '</a></span>';
		}
		wp_reset_postdata();
		return (string) ob_get_clean();
	}

	public function plans(): string {
		global $wpdb;
		$p     = $wpdb->prefix . 'wam_';
		$plans = $wpdb->get_results( "SELECT x.*,p.name placement,d.label FROM {$p}plans x JOIN {$p}placements p ON p.id=x.placement_id JOIN {$p}durations d ON d.id=x.duration_id WHERE x.status='active' ORDER BY x.name" );
		ob_start();
		?>
		<div class="wam-dashboard">
			<h2><?php esc_html_e( 'Advertising plans', 'website-ads-manager' ); ?></h2>
			<?php foreach ( $plans as $x ) : ?>
				<form class="wam-ad-card" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
					<h3><?php echo esc_html( $x->name ); ?></h3>
					<p><?php echo esc_html( $x->placement . ' - ' . $x->quantity . ' ads - ' . $x->label ); ?></p>
					<p><strong><?php echo wp_kses_post( wc_price( $x->price ) ); ?></strong></p>
					<?php wp_nonce_field( 'wam_package', 'wam_nonce' ); ?>
					<input type="hidden" name="wam_package" value="1">
					<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( get_option( 'wam_product_id' ) ); ?>">
					<input type="hidden" name="plan" value="<?php echo esc_attr( $x->id ); ?>">
					<label><?php esc_html_e( 'Activation date', 'website-ads-manager' ); ?><input name="start" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"></label>
					<button class="button alt"><?php esc_html_e( 'Choose this plan', 'website-ads-manager' ); ?></button>
				</form>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function auto_insert( string $content ): string {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		global $wpdb;
		$p          = $wpdb->prefix . 'wam_';
		$placements = $wpdb->get_results( "SELECT * FROM {$p}placements WHERE status='active' AND display_mode <> 'manual' ORDER BY id ASC" );
		foreach ( $placements as $placement ) {
			$ad = $this->display( array( 'placement' => $placement->slug, 'limit' => 1 ) );
			if ( '' === $ad ) {
				continue;
			}
			if ( 'before_content' === $placement->display_mode ) {
				$content = $ad . $content;
			} elseif ( 'after_content' === $placement->display_mode ) {
				$content .= $ad;
			} elseif ( 'after_paragraph' === $placement->display_mode ) {
				$content = $this->insert_after_paragraph( $content, $ad, max( 1, (int) $placement->paragraph_after ) );
			} elseif ( 'after_first_image' === $placement->display_mode ) {
				$content = preg_replace( '/(<img\b[^>]*>)/i', '$1' . $ad, $content, 1 );
			}
		}
		return $content;
	}

	private function insert_after_paragraph( string $content, string $insert, int $paragraph ): string {
		$parts = explode( '</p>', $content );
		if ( count( $parts ) <= 1 ) {
			return $content . $insert;
		}
		foreach ( $parts as $i => $part ) {
			if ( trim( $part ) && $paragraph === $i + 1 ) {
				$parts[ $i ] .= '</p>' . $insert;
				return implode( '</p>', $parts );
			}
		}
		return $content . $insert;
	}

	private function device_allowed( string $device ): bool {
		$device = sanitize_key( $device );
		if ( 'all' === $device || '' === $device ) {
			return true;
		}
		$is_mobile = wp_is_mobile();
		return ( 'mobile' === $device && $is_mobile ) || ( 'desktop' === $device && ! $is_mobile );
	}
}

function render_ads( array $args = array() ): void {
	echo ( new Frontend() )->display( $args );
}

\add_action( 'init', static function() {
	if ( ! function_exists( 'website_ads_manager_render_ads' ) ) {
		function website_ads_manager_render_ads( array $args = array() ): void {
			\WebsiteAdsManager\render_ads( $args );
		}
	}
} );
