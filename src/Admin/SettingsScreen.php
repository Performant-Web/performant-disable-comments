<?php
/**
 * Settings → Disable Comments, for one site (SPEC §9 Admin).
 *
 * @package Performant\DisableComments\Admin
 */

namespace Performant\DisableComments\Admin;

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
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public static function unregister(): void {
		remove_action( 'admin_menu', array( self::class, 'add_page' ) );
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
		$settings = Settings::get();
		$all      = 'all' === $settings['scope'];
		$listed   = $all ? array() : (array) $settings['scope'];
		$left_on  = (array) $settings['left_on'];
		$any_off  = $all || array() !== $listed;
		$has_prod = post_type_exists( 'product' );
		// One query; wp_count_comments() runs five. Same number: everything except spam and trash.
		$total = (int) get_comments( array( 'count' => true ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Disable Comments', 'performant-disable-comments' ); ?></h1>
			<div id="perfdc-result" role="status" aria-live="polite"></div>
			<form id="perfdc-form" method="post" action="">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Turn comments off for', 'performant-disable-comments' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Turn comments off for', 'performant-disable-comments' ); ?></legend>
								<p>
									<label>
										<input type="radio" name="scope" value="all" <?php checked( $all ); ?> />
										<?php esc_html_e( 'All post types', 'performant-disable-comments' ); ?>
									</label>
								</p>
								<?php if ( $has_prod ) : ?>
									<p>
										<label>
											<input type="checkbox" name="leave_product" <?php checked( in_array( 'product', $left_on, true ) ); ?> />
											<?php esc_html_e( 'Leave product reviews on', 'performant-disable-comments' ); ?>
										</label>
									</p>
								<?php endif; ?>
								<p>
									<label>
										<input type="radio" name="scope" value="list" <?php checked( ! $all ); ?> />
										<?php esc_html_e( 'Only these post types', 'performant-disable-comments' ); ?>
									</label>
								</p>
								<?php foreach ( self::post_types() as $type ) : ?>
									<p>
										<label>
											<input type="checkbox" name="types[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, $listed, true ) ); ?> />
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
								<li><?php esc_html_e( 'The Comments menu and Discussion settings (when no post type keeps comments)', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Comment boxes and columns', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'The comment form and comments on the front end', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Comment feeds', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Comments in the REST API and XML-RPC', 'performant-disable-comments' ); ?></li>
								<li><?php esc_html_e( 'Pingbacks and the X-Pingback header', 'performant-disable-comments' ); ?></li>
							</ul>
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
		</div>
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
