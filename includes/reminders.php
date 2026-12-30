<?php
/**
 * The daily check: reminds the business about complaints close to their date, and deletes old closed ones if asked to.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'dcdesk_daily', 'dcdesk_run_daily' );

/**
 * The reminder a complaint has reached. Each one is sent once. If the daily check misses a day, the next
 * check still sees a reminder that has not gone out.
 *
 * @param array  $row   Complaint.
 * @param string $today Y-m-d, today if left out.
 * @return string Empty if no reminder has been reached.
 */
function dcdesk_reminder_stage( $row, $today = '' ) {
	if ( '' !== $row['acknowledged'] ) {
		// Acknowledged but still open: a nudge for every 30 days.
		$months = (int) floor( -dcdesk_days_until( $row['received'], $today ) / 30 );
		return $months > 0 ? 'open|' . $row['received'] . '|' . $months : '';
	}
	if ( '' === $row['due'] ) {
		return '';
	}
	$left = dcdesk_days_until( $row['due'], $today );
	foreach ( array( -1, 0, 1, 3, 7, 14 ) as $day ) {
		if ( $left <= $day ) {
			// The date is part of the stage, so correcting it starts the reminders again.
			return 'due|' . $row['due'] . '|' . $day;
		}
	}
	return '';
}

/**
 * Sends at most one reminder email per check, and none when nothing new is close.
 */
function dcdesk_run_daily() {
	$options = dcdesk_options();
	$lines   = array();
	$stages  = array();
	foreach ( dcdesk_all( true ) as $row ) {
		$stage = dcdesk_reminder_stage( $row );
		if ( '' === $stage || get_post_meta( $row['id'], '_dcdesk_reminded', true ) === $stage ) {
			continue;
		}
		$stages[ $row['id'] ] = $stage;
		if ( '' !== $row['acknowledged'] ) {
			/* translators: 1: complaint reference, 2: number of days. */
			$lines[] = sprintf( __( '%1$s has been open for %2$d days. Has the person been told how it is going?', 'kettle-ledger-data-complaints-desk' ), $row['ref'], -dcdesk_days_until( $row['received'] ) );
		} else {
			$status = dcdesk_status( $row );
			/* translators: 1: complaint reference, 2: status, 3: date. */
			$lines[] = sprintf( __( '%1$s: %2$s (day 30 is %3$s).', 'kettle-ledger-data-complaints-desk' ), $row['ref'], $status[1], dcdesk_show_date( $row['due'] ) );
		}
	}
	if ( $lines ) {
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=dcdesk' );
		$sent    = wp_mail( $options['email'], __( 'Data protection complaints that need attention', 'kettle-ledger-data-complaints-desk' ), implode( "\n", $lines ) );
		// If the email could not be sent, nothing is marked, so the next check tries again.
		if ( $sent ) {
			foreach ( $stages as $id => $stage ) {
				update_post_meta( $id, '_dcdesk_reminded', $stage );
			}
		}
	}
	if ( (int) $options['keep_years'] > 0 ) {
		$cutoff = dcdesk_parse_date( dcdesk_today() )->modify( '-' . (int) $options['keep_years'] . ' years' )->format( 'Y-m-d' );
		foreach ( dcdesk_all() as $row ) {
			if ( '' !== $row['closed'] && $row['closed'] < $cutoff ) {
				wp_delete_post( $row['id'], true );
			}
		}
	}
}
