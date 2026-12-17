<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Admin_Metabox {

	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );
	}

	public function add_product_data_tab( $tabs ) {
		$tabs['cod_one_page'] = array(
			'label'    => __( 'COD One-Page Form', 'cod-one-page' ),
			'target'   => 'cod_one_page_product_data',
			'class'    => array( 'show_if_simple' ),
			'priority' => 60,
		);
		return $tabs;
	}

	/**
	 * Normalize meta override value: 'default', 'yes', or 'no'.
	 */
	protected function get_override_state( $post_id, $meta_key, $legacy_default = 'default' ) {
		$val = get_post_meta( $post_id, $meta_key, true );
		if ( in_array( $val, array( 'default', 'yes', 'no' ), true ) ) {
			return $val;
		}
		return $legacy_default;
	}

	public function render_product_data_panel() {
		global $post;

		$enabled          = get_post_meta( $post->ID, '_cod_opc_enabled', true );
		$hide_default_btn = get_post_meta( $post->ID, '_cod_opc_hide_default_btn', true );
		$form_heading     = get_post_meta( $post->ID, '_cod_opc_form_heading', true );

		$name_placeholder   = get_post_meta( $post->ID, '_cod_opc_name_placeholder', true );
		$phone_placeholder  = get_post_meta( $post->ID, '_cod_opc_phone_placeholder', true );
		$city_placeholder   = get_post_meta( $post->ID, '_cod_opc_city_placeholder', true );
		$addr_placeholder   = get_post_meta( $post->ID, '_cod_opc_addr_placeholder', true );
		$coupon_placeholder = get_post_meta( $post->ID, '_cod_opc_coupon_placeholder', true );

		$state_name    = $this->get_override_state( $post->ID, '_cod_opc_state_name', 'default' );
		$state_phone   = $this->get_override_state( $post->ID, '_cod_opc_state_phone', 'default' );
		$state_city    = $this->get_override_state( $post->ID, '_cod_opc_state_city', 'default' );
		$state_address = $this->get_override_state( $post->ID, '_cod_opc_state_address', 'default' );
		$state_coupon  = $this->get_override_state( $post->ID, '_cod_opc_state_coupon', 'default' );
		$state_summary = $this->get_override_state( $post->ID, '_cod_opc_state_summary', 'default' );

		$offers_heading = get_post_meta( $post->ID, '_cod_opc_offers_heading', true );
		$button_text    = get_post_meta( $post->ID, '_cod_opc_button_text', true );
		$whatsapp_num   = get_post_meta( $post->ID, '_cod_opc_whatsapp_number', true );
		$custom_name    = get_post_meta( $post->ID, '_cod_opc_custom_product_name', true );
		$product_link   = get_post_meta( $post->ID, '_cod_opc_product_link', true );
		$offers         = get_post_meta( $post->ID, '_cod_opc_offers', true );

		// Default English strings
		if ( '' === $form_heading ) {
			$form_heading = 'To order, please enter your details below:';
		}
		if ( '' === $name_placeholder ) {
			$name_placeholder = 'Full name';
		}
		if ( '' === $phone_placeholder ) {
			$phone_placeholder = 'Phone number';
		}
		if ( '' === $city_placeholder ) {
			$city_placeholder = 'City';
		}
		if ( '' === $addr_placeholder ) {
			$addr_placeholder = 'Delivery address';
		}
		if ( '' === $coupon_placeholder ) {
			$coupon_placeholder = 'Coupon code';
		}
		if ( '' === $offers_heading ) {
			$offers_heading = 'Bundle and save';
		}
		if ( '' === $button_text ) {
			$button_text = 'Buy now - Cash on delivery';
		}

		$state_options = array(
			'default' => __( 'Default (Global Settings)', 'cod-one-page' ),
			'yes'     => __( 'Active (Show on this product)', 'cod-one-page' ),
			'no'      => __( 'No (Hide on this product)', 'cod-one-page' ),
		);

		if ( ! is_array( $offers ) || empty( $offers ) ) {
			$product    = wc_get_product( $post->ID );
			$base_price = $product ? (float) $product->get_price() : 100;
			$offers     = array(
				array(
					'qty'        => 1,
					'title'      => 'Buy 1 only',
					'sale_price' => $base_price,
					'old_price'  => $base_price,
					'badge'      => '',
					'default'    => 'yes',
				),
				array(
					'qty'        => 2,
					'title'      => 'Buy 1, get the 2nd at half price',
					'sale_price' => $base_price * 1.5,
					'old_price'  => $base_price * 2,
					'badge'      => 'POPULAR',
					'default'    => 'no',
				),
				array(
					'qty'        => 3,
					'title'      => 'Buy 2, get the 3rd free',
					'sale_price' => $base_price * 2,
					'old_price'  => $base_price * 3,
					'badge'      => '',
					'default'    => 'no',
				),
			);
		}
		?>
		<div id="cod_one_page_product_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php
				woocommerce_wp_checkbox( array(
					'id'          => '_cod_opc_enabled',
					'label'       => __( 'Enable COD Form', 'cod-one-page' ),
					'description' => __( 'Display the one-page COD order form on this simple product page.', 'cod-one-page' ),
					'value'       => $enabled,
				) );

				woocommerce_wp_checkbox( array(
					'id'          => '_cod_opc_hide_default_btn',
					'label'       => __( 'Hide Add to Cart Button', 'cod-one-page' ),
					'description' => __( 'Hide the standard WooCommerce Add to Cart form when COD form is active.', 'cod-one-page' ),
					'value'       => '' === $hide_default_btn ? 'yes' : $hide_default_btn,
				) );

				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_summary',
					'label'   => __( 'Order Summary State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_summary,
				) );
				?>
			</div>

			<div class="options_group">
				<h4 style="padding-left:12px;margin-bottom:5px;"><?php esc_html_e( 'Form Texts, Placeholders & Field State', 'cod-one-page' ); ?></h4>
				<?php
				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_form_heading',
					'label' => __( 'Form Heading', 'cod-one-page' ),
					'value' => $form_heading,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_name_placeholder',
					'label' => __( 'Name Placeholder', 'cod-one-page' ),
					'value' => $name_placeholder,
				) );
				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_name',
					'label'   => __( 'Name Field State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_name,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_phone_placeholder',
					'label' => __( 'Phone Placeholder', 'cod-one-page' ),
					'value' => $phone_placeholder,
				) );
				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_phone',
					'label'   => __( 'Phone Field State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_phone,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_city_placeholder',
					'label' => __( 'City Placeholder', 'cod-one-page' ),
					'value' => $city_placeholder,
				) );
				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_city',
					'label'   => __( 'City Field State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_city,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_addr_placeholder',
					'label' => __( 'Address Placeholder', 'cod-one-page' ),
					'value' => $addr_placeholder,
				) );
				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_address',
					'label'   => __( 'Address Field State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_address,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_coupon_placeholder',
					'label' => __( 'Coupon Placeholder', 'cod-one-page' ),
					'value' => $coupon_placeholder,
				) );
				woocommerce_wp_select( array(
					'id'      => '_cod_opc_state_coupon',
					'label'   => __( 'Coupon Field State', 'cod-one-page' ),
					'options' => $state_options,
					'value'   => $state_coupon,
				) );

				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_offers_heading',
					'label' => __( 'Offers Section Title', 'cod-one-page' ),
					'value' => $offers_heading,
				) );
				woocommerce_wp_text_input( array(
					'id'    => '_cod_opc_button_text',
					'label' => __( 'Submit Button Text', 'cod-one-page' ),
					'value' => $button_text,
				) );
				woocommerce_wp_text_input( array(
					'id'          => '_cod_opc_whatsapp_number',
					'label'       => __( 'WhatsApp Number', 'cod-one-page' ),
					'description' => __( 'Leave empty to hide the WhatsApp button on the form.', 'cod-one-page' ),
					'desc_tip'    => true,
					'value'       => $whatsapp_num,
				) );

				woocommerce_wp_text_input( array(
					'id'          => '_cod_opc_custom_product_name',
					'label'       => __( 'Product Name', 'cod-one-page' ),
					'description' => __( 'Leave empty to use the default product title.', 'cod-one-page' ),
					'desc_tip'    => true,
					'value'       => $custom_name,
				) );

				woocommerce_wp_text_input( array(
					'id'          => '_cod_opc_product_link',
					'label'       => __( 'Product Link', 'cod-one-page' ),
					'description' => __( 'Enter custom product URL to send in the hidden form field.', 'cod-one-page' ),
					'desc_tip'    => true,
					'value'       => $product_link,
				) );
				?>
			</div>

			<div class="options_group" style="padding: 12px;">
				<h4 style="margin-top:0;"><?php esc_html_e( 'Quantity Bundle Offers', 'cod-one-page' ); ?></h4>
				<table class="widefat" id="cod-opc-offers-table">
					<thead>
						<tr>
							<th style="width:60px;"><?php esc_html_e( 'Qty', 'cod-one-page' ); ?></th>
							<th><?php esc_html_e( 'Offer Title', 'cod-one-page' ); ?></th>
							<th style="width:110px;"><?php esc_html_e( 'Final Price', 'cod-one-page' ); ?></th>
							<th style="width:110px;"><?php esc_html_e( 'Original Price', 'cod-one-page' ); ?></th>
							<th style="width:110px;"><?php esc_html_e( 'Badge (e.g. POPULAR)', 'cod-one-page' ); ?></th>
							<th style="width:65px;text-align:center;"><?php esc_html_e( 'Default', 'cod-one-page' ); ?></th>
							<th style="width:45px;"></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $offers as $index => $offer ) : ?>
							<tr class="cod-opc-offer-row">
								<td><input type="number" min="1" name="cod_opc_offers[<?php echo esc_attr( $index ); ?>][qty]" value="<?php echo esc_attr( $offer['qty'] ); ?>" style="width:100%;"></td>
								<td><input type="text" name="cod_opc_offers[<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $offer['title'] ); ?>" style="width:100%;"></td>
								<td><input type="number" step="0.01" min="0" name="cod_opc_offers[<?php echo esc_attr( $index ); ?>][sale_price]" value="<?php echo esc_attr( $offer['sale_price'] ); ?>" style="width:100%;"></td>
								<td><input type="number" step="0.01" min="0" name="cod_opc_offers[<?php echo esc_attr( $index ); ?>][old_price]" value="<?php echo esc_attr( $offer['old_price'] ); ?>" style="width:100%;"></td>
								<td><input type="text" name="cod_opc_offers[<?php echo esc_attr( $index ); ?>][badge]" value="<?php echo esc_attr( $offer['badge'] ); ?>" style="width:100%;"></td>
								<td style="text-align:center;">
									<input type="radio" name="cod_opc_default_offer" value="<?php echo esc_attr( $index ); ?>" <?php checked( isset( $offer['default'] ) && 'yes' === $offer['default'] ); ?>>
								</td>
								<td><button type="button" class="button cod-opc-remove-row">&times;</button></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p style="margin-top:10px;">
					<button type="button" class="button button-secondary" id="cod-opc-add-row"><?php esc_html_e( '+ Add Offer', 'cod-one-page' ); ?></button>
				</p>
			</div>
		</div>

		<script>
		jQuery(function($) {
			$('#cod-opc-add-row').on('click', function() {
				var index = $('#cod-opc-offers-table tbody tr').length;
				var row = '<tr class="cod-opc-offer-row">' +
					'<td><input type="number" min="1" name="cod_opc_offers[' + index + '][qty]" value="1" style="width:100%;"></td>' +
					'<td><input type="text" name="cod_opc_offers[' + index + '][title]" value="" style="width:100%;"></td>' +
					'<td><input type="number" step="0.01" min="0" name="cod_opc_offers[' + index + '][sale_price]" value="0" style="width:100%;"></td>' +
					'<td><input type="number" step="0.01" min="0" name="cod_opc_offers[' + index + '][old_price]" value="0" style="width:100%;"></td>' +
					'<td><input type="text" name="cod_opc_offers[' + index + '][badge]" value="" style="width:100%;"></td>' +
					'<td style="text-align:center;"><input type="radio" name="cod_opc_default_offer" value="' + index + '"></td>' +
					'<td><button type="button" class="button cod-opc-remove-row">&times;</button></td>' +
				'</tr>';
				$('#cod-opc-offers-table tbody').append(row);
			});

			$(document).on('click', '.cod-opc-remove-row', function() {
				if ($('#cod-opc-offers-table tbody tr').length > 1) {
					$(this).closest('tr').remove();
				}
			});
		});
		</script>
		<?php
	}

	public function save_product_meta( $post_id ) {
		$enabled          = isset( $_POST['_cod_opc_enabled'] ) ? 'yes' : 'no';
		$hide_default_btn = isset( $_POST['_cod_opc_hide_default_btn'] ) ? 'yes' : 'no';

		update_post_meta( $post_id, '_cod_opc_enabled', $enabled );
		update_post_meta( $post_id, '_cod_opc_hide_default_btn', $hide_default_btn );

		$allowed_states = array( 'default', 'yes', 'no' );
		$state_fields   = array(
			'_cod_opc_state_name',
			'_cod_opc_state_phone',
			'_cod_opc_state_city',
			'_cod_opc_state_address',
			'_cod_opc_state_coupon',
			'_cod_opc_state_summary',
		);

		foreach ( $state_fields as $s_field ) {
			$val = isset( $_POST[ $s_field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $s_field ] ) ) : 'default';
			if ( ! in_array( $val, $allowed_states, true ) ) {
				$val = 'default';
			}
			update_post_meta( $post_id, $s_field, $val );
		}

		$text_fields = array(
			'_cod_opc_form_heading',
			'_cod_opc_name_placeholder',
			'_cod_opc_phone_placeholder',
			'_cod_opc_city_placeholder',
			'_cod_opc_addr_placeholder',
			'_cod_opc_coupon_placeholder',
			'_cod_opc_offers_heading',
			'_cod_opc_button_text',
			'_cod_opc_whatsapp_number',
			'_cod_opc_custom_product_name',
			'_cod_opc_product_link',
		);

		foreach ( $text_fields as $field ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		if ( isset( $_POST['cod_opc_offers'] ) && is_array( $_POST['cod_opc_offers'] ) ) {
			$default_idx  = isset( $_POST['cod_opc_default_offer'] ) ? sanitize_text_field( wp_unslash( $_POST['cod_opc_default_offer'] ) ) : '0';
			$clean_offers = array();

			foreach ( $_POST['cod_opc_offers'] as $idx => $offer ) {
				if ( empty( $offer['title'] ) ) {
					continue;
				}
				$clean_offers[] = array(
					'qty'        => max( 1, intval( $offer['qty'] ) ),
					'title'      => sanitize_text_field( wp_unslash( $offer['title'] ) ),
					'sale_price' => floatval( $offer['sale_price'] ),
					'old_price'  => floatval( $offer['old_price'] ),
					'badge'      => sanitize_text_field( wp_unslash( $offer['badge'] ) ),
					'default'    => ( (string) $idx === (string) $default_idx ) ? 'yes' : 'no',
				);
			}

			update_post_meta( $post_id, '_cod_opc_offers', $clean_offers );
		}
	}
}