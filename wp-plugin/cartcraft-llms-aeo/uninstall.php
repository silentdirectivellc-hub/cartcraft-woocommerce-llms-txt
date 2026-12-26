<?php
/**
 * Uninstall routine for CartCraft LLMs.txt & Product AEO for WooCommerce.
 *
 * @package CartCraft_LLMs_AEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'cartcraft_llms_aeo_settings' );
delete_transient( 'cartcraft_llms_aeo_cache_v1' );
flush_rewrite_rules();
