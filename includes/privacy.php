<?php
/**
 * Privacy notice wording, and hooks into WordPress's own export and erase tools.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'dcdesk_policy_guide' );
add_filter( 'wp_privacy_personal_data_exporters', 'dcdesk_register_exporter' );
add_filter( 'wp_privacy_personal_data_erasers', 'dcdesk_register_eraser' );

/**
 * The paragraph that tells people they can complain to the business as well as to the ICO.
 *
 * @return string Plain text.
 */
function dcdesk_notice_wording() {
	$options = dcdesk_options();
	$page    = $options['page_id'] ? get_permalink( $options['page_id'] ) : '';
	$name    = wp_specialchars_decode( $options['business'], ENT_QUOTES );
	$text    = $page
		/* translators: 1: business name, 2: address of the form page, 3: email address. */
		? sprintf( __( 'If you are unhappy with how %1$s has used your personal information, you have the right to complain to us. Use our complaints form at %2$s or email %3$s.', 'kettle-ledger-data-complaints-desk' ), $name, $page, $options['email'] )
		/* translators: 1: business name, 2: email address. */
		: sprintf( __( 'If you are unhappy with how %1$s has used your personal information, you have the right to complain to us. Email %2$s.', 'kettle-ledger-data-complaints-desk' ), $name, $options['email'] );
	return $text . ' ' . __( 'We will acknowledge your complaint within 30 days, look into it, and tell you the outcome without undue delay. You also have the right to complain to the Information Commissioner at https://ico.org.uk/make-a-complaint/.', 'kettle-ledger-data-complaints-desk' );
}

/**
 * Adds suggested text to WordPress's privacy policy guide.
 */
function dcdesk_policy_guide() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content(
			__( 'Data Complaints Desk', 'kettle-ledger-data-complaints-desk' ),
			'<p>' . esc_html( dcdesk_notice_wording() ) . '</p><p>' . esc_html__( 'When you complain, we keep your name, contact details, what you told us, and a record of how we dealt with it. We use this only to handle your complaint and to keep a record of it. To limit abuse, the form keeps a scrambled version of your internet address for one hour.', 'kettle-ledger-data-complaints-desk' ) . '</p>'
		);
	}
}

/**
 * Complaints made with an email address.
 *
 * @param string $email Email address.
 * @return array
 */
function dcdesk_by_email( $email ) {
	$email = strtolower( trim( $email ) );
	return '' === $email ? array() : array_values(
		array_filter(
			dcdesk_all(),
			function ( $row ) use ( $email ) {
				return strtolower( trim( $row['email'] ) ) === $email;
			}
		)
	);
}

/**
 * Adds complaints to Tools > Export Personal Data.
 *
 * @param array $list Exporters.
 * @return array
 */
function dcdesk_register_exporter( $list ) {
	$list['kettle-ledger-data-complaints-desk'] = array(
		'exporter_friendly_name' => __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ),
		'callback'               => 'dcdesk_export_person',
	);
	return $list;
}

/**
 * Adds complaints to Tools > Erase Personal Data.
 *
 * @param array $list Erasers.
 * @return array
 */
function dcdesk_register_eraser( $list ) {
	$list['kettle-ledger-data-complaints-desk'] = array(
		'eraser_friendly_name' => __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ),
		'callback'             => 'dcdesk_erase_person',
	);
	return $list;
}

/**
 * Exports what one person sent. Staff notes are left for a person to review first.
 *
 * @param string $email Email address.
 * @return array
 */
function dcdesk_export_person( $email ) {
	$labels = array(
		'ref'          => __( 'Reference', 'kettle-ledger-data-complaints-desk' ),
		'received'     => __( 'Received', 'kettle-ledger-data-complaints-desk' ),
		'name'         => __( 'Name', 'kettle-ledger-data-complaints-desk' ),
		'email'        => __( 'Email', 'kettle-ledger-data-complaints-desk' ),
		'contact'      => __( 'Other contact', 'kettle-ledger-data-complaints-desk' ),
		'details'      => __( 'What happened', 'kettle-ledger-data-complaints-desk' ),
		'wants'        => __( 'What would put it right', 'kettle-ledger-data-complaints-desk' ),
		'acknowledged' => __( 'Acknowledged', 'kettle-ledger-data-complaints-desk' ),
		'closed'       => __( 'Closed', 'kettle-ledger-data-complaints-desk' ),
		'outcome'      => __( 'Outcome', 'kettle-ledger-data-complaints-desk' ),
	);
	$items  = array();
	foreach ( dcdesk_by_email( $email ) as $row ) {
		$data = array();
		foreach ( $labels as $key => $label ) {
			if ( '' !== $row[ $key ] ) {
				$data[] = array(
					'name'  => $label,
					'value' => esc_html( $row[ $key ] ),
				);
			}
		}
		$items[] = array(
			'group_id'    => 'dcdesk',
			'group_label' => __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ),
			'item_id'     => 'dcdesk-' . $row['id'],
			'data'        => $data,
		);
	}
	return array(
		'data' => $items,
		'done' => true,
	);
}

/**
 * Erases closed complaints. Open ones are kept, with a message, because they still need an answer.
 *
 * @param string $email Email address.
 * @return array
 */
function dcdesk_erase_person( $email ) {
	$removed  = 0;
	$kept     = 0;
	$messages = array();
	foreach ( dcdesk_by_email( $email ) as $row ) {
		if ( '' === $row['closed'] ) {
			++$kept;
			/* translators: %s: complaint reference. */
			$messages[] = sprintf( __( 'Complaint %s is still open, so it was kept.', 'kettle-ledger-data-complaints-desk' ), $row['ref'] );
		} elseif ( wp_delete_post( $row['id'], true ) ) {
			++$removed;
		} else {
			++$kept;
		}
	}
	return array(
		'items_removed'  => $removed > 0,
		'items_retained' => $kept > 0,
		'messages'       => $messages,
		'done'           => true,
	);
}
