<?php
/**
 * Hebrew calendar math for Chanukah. No PHP extensions and no outside services.
 *
 * Uses the fixed arithmetic rules of the Hebrew calendar (molad of Tishrei and the
 * postponement rules), the same rules printed calendars use. Checked against PHP's
 * calendar extension for every year from 1900 to 2300.
 *
 * @package ChanukahMenorah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Days from the Hebrew epoch to the molad-based start of a Hebrew year, with the
 * "molad zaken" and "lo ADU Rosh" postponements folded in.
 *
 * @param int $year Hebrew year.
 * @return int
 */
function cmnr_hebrew_elapsed_days( $year ) {
	$months = intdiv( 235 * $year - 234, 19 );
	$parts  = 12084 + 13753 * $months;
	$days   = 29 * $months + intdiv( $parts, 25920 );
	if ( ( 3 * ( $days + 1 ) ) % 7 < 3 ) {
		++$days;
	}
	return $days;
}

/**
 * Julian Day Number of Rosh Hashanah (1 Tishrei) of a Hebrew year.
 *
 * @param int $year Hebrew year.
 * @return int
 */
function cmnr_rosh_hashanah_jd( $year ) {
	$prev = cmnr_hebrew_elapsed_days( $year - 1 );
	$cur = cmnr_hebrew_elapsed_days( $year );
	$next = cmnr_hebrew_elapsed_days( $year + 1 );
	$fix  = 0;
	if ( 356 === $next - $cur ) {
		$fix = 2;
	} elseif ( 382 === $cur - $prev ) {
		$fix = 1;
	}
	return 347998 + $cur + $fix;
}

/**
 * Gregorian date (Y-m-d) of the evening the first candle is lit, for the Chanukah
 * that falls in late November or December of a Gregorian year.
 *
 * That evening is the day before 25 Kislev. Kislev 25 is Rosh Hashanah plus 30 days
 * of Tishrei, plus Cheshvan (30 days in a 355 or 385 day year, else 29), plus 24.
 *
 * @param int $gregorian_year Gregorian year.
 * @return string
 */
function cmnr_first_night( $gregorian_year ) {
	static $cache = array();
	$gregorian_year = (int) $gregorian_year;
	if ( isset( $cache[ $gregorian_year ] ) ) {
		return $cache[ $gregorian_year ];
	}
	$hebrew   = $gregorian_year + 3761;
	$rh       = cmnr_rosh_hashanah_jd( $hebrew );
	$length   = cmnr_rosh_hashanah_jd( $hebrew + 1 ) - $rh;
	$cheshvan = ( 5 === $length % 10 ) ? 30 : 29;
	$eve_jd   = $rh + 30 + $cheshvan + 24 - 1;

	// Julian Day 2440588 is 1970-01-01.
	$cache[ $gregorian_year ] = gmdate( 'Y-m-d', ( $eve_jd - 2440588 ) * 86400 );
	return $cache[ $gregorian_year ];
}

/**
 * Night of Chanukah (1 to 8) for a local date and time, or 0 outside Chanukah.
 *
 * Evening timing: the first candle is lit on the evening of the start date; before the
 * switch time the menorah still shows the previous night's candles.
 * Date timing: the night that begins on a date is shown all day on that date.
 *
 * @param string $ymd     Local date, Y-m-d.
 * @param int    $minutes Local minutes after midnight.
 * @param string $timing  evening or date.
 * @param int    $switch  Evening switch time in minutes after midnight.
 * @return int
 */
function cmnr_night_on( $ymd, $minutes, $timing, $switch ) {
	$year  = (int) substr( $ymd, 0, 4 );
	$today = strtotime( $ymd . ' 00:00:00 UTC' );
	foreach ( array( $year - 1, $year ) as $y ) {
		$days  = (int) round( ( $today - strtotime( cmnr_first_night( $y ) . ' 00:00:00 UTC' ) ) / 86400 );
		$night = ( 'date' === $timing || $minutes >= $switch ) ? $days + 1 : $days;
		if ( $night >= 1 && $night <= 8 ) {
			return $night;
		}
	}
	return 0;
}

/**
 * Whether a date is within a day of Chanukah, so a visitor in another time zone could be in it.
 *
 * @param string $ymd Date, Y-m-d.
 * @return bool
 */
function cmnr_near_chanukah( $ymd ) {
	$year  = (int) substr( $ymd, 0, 4 );
	$today = strtotime( $ymd . ' 00:00:00 UTC' );
	foreach ( array( $year - 1, $year ) as $y ) {
		$days = (int) round( ( $today - strtotime( cmnr_first_night( $y ) . ' 00:00:00 UTC' ) ) / 86400 );
		if ( $days >= -1 && $days <= 9 ) {
			return true;
		}
	}
	return false;
}
