<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Form_Builder {

	const OPTION_KEY = 'cod_opc_form_builder';

	public function get_default_fields() {
		return array(
			array(
				'id'             => 'full_name',
				'name'           => __( 'Full Name', 'cod-one-page' ),
				'icon'           => 'dashicons-admin-users',
				'enabled'        => true,
				'label_en'       => 'Full Name',
				'label_ar'       => 'الاسم الكامل',
				'placeholder_en' => 'Full Name',
				'placeholder_ar' => 'الاسم الكامل',
				'show_label'     => true,
			),
			array(
				'id'             => 'phone_number',
				'name'           => __( 'Phone Number', 'cod-one-page' ),
				'icon'           => 'dashicons-phone',
				'enabled'        => true,
				'label_en'       => 'Phone Number',
				'label_ar'       => 'رقم الهاتف',
				'placeholder_en' => 'Phone Number',
				'placeholder_ar' => 'رقم الهاتف',
				'show_label'     => true,
			),
			array(
				'id'             => 'city',
				'name'           => __( 'City', 'cod-one-page' ),
				'icon'           => 'dashicons-location',
				'enabled'        => true,
				'label_en'       => 'City',
				'label_ar'       => 'المدينة',
				'placeholder_en' => 'City',
				'placeholder_ar' => 'المدينة',
				'show_label'     => true,
			),
			array(
				'id'             => 'address',
				'name'           => __( 'Address', 'cod-one-page' ),
				'icon'           => 'dashicons-admin-home',
				'enabled'        => true,
				'label_en'       => 'Address',
				'label_ar'       => 'العنوان',
				'placeholder_en' => 'Delivery Address',
				'placeholder_ar' => 'عنوان التوصيل',
				'show_label'     => true,
			),
			array(
				'id'             => 'quantity',
				'name'           => __( 'Quantity', 'cod-one-page' ),
				'icon'           => 'dashicons-plus-alt2',
				'enabled'        => true,
				'label_en'       => 'Quantity',
				'label_ar'       => 'الكمية',
				'placeholder_en' => '1',
				'placeholder_ar' => '1',
				'show_label'     => true,
			),
			array(
				'id'             => 'coupon_code',
				'name'           => __( 'Coupon Code', 'cod-one-page' ),
				'icon'           => 'dashicons-tag',
				'enabled'        => true,
				'label_en'       => 'Coupon Code',
				'label_ar'       => 'رمز القسيمة',
				'placeholder_en' => 'Enter coupon code',
				'placeholder_ar' => 'أدخل رمز القسيمة',
				'show_label'     => true,
			),
			array(
				'id'             => 'button_summary',
				'name'           => __( 'Button & Order Summary', 'cod-one-page' ),
				'icon'           => 'dashicons-cart',
				'enabled'        => true,
				'label_en'       => 'Buy Now - Cash on Delivery',
				'label_ar'       => 'اطلب الآن - الدفع عند الاستلام',
				'placeholder_en' => 'Order Summary',
				'placeholder_ar' => 'ملخص الطلب',
				'show_label'     => true,
			),
			array(
				'id'             => 'whatsapp_button',
				'name'           => __( 'WhatsApp Button', 'cod-one-page' ),
				'icon'           => 'dashicons-whatsapp',
				'enabled'        => true,
				'label_en'       => 'Order via WhatsApp',
				'label_ar'       => 'الطلب عبر واتساب',
				'placeholder_en' => 'Chat with us on WhatsApp',
				'placeholder_ar' => 'تواصل معنا عبر واتساب',
				'show_label'     => true,
			),
		);
	}

	public function get_defaults() {
		return array(
			'display_type' => 'popup',
			'fields'       => $this->get_default_fields(),
		);
	}

	public function get_settings() {
		$defaults = $this->get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$display_type = isset( $saved['display_type'] ) && in_array( $saved['display_type'], array( 'popup', 'embedded' ), true )
			? $saved['display_type']
			: $defaults['display_type'];

		$default_map = array();
		foreach ( $defaults['fields'] as $df ) {
			$default_map[ $df['id'] ] = $df;
		}

		$merged_fields = array();
		$seen_ids      = array();

		if ( isset( $saved['fields'] ) && is_array( $saved['fields'] ) ) {
			foreach ( $saved['fields'] as $item ) {
				if ( ! is_array( $item ) || empty( $item['id'] ) ) {
					continue;
				}
				$id = sanitize_key( $item['id'] );
				if ( ! isset( $default_map[ $id ] ) || isset( $seen_ids[ $id ] ) ) {
					continue;
				}
				$seen_ids[ $id ] = true;
				$base            = $default_map[ $id ];

				$merged_fields[] = array(
					'id'             => $id,
					'name'           => $base['name'],
					'icon'           => $base['icon'],
					'enabled'        => ! empty( $item['enabled'] ),
					'label_en'       => isset( $item['label_en'] ) ? sanitize_text_field( $item['label_en'] ) : $base['label_en'],
					'label_ar'       => isset( $item['label_ar'] ) ? sanitize_text_field( $item['label_ar'] ) : $base['label_ar'],
					'placeholder_en' => isset( $item['placeholder_en'] ) ? sanitize_text_field( $item['placeholder_en'] ) : $base['placeholder_en'],
					'placeholder_ar' => isset( $item['placeholder_ar'] ) ? sanitize_text_field( $item['placeholder_ar'] ) : $base['placeholder_ar'],
					'show_label'     => ! empty( $item['show_label'] ),
				);
			}
		}

		// Append any missing default fields
		foreach ( $defaults['fields'] as $df ) {
			if ( ! isset( $seen_ids[ $df['id'] ] ) ) {
				$merged_fields[] = $df;
			}
		}

		return array(
			'display_type' => $display_type,
			'fields'       => $merged_fields,
		);
	}

	public function save_settings( $raw_data ) {
		$defaults = $this->get_defaults();
		$default_map = array();
		foreach ( $defaults['fields'] as $df ) {
			$default_map[ $df['id'] ] = $df;
		}

		$display_type = isset( $raw_data['display_type'] ) && in_array( $raw_data['display_type'], array( 'popup', 'embedded' ), true )
			? $raw_data['display_type']
			: 'popup';

		$clean_fields = array();
		$seen_ids     = array();

		if ( isset( $raw_data['fields'] ) && is_array( $raw_data['fields'] ) ) {
			foreach ( $raw_data['fields'] as $item ) {
				if ( ! is_array( $item ) || empty( $item['id'] ) ) {
					continue;
				}
				$id = sanitize_key( $item['id'] );
				if ( ! isset( $default_map[ $id ] ) || isset( $seen_ids[ $id ] ) ) {
					continue;
				}
				$seen_ids[ $id ] = true;
				$base            = $default_map[ $id ];

				$clean_fields[] = array(
					'id'             => $id,
					'name'           => $base['name'],
					'icon'           => $base['icon'],
					'enabled'        => ! empty( $item['enabled'] ),
					'label_en'       => isset( $item['label_en'] ) ? sanitize_text_field( wp_unslash( $item['label_en'] ) ) : $base['label_en'],
					'label_ar'       => isset( $item['label_ar'] ) ? sanitize_text_field( wp_unslash( $item['label_ar'] ) ) : $base['label_ar'],
					'placeholder_en' => isset( $item['placeholder_en'] ) ? sanitize_text_field( wp_unslash( $item['placeholder_en'] ) ) : $base['placeholder_en'],
					'placeholder_ar' => isset( $item['placeholder_ar'] ) ? sanitize_text_field( wp_unslash( $item['placeholder_ar'] ) ) : $base['placeholder_ar'],
					'show_label'     => ! empty( $item['show_label'] ),
				);
			}
		}

		foreach ( $defaults['fields'] as $df ) {
			if ( ! isset( $seen_ids[ $df['id'] ] ) ) {
				$clean_fields[] = $df;
			}
		}

		$payload = array(
			'display_type' => $display_type,
			'fields'       => $clean_fields,
		);

		update_option( self::OPTION_KEY, $payload );

		return $this->get_settings();
	}

	public function reset_to_defaults() {
		$defaults = $this->get_defaults();
		update_option( self::OPTION_KEY, $defaults );
		return $defaults;
	}
}