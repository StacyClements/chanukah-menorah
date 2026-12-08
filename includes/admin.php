<?php
/**
 * Admin settings screen (Settings > Chanukah Menorah).
 *
 * Uses the Settings API, which handles the nonce and saves through options.php.
 *
 * @package ChanukahMenorah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the setting with a strict sanitize callback.
 */
function cmnr_admin_init() {
	register_setting(
		'cmnr_settings_group',
		CMNR_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'cmnr_sanitize',
			'default'           => cmnr_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'cmnr_admin_init' );

/**
 * Only administrators (manage_options) may change these settings.
 */
add_filter(
	'option_page_capability_cmnr_settings_group',
	static function () {
		return 'manage_options';
	}
);

/**
 * Add the settings page.
 */
function cmnr_admin_menu() {
	$hook = add_options_page(
		__( 'Chanukah Menorah', 'chanukah-menorah' ),
		__( 'Chanukah Menorah', 'chanukah-menorah' ),
		'manage_options',
		'chanukah-menorah',
		'cmnr_render_settings_page'
	);
	add_action( 'admin_print_styles-' . $hook, 'cmnr_admin_assets' );
}
add_action( 'admin_menu', 'cmnr_admin_menu' );

/**
 * Load the menorah assets and the preview script on our settings page only.
 */
function cmnr_admin_assets() {
	cmnr_enqueue();
	wp_enqueue_script(
		'chanukah-menorah-preview',
		CMNR_URL . 'assets/admin-preview.js',
		array( 'chanukah-menorah' ),
		CMNR_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function cmnr_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=chanukah-menorah' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'chanukah-menorah' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/chanukah-menorah.php' ), 'cmnr_action_links' );

/**
 * Render a checkbox.
 *
 * @param array  $s     Settings.
 * @param string $key   Setting key.
 * @param string $label Label.
 */
function cmnr_checkbox( $s, $key, $label ) {
	printf(
		'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
		esc_attr( CMNR_OPTION ),
		esc_attr( $key ),
		checked( 1, (int) $s[ $key ], false ),
		esc_html( $label )
	);
}

/**
 * Render a select.
 *
 * @param array  $s      Settings.
 * @param string $key    Setting key.
 * @param string $picker Optional id of the page list this select shows and hides.
 */
function cmnr_select( $s, $key, $picker = '' ) {
	$choices = cmnr_choices();
	printf(
		'<select id="cmnr-%1$s" name="%2$s[%1$s]"%3$s>',
		esc_attr( $key ),
		esc_attr( CMNR_OPTION ),
		'' !== $picker ? ' data-cmnr-picker="' . esc_attr( $picker ) . '"' : ''
	);
	foreach ( $choices[ $key ] as $value => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( (string) $s[ $key ], (string) $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * Published pages for the page lists, fetched once per request.
 *
 * @return WP_Post[]
 */
function cmnr_picker_pages() {
	static $pages = null;
	if ( null === $pages ) {
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'sort_column' => 'menu_order,post_title',
				'number'      => 500,
			)
		);
		$pages = is_array( $pages ) ? $pages : array();
	}
	return $pages;
}

/**
 * Render a checklist of pages for "Only the pages I pick".
 *
 * @param array  $s      Settings.
 * @param string $key    page_ids (corner) or banner_page_ids (banner).
 * @param string $legend Screen-reader label for the list.
 */
function cmnr_page_picker( $s, $key, $legend ) {
	$picked = is_array( $s[ $key ] ) ? $s[ $key ] : array();
	$name   = CMNR_OPTION . '[' . $key . '][]';
	echo '<fieldset id="' . esc_attr( 'cmnr-picker-' . $key ) . '" style="margin-top:10px;max-height:260px;overflow:auto;padding:8px 12px;background:#fff;border:1px solid #dcdcde;border-radius:4px;max-width:420px">';
	echo '<legend class="screen-reader-text">' . esc_html( $legend ) . '</legend>';
	printf(
		'<label style="display:block;margin:4px 0"><input type="checkbox" name="%1$s" value="front" %2$s /> <strong>%3$s</strong></label>',
		esc_attr( $name ),
		checked( in_array( 'front', $picked, true ), true, false ),
		esc_html__( 'Home page', 'chanukah-menorah' )
	);
	foreach ( cmnr_picker_pages() as $page ) {
		$depth = count( get_post_ancestors( $page ) );
		printf(
			'<label style="display:block;margin:4px 0 4px %1$dpx"><input type="checkbox" name="%2$s" value="%3$d" %4$s /> %5$s</label>',
			(int) ( $depth * 18 ),
			esc_attr( $name ),
			(int) $page->ID,
			checked( in_array( (string) $page->ID, $picked, true ), true, false ),
			esc_html( '' !== $page->post_title ? $page->post_title : __( '(no title)', 'chanukah-menorah' ) )
		);
	}
	echo '</fieldset>';
}

/**
 * Render the settings page.
 */
function cmnr_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'chanukah-menorah' ) );
	}
	$s     = cmnr_get_settings();
	$state = cmnr_state();
	$year  = (int) current_datetime()->format( 'Y' );
	$shown = $state['night'] > 0 ? $state['night'] : 8;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Chanukah Menorah', 'chanukah-menorah' ); ?></h1>

		<div style="display:flex;flex-wrap:wrap;gap:24px;align-items:center;margin:16px 0;padding:16px 20px;background:#fff;border:1px solid #dcdcde;border-radius:6px;max-width:760px">
			<div id="cmnr-preview" style="min-width:200px;text-align:center"><?php echo cmnr_markup( 'preview', $shown ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cmnr_markup(). ?></div>
			<div>
				<p style="margin-top:0"><label for="cmnr-preview-night"><strong><?php esc_html_e( 'Preview', 'chanukah-menorah' ); ?></strong></label><br />
					<select id="cmnr-preview-night">
						<option value="0" <?php selected( 0, $shown ); ?>><?php esc_html_e( 'Unlit', 'chanukah-menorah' ); ?></option>
						<?php for ( $i = 1; $i <= 8; $i++ ) : ?>
							<?php /* translators: %d: night number, 1 to 8. */ ?>
							<option value="<?php echo (int) $i; ?>" <?php selected( $i, $shown ); ?>><?php echo esc_html( sprintf( __( 'Night %d', 'chanukah-menorah' ), $i ) ); ?></option>
						<?php endfor; ?>
					</select>
					<button type="button" class="button" id="cmnr-preview-replay"><?php esc_html_e( 'Light it again', 'chanukah-menorah' ); ?></button>
				</p>
				<p class="description"><?php esc_html_e( 'Uses your saved size and colors. Save to see changes.', 'chanukah-menorah' ); ?></p>
				<p style="margin-bottom:0"><strong><?php esc_html_e( 'First candle is lit on the evening of:', 'chanukah-menorah' ); ?></strong><br />
					<?php
					foreach ( array( $year, $year + 1, $year + 2 ) as $y ) {
						$first = strtotime( cmnr_first_night( $y ) . ' 12:00:00 UTC' );
						echo esc_html( wp_date( 'l, ' . get_option( 'date_format' ), $first, new DateTimeZone( 'UTC' ) ) ) . '<br />';
					}
					?>
				</p>
			</div>
		</div>

		<form method="post" action="options.php">
			<?php settings_fields( 'cmnr_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show the menorah', 'chanukah-menorah' ); ?></th>
					<td><?php cmnr_checkbox( $s, 'enabled', __( 'Turn the menorah on', 'chanukah-menorah' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Corner menorah', 'chanukah-menorah' ); ?></th>
					<td><?php cmnr_checkbox( $s, 'corner', __( 'Show a menorah in a corner of the screen', 'chanukah-menorah' ) ); ?>
						<p><label for="cmnr-position"><?php esc_html_e( 'Corner', 'chanukah-menorah' ); ?></label>
							<?php cmnr_select( $s, 'position' ); ?>
							<label for="cmnr-pages" style="margin-left:12px"><?php esc_html_e( 'Where', 'chanukah-menorah' ); ?></label>
							<?php cmnr_select( $s, 'pages', 'cmnr-picker-page_ids' ); ?></p>
						<?php cmnr_page_picker( $s, 'page_ids', __( 'Pages to show the corner menorah on', 'chanukah-menorah' ) ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Top banner', 'chanukah-menorah' ); ?></th>
					<td><?php cmnr_checkbox( $s, 'banner', __( 'Show a banner across the top of the page', 'chanukah-menorah' ) ); ?>
						<p><label for="cmnr-banner_pages"><?php esc_html_e( 'Where', 'chanukah-menorah' ); ?></label>
							<?php cmnr_select( $s, 'banner_pages', 'cmnr-picker-banner_page_ids' ); ?></p>
						<?php cmnr_page_picker( $s, 'banner_page_ids', __( 'Pages to show the banner on', 'chanukah-menorah' ) ); ?>
						<p class="description"><?php esc_html_e( 'Turn on both to show the banner and the corner menorah together. On pages with both, the message appears in the banner only.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Shortcodes', 'chanukah-menorah' ); ?></th>
					<td><p class="description" style="margin-top:0"><?php esc_html_e( 'You can also place one inside any post or page: [chanukah_menorah] for the menorah, or [chanukah_banner] for the banner. Add message="Your text" to either one to use a different message there. Shortcodes work on any page, even with both boxes above unticked.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-message"><?php esc_html_e( 'Message', 'chanukah-menorah' ); ?></label></th>
					<td><input type="text" class="regular-text" maxlength="80" id="cmnr-message" name="<?php echo esc_attr( CMNR_OPTION ); ?>[message]" value="<?php echo esc_attr( $s['message'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Shown beneath the menorah. In the banner it sits beside the menorah, with "Night 3 of 8" underneath. Leave it empty for no message.', 'chanukah-menorah' ); ?></p>
						<label><?php esc_html_e( 'Message color', 'chanukah-menorah' ); ?>
							<input type="color" id="cmnr-text_color" name="<?php echo esc_attr( CMNR_OPTION ); ?>[text_color]" value="<?php echo esc_attr( $s['text_color'] ); ?>" /></label>
						<p class="description"><?php esc_html_e( 'For the corner and shortcode. The banner always uses gold on blue.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-size"><?php esc_html_e( 'Size', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'size' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-metal"><?php esc_html_e( 'Menorah', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'metal' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-candles"><?php esc_html_e( 'Candles', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'candles' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-backdrop"><?php esc_html_e( 'Background', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'backdrop' ); ?>
						<label style="margin-left:12px"><?php esc_html_e( 'Circle color', 'chanukah-menorah' ); ?>
							<input type="color" id="cmnr-circle_color" name="<?php echo esc_attr( CMNR_OPTION ); ?>[circle_color]" value="<?php echo esc_attr( $s['circle_color'] ); ?>" /></label>
						<p class="description"><?php esc_html_e( 'For the corner and shortcode. A soft circle helps it stand out on busy or dark pages.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-timing"><?php esc_html_e( 'When candles are added', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'timing' ); ?><br />
						<label><?php esc_html_e( 'Evening starts at', 'chanukah-menorah' ); ?>
							<input type="time" id="cmnr-switch_time" name="<?php echo esc_attr( CMNR_OPTION ); ?>[switch_time]" value="<?php echo esc_attr( $s['switch_time'] ); ?>" /></label>
						<p class="description"><?php esc_html_e( 'Each visitor\'s own clock and time zone are used, so the menorah changes at their evening, not yours. Chanukah candles are lit at nightfall; 17:00 is a middle-of-the-road time for December.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-speed"><?php esc_html_e( 'Lighting speed', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'speed' ); ?>
						<p class="description"><?php esc_html_e( 'How quickly the candles are placed and lit when the page loads. With all eight candles: Quick about 7 seconds, Relaxed about 10, Slow about 14.', 'chanukah-menorah' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-outside"><?php esc_html_e( 'Outside the eight nights', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'outside' ); ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Extras', 'chanukah-menorah' ); ?></th>
					<td>
						<?php cmnr_checkbox( $s, 'replay', __( 'Visitors can click the menorah to watch it light again', 'chanukah-menorah' ) ); ?><br />
						<?php cmnr_checkbox( $s, 'closable', __( 'Show a small × so visitors can hide the corner menorah or banner for their visit', 'chanukah-menorah' ) ); ?><br />
						<?php cmnr_checkbox( $s, 'hide_mobile', __( 'Hide the corner menorah on small screens (phones)', 'chanukah-menorah' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cmnr-test_night"><?php esc_html_e( 'Test a night on the site', 'chanukah-menorah' ); ?></label></th>
					<td><?php cmnr_select( $s, 'test_night' ); ?>
						<p class="description"><?php esc_html_e( 'Only administrators who are logged in see the test night. Visitors always see the real date. Set it back to Off when you are done.', 'chanukah-menorah' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
