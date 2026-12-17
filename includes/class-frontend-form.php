<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Frontend_Form {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_cod_form' ), 35 );
		add_action( 'wp_head', array( $this, 'maybe_hide_default_add_to_cart' ) );
	}

	protected function get_shipping_cost_from_settings() {
		$shipping = 0.0;

		if ( class_exists( 'COD_OPC_Settings' ) ) {
			$settings_obj = new COD_OPC_Settings();
			if ( method_exists( $settings_obj, 'get_settings' ) ) {
				$all = $settings_obj->get_settings();
				if ( is_array( $all ) && isset( $all['shipping_cost'] ) && is_numeric( $all['shipping_cost'] ) ) {
					$shipping = (float) $all['shipping_cost'];
				}
			}
		}

		if ( 0.0 === $shipping ) {
			$opt_val = get_option( 'cod_opc_shipping_cost', '' );
			if ( '' !== $opt_val && is_numeric( $opt_val ) ) {
				$shipping = (float) $opt_val;
			}
		}

		return max( 0.0, (float) apply_filters( 'cod_opc_summary_shipping_cost', $shipping ) );
	}

	/**
	 * Convert various stored representations ('yes', 'active', 1, 'no', 'off', 0, false) to bool.
	 */
	protected function parse_bool_state( $value, $default = true ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_null( $value ) || '' === $value ) {
			return $default;
		}
		if ( is_numeric( $value ) ) {
			return ( (float) $value ) > 0;
		}
		$str = strtolower( trim( (string) $value ) );
		if ( in_array( $str, array( 'no', 'off', 'false', '0', 'inactive', 'hidden', 'disabled' ), true ) ) {
			return false;
		}
		if ( in_array( $str, array( 'yes', 'on', 'true', '1', 'active', 'visible', 'enabled' ), true ) ) {
			return true;
		}
		return $default;
	}

	/**
	 * Extract explicit active/enabled/visible state from an array item if present.
	 */
	protected function extract_state_from_item( $item ) {
		if ( ! is_array( $item ) ) {
			return $this->parse_bool_state( $item, null );
		}

		foreach ( array( 'active', 'enabled', 'status', 'visible', 'show' ) as $prop ) {
			if ( array_key_exists( $prop, $item ) ) {
				return $this->parse_bool_state( $item[ $prop ], null );
			}
		}

		return null;
	}

	/**
	 * Read global active state from COD_OPC_Settings and common option structures.
	 */
	protected function get_global_element_state( $element_key ) {
		$aliases = array(
			'name'           => array( 'name', 'full_name', 'customer_name', 'show_name', 'enable_name' ),
			'phone'          => array( 'phone', 'phone_number', 'customer_phone', 'show_phone', 'enable_phone' ),
			'city'           => array( 'city', 'customer_city', 'show_city', 'enable_city' ),
			'address'        => array( 'address', 'delivery_address', 'customer_address', 'show_address', 'enable_address' ),
			'quantity'       => array( 'quantity', 'qty', 'offers', 'bundles', 'show_offers', 'enable_offers' ),
			'coupon'         => array( 'coupon', 'coupon_code', 'coupons', 'show_coupon', 'enable_coupon' ),
			'summary'        => array( 'summary', 'order_summary', 'enable_summary', 'button_summary' ),
			'summary_submit' => array( 'summary_submit', 'summary', 'order_summary', 'submit_button' ),
			'whatsapp'       => array( 'whatsapp', 'whatsapp_button', 'wa_button', 'show_whatsapp', 'enable_whatsapp' ),
		);

		$keys_to_check = isset( $aliases[ $element_key ] ) ? $aliases[ $element_key ] : array( $element_key );

		$sources = array();

		if ( class_exists( 'COD_OPC_Settings' ) ) {
			$settings_obj = new COD_OPC_Settings();
			if ( method_exists( $settings_obj, 'get_settings' ) ) {
				$s = $settings_obj->get_settings();
				if ( is_array( $s ) ) {
					$sources[] = $s;
				}
			}
		}

		foreach ( array( 'cod_opc_settings', 'cod_opc_options', 'cod_opc_form_builder', 'cod_opc_global_settings', 'cod_opc_fields' ) as $opt_name ) {
			$opt = get_option( $opt_name, null );
			if ( is_array( $opt ) ) {
				$sources[] = $opt;
			}
		}

		foreach ( $sources as $src ) {
			// Check explicit disabled list if present
			foreach ( array( 'disabled_fields', 'hidden_fields', 'inactive_elements' ) as $disabled_list_key ) {
				if ( isset( $src[ $disabled_list_key ] ) && is_array( $src[ $disabled_list_key ] ) ) {
					foreach ( $keys_to_check as $k ) {
						if ( in_array( $k, $src[ $disabled_list_key ], true ) ) {
							return false;
						}
					}
				}
			}

			// Check nested arrays like elements, fields, form_builder, builder_fields
			foreach ( array( 'elements', 'fields', 'form_builder', 'builder_fields', 'toggles' ) as $sub_key ) {
				if ( isset( $src[ $sub_key ] ) && is_array( $src[ $sub_key ] ) ) {
					// Associative map: key => state or item array
					foreach ( $keys_to_check as $k ) {
						if ( isset( $src[ $sub_key ][ $k ] ) ) {
							$parsed = $this->extract_state_from_item( $src[ $sub_key ][ $k ] );
							if ( null !== $parsed ) {
								return $parsed;
							}
						}
					}

					// Indexed list of field items: [ ['key' => 'city', 'active' => 'no'], ... ]
					foreach ( $src[ $sub_key ] as $row ) {
						if ( is_array( $row ) ) {
							$row_key = isset( $row['key'] ) ? $row['key'] : ( isset( $row['id'] ) ? $row['id'] : '' );
							if ( '' !== $row_key && in_array( $row_key, $keys_to_check, true ) ) {
								$parsed = $this->extract_state_from_item( $row );
								if ( null !== $parsed ) {
									return $parsed;
								}
							}
						}
					}
				}
			}

			// Direct key in settings array
			foreach ( $keys_to_check as $k ) {
				if ( array_key_exists( $k, $src ) ) {
					$parsed = $this->extract_state_from_item( $src[ $k ] );
					if ( null !== $parsed ) {
						return $parsed;
					}
				}
			}
		}

		// Standalone WP options fallback
		foreach ( $keys_to_check as $k ) {
			foreach ( array( 'cod_opc_' . $k, 'cod_opc_show_' . $k, 'cod_opc_enable_' . $k ) as $single_opt ) {
				$val = get_option( $single_opt, null );
				if ( null !== $val ) {
					$parsed = $this->parse_bool_state( $val, null );
					if ( null !== $parsed ) {
						return $parsed;
					}
				}
			}
		}

		return true;
	}

	/**
	 * Resolve whether a form element is active ('yes') or inactive ('no')
	 * combining global settings and per-product override ('default', 'yes', 'no').
	 */
	protected function is_element_active( $product_id, $element_key, $override_meta_key ) {
		$override = get_post_meta( $product_id, $override_meta_key, true );

		if ( 'yes' === $override ) {
			return true;
		}
		if ( 'no' === $override ) {
			return false;
		}

		$global_active = $this->get_global_element_state( $element_key );

		return (bool) apply_filters( 'cod_opc_global_element_active', $global_active, $element_key, $product_id );
	}

	public function enqueue_assets() {
		if ( ! is_product() ) {
			return;
		}

		global $post;
		$product = wc_get_product( $post->ID );
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		if ( 'yes' !== get_post_meta( $post->ID, '_cod_opc_enabled', true ) ) {
			return;
		}

		wp_enqueue_style(
			'cod-opc-frontend-style',
			COD_OPC_URL . 'assets/css/frontend-style.css',
			array(),
			COD_OPC_VERSION
		);

		wp_enqueue_script(
			'cod-opc-frontend-script',
			COD_OPC_URL . 'assets/js/frontend-script.js',
			array( 'jquery' ),
			COD_OPC_VERSION,
			true
		);

		wp_localize_script( 'cod-opc-frontend-script', 'codOpcParams', array(
			'ajax_url'      => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'cod_opc_create_order_nonce' ),
			'shipping_cost' => $this->get_shipping_cost_from_settings(),
			'i18n'          => array(
				'processing' => __( 'Processing order...', 'cod-one-page' ),
				'error'      => __( 'Please fill in all required fields correctly.', 'cod-one-page' ),
			),
		) );
	}

	public function maybe_hide_default_add_to_cart() {
		if ( ! is_product() ) {
			return;
		}
		global $post;
		if ( 'yes' === get_post_meta( $post->ID, '_cod_opc_enabled', true ) && 'yes' === get_post_meta( $post->ID, '_cod_opc_hide_default_btn', true ) ) {
			echo '<style>.single-product form.cart { display: none !important; }</style>';
		}
	}

	public function render_cod_form() {
		global $product;

		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			return;
		}

		$product_id = $product->get_id();
		if ( 'yes' !== get_post_meta( $product_id, '_cod_opc_enabled', true ) ) {
			return;
		}

		if ( ! apply_filters( 'cod_opc_should_render_inline_form', true ) ) {
			return;
		}

		$offers = get_post_meta( $product_id, '_cod_opc_offers', true );
		if ( ! is_array( $offers ) || empty( $offers ) ) {
			return;
		}

		$form_heading       = get_post_meta( $product_id, '_cod_opc_form_heading', true ) ?: 'To order, please enter your details below:';
		$name_placeholder   = get_post_meta( $product_id, '_cod_opc_name_placeholder', true ) ?: 'Full name';
		$phone_placeholder  = get_post_meta( $product_id, '_cod_opc_phone_placeholder', true ) ?: 'Phone number';
		$city_placeholder   = get_post_meta( $product_id, '_cod_opc_city_placeholder', true ) ?: 'City';
		$addr_placeholder   = get_post_meta( $product_id, '_cod_opc_addr_placeholder', true ) ?: 'Delivery address';
		$coupon_placeholder = get_post_meta( $product_id, '_cod_opc_coupon_placeholder', true ) ?: 'Coupon code';

		$show_name    = $this->is_element_active( $product_id, 'name', '_cod_opc_state_name' );
		$show_phone   = $this->is_element_active( $product_id, 'phone', '_cod_opc_state_phone' );
		$show_city    = $this->is_element_active( $product_id, 'city', '_cod_opc_state_city' );
		$show_address = $this->is_element_active( $product_id, 'address', '_cod_opc_state_address' );
		$show_coupon  = $this->is_element_active( $product_id, 'coupon', '_cod_opc_state_coupon' );

		$enable_summary      = $this->is_element_active( $product_id, 'summary', '_cod_opc_state_summary' );
		$offers_heading      = get_post_meta( $product_id, '_cod_opc_offers_heading', true ) ?: 'Bundle and save';
		$button_text         = get_post_meta( $product_id, '_cod_opc_button_text', true ) ?: 'Buy now - Cash on delivery';
		$whatsapp_number     = trim( (string) get_post_meta( $product_id, '_cod_opc_whatsapp_number', true ) );
		$whatsapp_clean      = preg_replace( '/[^0-9]/', '', $whatsapp_number );
		$product_sku         = $product->get_sku();
		$custom_product_name = get_post_meta( $product_id, '_cod_opc_custom_product_name', true );
		$final_product_name  = ! empty( $custom_product_name ) ? $custom_product_name : $product->get_name();
		$product_link        = get_post_meta( $product_id, '_cod_opc_product_link', true );

		// Ensure one default offer is selected
		$has_default = false;
		foreach ( $offers as $offer ) {
			if ( isset( $offer['default'] ) && 'yes' === $offer['default'] ) {
				$has_default = true;
				break;
			}
		}
		if ( ! $has_default ) {
			$offers[0]['default'] = 'yes';
		}

		// Selected offer initial price + shipping for summary
		$active_offer = $offers[0];
		foreach ( $offers as $offer ) {
			if ( isset( $offer['default'] ) && 'yes' === $offer['default'] ) {
				$active_offer = $offer;
				break;
			}
		}
		$initial_price = isset( $active_offer['sale_price'] ) ? (float) $active_offer['sale_price'] : 0.0;
		$shipping_cost = $this->get_shipping_cost_from_settings();
		$initial_total = max( 0.0, $initial_price + $shipping_cost );
		?>
		<div class="cod-opc-card-wrapper">
			<form id="cod-opc-order-form" class="cod-opc-form" novalidate>
				<input type="hidden" name="product_id" value="<?php echo esc_attr( $product_id ); ?>">

				<input type="hidden" name="product_sku" value="<?php echo esc_attr( $product_sku ); ?>">
				<input type="hidden" name="product_name" value="<?php echo esc_attr( $final_product_name ); ?>">

				<input type="hidden" name="product_link" value="<?php echo esc_attr( $product_link ); ?>">

				<h3 class="cod-opc-heading"><?php echo esc_html( $form_heading ); ?></h3>

				<div class="cod-opc-fields">
					<?php if ( $show_name ) : ?>
						<!-- Full Name -->
						<div class="cod-opc-field-row">
							<span class="cod-opc-icon-circle" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<circle cx="12" cy="12" r="10"></circle>
									<circle cx="12" cy="9" r="3"></circle>
									<path d="M6.168 18.849A4 4 0 0 1 10 16h4a4 4 0 0 1 3.834 2.855"></path>
								</svg>
							</span>
							<input type="text" name="customer_name" class="cod-opc-input" placeholder="<?php echo esc_attr( $name_placeholder ); ?>" required>
						</div>
					<?php endif; ?>

					<?php if ( $show_phone ) : ?>
						<!-- Phone Number -->
						<div class="cod-opc-field-row">
							<span class="cod-opc-icon-circle" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
								</svg>
							</span>
							<input type="tel" name="customer_phone" class="cod-opc-input" placeholder="<?php echo esc_attr( $phone_placeholder ); ?>" required>
						</div>
					<?php endif; ?>

					<?php if ( $show_city ) : ?>
						<!-- City (قبل Address) -->
						<div class="cod-opc-field-row">
							<span class="cod-opc-icon-circle" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M12 22s-8-4.5-8-11.8A8 8 0 0 1 12 2a8 8 0 0 1 8 8.2c0 7.3-8 11.8-8 11.8z"></path>
									<circle cx="12" cy="10" r="3"></circle>
								</svg>
							</span>
							<input type="text" name="customer_city" class="cod-opc-input" placeholder="<?php echo esc_attr( $city_placeholder ); ?>">
						</div>
					<?php endif; ?>

					<?php if ( $show_address ) : ?>
						<!-- Delivery Address -->
						<div class="cod-opc-field-row">
							<span class="cod-opc-icon-circle" aria-hidden="true">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
									<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
									<circle cx="12" cy="10" r="3"></circle>
								</svg>
							</span>
							<input type="text" name="customer_address" class="cod-opc-input" placeholder="<?php echo esc_attr( $addr_placeholder ); ?>" required>
						</div>
					<?php endif; ?>
				</div>

				<!-- Bundle and Save Section -->
				<div class="cod-opc-offers-header">
					<span class="cod-opc-basket-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
							<path d="M5 11h14l-1.5 9h-11z"></path>
							<path d="M9 11l3-6"></path>
							<path d="M15 11l-3-6"></path>
							<line x1="9" y1="15" x2="9" y2="17"></line>
							<line x1="12" y1="15" x2="12" y2="17"></line>
							<line x1="15" y1="15" x2="15" y2="17"></line>
						</svg>
					</span>
					<span class="cod-opc-offers-title"><?php echo esc_html( $offers_heading ); ?></span>
					<span class="cod-opc-header-line"></span>
				</div>

				<div class="cod-opc-offers-list">
					<?php foreach ( $offers as $index => $offer ) :
						$is_selected = ( isset( $offer['default'] ) && 'yes' === $offer['default'] );
						$sale_price  = (float) $offer['sale_price'];
						$old_price   = (float) $offer['old_price'];
						$badge       = trim( $offer['badge'] );
						?>
						<label
							class="cod-opc-offer-item <?php echo $is_selected ? 'is-selected' : ''; ?>"
							data-sale-price="<?php echo esc_attr( $sale_price ); ?>"
						>
							<?php if ( ! empty( $badge ) ) : ?>
								<span class="cod-opc-badge"><?php echo esc_html( $badge ); ?></span>
							<?php endif; ?>

							<div class="cod-opc-offer-left">
								<input type="radio" name="offer_index" value="<?php echo esc_attr( $index ); ?>" <?php checked( $is_selected ); ?>>
								<span class="cod-opc-radio-custom"></span>
								<span class="cod-opc-offer-label"><?php echo esc_html( $offer['title'] ); ?></span>
							</div>

							<div class="cod-opc-offer-right">
								<span class="cod-opc-sale-price"><?php echo wp_kses_post( wc_price( $sale_price ) ); ?></span>
								<?php if ( $old_price > 0 ) : ?>
									<span class="cod-opc-old-price"><?php echo wp_kses_post( wc_price( $old_price ) ); ?></span>
								<?php endif; ?>
							</div>
						</label>
					<?php endforeach; ?>
				</div>

				<?php if ( $show_coupon ) : ?>
					<!-- Coupon Code (تحت الحقول وقبل Summary و Submit) -->
					<div class="cod-opc-field-row cod-opc-coupon-box">
						<input type="text" name="coupon_code" id="cod-opc-coupon-code" class="cod-opc-input" placeholder="<?php echo esc_attr( $coupon_placeholder ); ?>">
						<button type="button" id="cod-opc-apply-coupon" class="cod-opc-coupon-btn">
							<?php esc_html_e( 'Apply', 'cod-one-page' ); ?>
						</button>
						<div id="cod-opc-coupon-feedback" class="cod-opc-coupon-feedback" style="display:none;"></div>
					</div>
				<?php endif; ?>

				<!-- Order Summary (تحت Coupon Code وقبل Submit، يظهر فقط إذا كان مفعلاً) -->
				<?php if ( $enable_summary ) : ?>
					<div id="cod-opc-order-summary" class="cod-opc-summary-box" data-shipping="<?php echo esc_attr( $shipping_cost ); ?>" data-discount="0">
						<div class="cod-opc-summary-row">
							<span class="cod-opc-summary-label"><?php esc_html_e( 'Subtotal', 'cod-one-page' ); ?></span>
							<strong id="cod-opc-summary-subtotal" class="cod-opc-summary-val"><?php echo esc_html( number_format_i18n( $initial_price, 2 ) ); ?></strong>
						</div>
						<div class="cod-opc-summary-row cod-opc-discount-row" style="display:none;">
							<span class="cod-opc-summary-label"><?php esc_html_e( 'Discount', 'cod-one-page' ); ?></span>
							<strong id="cod-opc-summary-discount" class="cod-opc-summary-val">-0.00</strong>
						</div>
						<div class="cod-opc-summary-row">
							<span class="cod-opc-summary-label"><?php esc_html_e( 'Shipping', 'cod-one-page' ); ?></span>
							<strong id="cod-opc-summary-shipping" class="cod-opc-summary-val"><?php echo esc_html( number_format_i18n( $shipping_cost, 2 ) ); ?></strong>
						</div>
						<div class="cod-opc-summary-row cod-opc-summary-total-row">
							<span class="cod-opc-summary-label"><?php esc_html_e( 'Total', 'cod-one-page' ); ?></span>
							<strong id="cod-opc-summary-total" class="cod-opc-summary-val"><?php echo esc_html( number_format_i18n( $initial_total, 2 ) ); ?></strong>
						</div>
					</div>
				<?php endif; ?>

				<div class="cod-opc-message" style="display:none;"></div>

				<!-- Submit Button -->
				<button type="submit" class="cod-opc-submit-btn" data-default-text="<?php echo esc_attr( $button_text ); ?>">
					<?php echo esc_html( $button_text ); ?>
				</button>

				<!-- WhatsApp Button (تحت Submit Button، يظهر فقط إذا كان الرقم غير فارغ) -->
				<?php if ( '' !== $whatsapp_clean ) :
					$wa_msg = rawurlencode( __( 'Hello, I want to order: ', 'cod-one-page' ) . $final_product_name );
					?>
					<a
						href="<?php echo esc_url( 'https://wa.me/' . $whatsapp_clean . '?text=' . $wa_msg ); ?>"
						target="_blank"
						rel="noopener noreferrer"
						class="cod-opc-whatsapp-btn"
					>
						<?php esc_html_e( 'Order via WhatsApp', 'cod-one-page' ); ?>
					</a>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}
}