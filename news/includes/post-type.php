<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', 'approach_news_register_post_type' );
function approach_news_register_post_type() {
	register_post_type( 'tax_news', array(
		'labels'              => array(
			'name'               => __( 'Tax News', 'approach-news' ),
			'singular_name'      => __( 'Tax News post', 'approach-news' ),
			'menu_name'          => __( 'Tax News', 'approach-news' ),
			'all_items'          => __( 'All posts', 'approach-news' ),
			'add_new'            => __( 'New post', 'approach-news' ),
			'add_new_item'       => __( 'New post', 'approach-news' ),
			'edit_item'          => __( 'Edit post', 'approach-news' ),
			'view_item'          => __( 'View post', 'approach-news' ),
			'search_items'       => __( 'Search posts', 'approach-news' ),
			'not_found'          => __( 'No Tax News posts yet.', 'approach-news' ),
			'featured_image'     => __( 'Cover image', 'approach-news' ),
			'set_featured_image' => __( 'Upload image or use category color', 'approach-news' ),
			'remove_featured_image' => __( 'Remove image (use category color)', 'approach-news' ),
			'use_featured_image' => __( 'Use as cover image', 'approach-news' ),
		),
		'public'              => true,
		'show_in_rest'        => true,
		'rest_base'           => 'tax-news',
		'has_archive'         => 'tax-news',
		'rewrite'             => array( 'slug' => 'tax-news', 'with_front' => false ),
		'menu_position'       => 21,
		'menu_icon'           => 'dashicons-megaphone',
		'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ),
		'taxonomies'          => array( 'news_category', 'news_tag' ),
		'exclude_from_search' => false,
	) );

	register_taxonomy( 'news_category', 'tax_news', array(
		'labels'            => array( 'name' => __( 'Categories', 'approach-news' ), 'singular_name' => __( 'Category', 'approach-news' ) ),
		'public'            => true,
		'hierarchical'      => true,
		'show_in_rest'      => true,
		'show_admin_column' => false,
		'meta_box_cb'       => false, // replaced by the three big category cards at the top of the editor
		'rewrite'           => array( 'slug' => 'tax-news/category', 'with_front' => false ),
	) );

	register_taxonomy( 'news_tag', 'tax_news', array(
		'labels'       => array( 'name' => __( 'Tags', 'approach-news' ), 'singular_name' => __( 'Tag', 'approach-news' ) ),
		'public'       => true,
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite'      => array( 'slug' => 'tax-news/tag', 'with_front' => false ),
	) );
}

/** Create the three categories once. */
function approach_news_ensure_terms() {
	if ( ! taxonomy_exists( 'news_category' ) ) {
		return; // called too early; the init hook runs this again once everything is registered
	}
	foreach ( approach_news_categories() as $slug => $c ) {
		if ( ! term_exists( $slug, 'news_category' ) ) {
			wp_insert_term( $c['label'], 'news_category', array( 'slug' => $slug ) );
		}
	}
}

/** The "Key takeaway" callout box: [takeaway]text[/takeaway] (the editor has a button for it). */
add_shortcode( 'takeaway', function ( $atts, $content = '' ) {
	$atts = shortcode_atts( array( 'title' => __( 'Key takeaway', 'approach-news' ) ), $atts );
	return '<aside class="tn-callout"><p class="tn-callout__label">' . esc_html( $atts['title'] ) . '</p><div>' . wpautop( do_shortcode( $content ) ) . '</div></aside>';
} );

/** Students-only posts: never expose the body through the REST API to signed-out visitors. */
add_filter( 'rest_prepare_tax_news', function ( $response, $post ) {
	if ( approach_news_flag( $post->ID, 'students_only' ) && ! current_user_can( 'edit_post', $post->ID ) && ! is_user_logged_in() ) {
		$data = $response->get_data();
		$data['content'] = array( 'rendered' => '', 'protected' => true );
		$data['excerpt'] = array( 'rendered' => '', 'protected' => true );
		$response->set_data( $data );
	}
	return $response;
}, 10, 2 );

/** Filtering /tax-news/ by ?ncat=irs, searching with ?s=, and 9 per page. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'tax_news' ) ) {
		return;
	}
	$q->set( 'posts_per_page', 9 );
	$cat = isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $cat && isset( approach_news_categories()[ $cat ] ) ) {
		$q->set( 'tax_query', approach_news_cat_tax_query( $cat ) );
	}
	if ( isset( $_GET['tn'] ) && '' !== trim( (string) $_GET['tn'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$q->set( 's', sanitize_text_field( wp_unslash( $_GET['tn'] ) ) );
	}
} );
