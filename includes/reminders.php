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
 * Sends at most one reminder email a day, and none when nothing is close.
 */
function dcdesk_run_daily() {
	$options = dcdesk_options();
	$lines   = array();
	foreach ( dcdesk_all( true ) as $row ) {
		if ( '' !== $row['acknowledged'] ) {
			// Acknowledged but still open: a nudge every 30 days.
			$age = -dcdesk_days_until( $row['received'] );
			if ( $age > 0 && 0 === $age % 30 ) {
				/* translators: 1: complaint reference, 2: number of days. */
				$lines[] = sprintf( __( '%1$s has been open for %2$d days. Has the person been told how it is going?', 'kettle-ledger-data-complaints-desk' ), $row['ref'], $age );
			}
			continue;
		}
		$left = dcdesk_days_until( $row['due'] );
		if ( in_array( $left, array( 14, 7, 3, 1, 0, -1 ), true ) ) {
			$status = dcdesk_status( $row );
			/* translators: 1: complaint reference, 2: status, 3: date. */
			$lines[] = sprintf( __( '%1$s: %2$s (day 30 is %3$s).', 'kettle-ledger-data-complaints-desk' ), $row['ref'], $status[1], dcdesk_show_date( $row['due'] ) );
		}
	}
	if ( $lines ) {
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=dcdesk' );
		wp_mail( $options['email'], __( 'Data protection complaints that need attention', 'kettle-ledger-data-complaints-desk' ), implode( "\n", $lines ) );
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
