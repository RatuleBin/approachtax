<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The three fixed categories: slug => label, badge, colour. */
function approach_news_categories() {
	return array(
		'irs'         => array( 'label' => __( 'IRS News & Updates', 'approach-news' ), 'badge' => 'IRS', 'color' => '#0a1640' ),
		'approachtax' => array( 'label' => __( 'ApproachTax Articles', 'approach-news' ), 'badge' => 'ApproachTax', 'color' => '#FF6648' ),
		'external'    => array( 'label' => __( 'From Around the Web', 'approach-news' ), 'badge' => 'External', 'color' => '#1f4d3a' ),
	);
}

/** Category slug of a post (irs | approachtax | external). */
function approach_news_cat( $post_id = 0 ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$terms   = get_the_terms( $post_id, 'news_category' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$slug = $terms[0]->slug;
		if ( isset( approach_news_categories()[ $slug ] ) ) {
			return $slug;
		}
	}
	return 'approachtax';
}

function approach_news_meta( $post_id, $key, $default = '' ) {
	$v = get_post_meta( $post_id, '_tn_' . $key, true );
	return ( '' === $v || false === $v ) ? $default : $v;
}

function approach_news_flag( $post_id, $key ) {
	return '1' === (string) get_post_meta( $post_id, '_tn_' . $key, true );
}

/** Where a card sends the reader: the original site for external posts, otherwise the post page. */
function approach_news_card_url( $post_id ) {
	if ( 'external' === approach_news_cat( $post_id ) ) {
		$url = approach_news_meta( $post_id, 'original_url' );
		if ( $url ) {
			return $url;
		}
	}
	return get_permalink( $post_id );
}

/** Whole minutes to read, from the article text (about 200 words a minute). */
function approach_news_read_minutes( $post_id ) {
	$words = str_word_count( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/** The lime NEW badge in the menu: first 30 days after the plugin was activated. */
function approach_news_badge_active() {
	$launched = (int) get_option( 'approach_news_launched', 0 );
	return $launched && ( time() - $launched ) < 30 * DAY_IN_SECONDS;
}

/** URL of the Tax News page (/tax-news/), optionally filtered to a category. */
function approach_news_archive_url( $cat = '' ) {
	$url = get_post_type_archive_link( 'tax_news' );
	$url = $url ? $url : home_url( '/tax-news/' );
	return $cat ? add_query_arg( 'ncat', $cat, $url ) : $url;
}

/** Can the current visitor read a students-only post? Students are signed-in users (there is no public registration). */
function approach_news_can_read( $post_id ) {
	return ! approach_news_flag( $post_id, 'students_only' ) || is_user_logged_in();
}

/* ------------------------------------------------------------ key IRS dates */
/** Saved dates [ ['date'=>'2027-01-15','label'=>'...'] ], soonest first, past dates removed unless asked. */
function approach_news_key_dates( $include_past = false ) {
	$rows = get_option( 'approach_news_key_dates', null );
	if ( null === $rows ) {
		$rows = approach_news_default_dates();
	}
	$out   = array();
	$today = current_time( 'Y-m-d' );
	foreach ( (array) $rows as $r ) {
		if ( empty( $r['date'] ) || empty( $r['label'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $r['date'] ) ) {
			continue;
		}
		if ( ! $include_past && $r['date'] < $today ) {
			continue;
		}
		$out[] = array( 'date' => $r['date'], 'label' => $r['label'] );
	}
	usort( $out, function ( $a, $b ) { return strcmp( $a['date'], $b['date'] ); } );
	return $out;
}

/** Starting values; edit them under Tax News > Key IRS dates. Always confirm on IRS.gov. */
function approach_news_default_dates() {
	return array(
		array( 'date' => '2027-01-15', 'label' => 'Q4 estimated tax payment due' ),
		array( 'date' => '2027-02-01', 'label' => 'W-2 and 1099-NEC due to recipients and the IRS' ),
		array( 'date' => '2027-04-15', 'label' => 'Individual returns and extension requests due' ),
		array( 'date' => '2027-10-15', 'label' => 'Extended individual returns due' ),
	);
}

/* --------------------------------------------------------------- queries */
function approach_news_query( $args = array() ) {
	$defaults = array(
		'post_type'           => 'tax_news',
		'post_status'         => 'publish',
		'posts_per_page'      => 9,
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);
	return new WP_Query( array_merge( $defaults, $args ) );
}

function approach_news_cat_tax_query( $cat ) {
	return $cat && isset( approach_news_categories()[ $cat ] )
		? array( array( 'taxonomy' => 'news_category', 'field' => 'slug', 'terms' => $cat ) )
		: array();
}

/**
 * Homepage picks: the newest posts marked "Show on homepage", one from each category where possible,
 * topped up with the next newest if a category has none. Up to $limit WP_Post objects, newest first.
 */
function approach_news_homepage_posts( $limit = 3 ) {
	$picked = array();
	$ids    = array();
	foreach ( array( 'irs', 'approachtax', 'external' ) as $slug ) {
		$q = approach_news_query( array(
			'posts_per_page' => 1,
			'tax_query'      => approach_news_cat_tax_query( $slug ),
			'meta_query'     => array( array( 'key' => '_tn_homepage', 'value' => '1' ) ),
		) );
		if ( $q->posts ) {
			$picked[] = $q->posts[0];
			$ids[]    = $q->posts[0]->ID;
		}
	}
	if ( count( $picked ) < $limit ) {
		$q = approach_news_query( array(
			'posts_per_page' => $limit - count( $picked ),
			'post__not_in'   => $ids ? $ids : array( 0 ),
			'meta_query'     => array( array( 'key' => '_tn_homepage', 'value' => '1' ) ),
		) );
		$picked = array_merge( $picked, $q->posts );
	}
	usort( $picked, function ( $a, $b ) { return strcmp( $b->post_date, $a->post_date ); } );
	return array_slice( $picked, 0, $limit );
}

/** Number of published posts newer than a timestamp (dashboard badge). */
function approach_news_count_since( $timestamp ) {
	$q = approach_news_query( array(
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'date_query'     => array( array( 'after' => gmdate( 'Y-m-d H:i:s', (int) $timestamp ), 'inclusive' => false, 'column' => 'post_date_gmt' ) ),
	) );
	return (int) $q->found_posts;
}

/** Courses a post can link to (needs the Approach Courses plugin). id => title */
function approach_news_course_choices() {
	$out = array();
	if ( post_type_exists( 'approach_course' ) ) {
		foreach ( get_posts( array( 'post_type' => 'approach_course', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) ) as $c ) {
			$out[ $c->ID ] = $c->post_title;
		}
	}
	return $out;
}

/** The post shown big at the top of Tax News: newest "Feature at top", else newest ApproachTax article, else newest post. */
function approach_news_featured_id() {
	$tries = array(
		array( 'meta_query' => array( array( 'key' => '_tn_featured', 'value' => '1' ) ) ),
		array( 'tax_query' => approach_news_cat_tax_query( 'approachtax' ) ),
		array(),
	);
	foreach ( $tries as $args ) {
		$q = approach_news_query( array_merge( array( 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ), $args ) );
		if ( $q->posts ) {
			return (int) $q->posts[0];
		}
	}
	return 0;
}
