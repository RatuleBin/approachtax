<?php
/**
 * REST endpoints (namespace approach/v1, same as the Approach Courses plugin):
 *   POST news/subscribe  newsletter sign-up (public)
 *   POST news/view       counts an article view (public)
 *   GET  news/dashboard  data for the student dashboard (signed in)
 *   POST news/seen       marks Tax News as seen (signed in)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'rest_api_init', function () {
	$ns = 'approach/v1';
	register_rest_route( $ns, '/news/subscribe', array(
		'methods' => 'POST', 'callback' => 'approach_news_rest_subscribe', 'permission_callback' => '__return_true',
	) );
	register_rest_route( $ns, '/news/view', array(
		'methods' => 'POST', 'callback' => 'approach_news_rest_view', 'permission_callback' => '__return_true',
	) );
	register_rest_route( $ns, '/news/dashboard', array(
		'methods' => 'GET', 'callback' => 'approach_news_rest_dashboard', 'permission_callback' => 'is_user_logged_in',
	) );
	register_rest_route( $ns, '/news/seen', array(
		'methods' => 'POST', 'callback' => 'approach_news_rest_seen', 'permission_callback' => 'is_user_logged_in',
	) );
} );

function approach_news_rest_subscribe( WP_REST_Request $req ) {
	// Bots: hidden field must be empty and the form must have been open a few seconds.
	if ( '' !== (string) $req->get_param( 'website' ) || (int) $req->get_param( 'human' ) < 2 ) {
		return new WP_REST_Response( array( 'ok' => true, 'message' => __( 'Check your inbox to confirm your subscription.', 'approach-news' ) ), 200 ); // look successful to bots
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$key = 'approach_news_sub_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= 8 ) {
		return new WP_REST_Response( array( 'ok' => false, 'message' => __( 'Too many attempts. Please try again in an hour.', 'approach-news' ) ), 429 );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );

	$result = approach_news_subscribe( (string) $req->get_param( 'email' ), (string) $req->get_param( 'source' ) );
	$map    = array(
		'ok'      => array( true, __( 'Almost done! Check your inbox and confirm your email.', 'approach-news' ) ),
		'exists'  => array( true, __( 'You are already subscribed. See you Monday!', 'approach-news' ) ),
		'invalid' => array( false, __( 'Please enter a valid email address.', 'approach-news' ) ),
		'send'    => array( false, __( 'We could not send the confirmation email. Please try again later.', 'approach-news' ) ),
	);
	$m = isset( $map[ $result ] ) ? $map[ $result ] : $map['send'];
	return new WP_REST_Response( array( 'ok' => $m[0], 'message' => $m[1] ), $m[0] ? 200 : 400 );
}

function approach_news_rest_view( WP_REST_Request $req ) {
	$id = absint( $req->get_param( 'id' ) );
	if ( ! $id || 'tax_news' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || current_user_can( 'edit_posts' ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 200 );
	}
	update_post_meta( $id, '_tn_views', (int) get_post_meta( $id, '_tn_views', true ) + 1 );
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

/** When the signed-in student last looked at Tax News (a timestamp). New students start from their sign-up date. */
function approach_news_last_seen( $user_id ) {
	$seen = (int) get_user_meta( $user_id, 'approach_news_seen', true );
	if ( ! $seen ) {
		$user = get_userdata( $user_id );
		$seen = $user ? strtotime( $user->user_registered . ' UTC' ) : time();
	}
	return $seen;
}

function approach_news_rest_seen() {
	update_user_meta( get_current_user_id(), 'approach_news_seen', time() );
	return new WP_REST_Response( array( 'ok' => true ), 200 );
}

function approach_news_rest_dashboard() {
	$uid  = get_current_user_id();
	$seen = approach_news_last_seen( $uid );

	$latest = array();
	$q      = approach_news_query( array( 'posts_per_page' => 3, 'tax_query' => approach_news_cat_tax_query( 'irs' ) ) );
	foreach ( $q->posts as $p ) {
		$latest[] = array(
			'title'  => get_the_title( $p ),
			'url'    => get_permalink( $p ),
			'date'   => get_the_date( 'M j, Y', $p ),
			'unread' => strtotime( $p->post_date_gmt . ' UTC' ) > $seen,
		);
	}

	$dates = approach_news_key_dates();
	$next  = null;
	$then  = array();
	foreach ( $dates as $i => $d ) {
		$ts = strtotime( $d['date'] . ' 12:00:00 UTC' );
		if ( 0 === $i ) {
			$next = array(
				'month' => gmdate( 'M', $ts ), 'day' => (int) gmdate( 'j', $ts ), 'label' => $d['label'],
				'days'  => max( 0, (int) floor( ( $ts - current_time( 'timestamp', true ) ) / DAY_IN_SECONDS ) ),
			);
		} elseif ( count( $then ) < 2 ) {
			$then[] = gmdate( 'M j', $ts ) . ' · ' . $d['label'];
		}
	}

	return new WP_REST_Response( array(
		'unread' => approach_news_count_since( $seen ),
		'latest' => $latest,
		'next'   => $next,
		'then'   => $then,
		'url'    => approach_news_archive_url(),
	), 200 );
}
