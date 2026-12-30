<?php
/**
 * Runs when the plugin is deleted. Settings go; complaint records stay, because a business may need them
 * to show how it dealt with complaints. Delete them from the log first if you want them gone.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dcdesk_options' );
wp_clear_scheduled_hook( 'dcdesk_daily' );
