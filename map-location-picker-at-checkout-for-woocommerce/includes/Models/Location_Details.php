<?php
/**
 * Handles saving of location details to the database.
 *
 * Author:          Uriahs Victor
 * Created on:      16/10/2021 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   ..
 * @package Lpac/Models
 */

namespace Lpac\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

use Lpac\Controllers\CheckoutPage\OrderLocationWriter;
use WC_Order;

/**
 * Location_Details class.
 *
 * Handles saving of latitude and longitude. Since 1.13.0 the writing is done by OrderLocationWriter.
 */
class Location_Details {

	/**
	 * Set the location details on the order while the classic checkout creates it.
	 *
	 * Runs on `woocommerce_checkout_create_order`, before WooCommerce saves the order, so no second save is needed
	 * and a retried payment (WooCommerce reuses the order) replaces the values instead of adding more.
	 *
	 * @param WC_Order $order The order being created.
	 * @param array    $data  Posted checkout data.
	 * @return void
	 * @since 1.13.0
	 */
	public function setOrderLocation( WC_Order $order, array $data ): void {
		( new OrderLocationWriter() )->write( $order, LocationData::fromClassicRequest( $data ) );
	}

	/**
	 * Save the location details to an order that already exists.
	 *
	 * Kept for code that called it directly. Kikote itself uses setOrderLocation() since 1.13.0.
	 *
	 * @param int   $order_id Order ID.
	 * @param array $data     Posted checkout data.
	 * @return void
	 * @deprecated 1.13.0 Use setOrderLocation() on `woocommerce_checkout_create_order`.
	 */
	public function saveOrderMeta( int $order_id, array $data ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$this->setOrderLocation( $order, $data );
		$order->save();
	}
}
