<?php
/**
 * Backup reminder on the Plugins page for major and minor updates.
 *
 * Author:          Uriahs Victor
 * Created on:      19/11/2026 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.11.5
 * @package Lpac
 */

namespace Lpac\Views\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PluginUpdateNotice.
 *
 * Adds a red "back up your website" note to Kikote's "There is a new version available" row on the Plugins page when
 * the update is a major or minor release (e.g. 1.11.x to 1.12.0 or 2.0.0), not for patch releases (1.11.4 to 1.11.5).
 *
 * The row comes from WordPress (`in_plugin_update_message-{basename}`) for both WordPress.org and Freemius (PRO) updates.
 * Freemius buffers the row and rewrites it around its `<div>`, so the note stays inside WordPress's paragraph, as
 * inline elements. It doesn't show on Dashboard > Updates or for automatic updates.
 *
 * @package Lpac\Views\Admin
 * @since 1.11.5
 */
class PluginUpdateNotice {

	/**
	 * Output the backup note when the available update is a major or minor release.
	 *
	 * @param array  $plugin_data The plugin's header data.
	 * @param object $response The update data, with `new_version`.
	 * @return void
	 * @since 1.11.5
	 */
	public function render( $plugin_data, $response ): void {

		$new_version = is_object( $response ) && isset( $response->new_version ) ? (string) $response->new_version : '';

		if ( ! self::isMajorOrMinorUpdate( LPAC_VERSION, $new_version ) ) {
			return;
		}

		printf(
			'<br /><span class="kikote-update-backup-notice" style="display:inline-block;margin-top:8px;padding:6px 10px;border-left:4px solid #d63638;background:#fcf0f1;color:#8a2424;"><strong>%1$s</strong> %2$s</span>',
			esc_html__( 'Heads up! This update brings new features or bigger changes.', 'map-location-picker-at-checkout-for-woocommerce' ),
			sprintf(
				/* translators: %s: link to the WP STAGING plugin on WordPress.org */
				esc_html__( 'Please back up your website before updating. If any issues arise, please revert to the previous version. It\'s recommended that you test the update on a staging site first. You can use a free plugin like %s to create one.', 'map-location-picker-at-checkout-for-woocommerce' ),
				'<a href="' . esc_url( 'https://wordpress.org/plugins/wp-staging/' ) . '" target="_blank" rel="noopener noreferrer">WP STAGING</a>'
			)
		);
	}

	/**
	 * Check whether going from one version to another raises the major or minor number (semantic versioning).
	 *
	 * @param string $current_version The installed version, e.g. 1.11.5.
	 * @param string $new_version The available version, e.g. 1.12.0.
	 * @return bool
	 * @since 1.11.5
	 */
	public static function isMajorOrMinorUpdate( string $current_version, string $new_version ): bool {

		if ( $new_version === '' || ! version_compare( $new_version, $current_version, '>' ) ) {
			return false;
		}

		// Compare only the first two parts; a missing minor part counts as 0.
		$current = array_map( 'intval', array_pad( explode( '.', $current_version ), 2, '0' ) );
		$new     = array_map( 'intval', array_pad( explode( '.', $new_version ), 2, '0' ) );

		return $new[0] > $current[0] || ( $new[0] === $current[0] && $new[1] > $current[1] );
	}
}
