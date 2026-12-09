<?php
/**
 * Load Notices to admin notices hook.
 *
 * Author:          Uriahs Victor
 * Created on:      08/01/2022 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.4.0
 * @package Notices
 */

namespace Lpac\Notices;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * The Loader class.
 */
class Loader {

	/**
	 * Load our notices.
	 *
	 * @since 1.4.3
	 * @return void
	 */
	public function load_notices() {
		// Admins only. Checking the capability instead of user ID 1, since the site
		// owner's account often isn't the first user.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		( new Upsells_Notices() );
		( new Review_Notices() );
		( new General_Notices() );
	}
}
