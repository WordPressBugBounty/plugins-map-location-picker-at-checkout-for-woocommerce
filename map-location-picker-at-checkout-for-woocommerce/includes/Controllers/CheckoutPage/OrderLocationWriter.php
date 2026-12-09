<?php
/**
 * Writes the customer's location details to the order.
 *
 * Author:          Uriahs Victor
 * Created on:      27/11/2026 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.13.0
 * @package Lpac\Controllers\CheckoutPage
 */

namespace Lpac\Controllers\CheckoutPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Lpac\Controllers\Map_Visibility_Controller;
use Lpac\Models\Plugin_Settings\Store_Locations;
use WC_Order;
use Lpac\Models\LocationData;

/**
 * Sets the coordinates, selected store and Places Autocomplete use on an order.
 *
 * Meta is set with update_meta_data() on the order the caller passes in and the caller saves it. WooCommerce reuses
 * the same order when a failed payment is retried, so add_meta_data() (used before 1.13.0) stored a second value
 * for every key and the old one was read first. The keys are also removed before writing, so a retry that sends no
 * location or store (the customer switched to pickup, say) doesn't keep the first attempt's values.
 *
 * @package Lpac\Controllers\CheckoutPage
 * @since 1.13.0
 */
class OrderLocationWriter {

	/**
	 * Order meta keys this class writes.
	 */
	private const META_KEYS = array(
		'lpac_latitude',
		'lpac_longitude',
		'_lpac_order__origin_store_id',
		'_lpac_order__origin_store_name',
		'_kikote_order__origin_store_address',
		'_lpac_places_autocomplete',
	);

	/**
	 * Set the location details on the order. Doesn't save the order.
	 *
	 * @param WC_Order     $order    The order being placed.
	 * @param LocationData $location Location sent by the checkout.
	 * @return void
	 */
	public function write( WC_Order $order, LocationData $location ): void {
		// A retried payment reuses the order: drop the earlier attempt's values first, so only this attempt's remain.
		foreach ( self::META_KEYS as $key ) {
			$order->delete_meta_data( $key );
		}

		// Check the map visibility rules again on the server, so a map shown through the DOM can't save a location.
		if ( Map_Visibility_Controller::lpac_show_map( 'checkout' ) === false ) {
			return;
		}

		// When Places Autocomplete hides the map, the coordinates still come from the address the customer picked.
		if ( ! $location->isMapShown() && get_option( 'lpac_places_autocomplete_hide_map' ) !== 'yes' ) {
			return;
		}

		if ( $location->hasCoordinates() ) {
			$order->update_meta_data( 'lpac_latitude', (string) $location->getLatitude() );
			$order->update_meta_data( 'lpac_longitude', (string) $location->getLongitude() );
		}

		$this->writeOriginStore( $order, (string) $location->getOriginStoreId() );

		// Saved as "1", "0" or "" so the last order's value can be read back at checkout.
		$order->update_meta_data( '_lpac_places_autocomplete', $location->getPlacesAutocompleteUsed() );
	}

	/**
	 * Set the store the order is delivered from.
	 *
	 * @param WC_Order $order    The order being placed.
	 * @param string   $store_id Store location ID the customer picked.
	 * @return void
	 */
	private function writeOriginStore( WC_Order $order, string $store_id ): void {
		if ( $store_id === '' ) {
			return;
		}

		// Compare each row's ID directly: array_column() skips rows without an ID, so its positions can't be used to
		// pick a row from the full list.
		$store = null;
		foreach ( Store_Locations::getStoreLocations() as $store_location ) {
			if ( is_array( $store_location ) && (string) ( $store_location['store_location_id'] ?? '' ) === $store_id ) {
				$store = $store_location;
				break;
			}
		}

		// An ID that matches no saved store is ignored. Before 1.13.0 the first store was saved instead.
		if ( $store === null ) {
			return;
		}

		$order->update_meta_data( '_lpac_order__origin_store_id', sanitize_text_field( (string) ( $store['store_location_id'] ?? '' ) ) );
		$order->update_meta_data( '_lpac_order__origin_store_name', sanitize_text_field( (string) ( $store['store_name_text'] ?? '' ) ) );
		$order->update_meta_data( '_kikote_order__origin_store_address', sanitize_text_field( (string) ( $store['store_address_text'] ?? '' ) ) );
	}
}
