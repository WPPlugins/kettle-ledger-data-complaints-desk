<?php
/**
 * Where complaints are kept: a private post type that is never shown on the site or in the REST API.
 *
 * @package DataComplaintsDesk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'dcdesk_register_type' );

/**
 * Registers the private complaint record.
 */
function dcdesk_register_type() {
	$caps = array();
	foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $cap ) {
		$caps[ $cap ] = DCDESK_CAP;
	}
	register_post_type(
		DCDESK_TYPE,
		array(
			'labels'              => array( 'name' => __( 'Data complaints', 'kettle-ledger-data-complaints-desk' ) ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			'supports'            => array( 'title' ),
			'capabilities'        => $caps,
			'map_meta_cap'        => false,
		)
	);
}

/**
 * The ways a complaint can arrive.
 *
 * @return array
 */
function dcdesk_channels() {
	return array(
		'form'   => __( 'Website form', 'kettle-ledger-data-complaints-desk' ),
		'email'  => __( 'Email', 'kettle-ledger-data-complaints-desk' ),
		'phone'  => __( 'Phone', 'kettle-ledger-data-complaints-desk' ),
		'letter' => __( 'Letter', 'kettle-ledger-data-complaints-desk' ),
		'person' => __( 'In person', 'kettle-ledger-data-complaints-desk' ),
		'social' => __( 'Social media', 'kettle-ledger-data-complaints-desk' ),
		'other'  => __( 'Other', 'kettle-ledger-data-complaints-desk' ),
	);
}

/**
 * Fields stored with each complaint, with their empty values.
 *
 * @return array
 */
function dcdesk_fields() {
	return array(
		'name'         => '',
		'email'        => '',
		'contact'      => '',
		'behalf'       => '',
		'channel'      => 'form',
		'details'      => '',
		'wants'        => '',
		'received'     => '',
		'acknowledged' => '',
		'closed'       => '',
		'outcome'      => '',
	);
}

/**
 * Saves a new complaint.
 *
 * @param array $data Field values, already cleaned.
 * @return int Post ID, or 0 if it could not be saved.
 */
function dcdesk_create( $data ) {
	$data = array_intersect_key( wp_parse_args( $data, dcdesk_fields() ), dcdesk_fields() );
	$id   = wp_insert_post(
		array(
			'post_type'   => DCDESK_TYPE,
			'post_status' => 'private',
			'post_title'  => 'DC',
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	wp_update_post(
		array(
			'ID'         => $id,
			'post_title' => 'DC-' . $id,
		)
	);
	foreach ( $data as $key => $value ) {
		update_post_meta( $id, '_dcdesk_' . $key, wp_slash( $value ) );
	}
	dcdesk_add_note( $id, __( 'Complaint recorded.', 'kettle-ledger-data-complaints-desk' ) );
	return (int) $id;
}

/**
 * Reads one complaint.
 *
 * @param int $id Post ID.
 * @return array|false
 */
function dcdesk_get( $id ) {
	$post = get_post( $id );
	if ( ! $post || DCDESK_TYPE !== $post->post_type ) {
		return false;
	}
	$row = array(
		'id'  => (int) $post->ID,
		'ref' => $post->post_title,
	);
	foreach ( dcdesk_fields() as $key => $empty ) {
		$value       = get_post_meta( $post->ID, '_dcdesk_' . $key, true );
		$row[ $key ] = is_string( $value ) ? $value : $empty;
	}
	$row['due'] = dcdesk_due_date( $row['received'] );
	return $row;
}

/**
 * All complaints, newest first, or only the open ones.
 *
 * @param bool $open_only Leave out closed complaints.
 * @return array
 */
function dcdesk_all( $open_only = false ) {
	$ids  = get_posts(
		array(
			'post_type'   => DCDESK_TYPE,
			'post_status' => 'private',
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'DESC',
		)
	);
	$rows = array_filter( array_map( 'dcdesk_get', $ids ) );
	if ( $open_only ) {
		$rows = array_filter(
			$rows,
			function ( $row ) {
				return '' === $row['closed'];
			}
		);
	}
	return array_values( $rows );
}

/**
 * Changes one field.
 *
 * @param int    $id    Post ID.
 * @param string $key   Field name.
 * @param string $value New value.
 */
function dcdesk_set( $id, $key, $value ) {
	if ( array_key_exists( $key, dcdesk_fields() ) ) {
		update_post_meta( $id, '_dcdesk_' . $key, wp_slash( $value ) );
	}
}

/**
 * Adds a dated line to the complaint's history.
 *
 * @param int    $id   Post ID.
 * @param string $text Note.
 */
function dcdesk_add_note( $id, $text ) {
	$user = wp_get_current_user();
	add_post_meta(
		$id,
		'_dcdesk_note',
		wp_slash(
			array(
				'when' => current_time( 'Y-m-d H:i' ),
				'who'  => $user->exists() ? $user->display_name : __( 'Website', 'kettle-ledger-data-complaints-desk' ),
				'text' => $text,
			)
		)
	);
}

/**
 * The complaint's history, oldest first.
 *
 * @param int $id Post ID.
 * @return array
 */
function dcdesk_notes( $id ) {
	return array_values( array_filter( get_post_meta( $id, '_dcdesk_note', false ), 'is_array' ) );
}

/**
 * Where a complaint stands, in a few words.
 *
 * @param array  $row   Complaint.
 * @param string $today Y-m-d, today if left out.
 * @return array Status key and label.
 */
function dcdesk_status( $row, $today = '' ) {
	if ( '' !== $row['closed'] ) {
		return array( 'closed', __( 'Closed', 'kettle-ledger-data-complaints-desk' ) );
	}
	if ( '' !== $row['acknowledged'] ) {
		return array( 'open', __( 'Acknowledged, outcome needed', 'kettle-ledger-data-complaints-desk' ) );
	}
	$left = dcdesk_days_until( $row['due'], $today );
	if ( $left < 0 ) {
		/* translators: %d: number of days. */
		return array( 'late', sprintf( _n( 'Acknowledgement %d day past day 30', 'Acknowledgement %d days past day 30', -$left, 'kettle-ledger-data-complaints-desk' ), -$left ) );
	}
	if ( 0 === $left ) {
		return array( 'soon', __( 'Acknowledge today', 'kettle-ledger-data-complaints-desk' ) );
	}
	/* translators: %d: number of days. */
	return array( $left <= 7 ? 'soon' : 'new', sprintf( _n( '%d day left to acknowledge', '%d days left to acknowledge', $left, 'kettle-ledger-data-complaints-desk' ), $left ) );
}
