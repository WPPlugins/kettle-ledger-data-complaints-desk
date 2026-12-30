<?php
/**
 * The public complaint form: a shortcode and a block that show the same thing.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'dcdesk_register_form' );
add_action( 'template_redirect', 'dcdesk_handle_form' );

/**
 * Registers the shortcode, the block and the stylesheet.
 */
function dcdesk_register_form() {
	wp_register_style( 'dcdesk-form', plugins_url( 'assets/form.css', DCDESK_FILE ), array(), DCDESK_VERSION );
	wp_register_script(
		'dcdesk-block',
		plugins_url( 'assets/block.js', DCDESK_FILE ),
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-i18n' ),
		DCDESK_VERSION,
		true
	);
	add_shortcode( 'data_complaints_form', 'dcdesk_render_form' );
	register_block_type(
		'kettle-ledger-data-complaints-desk/form',
		array(
			'api_version'     => 3,
			'title'           => __( 'Data complaints form', 'kettle-ledger-data-complaints-desk' ),
			'category'        => 'widgets',
			'icon'            => 'privacy',
			'description'     => __( 'Lets people complain to you about how you use their personal information.', 'kettle-ledger-data-complaints-desk' ),
			'editor_script'   => 'dcdesk-block',
			'style'           => 'dcdesk-form',
			'render_callback' => 'dcdesk_render_form',
			'supports'        => array( 'multiple' => false ),
		)
	);
}

/**
 * Holds what the visitor typed and any errors, for one page load.
 *
 * @param array|null $set New state.
 * @return array
 */
function dcdesk_form_state( $set = null ) {
	static $state = array(
		'values' => array(),
		'errors' => array(),
	);
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/**
 * Handles a sent form. Runs before the page is drawn, so mistakes come back with the typing kept.
 */
function dcdesk_handle_form() {
	if ( ! isset( $_POST['dcdesk_form'] ) ) {
		return;
	}
	nocache_headers();
	$nonce  = isset( $_POST['dcdesk_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['dcdesk_nonce'] ) ) : '';
	$fresh  = (bool) wp_verify_nonce( $nonce, 'dcdesk_send' );
	$values = array(
		'name'    => isset( $_POST['dcdesk_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dcdesk_name'] ) ) : '',
		'email'   => isset( $_POST['dcdesk_email'] ) ? sanitize_text_field( wp_unslash( $_POST['dcdesk_email'] ) ) : '',
		'contact' => isset( $_POST['dcdesk_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['dcdesk_contact'] ) ) : '',
		'behalf'  => isset( $_POST['dcdesk_behalf'] ) ? 'yes' : '',
		'details' => isset( $_POST['dcdesk_details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dcdesk_details'] ) ) : '',
		'wants'   => isset( $_POST['dcdesk_wants'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dcdesk_wants'] ) ) : '',
	);
	$trap   = isset( $_POST['dcdesk_website'] ) ? sanitize_text_field( wp_unslash( $_POST['dcdesk_website'] ) ) : '';
	$errors = array();

	foreach ( array( 'name' => 200, 'email' => 200, 'contact' => 300, 'details' => 10000, 'wants' => 3000 ) as $key => $max ) {
		if ( dcdesk_length( $values[ $key ] ) > $max ) {
			/* translators: %s: a number of characters. */
			$errors[ $key ] = sprintf( __( 'Please keep this under %s characters.', 'kettle-ledger-data-complaints-desk' ), number_format_i18n( $max ) );
		}
	}
	if ( '' === $values['name'] ) {
		$errors['name'] = __( 'Enter your name.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( '' === $values['email'] && '' === $values['contact'] ) {
		$errors['email'] = __( 'Enter an email address, or another way to reach you below.', 'kettle-ledger-data-complaints-desk' );
	} elseif ( '' !== $values['email'] && ! is_email( $values['email'] ) ) {
		$errors['email'] = __( 'Check the email address. It should look like name@example.com.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( '' === $values['details'] ) {
		$errors['details'] = __( 'Tell us what happened.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( ! $errors && '' !== $trap ) {
		$errors['form'] = __( 'This looked like an automated message, so it was not sent. Please clear the field marked "Leave this empty" and try again.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( ! $errors && ! $fresh ) {
		$errors['form'] = __( 'This page had been open for a while, so nothing was sent yet. What you typed is still here. Please press Send again.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( ! $errors && ! dcdesk_allow_send() ) {
		$errors['form'] = __( 'Several complaints have just been sent from your connection. Please wait an hour, or contact us another way.', 'kettle-ledger-data-complaints-desk' );
	}
	if ( ! $errors ) {
		$id = dcdesk_create(
			array_merge(
				$values,
				array(
					'channel'  => 'form',
					'received' => dcdesk_today(),
				)
			)
		);
		if ( $id ) {
			dcdesk_after_send( $id );
			wp_safe_redirect( add_query_arg( 'dcdesk_sent', '1', get_permalink() ? get_permalink() : home_url( '/' ) ) . '#dcdesk' );
			exit;
		}
		$errors['form'] = __( 'Sorry, your complaint could not be saved. Please contact us another way.', 'kettle-ledger-data-complaints-desk' );
	}
	dcdesk_form_state(
		array(
			'values' => $values,
			'errors' => $errors,
		)
	);
}

/**
 * Text length in characters.
 *
 * @param string $text Text.
 * @return int
 */
function dcdesk_length( $text ) {
	return function_exists( 'mb_strlen' ) ? mb_strlen( $text ) : strlen( $text );
}

/**
 * Allows five sends an hour from one visitor, and thirty from one connection.
 *
 * Behind a proxy or a service such as Cloudflare, every visitor can seem to share one connection. The
 * headers those services add tell visitors apart, but anyone can fake them, so the connection has its own
 * limit too. Only scrambled forms of the addresses are kept, for an hour.
 *
 * @return bool
 */
function dcdesk_allow_send() {
	$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$visitor = $address;
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' ) as $header ) {
		if ( ! empty( $_SERVER[ $header ] ) ) {
			$visitor .= '|' . sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
			break;
		}
	}
	$limits = array(
		'dcdesk_v_' . substr( wp_hash( $visitor ), 0, 20 ) => 5,
		'dcdesk_c_' . substr( wp_hash( $address ), 0, 20 ) => 30,
	);
	foreach ( $limits as $key => $limit ) {
		if ( (int) get_transient( $key ) >= $limit ) {
			return false;
		}
	}
	foreach ( array_keys( $limits ) as $key ) {
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	}
	return true;
}

/**
 * Tells the business, and sends the acknowledgement if that is switched on.
 *
 * @param int $id Complaint.
 */
function dcdesk_after_send( $id ) {
	$options = dcdesk_options();
	$row     = dcdesk_get( $id );
	if ( $options['auto_ack'] && '' !== $row['email'] ) {
		if ( dcdesk_send_acknowledgement( $row ) ) {
			dcdesk_set( $id, 'acknowledged', dcdesk_today() );
			dcdesk_add_note( $id, __( 'Acknowledgement email handed to the mail server.', 'kettle-ledger-data-complaints-desk' ) );
		} else {
			dcdesk_add_note( $id, __( 'The acknowledgement email could not be sent. Please acknowledge this complaint yourself.', 'kettle-ledger-data-complaints-desk' ) );
		}
		$row = dcdesk_get( $id );
	}
	$status = dcdesk_status( $row );
	/* translators: %s: complaint reference. */
	$subject = sprintf( __( 'New data protection complaint %s', 'kettle-ledger-data-complaints-desk' ), $row['ref'] );
	// The date to acknowledge by only matters while the acknowledgement is still owed.
	$lines = array(
		/* translators: 1: complaint reference, 2: site name. */
		sprintf( __( 'Complaint %1$s arrived through the form on %2$s.', 'kettle-ledger-data-complaints-desk' ), $row['ref'], wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		/* translators: %s: status. */
		sprintf( __( 'Status: %s', 'kettle-ledger-data-complaints-desk' ), $status[1] ),
	);
	if ( '' === $row['acknowledged'] ) {
		/* translators: %s: date. */
		$lines[] = sprintf( __( 'Acknowledge by: %s', 'kettle-ledger-data-complaints-desk' ), dcdesk_show_date( $row['due'] ) );
	}
	array_push(
		$lines,
		'',
		__( 'Read it here (you need to log in):', 'kettle-ledger-data-complaints-desk' ),
		admin_url( 'admin.php?page=dcdesk&complaint=' . $id )
	);
	wp_mail( $options['email'], $subject, implode( "\n", $lines ) );
}

/**
 * Sends the acknowledgement. It leaves out everything the sender typed, so the form can't be used to
 * send somebody else a message.
 *
 * @param array $row Complaint.
 * @return bool
 */
function dcdesk_send_acknowledgement( $row ) {
	$options  = dcdesk_options();
	$business = wp_specialchars_decode( $options['business'], ENT_QUOTES );
	/* translators: 1: business name, 2: complaint reference. */
	$subject = sprintf( __( '%1$s: we have received your data protection complaint (%2$s)', 'kettle-ledger-data-complaints-desk' ), $business, $row['ref'] );
	return (bool) wp_mail( $row['email'], $subject, dcdesk_acknowledgement_text( $row ), array( 'Reply-To: ' . $options['email'] ) );
}

/**
 * The acknowledgement wording.
 *
 * @param array $row Complaint.
 * @return string
 */
function dcdesk_acknowledgement_text( $row ) {
	$options  = dcdesk_options();
	$business = wp_specialchars_decode( $options['business'], ENT_QUOTES );
	$lines    = array(
		__( 'Hello,', 'kettle-ledger-data-complaints-desk' ),
		'',
		/* translators: 1: business name, 2: date. */
		sprintf( __( '%1$s received your data protection complaint on %2$s.', 'kettle-ledger-data-complaints-desk' ), $business, dcdesk_show_date( $row['received'] ) ),
		/* translators: %s: complaint reference. */
		sprintf( __( 'Your reference is %s.', 'kettle-ledger-data-complaints-desk' ), $row['ref'] ),
		'',
		__( 'We will look into it, keep you informed, and tell you the outcome without undue delay.', 'kettle-ledger-data-complaints-desk' ),
		/* translators: %s: email address. */
		sprintf( __( 'To add anything, write to %s and give your reference.', 'kettle-ledger-data-complaints-desk' ), $options['email'] ),
		'',
		__( 'You can also complain to the Information Commissioner at any time: https://ico.org.uk/make-a-complaint/', 'kettle-ledger-data-complaints-desk' ),
		'',
		__( 'If you did not send this complaint, please let us know.', 'kettle-ledger-data-complaints-desk' ),
		'',
		$business,
	);
	return implode( "\n", $lines );
}

/**
 * Draws the form, or the thank-you message after it has been sent.
 *
 * @return string
 */
function dcdesk_render_form() {
	wp_enqueue_style( 'dcdesk-form' );
	$state   = dcdesk_form_state();
	$values  = wp_parse_args( $state['values'], dcdesk_fields() );
	$errors  = $state['errors'];
	$options = dcdesk_options();
	ob_start();
	echo '<div class="dcdesk" id="dcdesk">';
	// Only decides which message to show, so it needs no nonce.
	if ( isset( $_GET['dcdesk_sent'] ) && ! $errors ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="dcdesk-done" role="status"><p><strong>' . esc_html__( 'Your complaint has been sent.', 'kettle-ledger-data-complaints-desk' ) . '</strong></p><p>';
		echo esc_html__( 'We will acknowledge it within 30 days, look into it, and tell you the outcome.', 'kettle-ledger-data-complaints-desk' ) . '</p></div></div>';
		return ob_get_clean();
	}
	if ( $errors ) {
		echo '<div class="dcdesk-errors" role="alert"><p><strong>' . esc_html__( 'Your complaint has not been sent yet.', 'kettle-ledger-data-complaints-desk' ) . '</strong></p><ul>';
		foreach ( $errors as $key => $text ) {
			if ( 'form' === $key ) {
				echo '<li>' . esc_html( $text ) . '</li>';
			} else {
				echo '<li><a href="#dcdesk-' . esc_attr( $key ) . '">' . esc_html( $text ) . '</a></li>';
			}
		}
		echo '</ul></div>';
	}
	?>
	<form method="post" action="#dcdesk" novalidate>
		<input type="hidden" name="dcdesk_form" value="1">
		<input type="hidden" name="dcdesk_nonce" value="<?php echo esc_attr( wp_create_nonce( 'dcdesk_send' ) ); ?>">
		<?php
		dcdesk_field( 'name', __( 'Your name', 'kettle-ledger-data-complaints-desk' ), '', $values, $errors, 'text', 'name' );
		dcdesk_field( 'email', __( 'Email address', 'kettle-ledger-data-complaints-desk' ), __( 'We will use this to reply to your complaint.', 'kettle-ledger-data-complaints-desk' ), $values, $errors, 'email', 'email' );
		dcdesk_field( 'contact', __( 'Another way to reach you (optional)', 'kettle-ledger-data-complaints-desk' ), __( 'A phone number or postal address, if you would rather not use email.', 'kettle-ledger-data-complaints-desk' ), $values, $errors, 'text', 'off' );
		dcdesk_field( 'details', __( 'What happened?', 'kettle-ledger-data-complaints-desk' ), __( 'Tell us what we did with your personal information and when. Please leave out passwords and bank details.', 'kettle-ledger-data-complaints-desk' ), $values, $errors, 'textarea', 'off' );
		dcdesk_field( 'wants', __( 'What would put it right? (optional)', 'kettle-ledger-data-complaints-desk' ), '', $values, $errors, 'textarea', 'off' );
		?>
		<p class="dcdesk-check"><label><input type="checkbox" name="dcdesk_behalf" value="1" <?php checked( 'yes', $values['behalf'] ); ?>> <?php esc_html_e( 'I am complaining for someone else. We may ask for proof that they agree.', 'kettle-ledger-data-complaints-desk' ); ?></label></p>
		<p class="dcdesk-trap" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'kettle-ledger-data-complaints-desk' ); ?> <input type="text" name="dcdesk_website" value="" tabindex="-1" autocomplete="off"></label></p>
		<p><button type="submit" class="wp-element-button dcdesk-send"><?php esc_html_e( 'Send complaint', 'kettle-ledger-data-complaints-desk' ); ?></button></p>
	</form>
	<div class="dcdesk-more">
		<?php if ( '' !== $options['other_ways'] ) : ?>
			<p><strong><?php esc_html_e( 'Other ways to complain', 'kettle-ledger-data-complaints-desk' ); ?></strong><br><?php echo nl2br( esc_html( $options['other_ways'] ) ); ?></p>
		<?php endif; ?>
		<p><?php esc_html_e( 'You can also complain to the Information Commissioner at any time.', 'kettle-ledger-data-complaints-desk' ); ?> <a href="https://ico.org.uk/make-a-complaint/"><?php esc_html_e( 'How to complain to the ICO', 'kettle-ledger-data-complaints-desk' ); ?></a></p>
	</div>
	<?php
	echo '</div>';
	return ob_get_clean();
}

/**
 * Draws one labelled field with its hint and error.
 *
 * @param string $key      Field name.
 * @param string $label    Label.
 * @param string $hint     Hint, or empty.
 * @param array  $values   Typed values.
 * @param array  $errors   Errors.
 * @param string $type     Input type, or textarea.
 * @param string $complete Autocomplete value.
 */
function dcdesk_field( $key, $label, $hint, $values, $errors, $type, $complete ) {
	$id    = 'dcdesk-' . $key;
	$about = array();
	if ( '' !== $hint ) {
		$about[] = $id . '-hint';
	}
	if ( isset( $errors[ $key ] ) ) {
		$about[] = $id . '-error';
	}
	echo '<div class="dcdesk-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	if ( '' !== $hint ) {
		echo '<span class="dcdesk-hint" id="' . esc_attr( $id ) . '-hint">' . esc_html( $hint ) . '</span>';
	}
	if ( isset( $errors[ $key ] ) ) {
		echo '<span class="dcdesk-error" id="' . esc_attr( $id ) . '-error">' . esc_html( $errors[ $key ] ) . '</span>';
	}
	if ( 'textarea' === $type ) {
		echo '<textarea rows="' . ( 'details' === $key ? '7' : '3' ) . '" id="' . esc_attr( $id ) . '" name="dcdesk_' . esc_attr( $key ) . '" autocomplete="' . esc_attr( $complete ) . '" aria-describedby="' . esc_attr( implode( ' ', $about ) ) . '"' . ( isset( $errors[ $key ] ) ? ' aria-invalid="true"' : '' ) . '>' . esc_textarea( $values[ $key ] ) . '</textarea>';
	} else {
		echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="dcdesk_' . esc_attr( $key ) . '" value="' . esc_attr( $values[ $key ] ) . '" autocomplete="' . esc_attr( $complete ) . '" aria-describedby="' . esc_attr( implode( ' ', $about ) ) . '"' . ( isset( $errors[ $key ] ) ? ' aria-invalid="true"' : '' ) . '>';
	}
	echo '</div>';
}
