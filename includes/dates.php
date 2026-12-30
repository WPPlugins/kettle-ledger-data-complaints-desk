<?php
/**
 * Works out the last day to acknowledge a complaint.
 *
 * The ICO counts the 30 days from the day after the complaint arrives. If day 30 is a weekend or
 * public holiday, the ICO allows until the next working day. This plugin shows the plain day-30 date
 * as the target, because it is never later than the ICO's own date and needs no holiday list.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Day 30, counting the day after receipt as day 1.
 *
 * @param string $received Date received, Y-m-d.
 * @return string Y-m-d, or an empty string if the date is not valid.
 */
function dcdesk_due_date( $received ) {
	$date = dcdesk_parse_date( $received );
	return $date ? $date->modify( '+30 days' )->format( 'Y-m-d' ) : '';
}

/**
 * Reads a strict Y-m-d date.
 *
 * @param string $value Date.
 * @return DateTimeImmutable|false
 */
function dcdesk_parse_date( $value ) {
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $value, new DateTimeZone( 'UTC' ) );
	return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $date : false;
}

/**
 * Today in the site's own time zone.
 *
 * @return string Y-m-d.
 */
function dcdesk_today() {
	return current_time( 'Y-m-d' );
}

/**
 * Whole days from today to a date. Negative once the date has passed.
 *
 * @param string $date  Y-m-d.
 * @param string $today Y-m-d, today if left out.
 * @return int
 */
function dcdesk_days_until( $date, $today = '' ) {
	$to   = dcdesk_parse_date( $date );
	$from = dcdesk_parse_date( $today ? $today : dcdesk_today() );
	return ( $to && $from ) ? (int) $from->diff( $to )->format( '%r%a' ) : 0;
}

/**
 * A date the way the site shows dates.
 *
 * @param string $date Y-m-d.
 * @return string
 */
function dcdesk_show_date( $date ) {
	$parsed = dcdesk_parse_date( $date );
	return $parsed ? date_i18n( get_option( 'date_format' ), $parsed->getTimestamp() ) : '';
}
