<?php
/**
 * Plugin Name: CartCraft LLMs.txt & Product AEO for WooCommerce
 * Plugin URI: https://bm14-cartcraft.pages.dev/
 * Description: Generates a live /llms.txt product catalog index and enriched Product, Offer, and FAQPage JSON-LD schema for WooCommerce stores.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.5
 * WC tested up to: 9.5
 * Author: CartCraft Plugins
 * Author URI: https://bm14-cartcraft.pages.dev/
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: cartcraft-llms-aeo
 * Domain Path: /languages
 *
 * @package CartCraft_LLMs_AEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CARTCRAFT_LLMS_AEO_VERSION', '1.0.0' );
define( 'CARTCRAFT_LLMS_AEO_FILE', __FILE__ );
define( 'CARTCRAFT_LLMS_AEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'CARTCRAFT_LLMS_AEO_OPTION_KEY', 'cartcraft_llms_aeo_settings' );
define( 'CARTCRAFT_LLMS_AEO_CACHE_KEY', 'cartcraft_llms_aeo_cache_v1' );
define( 'CARTCRAFT_LLMS_AEO_FREE_SKU_LIMIT', 50 );

require_once CARTCRAFT_LLMS_AEO_DIR . 'includes/class-cartcraft-llms-generator.php';
require_once CARTCRAFT_LLMS_AEO_DIR . 'includes/class-cartcraft-schema-emitter.php';
require_once CARTCRAFT_LLMS_AEO_DIR . 'includes/class-cartcraft-admin.php';

/**
 * Return plugin default settings.
 *
 * @return array<string, mixed>
 */
function cartcraft_llms_aeo_default_settings() {
	return array(
		'enable_llms_txt'          => 1,
		'enable_product_jsonld'    => 1,
		'enable_faq_jsonld'        => 1,
		'include_out_of_stock'     => 0,
		'include_categories'       => 1,
		'store_summary'            => '',
		'shipping_policy_summary'  => '',
		'shipping_policy_url'      => '',
		'return_policy_summary'    => '',
		'return_policy_url'        => '',
		'return_window_days'       => 30,
		'default_brand_name'       => '',
		'store_faqs_raw'           => '',
		'pro_license_key'          => '',
		'pro_multi_currency_codes' => '',
		'pro_auto_sync_interval'   => 'hourly',
	);
}

/**
 * Retrieve merged plugin settings.
 *
 * @return array<string, mixed>
 */
function cartcraft_llms_aeo_get_settings() {
	$saved = get_option( CARTCRAFT_LLMS_AEO_OPTION_KEY, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, cartcraft_llms_aeo_default_settings() );
}

/**
 * Check whether a locally validated CartCraft Pro license key is configured.
 *
 * No external network request is made. Format: CC-PRO-XXXX-XXXX-XXXX where
 * the trailing 4-character hex block matches CRC32 of the key prefix.
 *
 * @param array<string, mixed>|null $settings Optional settings array.
 * @return bool
 */
function cartcraft_llms_aeo_is_pro_active( $settings = null ) {
	if ( null === $settings ) {
		$settings = cartcraft_llms_aeo_get_settings();
	}
	$key = isset( $settings['pro_license_key'] ) ? strtoupper( trim( (string) $settings['pro_license_key'] ) ) : '';
	if ( '' === $key ) {
		return false;
	}
	if ( ! preg_match( '/^CC-PRO-([A-Z0-9]{4})-([A-Z0-9]{4})-([A-F0-9]{4})$/', $key, $matches ) ) {
		return false;
	}
	$payload  = 'CC-PRO-' . $matches[1] . '-' . $matches[2];
	$expected = strtoupper( substr( hash( 'sha256', $payload . '|cartcraft-paddle-mor-v1' ), 0, 4 ) );
	return hash_equals( $expected, $matches[3] );
}

/**
 * Return the active SKU indexing limit (50 for Free, unlimited for Pro).
 *
 * @return int 0 means unlimited.
 */
function cartcraft_llms_aeo_get_sku_limit() {
	$limit = cartcraft_llms_aeo_is_pro_active() ? 0 : CARTCRAFT_LLMS_AEO_FREE_SKU_LIMIT;

	/**
	 * Filter the maximum number of WooCommerce products indexed in /llms.txt.
	 *
	 * @param int $limit SKU cap (0 for unlimited).
	 */
	return absint( apply_filters( 'cartcraft_llms_aeo_sku_limit', $limit ) );
}

/**
 * Declare WooCommerce High-Performance Order Storage (HPOS) compatibility.
 */
function cartcraft_llms_aeo_declare_hpos_compatibility() {
	if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			CARTCRAFT_LLMS_AEO_FILE,
			true
		);
	}
}
add_action( 'before_woocommerce_init', 'cartcraft_llms_aeo_declare_hpos_compatibility' );

/**
 * Bootstrap plugin components after plugins load.
 */
function cartcraft_llms_aeo_boot() {
	$generator = new CartCraft_LLMs_Generator();
	$generator->register_hooks();

	$schema = new CartCraft_Schema_Emitter();
	$schema->register_hooks();

	if ( is_admin() ) {
		$admin = new CartCraft_Admin( $generator );
		$admin->register_hooks();
	}
}
add_action( 'plugins_loaded', 'cartcraft_llms_aeo_boot' );

/**
 * Display admin notice if WooCommerce is not active.
 */
function cartcraft_llms_aeo_missing_woocommerce_notice() {
	if ( class_exists( 'WooCommerce' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>';
	echo esc_html__(
		'CartCraft LLMs.txt & Product AEO requires WooCommerce to index products and emit Product JSON-LD.',
		'cartcraft-llms-aeo'
	);
	echo '</p></div>';
}
add_action( 'admin_notices', 'cartcraft_llms_aeo_missing_woocommerce_notice' );

/**
 * Activation callback: register rewrite rule and flush rules.
 */
function cartcraft_llms_aeo_activate() {
	if ( false === get_option( CARTCRAFT_LLMS_AEO_OPTION_KEY, false ) ) {
		add_option( CARTCRAFT_LLMS_AEO_OPTION_KEY, cartcraft_llms_aeo_default_settings(), '', 'no' );
	}
	CartCraft_LLMs_Generator::add_rewrite_rules();
	flush_rewrite_rules();
}
register_activation_hook( CARTCRAFT_LLMS_AEO_FILE, 'cartcraft_llms_aeo_activate' );

/**
 * Deactivation callback: clear transient cache and flush rewrite rules.
 */
function cartcraft_llms_aeo_deactivate() {
	delete_transient( CARTCRAFT_LLMS_AEO_CACHE_KEY );
	flush_rewrite_rules();
}
register_deactivation_hook( CARTCRAFT_LLMS_AEO_FILE, 'cartcraft_llms_aeo_deactivate' );
