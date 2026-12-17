<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Admin_Panel {

	const PAGE_SLUG        = 'cod-one-page-settings';
	const AJAX_ANALYTICS   = 'cod_opc_refresh_analytics';
	const AJAX_SAVE_FORM   = 'cod_opc_save_form_builder';
	const AJAX_RESET_FORM  = 'cod_opc_reset_form_builder';
	const AJAX_SAVE_SETT   = 'cod_opc_save_settings';
	const AJAX_SAVE_BRAND  = 'cod_opc_save_brand_aesthetics';
	const AJAX_SAVE_SHEET  = 'cod_opc_save_sheet_integration';
	const NONCE_ACTION     = 'cod_opc_admin_panel_nonce';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_panel_assets' ) );
		add_action( 'wp_ajax_' . self::AJAX_ANALYTICS, array( $this, 'ajax_refresh_analytics' ) );
		add_action( 'wp_ajax_' . self::AJAX_SAVE_FORM, array( $this, 'ajax_save_form_builder' ) );
		add_action( 'wp_ajax_' . self::AJAX_RESET_FORM, array( $this, 'ajax_reset_form_builder' ) );
		add_action( 'wp_ajax_' . self::AJAX_SAVE_SETT, array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_' . self::AJAX_SAVE_BRAND, array( $this, 'ajax_save_brand_aesthetics' ) );
		add_action( 'wp_ajax_' . self::AJAX_SAVE_SHEET, array( $this, 'ajax_save_sheet_integration' ) );
	}

	public function register_admin_page() {
		add_menu_page(
			__( 'COD Checkout Panel', 'cod-one-page' ),
			__( 'COD Checkout', 'cod-one-page' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_panel_page' ),
			'dashicons-cart',
			58
		);
	}

	public function get_sections() {
		return array(
			'analytics'         => array(
				'label'       => __( 'Analytics', 'cod-one-page' ),
				'icon'        => 'dashicons-chart-bar',
				'description' => __( 'Store orders and revenue overview.', 'cod-one-page' ),
			),
			'form-builder'      => array(
				'label'       => __( 'Form Builder', 'cod-one-page' ),
				'icon'        => 'dashicons-feedback',
				'description' => __( 'Configure display type, field order, toggles, and EN/AR labels.', 'cod-one-page' ),
			),
			'settings'          => array(
				'label'       => __( 'Settings', 'cod-one-page' ),
				'icon'        => 'dashicons-admin-generic',
				'description' => __( 'Configure language, RTL font, shipping, anti-spam, redirection, and sticky bar.', 'cod-one-page' ),
			),
			'brand-aesthetics'  => array(
				'label'       => __( 'Brand Aesthetics', 'cod-one-page' ),
				'icon'        => 'dashicons-art',
				'description' => __( 'Smart Primary Color System and quick color palettes for the form.', 'cod-one-page' ),
			),
			'sheet-integration' => array(
				'label'       => __( 'Sheet Integration', 'cod-one-page' ),
				'icon'        => 'dashicons-media-spreadsheet',
				'description' => __( 'Automatically send every new order to your Google Sheet in real-time.', 'cod-one-page' ),
			),
		);
	}

	public function enqueue_panel_assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		$base_url = plugin_dir_url( dirname( __FILE__ ) );

		wp_enqueue_script(
			'chart-js',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
			array(),
			'4.4.3',
			true
		);

		wp_enqueue_style(
			'cod-opc-admin-panel',
			$base_url . 'assets/admin-panel.css',
			array(),
			'0.8.0'
		);

		wp_enqueue_script(
			'cod-opc-admin-panel',
			$base_url . 'assets/admin-panel.js',
			array( 'chart-js' ),
			'0.8.0',
			true
		);

		$analytics_data = class_exists( 'COD_OPC_Analytics_Data' )
			? ( new COD_OPC_Analytics_Data() )->get_data( false )
			: array();

		$form_builder_data = class_exists( 'COD_OPC_Form_Builder' )
			? ( new COD_OPC_Form_Builder() )->get_settings()
			: array();

		$settings_data = class_exists( 'COD_OPC_Settings' )
			? ( new COD_OPC_Settings() )->get_settings()
			: array();

		$brand_obj  = class_exists( 'COD_OPC_Brand_Aesthetics' ) ? new COD_OPC_Brand_Aesthetics() : null;
		$brand_data = $brand_obj ? $brand_obj->get_settings() : array();
		$palettes   = $brand_obj ? $brand_obj->get_palettes() : array();

		$sheet_obj  = class_exists( 'COD_OPC_Sheet_Integration' ) ? new COD_OPC_Sheet_Integration() : null;
		$sheet_data = $sheet_obj ? $sheet_obj->get_settings() : array();

		wp_localize_script(
			'cod-opc-admin-panel',
			'codOpcPanelData',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( self::NONCE_ACTION ),
				'actions'         => array(
					'analytics'    => self::AJAX_ANALYTICS,
					'saveForm'     => self::AJAX_SAVE_FORM,
					'resetForm'    => self::AJAX_RESET_FORM,
					'saveSettings' => self::AJAX_SAVE_SETT,
					'saveBrand'    => self::AJAX_SAVE_BRAND,
					'saveSheet'    => self::AJAX_SAVE_SHEET,
				),
				'analytics'       => $analytics_data,
				'formBuilder'     => $form_builder_data,
				'settings'        => $settings_data,
				'brandAesthetics' => $brand_data,
				'palettes'        => $palettes,
				'sheetIntegration'=> $sheet_data,
				'i18n'            => array(
					'orders'            => __( 'Orders', 'cod-one-page' ),
					'revenue'           => __( 'Revenue', 'cod-one-page' ),
					'saved'             => __( 'Form Builder changes saved.', 'cod-one-page' ),
					'resetDone'         => __( 'Form Builder reset to defaults.', 'cod-one-page' ),
					'saveError'         => __( 'Could not save Form Builder settings.', 'cod-one-page' ),
					'confirmReset'      => __( 'Reset Form Builder fields and display type to default values?', 'cod-one-page' ),
					'settingsSaved'     => __( 'Settings saved.', 'cod-one-page' ),
					'settingsSaveError' => __( 'Could not save settings.', 'cod-one-page' ),
					'brandSaved'        => __( 'Brand Aesthetics saved.', 'cod-one-page' ),
					'brandSaveError'    => __( 'Could not save Brand Aesthetics.', 'cod-one-page' ),
					'sheetSaved'        => __( 'Google Sheet settings saved.', 'cod-one-page' ),
					'sheetSaveError'    => __( 'Could not save Google Sheet settings.', 'cod-one-page' ),
					'copiedScript'      => __( 'Script copied!', 'cod-one-page' ),
					'copyScript'        => __( 'Copy Script', 'cod-one-page' ),
					'loadingSheets'     => __( 'Loading sheets...', 'cod-one-page' ),
					'sheetsLoaded'      => __( 'Sheets loaded.', 'cod-one-page' ),
					'sheetsLoadError'   => __( 'Could not load sheets. Check Webhook URL and Spreadsheet ID.', 'cod-one-page' ),
					'defaultSheetOpt'   => __( 'Default / Active Sheet', 'cod-one-page' ),
				),
			)
		);
	}

	public function ajax_refresh_analytics() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Analytics_Data' ) ) {
			wp_send_json_error( array( 'message' => __( 'Analytics engine missing.', 'cod-one-page' ) ), 500 );
		}

		$provider = new COD_OPC_Analytics_Data();
		$data     = $provider->get_data( true );

		wp_send_json_success( $data );
	}

	public function ajax_save_form_builder() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Form_Builder' ) ) {
			wp_send_json_error( array( 'message' => __( 'Form Builder class missing.', 'cod-one-page' ) ), 500 );
		}

		$payload_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$decoded      = json_decode( $payload_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid form payload.', 'cod-one-page' ) ), 400 );
		}

		$builder = new COD_OPC_Form_Builder();
		$saved   = $builder->save_settings( $decoded );

		wp_send_json_success( array(
			'settings' => $saved,
			'message'  => __( 'Form Builder changes saved.', 'cod-one-page' ),
		) );
	}

	public function ajax_reset_form_builder() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Form_Builder' ) ) {
			wp_send_json_error( array( 'message' => __( 'Form Builder class missing.', 'cod-one-page' ) ), 500 );
		}

		$builder  = new COD_OPC_Form_Builder();
		$defaults = $builder->reset_to_defaults();

		wp_send_json_success( array(
			'settings' => $defaults,
			'message'  => __( 'Form Builder reset to defaults.', 'cod-one-page' ),
		) );
	}

	public function ajax_save_settings() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Settings' ) ) {
			wp_send_json_error( array( 'message' => __( 'Settings class missing.', 'cod-one-page' ) ), 500 );
		}

		$payload_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$decoded      = json_decode( $payload_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid settings payload.', 'cod-one-page' ) ), 400 );
		}

		$settings_obj = new COD_OPC_Settings();
		$saved        = $settings_obj->save_settings( $decoded );

		wp_send_json_success( array(
			'settings' => $saved,
			'message'  => __( 'Settings saved.', 'cod-one-page' ),
		) );
	}

	public function ajax_save_brand_aesthetics() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Brand_Aesthetics' ) ) {
			wp_send_json_error( array( 'message' => __( 'Brand Aesthetics class missing.', 'cod-one-page' ) ), 500 );
		}

		$payload_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$decoded      = json_decode( $payload_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid brand payload.', 'cod-one-page' ) ), 400 );
		}

		$brand_obj = new COD_OPC_Brand_Aesthetics();
		$saved     = $brand_obj->save_settings( $decoded );

		wp_send_json_success( array(
			'settings' => $saved,
			'message'  => __( 'Brand Aesthetics saved.', 'cod-one-page' ),
		) );
	}

	public function ajax_save_sheet_integration() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'cod-one-page' ) ), 403 );
		}

		if ( ! class_exists( 'COD_OPC_Sheet_Integration' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sheet Integration class missing.', 'cod-one-page' ) ), 500 );
		}

		$payload_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		$decoded      = json_decode( $payload_json, true );

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid sheet payload.', 'cod-one-page' ) ), 400 );
		}

		$sheet_obj = new COD_OPC_Sheet_Integration();
		$saved     = $sheet_obj->save_settings( $decoded );

		wp_send_json_success( array(
			'settings' => $saved,
			'message'  => __( 'Google Sheet settings saved.', 'cod-one-page' ),
		) );
	}

	public function render_panel_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$sections       = $this->get_sections();
		$section_keys   = array_keys( $sections );
		$active_section = reset( $section_keys );
		?>
		<div class="wrap cod-opc-wrap">
			<div class="cod-opc-shell">
				<aside class="cod-opc-sidebar" aria-label="<?php esc_attr_e( 'Panel Sections', 'cod-one-page' ); ?>">
					<div class="cod-opc-brand">
						<span class="cod-opc-brand-badge">COD</span>
						<span class="cod-opc-brand-title"><?php esc_html_e( 'Checkout Panel', 'cod-one-page' ); ?></span>
					</div>

					<ul class="cod-opc-nav" role="tablist">
						<?php foreach ( $sections as $slug => $section ) : ?>
							<?php $is_active = ( $slug === $active_section ); ?>
							<li class="cod-opc-nav-item">
								<button
									type="button"
									role="tab"
									id="cod-tab-<?php echo esc_attr( $slug ); ?>"
									class="cod-opc-nav-btn <?php echo $is_active ? 'is-active' : ''; ?>"
									data-target="cod-panel-<?php echo esc_attr( $slug ); ?>"
									data-title="<?php echo esc_attr( $section['label'] ); ?>"
									data-section="<?php echo esc_attr( $slug ); ?>"
									aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
								>
									<span class="dashicons <?php echo esc_attr( $section['icon'] ); ?>"></span>
									<span><?php echo esc_html( $section['label'] ); ?></span>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				</aside>

				<main class="cod-opc-main">
					<header class="cod-opc-main-header is-analytics" id="cod-opc-main-header">
						<h1 id="cod-opc-current-title" class="cod-opc-current-title">
							<?php echo esc_html( $sections[ $active_section ]['label'] ); ?>
						</h1>
						<div class="cod-opc-header-actions" id="cod-opc-header-actions">
							<button type="button" class="button cod-opc-btn-reset" id="cod-opc-global-reset">
								<?php esc_html_e( 'Reset', 'cod-one-page' ); ?>
							</button>
							<button type="button" class="button button-primary cod-opc-btn-save" id="cod-opc-global-save">
								<?php esc_html_e( 'Save Changes', 'cod-one-page' ); ?>
							</button>
						</div>
					</header>

					<div id="cod-opc-toast" class="cod-opc-toast" hidden></div>

					<div class="cod-opc-main-body">
						<?php foreach ( $sections as $slug => $section ) : ?>
							<?php $is_active = ( $slug === $active_section ); ?>
							<section
								id="cod-panel-<?php echo esc_attr( $slug ); ?>"
								role="tabpanel"
								aria-labelledby="cod-tab-<?php echo esc_attr( $slug ); ?>"
								class="cod-opc-tab-panel <?php echo $is_active ? 'is-active' : ''; ?>"
								<?php echo $is_active ? '' : 'hidden'; ?>
							>
								<?php if ( 'analytics' === $slug ) : ?>
									<?php $this->render_analytics_section(); ?>
								<?php elseif ( 'form-builder' === $slug ) : ?>
									<?php $this->render_form_builder_section(); ?>
								<?php elseif ( 'settings' === $slug ) : ?>
									<?php $this->render_settings_section(); ?>
								<?php elseif ( 'brand-aesthetics' === $slug ) : ?>
									<?php $this->render_brand_aesthetics_section(); ?>
								<?php elseif ( 'sheet-integration' === $slug ) : ?>
									<?php $this->render_sheet_integration_section(); ?>
								<?php else : ?>
									<div class="cod-opc-placeholder-box">
										<p class="cod-opc-placeholder-text">
											<?php echo esc_html( $section['description'] ); ?>
										</p>
									</div>
								<?php endif; ?>
							</section>
						<?php endforeach; ?>
					</div>
				</main>
			</div>
		</div>
		<?php
	}

	protected function render_sheet_integration_section() {
		$sheet_obj   = class_exists( 'COD_OPC_Sheet_Integration' ) ? new COD_OPC_Sheet_Integration() : null;
		$settings    = $sheet_obj ? $sheet_obj->get_settings() : array(
			'enabled'        => false,
			'webhook_url'    => '',
			'spreadsheet_id' => '',
			'sheet_name'     => '',
		);
		$script_code = $sheet_obj ? $sheet_obj->get_apps_script_code() : '';

		$enabled        = ! empty( $settings['enabled'] );
		$webhook_url    = isset( $settings['webhook_url'] ) ? $settings['webhook_url'] : '';
		$spreadsheet_id = isset( $settings['spreadsheet_id'] ) ? $settings['spreadsheet_id'] : '';
		$sheet_name     = isset( $settings['sheet_name'] ) ? $settings['sheet_name'] : '';
		?>
		<div class="cod-sh-wrap" id="cod-sheet-integration-app">
			<div class="cod-sh-toggle-row">
				<label class="cod-switch">
					<input
						type="checkbox"
						id="cod-sh-enabled"
						class="cod-fb-toggle-input"
						<?php checked( $enabled ); ?>
					>
					<span class="cod-switch-slider"></span>
				</label>
				<div class="cod-sh-toggle-meta">
					<span class="cod-sh-toggle-title"><?php esc_html_e( 'Enable Google Sheet Sync', 'cod-one-page' ); ?></span>
					<p class="cod-sh-desc"><?php esc_html_e( 'Automatically send every new order to your Google Sheet in real-time.', 'cod-one-page' ); ?></p>
				</div>
			</div>

			<div class="cod-sh-field">
				<label class="cod-sh-label" for="cod-sh-webhook-url"><?php esc_html_e( 'Webhook URL (Apps Script)', 'cod-one-page' ); ?></label>
				<input
					type="url"
					id="cod-sh-webhook-url"
					class="cod-sh-input"
					placeholder="https://script.google.com/macros/s/.../exec"
					value="<?php echo esc_attr( $webhook_url ); ?>"
				>
			</div>

			<div class="cod-sh-field">
				<label class="cod-sh-label" for="cod-sh-spreadsheet-id"><?php esc_html_e( 'Spreadsheet ID', 'cod-one-page' ); ?></label>
				<input
					type="text"
					id="cod-sh-spreadsheet-id"
					class="cod-sh-input"
					placeholder="1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms"
					value="<?php echo esc_attr( $spreadsheet_id ); ?>"
				>
			</div>

			<div class="cod-sh-field">
				<label class="cod-sh-label" for="cod-sh-sheet-name"><?php esc_html_e( 'Sheet Name', 'cod-one-page' ); ?></label>
				<div class="cod-sh-select-row">
					<select
						id="cod-sh-sheet-name"
						class="cod-sh-input"
						data-selected="<?php echo esc_attr( $sheet_name ); ?>"
					>
						<option value=""><?php esc_html_e( 'Default / Active Sheet', 'cod-one-page' ); ?></option>
						<?php if ( '' !== $sheet_name ) : ?>
							<option value="<?php echo esc_attr( $sheet_name ); ?>" selected>
								<?php echo esc_html( $sheet_name ); ?>
							</option>
						<?php endif; ?>
					</select>
					<button type="button" class="button" id="cod-sh-refresh-sheets">
						<?php esc_html_e( 'Load Sheets', 'cod-one-page' ); ?>
					</button>
				</div>
			</div>

			<div class="cod-sh-setup-box">
				<div class="cod-sh-setup-title">
					<span class="dashicons dashicons-info"></span>
					<span><?php esc_html_e( 'How to Setup:', 'cod-one-page' ); ?></span>
				</div>
				<ol class="cod-sh-setup-steps">
					<li><?php esc_html_e( 'Open your Google Sheet and go to Extensions > Apps Script.', 'cod-one-page' ); ?></li>
					<li><?php esc_html_e( 'Copy the integration script provided below.', 'cod-one-page' ); ?></li>
					<li><?php esc_html_e( 'Deploy as Web App, set access to "Anyone".', 'cod-one-page' ); ?></li>
					<li><?php esc_html_e( 'Paste the Executable URL here and save.', 'cod-one-page' ); ?></li>
				</ol>
			</div>

			<div class="cod-sh-script-block">
				<h2 class="cod-sh-script-heading"><?php esc_html_e( 'Google Apps Script Code', 'cod-one-page' ); ?></h2>
				<div class="cod-sh-code-frame">
					<button type="button" class="cod-sh-copy-btn" id="cod-sh-copy-script">
						<span class="dashicons dashicons-admin-page"></span>
						<span><?php esc_html_e( 'Copy Script', 'cod-one-page' ); ?></span>
					</button>
					<pre class="cod-sh-code-pre"><code id="cod-sh-script-content"><?php echo esc_html( $script_code ); ?></code></pre>
				</div>
				<p class="cod-sh-footer-note">
					<?php esc_html_e( 'This script will automatically create headers and record all order data in your sheet.', 'cod-one-page' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	protected function render_brand_aesthetics_section() {
		$brand_obj = class_exists( 'COD_OPC_Brand_Aesthetics' ) ? new COD_OPC_Brand_Aesthetics() : null;
		$settings  = $brand_obj ? $brand_obj->get_settings() : array();
		$palettes  = $brand_obj ? $brand_obj->get_palettes() : array();

		$primary_color = isset( $settings['primary_color'] ) ? $settings['primary_color'] : '#e11d63';
		$form_bg_color = isset( $settings['form_bg_color'] ) ? $settings['form_bg_color'] : '';
		$palette_key   = isset( $settings['palette_key'] ) ? $settings['palette_key'] : '';
		?>
		<div class="cod-ba-wrap" id="cod-brand-aesthetics-app" data-palette-key="<?php echo esc_attr( $palette_key ); ?>">
			<div class="cod-ba-block">
				<h2 class="cod-ba-heading"><?php esc_html_e( 'Global Brand Colors', 'cod-one-page' ); ?></h2>
				<p class="cod-ba-subdesc">
					<?php esc_html_e( 'Smart Primary Color System: Choose your brand color and we’ll automatically apply it to buttons, active fields, swatches, and checkmarks.', 'cod-one-page' ); ?>
				</p>

				<div class="cod-ba-color-row">
					<div class="cod-ba-color-control">
						<span class="cod-ba-color-label"><?php esc_html_e( 'Primary Brand Color', 'cod-one-page' ); ?></span>
						<label class="cod-ba-picker-btn" for="cod-ba-primary-picker">
							<span
								class="cod-ba-swatch-dot"
								id="cod-ba-primary-swatch"
								style="background-color: <?php echo esc_attr( $primary_color ); ?>;"
							></span>
							<span class="cod-ba-picker-text"><?php esc_html_e( 'Select Color', 'cod-one-page' ); ?></span>
							<input
								type="color"
								id="cod-ba-primary-picker"
								class="cod-ba-color-input"
								value="<?php echo esc_attr( $primary_color ); ?>"
							>
						</label>
						<span class="cod-ba-hex-code" id="cod-ba-primary-hex"><?php echo esc_html( strtoupper( $primary_color ) ); ?></span>
					</div>

					<div class="cod-ba-color-control">
						<span class="cod-ba-color-label"><?php esc_html_e( 'Form Background Color', 'cod-one-page' ); ?></span>
						<div class="cod-ba-bg-actions">
							<label class="cod-ba-picker-btn" for="cod-ba-bg-picker">
								<span
									class="cod-ba-swatch-dot is-bg"
									id="cod-ba-bg-swatch"
									style="background-color: <?php echo esc_attr( '' !== $form_bg_color ? $form_bg_color : '#ffffff' ); ?>;"
								></span>
								<span class="cod-ba-picker-text"><?php esc_html_e( 'Select Color', 'cod-one-page' ); ?></span>
								<input
									type="color"
									id="cod-ba-bg-picker"
									class="cod-ba-color-input"
									value="<?php echo esc_attr( '' !== $form_bg_color ? $form_bg_color : '#fdf4f7' ); ?>"
								>
							</label>
							<button type="button" class="button cod-ba-clear-bg" id="cod-ba-clear-bg">
								<?php esc_html_e( 'Auto', 'cod-one-page' ); ?>
							</button>
						</div>
						<p class="cod-ba-hint"><?php esc_html_e( 'Leave empty for automatic tint.', 'cod-one-page' ); ?></p>
					</div>
				</div>
			</div>

			<div class="cod-ba-block">
				<h2 class="cod-ba-heading"><?php esc_html_e( 'Quick Color Palettes', 'cod-one-page' ); ?></h2>
				<p class="cod-ba-subdesc">
					<?php esc_html_e( 'Select a pre-defined palette to update your store look instantly.', 'cod-one-page' ); ?>
				</p>

				<div class="cod-ba-palettes-grid" id="cod-ba-palettes-grid">
					<?php foreach ( $palettes as $key => $pal ) : ?>
						<?php
						$is_selected = ( $key === $palette_key );
						$p_primary   = esc_attr( $pal['primary'] );
						$p_bg        = esc_attr( $pal['form_bg'] );
						?>
						<button
							type="button"
							class="cod-ba-palette-card <?php echo $is_selected ? 'is-selected' : ''; ?>"
							data-palette-key="<?php echo esc_attr( $key ); ?>"
							data-primary="<?php echo $p_primary; ?>"
							data-form-bg="<?php echo $p_bg; ?>"
						>
							<span class="cod-ba-palette-preview" style="background-color: <?php echo $p_bg; ?>;">
								<span class="cod-ba-mini-dot" style="background-color: <?php echo $p_primary; ?>;"></span>
								<span class="cod-ba-mini-line"></span>
								<span class="cod-ba-mini-line is-short"></span>
								<span class="cod-ba-mini-btn" style="background-color: <?php echo $p_primary; ?>;"></span>
							</span>
							<span class="cod-ba-palette-name"><?php echo esc_html( $pal['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	protected function render_settings_section() {
		$settings_obj = class_exists( 'COD_OPC_Settings' ) ? new COD_OPC_Settings() : null;
		$settings     = $settings_obj ? $settings_obj->get_settings() : array();
		$lang_opts    = $settings_obj ? $settings_obj->get_language_options() : array();
		$font_opts    = $settings_obj ? $settings_obj->get_arabic_fonts() : array();

		$language          = isset( $settings['language'] ) ? $settings['language'] : 'auto';
		$arabic_font       = isset( $settings['arabic_font'] ) ? $settings['arabic_font'] : 'cairo';
		$shipping_cost     = isset( $settings['shipping_cost'] ) ? $settings['shipping_cost'] : 0;
		$global_labels     = ! empty( $settings['global_field_labels'] );
		$moroccan_phone    = ! empty( $settings['moroccan_phone_validation'] );
		$bot_honeypot      = ! empty( $settings['bot_honeypot'] );
		$max_orders        = isset( $settings['max_orders_per_user'] ) ? (int) $settings['max_orders_per_user'] : 2;
		$custom_thank_you  = ! empty( $settings['custom_thank_you'] );
		$redirection_url   = isset( $settings['redirection_url'] ) ? $settings['redirection_url'] : '';
		$enable_sticky_bar = ! empty( $settings['enable_sticky_bar'] );
		?>
		<div class="cod-st-wrap" id="cod-settings-app">
			<div class="cod-st-group">
				<div class="cod-st-field">
					<label class="cod-st-label" for="cod-st-language"><?php esc_html_e( 'Plugin Language', 'cod-one-page' ); ?></label>
					<select id="cod-st-language" class="cod-st-select" data-setting="language">
						<?php foreach ( $lang_opts as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $language, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="cod-st-desc"><?php esc_html_e( 'Choose the language for the order form and notices.', 'cod-one-page' ); ?></p>
				</div>

				<div class="cod-st-field">
					<label class="cod-st-label" for="cod-st-arabic-font"><?php esc_html_e( 'Arabic Font (for RTL)', 'cod-one-page' ); ?></label>
					<select id="cod-st-arabic-font" class="cod-st-select" data-setting="arabic_font">
						<?php foreach ( $font_opts as $val => $label ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $arabic_font, $val ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="cod-st-desc"><?php esc_html_e( 'Choose an optimized Arabic font for your store when RTL is active.', 'cod-one-page' ); ?></p>
				</div>

				<div class="cod-st-field">
					<label class="cod-st-label" for="cod-st-shipping-cost"><?php esc_html_e( 'Shipping Cost', 'cod-one-page' ); ?></label>
					<input
						type="number"
						step="0.01"
						min="0"
						id="cod-st-shipping-cost"
						class="cod-st-input cod-st-input-wide"
						data-setting="shipping_cost"
						value="<?php echo esc_attr( (string) $shipping_cost ); ?>"
					>
					<p class="cod-st-desc"><?php esc_html_e( 'Fixed shipping cost to add to the order.', 'cod-one-page' ); ?></p>
				</div>

				<div class="cod-st-toggle-row">
					<label class="cod-switch">
						<input
							type="checkbox"
							id="cod-st-global-labels"
							class="cod-fb-toggle-input"
							data-setting="global_field_labels"
							<?php checked( $global_labels ); ?>
						>
						<span class="cod-switch-slider"></span>
					</label>
					<div class="cod-st-toggle-meta">
						<span class="cod-st-toggle-title"><?php esc_html_e( 'Global Field Labels', 'cod-one-page' ); ?></span>
						<p class="cod-st-desc"><?php esc_html_e( 'Show or hide all labels above input fields with one click.', 'cod-one-page' ); ?></p>
					</div>
				</div>
			</div>

			<hr class="cod-st-divider">

			<div class="cod-st-group">
				<h2 class="cod-st-section-title"><?php esc_html_e( 'Anti-Spam & Validation', 'cod-one-page' ); ?></h2>

				<div class="cod-st-toggle-row">
					<label class="cod-switch">
						<input
							type="checkbox"
							id="cod-st-moroccan-phone"
							class="cod-fb-toggle-input"
							data-setting="moroccan_phone_validation"
							<?php checked( $moroccan_phone ); ?>
						>
						<span class="cod-switch-slider"></span>
					</label>
					<div class="cod-st-toggle-meta">
						<span class="cod-st-toggle-title"><?php esc_html_e( 'Moroccan Phone Validation', 'cod-one-page' ); ?></span>
						<p class="cod-st-desc"><?php esc_html_e( 'Force 10-digit phone starting with 06 or 07.', 'cod-one-page' ); ?></p>
					</div>
				</div>

				<div class="cod-st-toggle-row">
					<label class="cod-switch">
						<input
							type="checkbox"
							id="cod-st-bot-honeypot"
							class="cod-fb-toggle-input"
							data-setting="bot_honeypot"
							<?php checked( $bot_honeypot ); ?>
						>
						<span class="cod-switch-slider"></span>
					</label>
					<div class="cod-st-toggle-meta">
						<span class="cod-st-toggle-title"><?php esc_html_e( 'Enable Bot Honeypot', 'cod-one-page' ); ?></span>
						<p class="cod-st-desc"><?php esc_html_e( 'Adds a hidden field to trap and block automated spam bots.', 'cod-one-page' ); ?></p>
					</div>
				</div>

				<div class="cod-st-field">
					<label class="cod-st-label" for="cod-st-max-orders"><?php esc_html_e( 'Max Orders Per User (Anti-Spam)', 'cod-one-page' ); ?></label>
					<input
						type="number"
						step="1"
						min="0"
						id="cod-st-max-orders"
						class="cod-st-input cod-st-input-sm"
						data-setting="max_orders_per_user"
						value="<?php echo esc_attr( (string) $max_orders ); ?>"
					>
					<p class="cod-st-desc"><?php esc_html_e( 'Set to 0 to disable. If set to 2, the user cannot place more than 2 orders from the same browser/IP.', 'cod-one-page' ); ?></p>
				</div>
			</div>

			<hr class="cod-st-divider">

			<div class="cod-st-group">
				<h2 class="cod-st-section-title"><?php esc_html_e( 'Post-Order Redirection', 'cod-one-page' ); ?></h2>

				<div class="cod-st-toggle-row">
					<label class="cod-switch">
						<input
							type="checkbox"
							id="cod-st-custom-thank-you"
							class="cod-fb-toggle-input"
							data-setting="custom_thank_you"
							<?php checked( $custom_thank_you ); ?>
						>
						<span class="cod-switch-slider"></span>
					</label>
					<div class="cod-st-toggle-meta">
						<span class="cod-st-toggle-title"><?php esc_html_e( 'Custom Thank You Page', 'cod-one-page' ); ?></span>
						<p class="cod-st-desc"><?php esc_html_e( 'Redirect to a custom URL instead of the default order confirmation.', 'cod-one-page' ); ?></p>
					</div>
				</div>

				<div class="cod-st-field">
					<label class="cod-st-label" for="cod-st-redirection-url"><?php esc_html_e( 'Redirection URL', 'cod-one-page' ); ?></label>
					<input
						type="url"
						id="cod-st-redirection-url"
						class="cod-st-input cod-st-input-wide"
						data-setting="redirection_url"
						placeholder="https://yourwebsite.com/thank-you"
						value="<?php echo esc_attr( $redirection_url ); ?>"
					>
				</div>
			</div>

			<hr class="cod-st-divider">

			<div class="cod-st-group">
				<h2 class="cod-st-section-title"><?php esc_html_e( 'Sticky Checkout Bar', 'cod-one-page' ); ?></h2>

				<div class="cod-st-toggle-row">
					<label class="cod-switch">
						<input
							type="checkbox"
							id="cod-st-enable-sticky"
							class="cod-fb-toggle-input"
							data-setting="enable_sticky_bar"
							<?php checked( $enable_sticky_bar ); ?>
						>
						<span class="cod-switch-slider"></span>
					</label>
					<div class="cod-st-toggle-meta">
						<span class="cod-st-toggle-title"><?php esc_html_e( 'Enable Sticky Bar', 'cod-one-page' ); ?></span>
						<p class="cod-st-desc"><?php esc_html_e( 'Show a persistent order bar at the bottom on single product pages.', 'cod-one-page' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	protected function render_form_builder_section() {
		$settings = class_exists( 'COD_OPC_Form_Builder' )
			? ( new COD_OPC_Form_Builder() )->get_settings()
			: array( 'display_type' => 'popup', 'fields' => array() );

		$display_type = isset( $settings['display_type'] ) ? $settings['display_type'] : 'popup';
		$fields       = isset( $settings['fields'] ) ? $settings['fields'] : array();
		?>
		<div class="cod-fb-wrap" id="cod-form-builder-app">
			<div class="cod-fb-block">
				<h2 class="cod-fb-section-title"><?php esc_html_e( 'Form Display Type', 'cod-one-page' ); ?></h2>
				<div class="cod-fb-display-types">
					<button
						type="button"
						class="cod-fb-type-card <?php echo 'popup' === $display_type ? 'is-selected' : ''; ?>"
						data-display-type="popup"
					>
						<span class="cod-fb-type-preview is-popup"></span>
						<span class="cod-fb-type-label"><?php esc_html_e( 'Pop-up Form', 'cod-one-page' ); ?></span>
					</button>

					<button
						type="button"
						class="cod-fb-type-card <?php echo 'embedded' === $display_type ? 'is-selected' : ''; ?>"
						data-display-type="embedded"
					>
						<span class="cod-fb-type-preview is-embedded"></span>
						<span class="cod-fb-type-label"><?php esc_html_e( 'Embedded Form', 'cod-one-page' ); ?></span>
					</button>
				</div>
			</div>

			<div class="cod-fb-fields-list" id="cod-fb-fields-list">
				<?php foreach ( $fields as $field ) : ?>
					<?php
					$fid        = esc_attr( $field['id'] );
					$is_enabled = ! empty( $field['enabled'] );
					$show_label = ! empty( $field['show_label'] );
					?>
					<div class="cod-fb-field-card" data-field-id="<?php echo $fid; ?>" draggable="true">
						<div class="cod-fb-field-row">
							<div class="cod-fb-field-left">
								<span class="cod-fb-drag-handle" title="<?php esc_attr_e( 'Drag to reorder', 'cod-one-page' ); ?>">
									<span class="dashicons dashicons-menu"></span>
								</span>
								<span class="dashicons <?php echo esc_attr( $field['icon'] ); ?> cod-fb-field-icon"></span>
								<span class="cod-fb-field-name"><?php echo esc_html( $field['name'] ); ?></span>
							</div>

							<div class="cod-fb-field-right">
								<label class="cod-switch">
									<input
										type="checkbox"
										class="cod-fb-toggle-input"
										<?php checked( $is_enabled ); ?>
									>
									<span class="cod-switch-slider"></span>
								</label>

								<button
									type="button"
									class="cod-fb-edit-btn"
									aria-expanded="false"
									title="<?php esc_attr_e( 'Edit Field', 'cod-one-page' ); ?>"
								>
									<span class="dashicons dashicons-edit"></span>
								</button>
							</div>
						</div>

						<div class="cod-fb-field-editor" hidden>
							<div class="cod-fb-editor-grid">
								<div class="cod-fb-input-group">
									<label><?php esc_html_e( 'Field Label (EN)', 'cod-one-page' ); ?></label>
									<input
										type="text"
										class="cod-fb-input"
										data-prop="label_en"
										value="<?php echo esc_attr( $field['label_en'] ); ?>"
									>
								</div>

								<div class="cod-fb-input-group">
									<label><?php esc_html_e( 'Field Label (AR)', 'cod-one-page' ); ?></label>
									<input
										type="text"
										dir="rtl"
										class="cod-fb-input"
										data-prop="label_ar"
										value="<?php echo esc_attr( $field['label_ar'] ); ?>"
									>
								</div>

								<div class="cod-fb-input-group">
									<label><?php esc_html_e( 'Placeholder (EN)', 'cod-one-page' ); ?></label>
									<input
										type="text"
										class="cod-fb-input"
										data-prop="placeholder_en"
										value="<?php echo esc_attr( $field['placeholder_en'] ); ?>"
									>
								</div>

								<div class="cod-fb-input-group">
									<label><?php esc_html_e( 'Placeholder (AR)', 'cod-one-page' ); ?></label>
									<input
										type="text"
										dir="rtl"
										class="cod-fb-input"
										data-prop="placeholder_ar"
										value="<?php echo esc_attr( $field['placeholder_ar'] ); ?>"
									>
								</div>
							</div>

							<div class="cod-fb-editor-footer">
								<label class="cod-fb-checkbox-label">
									<input
										type="checkbox"
										class="cod-fb-show-label-input"
										<?php checked( $show_label ); ?>
									>
									<span><?php esc_html_e( 'Show field label', 'cod-one-page' ); ?></span>
								</label>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	protected function render_analytics_section() {
		$current_user = wp_get_current_user();
		$user_name    = ( $current_user && ! empty( $current_user->display_name ) )
			? $current_user->display_name
			: __( 'Store Owner', 'cod-one-page' );

		$data = class_exists( 'COD_OPC_Analytics_Data' )
			? ( new COD_OPC_Analytics_Data() )->get_data( false )
			: array();

		$kpis          = isset( $data['kpis'] ) ? $data['kpis'] : array();
		$recent_orders = isset( $data['recent_orders'] ) ? $data['recent_orders'] : array();
		$top_products  = isset( $data['top_products'] ) ? $data['top_products'] : array();
		?>
		<div class="cod-analytics-wrap">
			<div class="cod-analytics-top">
				<div>
					<h2 class="cod-analytics-welcome">
						<?php
						printf(
							/* translators: %s: current user display name */
							esc_html__( 'Welcome, %s', 'cod-one-page' ),
							esc_html( $user_name )
						);
						?>
					</h2>
					<p class="cod-analytics-subtitle">
						<?php esc_html_e( 'General - You can view your store analytics here simply and easily.', 'cod-one-page' ); ?>
					</p>
				</div>

				<div class="cod-analytics-refresh-wrap">
					<button
						type="button"
						id="cod-opc-refresh-analytics"
						class="cod-refresh-btn"
						title="<?php esc_attr_e( 'Refresh Analytics', 'cod-one-page' ); ?>"
					>
						<span class="dashicons dashicons-update"></span>
					</button>
				</div>
			</div>

			<div class="cod-kpi-grid" id="cod-opc-kpi-grid">
				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-indigo"><span class="dashicons dashicons-calendar-alt"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'ORDERS TODAY', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="orders_today"><?php echo esc_html( (string) ( $kpis['orders_today'] ?? 0 ) ); ?></strong>
					</div>
				</div>

				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-emerald"><span class="dashicons dashicons-money-alt"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'REVENUE TODAY', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="revenue_today"><?php echo wp_kses_post( $kpis['revenue_today'] ?? wc_price( 0 ) ); ?></strong>
					</div>
				</div>

				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-purple"><span class="dashicons dashicons-chart-bar"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'ORDERS THIS WEEK', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="orders_week"><?php echo esc_html( (string) ( $kpis['orders_week'] ?? 0 ) ); ?></strong>
					</div>
				</div>

				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-amber"><span class="dashicons dashicons-cart"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'REVENUE THIS WEEK', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="revenue_week"><?php echo wp_kses_post( $kpis['revenue_week'] ?? wc_price( 0 ) ); ?></strong>
					</div>
				</div>

				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-rose"><span class="dashicons dashicons-store"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'ORDERS THIS MONTH', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="orders_month"><?php echo esc_html( (string) ( $kpis['orders_month'] ?? 0 ) ); ?></strong>
					</div>
				</div>

				<div class="cod-kpi-card">
					<span class="cod-kpi-icon is-teal"><span class="dashicons dashicons-chart-line"></span></span>
					<div class="cod-kpi-meta">
						<span class="cod-kpi-label"><?php esc_html_e( 'REVENUE THIS MONTH', 'cod-one-page' ); ?></span>
						<strong class="cod-kpi-value" data-kpi="revenue_month"><?php echo wp_kses_post( $kpis['revenue_month'] ?? wc_price( 0 ) ); ?></strong>
					</div>
				</div>
			</div>

			<div class="cod-charts-grid">
				<div class="cod-panel-card">
					<h3 class="cod-card-title"><?php esc_html_e( 'Daily Orders', 'cod-one-page' ); ?></h3>
					<div class="cod-chart-box">
						<canvas id="cod-daily-orders-chart"></canvas>
					</div>
				</div>

				<div class="cod-panel-card">
					<h3 class="cod-card-title"><?php esc_html_e( 'Daily Revenue', 'cod-one-page' ); ?></h3>
					<div class="cod-chart-box">
						<canvas id="cod-daily-revenue-chart"></canvas>
					</div>
				</div>
			</div>

			<div class="cod-bottom-grid">
				<div class="cod-panel-card cod-recent-orders-card">
					<h3 class="cod-card-title"><?php esc_html_e( 'Recent Orders', 'cod-one-page' ); ?></h3>
					<div class="cod-table-responsive">
						<table class="cod-orders-table" id="cod-recent-orders-table">
							<thead>
								<tr>
									<th><?php esc_html_e( '#', 'cod-one-page' ); ?></th>
									<th><?php esc_html_e( 'Customer', 'cod-one-page' ); ?></th>
									<th><?php esc_html_e( 'Items', 'cod-one-page' ); ?></th>
									<th><?php esc_html_e( 'Total', 'cod-one-page' ); ?></th>
									<th><?php esc_html_e( 'Status', 'cod-one-page' ); ?></th>
									<th><?php esc_html_e( 'Date', 'cod-one-page' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( ! empty( $recent_orders ) ) : ?>
									<?php foreach ( $recent_orders as $row ) : ?>
										<tr>
											<td>
												<a href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php echo esc_html( $row['number'] ); ?></a>
											</td>
											<td><?php echo esc_html( $row['customer'] ); ?></td>
											<td><?php echo esc_html( $row['items'] ); ?></td>
											<td><?php echo wp_kses_post( $row['total_html'] ); ?></td>
											<td>
												<span class="cod-status-badge is-<?php echo esc_attr( $row['status'] ); ?>">
													<?php echo esc_html( $row['status_name'] ); ?>
												</span>
											</td>
											<td><?php echo esc_html( $row['date'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								<?php else : ?>
									<tr>
										<td colspan="6" class="cod-empty-cell"><?php esc_html_e( 'No orders found yet.', 'cod-one-page' ); ?></td>
									</tr>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="cod-panel-card cod-top-products-card">
					<h3 class="cod-card-title"><?php esc_html_e( 'Top Products (30d)', 'cod-one-page' ); ?></h3>
					<ul class="cod-top-products-list" id="cod-top-products-list">
						<?php if ( ! empty( $top_products ) ) : ?>
							<?php foreach ( $top_products as $index => $prod ) : ?>
								<li class="cod-top-product-item">
									<span class="cod-rank-badge"><?php echo esc_html( (string) ( $index + 1 ) ); ?></span>
									<span class="cod-product-name"><?php echo esc_html( $prod['name'] ); ?></span>
									<span class="cod-sold-badge">
										<?php
										printf(
											/* translators: %d: sold units count */
											esc_html__( '%d sold', 'cod-one-page' ),
											(int) $prod['sold']
										);
										?>
									</span>
								</li>
							<?php endforeach; ?>
						<?php else : ?>
							<li class="cod-empty-item"><?php esc_html_e( 'No product sales in the last 30 days.', 'cod-one-page' ); ?></li>
						<?php endif; ?>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}
}
