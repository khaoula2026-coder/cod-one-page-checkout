<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Settings {

	const OPTION_KEY = 'cod_opc_settings';

	public function get_arabic_fonts() {
		return array(
			'cairo'                 => __( 'Cairo (Recommended)', 'cod-one-page' ),
			'tajawal'               => __( 'Tajawal', 'cod-one-page' ),
			'almarai'               => __( 'Almarai', 'cod-one-page' ),
			'ibm_plex_sans_arabic'  => __( 'IBM Plex Sans Arabic', 'cod-one-page' ),
		);
	}

	public function get_language_options() {
		return array(
			'auto' => __( 'Auto (Follow WP Language)', 'cod-one-page' ),
			'en'   => __( 'English (LTR)', 'cod-one-page' ),
			'ar'   => __( 'Arabic (RTL)', 'cod-one-page' ),
		);
	}

	public function get_defaults() {
		return array(
			'language'                  => 'auto',
			'arabic_font'               => 'cairo',
			'shipping_cost'             => 0,
			'global_field_labels'       => true,
			'moroccan_phone_validation' => true,
			'bot_honeypot'              => true,
			'max_orders_per_user'       => 2,
			'custom_thank_you'          => false,
			'redirection_url'           => '',
			'enable_sticky_bar'         => false,
		);
	}

	public function get_settings() {
		$defaults = $this->get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$fonts = $this->get_arabic_fonts();
		$langs = $this->get_language_options();

		$language = isset( $saved['language'] ) && isset( $langs[ $saved['language'] ] )
			? $saved['language']
			: $defaults['language'];

		$arabic_font = isset( $saved['arabic_font'] ) && isset( $fonts[ $saved['arabic_font'] ] )
			? $saved['arabic_font']
			: $defaults['arabic_font'];

		$shipping_cost = isset( $saved['shipping_cost'] ) && is_numeric( $saved['shipping_cost'] )
			? max( 0, round( (float) $saved['shipping_cost'], 2 ) )
			: $defaults['shipping_cost'];

		$max_orders = isset( $saved['max_orders_per_user'] ) && is_numeric( $saved['max_orders_per_user'] )
			? max( 0, (int) $saved['max_orders_per_user'] )
			: $defaults['max_orders_per_user'];

		$redirection_url = isset( $saved['redirection_url'] )
			? esc_url_raw( trim( (string) $saved['redirection_url'] ) )
			: $defaults['redirection_url'];

		return array(
			'language'                  => $language,
			'arabic_font'               => $arabic_font,
			'shipping_cost'             => $shipping_cost,
			'global_field_labels'       => isset( $saved['global_field_labels'] ) ? ! empty( $saved['global_field_labels'] ) : $defaults['global_field_labels'],
			'moroccan_phone_validation' => isset( $saved['moroccan_phone_validation'] ) ? ! empty( $saved['moroccan_phone_validation'] ) : $defaults['moroccan_phone_validation'],
			'bot_honeypot'              => isset( $saved['bot_honeypot'] ) ? ! empty( $saved['bot_honeypot'] ) : $defaults['bot_honeypot'],
			'max_orders_per_user'       => $max_orders,
			'custom_thank_you'          => isset( $saved['custom_thank_you'] ) ? ! empty( $saved['custom_thank_you'] ) : $defaults['custom_thank_you'],
			'redirection_url'           => $redirection_url,
			'enable_sticky_bar'         => isset( $saved['enable_sticky_bar'] ) ? ! empty( $saved['enable_sticky_bar'] ) : $defaults['enable_sticky_bar'],
		);
	}

	public function save_settings( $raw_data ) {
		$defaults = $this->get_defaults();
		$fonts    = $this->get_arabic_fonts();
		$langs    = $this->get_language_options();

		if ( ! is_array( $raw_data ) ) {
			$raw_data = array();
		}

		$lang_input = isset( $raw_data['language'] ) ? sanitize_key( wp_unslash( $raw_data['language'] ) ) : $defaults['language'];
		$language   = isset( $langs[ $lang_input ] ) ? $lang_input : $defaults['language'];

		$font_input  = isset( $raw_data['arabic_font'] ) ? sanitize_key( wp_unslash( $raw_data['arabic_font'] ) ) : $defaults['arabic_font'];
		$arabic_font = isset( $fonts[ $font_input ] ) ? $font_input : $defaults['arabic_font'];

		$shipping_raw  = isset( $raw_data['shipping_cost'] ) ? wp_unslash( $raw_data['shipping_cost'] ) : $defaults['shipping_cost'];
		$shipping_cost = is_numeric( $shipping_raw ) ? max( 0, round( (float) $shipping_raw, 2 ) ) : $defaults['shipping_cost'];

		$max_orders_raw = isset( $raw_data['max_orders_per_user'] ) ? wp_unslash( $raw_data['max_orders_per_user'] ) : $defaults['max_orders_per_user'];
		$max_orders     = is_numeric( $max_orders_raw ) ? max( 0, (int) $max_orders_raw ) : $defaults['max_orders_per_user'];

		$url_raw         = isset( $raw_data['redirection_url'] ) ? wp_unslash( $raw_data['redirection_url'] ) : '';
		$redirection_url = esc_url_raw( trim( (string) $url_raw ) );

		$clean = array(
			'language'                  => $language,
			'arabic_font'               => $arabic_font,
			'shipping_cost'             => $shipping_cost,
			'global_field_labels'       => ! empty( $raw_data['global_field_labels'] ),
			'moroccan_phone_validation' => ! empty( $raw_data['moroccan_phone_validation'] ),
			'bot_honeypot'              => ! empty( $raw_data['bot_honeypot'] ),
			'max_orders_per_user'       => $max_orders,
			'custom_thank_you'          => ! empty( $raw_data['custom_thank_you'] ),
			'redirection_url'           => $redirection_url,
			'enable_sticky_bar'         => ! empty( $raw_data['enable_sticky_bar'] ),
		);

		update_option( self::OPTION_KEY, $clean );

		return $this->get_settings();
	}

	public function reset_to_defaults() {
		$defaults = $this->get_defaults();
		update_option( self::OPTION_KEY, $defaults );
		return $defaults;
	}

	/**
	 * Resolves effective language ('ar' | 'en') and text direction ('rtl' | 'ltr')
	 * for rendering the checkout form and notices.
	 */
	public function get_active_locale_context() {
		$settings = $this->get_settings();
		$mode     = $settings['language'];

		if ( 'ar' === $mode ) {
			return array(
				'lang' => 'ar',
				'dir'  => 'rtl',
			);
		}

		if ( 'en' === $mode ) {
			return array(
				'lang' => 'en',
				'dir'  => 'ltr',
			);
		}

		// Auto: follow WordPress locale / RTL state
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$is_ar  = ( 0 === strpos( strtolower( (string) $locale ), 'ar' ) ) || ( function_exists( 'is_rtl' ) && is_rtl() );

		return array(
			'lang' => $is_ar ? 'ar' : 'en',
			'dir'  => $is_ar ? 'rtl' : 'ltr',
		);
	}
}