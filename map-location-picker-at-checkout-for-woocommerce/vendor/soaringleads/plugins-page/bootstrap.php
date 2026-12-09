<?php
/**
 * Registers this copy of the SoaringLeads plugins page and loads the newest copy on the site.
 *
 * Every SoaringLeads plugin ships the package, so a site can have several copies at different versions. Composer
 * loads this file for each of them (autoload "files"). Each copy only registers its version and folder here; once
 * all plugins are loaded, the newest copy's classes are loaded and the others are ignored, the way WooCommerce's
 * Action Scheduler handles shared copies. The classes are never autoloaded, so an older copy can't load first.
 *
 * Keep the two functions below unchanged between releases: whichever copy loads first defines them for all the
 * others. Bump the version on the last line with every release.
 *
 * @link    https://soaringleads.com
 * @since   1.0.0
 * @package SoaringLeads\PluginsPage
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

if ( ! function_exists( 'soaringleads_plugins_page_register' ) ) {

	/**
	 * Register one copy of the package.
	 *
	 * @param string $version The copy's version, e.g. "1.0.0".
	 * @param string $dir     The copy's folder.
	 * @return void
	 * @since 1.0.0
	 */
	function soaringleads_plugins_page_register( string $version, string $dir ): void {
		$GLOBALS['soaringleads_plugins_page_copies'][ $version ] = $dir;
	}

	/**
	 * Load the newest registered copy, in wp-admin only (the page and banners are admin-only).
	 *
	 * @return void
	 * @since 1.0.0
	 */
	function soaringleads_plugins_page_load(): void {
		$copies = $GLOBALS['soaringleads_plugins_page_copies'] ?? array();

		if ( ! is_admin() || empty( $copies ) || class_exists( 'SoaringLeads\PluginsPage\Menu', false ) ) {
			return;
		}

		uksort( $copies, 'version_compare' );
		$dir = end( $copies );

		require_once $dir . '/src/Menu.php';
		require_once $dir . '/src/Plugins.php';
		require_once $dir . '/src/Banners.php';
		require_once $dir . '/src/Page.php';

		\SoaringLeads\PluginsPage\Menu::init( $dir );
	}

	// Priority 0 of plugins_loaded: every plugin's file, and so every copy's registration, has run by then.
	add_action( 'plugins_loaded', 'soaringleads_plugins_page_load', 0 );
}

soaringleads_plugins_page_register( '1.1.1', __DIR__ );
