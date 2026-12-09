<?php
/**
 * The "SoaringLeads" plugins page.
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
 * Renders the landing page of the shared "SoaringLeads" admin menu (`sl-plugins-menu`).
 *
 * Kikote, Chwazi, Printus and Noukontan all ship this package; only the newest copy on the site is loaded
 * (see bootstrap.php), so the page looks the same whichever plugins are active.
 *
 * Each card shows whether the plugin is on the site and offers the next step: install it (WordPress's own
 * installer), activate it, upgrade to PRO (Freemius) or open its settings. The page only shows when an admin opens
 * the SoaringLeads menu, never on other screens, which keeps it within WordPress.org's rules on upsells.
 *
 * @since 1.0.0
 */
class Page {

	/**
	 * Query string added to every link to our websites, so visits from this page can be told apart.
	 */
	private const UTM = '?utm_source=wpadmin&utm_medium=sl-plugins-page&utm_campaign=plugins-upsell';

	/**
	 * Card order for each status: plugins the store doesn't use yet come first, the active ones last.
	 */
	private const STATUS_ORDER = array(
		'not_installed' => 0,
		'installed'     => 1,
		'active'        => 2,
	);

	/**
	 * Installed plugins, keyed by basename (folder/file.php), as get_plugins() returns them.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $installedPlugins = array();

	/**
	 * Output the page.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function render(): void {
		?>
		<div class="wrap sl-plugins">
			<h1><?php esc_html_e( 'SoaringLeads plugins', 'soaringleads-plugins-page' ); ?></h1>
			<p class="sl-plugins__intro"><?php esc_html_e( 'Plugins for WooCommerce stores that deliver, take pickups and print orders.', 'soaringleads-plugins-page' ); ?></p>
			<?php $this->renderCards(); ?>
		</div>
		<?php
	}

	/**
	 * Output only the plugin cards and their styles, for use inside another screen (e.g. a plugin's settings tab).
	 *
	 * @param string[] $exclude Keys from Plugins::all() to leave out, e.g. the plugin whose screen this is.
	 * @return void
	 * @since 1.1.0
	 */
	public function renderCards( array $exclude = array() ): void {
		// get_plugins() lives in an admin include that isn't always loaded this early.
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$this->installedPlugins = get_plugins();

		$cards = array();
		foreach ( Plugins::all() as $index => $plugin ) {
			if ( in_array( $plugin['key'], $exclude, true ) ) {
				continue;
			}
			$cards[] = $this->card( $plugin, $index );
		}

		// usort() isn't stable before PHP 8, so the original position breaks ties and keeps the order predictable.
		usort(
			$cards,
			static function ( array $a, array $b ): int {
				return array( self::STATUS_ORDER[ $a['status'] ], $a['index'] ) <=> array( self::STATUS_ORDER[ $b['status'] ], $b['index'] );
			}
		);

		$this->outputStyles();
		?>
		<div class="sl-plugins sl-plugins__grid">
			<?php
			foreach ( $cards as $card ) {
				$this->outputCard( $card );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Work out a plugin's status on this site and the buttons its card shows.
	 *
	 * @param array $plugin One entry of Plugins::all().
	 * @param int   $index  Its position in Plugins::all(), used to keep the order stable when sorting.
	 * @return array{plugin: array, index: int, status: string, premium: bool, buttons: array<int, array{label: string, url: string, primary: bool, external: bool}>}
	 * @since 1.0.0
	 */
	private function card( array $plugin, int $index ): array {
		$basename = $this->findInstalled( $plugin['file'] );
		$status   = 'not_installed';
		if ( $basename !== '' ) {
			$status = is_plugin_active( $basename ) ? 'active' : 'installed';
		}

		$site_url = $plugin['url'] . self::UTM;
		$has_pro  = $plugin['fs'] !== '';
		$fs       = ( $status === 'active' && $has_pro && function_exists( $plugin['fs'] ) ) ? call_user_func( $plugin['fs'] ) : null;
		$premium  = is_object( $fs ) && method_exists( $fs, 'can_use_premium_code' ) && $fs->can_use_premium_code();

		$buttons = array();
		if ( $status === 'not_installed' ) {
			if ( current_user_can( 'install_plugins' ) ) {
				$buttons[] = $this->button( __( 'Install free', 'soaringleads-plugins-page' ), $this->installUrl( $plugin['name'] ), true );
			}
			$buttons[] = $this->button( $has_pro ? __( 'See PRO features', 'soaringleads-plugins-page' ) : __( 'Learn more', 'soaringleads-plugins-page' ), $site_url, empty( $buttons ), true );
		} elseif ( $status === 'installed' ) {
			if ( current_user_can( 'activate_plugin', $basename ) ) {
				$buttons[] = $this->button( __( 'Activate', 'soaringleads-plugins-page' ), $this->activateUrl( $basename ), true );
			}
			$buttons[] = $this->button( __( 'Learn more', 'soaringleads-plugins-page' ), $site_url, empty( $buttons ), true );
		} else {
			// Freemius gives the in-dashboard pricing page; it only exists while the plugin is active.
			if ( is_object( $fs ) && ! $premium && method_exists( $fs, 'get_upgrade_url' ) ) {
				$buttons[] = $this->button( __( 'Upgrade to PRO', 'soaringleads-plugins-page' ), $fs->get_upgrade_url(), true );
			}
			$buttons[] = $this->button( __( 'Settings', 'soaringleads-plugins-page' ), admin_url( $plugin['settings'] ), empty( $buttons ) );
			if ( count( $buttons ) === 1 ) {
				$buttons[] = $this->button( __( 'Learn more', 'soaringleads-plugins-page' ), $site_url, false, true );
			}
		}

		return array(
			'plugin'  => $plugin,
			'index'   => $index,
			'status'  => $status,
			'premium' => $premium,
			'buttons' => $buttons,
		);
	}

	/**
	 * Find an installed plugin by its main file's name.
	 *
	 * When several copies are installed (e.g. the free and the PRO version), the active one wins.
	 *
	 * @param string $file Main plugin file name, e.g. "lpac.php".
	 * @return string The plugin's basename (folder/file.php), or an empty string when it isn't installed.
	 * @since 1.0.0
	 */
	private function findInstalled( string $file ): string {
		$found = '';
		foreach ( array_keys( $this->installedPlugins ) as $basename ) {
			if ( basename( $basename ) !== $file ) {
				continue;
			}
			if ( is_plugin_active( $basename ) ) {
				return $basename;
			}
			$found = $basename;
		}
		return $found;
	}

	/**
	 * Link to the plugin in WordPress's "Add Plugins" search, where the admin can read about it and install it.
	 *
	 * It opens the search rather than installing straight away, so nothing is installed from a single click on this
	 * page. The search uses the plugin's name: each name brings up that plugin first on WordPress.org (checked
	 * 2026-12-08), while a slug search put Noukontan second. On multisite only the network admin can install
	 * plugins, so the link goes there.
	 *
	 * @param string $name The plugin's name, e.g. "Noukontan".
	 * @return string
	 * @since 1.0.0
	 * @since 1.1.1 Opens the plugin search instead of installing.
	 */
	private function installUrl( string $name ): string {
		$path = 'plugin-install.php?s=' . rawurlencode( $name ) . '&tab=search&type=term';
		return is_multisite() ? network_admin_url( $path ) : admin_url( $path );
	}

	/**
	 * Link that activates an installed plugin (the same link as on the Plugins screen).
	 *
	 * @param string $basename Plugin basename, folder/file.php.
	 * @return string
	 * @since 1.0.0
	 */
	private function activateUrl( string $basename ): string {
		return wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $basename ) ), 'activate-plugin_' . $basename );
	}

	/**
	 * One card button.
	 *
	 * @param string $label    Button text.
	 * @param string $url      Where it goes.
	 * @param bool   $primary  Whether it's the card's main action.
	 * @param bool   $external Whether it opens one of our websites in a new tab.
	 * @return array{label: string, url: string, primary: bool, external: bool}
	 * @since 1.0.0
	 */
	private function button( string $label, string $url, bool $primary, bool $external = false ): array {
		return array(
			'label'    => $label,
			'url'      => $url,
			'primary'  => $primary,
			'external' => $external,
		);
	}

	/**
	 * Output one plugin card.
	 *
	 * @param array $card A card from card().
	 * @return void
	 * @since 1.0.0
	 */
	private function outputCard( array $card ): void {
		$plugin = $card['plugin'];

		$statuses = array(
			'not_installed' => __( 'Not installed', 'soaringleads-plugins-page' ),
			'installed'     => __( 'Installed', 'soaringleads-plugins-page' ),
			'active'        => $card['premium'] ? __( 'Active · PRO', 'soaringleads-plugins-page' ) : __( 'Active', 'soaringleads-plugins-page' ),
		);
		?>
		<div class="sl-plugins__card">
			<a href="<?php echo esc_url( $plugin['url'] . self::UTM ); ?>" target="_blank" rel="noopener noreferrer">
				<img
					class="sl-plugins__banner"
					src="<?php echo esc_url( Banners::url( $plugin['key'] ) ); ?>"
					alt="<?php echo esc_attr( $plugin['name'] ); ?>"
					width="772"
					height="250"
					loading="lazy"
				/>
			</a>
			<div class="sl-plugins__body">
				<div class="sl-plugins__head">
					<h2><?php echo esc_html( $plugin['tagline'] ); ?></h2>
					<span class="sl-plugins__status sl-plugins__status--<?php echo esc_attr( $card['status'] ); ?>"><?php echo esc_html( $statuses[ $card['status'] ] ); ?></span>
				</div>

				<ul class="sl-plugins__features">
					<?php foreach ( $plugin['free'] as $feature ) : ?>
						<li><span class="dashicons dashicons-yes" aria-hidden="true"></span><?php echo esc_html( $feature ); ?></li>
					<?php endforeach; ?>
				</ul>

				<?php if ( ! empty( $plugin['extras'] ) ) : ?>
					<ul class="sl-plugins__extras">
						<?php foreach ( $plugin['extras'] as $extra ) : ?>
							<li>
								<span class="sl-plugins__tag"><?php echo esc_html( $extra['label'] ); ?></span>
								<?php if ( ! empty( $extra['url'] ) ) : ?>
									<a href="<?php echo esc_url( $extra['url'] . self::UTM ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $extra['text'] ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $extra['text'] ); ?>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<div class="sl-plugins__buttons">
					<?php foreach ( $card['buttons'] as $button ) : ?>
						<a
							class="button <?php echo $button['primary'] ? 'button-primary' : ''; ?>"
							href="<?php echo esc_url( $button['url'] ); ?>"
							<?php if ( $button['external'] ) : ?>
								target="_blank" rel="noopener noreferrer"
							<?php endif; ?>
						><?php echo esc_html( $button['label'] ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Output the page's styles.
	 *
	 * Inline rather than an enqueued file: the page is the only thing that needs them, and it saves each plugin
	 * from enqueueing a stylesheet on this one screen. Every rule is scoped to `.sl-plugins`.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function outputStyles(): void {
		?>
		<style>
			.sl-plugins__intro { font-size: 14px; margin: 4px 0 20px; color: #50575e; }
			.sl-plugins__grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 20px; max-width: 1240px; }
			.sl-plugins__card { display: flex; flex-direction: column; background: #fff; border: 1px solid #dcdcde; border-radius: 8px; overflow: hidden; }
			.sl-plugins__banner { display: block; width: 100%; height: auto; }
			.sl-plugins__body { display: flex; flex-direction: column; gap: 12px; flex: 1; padding: 16px 20px 20px; }
			.sl-plugins__head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
			.sl-plugins__head h2 { margin: 0; font-size: 15px; line-height: 1.4; }
			.sl-plugins__status { flex-shrink: 0; font-size: 12px; padding: 2px 8px; border-radius: 4px; background: #f0f0f1; color: #50575e; }
			.sl-plugins__status--active { background: #edfaef; color: #00701a; }
			.sl-plugins__status--installed { background: #fcf9e8; color: #8a6d00; }
			.sl-plugins__features, .sl-plugins__extras { margin: 0; color: #50575e; }
			.sl-plugins__features li, .sl-plugins__extras li { margin: 0 0 4px; }
			.sl-plugins__features .dashicons { color: #00a32a; margin-right: 4px; }
			.sl-plugins__tag { display: inline-block; font-size: 11px; padding: 1px 6px; margin-right: 6px; border-radius: 4px; background: #f3effd; color: #5b3cc4; }
			.sl-plugins__buttons { display: flex; flex-wrap: wrap; gap: 8px; margin-top: auto; padding-top: 4px; }
		</style>
		<?php
	}
}
