<?php
/**
 * The complaints log: list, single complaint, add one by hand, download as a spreadsheet.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'dcdesk_menu' );
add_action( 'admin_enqueue_scripts', 'dcdesk_admin_style' );
add_action( 'admin_post_dcdesk_add', 'dcdesk_action_add' );
add_action( 'admin_post_dcdesk_update', 'dcdesk_action_update' );
add_action( 'admin_post_dcdesk_csv', 'dcdesk_action_csv' );

/**
 * Adds the menu, with a count of complaints not yet acknowledged.
 */
function dcdesk_menu() {
	$waiting = 0;
	if ( current_user_can( DCDESK_CAP ) ) {
		foreach ( dcdesk_all( true ) as $row ) {
			$waiting += '' === $row['acknowledged'] ? 1 : 0;
		}
	}
	$label = esc_html__( 'Data complaints', 'kettle-ledger-data-complaints-desk' );
	if ( $waiting ) {
		$label .= ' <span class="awaiting-mod"><span class="pending-count">' . number_format_i18n( $waiting ) . '</span></span>';
	}
	add_menu_page( __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ), $label, DCDESK_CAP, 'dcdesk', 'dcdesk_page_log', 'dashicons-privacy', 58 );
	add_submenu_page( 'dcdesk', __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ), __( 'Complaints log', 'kettle-ledger-data-complaints-desk' ), DCDESK_CAP, 'dcdesk', 'dcdesk_page_log' );
	add_submenu_page( 'dcdesk', __( 'Add a complaint', 'kettle-ledger-data-complaints-desk' ), __( 'Add a complaint', 'kettle-ledger-data-complaints-desk' ), DCDESK_CAP, 'dcdesk-add', 'dcdesk_page_add' );
	add_submenu_page( 'dcdesk', __( 'Set up data complaints', 'kettle-ledger-data-complaints-desk' ), __( 'Set up', 'kettle-ledger-data-complaints-desk' ), DCDESK_CAP, 'dcdesk-setup', 'dcdesk_page_setup' );
}

/**
 * Loads the admin stylesheet on this plugin's pages only.
 *
 * @param string $hook Current page.
 */
function dcdesk_admin_style( $hook ) {
	if ( false !== strpos( $hook, 'dcdesk' ) ) {
		wp_enqueue_style( 'dcdesk-admin', plugins_url( 'assets/admin.css', DCDESK_FILE ), array(), DCDESK_VERSION );
	}
}

/**
 * Stops anyone without permission.
 *
 * @param string $action Nonce action.
 */
function dcdesk_guard( $action ) {
	if ( ! current_user_can( DCDESK_CAP ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'kettle-ledger-data-complaints-desk' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( $action );
}

/**
 * Goes back to a log page with a short message.
 *
 * @param string $message Message key.
 * @param int    $id      Complaint to show, or 0 for the list.
 * @param string $page    Page slug.
 */
function dcdesk_back( $message, $id = 0, $page = 'dcdesk' ) {
	$args = array(
		'page'       => $page,
		'dcdesk_msg' => $message,
	);
	if ( $id ) {
		$args['complaint'] = $id;
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

/**
 * Shows the short message after an action.
 */
function dcdesk_show_message() {
	// Only picks one of these fixed messages, so it needs no nonce.
	$key  = isset( $_GET['dcdesk_msg'] ) ? sanitize_key( wp_unslash( $_GET['dcdesk_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$good = array(
		'added'    => __( 'Complaint added.', 'kettle-ledger-data-complaints-desk' ),
		'updated'  => __( 'Complaint updated.', 'kettle-ledger-data-complaints-desk' ),
		'sent'     => __( 'Acknowledgement email handed to the mail server.', 'kettle-ledger-data-complaints-desk' ),
		'deleted'  => __( 'Complaint deleted.', 'kettle-ledger-data-complaints-desk' ),
		'saved'    => __( 'Settings saved.', 'kettle-ledger-data-complaints-desk' ),
		'pagemade' => __( 'A draft page with the form has been made. Look it over, then publish it.', 'kettle-ledger-data-complaints-desk' ),
	);
	$bad  = array(
		'missing' => __( 'Enter a name, what the complaint is about, and a valid date that is not in the future.', 'kettle-ledger-data-complaints-desk' ),
		'date'    => __( 'That date is not valid. It must be between the day the complaint arrived and today.', 'kettle-ledger-data-complaints-desk' ),
		'outcome' => __( 'Write what you told the person before closing the complaint.', 'kettle-ledger-data-complaints-desk' ),
		'nosend'  => __( 'The email could not be sent. Check that your site can send email, or acknowledge the complaint another way and record the date.', 'kettle-ledger-data-complaints-desk' ),
		'email'   => __( 'That email address is not valid, so the old one was kept.', 'kettle-ledger-data-complaints-desk' ),
	);
	if ( isset( $good[ $key ] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $good[ $key ] ) . '</p></div>';
	} elseif ( isset( $bad[ $key ] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $bad[ $key ] ) . '</p></div>';
	}
}

/**
 * The log, or one complaint.
 */
function dcdesk_page_log() {
	if ( ! current_user_can( DCDESK_CAP ) ) {
		return;
	}
	$id  = isset( $_GET['complaint'] ) ? absint( $_GET['complaint'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$row = $id ? dcdesk_get( $id ) : false;
	echo '<div class="wrap dcdesk-admin">';
	if ( $row ) {
		dcdesk_single( $row );
		echo '</div>';
		return;
	}
	$rows = dcdesk_all();
	echo '<h1 class="wp-heading-inline">' . esc_html__( 'Data complaints', 'kettle-ledger-data-complaints-desk' ) . '</h1> ';
	echo '<a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=dcdesk-add' ) ) . '">' . esc_html__( 'Add a complaint', 'kettle-ledger-data-complaints-desk' ) . '</a> ';
	if ( $rows ) {
		echo '<a class="page-title-action" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=dcdesk_csv' ), 'dcdesk_csv' ) ) . '">' . esc_html__( 'Download the log (CSV)', 'kettle-ledger-data-complaints-desk' ) . '</a>';
	}
	echo '<hr class="wp-header-end">';
	dcdesk_show_message();
	$options = dcdesk_options();
	if ( ! $options['page_id'] || 'publish' !== get_post_status( $options['page_id'] ) ) {
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Your complaints form is not on a published page yet.', 'kettle-ledger-data-complaints-desk' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=dcdesk-setup' ) ) . '">' . esc_html__( 'Set it up', 'kettle-ledger-data-complaints-desk' ) . '</a></p></div>';
	}
	if ( ! $rows ) {
		echo '<div class="dcdesk-box"><h2>' . esc_html__( 'No complaints recorded', 'kettle-ledger-data-complaints-desk' ) . '</h2><p>' . esc_html__( 'Complaints sent through your form appear here. If one arrives by phone, email, letter or in person, add it yourself: it counts just the same.', 'kettle-ledger-data-complaints-desk' ) . '</p></div></div>';
		return;
	}
	echo '<table class="widefat striped dcdesk-table"><thead><tr>';
	foreach ( array( __( 'Reference', 'kettle-ledger-data-complaints-desk' ), __( 'Name', 'kettle-ledger-data-complaints-desk' ), __( 'Received', 'kettle-ledger-data-complaints-desk' ), __( 'Acknowledge by', 'kettle-ledger-data-complaints-desk' ), __( 'Where it stands', 'kettle-ledger-data-complaints-desk' ) ) as $head ) {
		echo '<th scope="col">' . esc_html( $head ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $rows as $row ) {
		$status = dcdesk_status( $row );
		echo '<tr><td data-label="' . esc_attr__( 'Reference', 'kettle-ledger-data-complaints-desk' ) . '"><a href="' . esc_url( admin_url( 'admin.php?page=dcdesk&complaint=' . $row['id'] ) ) . '"><strong>' . esc_html( $row['ref'] ) . '</strong></a></td>';
		echo '<td data-label="' . esc_attr__( 'Name', 'kettle-ledger-data-complaints-desk' ) . '">' . esc_html( $row['name'] ) . '</td>';
		echo '<td data-label="' . esc_attr__( 'Received', 'kettle-ledger-data-complaints-desk' ) . '">' . esc_html( dcdesk_show_date( $row['received'] ) ) . '</td>';
		echo '<td data-label="' . esc_attr__( 'Acknowledge by', 'kettle-ledger-data-complaints-desk' ) . '">' . esc_html( '' === $row['acknowledged'] ? dcdesk_show_date( $row['due'] ) : __( 'Done', 'kettle-ledger-data-complaints-desk' ) ) . '</td>';
		echo '<td data-label="' . esc_attr__( 'Where it stands', 'kettle-ledger-data-complaints-desk' ) . '"><span class="dcdesk-tag dcdesk-' . esc_attr( $status[0] ) . '">' . esc_html( $status[1] ) . '</span></td></tr>';
	}
	echo '</tbody></table></div>';
}

/**
 * Opens a form that sends one action for one complaint.
 *
 * @param int    $id Complaint.
 * @param string $do What to do.
 */
function dcdesk_open_form( $id, $do ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="dcdesk_update"><input type="hidden" name="complaint" value="' . esc_attr( $id ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
	wp_nonce_field( 'dcdesk_update_' . $id );
}

/**
 * One complaint, with its next step first.
 *
 * @param array $row Complaint.
 */
function dcdesk_single( $row ) {
	$status   = dcdesk_status( $row );
	$channels = dcdesk_channels();
	$today    = dcdesk_today();
	echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=dcdesk' ) ) . '">&larr; ' . esc_html__( 'All complaints', 'kettle-ledger-data-complaints-desk' ) . '</a></p>';
	echo '<h1>' . esc_html( $row['ref'] ) . ' <span class="dcdesk-tag dcdesk-' . esc_attr( $status[0] ) . '">' . esc_html( $status[1] ) . '</span></h1>';
	dcdesk_show_message();
	echo '<div class="dcdesk-columns"><div>';

	if ( '' === $row['closed'] && '' === $row['acknowledged'] ) {
		echo '<div class="dcdesk-box dcdesk-next"><h2>' . esc_html__( 'Next: acknowledge it', 'kettle-ledger-data-complaints-desk' ) . '</h2><p>';
		if ( 'late' === $status[0] ) {
			/* translators: %s: date. */
			$say = __( 'Day 30 was %s. Tell the person now that you have received the complaint and will look into it, and add a note about why it was late.', 'kettle-ledger-data-complaints-desk' );
		} else {
			/* translators: %s: date. */
			$say = __( 'Tell the person you have received the complaint and will look into it, by %s.', 'kettle-ledger-data-complaints-desk' );
		}
		echo esc_html( sprintf( $say, dcdesk_show_date( $row['due'] ) ) ) . '</p>';
		if ( is_email( $row['email'] ) ) {
			echo '<details><summary>' . esc_html__( 'Read the email that will be sent', 'kettle-ledger-data-complaints-desk' ) . '</summary><pre>' . esc_html( dcdesk_acknowledgement_text( $row ) ) . '</pre></details>';
			dcdesk_open_form( $row['id'], 'send_ack' );
			/* translators: %s: email address. */
			submit_button( sprintf( __( 'Email the acknowledgement to %s', 'kettle-ledger-data-complaints-desk' ), $row['email'] ), 'primary', 'submit', true );
			echo '</form><p><strong>' . esc_html__( 'Or, if you have already done it another way:', 'kettle-ledger-data-complaints-desk' ) . '</strong></p>';
		}
		dcdesk_open_form( $row['id'], 'acknowledge' );
		echo '<label for="dcdesk-ack-date">' . esc_html__( 'Date you acknowledged it', 'kettle-ledger-data-complaints-desk' ) . '</label> <input type="date" id="dcdesk-ack-date" name="date" required min="' . esc_attr( $row['received'] ) . '" max="' . esc_attr( $today ) . '" value="' . esc_attr( $today ) . '"> ';
		submit_button( __( 'Record the date', 'kettle-ledger-data-complaints-desk' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	if ( '' === $row['closed'] ) {
		echo '<div class="dcdesk-box"><h2>' . esc_html__( 'Close it with an outcome', 'kettle-ledger-data-complaints-desk' ) . '</h2>';
		dcdesk_open_form( $row['id'], 'close' );
		echo '<p><label for="dcdesk-outcome">' . esc_html__( 'What you found, what you did about it, and what you told the person', 'kettle-ledger-data-complaints-desk' ) . '</label></p><textarea id="dcdesk-outcome" name="text" rows="5" class="large-text" required></textarea>';
		echo '<p class="description">' . esc_html__( 'This records the outcome. It does not email the person, so tell them yourself first. If you gave the outcome within 30 days, you do not need a separate acknowledgement.', 'kettle-ledger-data-complaints-desk' ) . '</p>';
		echo '<p><label for="dcdesk-close-date">' . esc_html__( 'Date you told them', 'kettle-ledger-data-complaints-desk' ) . '</label> <input type="date" id="dcdesk-close-date" name="date" required min="' . esc_attr( $row['received'] ) . '" max="' . esc_attr( $today ) . '" value="' . esc_attr( $today ) . '"></p>';
		submit_button( __( 'Close this complaint', 'kettle-ledger-data-complaints-desk' ), 'secondary', 'submit', false );
		echo '</form></div>';
	} else {
		echo '<div class="dcdesk-box"><h2>' . esc_html__( 'Outcome', 'kettle-ledger-data-complaints-desk' ) . '</h2><p>' . nl2br( esc_html( $row['outcome'] ) ) . '</p>';
		dcdesk_open_form( $row['id'], 'reopen' );
		submit_button( __( 'Open it again', 'kettle-ledger-data-complaints-desk' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	echo '<div class="dcdesk-box"><h2>' . esc_html__( 'History', 'kettle-ledger-data-complaints-desk' ) . '</h2><ol class="dcdesk-notes">';
	foreach ( dcdesk_notes( $row['id'] ) as $note ) {
		echo '<li><span>' . esc_html( $note['when'] . ', ' . $note['who'] ) . '</span><br>' . nl2br( esc_html( $note['text'] ) ) . '</li>';
	}
	echo '</ol>';
	dcdesk_open_form( $row['id'], 'note' );
	echo '<p><label for="dcdesk-note">' . esc_html__( 'Add a note, such as a call, a progress update or something you checked', 'kettle-ledger-data-complaints-desk' ) . '</label></p><textarea id="dcdesk-note" name="text" rows="3" class="large-text" required></textarea>';
	submit_button( __( 'Add note', 'kettle-ledger-data-complaints-desk' ), 'secondary', 'submit', true );
	echo '</form></div></div><div>';

	echo '<div class="dcdesk-box"><h2>' . esc_html__( 'The complaint', 'kettle-ledger-data-complaints-desk' ) . '</h2><dl>';
	$facts = array(
		__( 'Name', 'kettle-ledger-data-complaints-desk' )             => $row['name'],
		__( 'Email', 'kettle-ledger-data-complaints-desk' )            => $row['email'],
		__( 'Other contact', 'kettle-ledger-data-complaints-desk' )    => $row['contact'],
		__( 'Came by', 'kettle-ledger-data-complaints-desk' )          => isset( $channels[ $row['channel'] ] ) ? $channels[ $row['channel'] ] : $row['channel'],
		__( 'Received', 'kettle-ledger-data-complaints-desk' )         => dcdesk_show_date( $row['received'] ),
		__( 'Day 30', 'kettle-ledger-data-complaints-desk' )           => dcdesk_show_date( $row['due'] ),
		__( 'Acknowledged', 'kettle-ledger-data-complaints-desk' )     => dcdesk_show_date( $row['acknowledged'] ),
		__( 'Closed', 'kettle-ledger-data-complaints-desk' )           => dcdesk_show_date( $row['closed'] ),
		__( 'What happened', 'kettle-ledger-data-complaints-desk' )    => $row['details'],
		__( 'What they want', 'kettle-ledger-data-complaints-desk' )   => $row['wants'],
	);
	foreach ( $facts as $label => $value ) {
		if ( '' !== $value ) {
			echo '<dt>' . esc_html( $label ) . '</dt><dd>' . nl2br( esc_html( $value ) ) . '</dd>';
		}
	}
	echo '</dl>';
	if ( 'yes' === $row['behalf'] ) {
		echo '<p class="dcdesk-warn">' . esc_html__( 'This person is complaining for someone else. The ICO says you must not investigate until you have evidence that they are authorised.', 'kettle-ledger-data-complaints-desk' ) . '</p>';
	}
	echo '</div><div class="dcdesk-box"><h2>' . esc_html__( 'Delete', 'kettle-ledger-data-complaints-desk' ) . '</h2>';
	dcdesk_open_form( $row['id'], 'delete' );
	echo '<p><label><input type="checkbox" name="sure" value="1" required> ' . esc_html__( 'Delete this complaint and its history for good', 'kettle-ledger-data-complaints-desk' ) . '</label></p>';
	submit_button( __( 'Delete', 'kettle-ledger-data-complaints-desk' ), 'delete', 'submit', false );
	echo '</form></div></div></div>';
}

/**
 * Handles every button on a single complaint.
 */
function dcdesk_action_update() {
	// Needed to build the nonce name, which is checked on the next line.
	$id = isset( $_POST['complaint'] ) ? absint( $_POST['complaint'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	dcdesk_guard( 'dcdesk_update_' . $id );
	// The nonce is checked in dcdesk_guard() on the line above.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$row = dcdesk_get( $id );
	if ( ! $row ) {
		dcdesk_back( '' );
	}
	$do      = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$text    = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
	$date    = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
	$sure    = isset( $_POST['sure'] );
	$date_ok = dcdesk_parse_date( $date ) && $date >= $row['received'] && $date <= dcdesk_today();
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	if ( 'send_ack' === $do ) {
		if ( '' !== $row['acknowledged'] || ! is_email( $row['email'] ) || ! dcdesk_send_acknowledgement( $row ) ) {
			dcdesk_back( 'nosend', $id );
		}
		dcdesk_set( $id, 'acknowledged', dcdesk_today() );
		dcdesk_add_note( $id, __( 'Acknowledgement email handed to the mail server.', 'kettle-ledger-data-complaints-desk' ) );
		dcdesk_back( 'sent', $id );
	}
	if ( 'acknowledge' === $do ) {
		if ( ! $date_ok ) {
			dcdesk_back( 'date', $id );
		}
		dcdesk_set( $id, 'acknowledged', $date );
		/* translators: %s: date. */
		dcdesk_add_note( $id, sprintf( __( 'Recorded as acknowledged on %s.', 'kettle-ledger-data-complaints-desk' ), dcdesk_show_date( $date ) ) );
		dcdesk_back( 'updated', $id );
	}
	if ( 'close' === $do ) {
		if ( '' === $text ) {
			dcdesk_back( 'outcome', $id );
		}
		if ( ! $date_ok ) {
			dcdesk_back( 'date', $id );
		}
		dcdesk_set( $id, 'outcome', $text );
		dcdesk_set( $id, 'closed', $date );
		dcdesk_add_note( $id, __( 'Closed. Outcome:', 'kettle-ledger-data-complaints-desk' ) . ' ' . $text );
		dcdesk_back( 'updated', $id );
	}
	if ( 'reopen' === $do ) {
		dcdesk_set( $id, 'closed', '' );
		dcdesk_add_note( $id, __( 'Opened again.', 'kettle-ledger-data-complaints-desk' ) );
		dcdesk_back( 'updated', $id );
	}
	if ( 'note' === $do && '' !== $text ) {
		dcdesk_add_note( $id, $text );
		dcdesk_back( 'updated', $id );
	}
	if ( 'delete' === $do && $sure ) {
		wp_delete_post( $id, true );
		dcdesk_back( 'deleted' );
	}
	dcdesk_back( '', $id );
}

/**
 * The page for adding a complaint that came another way.
 */
function dcdesk_page_add() {
	if ( ! current_user_can( DCDESK_CAP ) ) {
		return;
	}
	$today = dcdesk_today();
	echo '<div class="wrap dcdesk-admin"><h1>' . esc_html__( 'Add a complaint', 'kettle-ledger-data-complaints-desk' ) . '</h1>';
	dcdesk_show_message();
	echo '<p>' . esc_html__( 'Use this for complaints that came by phone, email, letter, social media or in person. The 30 days run from the day it reached anyone in your business.', 'kettle-ledger-data-complaints-desk' ) . '</p>';
	echo '<form class="dcdesk-box dcdesk-add" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcdesk_add">';
	wp_nonce_field( 'dcdesk_add' );
	echo '<p><label for="dcdesk-a-received">' . esc_html__( 'Date it arrived', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="date" id="dcdesk-a-received" name="received" required max="' . esc_attr( $today ) . '" value="' . esc_attr( $today ) . '"></p>';
	echo '<p><label for="dcdesk-a-channel">' . esc_html__( 'How it came', 'kettle-ledger-data-complaints-desk' ) . '</label><select id="dcdesk-a-channel" name="channel">';
	foreach ( dcdesk_channels() as $key => $label ) {
		if ( 'form' !== $key ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
		}
	}
	echo '</select></p>';
	echo '<p><label for="dcdesk-a-name">' . esc_html__( 'Name', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="text" id="dcdesk-a-name" name="name" required class="regular-text" autocomplete="off"></p>';
	echo '<p><label for="dcdesk-a-email">' . esc_html__( 'Email (optional)', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="email" id="dcdesk-a-email" name="email" class="regular-text" autocomplete="off"></p>';
	echo '<p><label for="dcdesk-a-contact">' . esc_html__( 'Phone or address (optional)', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="text" id="dcdesk-a-contact" name="contact" class="regular-text" autocomplete="off"></p>';
	echo '<p><label for="dcdesk-a-details">' . esc_html__( 'What the complaint is about', 'kettle-ledger-data-complaints-desk' ) . '</label><textarea id="dcdesk-a-details" name="details" rows="6" class="large-text" required></textarea></p>';
	echo '<p><label><input type="checkbox" name="behalf" value="1"> ' . esc_html__( 'They are complaining for someone else', 'kettle-ledger-data-complaints-desk' ) . '</label></p>';
	submit_button( __( 'Add complaint', 'kettle-ledger-data-complaints-desk' ) );
	echo '</form></div>';
}

/**
 * Saves a complaint added by hand.
 */
function dcdesk_action_add() {
	dcdesk_guard( 'dcdesk_add' );
	// The nonce is checked in dcdesk_guard() on the line above.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$channel = isset( $_POST['channel'] ) ? sanitize_key( wp_unslash( $_POST['channel'] ) ) : 'other';
	$data    = array(
		'received' => isset( $_POST['received'] ) ? sanitize_text_field( wp_unslash( $_POST['received'] ) ) : '',
		'channel'  => array_key_exists( $channel, dcdesk_channels() ) ? $channel : 'other',
		'name'     => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
		'email'    => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'contact'  => isset( $_POST['contact'] ) ? sanitize_text_field( wp_unslash( $_POST['contact'] ) ) : '',
		'details'  => isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['details'] ) ) : '',
		'behalf'   => isset( $_POST['behalf'] ) ? 'yes' : '',
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	if ( '' === $data['name'] || '' === $data['details'] || ! dcdesk_parse_date( $data['received'] ) || $data['received'] > dcdesk_today() ) {
		dcdesk_back( 'missing', 0, 'dcdesk-add' );
	}
	dcdesk_back( 'added', dcdesk_create( $data ) );
}

/**
 * Makes a value safe to open in a spreadsheet: text that starts like a formula gets a leading apostrophe.
 *
 * @param string $value Cell.
 * @return string
 */
function dcdesk_csv_cell( $value ) {
	return preg_match( '/^[\s]*[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
}

/**
 * Sends the whole log as a CSV file.
 */
function dcdesk_action_csv() {
	dcdesk_guard( 'dcdesk_csv' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="data-complaints-' . dcdesk_today() . '.csv"' );
	$out  = fopen( 'php://output', 'w' );
	$keys = array( 'ref', 'received', 'due', 'acknowledged', 'closed', 'channel', 'name', 'email', 'contact', 'behalf', 'details', 'wants', 'outcome' );
	fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes to the download, not to a file.
	fputcsv( $out, array( 'Reference', 'Received', 'Day 30', 'Acknowledged', 'Closed', 'Came by', 'Name', 'Email', 'Other contact', 'For someone else', 'What happened', 'What they want', 'Outcome', 'History' ), ',', '"', '' );
	foreach ( dcdesk_all() as $row ) {
		$cells = array();
		foreach ( $keys as $key ) {
			$cells[] = dcdesk_csv_cell( $row[ $key ] );
		}
		$history = array();
		foreach ( dcdesk_notes( $row['id'] ) as $note ) {
			$history[] = $note['when'] . ' ' . $note['who'] . ': ' . $note['text'];
		}
		$cells[] = dcdesk_csv_cell( implode( "\n", $history ) );
		fputcsv( $out, $cells, ',', '"', '' );
	}
	exit;
}
