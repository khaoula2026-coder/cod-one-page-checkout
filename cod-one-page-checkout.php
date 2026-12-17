<?php
/**
 * Plugin Name: COD One-Page Checkout & Quantity Offers
 * Description: Replaces standard cart flow with a high-converting One-Page COD form and per-product quantity bundle offers for WooCommerce Simple Products.
 * Version: 1.0.0
 * Author: Custom Dev
 * Text Domain: cod-one-page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COD_OPC_VERSION', '1.0.0' );
define( 'COD_OPC_PATH', plugin_dir_path( __FILE__ ) );
define( 'COD_OPC_URL', plugin_dir_url( __FILE__ ) );

add_action( 'plugins_loaded', 'cod_opc_init_plugin' );

function cod_opc_init_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	require_once COD_OPC_PATH . 'includes/class-admin-metabox.php';
	require_once COD_OPC_PATH . 'includes/class-frontend-form.php';
	require_once COD_OPC_PATH . 'includes/class-order-handler.php';
	require_once COD_OPC_PATH . 'includes/class-analytics-data.php';
	require_once COD_OPC_PATH . 'includes/class-form-builder.php';
	require_once COD_OPC_PATH . 'includes/class-settings.php';
	require_once COD_OPC_PATH . 'includes/class-brand-aesthetics.php';
	require_once COD_OPC_PATH . 'includes/class-sheet-integration.php';
	require_once COD_OPC_PATH . 'includes/class-frontend-display.php';

	new COD_OPC_Admin_Metabox();
	new COD_OPC_Frontend_Form();
	new COD_OPC_Order_Handler();

	require_once plugin_dir_path( __FILE__ ) . 'includes/class-admin-panel.php';

	new COD_OPC_Admin_Panel();
	new COD_OPC_Frontend_Display();
}