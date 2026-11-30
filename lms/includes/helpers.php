<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------- options */
function approach_lms_option( $key, $default = '' ) {
	// Secrets can live in wp-config.php instead of the database:
	//   define( 'APPROACH_LMS_STRIPE_SECRET', 'sk_live_...' );
	//   define( 'APPROACH_LMS_STRIPE_WEBHOOK_SECRET', 'whsec_...' );
	if ( 'stripe_secret' === $key && defined( 'APPROACH_LMS_STRIPE_SECRET' ) && APPROACH_LMS_STRIPE_SECRET ) {
		return APPROACH_LMS_STRIPE_SECRET;
	}
	if ( 'stripe_webhook_secret' === $key && defined( 'APPROACH_LMS_STRIPE_WEBHOOK_SECRET' ) && APPROACH_LMS_STRIPE_WEBHOOK_SECRET ) {
		return APPROACH_LMS_STRIPE_WEBHOOK_SECRET;
	}
	$opts = get_option( 'approach_lms_settings', array() );
	return isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : $default;
}

/**
 * Demo / test mode: until a real Stripe secret key (sk_... or rk_...) is saved, "Enroll" enrolls the student
 * instantly and takes no money. Saving a real key switches the site to real Stripe payments automatically.
 * Settings > Payment mode > "Stripe only" turns demo mode off for good.
 */
function approach_lms_demo_mode() {
	$demo = true;
	if ( 'stripe' === approach_lms_option( 'payment_mode', 'auto' ) ) {
		$demo = false;
	} elseif ( preg_match( '/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/', (string) approach_lms_option( 'stripe_secret' ) ) ) {
		$demo = false;
	}
	return (bool) apply_filters( 'approach_lms_demo_mode', $demo );
}

function approach_lms_default_currency() {
	return strtolower( approach_lms_option( 'currency', 'usd' ) );
}

/* ----------------------------------------------------------------- money */
/** Zero-decimal currencies per Stripe. */
function approach_lms_is_zero_decimal( $currency ) {
	return in_array( strtolower( $currency ), array( 'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf' ), true );
}

function approach_lms_to_minor_units( $amount, $currency ) {
	return approach_lms_is_zero_decimal( $currency ) ? (int) round( (float) $amount ) : (int) round( (float) $amount * 100 );
}

function approach_lms_from_minor_units( $minor, $currency ) {
	return approach_lms_is_zero_decimal( $currency ) ? (float) $minor : ( (float) $minor ) / 100;
}

/**
 * Cut a string to a maximum length without needing the (optional) mbstring extension.
 * Used for the Stripe metadata fields, which have a hard character limit.
 */
function approach_lms_substr( $text, $length ) {
	$text = (string) $text;
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $text, 0, $length );
	}
	return substr( $text, 0, $length );
}

function approach_lms_money( $minor, $currency = 'usd' ) {
	$amount = approach_lms_from_minor_units( $minor, $currency );
	$symbols = array( 'usd' => '$', 'eur' => '€', 'gbp' => '£', 'cad' => 'CA$', 'aud' => 'A$', 'htg' => 'G', 'bdt' => '৳' );
	$cur    = strtolower( $currency );
	$dec    = approach_lms_is_zero_decimal( $cur ) ? 0 : 2;
	$num    = number_format_i18n( $amount, $dec );
	return isset( $symbols[ $cur ] ) ? $symbols[ $cur ] . $num : strtoupper( $cur ) . ' ' . $num;
}

/* ---------------------------------------------------------------- courses */
function approach_lms_get_course( $id_or_slug ) {
	if ( is_numeric( $id_or_slug ) ) {
		$post = get_post( (int) $id_or_slug );
	} else {
		$post = get_page_by_path( sanitize_title( $id_or_slug ), OBJECT, 'approach_course' );
	}
	return ( $post && 'approach_course' === $post->post_type ) ? $post : null;
}

function approach_lms_course_price_minor( $course_id ) {
	$price = (float) get_post_meta( $course_id, '_approach_price', true );
	return approach_lms_to_minor_units( $price, approach_lms_course_currency( $course_id ) );
}

function approach_lms_course_currency( $course_id ) {
	$cur = get_post_meta( $course_id, '_approach_currency', true );
	return $cur ? strtolower( $cur ) : approach_lms_default_currency();
}

function approach_lms_curriculum( $course_id ) {
	$raw = get_post_meta( $course_id, '_approach_curriculum', true );
	$arr = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	return is_array( $arr ) ? $arr : array();
}

function approach_lms_lesson_count( $course_id ) {
	$n = 0;
	foreach ( approach_lms_curriculum( $course_id ) as $module ) {
		$n += isset( $module['lessons'] ) ? count( $module['lessons'] ) : 0;
	}
	return $n;
}

function approach_lms_course_image_url( $course_id, $size = 'large' ) {
	$url = get_the_post_thumbnail_url( $course_id, $size );
	return $url ? $url : '';
}

/* ------------------------------------------------------------- dashboard */
/** URL of the student dashboard page (theme page template "Student Dashboard"). */
function approach_lms_dashboard_url( $slug = '' ) {
	$url = '';
	if ( function_exists( 'approach_dashboard_url' ) ) {
		$url = approach_dashboard_url();
	}
	if ( ! $url ) {
		$pages = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_wp_page_template',
			'meta_value'     => 'page-dashboard.php',
		) );
		$url = $pages ? get_permalink( $pages[0] ) : home_url( '/dashboard/' );
	}
	$url = apply_filters( 'approach_lms_dashboard_url', $url );
	return $slug ? trailingslashit( $url ) . '#/' . rawurlencode( $slug ) : $url;
}

/* ----------------------------------------------------------- enrollments */
/** Does the user have active access to the course? */
function approach_lms_user_has_access( $user_id, $course_id ) {
	if ( ! $user_id ) {
		return false;
	}
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id = %d AND course_id = %d AND status = 'active' LIMIT 1", $user_id, $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

function approach_lms_user_course_ids( $user_id ) {
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );
	return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT course_id FROM $t WHERE user_id = %d AND status = 'active'", $user_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}

/* ----------------------------------------------------------------- misc */
function approach_lms_client_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

/** Allowed capability for the admin screens. */
function approach_lms_cap() {
	return 'manage_options';
}
