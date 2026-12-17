<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Frontend_Display {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_display_assets' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_popup_trigger' ), 34 );
		add_action( 'wp_footer', array( $this, 'render_popup_modal' ) );
		add_filter( 'cod_opc_should_render_inline_form', array( $this, 'filter_inline_form' ) );
	}

	public function filter_inline_form( $should_render ) {
		if ( $this->is_active_on_current_product() && 'popup' === $this->get_display_type() ) {
			return false;
		}
		return $should_render;
	}

	protected function is_active_on_current_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return false;
		}

		global $post;
		if ( ! $post || empty( $post->ID ) ) {
			return false;
		}

		if ( 'yes' !== get_post_meta( $post->ID, '_cod_opc_enabled', true ) ) {
			return false;
		}

		if ( function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post->ID );
			if ( ! $product || ! $product->is_type( 'simple' ) ) {
				return false;
			}
		}

		return true;
	}

	protected function get_display_type() {
		if ( class_exists( 'COD_OPC_Form_Builder' ) ) {
			$builder  = new COD_OPC_Form_Builder();
			$settings = $builder->get_settings();
			if ( isset( $settings['display_type'] ) && 'embedded' === $settings['display_type'] ) {
				return 'embedded';
			}
		}
		return 'popup';
	}

	protected function get_locale_context() {
		if ( class_exists( 'COD_OPC_Settings' ) ) {
			$settings_obj = new COD_OPC_Settings();
			if ( method_exists( $settings_obj, 'get_active_locale_context' ) ) {
				return $settings_obj->get_active_locale_context();
			}
		}

		$is_rtl = function_exists( 'is_rtl' ) ? is_rtl() : false;
		return array(
			'lang'        => $is_rtl ? 'ar' : 'en',
			'dir'         => $is_rtl ? 'rtl' : 'ltr',
			'arabic_font' => 'cairo',
		);
	}

	protected function get_inline_style_vars() {
		$vars = array();

		if ( class_exists( 'COD_OPC_Brand_Aesthetics' ) ) {
			$brand = new COD_OPC_Brand_Aesthetics();
			if ( method_exists( $brand, 'get_css_variables' ) ) {
				foreach ( $brand->get_css_variables() as $prop => $val ) {
					$vars[] = esc_attr( $prop ) . ':' . esc_attr( $val );
				}
			}
		}

		$locale = $this->get_locale_context();
		if ( isset( $locale['arabic_font'] ) ) {
			$vars[] = '--cod-arabic-font:' . esc_attr( $locale['arabic_font'] );
		}

		return implode( ';', $vars );
	}

	public function enqueue_display_assets() {
		if ( ! $this->is_active_on_current_product() ) {
			return;
		}

		if ( 'popup' !== $this->get_display_type() ) {
			return;
		}

		wp_enqueue_style(
			'cod-opc-frontend-display',
			COD_OPC_URL . 'assets/frontend-display.css',
			array(),
			defined( 'COD_OPC_VERSION' ) ? COD_OPC_VERSION : '1.0.0'
		);

		wp_enqueue_script(
			'cod-opc-frontend-display',
			COD_OPC_URL . 'assets/frontend-display.js',
			array(),
			defined( 'COD_OPC_VERSION' ) ? COD_OPC_VERSION : '1.0.0',
			true
		);
	}

	protected function get_existing_form_html() {
		if ( ! class_exists( 'COD_OPC_Frontend_Form' ) ) {
			return '';
		}

		$frontend_form = new COD_OPC_Frontend_Form();
		if ( ! method_exists( $frontend_form, 'render_cod_form' ) ) {
			return '';
		}

		add_filter( 'cod_opc_should_render_inline_form', '__return_true', 999 );
		ob_start();
		$frontend_form->render_cod_form();
		$html = ob_get_clean();
		remove_filter( 'cod_opc_should_render_inline_form', '__return_true', 999 );

		return $html;
	}

	public function render_popup_trigger() {
		if ( ! $this->is_active_on_current_product() ) {
			return;
		}

		// In embedded mode, do nothing: the original form already renders directly on the page.
		if ( 'popup' !== $this->get_display_type() ) {
			return;
		}

		$locale     = $this->get_locale_context();
		$dir        = isset( $locale['dir'] ) ? $locale['dir'] : 'ltr';
		$lang       = isset( $locale['lang'] ) ? $locale['lang'] : 'en';
		$style_vars = $this->get_inline_style_vars();
		$btn_label  = 'ar' === $lang ? 'إتمام الطلب' : 'Order Now';
		?>
		<div
			class="cod-opc-display-host is-popup"
			dir="<?php echo esc_attr( $dir ); ?>"
			lang="<?php echo esc_attr( $lang ); ?>"
			<?php if ( $style_vars ) : ?>style="<?php echo esc_attr( $style_vars ); ?>"<?php endif; ?>
		>
			<button
				type="button"
				class="cod-opc-popup-trigger-btn"
				id="cod-opc-open-popup-btn"
				aria-haspopup="dialog"
				aria-controls="cod-opc-popup-modal"
			>
				<?php echo esc_html( $btn_label ); ?>
			</button>
		</div>
		<?php
	}

	public function render_popup_modal() {
		if ( ! $this->is_active_on_current_product() ) {
			return;
		}

		// In embedded mode, skip modal completely.
		if ( 'popup' !== $this->get_display_type() ) {
			return;
		}

		$form_html = $this->get_existing_form_html();
		if ( '' === $form_html ) {
			return;
		}

		$locale     = $this->get_locale_context();
		$dir        = isset( $locale['dir'] ) ? $locale['dir'] : 'ltr';
		$lang       = isset( $locale['lang'] ) ? $locale['lang'] : 'en';
		$style_vars = $this->get_inline_style_vars();
		?>
		<div
			id="cod-opc-popup-modal"
			class="cod-opc-popup-backdrop"
			role="dialog"
			aria-modal="true"
			dir="<?php echo esc_attr( $dir ); ?>"
			lang="<?php echo esc_attr( $lang ); ?>"
			<?php if ( $style_vars ) : ?>style="<?php echo esc_attr( $style_vars ); ?>"<?php endif; ?>
			hidden
		>
			<div class="cod-opc-popup-dialog">
				<button
					type="button"
					class="cod-opc-popup-close"
					id="cod-opc-close-popup-btn"
					aria-label="<?php esc_attr_e( 'Close', 'cod-one-page' ); ?>"
				>&times;</button>
				<div class="cod-opc-popup-body">
					<?php echo $form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
		<?php
	}
}