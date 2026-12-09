<?php
/**
 * Checkout validation related methods.
 *
 * Author:          Uriahs Victor
 * Created on:      15/11/2022 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.6.10
 * @package Controllers
 * @subpackage Controllers/CheckoutPage
 */
namespace Lpac\Controllers\CheckoutPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Lpac\Models\LocationData;

/**
 * Class responsible for checkout page validation.
 *
 * Since 1.13.0 the rules live in CheckoutValidator; these methods read the classic checkout's request and add the
 * errors to WooCommerce's `woocommerce_after_checkout_validation` errors.
 *
 * @package Lpac\Controllers\CheckoutPage
 * @since 1.0.0
 */
class Validate {

	/**
	 * The checkout rules.
	 *
	 * @var CheckoutValidator
	 */
	private $validator;

	/**
	 * Class constructor.
	 *
	 * @since 1.13.0
	 */
	public function __construct() {
		$this->validator = new CheckoutValidator();
	}

	/**
	 * Check if the latitude or longitude inputs are filled in.
	 *
	 * @since    1.1.0
	 * @param array  $fields The fields array.
	 * @param object $errors The errors object.
	 *
	 * @return void
	 */
	public function validate_location_fields( $fields, $errors ): void {

		if ( ! is_array( $fields ) || ! $errors instanceof \WP_Error ) {
			return;
		}

		$result = $this->validator->validateLocation( LocationData::fromClassicRequest( $fields ), array( $fields, $errors ) );
		CheckoutValidator::addErrorsTo( $result, $errors );
	}

	/**
	 * Check if places autocomplete feature was used at any point during checkout.
	 *
	 * @since    1.6.13
	 * @param array  $fields The fields array.
	 * @param object $errors The errors object.
	 *
	 * @return void
	 */
	public function validate_places_autocomplete( array $fields, object $errors ): void {

		if ( ! $errors instanceof \WP_Error ) {
			return;
		}

		$result = $this->validator->validatePlacesAutocomplete( LocationData::fromClassicRequest( $fields ), $this->getChosenRateIds( $fields ) );
		CheckoutValidator::addErrorsTo( $result, $errors );
	}

	/**
	 * Check if the origin store dropdown has a selected value for Store location selector feature in Shipping Locations settings.
	 *
	 * @since    1.6.0
	 * @param array  $fields The fields array.
	 * @param object $errors The errors object.
	 *
	 * @return void
	 */
	public function validateStoreLocationSelectorDropdown( array $fields, object $errors ): void {

		if ( ! $errors instanceof \WP_Error ) {
			return;
		}

		$result = $this->validator->validateStoreSelector( LocationData::fromClassicRequest( $fields ), array( $fields, $errors ) );
		CheckoutValidator::addErrorsTo( $result, $errors );
	}

	/**
	 * The shipping rate IDs posted with the classic checkout, one per package.
	 *
	 * Read from `$_POST` first, then from `$fields`, like Kikote's own fields.
	 *
	 * @param array $fields The checkout fields.
	 * @return string[]
	 * @since 1.13.0
	 */
	private function getChosenRateIds( array $fields ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- WooCommerce verified the nonce; unslashed and sanitized below.
		$rates = $_POST['shipping_method'] ?? ( $fields['shipping_method'] ?? array() );

		if ( ! is_array( $rates ) ) {
			return array();
		}

		$rates = array_filter( wp_unslash( $rates ), 'is_scalar' );

		return array_values( array_map( 'sanitize_text_field', array_map( 'strval', $rates ) ) );
	}
}
