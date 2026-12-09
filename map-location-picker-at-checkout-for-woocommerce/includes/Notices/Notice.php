<?php
/**
 * Class responsible for creating notices markup.
 *
 * Author:          Uriahs Victor
 * Created on:      08/01/2022 (d/m/y)
 *
 * @link    https://uriahsvictor.com
 * @since   1.4.3
 * @package Notices
 */
namespace Lpac\Notices;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Class Notice.
 */
class Notice {

	use \Lpac\Traits\Plugin_Info;

	/**
	 * Get the current user id
	 *
	 * @return int
	 */
	protected function get_user_id() {
		return get_current_user_id();
	}

	/**
	 * Get the notice ids that have been dismissed by user.
	 *
	 * @return mixed
	 */
	protected function get_dismissed_notices() {
		return get_user_meta( $this->get_user_id(), 'lpac_dismissed_notices', true ) ?: array();
	}

	/**
	 * Create the dismiss URL for a notice.
	 *
	 * @param string $notice_id The ID of the particular notice.
	 * @return string
	 */
	protected function create_dismiss_url( string $notice_id ) {

		if ( ! function_exists( 'wp_create_nonce' ) ) {
			require_once ABSPATH . 'wp-includes/pluggable.php';
		}
		$nonce = wp_create_nonce( 'lpac_notice_nonce_value' );

		return admin_url( 'admin-ajax.php?action=lpac_dismiss_notice&lpac_notice_id=' . $notice_id . '&lpac_notice_nonce=' . $nonce );
	}

	/**
	 * Print the markup for a notice.
	 *
	 * Uses WordPress's own `notice notice-info` classes, so the notice matches the
	 * rest of wp-admin and WordPress places it under the page heading like any
	 * other notice. The calm info style and the plain secondary button keep it from
	 * competing with the page it sits on (WordPress.org guideline 11 asks for
	 * upsells and review requests to stay non-intrusive). Every SoaringLeads
	 * plugin uses this same layout and assets/admin/css/notices.css.
	 *
	 * @param string $notice_id The ID of the particular notice.
	 * @param array  $content {
	 *     The content to add to the notice.
	 *
	 *     @type string $title Short heading.
	 *     @type string $body  The message. Basic HTML such as links is allowed.
	 *     @type string $cta   Text of the call to action button. Defaults to "Learn more".
	 *     @type string $link  Where the call to action goes. No button when empty.
	 * }
	 * @return void
	 */
	protected function create_notice_markup( string $notice_id, array $content ): void {

		// Only show the Notice to Admins
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$dismissed_notices = $this->get_dismissed_notices();

		// Bail if this notice has been dismissed
		if ( is_array( $dismissed_notices ) && in_array( $notice_id, $dismissed_notices, true ) ) {
			return;
		}

		$title           = $content['title'] ?? '';
		$body            = $content['body'] ?? '';
		$cta_text        = ucwords( $content['cta'] ?? __( 'Learn more', 'map-location-picker-at-checkout-for-woocommerce' ) );
		$learn_more_link = $content['link'] ?? '';

		$dismiss_url  = $this->create_dismiss_url( $notice_id );
		$dismiss_text = __( 'Dismiss', 'map-location-picker-at-checkout-for-woocommerce' );

		// The plugin icon is decorative (the title says whose notice it is), hence the empty alt.
		$logo_url = LPAC_PLUGIN_ASSETS_PATH_URL . 'img/logo.png';
		?>
		<div class="notice notice-info lpac-admin-notice" data-notice-id="<?php echo esc_attr( $notice_id ); ?>">
			<img class="lpac-notice-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="" width="40" height="40">
			<div class="lpac-notice-content">
				<p class="lpac-notice-title"><strong><?php echo esc_html( $title ); ?></strong></p>
				<p class="lpac-notice-body"><?php echo wp_kses_post( $body ); ?></p>
				<p class="lpac-notice-actions">
					<?php if ( ! empty( $learn_more_link ) ) : ?>
						<a class="button" href="<?php echo esc_url( $learn_more_link ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html( $cta_text ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'map-location-picker-at-checkout-for-woocommerce' ); ?></span>
						</a>
					<?php endif; ?>
					<a class="lpac-notice-dismiss" href="<?php echo esc_url( $dismiss_url ); ?>"><?php echo esc_html( $dismiss_text ); ?></a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Get the ID of a notice from the URL.
	 *
	 * @return mixed
	 */
	protected function get_notice_id() {

		$notice_id = $_REQUEST['lpac_notice_id'] ?? '';

		if ( empty( $notice_id ) ) {
			return;
		}

		return $notice_id;
	}

	/**
	 * Dismiss a notice so it doesn't show again.
	 *
	 * @return void
	 */
	public function dismiss_notice() {

		if ( ! wp_verify_nonce( $_REQUEST['lpac_notice_nonce'], 'lpac_notice_nonce_value' ) ) {
			exit( 'Failed to verify nonce. Please try going back and refreshing the page to try again.' );
		}

		$notice_id = $this->get_notice_id();

		if ( ! empty( $notice_id ) ) {

			$dismissed_notices = $this->get_dismissed_notices();

			if ( empty( $dismissed_notices ) ) {
				$dismissed_notices = array();
			}

			// Add our new notice ID to the currently dismissed ones.
			array_push( $dismissed_notices, $notice_id );

			$dismissed_notices = array_unique( $dismissed_notices );

			update_user_meta( $this->get_user_id(), 'lpac_dismissed_notices', $dismissed_notices );

			wp_redirect( $_SERVER['HTTP_REFERER'] );
			exit;

		}

		return;
	}
}
