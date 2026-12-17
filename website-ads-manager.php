<?php
/**
 * Plugin Name: Website Ads Manager
 * Description: WooCommerce-powered advertisement package booking, management and display.
 * Version: 1.3.1
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Muhammad Wasif
 * Text Domain: website-ads-manager
 * Requires Plugins: woocommerce
 */
defined( 'ABSPATH' ) || exit;
define( 'WAM_VERSION', '1.3.1' );
define( 'WAM_FILE', __FILE__ );
define( 'WAM_DIR', plugin_dir_path( __FILE__ ) );
spl_autoload_register( static function( $class ) { $prefix = 'WebsiteAdsManager\\'; if ( 0 === strpos( $class, $prefix ) ) { $file = WAM_DIR . 'includes/class-' . strtolower( str_replace( '\\', '-', substr( $class, strlen( $prefix ) ) ) ) . '.php'; if ( file_exists( $file ) ) require $file; } } );
register_activation_hook( __FILE__, array( 'WebsiteAdsManager\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WebsiteAdsManager\\Installer', 'deactivate' ) );
add_action( 'plugins_loaded', static function() { if ( ! class_exists( 'WooCommerce' ) ) { add_action( 'admin_notices', static function() { echo '<div class="notice notice-error"><p>' . esc_html__( 'Website Ads Manager requires WooCommerce to be active.', 'website-ads-manager' ) . '</p></div>'; } ); return; } ( new WebsiteAdsManager\Plugin() )->boot(); } );
