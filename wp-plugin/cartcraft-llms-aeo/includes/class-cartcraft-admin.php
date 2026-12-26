<?php
/**
 * Admin settings page and per-product FAQ metabox for CartCraft LLMs.txt & AEO.
 *
 * @package CartCraft_LLMs_AEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CartCraft_Admin
 */
class CartCraft_Admin {

	/**
	 * Generator dependency.
	 *
	 * @var CartCraft_LLMs_Generator
	 */
	private $generator;

	/**
	 * Constructor.
	 *
	 * @param CartCraft_LLMs_Generator $generator Generator instance.
	 */
	public function __construct( CartCraft_LLMs_Generator $generator ) {
		$this->generator = $generator;
	}

	/**
	 * Register admin menus, settings, actions, and product FAQ metabox.
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_cartcraft_flush_llms_cache', array( $this, 'handle_flush_action' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_product_faq_metabox' ) );
		add_action( 'save_post_product', array( $this, 'save_product_faq_metabox' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CARTCRAFT_LLMS_AEO_FILE ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Add Settings shortcut link on Plugins list screen.
	 *
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public function add_plugin_action_links( $links ) {
		$url = admin_url( 'admin.php?page=cartcraft-llms-aeo' );
		if ( ! class_exists( 'WooCommerce' ) ) {
			$url = admin_url( 'options-general.php?page=cartcraft-llms-aeo' );
		}
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'cartcraft-llms-aeo' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Register WooCommerce submenu page (falls back to Settings menu if WC inactive).
	 */
	public function register_menu() {
		if ( class_exists( 'WooCommerce' ) ) {
			add_submenu_page(
				'woocommerce',
				__( 'CartCraft LLMs.txt & AEO', 'cartcraft-llms-aeo' ),
				__( 'LLMs.txt & AEO', 'cartcraft-llms-aeo' ),
				'manage_woocommerce',
				'cartcraft-llms-aeo',
				array( $this, 'render_settings_page' )
			);
		} else {
			add_options_page(
				__( 'CartCraft LLMs.txt & AEO', 'cartcraft-llms-aeo' ),
				__( 'CartCraft LLMs.txt', 'cartcraft-llms-aeo' ),
				'manage_options',
				'cartcraft-llms-aeo',
				array( $this, 'render_settings_page' )
			);
		}
	}

	/**
	 * Register option group and sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'cartcraft_llms_aeo_group',
			CARTCRAFT_LLMS_AEO_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => cartcraft_llms_aeo_default_settings(),
			)
		);
	}

	/**
	 * Sanitize all plugin settings strictly before persisting.
	 *
	 * @param mixed $input Raw submitted settings array.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$allowed_intervals = array( 'hourly', 'twicedaily', 'daily' );
		$interval          = isset( $input['pro_auto_sync_interval'] ) ? sanitize_key( (string) $input['pro_auto_sync_interval'] ) : 'hourly';
		if ( ! in_array( $interval, $allowed_intervals, true ) ) {
			$interval = 'hourly';
		}

		$clean = array(
			'enable_llms_txt'          => ! empty( $input['enable_llms_txt'] ) ? 1 : 0,
			'enable_product_jsonld'    => ! empty( $input['enable_product_jsonld'] ) ? 1 : 0,
			'enable_faq_jsonld'        => ! empty( $input['enable_faq_jsonld'] ) ? 1 : 0,
			'include_out_of_stock'     => ! empty( $input['include_out_of_stock'] ) ? 1 : 0,
			'include_categories'       => ! empty( $input['include_categories'] ) ? 1 : 0,
			'store_summary'            => isset( $input['store_summary'] ) ? sanitize_text_field( (string) $input['store_summary'] ) : '',
			'shipping_policy_summary'  => isset( $input['shipping_policy_summary'] ) ? sanitize_text_field( (string) $input['shipping_policy_summary'] ) : '',
			'shipping_policy_url'      => isset( $input['shipping_policy_url'] ) ? esc_url_raw( (string) $input['shipping_policy_url'] ) : '',
			'return_policy_summary'    => isset( $input['return_policy_summary'] ) ? sanitize_text_field( (string) $input['return_policy_summary'] ) : '',
			'return_policy_url'        => isset( $input['return_policy_url'] ) ? esc_url_raw( (string) $input['return_policy_url'] ) : '',
			'return_window_days'       => isset( $input['return_window_days'] ) ? min( 365, absint( $input['return_window_days'] ) ) : 30,
			'default_brand_name'       => isset( $input['default_brand_name'] ) ? sanitize_text_field( (string) $input['default_brand_name'] ) : '',
			'store_faqs_raw'           => isset( $input['store_faqs_raw'] ) ? sanitize_textarea_field( (string) $input['store_faqs_raw'] ) : '',
			'pro_license_key'          => isset( $input['pro_license_key'] ) ? strtoupper( sanitize_text_field( (string) $input['pro_license_key'] ) ) : '',
			'pro_multi_currency_codes' => isset( $input['pro_multi_currency_codes'] ) ? strtoupper( sanitize_text_field( (string) $input['pro_multi_currency_codes'] ) ) : '',
			'pro_auto_sync_interval'   => $interval,
		);

		$this->generator->flush_cache();
		return $clean;
	}

	/**
	 * Handle nonce-protected cache rebuild and rewrite flush action.
	 */
	public function handle_flush_action() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'cartcraft-llms-aeo' ) );
		}

		check_admin_referer( 'cartcraft_llms_aeo_flush', 'cartcraft_flush_nonce' );

		CartCraft_LLMs_Generator::add_rewrite_rules();
		flush_rewrite_rules();
		$this->generator->flush_cache();
		$this->generator->get_llms_txt( true );

		$redirect_base = class_exists( 'WooCommerce' )
			? admin_url( 'admin.php?page=cartcraft-llms-aeo' )
			: admin_url( 'options-general.php?page=cartcraft-llms-aeo' );

		wp_safe_redirect( add_query_arg( 'cartcraft_flushed', '1', $redirect_base ) );
		exit;
	}

	/**
	 * Register per-product FAQ metabox on the WooCommerce product edit screen.
	 */
	public function register_product_faq_metabox() {
		add_meta_box(
			'cartcraft_product_faq_box',
			__( 'CartCraft AEO Product FAQs (FAQPage JSON-LD)', 'cartcraft-llms-aeo' ),
			array( $this, 'render_product_faq_metabox' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Render per-product FAQ metabox.
	 *
	 * @param WP_Post $post Product post object.
	 */
	public function render_product_faq_metabox( $post ) {
		wp_nonce_field( 'cartcraft_save_product_faqs', 'cartcraft_product_faqs_nonce' );
		$value = (string) get_post_meta( $post->ID, CartCraft_Schema_Emitter::FAQ_META_KEY, true );

		echo '<p>' . esc_html__( 'Enter one Question | Answer pair per line to emit FAQPage JSON-LD on this product page.', 'cartcraft-llms-aeo' ) . '</p>';
		echo '<textarea name="cartcraft_product_faqs" rows="5" class="large-text code" placeholder="Is this dishwasher safe? | Yes, top-rack dishwasher safe up to 65C.">' . esc_textarea( $value ) . '</textarea>';
	}

	/**
	 * Persist per-product FAQ metabox after verifying nonce and capabilities.
	 *
	 * @param int $post_id Product post ID.
	 */
	public function save_product_faq_metabox( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['cartcraft_product_faqs_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['cartcraft_product_faqs_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'cartcraft_save_product_faqs' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['cartcraft_product_faqs'] )
			? sanitize_textarea_field( wp_unslash( $_POST['cartcraft_product_faqs'] ) )
			: '';

		if ( '' === trim( $raw ) ) {
			delete_post_meta( $post_id, CartCraft_Schema_Emitter::FAQ_META_KEY );
		} else {
			update_post_meta( $post_id, CartCraft_Schema_Emitter::FAQ_META_KEY, $raw );
		}
	}

	/**
	 * Render the plugin administration page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions to view this page.', 'cartcraft-llms-aeo' ) );
		}

		$settings        = cartcraft_llms_aeo_get_settings();
		$is_pro          = cartcraft_llms_aeo_is_pro_active( $settings );
		$sku_limit       = cartcraft_llms_aeo_get_sku_limit();
		$published_count = $this->generator->count_published_products();
		$indexed_count   = $sku_limit > 0 ? min( $published_count, $sku_limit ) : $published_count;
		$llms_url        = home_url( '/llms.txt' );
		$preview_text    = $this->generator->get_llms_txt( false );

		$allowed_inline = array(
			'code'   => array(),
			'strong' => array(),
			'a'      => array(
				'href'   => array(),
				'target' => array(),
				'rel'    => array(),
			),
		);

		$flushed = isset( $_GET['cartcraft_flushed'] ) ? sanitize_text_field( wp_unslash( $_GET['cartcraft_flushed'] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'CartCraft LLMs.txt & Product AEO', 'cartcraft-llms-aeo' ); ?></h1>
			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: live /llms.txt URL */
						__( 'Live catalog endpoint: <a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a> — zero external tracking or remote telemetry.', 'cartcraft-llms-aeo' ),
						esc_url( $llms_url ),
						esc_html( $llms_url )
					),
					$allowed_inline
				);
				?>
			</p>

			<?php if ( '1' === $flushed ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php echo esc_html__( 'Catalog /llms.txt cache rebuilt and rewrite rules refreshed.', 'cartcraft-llms-aeo' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="card" style="max-width: 960px; margin-bottom: 16px;">
				<h2 style="margin-top: 0;"><?php echo esc_html__( 'Plan & SKU Index Status', 'cartcraft-llms-aeo' ); ?></h2>
				<p>
					<strong><?php echo esc_html__( 'Tier:', 'cartcraft-llms-aeo' ); ?></strong>
					<?php echo $is_pro ? esc_html__( 'Pro ($49/yr — Unlimited SKUs, Auto-Sync, Multi-Currency)', 'cartcraft-llms-aeo' ) : esc_html__( 'Free (up to 50 SKUs indexed)', 'cartcraft-llms-aeo' ); ?>
					&nbsp;|&nbsp;
					<strong><?php echo esc_html__( 'Indexed SKUs:', 'cartcraft-llms-aeo' ); ?></strong>
					<?php
					echo esc_html(
						$sku_limit > 0
							? sprintf( '%d / %d (%d published)', $indexed_count, $sku_limit, $published_count )
							: sprintf( '%d / Unlimited', $indexed_count )
					);
					?>
				</p>
				<?php if ( ! $is_pro ) : ?>
					<p>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: %s: CartCraft storefront URL */
								__( 'Need more than 50 SKUs, scheduled auto-sync, and multi-currency Offer metadata? Upgrade to <strong>CartCraft Pro ($49/yr via Paddle Merchant of Record)</strong> at <a href="%s" target="_blank" rel="noopener noreferrer">bm14-cartcraft.pages.dev</a>.', 'cartcraft-llms-aeo' ),
								esc_url( 'https://bm14-cartcraft.pages.dev/#pricing' )
							),
							$allowed_inline
						);
						?>
					</p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="cartcraft_flush_llms_cache" />
					<?php wp_nonce_field( 'cartcraft_llms_aeo_flush', 'cartcraft_flush_nonce' ); ?>
					<?php submit_button( __( 'Rebuild /llms.txt Cache & Refresh Rewrite Rules', 'cartcraft-llms-aeo' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" style="max-width: 960px;">
				<?php settings_fields( 'cartcraft_llms_aeo_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Core Output Switches', 'cartcraft-llms-aeo' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[enable_llms_txt]" value="1" <?php checked( 1, absint( $settings['enable_llms_txt'] ) ); ?> />
									<?php echo esc_html__( 'Serve live /llms.txt catalog index', 'cartcraft-llms-aeo' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[enable_product_jsonld]" value="1" <?php checked( 1, absint( $settings['enable_product_jsonld'] ) ); ?> />
									<?php echo esc_html__( 'Emit enriched Product & Offer JSON-LD on product pages', 'cartcraft-llms-aeo' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[enable_faq_jsonld]" value="1" <?php checked( 1, absint( $settings['enable_faq_jsonld'] ) ); ?> />
									<?php echo esc_html__( 'Emit FAQPage JSON-LD from product and store FAQs', 'cartcraft-llms-aeo' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[include_categories]" value="1" <?php checked( 1, absint( $settings['include_categories'] ) ); ?> />
									<?php echo esc_html__( 'Include WooCommerce product categories in /llms.txt', 'cartcraft-llms-aeo' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[include_out_of_stock]" value="1" <?php checked( 1, absint( $settings['include_out_of_stock'] ) ); ?> />
									<?php echo esc_html__( 'Include out-of-stock SKUs in /llms.txt', 'cartcraft-llms-aeo' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_store_summary"><?php echo esc_html__( 'Store Summary', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_store_summary" type="text" class="large-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[store_summary]" value="<?php echo esc_attr( (string) $settings['store_summary'] ); ?>" placeholder="<?php echo esc_attr__( 'Specialty roast coffee shipped direct from Portland, OR.', 'cartcraft-llms-aeo' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_brand_name"><?php echo esc_html__( 'Default Brand Name', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_brand_name" type="text" class="regular-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[default_brand_name]" value="<?php echo esc_attr( (string) $settings['default_brand_name'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_shipping_summary"><?php echo esc_html__( 'Shipping Policy Summary', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_shipping_summary" type="text" class="large-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[shipping_policy_summary]" value="<?php echo esc_attr( (string) $settings['shipping_policy_summary'] ); ?>" placeholder="<?php echo esc_attr__( 'Ships in 1-2 business days. Free US ground shipping over $60.', 'cartcraft-llms-aeo' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_shipping_url"><?php echo esc_html__( 'Shipping Policy URL', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_shipping_url" type="url" class="regular-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[shipping_policy_url]" value="<?php echo esc_attr( (string) $settings['shipping_policy_url'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_return_summary"><?php echo esc_html__( 'Return Policy Summary', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_return_summary" type="text" class="large-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[return_policy_summary]" value="<?php echo esc_attr( (string) $settings['return_policy_summary'] ); ?>" placeholder="<?php echo esc_attr__( '30-day unopened returns with prepaid US label.', 'cartcraft-llms-aeo' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_return_url"><?php echo esc_html__( 'Return Policy URL', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_return_url" type="url" class="regular-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[return_policy_url]" value="<?php echo esc_attr( (string) $settings['return_policy_url'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_return_days"><?php echo esc_html__( 'Return Window (Days)', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_return_days" type="number" min="0" max="365" class="small-text" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[return_window_days]" value="<?php echo esc_attr( (string) absint( $settings['return_window_days'] ) ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_store_faqs"><?php echo esc_html__( 'Store-Wide FAQs (Q | A per line)', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<textarea id="cartcraft_store_faqs" rows="4" class="large-text code" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[store_faqs_raw]" placeholder="Do you ship internationally? | Yes, we ship to Canada, UK, and EU via tracked courier."><?php echo esc_textarea( (string) $settings['store_faqs_raw'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_pro_key"><?php echo esc_html__( 'Pro License Key ($49/yr Paddle MoR)', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_pro_key" type="text" class="regular-text code" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[pro_license_key]" value="<?php echo esc_attr( (string) $settings['pro_license_key'] ); ?>" placeholder="CC-PRO-XXXX-XXXX-XXXX" />
							<p class="description"><?php echo esc_html__( 'Validated locally with zero remote phone-home requests. Unlocks unlimited SKUs, auto-sync cadence, and multi-currency listing.', 'cartcraft-llms-aeo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cartcraft_multi_currency"><?php echo esc_html__( 'Pro Multi-Currency Codes', 'cartcraft-llms-aeo' ); ?></label></th>
						<td>
							<input id="cartcraft_multi_currency" type="text" class="regular-text code" name="<?php echo esc_attr( CARTCRAFT_LLMS_AEO_OPTION_KEY ); ?>[pro_multi_currency_codes]" value="<?php echo esc_attr( (string) $settings['pro_multi_currency_codes'] ); ?>" placeholder="USD, CAD, EUR, GBP" />
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Settings', 'cartcraft-llms-aeo' ) ); ?>
			</form>

			<div class="card" style="max-width: 960px; margin-top: 20px;">
				<h2 style="margin-top: 0;"><?php echo esc_html__( 'Live /llms.txt Output Preview', 'cartcraft-llms-aeo' ); ?></h2>
				<textarea readonly="readonly" rows="16" class="large-text code"><?php echo esc_textarea( $preview_text ); ?></textarea>
			</div>
		</div>
		<?php
	}
}
