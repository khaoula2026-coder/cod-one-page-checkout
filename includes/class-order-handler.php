<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Order_Handler {

	public function __construct() {
		add_action( 'wp_ajax_cod_opc_submit_order', array( $this, 'handle_submit_order' ) );
		add_action( 'wp_ajax_nopriv_cod_opc_submit_order', array( $this, 'handle_submit_order' ) );

		add_action( 'wp_ajax_cod_opc_apply_coupon', array( $this, 'handle_apply_coupon' ) );
		add_action( 'wp_ajax_nopriv_cod_opc_apply_coupon', array( $this, 'handle_apply_coupon' ) );
	}

	/**
	 * Calculate coupon discount cleanly for a single product + offer quantity/amount.
	 *
	 * @param string     $coupon_code Coupon code string.
	 * @param WC_Product $product     WooCommerce product object.
	 * @param int        $qty         Selected quantity.
	 * @param float      $subtotal    Selected offer subtotal.
	 * @return array|WP_Error Array with 'code' and 'discount', or WP_Error on failure.
	 */
	protected function validate_and_calculate_coupon( $coupon_code, $product, $qty, $subtotal ) {
		$coupon_code = wc_format_coupon_code( sanitize_text_field( wp_unslash( $coupon_code ) ) );

		if ( '' === $coupon_code ) {
			return new WP_Error( 'empty_coupon', __( 'Please enter a coupon code.', 'cod-one-page' ) );
		}

		if ( ! wc_coupons_enabled() ) {
			return new WP_Error( 'coupons_disabled', __( 'Coupons are currently disabled.', 'cod-one-page' ) );
		}

		$coupon = new WC_Coupon( $coupon_code );
		if ( ! $coupon->get_id() ) {
			return new WP_Error( 'invalid_coupon', __( 'This coupon code does not exist.', 'cod-one-page' ) );
		}

		// Check expiry date if set
		$expiry = $coupon->get_date_expires();
		if ( $expiry && time() > $expiry->getTimestamp() ) {
			return new WP_Error( 'expired_coupon', __( 'This coupon code has expired.', 'cod-one-page' ) );
		}

		// Check product restrictions if defined on the coupon
		$product_ids = $coupon->get_product_ids();
		$product_id  = $product->get_id();
		if ( ! empty( $product_ids ) && ! in_array( $product_id, $product_ids, true ) ) {
			return new WP_Error( 'product_not_eligible', __( 'This coupon is not valid for this product.', 'cod-one-page' ) );
		}

		$excluded_product_ids = $coupon->get_excluded_product_ids();
		if ( ! empty( $excluded_product_ids ) && in_array( $product_id, $excluded_product_ids, true ) ) {
			return new WP_Error( 'product_excluded', __( 'This coupon cannot be applied to this product.', 'cod-one-page' ) );
		}

		// Check minimum spend if set
		$min_amount = (float) $coupon->get_minimum_amount();
		if ( $min_amount > 0 && $subtotal < $min_amount ) {
			return new WP_Error(
				'min_spend_not_met',
				sprintf(
					/* translators: %s: Minimum spend amount */
					__( 'Minimum order amount for this coupon is %s.', 'cod-one-page' ),
					wp_strip_all_tags( wc_price( $min_amount ) )
				)
			);
		}

		// Check maximum spend if set
		$max_amount = (float) $coupon->get_maximum_amount();
		if ( $max_amount > 0 && $subtotal > $max_amount ) {
			return new WP_Error(
				'max_spend_exceeded',
				sprintf(
					/* translators: %s: Maximum spend amount */
					__( 'Maximum order amount for this coupon is %s.', 'cod-one-page' ),
					wp_strip_all_tags( wc_price( $max_amount ) )
				)
			);
		}

		// Check usage limits
		$usage_limit = (int) $coupon->get_usage_limit();
		if ( $usage_limit > 0 && (int) $coupon->get_usage_count() >= $usage_limit ) {
			return new WP_Error( 'usage_limit_reached', __( 'Coupon usage limit has been reached.', 'cod-one-page' ) );
		}

		$discount_type = $coupon->get_discount_type();
		$amount        = (float) $coupon->get_amount();
		$discount      = 0.0;

		if ( 'percent' === $discount_type ) {
			$discount = ( $subtotal * $amount ) / 100.0;
		} elseif ( 'fixed_product' === $discount_type ) {
			$discount = $amount * max( 1, (int) $qty );
		} else {
			// Default / fixed_cart
			$discount = $amount;
		}

		$discount = min( max( 0.0, (float) $subtotal ), max( 0.0, (float) $discount ) );

		return array(
			'code'     => $coupon->get_code(),
			'discount' => round( $discount, wc_get_price_decimals() ),
		);
	}

	/**
	 * AJAX handler for applying a coupon code and returning real discount amount.
	 */
	public function handle_apply_coupon() {
		check_ajax_referer( 'cod_opc_create_order_nonce', 'nonce' );

		$product_id  = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
		$offer_index = isset( $_POST['offer_index'] ) ? intval( $_POST['offer_index'] ) : 0;
		$coupon_code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid product.', 'cod-one-page' ),
			) );
		}

		$offers = get_post_meta( $product_id, '_cod_opc_offers', true );
		$qty    = 1;
		$total  = (float) $product->get_price();

		if ( is_array( $offers ) && isset( $offers[ $offer_index ] ) ) {
			$qty   = max( 1, intval( $offers[ $offer_index ]['qty'] ) );
			$total = (float) $offers[ $offer_index ]['sale_price'];
		}

		$result = $this->validate_and_calculate_coupon( $coupon_code, $product, $qty, $total );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array(
				'message' => $result->get_error_message(),
			) );
		}

		wp_send_json_success( array(
			'code'     => $result['code'],
			'discount' => $result['discount'],
			'message'  => sprintf(
				/* translators: %s: Coupon code */
				__( 'Coupon "%s" applied.', 'cod-one-page' ),
				$result['code']
			),
		) );
	}

	public function handle_submit_order() {
		check_ajax_referer( 'cod_opc_create_order_nonce', 'nonce' );

		$product_id   = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;
		$product_sku  = isset( $_POST['product_sku'] ) ? sanitize_text_field( wp_unslash( $_POST['product_sku'] ) ) : '';
		$product_name = isset( $_POST['product_name'] ) ? sanitize_text_field( wp_unslash( $_POST['product_name'] ) ) : '';
		$product_link = isset( $_POST['product_link'] ) ? esc_url_raw( wp_unslash( $_POST['product_link'] ) ) : '';
		$offer_index  = isset( $_POST['offer_index'] ) ? intval( $_POST['offer_index'] ) : 0;
		$full_name    = isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : '';
		$phone        = isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : '';
		$city         = isset( $_POST['customer_city'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_city'] ) ) : '';
		$address      = isset( $_POST['customer_address'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_address'] ) ) : '';
		$coupon_code  = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';

		if ( ! $product_id || empty( $full_name ) || empty( $phone ) || empty( $address ) ) {
			wp_send_json_error( array(
				'message' => __( 'Please fill in your name, phone number, and delivery address.', 'cod-one-page' ),
			) );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_type( 'simple' ) ) {
			wp_send_json_error( array(
				'message' => __( 'Invalid product.', 'cod-one-page' ),
			) );
		}

		$offers = get_post_meta( $product_id, '_cod_opc_offers', true );
		if ( ! is_array( $offers ) || ! isset( $offers[ $offer_index ] ) ) {
			wp_send_json_error( array(
				'message' => __( 'Selected offer is no longer available.', 'cod-one-page' ),
			) );
		}

		$selected_offer = $offers[ $offer_index ];
		$qty            = max( 1, intval( $selected_offer['qty'] ) );
		$bundle_total   = (float) $selected_offer['sale_price'];

		$applied_coupon_code = '';
		$coupon_discount     = 0.0;

		if ( '' !== trim( $coupon_code ) ) {
			$coupon_check = $this->validate_and_calculate_coupon( $coupon_code, $product, $qty, $bundle_total );
			if ( is_wp_error( $coupon_check ) ) {
				wp_send_json_error( array(
					'message' => $coupon_check->get_error_message(),
				) );
			}
			$applied_coupon_code = $coupon_check['code'];
			$coupon_discount     = (float) $coupon_check['discount'];
		}

		try {
			$order = wc_create_order();

			// Add product with exact bundle offer price
			$order->add_product( $product, $qty, array(
				'subtotal' => $bundle_total,
				'total'    => $bundle_total,
			) );

			// Split full name into first and last name cleanly
			$name_parts = explode( ' ', trim( $full_name ), 2 );
			$first_name = $name_parts[0];
			$last_name  = isset( $name_parts[1] ) ? $name_parts[1] : '';

			$billing_address = array(
				'first_name' => $first_name,
				'last_name'  => $last_name,
				'phone'      => $phone,
				'city'       => $city,
				'address_1'  => $address,
			);

			$order->set_address( $billing_address, 'billing' );
			$order->set_address( $billing_address, 'shipping' );

			// Set Cash on Delivery payment method
			$order->set_payment_method( 'cod' );
			$order->set_payment_method_title( __( 'Cash on delivery', 'cod-one-page' ) );

			// Apply coupon to order if valid
			if ( '' !== $applied_coupon_code && $coupon_discount > 0 ) {
				$order->apply_coupon( $applied_coupon_code );
			}

			// Save selected bundle offer title as order note
			$order->add_order_note(
				sprintf(
					/* translators: 1: Offer title, 2: Quantity */
					__( 'Ordered via One-Page COD Form. Selected Offer: %1$s (Qty: %2$d)', 'cod-one-page' ),
					$selected_offer['title'],
					$qty
				)
			);

			$order->calculate_totals();
			$order->update_status( 'processing', __( 'New COD order created from product page.', 'cod-one-page' ) );

			wp_send_json_success( array(
				'redirect_url' => $order->get_checkout_order_received_url(),
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array(
				'message' => __( 'Something went wrong while creating your order. Please try again.', 'cod-one-page' ),
			) );
		}
	}
}