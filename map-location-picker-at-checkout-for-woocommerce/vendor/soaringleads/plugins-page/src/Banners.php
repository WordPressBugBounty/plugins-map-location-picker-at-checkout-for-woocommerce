<?php
/**
 * Plugin banners.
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
 * URLs of the plugin banners shipped in assets/banners/.
 *
 * Public so a plugin's own screens (e.g. Kikote's "More" settings page) can show the same artwork without keeping
 * their own copies of the images.
 *
 * @since 1.0.0
 */
class Banners {

	/**
	 * URL of a plugin's 772x250 banner, using its right-to-left version on RTL sites when there is one.
	 *
	 * The RTL banners are the mirrored WordPress.org artwork (`banner-772x250-rtl.png`).
	 *
	 * @param string $key The plugin's key in Plugins::all(), e.g. "printus".
	 * @return string An empty string when there's no banner for that key.
	 * @since 1.0.0
	 */
	public static function url( string $key ): string {
		$dir  = Menu::dir() . '/assets/banners/';
		$file = sanitize_key( $key ) . '.png';

		if ( is_rtl() && file_exists( $dir . sanitize_key( $key ) . '-rtl.png' ) ) {
			$file = sanitize_key( $key ) . '-rtl.png';
		}

		if ( ! file_exists( $dir . $file ) ) {
			return '';
		}

		return Menu::url() . '/assets/banners/' . $file;
	}
}
