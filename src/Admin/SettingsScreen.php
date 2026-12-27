<?php
/**
 * Settings → Disable Comments, for one site (SPEC §9 Admin).
 *
 * @package Performant\DisableComments\Admin
 */

namespace Performant\DisableComments\Admin;

use Performant\DisableComments\Constants;
use Performant\DisableComments\Diagnostics;
use Performant\DisableComments\Network;
use Performant\DisableComments\PostTypes;
use Performant\DisableComments\Settings;
use WP_Post_Type;

/**
 * Renders the one screen: scope, stored-comment count, what is removed, keep data. Saving is
 * assets/js/settings.js calling `POST /settings` (Rest). Loads its script on its own screen only.
 */
final class SettingsScreen {

	public const SLUG = 'performant-disable-comments';

	/**
	 * The hook suffix add_options_page() returned.
	 *
	 * @var string|false
	 */
	private static $hook = false;

	/**
	 * Add the hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'network_admin_menu', array( self::class, 'add_network_page' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_action( 'admin_menu', array( self::class, 'add_page' ) );
		remove_action( 'network_admin_menu', array( self::class, 'add_network_page' ) );
		remove_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		self::$hook = false;
	}

	/**
	 * Add the page under Settings.
	 */
	public static function add_page(): void {
		self::$hook = add_options_page(
			__( 'Disable Comments', 'performant-disable-comments' ),
			__( 'Disable Comments', 'performant-disable-comments' ),
			'manage_options',
			self::SLUG,
			array( self::class, 'render' )
		);
	}

	/**
	 * Add the page under Network Admin → Settings, only when the plugin is network-active and the user may manage the network.
	 */
	public static function add_network_page(): void {
		if ( ! Network::network_active() ) {
			return;
		}
		self::$hook = add_submenu_page(
			'settings.php',
			__( 'Disable Comments', 'performant-disable-comments' ),
			__( 'Disable Comments', 'performant-disable-comments' ),
			'manage_network_options',
			self::SLUG,
			array( self::class, 'render_network' )
		);
	}

	/**
	 * Load the script on our screen only.
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public static function enqueue( $hook_suffix ): void {
		if ( false === self::$hook || self::$hook !== $hook_suffix ) {
			return;
		}
		wp_enqueue_script( 'perfdc-settings', plugins_url( 'assets/js/settings.js', PERFDC_FILE ), array( 'wp-api-fetch' ), PERFDC_VERSION, true );
		$config = array(
			'nonce'   => wp_create_nonce( 'wp_rest' ),
			'saved'   => __( 'Settings saved.', 'performant-disable-comments' ),
			'failed'  => __( 'Settings not saved. Nothing was changed.', 'performant-disable-comments' ),
			'saving'  => __( 'Saving…', 'performant-disable-comments' ),
			'product' => 'product',
			'network' => is_network_admin(),
			'status'  => Network::status(),
			'copied'  => __( 'Copied.', 'performant-disable-comments' ),
			'cleared' => __( 'The network setting is removed.', 'performant-disable-comments' ),
		);
		wp_add_inline_script( 'perfdc-settings', 'window.perfdcSettings = ' . wp_json_encode( $config ) . ';', 'before' );
	}

	/**
	 * Post types the screen lists: they support comments (or did, before we turned them off) and have a screen of their own, by label.
	 *
	 * @return WP_Post_Type[]
	 */
	private static function post_types(): array {
		$types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			if ( post_type_supports( $type->name, 'comments' ) || in_array( $type->name, PostTypes::stripped(), true ) ) {
				$types[] = $type;
			}
		}
		usort(
			$types,
			static fn( WP_Post_Type $a, WP_Post_Type $b ) => strcasecmp( $a->labels->name, $b->labels->name )
		);
		return $types;
	}

	/**
	 * Print the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'performant-disable-comments' ), 403 );
		}
		$status   = Network::status();
		$settings = Settings::get();
		$shown    = 'following' === $status ? Settings::effective() : $settings;
		$all      = 'all' === $shown['scope'];
		$listed   = $all ? array() : (array) $shown['scope'];
		$left_on  = (array) $shown['left_on'];
		$any_off  = $all || array() !== $listed;
		// One query; wp_count_comments() runs five. Same number: everything except spam and trash.
		$total = (int) get_comments( array( 'count' => true ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Disable Comments', 'performant-disable-comments' ); ?></h1>
			<div id="perfdc-result" role="status" aria-live="polite"></div>
			<?php self::status_line( $status ); ?>
			<form id="perfdc-form" method="post" action="">
				<table class="form-table" role="presentation">
					<?php self::scope_row( $all, $listed, $left_on, 'following' === $status ); ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Stored comments', 'performant-disable-comments' ); ?></th>
						<td>
							<p>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: number of stored comments, formatted. */
										_n( '%s comment is stored. It is kept, not deleted.', '%s comments are stored. They are kept, not deleted.', $total, 'performant-disable-comments' ),
										number_format_i18n( $total )
									)
								);
								?>
							</p>
						</td>
					</tr>
					<tr id="perfdc-removed" <?php echo $any_off ? '' : 'hidden'; ?>>
						<th scope="row"><?php esc_html_e( 'What is removed', 'performant-disable-comments' ); ?></th>
						<td>
							<ul class="ul-disc">
								<li>
									<?php
									if ( Constants::keep_discussion_page() ) {
										esc_html_e( 'The Comments menu (when no post type keeps comments)', 'performant-disable-comments' );
									} else {
										esc_html_e( 'The Comments menu and Discussion settings (when no post type keeps comments)', 'performant-disable-comments' );
									}
									?>
								</li>
								<li><?php esc_html_e( 'Comment boxes and columns', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'The comment form and comments on the front end', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Comment feeds', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Comments in the REST API and XML-RPC', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Pingbacks and the X-Pingback header', 'performant-disable-comments' ); ?></li>
							</ul>
							<?php self::constant_lines(); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Keep data', 'performant-disable-comments' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="keep_data" <?php checked( (bool) $settings['keep_data'] ); ?> />
								<?php esc_html_e( 'Keep these settings when the plugin is deleted', 'performant-disable-comments' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Changes', 'performant-disable-comments' ) ); ?>
			</form>
			<?php self::diagnostics(); ?>
		</div>
		<?php
	}

	/**
	 * A read-only line for each wp-config constant that is true. No input, no switch; nothing is stored.
	 */
	private static function constant_lines(): void {
		if ( Constants::keep_discussion_page() ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: a constant name, never translated. */
					__( 'Discussion settings kept by %s', 'performant-disable-comments' ),
					Constants::DISCUSSION_PAGE
				)
			) . '</p>';
		}
		if ( Constants::keep_comments_template() ) {
			echo '<p>' . esc_html(
				sprintf(
					/* translators: %s: a constant name, never translated. */
					__( 'Comments template kept by %s', 'performant-disable-comments' ),
					Constants::COMMENTS_TEMPLATE
				)
			) . '</p>';
		}
	}

	/**
	 * The "Copy diagnostics" section: a read-only textarea (works without JavaScript) and a copy button.
	 */
	private static function diagnostics(): void {
		?>
		<h2><?php esc_html_e( 'Copy diagnostics', 'performant-disable-comments' ); ?></h2>
		<p><?php esc_html_e( 'Paste this into a support request. It lists versions and settings only, and is never sent anywhere.', 'performant-disable-comments' ); ?></p>
		<p>
			<label for="perfdc-diagnostics" class="screen-reader-text"><?php esc_html_e( 'Diagnostics', 'performant-disable-comments' ); ?></label>
			<textarea id="perfdc-diagnostics" class="large-text code" rows="12" readonly><?php echo esc_textarea( Diagnostics::text() ); ?></textarea>
		</p>
		<p>
			<button type="button" class="button" id="perfdc-copy" hidden><?php esc_html_e( 'Copy diagnostics', 'performant-disable-comments' ); ?></button>
			<span id="perfdc-copied" role="status" aria-live="polite"></span>
		</p>
		<?php
	}

	/**
	 * On a network-active site: whether it follows the network setting, with the button that switches.
	 *
	 * @param string $status `none`, `following` or `own`.
	 */
	private static function status_line( string $status ): void {
		if ( 'none' === $status ) {
			return;
		}
		$following = 'following' === $status;
		?>
		<p id="perfdc-network-state">
			<?php
			echo esc_html(
				$following
					? __( 'This site follows the network setting.', 'performant-disable-comments' )
					: __( "This site uses its own setting. Network changes don't apply here.", 'performant-disable-comments' )
			);
			?>
			<button type="button" class="button" id="perfdc-own" data-own="<?php echo $following ? '1' : '0'; ?>">
				<?php echo esc_html( $following ? __( "Use this site's setting", 'performant-disable-comments' ) : __( 'Follow the network setting', 'performant-disable-comments' ) ); ?>
			</button>
		</p>
		<?php
	}

	/**
	 * Print the Network Admin page: the network scope, and how many sites it reaches.
	 */
	public static function render_network(): void {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'performant-disable-comments' ), 403 );
		}
		$value   = Network::get() ?? array(
			'scope'   => 'all',
			'left_on' => array(),
		);
		$all     = 'all' === $value['scope'];
		$listed  = $all ? array() : (array) $value['scope'];
		$own     = self::sites_with_own_setting();
		$sites   = (int) get_sites( array( 'count' => true ) );
		$follow  = max( 0, $sites - $own );
		$main_id = get_main_site_id();
		$switch  = get_current_blog_id() !== $main_id;
		if ( $switch ) {
			switch_to_blog( $main_id );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Disable Comments', 'performant-disable-comments' ); ?></h1>
			<div id="perfdc-result" role="status" aria-live="polite"></div>
			<form id="perfdc-form" method="post" action="">
				<table class="form-table" role="presentation">
					<?php self::scope_row( $all, $listed, (array) $value['left_on'], false ); ?>
				</table>
				<p>
					<?php echo esc_html( self::count_line( $follow, $own ) ); ?>
				</p>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save network setting', 'performant-disable-comments' ); ?></button>
					<button type="button" class="button" id="perfdc-stop"><?php esc_html_e( 'Stop using a network setting', 'performant-disable-comments' ); ?></button>
				</p>
			</form>
			<?php self::constant_lines(); ?>
		</div>
		<?php
		if ( $switch ) {
			restore_current_blog();
		}
	}

	/**
	 * "N sites follow this setting. M sites have their own setting.", with singular forms for one.
	 *
	 * @param int $follow Sites that follow the network setting.
	 * @param int $own    Sites that keep their own setting.
	 * @return string
	 */
	private static function count_line( int $follow, int $own ): string {
		$follow_text = sprintf(
			/* translators: %s: number of sites that follow the network setting, formatted. */
			_n( '%s site follows this setting.', '%s sites follow this setting.', $follow, 'performant-disable-comments' ),
			number_format_i18n( $follow )
		);
		$own_text = sprintf(
			/* translators: %s: number of sites that have their own setting, formatted. */
			_n( '%s site has its own setting.', '%s sites have their own setting.', $own, 'performant-disable-comments' ),
			number_format_i18n( $own )
		);
		return $follow_text . ' ' . $own_text;
	}

	/**
	 * How many sites use their own setting, counted 100 sites at a time. Only this page pays for it.
	 *
	 * @return int
	 */
	private static function sites_with_own_setting(): int {
		$own    = 0;
		$offset = 0;
		$found  = 100;
		while ( 100 === $found ) {
			$ids = get_sites(
				array(
					'fields'  => 'ids',
					'number'  => 100,
					'offset'  => $offset,
					'orderby' => 'id',
					'order'   => 'ASC',
				)
			);
			foreach ( $ids as $id ) {
				$stored = get_blog_option( (int) $id, Settings::OPTION, array() );
				$own   += is_array( $stored ) && ! empty( $stored['own'] ) ? 1 : 0;
			}
			$offset += 100;
			$found   = count( $ids );
		}
		return $own;
	}

	/**
	 * The "Turn comments off for" row, shared by the site screen and the network page.
	 *
	 * @param bool     $all      Scope is "all".
	 * @param string[] $listed   Types listed as off.
	 * @param string[] $left_on  Types left on under "all".
	 * @param bool     $locked Show the values without letting the user change them.
	 */
	private static function scope_row( bool $all, array $listed, array $left_on, bool $locked ): void {
		$has_prod = post_type_exists( 'product' );
		$lock     = $locked ? 'disabled' : '';
		?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Turn comments off for', 'performant-disable-comments' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Turn comments off for', 'performant-disable-comments' ); ?></legend>
								<p>
									<label>
										<input type="radio" name="scope" value="all" <?php checked( $all ); ?> <?php echo esc_attr( $lock ); ?> />
										<?php esc_html_e( 'All post types', 'performant-disable-comments' ); ?>
									</label>
								</p>
								<?php if ( $has_prod ) : ?>
									<p>
										<label>
											<input type="checkbox" name="leave_product" <?php checked( in_array( 'product', $left_on, true ) ); ?> <?php echo esc_attr( $lock ); ?> />
											<?php esc_html_e( 'Leave product reviews on', 'performant-disable-comments' ); ?>
										</label>
									</p>
								<?php endif; ?>
								<p>
									<label>
										<input type="radio" name="scope" value="list" <?php checked( ! $all ); ?> <?php echo esc_attr( $lock ); ?> />
										<?php esc_html_e( 'Only these post types', 'performant-disable-comments' ); ?>
									</label>
								</p>
								<?php foreach ( self::post_types() as $type ) : ?>
									<p>
										<label>
											<input type="checkbox" name="types[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, $listed, true ) ); ?> <?php echo esc_attr( $lock ); ?> />
											<?php echo esc_html( $type->labels->name ); ?>
										</label>
									</p>
								<?php endforeach; ?>
								<?php if ( $has_prod ) : ?>
									<p id="perfdc-product-on" <?php echo self::product_on( $all, $listed, $left_on ) ? '' : 'hidden'; ?>>
										<?php esc_html_e( 'Product reviews are left on.', 'performant-disable-comments' ); ?>
									</p>
								<?php endif; ?>
							</fieldset>
						</td>
					</tr>
		<?php
	}

	/**
	 * Whether product reviews stay on under these settings.
	 *
	 * @param bool     $all     Scope is "all".
	 * @param string[] $listed  Types listed as off.
	 * @param string[] $left_on Types left on under "all".
	 * @return bool
	 */
	private static function product_on( bool $all, array $listed, array $left_on ): bool {
		return $all ? in_array( 'product', $left_on, true ) : ! in_array( 'product', $listed, true );
	}
}
