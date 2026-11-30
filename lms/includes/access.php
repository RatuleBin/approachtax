<?php
/**
 * Student-side access rules: no toolbar, no WordPress admin area, and a sensible place to land after sign-in.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * A "student-only" account has no staff capabilities (students, subscribers, customers).
 * Editors, authors, shop managers and administrators are never treated as students.
 */
function approach_lms_is_student_only( $user = null ) {
	if ( null === $user ) {
		$user = wp_get_current_user();
	}
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	return ! user_can( $user, 'edit_posts' ) && ! user_can( $user, 'manage_options' ) && ! user_can( $user, 'manage_woocommerce' );
}

/* ----------------------------------------------------------- admin toolbar */
add_filter( 'show_admin_bar', function ( $show ) {
	if ( approach_lms_is_student_only() && apply_filters( 'approach_lms_hide_admin_bar', true ) ) {
		return false;
	}
	return $show;
} );

/* ------------------------------------------------------- block /wp-admin */
/**
 * Runs on "init" (not "admin_init"): WordPress shows its own "not allowed" error for some admin
 * pages before admin_init fires, and students should simply be sent to their dashboard.
 */
add_action( 'init', function () {
	global $pagenow;
	if ( ! is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}
	// These must stay reachable: form handlers (contact form, Stripe return page) and asset loaders.
	if ( in_array( $pagenow, array( 'admin-post.php', 'admin-ajax.php', 'load-styles.php', 'load-scripts.php' ), true ) ) {
		return;
	}
	if ( ! is_user_logged_in() || ! approach_lms_is_student_only() ) {
		return;
	}
	if ( ! apply_filters( 'approach_lms_block_admin', true ) ) {
		return;
	}
	wp_safe_redirect( approach_lms_dashboard_url() );
	exit;
}, 1 );

/* ------------------------------------------------- where students land */
/** After signing in, students go to their dashboard instead of wp-admin. */
add_filter( 'login_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user && ! is_wp_error( $user ) && approach_lms_is_student_only( $user ) && apply_filters( 'approach_lms_block_admin', true ) ) {
		if ( ! $requested || false !== strpos( $requested, 'wp-admin' ) ) {
			return approach_lms_dashboard_url();
		}
	}
	return $redirect_to;
}, 10, 3 );

/** After signing out, students return to the website home page. */
add_filter( 'logout_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user && ! is_wp_error( $user ) && approach_lms_is_student_only( $user ) && ! $requested ) {
		return add_query_arg( 'approach_notice', 'signedout', home_url( '/' ) );
	}
	return $redirect_to;
}, 10, 3 );
