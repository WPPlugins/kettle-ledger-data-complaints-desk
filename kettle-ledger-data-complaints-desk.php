<?php
/**
 * Plugin Name:       Kettle & Ledger Data Complaints Desk
 * Description:       A data protection complaints form, a private log with the 30-day acknowledgement date worked out, and privacy notice wording. Made for the UK rule that started on 19 June 2026.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            kettleandledger
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kettle-ledger-data-complaints-desk
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DCDESK_VERSION', '1.0.0' );
define( 'DCDESK_FILE', __FILE__ );
define( 'DCDESK_TYPE', 'dcdesk_complaint' );
define( 'DCDESK_CAP', 'manage_options' );

require_once __DIR__ . '/includes/dates.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/form.php';
require_once __DIR__ . '/includes/privacy.php';
require_once __DIR__ . '/includes/reminders.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
	require_once __DIR__ . '/includes/settings.php';
}

register_activation_hook( __FILE__, 'dcdesk_activate' );
register_deactivation_hook( __FILE__, 'dcdesk_deactivate' );

/**
 * Schedules the daily check for complaints that are close to their date.
 */
function dcdesk_activate() {
	if ( ! wp_next_scheduled( 'dcdesk_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'dcdesk_daily' );
	}
}

/**
 * Stops the daily check. Complaints are kept.
 */
function dcdesk_deactivate() {
	wp_clear_scheduled_hook( 'dcdesk_daily' );
}

/**
 * Settings, with defaults filled in.
 *
 * @return array
 */
function dcdesk_options() {
	$saved = get_option( 'dcdesk_options', array() );
	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'business'   => get_bloginfo( 'name' ),
			'email'      => get_option( 'admin_email' ),
			'other_ways' => '',
			'page_id'    => 0,
			'auto_ack'   => 1,
			'keep_years' => 0,
		)
	);
}
