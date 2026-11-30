<?php
/**
 * IRS feed: headlines are imported into a review queue ("Pending review"). Nothing appears on the
 * site until the admin approves it. Uses WordPress's built-in feed reader (no extra plugin needed).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'approach_news_import', 'approach_news_import_run' );

function approach_news_feed_url() {
	return esc_url_raw( (string) get_option( 'approach_news_feed_url', '' ) );
}

/** Number of imported headlines waiting for review. */
function approach_news_pending_count() {
	$q = new WP_Query( array( 'post_type' => 'tax_news', 'post_status' => 'pending', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false ) );
	return (int) $q->found_posts;
}

/**
 * Fetch the feed and save new items.
 * @return array { ok: bool, new: int, error?: string }
 */
function approach_news_import_run() {
	$url = approach_news_feed_url();
	if ( ! $url ) {
		return array( 'ok' => false, 'new' => 0, 'error' => 'no_url' );
	}
	include_once ABSPATH . WPINC . '/feed.php';
	$feed = fetch_feed( $url );
	if ( is_wp_error( $feed ) ) {
		update_option( 'approach_news_feed_status', array( 'time' => time(), 'ok' => false, 'msg' => $feed->get_error_message() ), false );
		return array( 'ok' => false, 'new' => 0, 'error' => $feed->get_error_message() );
	}
	$review  = (bool) get_option( 'approach_news_feed_draft', 1 );
	$cutoff  = time() - 45 * DAY_IN_SECONDS;
	$created = 0;
	$cat     = get_term_by( 'slug', 'irs', 'news_category' );

	foreach ( $feed->get_items( 0, 25 ) as $item ) {
		$guid = md5( (string) $item->get_id() . '|' . (string) $item->get_permalink() );
		$dup  = get_posts( array(
			'post_type'   => 'tax_news',
			'post_status' => array( 'publish', 'pending', 'draft', 'future', 'private', 'trash' ),
			'meta_key'    => '_tn_feed_guid',
			'meta_value'  => $guid,
			'fields'      => 'ids',
			'numberposts' => 1,
		) );
		if ( $dup ) {
			continue;
		}
		$ts = $item->get_date( 'U' ) ? (int) $item->get_date( 'U' ) : time();
		if ( $ts < $cutoff ) {
			continue; // skip old items on the first run
		}
		if ( $ts > time() ) {
			$ts = time();
		}
		$title   = wp_strip_all_tags( html_entity_decode( (string) $item->get_title(), ENT_QUOTES, 'UTF-8' ) );
		$excerpt = wp_trim_words( wp_strip_all_tags( html_entity_decode( (string) $item->get_description(), ENT_QUOTES, 'UTF-8' ) ), 35 );
		if ( '' === $title ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'     => 'tax_news',
			'post_status'   => $review ? 'pending' : 'publish',
			'post_title'    => $title,
			'post_excerpt'  => $excerpt,
			'post_content'  => $excerpt ? '<p>' . esc_html( $excerpt ) . '</p>' : '',
			'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $ts ) ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $ts ),
			'post_author'   => get_current_user_id() ? get_current_user_id() : 1,
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		if ( $cat ) {
			wp_set_object_terms( $id, (int) $cat->term_id, 'news_category' );
		}
		update_post_meta( $id, '_tn_feed_guid', $guid );
		update_post_meta( $id, '_tn_imported', time() );
		update_post_meta( $id, '_tn_source_link', esc_url_raw( (string) $item->get_permalink() ) );
		update_post_meta( $id, '_tn_source_label', 'IRS newsroom' );
		update_post_meta( $id, '_tn_homepage', '0' );
		$created++;
	}
	update_option( 'approach_news_feed_status', array( 'time' => time(), 'ok' => true, 'new' => $created ), false );

	if ( $created && $review && get_option( 'approach_news_feed_email', 1 ) ) {
		wp_mail(
			get_option( 'admin_email' ),
			sprintf( /* translators: %d: number of items */ _n( '%d new IRS headline is waiting for review', '%d new IRS headlines are waiting for review', $created, 'approach-news' ), $created ),
			sprintf( "%s\n\n%s", __( 'Review and approve them here:', 'approach-news' ), admin_url( 'edit.php?post_type=tax_news&page=approach-news-irs-feed' ) )
		);
	}
	return array( 'ok' => true, 'new' => $created );
}

/* -------- Approve / dismiss (admin-post) -------- */
add_action( 'admin_post_approach_news_review', function () {
	$id     = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$action = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	check_admin_referer( 'approach_news_review_' . $id );
	if ( ! $id || 'tax_news' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'approach-news' ) );
	}
	if ( 'approve' === $action ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		$msg = 'approved';
	} else {
		wp_trash_post( $id ); // stays in the trash so the same headline is never imported again
		$msg = 'dismissed';
	}
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'tax_news', 'page' => 'approach-news-irs-feed', 'done' => $msg ), admin_url( 'edit.php' ) ) );
	exit;
} );
