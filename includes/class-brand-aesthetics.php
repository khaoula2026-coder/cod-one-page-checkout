<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Brand_Aesthetics {

	const OPTION_KEY = 'cod_opc_brand_aesthetics';

	public function get_palettes() {
		return array(
			'classic-royal' => array(
				'label'        => __( 'Classic Royal', 'cod-one-page' ),
				'primary'      => '#4f46e5',
				'form_bg'      => '#f5f7ff',
			),
			'azure-blue' => array(
				'label'        => __( 'Azure Blue', 'cod-one-page' ),
				'primary'      => '#2563eb',
				'form_bg'      => '#f3f7ff',
			),
			'modern-forest' => array(
				'label'        => __( 'Modern Forest', 'cod-one-page' ),
				'primary'      => '#2f855a',
				'form_bg'      => '#f3faf6',
			),
			'emerald-sea' => array(
				'label'        => __( 'Emerald Sea', 'cod-one-page' ),
				'primary'      => '#10b981',
				'form_bg'      => '#f2fbf7',
			),
			'mystic-teal' => array(
				'label'        => __( 'Mystic Teal', 'cod-one-page' ),
				'primary'      => '#2c6e6a',
				'form_bg'      => '#f3f8f8',
			),
			'luxury-gold' => array(
				'label'        => __( 'Luxury Gold', 'cod-one-page' ),
				'primary'      => '#b45309',
				'form_bg'      => '#fbf7f3',
			),
			'vibrant-sunset' => array(
				'label'        => __( 'Vibrant Sunset', 'cod-one-page' ),
				'primary'      => '#ea580c',
				'form_bg'      => '#fcf6f3',
			),
			'elegant-burgundy' => array(
				'label'        => __( 'Elegant Burgundy', 'cod-one-page' ),
				'primary'      => '#991b1b',
				'form_bg'      => '#fbf4f4',
			),
			'soft-rose' => array(
				'label'        => __( 'Soft Rose', 'cod-one-page' ),
				'primary'      => '#e11d63',
				'form_bg'      => '#fdf4f7',
			),
			'royal-orchid' => array(
				'label'        => __( 'Royal Orchid', 'cod-one-page' ),
				'primary'      => '#7c3aed',
				'form_bg'      => '#f8f5ff',
			),
			'sleek-slate' => array(
				'label'        => __( 'Sleek Slate', 'cod-one-page' ),
				'primary'      => '#334155',
				'form_bg'      => '#f6f8fa',
			),
			'trust-navy' => array(
				'label'        => __( 'Trust Navy', 'cod-one-page' ),
				'primary'      => '#1e3a8a',
				'form_bg'      => '#f4f6fb',
			),
		);
	}

	public function get_defaults() {
		return array(
			'primary_color' => '#e11d63',
			'form_bg_color' => '#fdf4f7',
			'palette_key'   => 'soft-rose',
		);
	}

	protected function sanitize_hex_or_empty( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$trimmed = trim( $value );
		if ( '' === $trimmed ) {
			return '';
		}
		$clean = sanitize_hex_color( $trimmed );
		return $clean ? strtolower( $clean ) : '';
	}

	public function get_settings() {
		$defaults = $this->get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );
		$palettes = $this->get_palettes();

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$primary = isset( $saved['primary_color'] ) ? $this->sanitize_hex_or_empty( $saved['primary_color'] ) : '';
		if ( '' === $primary ) {
			$primary = $defaults['primary_color'];
		}

		$form_bg = isset( $saved['form_bg_color'] )
			? $this->sanitize_hex_or_empty( $saved['form_bg_color'] )
			: $defaults['form_bg_color'];

		$palette_key = isset( $saved['palette_key'] ) ? sanitize_key( $saved['palette_key'] ) : '';
		if ( '' !== $palette_key && ! isset( $palettes[ $palette_key ] ) ) {
			$palette_key = '';
		}

		return array(
			'primary_color' => $primary,
			'form_bg_color' => $form_bg,
			'palette_key'   => $palette_key,
		);
	}

	public function save_settings( $raw_data ) {
		$defaults = $this->get_defaults();
		$palettes = $this->get_palettes();

		if ( ! is_array( $raw_data ) ) {
			$raw_data = array();
		}

		$primary_raw = isset( $raw_data['primary_color'] ) ? wp_unslash( $raw_data['primary_color'] ) : '';
		$primary     = $this->sanitize_hex_or_empty( $primary_raw );
		if ( '' === $primary ) {
			$primary = $defaults['primary_color'];
		}

		$bg_raw  = isset( $raw_data['form_bg_color'] ) ? wp_unslash( $raw_data['form_bg_color'] ) : '';
		$form_bg = $this->sanitize_hex_or_empty( $bg_raw );

		$palette_key = isset( $raw_data['palette_key'] ) ? sanitize_key( wp_unslash( $raw_data['palette_key'] ) ) : '';
		if ( '' !== $palette_key && ! isset( $palettes[ $palette_key ] ) ) {
			$palette_key = '';
		}

		// Sync palette_key if user entered exact colors matching a palette or keep custom
		if ( '' === $palette_key ) {
			foreach ( $palettes as $key => $pal ) {
				if ( strtolower( $pal['primary'] ) === $primary && strtolower( $pal['form_bg'] ) === $form_bg ) {
					$palette_key = $key;
					break;
				}
			}
		}

		$clean = array(
			'primary_color' => $primary,
			'form_bg_color' => $form_bg,
			'palette_key'   => $palette_key,
		);

		update_option( self::OPTION_KEY, $clean );

		return $this->get_settings();
	}

	public function reset_to_defaults() {
		$defaults = $this->get_defaults();
		update_option( self::OPTION_KEY, $defaults );
		return $defaults;
	}

	public function get_css_variables() {
		$settings = $this->get_settings();
		$primary  = $settings['primary_color'];
		$form_bg  = '' !== $settings['form_bg_color'] ? $settings['form_bg_color'] : '#ffffff';

		return array(
			'--cod-primary-color' => $primary,
			'--cod-form-bg-color' => $form_bg,
		);
	}
}