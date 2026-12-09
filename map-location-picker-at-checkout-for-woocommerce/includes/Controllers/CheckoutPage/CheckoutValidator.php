<?php
/**
 * Kikote's checkout rules, separate from how a checkout submits its data.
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

use Lpac\Models\Plugin_Settings\General_Settings;
use Lpac\Models\Plugin_Settings\Store_Locations;
use WP_Error;
use Lpac\Helpers\PickupDetector;
use Lpac\Models\LocationData;

/**
 * Validates the customer's location, Places Autocomplete use and store selection.
 *
 * Each method returns a WP_Error that holds no errors when the checkout passes. The classic checkout adds the errors
 * to WooCommerce's validation errors; the Checkout block will turn them into a Store API error.
 *
 * Kikote's public filters receive the extra arguments the caller passes in `$filter_args`. The classic checkout
 * passes WooCommerce's `$fields` and `$errors`, as before 1.13.0.
 *
 * @package Lpac\Controllers\CheckoutPage
 * @since 1.13.0
 */
class CheckoutValidator {

	/**
	 * Check that the customer picked a location on the map, when the "force use of map" setting is on.
	 *
	 * @param LocationData $location    Location sent by the checkout.
	 * @param array        $filter_args Extra arguments for the public filters.
	 * @return WP_Error
	 */
	public function validateLocation( LocationData $location, array $filter_args = array() ): WP_Error {
		$errors = new WP_Error();

		if ( General_Settings::forceUseOfMapEnabled() === false ) {
			return $errors;
		}

		// The map can be hidden by JS or by visibility rules, so only validate it when it was actually shown.
		if ( ! $location->isMapShown() ) {
			return $errors;
		}

		if ( $this->pickupSkipsValidation( $filter_args ) ) {
			return $errors;
		}

		if ( apply_filters( 'lpac_override_map_validation', false, ...$filter_args ) === true ) {
			return $errors;
		}

		if ( ! $location->hasCoordinates() ) {
			$error_msg = '<strong>' . __( 'Please select your location using the Map.', 'map-location-picker-at-checkout-for-woocommerce' ) . '</strong>';
			$errors->add( 'map-used-validation', apply_filters( 'lpac_checkout_empty_cords_error_msg', $error_msg ) );
		}

		return $errors;
	}

	/**
	 * Check that the customer used Places Autocomplete, when the store owner requires it.
	 *
	 * @param LocationData $location        Location sent by the checkout.
	 * @param string[]     $chosen_rate_ids Shipping rate IDs the customer chose, one per package.
	 * @return WP_Error
	 */
	public function validatePlacesAutocomplete( LocationData $location, array $chosen_rate_ids ): WP_Error {
		$errors = new WP_Error();

		if ( General_Settings::isPlacesAutoCompleteEnabled() === false ) {
			return $errors;
		}

		// Pickup customers don't need to enter an address.
		foreach ( $chosen_rate_ids as $rate_id ) {
			if ( PickupDetector::isPickupRate( (string) $rate_id ) ) {
				return $errors;
			}
		}

		if ( $location->placesAutocompleteWasUsed() ) {
			return $errors;
		}

		if ( General_Settings::get_force_use_places_autocomplete_setting() === false ) {
			return $errors;
		}

		$text = General_Settings::get_force_places_autocomplete_notice_text();
		$errors->add( 'places-autocomplete-validation', "<strong>$text</strong>" );

		return $errors;
	}

	/**
	 * Check that the customer picked a store in the store selector (Store Locations settings).
	 *
	 * @param LocationData $location    Location sent by the checkout.
	 * @param array        $filter_args Extra arguments for the public filters.
	 * @return WP_Error
	 */
	public function validateStoreSelector( LocationData $location, array $filter_args = array() ): WP_Error {
		$errors = new WP_Error();

		// The selector is shown together with the map (see changeMapVisibility() in checkout-page-map.js).
		if ( ! $location->isMapShown() ) {
			return $errors;
		}

		if ( empty( Store_Locations::showStoreSelectorInCheckoutEnabled() ) ) {
			return $errors;
		}

		if ( $this->pickupSkipsValidation( $filter_args ) ) {
			return $errors;
		}

		// Don't ask for a store until the customer has picked their location; the map error comes first.
		if ( ! $location->hasCoordinates() ) {
			return $errors;
		}

		if ( empty( $location->getOriginStoreId() ) ) {
			$errors->add( 'store-dropdown-validation', self::getMissingStoreMessage() );
		}

		return $errors;
	}

	/**
	 * The "Please select the store location" error, after the `lpac_checkout_empty_origin_store_msg` filter.
	 *
	 * @return string
	 */
	public static function getMissingStoreMessage(): string {
		$error_msg = '<strong>' . __( 'Please select the store location you would like to order from.', 'map-location-picker-at-checkout-for-woocommerce' ) . '</strong>';

		return (string) apply_filters( 'lpac_checkout_empty_origin_store_msg', $error_msg );
	}

	/**
	 * Copy the errors from a WP_Error into another one, such as WooCommerce's checkout errors.
	 *
	 * @param WP_Error $from Errors to copy.
	 * @param WP_Error $to   Errors to add them to.
	 * @return void
	 */
	public static function addErrorsTo( WP_Error $from, WP_Error $to ): void {
		foreach ( $from->get_error_codes() as $code ) {
			foreach ( $from->get_error_messages( $code ) as $message ) {
				$to->add( $code, $message );
			}
		}
	}

	/**
	 * Whether a chosen pickup rate turns the map and store checks off.
	 *
	 * The `lpac_local_pickup_override_map_validation` filter lets a store require a location for pickup too.
	 *
	 * @param array $filter_args Extra arguments for the public filter.
	 * @return bool
	 */
	private function pickupSkipsValidation( array $filter_args ): bool {
		$skip_for_pickup = apply_filters( 'lpac_local_pickup_override_map_validation', true, ...$filter_args );

		return $skip_for_pickup && PickupDetector::chosenRateIsPickup();
	}
}
