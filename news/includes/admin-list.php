<?php
/** The "All posts" list: category badge, status, date, views and "On homepage" columns. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'manage_tax_news_posts_columns', function () {
	return array(
		'cb'         => '<input type="checkbox">',
		'title'      => __( 'Title', 'approach-news' ),
		'tn_cat'     => __( 'Category', 'approach-news' ),
		'tn_status'  => __( 'Status', 'approach-news' ),
		'tn_date'    => __( 'Date', 'approach-news' ),
		'tn_views'   => __( 'Views', 'approach-news' ),
		'tn_home'    => __( 'On homepage', 'approach-news' ),
	);
} );

add_action( 'manage_tax_news_posts_custom_column', function ( $col, $post_id ) {
	switch ( $col ) {
		case 'tn_cat':
			$cat = approach_news_cat( $post_id );
			$all = approach_news_categories();
			printf( '<span class="tn-badge tn-badge--%s">%s</span>', esc_attr( $cat ), esc_html( $all[ $cat ]['badge'] ) );
			break;
		case 'tn_status':
			$status = get_post_status( $post_id );
			if ( 'publish' === $status ) {
				echo '<span style="color:#1f4d3a;font-weight:600">&bull; ' . esc_html__( 'Published', 'approach-news' ) . '</span>';
			} elseif ( 'future' === $status ) {
				echo '<span style="font-weight:600">&#9719; ' . esc_html( sprintf( __( 'Scheduled · %s', 'approach-news' ), get_the_date( 'M j', $post_id ) ) ) . '</span>';
			} elseif ( 'pending' === $status ) {
				echo '<span style="color:#b45309;font-weight:600">&#9679; ' . esc_html__( 'Pending review', 'approach-news' ) . '</span>';
			} elseif ( 'trash' === $status ) {
				echo esc_html__( 'Trash', 'approach-news' );
			} else {
				echo '<span style="color:#c2410c;font-weight:600">&#9675; ' . esc_html__( 'Draft', 'approach-news' ) . '</span>';
			}
			break;
		case 'tn_date':
			echo in_array( get_post_status( $post_id ), array( 'publish', 'future' ), true ) ? esc_html( get_the_date( 'M j, Y', $post_id ) ) : '&mdash;';
			break;
		case 'tn_views':
			$v = (int) get_post_meta( $post_id, '_tn_views', true );
			echo $v ? esc_html( number_format_i18n( $v ) ) : '&mdash;';
			break;
		case 'tn_home':
			echo approach_news_flag( $post_id, 'homepage' ) ? esc_html__( 'Yes', 'approach-news' ) : esc_html__( 'No', 'approach-news' );
			break;
	}
}, 10, 2 );

add_filter( 'display_post_states', function ( $states, $post ) {
	if ( 'tax_news' === $post->post_type ) {
		unset( $states['pending'] );
		if ( approach_news_flag( $post->ID, 'featured' ) ) {
			$states['tn_featured'] = '<span class="tn-feature">' . esc_html__( 'FEATURED', 'approach-news' ) . '</span>';
		}
		if ( approach_news_flag( $post->ID, 'students_only' ) ) {
			$states['tn_students'] = esc_html__( 'Students only', 'approach-news' );
		}
	}
	return $states;
}, 10, 2 );

/** Filter links: All / IRS / ApproachTax / External (Drafts and the rest are WordPress's own). */
add_filter( 'views_edit-tax_news', function ( $views ) {
	$current = isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$extra   = array();
	foreach ( approach_news_categories() as $slug => $c ) {
		$n = (int) ( new WP_Query( array( 'post_type' => 'tax_news', 'post_status' => array( 'publish', 'future', 'draft', 'pending' ), 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => approach_news_cat_tax_query( $slug ) ) ) )->found_posts;
		$extra[ 'tn_' . $slug ] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( array( 'post_type' => 'tax_news', 'ncat' => $slug ), admin_url( 'edit.php' ) ) ),
			$current === $slug ? ' class="current"' : '',
			esc_html( $c['badge'] ),
			$n
		);
	}
	return array_merge( $views, $extra );
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'tax_news' !== $q->get( 'post_type' ) ) {
		return;
	}
	$cat = isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $cat && isset( approach_news_categories()[ $cat ] ) ) {
		$q->set( 'tax_query', approach_news_cat_tax_query( $cat ) );
	}
} );
