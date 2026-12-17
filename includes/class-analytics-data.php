<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class COD_OPC_Analytics_Data {

	const CACHE_KEY = 'cod_opc_analytics_payload_v1';
	const CACHE_TTL = 600; // 10 minutes

	public function get_data( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$computed = $this->compute_analytics();
		set_transient( self::CACHE_KEY, $computed, self::CACHE_TTL );

		return $computed;
	}

	public function clear_cache() {
		delete_transient( self::CACHE_KEY );
	}

	protected function compute_analytics() {
		$timezone   = wp_timezone();
		$now        = new DateTimeImmutable( 'now', $timezone );
		$today_key  = $now->format( 'Y-m-d' );
		$start_30d  = $now->sub( new DateInterval( 'P29D' ) )->setTime( 0, 0, 0 );

		// Start of week respecting WordPress setting (0 = Sunday, 1 = Monday, etc.)
		$start_of_week_setting = (int) get_option( 'start_of_week', 1 );
		$current_day_of_week   = (int) $now->format( 'w' );
		$days_since_week_start = ( $current_day_of_week - $start_of_week_setting + 7 ) % 7;
		$week_start_key        = $now->sub( new DateInterval( 'P' . $days_since_week_start . 'D' ) )->format( 'Y-m-d' );

		$month_start_key = $now->format( 'Y-m-01' );

		// Build 30-day date buckets
		$daily_orders_map  = array();
		$daily_revenue_map = array();
		$labels            = array();

		for ( $i = 0; $i < 30; $i++ ) {
			$day_dt                      = $start_30d->add( new DateInterval( 'P' . $i . 'D' ) );
			$key                         = $day_dt->format( 'Y-m-d' );
			$labels[]                    = $day_dt->format( 'd M' );
			$daily_orders_map[ $key ]    = 0;
			$daily_revenue_map[ $key ]   = 0.0;
		}

		// Excluded statuses for revenue/sales calculation
		$valid_statuses = array( 'wc-processing', 'wc-completed', 'wc-on-hold', 'processing', 'completed', 'on-hold' );

		// Query recent/relevant orders (up to 500 for fast performance)
		$orders = wc_get_orders( array(
			'limit'   => 500,
			'orderby' => 'date',
			'order'   => 'DESC',
			'return'  => 'objects',
		) );

		$kpis = array(
			'orders_today'     => 0,
			'revenue_today'    => 0.0,
			'orders_week'      => 0,
			'revenue_week'     => 0.0,
			'orders_month'     => 0,
			'revenue_month'    => 0.0,
		);

		$recent_orders = array();
		$product_sales = array();

		foreach ( $orders as $order ) {
			if ( ! is_a( $order, 'WC_Order' ) ) {
				continue;
			}

			$date_created = $order->get_date_created();
			if ( ! $date_created ) {
				continue;
			}

			$order_local_dt = $date_created->setTimezone( $timezone );
			$order_day_key  = $order_local_dt->format( 'Y-m-d' );
			$status         = $order->get_status();
			$is_valid_sale  = in_array( $status, $valid_statuses, true ) || in_array( 'wc-' . $status, $valid_statuses, true );
			$total_float    = (float) $order->get_total();

			// KPI counts & revenue
			if ( $is_valid_sale ) {
				if ( $order_day_key === $today_key ) {
					$kpis['orders_today']++;
					$kpis['revenue_today'] += $total_float;
				}

				if ( $order_day_key >= $week_start_key && $order_day_key <= $today_key ) {
					$kpis['orders_week']++;
					$kpis['revenue_week'] += $total_float;
				}

				if ( $order_day_key >= $month_start_key && $order_day_key <= $today_key ) {
					$kpis['orders_month']++;
					$kpis['revenue_month'] += $total_float;
				}

				if ( isset( $daily_orders_map[ $order_day_key ] ) ) {
					$daily_orders_map[ $order_day_key ]++;
					$daily_revenue_map[ $order_day_key ] += $total_float;
				}
			}

			// Build items summary & top products (30d)
			$items_parts = array();
			$in_30d      = ( $order_local_dt >= $start_30d );

			foreach ( $order->get_items() as $item ) {
				$item_name = $item->get_name();
				$qty       = max( 1, (int) $item->get_quantity() );

				// Check if a bundle offer title was stored on order item meta
				$offer_title = $item->get_meta( '_cod_opc_offer_title', true );
				if ( ! empty( $offer_title ) ) {
					$items_parts[] = sprintf( '%s (%s) x%d', $item_name, $offer_title, $qty );
				} else {
					$items_parts[] = sprintf( '%s x%d', $item_name, $qty );
				}

				if ( $is_valid_sale && $in_30d && is_callable( array( $item, 'get_product_id' ) ) ) {
					$pid = (int) $item->get_product_id();
					if ( $pid > 0 ) {
						if ( ! isset( $product_sales[ $pid ] ) ) {
							$product_sales[ $pid ] = array(
								'product_id' => $pid,
								'name'       => $item_name,
								'sold'       => 0,
							);
						}
						$product_sales[ $pid ]['sold'] += $qty;
					}
				}
			}

			// Collect up to 6 recent orders
			if ( count( $recent_orders ) < 6 ) {
				$customer_name = trim( $order->get_formatted_billing_full_name() );
				if ( '' === $customer_name ) {
					$customer_name = __( 'Guest Customer', 'cod-one-page' );
				}

				$recent_orders[] = array(
					'id'          => $order->get_id(),
					'number'      => '#' . $order->get_order_number(),
					'edit_url'    => $order->get_edit_order_url(),
					'customer'    => $customer_name,
					'items'       => ! empty( $items_parts ) ? implode( ', ', $items_parts ) : '—',
					'total_html'  => $order->get_formatted_order_total(),
					'status'      => $status,
					'status_name' => wc_get_order_status_name( $status ),
					'date'        => $order_local_dt->format( 'Y-m-d H:i' ),
				);
			}
		}

		// Sort top products by sold quantity descending
		usort( $product_sales, function ( $a, $b ) {
			return $b['sold'] <=> $a['sold'];
		} );
		$top_products = array_slice( $product_sales, 0, 5 );

		return array(
			'kpis' => array(
				'orders_today'  => $kpis['orders_today'],
				'revenue_today' => wc_price( $kpis['revenue_today'] ),
				'orders_week'   => $kpis['orders_week'],
				'revenue_week'  => wc_price( $kpis['revenue_week'] ),
				'orders_month'  => $kpis['orders_month'],
				'revenue_month' => wc_price( $kpis['revenue_month'] ),
			),
			'charts' => array(
				'labels'  => $labels,
				'orders'  => array_values( $daily_orders_map ),
				'revenue' => array_map( function ( $val ) {
					return round( (float) $val, 2 );
				}, array_values( $daily_revenue_map ) ),
			),
			'recent_orders' => $recent_orders,
			'top_products'  => $top_products,
			'updated_at'    => $now->format( 'H:i:s' ),
		);
	}
}