<?php
/**
 * The customer's location details at checkout, read once from wherever the checkout sent them.
 *
 * Author:          Uriahs Victor
 * Created on:      27/11/2026 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.13.0
 * @package Lpac\Models
 */

namespace Lpac\Models;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Lpac\Helpers\Functions;

/**
 * Value object holding the coordinates, map visibility, Places Autocomplete use and selected store.
 *
 * Validation, order saving and shipping session code take this object instead of reading `$_POST`, so the same
 * services can serve the classic checkout and, later, the Checkout block (Store API).
 *
 * @package Lpac\Models
 * @since 1.13.0
 */
final class LocationData {

	/**
	 * Latitude, or null when none was sent.
	 *
	 * @var float|null
	 */
	private ?float $latitude;

	/**
	 * Longitude, or null when none was sent.
	 *
	 * @var float|null
	 */
	private ?float $longitude;

	/**
	 * Whether the map was shown to the customer.
	 *
	 * @var bool
	 */
	private bool $map_shown;

	/**
	 * Whether the customer used Places Autocomplete. Kept as the raw value sent ("1", "0" or "") because it is saved
	 * to the order as is.
	 *
	 * @var string
	 */
	private string $places_autocomplete_used;

	/**
	 * The store location the customer picked, or null when the checkout sent no store field.
	 *
	 * @var string|null
	 */
	private ?string $origin_store_id;

	/**
	 * Create the object. Use the named constructors below.
	 *
	 * @param float|null  $latitude               Latitude.
	 * @param float|null  $longitude              Longitude.
	 * @param bool        $map_shown              Whether the map was shown.
	 * @param string      $places_autocomplete_used Raw Places Autocomplete value.
	 * @param string|null $origin_store_id        Selected store ID.
	 */
	private function __construct( ?float $latitude, ?float $longitude, bool $map_shown, string $places_autocomplete_used, ?string $origin_store_id ) {
		// 0.0 means "not set" everywhere in Kikote (normalize_coordinates() returns it for blank input).
		$this->latitude                 = empty( $latitude ) ? null : $latitude;
		$this->longitude                = empty( $longitude ) ? null : $longitude;
		$this->map_shown                = $map_shown;
		$this->places_autocomplete_used = $places_autocomplete_used;
		$this->origin_store_id          = $origin_store_id;
	}

	/**
	 * Read the classic checkout's Place Order request.
	 *
	 * Each field is read from `$_POST` first and then from `$fields`, because a field may be passed programmatically
	 * instead of posted (for example by our DCash for WooCommerce plugin).
	 *
	 * @param array $fields The checkout fields WooCommerce passes to `woocommerce_after_checkout_validation`.
	 * @return self
	 */
	public static function fromClassicRequest( array $fields = array() ): self {
		$latitude  = self::findFieldValue( 'lpac_latitude', $fields );
		$longitude = self::findFieldValue( 'lpac_longitude', $fields );

		return new self(
			$latitude === null ? null : Functions::normalize_coordinates( $latitude ),
			$longitude === null ? null : Functions::normalize_coordinates( $longitude ),
			! empty( self::findFieldValue( 'lpac_is_map_shown', $fields ) ),
			self::findPlacesAutocompleteValue( $fields ),
			self::findFieldValue( 'lpac_order__origin_store', $fields )
		);
	}

	/**
	 * Read the Places Autocomplete field, keeping "0".
	 *
	 * findFieldValue() treats "0" as empty, but the order stores this field as sent ("1", "0" or ""), and the next
	 * checkout reads "0" back from the last order.
	 *
	 * @param array $fields Checkout fields.
	 * @return string
	 */
	private static function findPlacesAutocompleteValue( array $fields ): string {
		$value = self::findFieldValue( 'lpac_places_autocomplete', $fields );
		if ( $value !== null ) {
			return $value;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verified the checkout nonce before these hooks run.
		$posted = $_POST['lpac_places_autocomplete'] ?? ( $fields['lpac_places_autocomplete'] ?? '' );

		return is_scalar( $posted ) ? sanitize_text_field( wp_unslash( (string) $posted ) ) : '';
	}

	/**
	 * Read the serialized form the classic checkout sends with `update_order_review`.
	 *
	 * Fields with empty values are skipped: in a rare case blank latitude and longitude fields later in the string
	 * overwrote the real ones.
	 *
	 * @param string $post_data URL-encoded checkout form data.
	 * @return self
	 */
	public static function fromCheckoutQueryString( string $post_data ): self {
		$data = array();

		foreach ( explode( '&', $post_data ) as $pair ) {
			$parts = explode( '=', sanitize_text_field( $pair ) );
			if ( empty( $parts[1] ) ) {
				continue;
			}
			$data[ $parts[0] ] = $parts[1];
		}

		$latitude  = Functions::normalize_coordinates( $data['lpac_latitude'] ?? '' );
		$longitude = Functions::normalize_coordinates( $data['lpac_longitude'] ?? '' );

		return new self(
			$latitude,
			$longitude,
			! empty( $data['lpac_is_map_shown'] ),
			(string) ( $data['lpac_places_autocomplete'] ?? '' ),
			isset( $data['lpac_order__origin_store'] ) ? sanitize_text_field( $data['lpac_order__origin_store'] ) : null
		);
	}

	/**
	 * Read the location Kikote stored in the WooCommerce session on the last checkout update.
	 *
	 * @return self
	 */
	public static function fromSession(): self {
		$session     = function_exists( 'WC' ) ? WC()->session : null;
		$coordinates = $session ? (array) $session->get( 'lpac_customer_coordinates' ) : array();
		$store_id    = $session ? $session->get( 'lpac_order__origin_store' ) : null;

		return new self(
			isset( $coordinates['latitude'] ) ? Functions::normalize_coordinates( $coordinates['latitude'] ) : null,
			isset( $coordinates['longitude'] ) ? Functions::normalize_coordinates( $coordinates['longitude'] ) : null,
			// The session doesn't record map visibility or Places use; only the location and store matter here.
			false,
			'',
			is_string( $store_id ) ? $store_id : null
		);
	}

	/**
	 * Return a copy with other coordinates, keeping everything else.
	 *
	 * @param float|null $latitude  Latitude.
	 * @param float|null $longitude Longitude.
	 * @return self
	 */
	public function withCoordinates( ?float $latitude, ?float $longitude ): self {
		return new self( $latitude, $longitude, $this->map_shown, $this->places_autocomplete_used, $this->origin_store_id );
	}

	/**
	 * Latitude, or null when none was sent.
	 *
	 * @return float|null
	 */
	public function getLatitude(): ?float {
		return $this->latitude;
	}

	/**
	 * Longitude, or null when none was sent.
	 *
	 * @return float|null
	 */
	public function getLongitude(): ?float {
		return $this->longitude;
	}

	/**
	 * Whether both coordinates are set.
	 *
	 * @return bool
	 */
	public function hasCoordinates(): bool {
		return $this->latitude !== null && $this->longitude !== null;
	}

	/**
	 * Whether the map was shown to the customer.
	 *
	 * @return bool
	 */
	public function isMapShown(): bool {
		return $this->map_shown;
	}

	/**
	 * Raw Places Autocomplete value sent by the checkout ("1", "0" or "").
	 *
	 * @return string
	 */
	public function getPlacesAutocompleteUsed(): string {
		return $this->places_autocomplete_used;
	}

	/**
	 * Whether the customer used Places Autocomplete.
	 *
	 * @return bool
	 */
	public function placesAutocompleteWasUsed(): bool {
		return ! empty( $this->places_autocomplete_used );
	}

	/**
	 * The store location ID the customer picked, or null when the checkout sent no store field.
	 *
	 * @return string|null
	 */
	public function getOriginStoreId(): ?string {
		return $this->origin_store_id;
	}

	/**
	 * Find a field in `$_POST`, then in `$fields`.
	 *
	 * @param string $field  Field name.
	 * @param array  $fields Checkout fields.
	 * @return string|null Sanitized value, or null when the field is empty in both.
	 */
	private static function findFieldValue( string $field, array $fields ): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- WooCommerce verified the nonce; sanitized below.
		$post_value  = $_POST[ $field ] ?? '';
		$field_value = $fields[ $field ] ?? '';

		// Kikote's fields are single values; anything else (an array sent on purpose) counts as empty.
		$post_value  = is_scalar( $post_value ) ? sanitize_text_field( wp_unslash( (string) $post_value ) ) : '';
		$field_value = is_scalar( $field_value ) ? sanitize_text_field( wp_unslash( (string) $field_value ) ) : '';

		if ( ! empty( $post_value ) ) {
			return $post_value;
		}
		if ( ! empty( $field_value ) ) {
			return $field_value;
		}

		return null;
	}
}
