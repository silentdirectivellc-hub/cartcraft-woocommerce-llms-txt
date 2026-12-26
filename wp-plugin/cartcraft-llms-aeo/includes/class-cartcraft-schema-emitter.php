<?php
/**
 * Emits enriched Product, Offer, and FAQPage JSON-LD on WooCommerce product pages.
 *
 * @package CartCraft_LLMs_AEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CartCraft_Schema_Emitter
 */
class CartCraft_Schema_Emitter {

	/**
	 * Post meta key for per-product FAQ pairs (stored as Q|A lines).
	 *
	 * @var string
	 */
	const FAQ_META_KEY = '_cartcraft_product_faqs';

	/**
	 * Register frontend JSON-LD hook.
	 */
	public function register_hooks() {
		add_action( 'wp_head', array( $this, 'output_product_aeo_schema' ), 25 );
	}

	/**
	 * Output enriched @graph JSON-LD script block on single WooCommerce products.
	 */
	public function output_product_aeo_schema() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$settings = cartcraft_llms_aeo_get_settings();
		if ( empty( $settings['enable_product_jsonld'] ) && empty( $settings['enable_faq_jsonld'] ) ) {
			return;
		}

		$product_id = get_queried_object_id();
		$product    = wc_get_product( $product_id );
		if ( ! $product || ! is_object( $product ) ) {
			return;
		}

		$graph = array();

		if ( ! empty( $settings['enable_product_jsonld'] ) ) {
			$graph[] = $this->build_product_node( $product, $settings );
		}

		if ( ! empty( $settings['enable_faq_jsonld'] ) ) {
			$faq_node = $this->build_faq_node( $product_id, $settings );
			if ( ! empty( $faq_node ) ) {
				$graph[] = $faq_node;
			}
		}

		if ( empty( $graph ) ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		$json = wp_json_encode(
			$payload,
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
		);

		if ( ! is_string( $json ) || '' === $json ) {
			return;
		}

		echo "\n<!-- CartCraft LLMs.txt & Product AEO JSON-LD -->\n";
		echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Build enriched schema.org Product + Offer node.
	 *
	 * @param object               $product  WC_Product instance.
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>
	 */
	public function build_product_node( $product, $settings ) {
		$permalink = esc_url_raw( (string) $product->get_permalink() );
		$name      = wp_strip_all_tags( (string) $product->get_name() );
		$desc_raw  = '' !== trim( (string) $product->get_short_description() )
			? (string) $product->get_short_description()
			: (string) $product->get_description();
		$desc      = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $desc_raw ) ) ) );

		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
		$brand    = ! empty( $settings['default_brand_name'] )
			? sanitize_text_field( (string) $settings['default_brand_name'] )
			: sanitize_text_field( (string) get_bloginfo( 'name' ) );

		$images   = array();
		$image_id = method_exists( $product, 'get_image_id' ) ? absint( $product->get_image_id() ) : 0;
		if ( $image_id > 0 ) {
			$img_url = wp_get_attachment_image_url( $image_id, 'full' );
			if ( is_string( $img_url ) && '' !== $img_url ) {
				$images[] = esc_url_raw( $img_url );
			}
		}

		$availability_map = array(
			'instock'     => 'https://schema.org/InStock',
			'outofstock'  => 'https://schema.org/OutOfStock',
			'onbackorder' => 'https://schema.org/BackOrder',
		);
		$stock_key        = method_exists( $product, 'get_stock_status' ) ? (string) $product->get_stock_status() : 'instock';
		$availability     = isset( $availability_map[ $stock_key ] ) ? $availability_map[ $stock_key ] : 'https://schema.org/InStock';

		$offer = array(
			'@type'         => 'Offer',
			'url'           => $permalink,
			'priceCurrency' => $currency,
			'price'         => number_format( (float) $product->get_price(), 2, '.', '' ),
			'availability'  => $availability,
			'itemCondition' => 'https://schema.org/NewCondition',
			'seller'        => array(
				'@type' => 'Organization',
				'name'  => sanitize_text_field( (string) get_bloginfo( 'name' ) ),
				'url'   => esc_url_raw( home_url( '/' ) ),
			),
		);

		$return_days = absint( $settings['return_window_days'] );
		if ( $return_days > 0 ) {
			$offer['hasMerchantReturnPolicy'] = array(
				'@type'                => 'MerchantReturnPolicy',
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => $return_days,
				'returnMethod'         => 'https://schema.org/ReturnByMail',
			);
			if ( ! empty( $settings['return_policy_url'] ) ) {
				$offer['hasMerchantReturnPolicy']['url'] = esc_url_raw( (string) $settings['return_policy_url'] );
			}
		}

		$node = array(
			'@type'       => 'Product',
			'@id'         => $permalink . '#cartcraft-product',
			'name'        => $name,
			'url'         => $permalink,
			'description' => $desc,
			'brand'       => array(
				'@type' => 'Brand',
				'name'  => $brand,
			),
			'offers'      => $offer,
		);

		$sku = sanitize_text_field( (string) $product->get_sku() );
		if ( '' !== $sku ) {
			$node['sku'] = $sku;
		}

		if ( ! empty( $images ) ) {
			$node['image'] = $images;
		}

		// Include verified WooCommerce review aggregate when present.
		if ( method_exists( $product, 'get_review_count' ) && method_exists( $product, 'get_average_rating' ) ) {
			$review_count = absint( $product->get_review_count() );
			$avg_rating   = (float) $product->get_average_rating();
			if ( $review_count > 0 && $avg_rating > 0 ) {
				$node['aggregateRating'] = array(
					'@type'       => 'AggregateRating',
					'ratingValue' => number_format( $avg_rating, 2, '.', '' ),
					'reviewCount' => $review_count,
				);
			}
		}

		return $node;
	}

	/**
	 * Build FAQPage node from per-product FAQs plus store-wide policy FAQs.
	 *
	 * @param int                  $product_id Product post ID.
	 * @param array<string, mixed> $settings   Plugin settings.
	 * @return array<string, mixed>
	 */
	public function build_faq_node( $product_id, $settings ) {
		$raw_product_faqs = (string) get_post_meta( $product_id, self::FAQ_META_KEY, true );
		$raw_store_faqs   = isset( $settings['store_faqs_raw'] ) ? (string) $settings['store_faqs_raw'] : '';

		$pairs = array_merge(
			$this->parse_faq_lines( $raw_product_faqs ),
			$this->parse_faq_lines( $raw_store_faqs )
		);

		// Add factual shipping/return Q&A entries when configured in settings.
		if ( ! empty( $settings['shipping_policy_summary'] ) ) {
			$pairs[] = array(
				'question' => 'What is the shipping policy for this product?',
				'answer'   => sanitize_text_field( (string) $settings['shipping_policy_summary'] ),
			);
		}
		if ( ! empty( $settings['return_policy_summary'] ) ) {
			$pairs[] = array(
				'question' => 'What is the return policy?',
				'answer'   => sanitize_text_field( (string) $settings['return_policy_summary'] ),
			);
		}

		if ( empty( $pairs ) ) {
			return array();
		}

		$entities = array();
		foreach ( $pairs as $pair ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $pair['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $pair['answer'],
				),
			);
		}

		return array(
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);
	}

	/**
	 * Parse "Question | Answer" lines into structured FAQ entries.
	 *
	 * @param string $raw Newline-delimited Q|A text.
	 * @return array<int, array<string, string>>
	 */
	public function parse_faq_lines( $raw ) {
		$result = array();
		$lines  = preg_split( '/\r\n|\r|\n/', trim( $raw ) );
		if ( ! is_array( $lines ) ) {
			return $result;
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line || false === strpos( $line, '|' ) ) {
				continue;
			}
			$parts = explode( '|', $line, 2 );
			$q     = sanitize_text_field( trim( $parts[0] ) );
			$a     = sanitize_text_field( trim( $parts[1] ) );
			if ( '' !== $q && '' !== $a ) {
				$result[] = array(
					'question' => $q,
					'answer'   => $a,
				);
			}
		}
		return $result;
	}
}
