<?php
namespace WebsiteAdsManager;

defined( 'ABSPATH' ) || exit;

class Admin {
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_wam_save', array( $this, 'save' ) );
	}

	public function menu(): void {
		add_menu_page( 'Ads Manager', 'Ads Manager', 'wam_manage_placements', 'wam', array( $this, 'page' ), 'dashicons-megaphone', 56 );
	}

	private function action_url( string $tab, string $type, int $id ): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wam_save&type=' . $type . '&id=' . $id . '&tab=' . $tab ), 'wam_save' );
	}

	private function select( string $name, array $rows, int $selected = 0 ): void {
		echo '<select name="' . esc_attr( $name ) . '">';
		foreach ( $rows as $r ) {
			echo '<option value="' . esc_attr( $r->id ) . '" ' . selected( $selected, $r->id, false ) . '>' . esc_html( $r->name ?? $r->label ) . '</option>';
		}
		echo '</select>';
	}

	private function option( string $value, string $label, string $selected ): void {
		echo '<option value="' . esc_attr( $value ) . '" ' . selected( $selected, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}

	public function page(): void {
		if ( ! current_user_can( 'wam_manage_placements' ) ) {
			return;
		}

		global $wpdb;
		$p         = $wpdb->prefix . 'wam_';
		$tab       = sanitize_key( $_GET['tab'] ?? 'placements' );
		$edit      = absint( $_GET['edit'] ?? 0 );
		$places    = $wpdb->get_results( "SELECT * FROM {$p}placements ORDER BY name" );
		$durations = $wpdb->get_results( "SELECT * FROM {$p}durations ORDER BY days" );
		?>
		<div class="wrap wam-admin">
			<h1>Website Ads Manager</h1>
			<?php $this->notice(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( array( 'placements' => 'Placements', 'pricing' => 'Pricing', 'plans' => 'Plans', 'ads' => 'Customer Ads', 'analytics' => 'Analytics', 'settings' => 'Settings' ) as $k => $v ) : ?>
					<a class="nav-tab <?php echo esc_attr( $tab === $k ? 'nav-tab-active' : '' ); ?>" href="?page=wam&tab=<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $v ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			if ( 'pricing' === $tab ) {
				$this->pricing_tab( $p, $places, $durations, $edit );
			} elseif ( 'plans' === $tab ) {
				$this->plans_tab( $p, $places, $durations, $edit );
			} elseif ( 'ads' === $tab ) {
				$this->ads_tab( $p );
			} elseif ( 'analytics' === $tab ) {
				$this->analytics_tab( $p );
			} elseif ( 'settings' === $tab ) {
				$this->settings_tab();
			} else {
				$this->placements_tab( $p, $places, $edit );
			}
			?>
		</div>
		<?php
	}

	private function placements_tab( string $p, array $places, int $edit ): void {
		global $wpdb;
		$place = $edit ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}placements WHERE id=%d", $edit ) ) : null;
		?>
		<h2><?php echo esc_html( $place ? 'Edit placement' : 'Create placement' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wam_save' ); ?>
			<input type="hidden" name="action" value="wam_save">
			<input type="hidden" name="type" value="placement">
			<input type="hidden" name="tab" value="placements">
			<input type="hidden" name="id" value="<?php echo esc_attr( $place->id ?? 0 ); ?>">
			<table class="form-table" role="presentation">
				<tr><th>Name</th><td><input class="regular-text" name="name" required value="<?php echo esc_attr( $place->name ?? '' ); ?>"></td></tr>
				<tr><th>Slug</th><td><input class="regular-text" name="slug" required value="<?php echo esc_attr( $place->slug ?? '' ); ?>"></td></tr>
				<tr><th>Description</th><td><textarea class="large-text" name="description" rows="2"><?php echo esc_textarea( $place->description ?? '' ); ?></textarea></td></tr>
				<tr><th>Inventory</th><td><input name="inventory" type="number" value="<?php echo esc_attr( $place->inventory ?? 0 ); ?>"> <span class="description">0 means unlimited.</span></td></tr>
				<tr><th>Quantity limits</th><td>Min <input name="min" type="number" min="1" value="<?php echo esc_attr( $place->min_quantity ?? 1 ); ?>"> Max <input name="max" type="number" min="1" value="<?php echo esc_attr( $place->max_quantity ?? 100 ); ?>"></td></tr>
				<tr><th>Automatic display</th><td><select name="display_mode"><?php $mode = $place->display_mode ?? 'manual'; $this->option( 'manual', 'Manual shortcode only', $mode ); $this->option( 'before_content', 'Before post content', $mode ); $this->option( 'after_content', 'After post content', $mode ); $this->option( 'after_paragraph', 'After paragraph number', $mode ); $this->option( 'after_first_image', 'After first image', $mode ); ?></select> Paragraph <input name="paragraph_after" type="number" min="1" value="<?php echo esc_attr( $place->paragraph_after ?? 2 ); ?>"></td></tr>
				<tr><th>Device targeting</th><td><select name="device_target"><?php $device = $place->device_target ?? 'all'; $this->option( 'all', 'All devices', $device ); $this->option( 'desktop', 'Desktop only', $device ); $this->option( 'mobile', 'Mobile only', $device ); ?></select></td></tr>
				<tr><th>Ad label</th><td><input class="regular-text" name="label_text" value="<?php echo esc_attr( $place->label_text ?? 'Advertisement' ); ?>"></td></tr>
			</table>
			<button class="button button-primary">Save placement</button>
			<?php if ( $place ) : ?> <a class="button" href="?page=wam&tab=placements">Cancel</a><?php endif; ?>
		</form>
		<table class="widefat striped">
			<tr><th>Name</th><th>Slug</th><th>Inventory</th><th>Display</th><th>Device</th><th>Actions</th></tr>
			<?php foreach ( $places as $r ) : ?>
				<tr><td><?php echo esc_html( $r->name ); ?></td><td><code><?php echo esc_html( $r->slug ); ?></code></td><td><?php echo esc_html( $r->inventory ); ?></td><td><?php echo esc_html( $r->display_mode ?? 'manual' ); ?></td><td><?php echo esc_html( $r->device_target ?? 'all' ); ?></td><td><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wam&tab=placements&edit=' . $r->id ) ); ?>">Edit</a> <a class="button link-delete" href="<?php echo esc_url( $this->action_url( 'placements', 'delete_placement', $r->id ) ); ?>" onclick="return confirm('Delete this placement?')">Delete</a></td></tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	private function pricing_tab( string $p, array $places, array $durations, int $edit ): void {
		global $wpdb;
		$price = $edit ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}prices WHERE id=%d", $edit ) ) : null;
		?>
		<h2><?php echo esc_html( $price ? 'Edit pricing' : 'Set individual placement pricing' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wam_save' ); ?>
			<input type="hidden" name="action" value="wam_save"><input type="hidden" name="type" value="price"><input type="hidden" name="tab" value="pricing"><input type="hidden" name="id" value="<?php echo esc_attr( $price->id ?? 0 ); ?>">
			<p>Placement <?php $this->select( 'placement', $places, (int) ( $price->placement_id ?? 0 ) ); ?> Duration <?php $this->select( 'duration', $durations, (int) ( $price->duration_id ?? 0 ) ); ?> Price per ad <input type="number" name="price" step="0.01" min="0" required value="<?php echo esc_attr( $price->price ?? '' ); ?>"> Sale price <input type="number" name="sale_price" step="0.01" min="0" value="<?php echo esc_attr( $price->sale_price ?? '' ); ?>"></p>
			<button class="button button-primary">Save pricing</button> <?php if ( $price ) : ?><a class="button" href="?page=wam&tab=pricing">Cancel</a><?php endif; ?>
		</form>
		<table class="widefat striped"><tr><th>Placement</th><th>Duration</th><th>Regular price</th><th>Sale price</th><th>Actions</th></tr>
			<?php foreach ( $wpdb->get_results( "SELECT r.*,p.name,d.label FROM {$p}prices r JOIN {$p}placements p ON p.id=r.placement_id JOIN {$p}durations d ON d.id=r.duration_id" ) as $r ) : ?>
				<tr><td><?php echo esc_html( $r->name ); ?></td><td><?php echo esc_html( $r->label ); ?></td><td><?php echo wp_kses_post( wc_price( $r->price ) ); ?></td><td><?php echo wp_kses_post( $r->sale_price ? wc_price( $r->sale_price ) : '-' ); ?></td><td><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wam&tab=pricing&edit=' . $r->id ) ); ?>">Edit</a> <a class="button link-delete" href="<?php echo esc_url( $this->action_url( 'pricing', 'delete_price', $r->id ) ); ?>" onclick="return confirm('Delete this price?')">Delete</a></td></tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	private function plans_tab( string $p, array $places, array $durations, int $edit ): void {
		global $wpdb;
		$plan = $edit ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$p}plans WHERE id=%d", $edit ) ) : null;
		?>
		<h2><?php echo esc_html( $plan ? 'Edit fixed advertising plan' : 'Create a fixed advertising plan' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wam_save' ); ?>
			<input type="hidden" name="action" value="wam_save"><input type="hidden" name="type" value="plan"><input type="hidden" name="tab" value="plans"><input type="hidden" name="id" value="<?php echo esc_attr( $plan->id ?? 0 ); ?>">
			<p>Name <input name="name" required value="<?php echo esc_attr( $plan->name ?? '' ); ?>"> Placement <?php $this->select( 'placement', $places, (int) ( $plan->placement_id ?? 0 ) ); ?> Duration <?php $this->select( 'duration', $durations, (int) ( $plan->duration_id ?? 0 ) ); ?> Ads included <input type="number" name="quantity" min="1" value="<?php echo esc_attr( $plan->quantity ?? 1 ); ?>"> Fixed plan price <input type="number" name="price" step="0.01" min="0" required value="<?php echo esc_attr( $plan->price ?? '' ); ?>"></p>
			<p><textarea class="large-text" name="description" rows="2" placeholder="Plan description shown internally"><?php echo esc_textarea( $plan->description ?? '' ); ?></textarea></p>
			<button class="button button-primary">Save plan</button> <?php if ( $plan ) : ?><a class="button" href="?page=wam&tab=plans">Cancel</a><?php endif; ?>
		</form>
		<table class="widefat striped"><tr><th>Name</th><th>Placement</th><th>Duration</th><th>Ads</th><th>Price</th><th>Actions</th></tr>
			<?php foreach ( $wpdb->get_results( "SELECT x.*,p.name placement,d.label FROM {$p}plans x JOIN {$p}placements p ON p.id=x.placement_id JOIN {$p}durations d ON d.id=x.duration_id ORDER BY x.name" ) as $r ) : ?>
				<tr><td><?php echo esc_html( $r->name ); ?></td><td><?php echo esc_html( $r->placement ); ?></td><td><?php echo esc_html( $r->label ); ?></td><td><?php echo esc_html( $r->quantity ); ?></td><td><?php echo wp_kses_post( wc_price( $r->price ) ); ?></td><td><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wam&tab=plans&edit=' . $r->id ) ); ?>">Edit</a> <a class="button link-delete" href="<?php echo esc_url( $this->action_url( 'plans', 'delete_plan', $r->id ) ); ?>" onclick="return confirm('Delete this plan?')">Delete</a></td></tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	private function ads_tab( string $p ): void {
		global $wpdb;
		$ads = get_posts( array( 'post_type' => 'wam_ad', 'post_status' => 'publish', 'posts_per_page' => 50, 'orderby' => 'date', 'order' => 'DESC' ) );
		?>
		<h2>Customer ads</h2>
		<table class="widefat striped"><tr><th>Ad</th><th>Placement</th><th>Status</th><th>Destination</th><th>Expiry</th><th>Actions</th></tr>
			<?php foreach ( $ads as $ad ) : $placement_id = (int) get_post_meta( $ad->ID, '_wam_placement', true ); $placement = $placement_id ? $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$p}placements WHERE id=%d", $placement_id ) ) : ''; ?>
				<tr><td><a href="<?php echo esc_url( get_edit_post_link( $ad->ID ) ); ?>"><?php echo esc_html( get_the_title( $ad ) ); ?></a></td><td><?php echo esc_html( $placement ); ?></td><td><?php echo esc_html( get_post_meta( $ad->ID, '_wam_status', true ) ); ?></td><td><a href="<?php echo esc_url( get_post_meta( $ad->ID, '_wam_url', true ) ); ?>" target="_blank" rel="noopener">Open</a></td><td><?php echo esc_html( get_post_meta( $ad->ID, '_wam_expiry', true ) ); ?></td><td><a class="button" href="<?php echo esc_url( $this->action_url( 'ads', 'approve_ad', $ad->ID ) ); ?>">Approve</a> <a class="button" href="<?php echo esc_url( $this->action_url( 'ads', 'pause_ad', $ad->ID ) ); ?>">Pause</a></td></tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	private function analytics_tab( string $p ): void {
		global $wpdb;
		$rows = $wpdb->get_results( "SELECT p.post_title,SUM(a.impressions) i,SUM(a.clicks) c FROM {$p}analytics a JOIN {$wpdb->posts} p ON p.ID=a.ad_id GROUP BY a.ad_id ORDER BY c DESC" );
		?>
		<h2>Analytics</h2>
		<table class="widefat striped"><tr><th>Ad</th><th>Impressions</th><th>Clicks</th><th>CTR</th></tr>
			<?php foreach ( $rows as $r ) : ?>
				<tr><td><?php echo esc_html( $r->post_title ); ?></td><td><?php echo esc_html( $r->i ); ?></td><td><?php echo esc_html( $r->c ); ?></td><td><?php echo esc_html( $r->i ? round( 100 * $r->c / $r->i, 2 ) : 0 ); ?>%</td></tr>
			<?php endforeach; ?>
		</table>
		<?php
	}

	private function settings_tab(): void {
		$settings = (array) get_option( 'wam_settings', array() );
		?>
		<h2>Settings</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'wam_save' ); ?>
			<input type="hidden" name="action" value="wam_save"><input type="hidden" name="type" value="settings"><input type="hidden" name="tab" value="settings">
			<label><input type="checkbox" name="require_approval" value="1" <?php checked( ! empty( $settings['require_approval'] ) ); ?>> Require admin approval before customer ads go live</label>
			<p><button class="button button-primary">Save settings</button></p>
		</form>
		<?php
	}

	private function notice(): void {
		$status = sanitize_key( $_GET['wam_status'] ?? '' );
		if ( 'saved' === $status ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'website-ads-manager' ) . '</p></div>';
		} elseif ( 'db_error' === $status ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Save failed. Check that the fields are valid and the slug is unique.', 'website-ads-manager' ) . '</p></div>';
		}
	}

	public function save(): void {
		if ( ! current_user_can( 'wam_manage_placements' ) || ! check_admin_referer( 'wam_save' ) ) {
			wp_die( 'Forbidden' );
		}
		global $wpdb;
		$p    = $wpdb->prefix . 'wam_';
		$type = sanitize_key( $_REQUEST['type'] ?? '' );
		$id   = absint( $_REQUEST['id'] ?? 0 );
		$ok   = true;

		if ( 'delete_price' === $type && $id ) {
			$ok = false !== $wpdb->delete( $p . 'prices', array( 'id' => $id ) );
		} elseif ( 'delete_plan' === $type && $id ) {
			$ok = false !== $wpdb->delete( $p . 'plans', array( 'id' => $id ) );
		} elseif ( 'delete_placement' === $type && $id ) {
			$used = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$p}packages WHERE placement_id=%d", $id ) );
			if ( $used ) {
				wp_die( 'This placement has package history and cannot be deleted. Set inventory to 0 or stop using it instead.' );
			}
			$wpdb->delete( $p . 'prices', array( 'placement_id' => $id ) );
			$wpdb->delete( $p . 'plans', array( 'placement_id' => $id ) );
			$ok = false !== $wpdb->delete( $p . 'placements', array( 'id' => $id ) );
		} elseif ( 'approve_ad' === $type && $id ) {
			update_post_meta( $id, '_wam_status', 'active' );
		} elseif ( 'pause_ad' === $type && $id ) {
			update_post_meta( $id, '_wam_status', 'paused' );
		} elseif ( 'settings' === $type ) {
			$settings                     = (array) get_option( 'wam_settings', array() );
			$settings['require_approval'] = empty( $_POST['require_approval'] ) ? 0 : 1;
			update_option( 'wam_settings', $settings );
		} elseif ( 'placement' === $type ) {
			$data = array(
				'name'            => sanitize_text_field( $_POST['name'] ),
				'slug'            => sanitize_title( $_POST['slug'] ),
				'description'     => sanitize_textarea_field( $_POST['description'] ?? '' ),
				'inventory'       => absint( $_POST['inventory'] ),
				'min_quantity'    => max( 1, absint( $_POST['min'] ) ),
				'max_quantity'    => max( 1, absint( $_POST['max'] ) ),
				'display_mode'    => sanitize_key( $_POST['display_mode'] ?? 'manual' ),
				'paragraph_after' => max( 1, absint( $_POST['paragraph_after'] ?? 2 ) ),
				'label_text'      => sanitize_text_field( $_POST['label_text'] ?? 'Advertisement' ),
				'device_target'   => sanitize_key( $_POST['device_target'] ?? 'all' ),
			);
			$result = $id ? $wpdb->update( $p . 'placements', $data, array( 'id' => $id ) ) : $wpdb->insert( $p . 'placements', $data );
			$ok     = false !== $result;
		} elseif ( 'price' === $type ) {
			$data = array(
				'placement_id' => absint( $_POST['placement'] ),
				'duration_id'  => absint( $_POST['duration'] ),
				'price'        => (float) $_POST['price'],
				'sale_price'   => '' !== $_POST['sale_price'] ? (float) $_POST['sale_price'] : null,
			);
			$result = $id ? $wpdb->update( $p . 'prices', $data, array( 'id' => $id ) ) : $wpdb->insert( $p . 'prices', $data );
			$ok     = false !== $result;
		} elseif ( 'plan' === $type ) {
			$data = array(
				'name'         => sanitize_text_field( $_POST['name'] ),
				'slug'         => sanitize_title( $_POST['name'] ),
				'placement_id' => absint( $_POST['placement'] ),
				'duration_id'  => absint( $_POST['duration'] ),
				'quantity'     => max( 1, absint( $_POST['quantity'] ) ),
				'price'        => (float) $_POST['price'],
				'description'  => sanitize_textarea_field( $_POST['description'] ?? '' ),
			);
			$result = $id ? $wpdb->update( $p . 'plans', $data, array( 'id' => $id ) ) : $wpdb->insert( $p . 'plans', $data );
			$ok     = false !== $result;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wam&tab=' . sanitize_key( $_REQUEST['tab'] ?? 'placements' ) . '&wam_status=' . ( $ok ? 'saved' : 'db_error' ) ) );
		exit;
	}
}
