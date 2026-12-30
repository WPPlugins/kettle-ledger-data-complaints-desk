<?php
/**
 * The set-up page: three steps, in order.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_dcdesk_save', 'dcdesk_action_save' );
add_action( 'admin_post_dcdesk_make_page', 'dcdesk_action_make_page' );
add_filter( 'plugin_action_links_' . plugin_basename( DCDESK_FILE ), 'dcdesk_action_links' );

/**
 * Adds a Set up link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function dcdesk_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=dcdesk-setup' ) ) . '">' . esc_html__( 'Set up', 'kettle-ledger-data-complaints-desk' ) . '</a>' );
	return $links;
}

/**
 * Draws the set-up page.
 */
function dcdesk_page_setup() {
	if ( ! current_user_can( DCDESK_CAP ) ) {
		return;
	}
	$o      = dcdesk_options();
	$status = $o['page_id'] ? get_post_status( $o['page_id'] ) : false;
	echo '<div class="wrap dcdesk-admin"><h1>' . esc_html__( 'Set up data complaints', 'kettle-ledger-data-complaints-desk' ) . '</h1>';
	dcdesk_show_message();
	echo '<p>' . esc_html__( 'Since 19 June 2026, UK organisations must give people a way to complain directly about how their personal information is used, and acknowledge each complaint within 30 days. This page gets your site ready.', 'kettle-ledger-data-complaints-desk' ) . ' <a href="https://ico.org.uk/for-organisations/how-to-deal-with-data-protection-complaints/">' . esc_html__( 'Read the ICO guidance', 'kettle-ledger-data-complaints-desk' ) . '</a></p>';

	echo '<div class="dcdesk-box"><h2>' . esc_html__( '1. Your details', 'kettle-ledger-data-complaints-desk' ) . '</h2><form class="dcdesk-add" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcdesk_save">';
	wp_nonce_field( 'dcdesk_save' );
	echo '<p><label for="dcdesk-s-business">' . esc_html__( 'Business name', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="text" class="regular-text" id="dcdesk-s-business" name="business" required value="' . esc_attr( $o['business'] ) . '"></p>';
	echo '<p><label for="dcdesk-s-email">' . esc_html__( 'Email for complaints', 'kettle-ledger-data-complaints-desk' ) . '</label><input type="email" class="regular-text" id="dcdesk-s-email" name="email" required value="' . esc_attr( $o['email'] ) . '"><span class="description">' . esc_html__( 'New complaints and reminders go here, and people will see it.', 'kettle-ledger-data-complaints-desk' ) . '</span></p>';
	echo '<p><label for="dcdesk-s-other">' . esc_html__( 'Other ways to complain (optional)', 'kettle-ledger-data-complaints-desk' ) . '</label><textarea class="large-text" rows="3" id="dcdesk-s-other" name="other_ways">' . esc_textarea( $o['other_ways'] ) . '</textarea><span class="description">' . esc_html__( 'Shown under the form, such as a phone number or postal address.', 'kettle-ledger-data-complaints-desk' ) . '</span></p>';
	echo '<p><label><input type="checkbox" name="auto_ack" value="1" ' . checked( 1, (int) $o['auto_ack'], false ) . '> ' . esc_html__( 'Email an acknowledgement as soon as someone sends the form', 'kettle-ledger-data-complaints-desk' ) . '</label></p>';
	echo '<p><label for="dcdesk-s-keep">' . esc_html__( 'Delete closed complaints after', 'kettle-ledger-data-complaints-desk' ) . '</label><select id="dcdesk-s-keep" name="keep_years"><option value="0">' . esc_html__( 'Never (I will delete them myself)', 'kettle-ledger-data-complaints-desk' ) . '</option>';
	foreach ( array( 1, 2, 3, 6 ) as $years ) {
		/* translators: %d: number of years. */
		echo '<option value="' . esc_attr( $years ) . '" ' . selected( $years, (int) $o['keep_years'], false ) . '>' . esc_html( sprintf( _n( '%d year', '%d years', $years, 'kettle-ledger-data-complaints-desk' ), $years ) ) . '</option>';
	}
	echo '</select><span class="description">' . esc_html__( 'You must not keep personal information for longer than you need it. Choose a period you can explain.', 'kettle-ledger-data-complaints-desk' ) . '</span></p>';
	// With no pages yet there is nothing to choose from, and WordPress would print an empty label.
	if ( get_pages( array( 'post_status' => array( 'publish', 'draft' ) ) ) ) {
		echo '<p><label for="dcdesk-s-page">' . esc_html__( 'Page with the form', 'kettle-ledger-data-complaints-desk' ) . '</label>';
		wp_dropdown_pages(
			array(
				'name'             => 'page_id',
				'id'               => 'dcdesk-s-page',
				'selected'         => absint( $o['page_id'] ),
				'show_option_none' => esc_html__( 'Not chosen yet', 'kettle-ledger-data-complaints-desk' ),
				'option_none_value' => '0',
				'post_status'      => array( 'publish', 'draft' ),
			)
		);
		echo '</p>';
	}
	submit_button( __( 'Save', 'kettle-ledger-data-complaints-desk' ) );
	echo '</form></div>';

	echo '<div class="dcdesk-box"><h2>' . esc_html__( '2. Your form page', 'kettle-ledger-data-complaints-desk' ) . '</h2>';
	if ( $status && 'trash' !== $status ) {
		echo '<p>' . esc_html( 'publish' === $status ? __( 'Your form page is live.', 'kettle-ledger-data-complaints-desk' ) : __( 'Your form page is not published yet.', 'kettle-ledger-data-complaints-desk' ) ) . ' <a href="' . esc_url( get_edit_post_link( $o['page_id'] ) ) . '">' . esc_html__( 'Edit it', 'kettle-ledger-data-complaints-desk' ) . '</a> | <a href="' . esc_url( get_permalink( $o['page_id'] ) ) . '">' . esc_html__( 'View it', 'kettle-ledger-data-complaints-desk' ) . '</a></p>';
	} else {
		echo '<p>' . esc_html__( 'Make a draft page with the form on it, or add the "Data complaints form" block or the [data_complaints_form] shortcode to any page.', 'kettle-ledger-data-complaints-desk' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcdesk_make_page">';
		wp_nonce_field( 'dcdesk_make_page' );
		submit_button( __( 'Make the page', 'kettle-ledger-data-complaints-desk' ), 'primary', 'submit', false );
		echo '</form>';
	}
	echo '</div>';

	echo '<div class="dcdesk-box"><h2>' . esc_html__( '3. Your privacy notice', 'kettle-ledger-data-complaints-desk' ) . '</h2><p><label for="dcdesk-wording">' . esc_html__( 'Your privacy notice must say that people can complain to you, as well as to the ICO. Copy this into it, and link to it from your footer:', 'kettle-ledger-data-complaints-desk' ) . '</label></p>';
	echo '<textarea id="dcdesk-wording" class="large-text" rows="6" readonly>' . esc_textarea( dcdesk_notice_wording() ) . '</textarea>';
	echo '<p class="description">' . esc_html__( 'Answers to requests for a copy of someone\'s information must mention this right too. This is general wording, not legal advice.', 'kettle-ledger-data-complaints-desk' ) . '</p></div></div>';
}

/**
 * Saves the settings.
 */
function dcdesk_action_save() {
	dcdesk_guard( 'dcdesk_save' );
	// The nonce is checked in dcdesk_guard() on the line above.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$old   = dcdesk_options();
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$name  = isset( $_POST['business'] ) ? sanitize_text_field( wp_unslash( $_POST['business'] ) ) : '';
	$keep  = isset( $_POST['keep_years'] ) ? absint( $_POST['keep_years'] ) : 0;
	$new   = array(
		'business'   => '' !== $name ? $name : $old['business'],
		'email'      => is_email( $email ) ? $email : $old['email'],
		'other_ways' => isset( $_POST['other_ways'] ) ? sanitize_textarea_field( wp_unslash( $_POST['other_ways'] ) ) : '',
		'page_id'    => isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0,
		'auto_ack'   => isset( $_POST['auto_ack'] ) ? 1 : 0,
		'keep_years' => in_array( $keep, array( 1, 2, 3, 6 ), true ) ? $keep : 0,
	);
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	update_option( 'dcdesk_options', $new, false );
	dcdesk_back( is_email( $email ) ? 'saved' : 'email', 0, 'dcdesk-setup' );
}

/**
 * Makes a draft page holding the form.
 */
function dcdesk_action_make_page() {
	dcdesk_guard( 'dcdesk_make_page' );
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => __( 'Complain about how we use your information', 'kettle-ledger-data-complaints-desk' ),
			'post_name'    => 'data-complaints',
			'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html__( 'If you think we have not handled your personal information properly, tell us here. We will acknowledge your complaint within 30 days, look into it, and tell you the outcome.', 'kettle-ledger-data-complaints-desk' ) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:kettle-ledger-data-complaints-desk/form /-->",
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		$options            = dcdesk_options();
		$options['page_id'] = $id;
		update_option( 'dcdesk_options', $options, false );
	}
	dcdesk_back( 'pagemade', 0, 'dcdesk-setup' );
}
