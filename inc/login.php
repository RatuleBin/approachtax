<?php
/**
 * Branded login screen: restyles WordPress's own wp-login.php (sign in, lost password, set password).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'login_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_enqueue_style( 'approach-fonts', 'https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Manrope:wght@400;500;600;700;800&display=swap', array(), null );
	wp_enqueue_style( 'approach-login', $uri . '/assets/css/login.css', array( 'login', 'approach-fonts' ), filemtime( $dir . '/assets/css/login.css' ) );

	$logo = $uri . '/assets/img/logo-white.png';
	if ( has_custom_logo() ) {
		$src = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
		if ( $src ) {
			$logo = $src[0];
		}
	}
	wp_add_inline_style( 'approach-login', 'body.login #login h1 a{background-image:url("' . esc_url_raw( $logo ) . '") !important;}' );
} );

add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return get_bloginfo( 'name' ); } );
add_filter( 'login_display_language_dropdown', '__return_false' );
add_filter( 'login_body_class', function ( $classes ) {
	$classes[] = 'ap-login';
	return $classes;
} );

/** Friendly heading above the form (different for each screen). */
add_filter( 'login_message', function ( $message ) {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
	// Who is signing in? Going to wp-admin means the site team; coming from the dashboard (or a course
	// purchase) means a student; opening wp-login.php directly is neither, so keep the wording neutral.
	$redirect = isset( $_REQUEST['redirect_to'] ) ? (string) wp_unslash( $_REQUEST['redirect_to'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$login    = array( __( 'Sign in', 'approach-tax' ), __( 'Welcome back. Sign in to your account.', 'approach-tax' ) );
	if ( false !== strpos( $redirect, 'wp-admin' ) ) {
		$login = array( __( 'Admin login', 'approach-tax' ), __( 'Sign in to manage your website.', 'approach-tax' ) );
	} elseif ( isset( $_GET['approach_notice'] ) || ( $redirect && function_exists( 'approach_dashboard_url' ) && 0 === strpos( $redirect, (string) approach_dashboard_url() ) ) || false !== stripos( $redirect, 'dashboard' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$login = array( __( 'Student login', 'approach-tax' ), __( 'Sign in to continue your courses.', 'approach-tax' ) );
	}
	$copy   = array(
		'login'        => $login,
		'lostpassword' => array( __( 'Reset your password', 'approach-tax' ), __( 'We will email you a link to choose a new one.', 'approach-tax' ) ),
		'rp'           => array( __( 'Choose a new password', 'approach-tax' ), __( 'Pick something you will remember.', 'approach-tax' ) ),
		'resetpass'    => array( __( 'Choose a new password', 'approach-tax' ), __( 'Pick something you will remember.', 'approach-tax' ) ),
	);
	if ( ! isset( $copy[ $action ] ) ) {
		return $message;
	}
	return '<div class="ap-login-intro"><h2>' . esc_html( $copy[ $action ][0] ) . '</h2><p>' . esc_html( $copy[ $action ][1] ) . '</p></div>' . $message;
}, 5 );

/** "Need help?" line under the form. */
add_action( 'login_footer', function () {
	printf(
		'<p class="ap-login-help">%s <a href="%s">%s</a></p>',
		esc_html__( 'Need help signing in?', 'approach-tax' ),
		esc_url( approach_contact_url() ),
		esc_html__( 'Contact us', 'approach-tax' )
	);
} );

/* -------------------------------------------------------------------------
 * Who goes where after signing in
 *   - Site team (admins, editors, authors)  -> WordPress dashboard (wp-admin)
 *   - Students (everyone else)              -> Student dashboard
 * Students have their own entry link: /student-login/
 * ---------------------------------------------------------------------- */

/** Site team = anyone who can work inside wp-admin. Everyone else is treated as a student. */
function approach_is_staff( $user ) {
	return $user && ! is_wp_error( $user ) && ( user_can( $user, 'manage_options' ) || user_can( $user, 'edit_posts' ) );
}

/** The link to give students: sign in, then the student dashboard opens. */
function approach_student_login_url() {
	return home_url( '/student-login/' );
}

/** /student-login/ -> WordPress login screen that opens the student dashboard afterwards (no page needs to exist). */
add_action( 'parse_request', function ( $wp ) {
	$path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
	if ( 'student-login' !== $path ) {
		return;
	}
	$dash = function_exists( 'approach_dashboard_url' ) ? approach_dashboard_url() : home_url( '/dashboard/' );
	wp_safe_redirect( is_user_logged_in() ? $dash : wp_login_url( $dash ) );
	exit;
} );

/** After login: staff -> wp-admin, students -> student dashboard. Runs last so nothing else can override it. */
add_filter( 'login_redirect', function ( $redirect_to, $requested, $user ) {
	if ( ! $user || is_wp_error( $user ) ) {
		return $redirect_to;
	}
	$requested = (string) $requested;
	$dash      = untrailingslashit( function_exists( 'approach_dashboard_url' ) ? approach_dashboard_url() : home_url( '/dashboard/' ) );
	$to_dash   = '' !== $requested && 0 === strpos( $requested, $dash );
	$to_admin  = '' !== $requested && false !== strpos( $requested, 'wp-admin' );

	if ( approach_is_staff( $user ) ) {
		// Keep a specific page they asked for (e.g. wp-admin/post.php?...), otherwise always the WP dashboard.
		if ( '' !== $requested && ! $to_dash ) {
			delete_transient( 'ap_staff_login_' . $user->ID );
			return $redirect_to;
		}
		return admin_url();
	}
	// Student: dashboard, unless they were sent here from a specific page of the site (e.g. a students-only article).
	return ( '' !== $requested && ! $to_admin ) ? $redirect_to : ( $dash . '/' );
}, PHP_INT_MAX, 3 );

/** Students never see wp-admin or the black admin bar. */
add_action( 'admin_init', function () {
	global $pagenow;
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || 'admin-post.php' === $pagenow ) {
		return;
	}
	if ( is_user_logged_in() && ! approach_is_staff( wp_get_current_user() ) ) {
		wp_safe_redirect( approach_dashboard_url() );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $show ) {
	return approach_is_staff( wp_get_current_user() ) ? $show : false;
} );

/**
 * Safety net: if another plugin sends a staff member to the front-end (e.g. the student dashboard) right after
 * signing in, bounce them to wp-admin once. Only the first page after a login is affected.
 */
add_action( 'wp_login', function ( $user_login, $user ) {
	if ( approach_is_staff( $user ) ) {
		set_transient( 'ap_staff_login_' . $user->ID, 1, 2 * MINUTE_IN_SECONDS );
	}
}, 1, 2 );
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() ) {
		return;
	}
	$user = wp_get_current_user();
	$key  = 'ap_staff_login_' . $user->ID;
	if ( get_transient( $key ) && approach_is_staff( $user ) ) {
		delete_transient( $key );
		wp_safe_redirect( admin_url() );
		exit;
	}
}, 0 );
