<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function approach_lms_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'approach_' . $name;
}

function approach_lms_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$charset = $wpdb->get_charset_collate();
	$enroll  = approach_lms_table( 'enrollments' );
	$prog    = approach_lms_table( 'progress' );
	$rev     = approach_lms_table( 'reviews' );

	dbDelta( "CREATE TABLE $enroll (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'pending',
  source varchar(20) NOT NULL DEFAULT 'stripe',
  amount bigint(20) NOT NULL DEFAULT 0,
  currency varchar(10) NOT NULL DEFAULT 'usd',
  email varchar(190) NOT NULL DEFAULT '',
  name varchar(190) NOT NULL DEFAULT '',
  phone varchar(60) NOT NULL DEFAULT '',
  stripe_session varchar(190) NULL DEFAULT NULL,
  stripe_pi varchar(190) NULL DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY stripe_session (stripe_session),
  KEY user_id (user_id),
  KEY course_id (course_id),
  KEY status (status),
  KEY stripe_pi (stripe_pi)
) $charset;" );

	dbDelta( "CREATE TABLE $prog (
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  data longtext NULL,
  percent tinyint(3) unsigned NOT NULL DEFAULT 0,
  study_seconds int(10) unsigned NOT NULL DEFAULT 0,
  last_activity datetime NULL,
  PRIMARY KEY  (user_id,course_id)
) $charset;" );

	// One review per student per course (user_course is unique).
	dbDelta( "CREATE TABLE $rev (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  rating tinyint(3) unsigned NOT NULL DEFAULT 5,
  body text NULL,
  images text NULL,
  video_url varchar(500) NOT NULL DEFAULT '',
  video_file varchar(500) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'published',
  featured tinyint(1) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_course (user_id,course_id),
  KEY course_status (course_id,status),
  KEY status (status)
) $charset;" );

	update_option( 'approach_lms_db_version', APPROACH_LMS_VERSION );
}

function approach_lms_register_role() {
	if ( ! get_role( 'approach_student' ) ) {
		add_role( 'approach_student', __( 'Student', 'approach-courses' ), array( 'read' => true ) );
	}
}

/* ------------------------------------------------------------------ users */
/**
 * Return the user id for this email, creating a Student account if needed.
 *
 * @return array [ user_id|WP_Error, created(bool) ]
 */
function approach_lms_find_or_create_user( $email, $name = '', $phone = '' ) {
	$email = sanitize_email( $email );
	if ( ! is_email( $email ) ) {
		return array( new WP_Error( 'bad_email', __( 'Please enter a valid email address.', 'approach-courses' ) ), false );
	}
	$existing = get_user_by( 'email', $email );
	if ( $existing ) {
		if ( $phone && ! get_user_meta( $existing->ID, 'approach_phone', true ) ) {
			update_user_meta( $existing->ID, 'approach_phone', $phone );
		}
		return array( $existing->ID, false );
	}

	$parts = preg_split( '/\s+/', trim( (string) $name ), 2 );
	$first = isset( $parts[0] ) ? $parts[0] : '';
	$last  = isset( $parts[1] ) ? $parts[1] : '';

	$base  = sanitize_user( current( explode( '@', $email ) ), true );
	$base  = $base ? $base : 'student';
	$login = $base;
	$i     = 1;
	while ( username_exists( $login ) ) {
		$login = $base . $i;
		$i++;
	}

	$user_id = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => wp_generate_password( 24, true, true ),
		'first_name'   => $first,
		'last_name'    => $last,
		'display_name' => trim( $name ) ? trim( $name ) : $login,
		'role'         => 'approach_student',
	) );
	if ( is_wp_error( $user_id ) ) {
		// The webhook and the return page can run at the same moment; if the other one just created this account, use it.
		$again = get_user_by( 'email', $email );
		return $again ? array( $again->ID, false ) : array( $user_id, false );
	}
	if ( $phone ) {
		update_user_meta( $user_id, 'approach_phone', $phone );
	}
	update_user_meta( $user_id, 'approach_welcome_pending', 1 );
	return array( $user_id, true );
}

/* ------------------------------------------------------------ enrollments */
function approach_lms_get_enrollment_by_session( $session_id ) {
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE stripe_session = %s", $session_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function approach_lms_get_enrollment( $id ) {
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/** Insert a new enrollment row. Returns the new id. */
function approach_lms_insert_enrollment( $args ) {
	global $wpdb;
	$now  = current_time( 'mysql', true );
	$data = wp_parse_args( $args, array(
		'user_id'        => 0,
		'course_id'      => 0,
		'status'         => 'pending',
		'source'         => 'stripe',
		'amount'         => 0,
		'currency'       => approach_lms_default_currency(),
		'email'          => '',
		'name'           => '',
		'phone'          => '',
		'stripe_session' => null,
		'stripe_pi'      => null,
		'created_at'     => $now,
		'updated_at'     => $now,
	) );
	$wpdb->insert( approach_lms_table( 'enrollments' ), $data );
	return (int) $wpdb->insert_id;
}

function approach_lms_update_enrollment( $id, $fields ) {
	global $wpdb;
	$fields['updated_at'] = current_time( 'mysql', true );
	return $wpdb->update( approach_lms_table( 'enrollments' ), $fields, array( 'id' => (int) $id ) );
}

/**
 * Give a user access to a course manually (no payment).
 * Restores a revoked enrollment rather than duplicating it. Refunded, disputed or abandoned
 * payments are never "reactivated": a separate manual enrollment is created instead, so
 * revenue figures stay accurate.
 *
 * @param bool $notify Send the enrollment email to the student.
 * @return int Enrollment id.
 */
function approach_lms_grant_manual_access( $user_id, $course_id, $notify = true ) {
	global $wpdb;
	$t   = approach_lms_table( 'enrollments' );
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $t WHERE user_id = %d AND course_id = %d AND status IN ('active','revoked') ORDER BY id DESC LIMIT 1", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	if ( $row ) {
		if ( 'active' !== $row->status ) {
			approach_lms_update_enrollment( $row->id, array( 'status' => 'active' ) );
			do_action( 'approach_lms_enrolled', $user_id, $course_id, (int) $row->id, $notify );
		}
		return (int) $row->id;
	}
	$user = get_userdata( $user_id );
	$id   = approach_lms_insert_enrollment( array(
		'user_id'   => $user_id,
		'course_id' => $course_id,
		'status'    => 'active',
		'source'    => 'manual',
		'amount'    => 0,
		'currency'  => approach_lms_course_currency( $course_id ),
		'email'     => $user ? $user->user_email : '',
		'name'      => $user ? $user->display_name : '',
	) );
	do_action( 'approach_lms_enrolled', $user_id, $course_id, $id, $notify );
	return $id;
}

/* --------------------------------------------------------------- progress */
function approach_lms_get_progress( $user_id ) {
	global $wpdb;
	$t    = approach_lms_table( 'progress' );
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT course_id, data FROM $t WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$post = get_post( $row->course_id );
		$data = json_decode( (string) $row->data, true );
		if ( $post && is_array( $data ) ) {
			$out[ $post->post_name ] = $data;
		}
	}
	return $out;
}

function approach_lms_save_progress( $user_id, $course_id, $data, $percent, $seconds ) {
	global $wpdb;
	$wpdb->replace( approach_lms_table( 'progress' ), array(
		'user_id'       => $user_id,
		'course_id'     => $course_id,
		'data'          => wp_json_encode( $data ),
		'percent'       => max( 0, min( 100, (int) $percent ) ),
		'study_seconds' => max( 0, (int) $seconds ),
		'last_activity' => current_time( 'mysql', true ),
	) );
}

function approach_lms_progress_summary( $user_id, $course_id ) {
	global $wpdb;
	$t = approach_lms_table( 'progress' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT percent, study_seconds, last_activity FROM $t WHERE user_id = %d AND course_id = %d", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

add_action( 'delete_user', function ( $user_id ) {
	global $wpdb;
	$wpdb->delete( approach_lms_table( 'progress' ), array( 'user_id' => (int) $user_id ) );
} );

/* ------------------------------------------------------------------ email */
add_action( 'approach_lms_enrolled', 'approach_lms_send_enrollment_email', 10, 4 );
function approach_lms_send_enrollment_email( $user_id, $course_id, $enrollment_id, $notify = true ) {
	if ( ! $notify || 'no' === approach_lms_option( 'send_emails', 'yes' ) ) {
		return;
	}
	$user   = get_userdata( $user_id );
	$course = get_post( $course_id );
	if ( ! $user || ! $course ) {
		return;
	}
	$subject = sprintf( /* translators: %s: course title */ __( 'You are enrolled: %s', 'approach-courses' ), $course->post_title );
	$body    = sprintf(
		/* translators: 1: first name, 2: course title, 3: dashboard link, 4: site name */
		__( "Hi %1\$s,\n\nYou now have access to \"%2\$s\".\n\nOpen your dashboard to start learning:\n%3\$s\n\nIf you need help, just reply to this email.\n\n— %4\$s", 'approach-courses' ),
		$user->first_name ? $user->first_name : $user->display_name,
		$course->post_title,
		approach_lms_dashboard_url( $course->post_name ),
		get_bloginfo( 'name' )
	);
	wp_mail( $user->user_email, $subject, $body );

	// Only paid sales notify the site owner; manual enrollments are done by the owner themselves.
	$enrollment = approach_lms_get_enrollment( $enrollment_id );
	if ( $enrollment && in_array( $enrollment->source, array( 'manual', 'demo' ), true ) ) {
		return;
	}
	$admin = approach_lms_option( 'notify_email', get_option( 'admin_email' ) );
	if ( $admin && 'yes' === approach_lms_option( 'notify_admin', 'yes' ) ) {
		wp_mail(
			$admin,
			sprintf( __( 'New enrollment: %s', 'approach-courses' ), $course->post_title ),
			sprintf( "%s (%s) enrolled in %s.\n\n%s", $user->display_name, $user->user_email, $course->post_title, admin_url( 'edit.php?post_type=approach_course&page=approach-students&student=' . $user_id ) )
		);
	}
}
