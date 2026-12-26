<?php
/**
 * Generates and serves the live /llms.txt catalog index for WooCommerce.
 *
 * @package CartCraft_LLMs_AEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CartCraft_LLMs_Generator
 */
class CartCraft_LLMs_Generator {

	/**
	 * Query variable name for the /llms.txt virtual endpoint.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'cartcraft_llms_txt';

	/**
	 * Register WordPress and WooCommerce hooks.
	 */
	public function register_hooks() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_serve_llms_txt' ) );

		// Invalidate cached /llms.txt whenever catalog state changes.
		add_action( 'woocommerce_new_product', array( $this, 'flush_cache' ) );
		add_action( 'woocommerce_update_product', array( $this, 'flush_cache' ) );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'flush_cache' ) );
		add_action( 'save_post_product', array( $this, 'flush_cache' ) );
		add_action( 'trashed_post', array( $this, 'maybe_flush_on_post_change' ) );
		add_action( 'untrashed_post', array( $this, 'maybe_flush_on_post_change' ) );
		add_action( 'update_option_' . CARTCRAFT_LLMS_AEO_OPTION_KEY, array( $this, 'flush_cache' ) );
	}

	/**
	 * Add the top-level /llms.txt rewrite rule.
	 */
	public static function add_rewrite_rules() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Whitelist custom query variable.
	 *
	 * @param array<int, string> $vars Existing query variables.
	 * @return array<int, string>
	 */
	public function register_query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Flush cache only when the affected post is a WooCommerce product.
	 *
	 * @param int $post_id Post ID.
	 */
	public function maybe_flush_on_post_change( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			$this->flush_cache();
		}
	}

	/**
	 * Delete the cached /llms.txt output.
	 */
	public function flush_cache() {
		delete_transient( CARTCRAFT_LLMS_AEO_CACHE_KEY );
	}

	/**
	 * Serve plain-text /llms.txt when the rewrite endpoint is requested.
	 */
	public function maybe_serve_llms_txt() {
		if ( '1' !== (string) get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		$settings = cartcraft_llms_aeo_get_settings();
		if ( empty( $settings['enable_llms_txt'] ) ) {
			return;
		}

		$output = $this->get_llms_txt( false );

		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'Cache-Control: public, max-age=3600' );

		// Plain-text response: strip any HTML tags before emitting raw UTF-8 text.
		echo wp_strip_all_tags( $output ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Retrieve /llms.txt body from transient cache or build it fresh.
	 *
	 * @param bool $force_refresh Bypass cache when true.
	 * @return string
	 */
	public function get_llms_txt( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( CARTCRAFT_LLMS_AEO_CACHE_KEY );
			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}
		}

		$content = $this->build_llms_txt();
		set_transient( CARTCRAFT_LLMS_AEO_CACHE_KEY, $content, HOUR_IN_SECONDS );
		return $content;
	}

	/**
	 * Count published WooCommerce products for admin telemetry (local only).
	 *
	 * @return int
	 */
	public function count_published_products() {
		$counts = wp_count_posts( 'product' );
		if ( ! is_object( $counts ) || ! isset( $counts->publish ) ) {
			return 0;
		}
		return absint( $counts->publish );
	}

	/**
	 * Render the llmstxt.org compliant markdown document for this store.
	 *
	 * @return string
	 */
	public function build_llms_txt() {
		$settings  = cartcraft_llms_aeo_get_settings();
		$site_name = $this->clean_line( get_bloginfo( 'name' ) );
		$site_url  = esc_url_raw( home_url( '/' ) );
		$tagline   = '' !== trim( (string) $settings['store_summary'] )
			? $this->clean_line( (string) $settings['store_summary'] )
			: $this->clean_line( get_bloginfo( 'description' ) );

		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
		$is_pro   = cartcraft_llms_aeo_is_pro_active( $settings );
		$limit    = cartcraft_llms_aeo_get_sku_limit();

		$lines   = array();
		$lines[] = '# ' . ( '' !== $site_name ? $site_name : 'WooCommerce Store' );
		$lines[] = '';

		$blockquote = '' !== $tagline
			? $tagline . ' Primary currency: ' . $currency . '.'
			: 'Official product catalog for ' . $site_name . '. Primary currency: ' . $currency . '.';
		$lines[]    = '> ' . $blockquote;
		$lines[]    = '';

		// Store Policies & Support.
		$policy_lines = array();
		$policy_lines[] = '- [Storefront](' . $site_url . '): Official catalog homepage';
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$shop_url = wc_get_page_permalink( 'shop' );
			if ( ! empty( $shop_url ) && $shop_url !== $site_url ) {
				$policy_lines[] = '- [All Products](' . esc_url_raw( $shop_url ) . '): Browse complete product catalog';
			}
		}
		if ( ! empty( $settings['shipping_policy_url'] ) || ! empty( $settings['shipping_policy_summary'] ) ) {
			$ship_url  = ! empty( $settings['shipping_policy_url'] ) ? esc_url_raw( (string) $settings['shipping_policy_url'] ) : $site_url;
			$ship_note = ! empty( $settings['shipping_policy_summary'] ) ? $this->clean_line( (string) $settings['shipping_policy_summary'] ) : 'Shipping details and delivery windows';
			$policy_lines[] = '- [Shipping Policy](' . $ship_url . '): ' . $ship_note;
		}
		if ( ! empty( $settings['return_policy_url'] ) || ! empty( $settings['return_policy_summary'] ) ) {
			$ret_url  = ! empty( $settings['return_policy_url'] ) ? esc_url_raw( (string) $settings['return_policy_url'] ) : $site_url;
			$ret_days = absint( $settings['return_window_days'] );
			$ret_note = ! empty( $settings['return_policy_summary'] )
				? $this->clean_line( (string) $settings['return_policy_summary'] )
				: sprintf( '%d-day return window', $ret_days );
			$policy_lines[] = '- [Return Policy](' . $ret_url . '): ' . $ret_note;
		}

		if ( $is_pro && ! empty( $settings['pro_multi_currency_codes'] ) ) {
			$codes          = $this->parse_currency_codes( (string) $settings['pro_multi_currency_codes'] );
			if ( ! empty( $codes ) ) {
				$policy_lines[] = '- Supported Currencies: ' . implode( ', ', $codes );
			}
		}

		$lines[] = '## Store Policies & Navigation';
		$lines[] = '';
		$lines   = array_merge( $lines, $policy_lines );
		$lines[] = '';

		// Categories section.
		if ( ! empty( $settings['include_categories'] ) && taxonomy_exists( 'product_cat' ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'number'     => 50,
				)
			);
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$lines[] = '## Product Categories';
				$lines[] = '';
				foreach ( $terms as $term ) {
					$term_link = get_term_link( $term );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$desc = $this->clean_line( (string) $term->description, 120 );
					$meta = sprintf( '%d products', absint( $term->count ) );
					if ( '' !== $desc ) {
						$meta .= ' | ' . $desc;
					}
					$lines[] = '- [' . $this->clean_line( (string) $term->name ) . '](' . esc_url_raw( (string) $term_link ) . '): ' . $meta;
				}
				$lines[] = '';
			}
		}

		// Product catalog section.
		$lines[] = '## Product Catalog';
		$lines[] = '';

		if ( function_exists( 'wc_get_products' ) ) {
			$query_args = array(
				'status'  => 'publish',
				'orderby' => 'menu_order title',
				'order'   => 'ASC',
				'limit'   => $limit > 0 ? $limit : -1,
				'return'  => 'objects',
			);

			if ( empty( $settings['include_out_of_stock'] ) ) {
				$query_args['stock_status'] = 'instock';
			}

			$products = wc_get_products( $query_args );
			if ( ! empty( $products ) ) {
				foreach ( $products as $product ) {
					if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
						continue;
					}
					$lines[] = $this->format_product_line( $product, $currency );
				}
			} else {
				$lines[] = '- No published products matched the current catalog filter.';
			}
		} else {
			$lines[] = '- WooCommerce is not active on this site.';
		}

		$lines[] = '';
		$lines[] = '## Machine-Readable Details';
		$lines[] = '';
		$lines[] = '- Structured Data: Product, Offer, and FAQPage JSON-LD embedded on each product URL';
		$lines[] = '- Catalog Endpoint: ' . esc_url_raw( home_url( '/llms.txt' ) );
		$lines[] = '- Indexing Limit: ' . ( $limit > 0 ? sprintf( 'Up to %d SKUs (Free tier)', $limit ) : 'Unlimited SKUs (Pro)' );
		$lines[] = '- Last Generated (UTC): ' . gmdate( 'Y-m-d\TH:i:s\Z' );

		return implode( "\n", $lines ) . "\n";
	}

	/**
	 * Format one WooCommerce product into a single llmstxt.org markdown entry.
	 *
	 * @param object $product  WC_Product object.
	 * @param string $currency Store currency code.
	 * @return string
	 */
	private function format_product_line( $product, $currency ) {
		$name       = $this->clean_line( (string) $product->get_name() );
		$permalink  = esc_url_raw( (string) $product->get_permalink() );
		$sku        = $this->clean_line( (string) $product->get_sku() );
		$price_raw  = $product->get_price();
		$price_text = '' !== (string) $price_raw
			? number_format( (float) $price_raw, 2, '.', '' ) . ' ' . $currency
			: 'Price on page';

		$stock_status = method_exists( $product, 'get_stock_status' ) ? (string) $product->get_stock_status() : 'instock';
		if ( 'instock' === $stock_status ) {
			$availability = 'In Stock';
		} elseif ( 'onbackorder' === $stock_status ) {
			$availability = 'On Backorder';
		} else {
			$availability = 'Out of Stock';
		}

		$summary = $this->clean_line( (string) $product->get_short_description(), 140 );
		if ( '' === $summary ) {
			$summary = $this->clean_line( (string) $product->get_description(), 140 );
		}

		$parts = array( $price_text, $availability );
		if ( '' !== $sku ) {
			$parts[] = 'SKU ' . $sku;
		}
		if ( '' !== $summary ) {
			$parts[] = $summary;
		}

		return '- [' . $name . '](' . $permalink . '): ' . implode( ' | ', $parts );
	}

	/**
	 * Parse comma-separated ISO 4217 currency codes.
	 *
	 * @param string $raw Comma-separated currency codes.
	 * @return array<int, string>
	 */
	private function parse_currency_codes( $raw ) {
		$tokens = explode( ',', strtoupper( $raw ) );
		$clean  = array();
		foreach ( $tokens as $token ) {
			$code = preg_replace( '/[^A-Z]/', '', trim( $token ) );
			if ( 3 === strlen( $code ) && ! in_array( $code, $clean, true ) ) {
				$clean[] = $code;
			}
		}
		return $clean;
	}

	/**
	 * Strip HTML/shortcodes and normalize whitespace into one safe markdown line.
	 *
	 * @param string $text       Raw text.
	 * @param int    $max_length Maximum character length (0 = unlimited).
	 * @return string
	 */
	private function clean_line( $text, $max_length = 0 ) {
		$plain = wp_strip_all_tags( strip_shortcodes( $text ) );
		$plain = html_entity_decode( $plain, ENT_QUOTES, 'UTF-8' );
		$plain = preg_replace( '/\s+/', ' ', $plain );
		$plain = str_replace( array( "\r", "\n", '[', ']' ), array( ' ', ' ', '(', ')' ), trim( (string) $plain ) );

		if ( $max_length > 0 && strlen( $plain ) > $max_length ) {
			$plain = rtrim( substr( $plain, 0, $max_length - 3 ) ) . '...';
		}
		return $plain;
	}
}
