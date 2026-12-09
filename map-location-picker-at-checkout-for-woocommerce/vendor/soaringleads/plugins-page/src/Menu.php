<?php
/**
 * The shared "SoaringLeads" admin menu.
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
 * Adds the top-level "SoaringLeads" menu that every SoaringLeads plugin puts its own page under.
 *
 * The slug `sl-plugins-menu` never changes: each plugin adds its submenu under it, and releases from before this
 * package create the same menu themselves when it doesn't exist yet. This runs at priority 9, before their priority
 * 10, so once any plugin ships the package the menu and its page come from here.
 *
 * @since 1.0.0
 */
class Menu {

	/**
	 * The menu slug shared by all SoaringLeads plugins.
	 */
	public const SLUG = 'sl-plugins-menu';

	/**
	 * Who can see the menu.
	 */
	public const CAPABILITY = 'manage_options';

	/**
	 * Text domain of the page's strings.
	 */
	public const TEXT_DOMAIN = 'soaringleads-plugins-page';

	/**
	 * Folder of the copy of the package that was loaded, without a trailing slash.
	 *
	 * @var string
	 */
	private static string $dir = '';

	/**
	 * Hook the menu. Called once, by bootstrap.php, for the newest copy of the package on the site.
	 *
	 * @param string $dir Folder of that copy.
	 * @return void
	 * @since 1.0.0
	 */
	public static function init( string $dir ): void {
		self::$dir = untrailingslashit( $dir );

		add_action( 'init', array( self::class, 'loadTextDomain' ) );
		add_action( 'admin_menu', array( self::class, 'createRootMenu' ), 9 );
	}

	/**
	 * Folder of the loaded copy of the package.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function dir(): string {
		return self::$dir;
	}

	/**
	 * URL of the loaded copy of the package, for its images.
	 *
	 * The URL comes from plugins_url() and the file's path, so it's right wherever Composer installed the package
	 * (vendor/ or vendor-prefixed/ of any plugin).
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public static function url(): string {
		return untrailingslashit( plugins_url( '', self::$dir . '/bootstrap.php' ) );
	}

	/**
	 * Load the page's translations from languages/, when there are any for the site's language.
	 *
	 * The strings use the package's own text domain, which translate.wordpress.org doesn't know about, so the
	 * translations are shipped in the package (see README.md).
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function loadTextDomain(): void {
		$locale = determine_locale();
		load_textdomain( self::TEXT_DOMAIN, self::$dir . '/languages/' . self::TEXT_DOMAIN . '-' . $locale . '.mo', $locale );
	}

	/**
	 * Add the "SoaringLeads" menu, unless something already did.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function createRootMenu(): void {
		// menu_page_url() returns an empty string when no menu with this slug exists yet.
		if ( menu_page_url( self::SLUG, false ) !== '' ) {
			return;
		}

		add_menu_page(
			__( 'SoaringLeads Plugins', 'soaringleads-plugins-page' ),
			'SoaringLeads', // Brand name, not translated.
			self::CAPABILITY,
			self::SLUG,
			array( self::class, 'renderPage' ),
			self::icon(),
			'57.10' // Just below WooCommerce's Marketing menu.
		);
	}

	/**
	 * Output the menu's landing page.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function renderPage(): void {
		( new Page() )->render();
	}

	/**
	 * The menu icon as a base64 data URI.
	 *
	 * WordPress only recolors an SVG menu icon to match the admin color scheme when it is given as a
	 * `data:image/svg+xml;base64,` URI. It is a local file shipped in the package, never remote content.
	 *
	 * @return string The data URI, or a dashicon if the file can't be read.
	 * @since 1.0.0
	 */
	private static function icon(): string {
		$svg = file_get_contents( self::$dir . '/assets/menu-icon.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file shipped with the package.

		if ( $svg === false ) {
			return 'dashicons-admin-generic';
		}

		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- WordPress needs a base64 data URI to recolor SVG menu icons.
	}
}
