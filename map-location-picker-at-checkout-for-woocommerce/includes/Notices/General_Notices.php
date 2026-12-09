<?php
/**
 * Holds general notices for user.
 *
 * Author:          Uriahs Victor
 * Created on:      11/05/2022 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.5.4
 * @package Lpac/Notices
 */

namespace Lpac\Notices;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * General Notices Class.
 */
class General_Notices extends Notice {

	/**
	 * Class constructor
	 *
	 * @return void
	 */
	public function __construct() {
		$this->create_translators_needed_notice();
		$this->create_dps_released_notice();
		$this->createEcommerceCommunityNotice();
		$this->createPrintusReleaseNotice();
		$this->createShippingRefactoredNotice();
		$this->createWCBlocksIncompatibilityNotice();
		$this->createDistanceMatrixDeprecatedNotice();
		$this->createOriginStoresMissingCoordinatesNotice();
	}

	/**
	 * Create notice requesting translation help.
	 *
	 * @return void
	 */
	private function create_translators_needed_notice() {

		$days_since_installed = $this->get_days_since_installed();

		// Show notice after 70 days
		if ( $days_since_installed < 70 ) {
			return;
		}

		// Show this notice only if the review notice has been dismissed
		if ( ! in_array( 'leave_review_notice_1', $this->get_dismissed_notices() ) ) {
			return;
		}

		$content = array(
			'title' => esc_html__( 'We Need Your Help', 'map-location-picker-at-checkout-for-woocommerce' ) . ' 🙏',
			'body'  => esc_html__( 'Do you speak a language beside English? If so, then please help translate Kikote to your native language; this will help other users who know your native language, but speak little to no English, better navigate and set up the plugin. Plus, you will get a cool "Translation Contributor" badge on your WordPress.org profile', 'map-location-picker-at-checkout-for-woocommerce' ) . ' 🚀',
			'cta'   => esc_html__( 'I can help', 'map-location-picker-at-checkout-for-woocommerce' ),
			'link'  => esc_attr( 'https://translate.wordpress.org/projects/wp-plugins/map-location-picker-at-checkout-for-woocommerce/' ),
		);

		$this->create_notice_markup( 'help_translate_lpac', $content );
	}

	/**
	 * Create a notice letting users know about our latest plugin.
	 *
	 * since 1.6.13
	 */
	private function create_dps_released_notice() {

		$days_since_installed = $this->get_days_since_installed();

		// Show notice after 24 days
		if ( $days_since_installed < 24 ) {
			return;
		}

		$content = array(
			'title' => esc_html__( 'Say hello to Chwazi - Delivery & Pickup Scheduling for WooCommerce!', 'map-location-picker-at-checkout-for-woocommerce' ) . ' 🚀',
			'body'  => esc_html__( 'Hey! We have a new plugin that helps you further optimize your store — by letting customers select the date and time they\'d like their Delivery or Pickup order. Give it a shot and let me know how it can be improved to better serve you!', 'map-location-picker-at-checkout-for-woocommerce' ),
			'link'  => esc_attr( 'https://chwazidatetime.com/' ),
		);

		$this->create_notice_markup( 'dps_released', $content );
	}

	/**
	 * Create notice informing uses of discord server.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function createEcommerceCommunityNotice() {

		$days_since_installed = $this->get_days_since_installed();

		// Show notice after 14 days
		if ( $days_since_installed < 14 ) {
			return;
		}

		$content = array(
			'title' => esc_html__( 'Join our E-Commerce Support Community', 'map-location-picker-at-checkout-for-woocommerce' ) . ' 🚀',
			'body'  => sprintf( esc_html__( 'Meet and chat with store owners just like yourself from around the world. Discuss on ways to help grow sales, plugin recommendations, tips and tricks and more. %1$1sGrow your store today.%2$2s', 'map-location-picker-at-checkout-for-woocommerce' ), '<strong>', '</strong>' ),
			'cta'   => esc_html__( 'Learn more', 'map-location-picker-at-checkout-for-woocommerce' ),
			'link'  => esc_attr( 'https://lpacwp.com/e-commerce-support-community/?utm_source=plugin-notice&utm_medium=wp-dashboard&utm_campaign=ecom-community' ),
		);

		$this->create_notice_markup( 'fb_group', $content );
	}

	/**
	 * Create Printus released notice.
	 *
	 * @return void
	 */
	private function createPrintusReleaseNotice() {

		$days_since_installed = $this->get_days_since_installed();

		// Show notice after 2 days
		if ( $days_since_installed < 2 ) {
			return;
		}

		$content = array(
			'title' => esc_html__( '[NEW] Printus - Cloud Printing Plugin for WooCommerce', 'map-location-picker-at-checkout-for-woocommerce' ) . ' 🚀',
			'body'  => sprintf( esc_html__( 'Print WooCommerce receipts, invoices or package labels to ANY printer as soon as a new order comes in.', 'map-location-picker-at-checkout-for-woocommerce' ), '📈', '<strong>', '</strong>', '%' ),
			'link'  => esc_attr( 'https://printus.cloud/?utm_source=banner&utm_medium=kikotenotice&utm_campaign=cross-sell' ),
		);

		$this->create_notice_markup( 'printus_launch_notice', $content );
	}

	/**
	 * Create Refactor notice for v1.8.0.
	 *
	 * @return void
	 */
	private function createShippingRefactoredNotice() {

		$installed_at = $this->get_installed_at_version();

		// Only show notice to older users.
		if ( version_compare( $installed_at, '1.8.0', '>=' ) ) {
			return;
		}

		// Only show notice for premium installs
		if ( ! LPAC_IS_PREMIUM_VERSION ) {
			return;
		}

		$content = array(
			'title' => esc_html__( '[NOTE] Kikote - Location Picker at Checkout for WooCommerce', 'map-location-picker-at-checkout-for-woocommerce' ),
			'body'  => sprintf( esc_html__( 'This update comes with major refactoring changes to the Kikote shipping workflows. If you\'re making use of Cost By: Region, Distance, or Store Location, then please double check that your shipping is working as expected. If you have any issues then please submit a support request.', 'map-location-picker-at-checkout-for-woocommerce' ), '📈', '<strong>', '</strong>', '%' ),
			'link'  => esc_attr( 'https://lpacwp.com/contact' ),
			'cta'   => esc_html__( 'Get Support', 'map-location-picker-at-checkout-for-woocommerce' ),
		);

		$this->create_notice_markup( 'v180_refactor_notice', $content );
	}

	/**
	 * Add notice informing users about WooCommerce Blocks Checkout incompatibility.
	 *
	 * @return void
	 * @since 1.9.1
	 */
	private function createWCBlocksIncompatibilityNotice(): void {

		$page_id = wc_get_page_id( 'checkout' );

		if ( has_block( 'woocommerce/checkout', $page_id ) === false ) {
			return;
		}

		$content = array(
			'title' => __( 'Kikote - Blocks Checkout Support Is On The Way', 'map-location-picker-at-checkout-for-woocommerce' ),
			'body'  => sprintf(
				/* translators: 1: opening link tag to the support page, 2: closing link tag. */
				__( 'Hey! It looks like your store is using the WooCommerce Blocks Checkout. We are working on bringing Kikote to the Blocks Checkout, but for now the plugin only works with the classic checkout, so you will need to switch to it to use Kikote\'s features. Want to know where we are with Blocks support? %1$sOpen a support ticket%2$s and we will give you the latest update.', 'map-location-picker-at-checkout-for-woocommerce' ),
				'<a href="' . esc_url( 'https://lpacwp.com/contact' ) . '" target="_blank" rel="noopener noreferrer">',
				'</a>'
			),
			'cta'   => __( 'Show me how', 'map-location-picker-at-checkout-for-woocommerce' ),
			'link'  => 'https://lpacwp.com/docs/switching-to-classic-checkout/',
		);

		$this->create_notice_markup( 'wc_blocks_incompatible', $content );
	}

	/**
	 * Warn store owners who still calculate shipping with Google's Distance Matrix API.
	 *
	 * Google has deprecated the Distance Matrix API in favour of the Routes API, so stores
	 * that use the Cost by Distance feature need to switch before it stops working.
	 * The notice is hidden once the "Use Routes API" option is on and a Routes API key is saved.
	 *
	 * @return void
	 * @since 1.11.5
	 */
	private function createDistanceMatrixDeprecatedNotice(): void {

		// Cost by Distance (and the Shipping_Settings model) only exist in the PRO build.
		if ( ! LPAC_IS_PREMIUM_VERSION || ! class_exists( \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::class ) ) {
			return;
		}

		// Only stores using the Cost by Distance feature make Distance Matrix API requests.
		if ( ! \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::costByDistanceEnabled() ) {
			return;
		}

		// Already switched over: Routes API is turned on and has a key to use.
		$routes_api_key = trim( \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::getRoutesApiKey() );
		if ( \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::useRoutesApi() && $routes_api_key !== '' ) {
			return;
		}

		$content = array(
			'title' => __( 'Kikote - Google Distance Matrix API Deprecated', 'map-location-picker-at-checkout-for-woocommerce' ),
			'body'  => __( 'Google has deprecated the Distance Matrix API which Kikote uses to calculate your Cost by Distance shipping. It will stop working in the future, so please switch to the new Routes API by turning on the "Use Routes API" option and adding a Routes API key in the Kikote shipping settings.', 'map-location-picker-at-checkout-for-woocommerce' ),
			'cta'   => __( 'Show me how', 'map-location-picker-at-checkout-for-woocommerce' ),
			'link'  => 'https://lpacwp.com/docs/how-to-get-a-google-routes-api-key-for-kikote/',
		);

		$this->create_notice_markup( 'distance_matrix_api_deprecated', $content );
	}

	/**
	 * Warn when stores the customer can pick as the Cost by Distance origin have no coordinates.
	 *
	 * With "Use Store Selector as Origin" on, Cost by Distance measures from the store picked at checkout.
	 * A store without coordinates gives no distance, so customers who pick it pay only the shipping
	 * method's base price, and the only sign is an entry in the WooCommerce log. "Origin Coordinates"
	 * can't help here: it is required only while the store selector is not the origin.
	 *
	 * The notice ID includes the affected store IDs, so a dismissed notice comes back when another
	 * store loses or is added without coordinates.
	 *
	 * @return void
	 * @since 1.13.0
	 */
	private function createOriginStoresMissingCoordinatesNotice(): void {

		// Cost by Distance and the store-as-origin option only exist in the PRO build.
		if ( ! LPAC_IS_PREMIUM_VERSION || ! class_exists( \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::class ) ) {
			return;
		}

		if ( ! \Lpac\Pro\Models\Plugin_Settings\Shipping_Settings::costByDistanceEnabled() ) {
			return;
		}

		// Same condition CostByDistance uses before taking the origin from the picked store.
		if ( ! \Lpac\Models\Plugin_Settings\Store_Locations::showStoreSelectorInCheckoutEnabled() || ! \Lpac\Pro\Models\Plugin_Settings\StoreLocations::originFromStoreSelectorEnabled() ) {
			return;
		}

		// Read the option directly: a corrupted (non-array) value would make Store_Locations::getStoreLocations() throw.
		$store_locations = get_option( 'lpac_store_locations', array() );
		if ( ! is_array( $store_locations ) ) {
			return;
		}

		$store_names = array();
		$store_ids   = array();
		foreach ( $store_locations as $store_location ) {
			if ( ! is_array( $store_location ) || trim( (string) ( $store_location['store_cords_text'] ?? '' ) ) !== '' ) {
				continue;
			}
			$store_names[] = (string) ( $store_location['store_name_text'] ?? '' );
			$store_ids[]   = (string) ( $store_location['store_location_id'] ?? '' );
		}

		if ( empty( $store_names ) ) {
			return;
		}

		$store_locations_url = admin_url( 'admin.php?page=wc-settings&tab=lpac_settings&section=store_locations' );

		$content = array(
			'title' => __( 'Kikote - Store Locations Missing Coordinates', 'map-location-picker-at-checkout-for-woocommerce' ),
			'body'  => sprintf(
				/* translators: 1: comma separated store names, 2: opening link tag to the Store Locations settings, 3: closing link tag. */
				__( 'Cost by Distance uses the store your customer picks at checkout as the starting point, but these stores have no coordinates: %1$s. Customers who pick them are only charged the shipping method\'s base price. %2$sAdd their coordinates in Store Locations%3$s.', 'map-location-picker-at-checkout-for-woocommerce' ),
				'<strong>' . esc_html( implode( ', ', $store_names ) ) . '</strong>',
				'<a href="' . esc_url( $store_locations_url ) . '">',
				'</a>'
			),
		);

		$this->create_notice_markup( 'origin_stores_missing_cords_' . md5( implode( ',', $store_ids ) ), $content );
	}
}
