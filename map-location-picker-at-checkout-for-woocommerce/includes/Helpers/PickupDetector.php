<?php
/**
 * Tells whether a shipping rate is a pickup rate.
 *
 * Author:          Uriahs Victor
 * Created on:      27/11/2026 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.13.0
 * @package Lpac\Helpers
 */

namespace Lpac\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One place for Kikote's pickup checks.
 *
 * Kikote skips map validation, region order limits and similar rules for pickup orders. Before 1.13.0 each of those
 * checks looked for "local_pickup" in the rate ID, which misses the Checkout block's Local Pickup (`pickup_location:N`).
 *
 * @package Lpac\Helpers
 * @since 1.13.0
 */
final class PickupDetector {

	/**
	 * Method ID of the Checkout block's Local Pickup. Its rate IDs are `pickup_location:<location index>`.
	 */
	public const BLOCKS_PICKUP_METHOD_ID = 'pickup_location';

	/**
	 * Whether a rate ID (such as `local_pickup:3` or `pickup_location:0`) is a pickup rate.
	 *
	 * "local_pickup" anywhere in the ID counts, as before 1.13.0, so pickup methods from other plugins that use it in
	 * their IDs (for example `local_pickup_plus`) keep working.
	 *
	 * @param string $rate_id Shipping rate ID.
	 * @return bool
	 */
	public static function isPickupRate( string $rate_id ): bool {
		$is_pickup = strpos( $rate_id, 'local_pickup' ) !== false || self::isBlocksPickupRate( $rate_id );

		/**
		 * Filter whether Kikote treats a shipping rate as pickup.
		 *
		 * @param bool   $is_pickup Whether the rate is a pickup rate.
		 * @param string $rate_id   Shipping rate ID.
		 * @since 1.13.0
		 */
		return (bool) apply_filters( 'kikote_is_pickup_rate', $is_pickup, $rate_id );
	}

	/**
	 * Whether a rate ID belongs to the Checkout block's Local Pickup.
	 *
	 * The number after the colon is a pickup location index, not a shipping method instance ID, so settings that
	 * store instance IDs must not be compared against it.
	 *
	 * @param string $rate_id Shipping rate ID.
	 * @return bool
	 */
	public static function isBlocksPickupRate( string $rate_id ): bool {
		return strtok( $rate_id, ':' ) === self::BLOCKS_PICKUP_METHOD_ID;
	}

	/**
	 * The rate ID the customer chose for the first package, or an empty string.
	 *
	 * @return string
	 */
	public static function getChosenRateId(): string {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return '';
		}

		$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );

		return (string) ( $chosen[0] ?? '' );
	}

	/**
	 * Whether the customer chose a pickup rate.
	 *
	 * @return bool
	 */
	public static function chosenRateIsPickup(): bool {
		$rate_id = self::getChosenRateId();

		return $rate_id !== '' && self::isPickupRate( $rate_id );
	}

	/**
	 * Whether every rate in a list is a pickup rate. An empty list returns false.
	 *
	 * @param string[] $rate_ids Shipping rate IDs.
	 * @return bool
	 */
	public static function allRatesArePickup( array $rate_ids ): bool {
		if ( empty( $rate_ids ) ) {
			return false;
		}

		foreach ( $rate_ids as $rate_id ) {
			if ( ! self::isPickupRate( (string) $rate_id ) ) {
				return false;
			}
		}

		return true;
	}
}
