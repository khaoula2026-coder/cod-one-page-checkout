<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Sheet_Integration {

	const OPTION_KEY = 'cod_opc_sheet_integration';

	public function get_defaults() {
		return array(
			'enabled'        => false,
			'webhook_url'    => '',
			'spreadsheet_id' => '',
			'sheet_name'     => '',
		);
	}

	public function get_apps_script_code() {
		return <<<'JS'
function doGet(e) {
  var action = (e && e.parameter && e.parameter.action) ? String(e.parameter.action) : "sheets";
  var spreadsheetId = (e && e.parameter && e.parameter.spreadsheet_id) ? String(e.parameter.spreadsheet_id).trim() : "";

  if (action !== "sheets") {
    return ContentService
      .createTextOutput(JSON.stringify({ ok: false, error: "Unsupported action" }))
      .setMimeType(ContentService.MimeType.JSON);
  }

  try {
    var ss = spreadsheetId
      ? SpreadsheetApp.openById(spreadsheetId)
      : SpreadsheetApp.getActiveSpreadsheet();

    var sheets = ss.getSheets().map(function(s) {
      return s.getName();
    });

    return ContentService
      .createTextOutput(JSON.stringify({
        ok: true,
        spreadsheet_id: ss.getId(),
        sheets: sheets
      }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({
        ok: false,
        error: err && err.message ? err.message : "Failed to load sheets"
      }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

function doPost(e) {
  var data = JSON.parse(e.postData.contents);
  var spreadsheetId = data.spreadsheet_id ? String(data.spreadsheet_id).trim() : "";
  var sheetName = data.sheet_name ? String(data.sheet_name).trim() : "";

  var ss = spreadsheetId
    ? SpreadsheetApp.openById(spreadsheetId)
    : SpreadsheetApp.getActiveSpreadsheet();

  var sheet = null;
  if (sheetName) {
    sheet = ss.getSheetByName(sheetName);
    if (!sheet) {
      sheet = ss.insertSheet(sheetName);
    }
  } else {
    sheet = ss.getActiveSheet();
  }

  if (sheet.getLastRow() === 0) {
    sheet.appendRow([
      "Date", "Order ID", "Status", "Customer Name", "Phone",
      "City", "Address", "Product", "Variation", "Quantity", "Total",
      "Coupon", "Payment"
    ]);
  }

  sheet.appendRow([
    data.date || new Date(),
    data.order_id || "",
    data.status || "",
    data.customer_name || "",
    data.phone || "",
    data.city || "",
    data.address || "",
    data.product || "",
    data.variation || "",
    data.quantity || 1,
    data.total || "",
    data.coupon || "",
    data.payment || ""
  ]);

  return ContentService
    .createTextOutput(JSON.stringify({ result: "success" }))
    .setMimeType(ContentService.MimeType.JSON);
}
JS;
	}

	protected function sanitize_webhook_url( $url ) {
		if ( ! is_string( $url ) ) {
			return '';
		}
		$trimmed = trim( $url );
		if ( '' === $trimmed ) {
			return '';
		}
		$clean = esc_url_raw( $trimmed, array( 'https' ) );
		if ( empty( $clean ) || ! wp_http_validate_url( $clean ) ) {
			return '';
		}
		return $clean;
	}

	protected function sanitize_spreadsheet_id( $id ) {
		if ( ! is_string( $id ) ) {
			return '';
		}
		$trimmed = trim( $id );
		if ( '' === $trimmed ) {
			return '';
		}
		// Extract ID if the user pasted a full Google Sheets URL.
		if ( preg_match( '#/spreadsheets/d/([a-zA-Z0-9-_]+)#', $trimmed, $matches ) ) {
			$trimmed = $matches[1];
		}
		return preg_replace( '/[^a-zA-Z0-9-_]/', '', $trimmed );
	}

	protected function sanitize_sheet_name( $name ) {
		if ( ! is_string( $name ) ) {
			return '';
		}
		return sanitize_text_field( trim( $name ) );
	}

	public function get_settings() {
		$defaults = $this->get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$webhook_url = isset( $saved['webhook_url'] )
			? $this->sanitize_webhook_url( $saved['webhook_url'] )
			: $defaults['webhook_url'];

		$spreadsheet_id = isset( $saved['spreadsheet_id'] )
			? $this->sanitize_spreadsheet_id( $saved['spreadsheet_id'] )
			: $defaults['spreadsheet_id'];

		$sheet_name = isset( $saved['sheet_name'] )
			? $this->sanitize_sheet_name( $saved['sheet_name'] )
			: $defaults['sheet_name'];

		return array(
			'enabled'        => isset( $saved['enabled'] ) ? ! empty( $saved['enabled'] ) : $defaults['enabled'],
			'webhook_url'    => $webhook_url,
			'spreadsheet_id' => $spreadsheet_id,
			'sheet_name'     => $sheet_name,
		);
	}

	public function save_settings( $raw_data ) {
		if ( ! is_array( $raw_data ) ) {
			$raw_data = array();
		}

		$url_raw        = isset( $raw_data['webhook_url'] ) ? wp_unslash( $raw_data['webhook_url'] ) : '';
		$spreadsheet_id = isset( $raw_data['spreadsheet_id'] ) ? $this->sanitize_spreadsheet_id( wp_unslash( $raw_data['spreadsheet_id'] ) ) : '';
		$sheet_name     = isset( $raw_data['sheet_name'] ) ? $this->sanitize_sheet_name( wp_unslash( $raw_data['sheet_name'] ) ) : '';
		$webhook_url    = $this->sanitize_webhook_url( $url_raw );
		$enabled        = ! empty( $raw_data['enabled'] );

		$clean = array(
			'enabled'        => $enabled,
			'webhook_url'    => $webhook_url,
			'spreadsheet_id' => $spreadsheet_id,
			'sheet_name'     => $sheet_name,
		);

		update_option( self::OPTION_KEY, $clean );

		return $this->get_settings();
	}

	public function send_order_to_sheet( $order_id ) {
		$settings = $this->get_settings();
		if ( empty( $settings['enabled'] ) || empty( $settings['webhook_url'] ) ) {
			return false;
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return false;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return false;
		}

		$products   = array();
		$variations = array();
		$total_qty  = 0;

		foreach ( $order->get_items() as $item ) {
			$products[]  = $item->get_name();
			$total_qty  += (int) $item->get_quantity();

			$meta_summary = array();
			foreach ( $item->get_formatted_meta_data( '' ) as $meta ) {
				$meta_summary[] = wp_strip_all_tags( $meta->display_key . ': ' . $meta->display_value );
			}
			if ( ! empty( $meta_summary ) ) {
				$variations[] = implode( ', ', $meta_summary );
			}
		}

		$coupons = $order->get_coupon_codes();
		$phone   = $order->get_billing_phone();
		if ( '' === $phone ) {
			$phone = (string) $order->get_meta( '_shipping_phone' );
		}

		$full_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( '' === $full_name ) {
			$full_name = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		}

		$city = $order->get_billing_city();
		if ( '' === $city ) {
			$city = $order->get_shipping_city();
		}

		$address = $order->get_billing_address_1();
		if ( '' === $address ) {
			$address = $order->get_shipping_address_1();
		}

		$created_at = $order->get_date_created();
		$date_str   = $created_at ? $created_at->date_i18n( 'Y-m-d H:i:s' ) : current_time( 'mysql' );

		$payload = array(
			'date'           => $date_str,
			'order_id'       => (string) $order->get_id(),
			'status'         => (string) $order->get_status(),
			'customer_name'  => $full_name,
			'phone'          => $phone,
			'city'           => $city,
			'address'        => $address,
			'product'        => implode( ' | ', $products ),
			'variation'      => implode( ' | ', $variations ),
			'quantity'       => max( 1, $total_qty ),
			'total'          => wp_strip_all_tags( html_entity_decode( $order->get_formatted_order_total(), ENT_QUOTES, 'UTF-8' ) ),
			'coupon'         => implode( ', ', $coupons ),
			'payment'        => $order->get_payment_method_title(),
			'spreadsheet_id' => $settings['spreadsheet_id'],
			'sheet_name'     => $settings['sheet_name'],
		);

		$response = wp_remote_post(
			$settings['webhook_url'],
			array(
				'method'      => 'POST',
				'timeout'     => 10,
				'redirection' => 5,
				'blocking'    => true,
				'headers'     => array(
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'        => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		return ( $code >= 200 && $code < 400 );
	}
}