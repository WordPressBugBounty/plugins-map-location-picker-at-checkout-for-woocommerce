<?php
/**
 * The SoaringLeads plugins and what the page says about them.
 *
 * @link    https://soaringleads.com
 * @since   1.0.0
 * @package SoaringLeads\PluginsPage
 */

namespace SoaringLeads\PluginsPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The list of SoaringLeads plugins shown on the page.
 *
 * To add a plugin: add an entry here and its banners (`assets/banners/<key>.png` and `<key>-rtl.png`, 772x250, from
 * the plugin's `.wordpress-org/` folder), then release a new version of the package.
 *
 * @since 1.0.0
 */
class Plugins {

	/**
	 * The SoaringLeads plugins and what each card says about them.
	 *
	 * `key` names the banner files. `file` is the main plugin file's name, used to find the plugin whatever its folder
	 * is called (the PRO zip and development copies use other folder names than WordPress.org). `slug` is the
	 * WordPress.org slug, for the install link. `fs` is the plugin's Freemius function, used to tell the free and PRO
	 * versions apart; empty when the plugin has no PRO version. `settings` is relative to wp-admin/.
	 *
	 * @return array<int, array{key: string, name: string, file: string, slug: string, fs: string, url: string, settings: string, tagline: string, free: string[], extras: array<int, array{label: string, text: string, url?: string}>}>
	 * @since 1.0.0
	 */
	public static function all(): array {
		$pro   = __( 'PRO', 'soaringleads-plugins-page' );
		$addon = __( 'Add-on', 'soaringleads-plugins-page' );

		return array(
			array(
				'key'      => 'kikote',
				'name'     => 'Kikote',
				'file'     => 'lpac.php',
				'slug'     => 'map-location-picker-at-checkout-for-woocommerce',
				'fs'       => 'lpac_fs',
				'url'      => 'https://lpacwp.com/',
				'settings' => 'admin.php?page=wc-settings&tab=lpac_settings',
				'tagline'  => __( 'Know exactly where every order goes', 'soaringleads-plugins-page' ),
				'free'     => array(
					__( 'Checkout map and address autofill', 'soaringleads-plugins-page' ),
					__( 'Store selector and pickup', 'soaringleads-plugins-page' ),
				),
				'extras'   => array(
					array(
						'label' => $pro,
						'text'  => __( 'Shipping cost by region or distance, saved addresses', 'soaringleads-plugins-page' ),
					),
				),
			),
			array(
				'key'      => 'chwazi',
				'name'     => 'Chwazi',
				'file'     => 'delivery-and-pickup-scheduling.php',
				'slug'     => 'delivery-and-pickup-scheduling-for-woocommerce',
				'fs'       => 'dps_fs',
				'url'      => 'https://chwazidatetime.com/',
				'settings' => 'admin.php?page=lpac-dps-menu',
				'tagline'  => __( 'Delivery and pickup scheduling', 'soaringleads-plugins-page' ),
				'free'     => array(
					__( 'Delivery or pickup, date and time slots', 'soaringleads-plugins-page' ),
					__( 'Order reminders and time slot fees', 'soaringleads-plugins-page' ),
				),
				'extras'   => array(
					array(
						'label' => $pro,
						'text'  => __( 'Capacity limits, off days, conditional products', 'soaringleads-plugins-page' ),
					),
					array(
						'label' => $addon,
						'text'  => __( 'Google Calendar: scheduled orders in your calendar', 'soaringleads-plugins-page' ),
						'url'   => 'https://chwazidatetime.com/google-calendar-add-on/',
					),
				),
			),
			array(
				'key'      => 'printus',
				'name'     => 'Printus',
				'file'     => 'printus-cloud-printing-for-woocommerce.php',
				'slug'     => 'printus-cloud-printing-for-woocommerce',
				'fs'       => '',
				'url'      => 'https://printus.cloud/',
				'settings' => 'admin.php?page=printus-config-settings',
				'tagline'  => __( 'Print every order the moment it arrives', 'soaringleads-plugins-page' ),
				'free'     => array(
					__( 'Receipts, invoices and packing slips', 'soaringleads-plugins-page' ),
					__( 'Any printer, automatic or on demand', 'soaringleads-plugins-page' ),
				),
				'extras'   => array(
					array(
						'label' => $addon,
						'text'  => __( 'Smart Print Timing', 'soaringleads-plugins-page' ),
						'url'   => 'https://printus.cloud/add-ons/smart-print-timing/',
					),
				),
			),
			array(
				'key'      => 'noukontan',
				'name'     => 'Noukontan',
				'file'     => 'noukontan.php',
				'slug'     => 'kiosk-mode-for-woocommerce',
				'fs'       => '',
				'url'      => 'https://noukontan.com/',
				'settings' => 'admin.php?page=noukontan-settings',
				'tagline'  => __( 'Turn any tablet into an ordering kiosk', 'soaringleads-plugins-page' ),
				'free'     => array(
					__( 'Unlimited kiosks, installable as an app', 'soaringleads-plugins-page' ),
					__( 'Orders screen and your own branding', 'soaringleads-plugins-page' ),
				),
				'extras'   => array(),
			),
		);
	}
}
