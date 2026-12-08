<?php
/**
 * Plugin Name:       Chanukah Menorah
 * Description:       Shows a menorah in a corner, a banner across the top (or both at once) or a shortcode that lights the right number of candles for each night of Chanukah. Pure SVG and CSS, no external requests.
 * Version:           1.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Stacy M. Clements, Milepost 42
 * Author URI:        https://milepost42.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       chanukah-menorah
 *
 * Copyright (C) 2026 Stacy M. Clements / Milepost 42
 *
 * This program is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by the Free
 * Software Foundation; either version 2 of the License, or (at your option)
 * any later version. It is distributed WITHOUT ANY WARRANTY; see the LICENSE
 * file or https://www.gnu.org/licenses/gpl-2.0.html for details.
 *
 * @package ChanukahMenorah
 */

// No direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CMNR_VERSION', '1.2' );
define( 'CMNR_OPTION', 'cmnr_settings' );
define( 'CMNR_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/calendar.php';

/**
 * Default settings.
 *
 * @return array
 */
function cmnr_defaults() {
	return array(
		'enabled'     => 1,
		'corner'      => 1,
		'banner'      => 0,
		'pages'       => 'all', // Where the corner menorah shows.
		'page_ids'    => array(),
		'banner_pages'    => 'all', // Where the banner shows.
		'banner_page_ids' => array(),
		'position'    => 'bottom-right',
		'size'        => 'medium',
		'metal'       => 'gold',
		'candles'     => 'blue',
		'backdrop'    => 'none',
		'timing'      => 'evening',
		'switch_time' => '17:00',
		'outside'     => 'hide',
		'message'     => __( 'Chanukah Sameach!', 'chanukah-menorah' ),
		'circle_color' => '#f6e3a1',
		'text_color'  => '#1d3f8a',
		'closable'    => 1,
		'replay'      => 1,
		'speed'       => 'relaxed',
		'hide_mobile' => 0,
		'test_night'  => 'off',
	);
}

/**
 * Allowed values for select-type settings (whitelists).
 *
 * @return array
 */
function cmnr_choices() {
	$test = array( 'off' => __( 'Off (use the real date)', 'chanukah-menorah' ) );
	$test['0'] = __( 'Not Chanukah', 'chanukah-menorah' );
	for ( $i = 1; $i <= 8; $i++ ) {
		/* translators: %d: night number, 1 to 8. */
		$test[ (string) $i ] = sprintf( __( 'Night %d', 'chanukah-menorah' ), $i );
	}
	return array(
		'pages'      => cmnr_page_choices(),
		'banner_pages' => cmnr_page_choices(),
		'position'   => array(
			'bottom-right' => __( 'Bottom right', 'chanukah-menorah' ),
			'bottom-left'  => __( 'Bottom left', 'chanukah-menorah' ),
			'top-right'    => __( 'Top right', 'chanukah-menorah' ),
			'top-left'     => __( 'Top left', 'chanukah-menorah' ),
		),
		'size'       => array(
			'small'  => __( 'Small', 'chanukah-menorah' ),
			'medium' => __( 'Medium', 'chanukah-menorah' ),
			'large'  => __( 'Large', 'chanukah-menorah' ),
		),
		'metal'      => array(
			'gold'   => __( 'Gold', 'chanukah-menorah' ),
			'silver' => __( 'Silver', 'chanukah-menorah' ),
		),
		'candles'    => array(
			'blue'    => __( 'Blue and white', 'chanukah-menorah' ),
			'white'   => __( 'White', 'chanukah-menorah' ),
			'rainbow' => __( 'Many colors', 'chanukah-menorah' ),
		),
		'backdrop'   => array(
			'none'   => __( 'Transparent', 'chanukah-menorah' ),
			'circle' => __( 'Soft circle', 'chanukah-menorah' ),
		),
		'timing'     => array(
			'evening' => __( 'After sundown: the next candle is added in the evening', 'chanukah-menorah' ),
			'date'    => __( 'By date: each night\'s candles show all day on that date', 'chanukah-menorah' ),
		),
		'speed'      => array(
			'relaxed' => __( 'Relaxed', 'chanukah-menorah' ),
			'slow'    => __( 'Slow', 'chanukah-menorah' ),
			'quick'   => __( 'Quick', 'chanukah-menorah' ),
		),
		'outside'    => array(
			'hide'  => __( 'Hide the menorah', 'chanukah-menorah' ),
			'unlit' => __( 'Show the menorah unlit', 'chanukah-menorah' ),
		),
		'test_night' => $test,
	);
}

/**
 * Choices for where the corner menorah or the banner shows.
 *
 * @return array
 */
function cmnr_page_choices() {
	return array(
		'all'      => __( 'Every page', 'chanukah-menorah' ),
		'front'    => __( 'Home page only', 'chanukah-menorah' ),
		'selected' => __( 'Only the pages I pick', 'chanukah-menorah' ),
	);
}

/**
 * Get settings merged with defaults. Cached per request.
 *
 * @return array
 */
function cmnr_get_settings() {
	static $settings = null;
	if ( null === $settings ) {
		$saved = get_option( CMNR_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		// 1.0.0 called the message "greeting" and showed it in the banner only. Keep a custom one.
		if ( ! isset( $saved['message'] ) && isset( $saved['greeting'] ) && 'Happy Chanukah!' !== $saved['greeting'] ) {
			$saved['message'] = $saved['greeting'];
		}
		unset( $saved['greeting'] );
		// Before 1.2 one "display" setting chose the corner, the banner or neither, and
		// one "Where" applied to it. Keep what was showing, with the same pages.
		if ( isset( $saved['display'] ) && ! isset( $saved['corner'] ) ) {
			$saved['corner'] = 'corner' === $saved['display'] ? 1 : 0;
			$saved['banner'] = 'banner' === $saved['display'] ? 1 : 0;
			if ( isset( $saved['pages'] ) ) {
				$saved['banner_pages'] = $saved['pages'];
			}
			if ( isset( $saved['page_ids'] ) ) {
				$saved['banner_page_ids'] = $saved['page_ids'];
			}
		}
		unset( $saved['display'] );
		$settings = wp_parse_args( $saved, cmnr_defaults() );
	}
	return $settings;
}

/**
 * Validate an HH:MM 24-hour time. Returns '' when invalid.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function cmnr_clean_time( $value ) {
	$value = is_string( $value ) ? trim( $value ) : '';
	if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $value ) ) {
		return '';
	}
	return $value;
}

/**
 * Sanitize callback for the settings array. Every key is whitelisted.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function cmnr_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = cmnr_defaults();

	foreach ( array( 'enabled', 'corner', 'banner', 'closable', 'replay', 'hide_mobile' ) as $key ) {
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	foreach ( cmnr_choices() as $key => $allowed ) {
		$value       = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
		$out[ $key ] = array_key_exists( $value, $allowed ) ? $value : $out[ $key ];
	}

	$out['page_ids']        = cmnr_clean_page_ids( isset( $input['page_ids'] ) ? $input['page_ids'] : array() );
	$out['banner_page_ids'] = cmnr_clean_page_ids( isset( $input['banner_page_ids'] ) ? $input['banner_page_ids'] : array() );
	if ( $out['corner'] && 'selected' === $out['pages'] && ! $out['page_ids'] ) {
		add_settings_error( CMNR_OPTION, 'cmnr_pages', __( 'You chose "Only the pages I pick" for the corner menorah but did not pick any pages, so it will not show anywhere.', 'chanukah-menorah' ), 'warning' );
	}
	if ( $out['banner'] && 'selected' === $out['banner_pages'] && ! $out['banner_page_ids'] ) {
		add_settings_error( CMNR_OPTION, 'cmnr_banner_pages', __( 'You chose "Only the pages I pick" for the banner but did not pick any pages, so it will not show anywhere.', 'chanukah-menorah' ), 'warning' );
	}

	$time = cmnr_clean_time( isset( $input['switch_time'] ) ? $input['switch_time'] : '' );
	if ( '' === $time ) {
		add_settings_error( CMNR_OPTION, 'cmnr_time', __( 'The evening time was not valid, so it was set back to 17:00.', 'chanukah-menorah' ), 'warning' );
		$time = '17:00';
	}
	$out['switch_time'] = $time;

	$message        = isset( $input['message'] ) && is_string( $input['message'] ) ? sanitize_text_field( $input['message'] ) : '';
	$out['message'] = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 80 ) : substr( $message, 0, 80 );

	foreach ( array( 'circle_color', 'text_color' ) as $key ) {
		$color       = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_hex_color( trim( $input[ $key ] ) ) : '';
		$out[ $key ] = $color ? strtolower( $color ) : $out[ $key ];
	}

	return $out;
}

/**
 * Clean a list of picked pages: 'front' (the home page) or IDs of published pages.
 * Anything else is dropped.
 *
 * @param mixed $picked Raw list.
 * @return string[]
 */
function cmnr_clean_page_ids( $picked ) {
	$out    = array();
	$picked = is_array( $picked ) ? array_slice( $picked, 0, 500 ) : array();
	foreach ( $picked as $value ) {
		if ( 'front' === $value ) {
			$out[] = 'front';
			continue;
		}
		$id = is_scalar( $value ) ? absint( $value ) : 0;
		if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
			$out[] = (string) $id;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * The evening switch time in minutes after midnight.
 *
 * @param array $s Settings.
 * @return int
 */
function cmnr_switch_minutes( $s ) {
	$time = cmnr_clean_time( $s['switch_time'] );
	$time = $time ? $time : '17:00';
	return (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
}

/**
 * The admin-only test night, or null when no override applies to this visitor.
 *
 * Only users who can manage options see the override, so visitors always get the real date.
 *
 * @return int|null
 */
function cmnr_test_night() {
	$s = cmnr_get_settings();
	if ( 'off' === $s['test_night'] || ! current_user_can( 'manage_options' ) ) {
		return null;
	}
	return max( 0, min( 8, (int) $s['test_night'] ) );
}

/**
 * Work out what to show on this request, in the site's time zone.
 *
 * The browser recalculates with the visitor's own clock, so this is the no-JavaScript
 * fallback and the decision of whether to print anything at all.
 *
 * @return array{show:bool,night:int,off:bool}
 */
function cmnr_state() {
	static $state = null;
	if ( null !== $state ) {
		return $state;
	}
	$s    = cmnr_get_settings();
	$test = cmnr_test_night();
	if ( null !== $test ) {
		$state = array(
			'show'  => true,
			'night' => $test,
			'off'   => 0 === $test && 'hide' === $s['outside'],
		);
		return $state;
	}

	$now     = current_datetime();
	$today   = $now->format( 'Y-m-d' );
	$minutes = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
	$night   = cmnr_night_on( $today, $minutes, $s['timing'], cmnr_switch_minutes( $s ) );

	if ( $night > 0 || 'unlit' === $s['outside'] ) {
		$state = array(
			'show'  => true,
			'night' => $night,
			'off'   => false,
		);
	} else {
		// Visitors in other time zones may already (or still) be in Chanukah: print it hidden
		// near the holiday and let the script reveal it. Far from the holiday, print nothing.
		$state = array(
			'show'  => cmnr_near_chanukah( $today ),
			'night' => 0,
			'off'   => true,
		);
	}
	return $state;
}

/**
 * Whether the automatic corner menorah or top banner should appear on this request.
 *
 * @param string $which corner or banner.
 * @return bool
 */
function cmnr_should_auto( $which ) {
	static $cache = array();
	if ( isset( $cache[ $which ] ) ) {
		return $cache[ $which ];
	}
	$cache[ $which ] = false;
	if ( ! in_array( $which, array( 'corner', 'banner' ), true ) ) {
		return false;
	}
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}
	$s = cmnr_get_settings();
	if ( empty( $s['enabled'] ) || empty( $s[ $which ] ) ) {
		return false;
	}
	$pages = 'banner' === $which ? $s['banner_pages'] : $s['pages'];
	$ids   = 'banner' === $which ? $s['banner_page_ids'] : $s['page_ids'];
	if ( 'front' === $pages && ! is_front_page() ) {
		return false;
	}
	if ( 'selected' === $pages && ! cmnr_on_picked_page( $ids ) ) {
		return false;
	}
	$state = cmnr_state();
	if ( ! $state['show'] ) {
		return false;
	}
	/**
	 * Filter whether the corner or banner menorah shows on this page.
	 *
	 * @param bool   $show  Whether to show it.
	 * @param string $which corner or banner.
	 */
	$cache[ $which ] = (bool) apply_filters( 'cmnr_show_menorah', true, $which );
	return $cache[ $which ];
}

/**
 * Whether the current request is one of the picked pages.
 *
 * @param mixed $picked 'front' and page IDs.
 * @return bool
 */
function cmnr_on_picked_page( $picked ) {
	$picked = is_array( $picked ) ? $picked : array();
	if ( in_array( 'front', $picked, true ) && is_front_page() ) {
		return true;
	}
	$ids = array_values( array_filter( array_map( 'absint', $picked ) ) );
	return $ids && is_page( $ids );
}

/**
 * Register (not enqueue) front-end assets.
 */
function cmnr_register_assets() {
	wp_register_style( 'chanukah-menorah', CMNR_URL . 'assets/menorah.css', array(), CMNR_VERSION );
	wp_register_script(
		'chanukah-menorah',
		CMNR_URL . 'assets/menorah.js',
		array(),
		CMNR_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'cmnr_register_assets', 5 );
add_action( 'admin_enqueue_scripts', 'cmnr_register_assets', 5 );

/**
 * Enqueue assets only on pages that show the menorah.
 */
function cmnr_enqueue_assets() {
	if ( cmnr_should_auto( 'corner' ) || cmnr_should_auto( 'banner' ) ) {
		cmnr_enqueue();
	}
}

/**
 * Enqueue the style (with the chosen colors) and the script.
 */
function cmnr_enqueue() {
	static $done = false;
	wp_enqueue_style( 'chanukah-menorah' );
	wp_enqueue_script( 'chanukah-menorah' );
	if ( $done ) {
		return;
	}
	$done = true;
	$s    = cmnr_get_settings();
	$bg   = sanitize_hex_color( $s['circle_color'] );
	$ink  = sanitize_hex_color( $s['text_color'] );
	// Both values are validated #rgb/#rrggbb hex colors, so they are safe inside CSS.
	wp_add_inline_style( 'chanukah-menorah', '.cmnr{--cmnr-bg:' . ( $bg ? $bg : '#f6e3a1' ) . ';--cmnr-ink:' . ( $ink ? $ink : '#1d3f8a' ) . '}' );
}
add_action( 'wp_enqueue_scripts', 'cmnr_enqueue_assets' );

/**
 * The settings the script needs, as a JSON string for a data attribute.
 *
 * @param array    $s     Settings.
 * @param int|null $force Fixed night (admin test or preview), or null for the real date.
 * @return string
 */
function cmnr_script_config( $s, $force ) {
	$year = (int) current_datetime()->format( 'Y' );
	return (string) wp_json_encode(
		array(
			'starts'  => array( cmnr_first_night( $year - 1 ), cmnr_first_night( $year ), cmnr_first_night( $year + 1 ) ),
			'timing'  => $s['timing'],
			'switch'  => cmnr_switch_minutes( $s ),
			'outside' => $s['outside'],
			'force'   => null === $force ? -1 : (int) $force,
			/* translators: %d: night number, 1 to 8. */
			'caption' => __( 'Night %d of 8', 'chanukah-menorah' ),
			/* translators: %d: number of candles lit, 1 to 8. */
			'label'   => __( 'A Chanukah menorah with the shammash and %d candles lit', 'chanukah-menorah' ),
			'unlit'   => __( 'A Chanukah menorah, unlit', 'chanukah-menorah' ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	);
}

/**
 * The accessible label for a night.
 *
 * @param int $night Night 0 to 8.
 * @return string
 */
function cmnr_label( $night ) {
	if ( $night < 1 ) {
		return __( 'A Chanukah menorah, unlit', 'chanukah-menorah' );
	}
	/* translators: %d: number of candles lit, 1 to 8. */
	return sprintf( __( 'A Chanukah menorah with the shammash and %d candles lit', 'chanukah-menorah' ), $night );
}

/**
 * Build the menorah SVG for a night. Candle slots are numbered 1 (far right) to 8 (far left),
 * because candles are added from right to left and lit newest (leftmost) first.
 *
 * @param int $night Night 0 to 8.
 * @param int $uid   Unique number for gradient ids on this page.
 * @return string
 */
function cmnr_svg( $night, $uid ) {
	$m = 'cmnr-m' . $uid;
	$f = 'cmnr-f' . $uid;
	$g = 'cmnr-g' . $uid;

	$svg  = '<svg class="cmnr__svg" viewBox="0 8 220 156" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">';
	$svg .= '<defs>';
	$svg .= '<linearGradient id="' . $m . '" x1="0" y1="0" x2="1" y2="0"><stop class="cmnr__s1" offset="0"/><stop class="cmnr__s2" offset=".45"/><stop class="cmnr__s3" offset="1"/></linearGradient>';
	$svg .= '<radialGradient id="' . $f . '" cx=".5" cy=".75" r=".7"><stop offset="0" stop-color="#fffbe6"/><stop offset=".35" stop-color="#ffd84d"/><stop offset=".8" stop-color="#ff8a1c"/><stop offset="1" stop-color="#ff6a00" stop-opacity="0"/></radialGradient>';
	$svg .= '<radialGradient id="' . $g . '"><stop offset="0" stop-color="#ffd36b" stop-opacity=".55"/><stop offset="1" stop-color="#ffd36b" stop-opacity="0"/></radialGradient>';
	$svg .= '</defs>';

	// Arms, stem and base.
	$metal = 'url(#' . $m . ')';
	$svg  .= '<g class="cmnr__metal" fill="none" stroke="' . $metal . '" stroke-width="5" stroke-linecap="round">';
	foreach ( array( 22, 44, 66, 88 ) as $dx ) {
		$ry   = 16 + $dx * 0.42;
		$svg .= '<path d="M' . ( 110 - $dx ) . ' 92 A' . $dx . ' ' . $ry . ' 0 0 0 ' . ( 110 + $dx ) . ' 92"/>';
	}
	$svg .= '</g>';
	$svg .= '<rect x="106" y="74" width="8" height="74" rx="2" fill="' . $metal . '"/>';
	$svg .= '<path d="M86 160 Q110 140 134 160 Z" fill="' . $metal . '"/>';
	$svg .= '<rect x="80" y="158" width="60" height="5" rx="2.5" fill="' . $metal . '"/>';

	// Cups and candles. Left to right: slots 8,7,6,5, shammash, 4,3,2,1.
	$xs       = array( 8 => 22, 7 => 44, 6 => 66, 5 => 88, 4 => 132, 3 => 154, 2 => 176, 1 => 198 );
	$xs['s']  = 110;
	$lit_any  = $night > 0;
	foreach ( $xs as $slot => $x ) {
		$shammash = 's' === $slot;
		$top      = $shammash ? 70 : 90; // Cup top.
		$classes  = array( 'cmnr__slot', 'cmnr__slot--' . $slot );
		if ( $shammash ) {
			if ( $lit_any ) {
				$classes[] = 'is-lit';
				$classes[] = 'cmnr-o0';
			}
		} elseif ( $lit_any && $slot <= $night ) {
			$classes[] = 'is-lit';
			$classes[] = 'cmnr-o' . ( $night - $slot + 1 ); // Newest candle (highest slot) lights first.
		} elseif ( $lit_any ) {
			$classes[] = 'is-empty';
		}
		$svg .= '<g class="' . esc_attr( implode( ' ', $classes ) ) . '" data-slot="' . esc_attr( (string) $slot ) . '">';
		$svg .= '<path class="cmnr__cup" d="M' . ( $x - 7 ) . ' ' . $top . ' h14 l-3 7 h-8 z" fill="' . $metal . '"/>';
		$svg .= '<rect class="cmnr__candle" x="' . ( $x - 4 ) . '" y="' . ( $top - 26 ) . '" width="8" height="26" rx="1.5"/>';
		$svg .= '<path class="cmnr__wick" d="M' . $x . ' ' . ( $top - 26 ) . ' v-3"/>';
		$svg .= '<g class="cmnr__fl">';
		$svg .= '<circle class="cmnr__glow" cx="' . $x . '" cy="' . ( $top - 36 ) . '" r="15" fill="url(#' . $g . ')"/>';
		$svg .= '<path class="cmnr__flame" d="M' . $x . ' ' . ( $top - 46 ) . ' C' . ( $x + 3 ) . ' ' . ( $top - 39 ) . ' ' . ( $x + 6 ) . ' ' . ( $top - 34 ) . ' ' . $x . ' ' . ( $top - 27 ) . ' C' . ( $x - 6 ) . ' ' . ( $top - 34 ) . ' ' . ( $x - 3 ) . ' ' . ( $top - 39 ) . ' ' . $x . ' ' . ( $top - 46 ) . ' Z" fill="url(#' . $f . ')"/>';
		$svg .= '</g></g>';
	}

	$svg .= '</svg>';
	return $svg;
}

/**
 * Build the menorah markup. All dynamic values are whitelisted and escaped.
 *
 * @param string   $context corner, banner, inline or preview.
 * @param int|null $force   Fixed night for admin previews, or null.
 * @param array    $args    placed: banner placed in content by the shortcode; message: text to use instead of the setting.
 * @return string
 */
function cmnr_markup( $context, $force = null, $args = array() ) {
	static $uid = 0;
	++$uid;

	$s       = cmnr_get_settings();
	$placed  = ! empty( $args['placed'] );
	$message = isset( $args['message'] ) && is_string( $args['message'] ) ? $args['message'] : $s['message'];
	if ( null === $force ) {
		$state = cmnr_state();
		$night = $state['night'];
		$off   = $state['off'];
		$force = cmnr_test_night();
	} else {
		$night = $force;
		$off   = false;
	}

	$classes = array( 'cmnr', 'cmnr--' . $context, 'cmnr--' . $s['size'], 'cmnr--' . $s['metal'], 'cmnr--c-' . $s['candles'], 'cmnr--speed-' . $s['speed'] );
	if ( 'circle' === $s['backdrop'] && 'banner' !== $context ) {
		$classes[] = 'cmnr--circle';
	}
	if ( 'corner' === $context ) {
		$classes[] = 'cmnr--' . $s['position'];
		if ( ! empty( $s['hide_mobile'] ) ) {
			$classes[] = 'cmnr--hide-mobile';
		}
	}
	if ( $night < 1 ) {
		$classes[] = 'is-unlit';
	} else {
		$classes[] = 'cmnr--n' . (int) $night; // Sets the lighting timing for this many candles.
	}
	if ( $off ) {
		$classes[] = 'is-off';
	}
	if ( $placed ) {
		$classes[] = 'cmnr--placed';
	}
	$closable = ! $placed && ! empty( $s['closable'] ) && in_array( $context, array( 'corner', 'banner' ), true );

	$html  = '<span class="' . esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ) . '"';
	$html .= ' data-cmnr="' . esc_attr( cmnr_script_config( $s, $force ) ) . '" data-night="' . (int) $night . '"';
	$html .= $closable ? ' data-cmnr-closable="' . esc_attr( $context ) . '"' : '';
	$html .= '>';

	$html .= '<span class="cmnr__inner">';
	$art = '<span class="cmnr__art" role="img" aria-label="' . esc_attr( cmnr_label( $night ) ) . '">' . cmnr_svg( $night, $uid ) . '</span>';
	if ( ! empty( $s['replay'] ) || 'preview' === $context ) {
		$art = '<button type="button" class="cmnr__replay" title="' . esc_attr__( 'Click to light the menorah again', 'chanukah-menorah' ) . '">' . $art . '</button>';
	}
	$html .= $art;

	$is_banner = 'banner' === $context;
	if ( $is_banner || '' !== $message ) {
		$html .= '<span class="cmnr__text">';
		if ( '' !== $message ) {
			$html .= '<span class="cmnr__greet">' . esc_html( $message ) . '</span>';
		}
		if ( $is_banner ) {
			/* translators: %d: night number, 1 to 8. */
			$caption = $night > 0 ? sprintf( __( 'Night %d of 8', 'chanukah-menorah' ), $night ) : '';
			$html   .= '<span class="cmnr__night">' . esc_html( $caption ) . '</span>';
		}
		$html .= '</span>';
	}
	$html .= '</span>';

	if ( $closable ) {
		$html .= '<button type="button" class="cmnr__close" aria-label="' . esc_attr__( 'Hide the menorah', 'chanukah-menorah' ) . '">&times;</button>';
	}

	$html .= '</span>';
	return $html;
}

/**
 * Print the banner at the top of the page (themes that support wp_body_open).
 */
function cmnr_render_banner() {
	static $done = false;
	$s = cmnr_get_settings();
	if ( $done || ! cmnr_should_auto( 'banner' ) ) {
		return;
	}
	$done = true;
	echo cmnr_markup( 'banner' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cmnr_markup().
}
add_action( 'wp_body_open', 'cmnr_render_banner' );

/**
 * Print the corner menorah, and the banner on themes without wp_body_open
 * (the script then moves it to the top of the page).
 */
function cmnr_render_footer() {
	if ( ! did_action( 'wp_body_open' ) ) {
		cmnr_render_banner();
	}
	if ( cmnr_should_auto( 'corner' ) ) {
		// The banner already says the message, so the corner leaves it out on pages with both.
		$args = cmnr_should_auto( 'banner' ) ? array( 'message' => '' ) : array();
		echo cmnr_markup( 'corner', null, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in cmnr_markup().
	}
}
add_action( 'wp_footer', 'cmnr_render_footer' );

/**
 * Shortcode: [chanukah_menorah] places a menorah inside content.
 *
 * Attributes:
 * - style="banner" shows the full banner (menorah, message, night) instead of the menorah alone.
 * - message="..." uses this text instead of the message from the settings. message="" shows none.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function cmnr_shortcode( $atts = array() ) {
	$s     = cmnr_get_settings();
	$state = cmnr_state();
	if ( empty( $s['enabled'] ) || ! $state['show'] || is_feed() ) {
		return '';
	}
	$atts = is_array( $atts ) ? $atts : array();
	$args = array();
	if ( isset( $atts['message'] ) && is_string( $atts['message'] ) ) {
		$message         = sanitize_text_field( $atts['message'] );
		$args['message'] = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 80 ) : substr( $message, 0, 80 );
	}
	$banner = isset( $atts['style'] ) && 'banner' === sanitize_key( $atts['style'] );
	cmnr_enqueue();
	if ( $banner ) {
		$args['placed'] = true;
		return cmnr_markup( 'banner', null, $args );
	}
	return cmnr_markup( 'inline', null, $args );
}
add_shortcode( 'chanukah_menorah', 'cmnr_shortcode' );

/**
 * Shortcode: [chanukah_banner] is short for [chanukah_menorah style="banner"].
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function cmnr_banner_shortcode( $atts = array() ) {
	$atts          = is_array( $atts ) ? $atts : array();
	$atts['style'] = 'banner';
	return cmnr_shortcode( $atts );
}
add_shortcode( 'chanukah_banner', 'cmnr_banner_shortcode' );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
}
