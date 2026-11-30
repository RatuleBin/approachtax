<?php
/**
 * Approach Tax 2027 theme functions.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'APPROACH_VERSION', '1.2.0' );

require_once get_template_directory() . '/inc/modules.php'; // bundled LMS + Tax News (formerly plugins)
require_once get_template_directory() . '/inc/icons.php';
require_once get_template_directory() . '/inc/content.php';
require_once get_template_directory() . '/inc/login.php';
require_once get_template_directory() . '/inc/google-reviews.php';
require_once get_template_directory() . '/inc/tax-news.php';

/* -------------------------------------------------------------------------
 * Setup
 * ---------------------------------------------------------------------- */
function approach_setup() {
	load_theme_textdomain( 'approach-tax', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'custom-logo', array( 'height' => 76, 'width' => 108, 'flex-width' => true, 'flex-height' => true ) );
	register_nav_menus( array( 'primary' => __( 'Primary menu', 'approach-tax' ) ) );
}
add_action( 'after_setup_theme', 'approach_setup' );

/* -------------------------------------------------------------------------
 * Elementor Pro theme-builder locations (header / footer / single / archive)
 * Works with the free version too: the built-in header and footer are used
 * unless an Elementor Pro header/footer template is published.
 * ---------------------------------------------------------------------- */
function approach_elementor_locations( $elementor_theme_manager ) {
	$elementor_theme_manager->register_all_core_location();
}
add_action( 'elementor/theme/register_locations', 'approach_elementor_locations' );

/** True when the given post (default: current) was built with Elementor. */
function approach_is_elementor( $post_id = 0 ) {
	if ( ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	$post_id = $post_id ? $post_id : get_the_ID();
	if ( ! $post_id ) {
		return false;
	}
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/* -------------------------------------------------------------------------
 * Helpers
 * ---------------------------------------------------------------------- */
function approach_is_dashboard_page() {
	return is_page_template( 'page-dashboard.php' );
}

/** URL of the page that uses the "Student Dashboard" template. */
function approach_dashboard_url() {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_wp_page_template',
		'meta_value'     => 'page-dashboard.php',
	) );
	$cached = $pages ? get_permalink( $pages[0] ) : home_url( '/dashboard/' );
	return $cached;
}

/** Link to one course inside the dashboard. */
function approach_course_url( $slug ) {
	return trailingslashit( approach_dashboard_url() ) . '#/' . rawurlencode( $slug );
}

/** Top-level items of the assigned "Primary menu", or the default links. */
function approach_menu_items() {
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['primary'] ) ) {
		$items = wp_get_nav_menu_items( $locations['primary'] );
		if ( $items ) {
			$out = array();
			foreach ( $items as $item ) {
				if ( 0 === (int) $item->menu_item_parent ) {
					$out[] = array( $item->title, $item->url );
				}
			}
			if ( $out ) {
				return approach_news_menu_inject( $out );
			}
		}
	}
	return approach_news_menu_inject( approach_default_menu() );
}

function approach_has_woocommerce() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_cart_url' );
}

function approach_cart_count() {
	if ( approach_has_woocommerce() && function_exists( 'WC' ) && WC()->cart ) {
		return (int) WC()->cart->get_cart_contents_count();
	}
	return 0;
}

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */
function approach_assets() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	if ( approach_is_dashboard_page() ) {
		// The dashboard is a self-contained React app with its own stylesheet.
		wp_enqueue_style( 'approach-dashboard', $uri . '/assets/dashboard/dashboard.css', array(), filemtime( $dir . '/assets/dashboard/dashboard.css' ) );
		wp_enqueue_script( 'approach-dashboard', $uri . '/assets/dashboard/dashboard.js', array(), filemtime( $dir . '/assets/dashboard/dashboard.js' ), true );
		wp_add_inline_script(
			'approach-dashboard',
			'window.ApproachWP = ' . wp_json_encode( array(
				'homeUrl' => home_url( '/' ),
				'rest'    => esc_url_raw( rest_url( 'approach/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'pdfjs'   => esc_url_raw( trailingslashit( $uri ) . 'assets/vendor/pdfjs/' ),
				'isAdmin' => current_user_can( 'manage_options' ),
			) ) . ';',
			'before'
		);
		return;
	}

	wp_enqueue_style(
		'approach-fonts',
		'https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Manrope:wght@400;500;600;700;800&display=swap',
		array(),
		null
	);
	wp_enqueue_style( 'approach-main', $uri . '/assets/css/main.css', array( 'approach-fonts' ), filemtime( $dir . '/assets/css/main.css' ) );
	wp_enqueue_script( 'approach-main', $uri . '/assets/js/main.js', array(), filemtime( $dir . '/assets/js/main.js' ), true );
}
add_action( 'wp_enqueue_scripts', 'approach_assets' );

/* -------------------------------------------------------------------------
 * Student dashboard: optionally require login
 * Return false from this filter to make the dashboard public:
 *   add_filter( 'approach_dashboard_requires_login', '__return_false' );
 * ---------------------------------------------------------------------- */
function approach_protect_dashboard() {
	if ( ! approach_is_dashboard_page() ) {
		return;
	}
	approach_no_cache(); // the dashboard (and the login redirect) is personal: never serve it from a page cache
	if ( ! apply_filters( 'approach_dashboard_requires_login', true ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( get_permalink() ) );
		exit;
	}
}
add_action( 'template_redirect', 'approach_protect_dashboard' );

/* -------------------------------------------------------------------------
 * Customizer: contact email and social links (footer)
 * ---------------------------------------------------------------------- */
function approach_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'approach_links', array(
		'title'    => __( 'Approach: contact & social', 'approach-tax' ),
		'priority' => 30,
	) );

	$fields = array(
		'approach_email'     => array( __( 'Contact email', 'approach-tax' ), 'approachtax@gmail.com', 'sanitize_email' ),
		'approach_contact_url' => array( __( 'Contact page URL (optional)', 'approach-tax' ), '', 'esc_url_raw' ),
		'approach_phone'     => array( __( 'Contact phone', 'approach-tax' ), '(321) 440-3436', 'sanitize_text_field' ),
		'approach_instagram' => array( __( 'Instagram URL', 'approach-tax' ), '', 'esc_url_raw' ),
		'approach_facebook'  => array( __( 'Facebook URL', 'approach-tax' ), '', 'esc_url_raw' ),
		'approach_youtube'   => array( __( 'YouTube URL', 'approach-tax' ), '', 'esc_url_raw' ),
		'approach_terms'     => array( __( 'Terms page URL', 'approach-tax' ), '', 'esc_url_raw' ),
		'approach_google_api_key'  => array( __( 'Google API key (optional: loads reviews automatically)', 'approach-tax' ), '', 'sanitize_text_field' ),
		'approach_google_place_id' => array( __( 'Google Place ID (optional, found automatically)', 'approach-tax' ), '', 'sanitize_text_field' ),
	);
	$wp_customize->add_setting( 'approach_google_embed', array(
		'default'           => '',
		'sanitize_callback' => function ( $v ) { return current_user_can( 'unfiltered_html' ) ? (string) $v : wp_kses_post( $v ); },
	) );
	$wp_customize->add_control( 'approach_google_embed', array(
		'label'       => __( 'Google reviews embed code (automatic)', 'approach-tax' ),
		'description' => __( 'Paste the code from a review-widget service (Elfsight, Trustindex, EmbedSocial, Featurable...) connected to your Google listing. It updates by itself and needs no API key here. Overrides the options below.', 'approach-tax' ),
		'section'     => 'approach_links',
		'type'        => 'textarea',
	) );
	$wp_customize->add_setting( 'approach_google_manual_reviews', array( 'default' => approach_google_manual_default(), 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$wp_customize->add_control( 'approach_google_manual_reviews', array(
		'label'       => __( 'Google reviews (one per line)', 'approach-tax' ),
		'description' => __( 'Format: Name | When | Stars | Review text — example: Maria L. | 2 weeks ago | 5 | Great class! Only paste real reviews from your Google listing. The star rating shown on the homepage is worked out automatically from these star values, and updates by itself when you add or remove a line.', 'approach-tax' ),
		'section'     => 'approach_links',
		'type'        => 'textarea',
	) );
	// Kept only so an old saved value does not break anything; it is no longer displayed. The rating
	// is scored from the reviews themselves (see approach_google_auto_score()).
	$wp_customize->add_setting( 'approach_google_rating', array( 'default' => '5.0', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_setting( 'approach_google_count', array( 'default' => '89', 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'approach_google_count', array(
		'label'       => __( 'Number of Google reviews', 'approach-tax' ),
		'description' => __( 'The total on your Google listing (89 for APPROACH TAX LLC). This is the only number you need to update by hand — the stars are calculated from the reviews above.', 'approach-tax' ),
		'section'     => 'approach_links',
		'type'        => 'number',
	) );

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting( $id, array( 'default' => $field[1], 'sanitize_callback' => $field[2] ) );
		$wp_customize->add_control( $id, array(
			'label'   => $field[0],
			'section' => 'approach_links',
			'type'    => 'text',
		) );
	}
}
add_action( 'customize_register', 'approach_customize_register' );

/* -------------------------------------------------------------------------
 * On activation: create a Dashboard page and a Home page (fresh sites only)
 * ---------------------------------------------------------------------- */
function approach_on_activate() {
	// Dashboard page.
	$existing = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => array( 'publish', 'draft', 'private' ),
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_wp_page_template',
		'meta_value'     => 'page-dashboard.php',
	) );
	if ( ! $existing ) {
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Dashboard',
			'post_name'    => 'dashboard',
			'post_content' => '',
			'meta_input'   => array( '_wp_page_template' => 'page-dashboard.php' ),
		) );
	}

	// Static front page, so the homepage can later be edited with Elementor if desired.
	if ( 'posts' === get_option( 'show_on_front' ) && ! get_option( 'page_on_front' ) ) {
		$home_id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Home',
			'post_name'    => 'home',
			'post_content' => '',
		) );
		if ( $home_id && ! is_wp_error( $home_id ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home_id );
		}
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'approach_on_activate' );

/* -------------------------------------------------------------------------
 * Refund Policy page (created once, then editable like any page)
 * ---------------------------------------------------------------------- */
function approach_refund_page_content() {
	return '<p><strong>Refund Policy for Mastering the Individual Tax Return</strong></p>
<p>At Approach Tax LLC, we are committed to providing high-quality tax education through our course Mastering the Individual Tax Return. Please review our refund policy carefully before enrolling.</p>

<h2>Refund Eligibility</h2>
<ul>
<li>Refund requests must be submitted within 3 calendar days of payment.</li>
<li>No refunds will be issued after 3 days from the date of payment, regardless of course start date or access to materials.</li>
</ul>

<h2>Conditions for Refund</h2>
<ul>
<li>To be eligible for a refund, the participant must not have accessed any course materials (live sessions, recordings, downloads, or other content).</li>
<li>Refunds are not available for individuals who have attended any live session or accessed course materials.</li>
<li>Any transaction or processing fees incurred at the time of purchase are non-refundable.</li>
</ul>

<h2>How to Request a Refund</h2>
<p>To request a refund, email <a href="mailto:approachtax@gmail.com">approachtax@gmail.com</a> with:</p>
<ul>
<li>Your full name</li>
<li>Proof of payment</li>
<li>Reason for requesting a refund</li>
</ul>
<p>Refund requests will be reviewed within 5 business days, and approved refunds will be processed within 7-10 business days.</p>

<h2>Non-Refundable Situations</h2>
<ul>
<li>Refund requests made after 3 days of payment</li>
<li>Access to any course material, including live or recorded sessions</li>
<li>Non-attendance or inability to complete the course for personal reasons</li>
</ul>

<h2>Questions?</h2>
<p>If you have any questions, please contact us at <a href="tel:+13214403436">(321) 440-3436</a></p>';
}

/** Create the page once. If you delete or edit it later, it is never recreated or overwritten. */
function approach_ensure_refund_page() {
	if ( get_option( 'approach_refund_page_created' ) ) {
		return;
	}
	update_option( 'approach_refund_page_created', 1 );
	if ( get_page_by_path( 'refund-policy' ) ) {
		return;
	}
	wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Refund Policy',
		'post_name'    => 'refund-policy',
		'post_content' => approach_refund_page_content(),
	) );
}
add_action( 'after_switch_theme', 'approach_ensure_refund_page' );
add_action( 'admin_init', 'approach_ensure_refund_page' );

/** URL of the refund policy page (falls back to /refund-policy/). */
function approach_refund_url() {
	$page = get_page_by_path( 'refund-policy' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/refund-policy/' );
}

/* -------------------------------------------------------------------------
 * Contact page
 * ---------------------------------------------------------------------- */
function approach_contact_email() {
	$email = sanitize_email( get_theme_mod( 'approach_email', 'approachtax@gmail.com' ) );
	return $email ? $email : get_option( 'admin_email' );
}

function approach_contact_phone() {
	return get_theme_mod( 'approach_phone', '(321) 440-3436' );
}

/** tel: link for a phone number (assumes +1 for 10-digit numbers). */
function approach_tel( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( 10 === strlen( $digits ) ) {
		$digits = '1' . $digits;
	}
	return $digits ? 'tel:+' . $digits : '';
}

/** The Contact page on this site (always local; used for the form redirect). */
function approach_contact_page_url() {
	$page = get_page_by_path( 'contact' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : home_url( '/contact/' );
}

/**
 * URL used by "Contact" links. Defaults to this site's Contact page; an address set in
 * Appearance > Customize > "Approach: contact & social" overrides it.
 */
function approach_contact_url() {
	$custom = esc_url_raw( (string) get_theme_mod( 'approach_contact_url', '' ) );
	return $custom ? $custom : approach_contact_page_url();
}

/** Create the Contact page once; afterwards it is yours to edit or delete. */
function approach_ensure_contact_page() {
	if ( get_option( 'approach_contact_page_created' ) ) {
		return;
	}
	update_option( 'approach_contact_page_created', 1 );
	if ( get_page_by_path( 'contact' ) ) {
		return;
	}
	wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Contact',
		'post_name'    => 'contact',
		'post_content' => '',
		'meta_input'   => array( '_wp_page_template' => 'page-contact.php' ),
	) );
}
add_action( 'after_switch_theme', 'approach_ensure_contact_page' );
add_action( 'admin_init', 'approach_ensure_contact_page' );

function approach_contact_topics() {
	return array(
		'course'  => __( 'Question about a course', 'approach-tax' ),
		'payment' => __( 'Enrollment or payment help', 'approach-tax' ),
		'access'  => __( 'Trouble signing in', 'approach-tax' ),
		'refund'  => __( 'Refund request', 'approach-tax' ),
		'other'   => __( 'Something else', 'approach-tax' ),
	);
}

/**
 * Validate and send a contact message.
 *
 * @param array  $in  Raw form fields (already unslashed).
 * @param string $ip  Visitor IP (for rate limiting).
 * @param int    $now Current timestamp.
 * @return array { ok: bool, error?: string, data: array }
 */
function approach_contact_process( $in, $ip, $now ) {
	$topics = approach_contact_topics();
	$data   = array(
		'name'    => isset( $in['name'] ) ? sanitize_text_field( $in['name'] ) : '',
		'email'   => isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '',
		'phone'   => isset( $in['phone'] ) ? sanitize_text_field( $in['phone'] ) : '',
		'topic'   => isset( $in['topic'] ) && isset( $topics[ $in['topic'] ] ) ? $in['topic'] : 'other',
		'message' => isset( $in['message'] ) ? sanitize_textarea_field( $in['message'] ) : '',
	);

	// Bots: the hidden field must stay empty, and the browser reports how long the form was open
	// (measured in JavaScript, so it still works on cached pages).
	$seconds = isset( $in['human'] ) ? (int) $in['human'] : 0;
	if ( ! empty( $in['website'] ) || $seconds < 3 ) {
		return array( 'ok' => false, 'error' => 'spam', 'data' => $data );
	}
	if ( strlen( $data['name'] ) < 2 ) {
		return array( 'ok' => false, 'error' => 'name', 'data' => $data );
	}
	if ( ! is_email( $data['email'] ) ) {
		return array( 'ok' => false, 'error' => 'email', 'data' => $data );
	}
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $data['message'] ) : strlen( $data['message'] );
	if ( $len < 10 || $len > 5000 ) {
		return array( 'ok' => false, 'error' => 'message', 'data' => $data );
	}

	// At most 5 messages per hour per visitor.
	$key   = 'approach_contact_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		return array( 'ok' => false, 'error' => 'limit', 'data' => $data );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$subject = sprintf( '[%s] %s: %s', get_bloginfo( 'name' ), $topics[ $data['topic'] ], $data['name'] );
	$body    = sprintf(
		"Name: %s\nEmail: %s\nPhone: %s\nTopic: %s\n\nMessage:\n%s\n",
		$data['name'],
		$data['email'],
		$data['phone'] ? $data['phone'] : '-',
		$topics[ $data['topic'] ],
		$data['message']
	);
	$reply_name = trim( str_replace( array( '"', '<', '>', ',', ';', '\\' ), '', $data['name'] ) );
	$headers    = array( 'Reply-To: ' . ( $reply_name ? '"' . $reply_name . '" ' : '' ) . '<' . $data['email'] . '>' );
	$sent    = wp_mail( approach_contact_email(), $subject, $body, $headers );

	return $sent ? array( 'ok' => true, 'data' => $data ) : array( 'ok' => false, 'error' => 'send', 'data' => $data );
}

function approach_contact_handle_post() {
	// No nonce here on purpose: a token printed into a cached page expires and would reject real visitors.
	// Protection is the hidden field, the timing check, and the per-visitor rate limit.
	$back   = approach_contact_page_url();
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$result = approach_contact_process( wp_unslash( $_POST ), $ip, time() ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput

	if ( $result['ok'] ) {
		wp_safe_redirect( add_query_arg( 'contact', 'sent', $back ) . '#contact-form' );
		exit;
	}
	// Keep what the visitor typed (10 minutes) so they do not have to start over.
	$token = wp_generate_password( 12, false, false );
	set_transient( 'approach_contact_form_' . $token, $result['data'], 10 * MINUTE_IN_SECONDS );
	wp_safe_redirect( add_query_arg( array( 'contact' => $result['error'], 'ref' => $token ), $back ) . '#contact-form' );
	exit;
}
add_action( 'admin_post_nopriv_approach_contact', 'approach_contact_handle_post' );
add_action( 'admin_post_approach_contact', 'approach_contact_handle_post' );

/** One-time: make the phone number in an already-created Refund Policy page match the new format. */
function approach_migrate_phone_format() {
	if ( get_option( 'approach_phone_format_v2' ) ) {
		return;
	}
	update_option( 'approach_phone_format_v2', 1 );
	$page = get_page_by_path( 'refund-policy' );
	if ( $page && false !== strpos( $page->post_content, '(321) 440 3436' ) ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_content' => str_replace( '(321) 440 3436', '(321) 440-3436', $page->post_content ) ) );
	}
}
add_action( 'admin_init', 'approach_migrate_phone_format' );

/** Tell page-cache plugins (LiteSpeed, WP Rocket...) not to cache personalised pages. */
function approach_no_cache() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	nocache_headers();
}
