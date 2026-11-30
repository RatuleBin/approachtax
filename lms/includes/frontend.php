<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------ card data */
/**
 * Checklist items for a course card, max 12: array of array( 'title' => '', 'desc' => '' ).
 * Stored as JSON; older plain "one per line" text is still understood.
 */
function approach_lms_course_features( $course_id ) {
	$raw = (string) get_post_meta( $course_id, '_approach_features', true );
	$out = array();
	$dec = json_decode( $raw, true );
	if ( is_array( $dec ) ) {
		foreach ( $dec as $f ) {
			$title = is_array( $f ) && isset( $f['title'] ) ? trim( (string) $f['title'] ) : '';
			$desc  = is_array( $f ) && isset( $f['desc'] ) ? trim( (string) $f['desc'] ) : '';
			if ( '' !== $title ) {
				$out[] = array( 'title' => $title, 'desc' => $desc );
			}
		}
	} else {
		foreach ( (array) preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[] = array( 'title' => $line, 'desc' => '' );
			}
		}
	}
	return array_slice( $out, 0, 12 );
}

/**
 * Course cards for the homepage / shortcode. The Approach theme calls this.
 */
function approach_lms_cards() {
	$posts = get_posts( array(
		'post_type'      => 'approach_course',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'menu_order date',
		'order'          => 'ASC',
	) );
	$user_id = get_current_user_id();
	$cards   = array();
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );

	foreach ( $posts as $post ) {
		$price    = approach_lms_course_price_minor( $post->ID );
		$currency = approach_lms_course_currency( $post->ID );
		$count    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE course_id = %d AND status = 'active'", $post->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		$lessons  = get_post_meta( $post->ID, '_approach_lessons_label', true );
		$learners = get_post_meta( $post->ID, '_approach_learners_label', true );
		$n        = approach_lms_lesson_count( $post->ID );
		$rev      = approach_lms_review_summary( $post->ID );

		$cards[] = array(
			'id'          => $post->ID,
			'slug'        => $post->post_name,
			'title'       => $post->post_title,
			'description' => wp_strip_all_tags( get_the_excerpt( $post ) ),
			'eyebrow'     => get_post_meta( $post->ID, '_approach_eyebrow', true ),
			'image_url'   => approach_lms_course_image_url( $post->ID ),
			'features'    => approach_lms_course_features( $post->ID ),
			'lessons'     => $lessons ? $lessons : sprintf( _n( '%d lesson', '%d lessons', $n, 'approach-courses' ), $n ),
			'students'    => $learners ? $learners : sprintf( _n( '%d learner', '%d learners', $count, 'approach-courses' ), $count ),
			'price'       => $price ? approach_lms_money( $price, $currency ) : '',
			'rating'      => $rev['avg'],
			'reviews'     => $rev['count'],
			'owned'       => $user_id ? approach_lms_user_has_access( $user_id, $post->ID ) : false,
			'open'        => 'no' !== get_post_meta( $post->ID, '_approach_enrollment_open', true ) && $price >= 50,
			'dashboard'   => approach_lms_dashboard_url( $post->post_name ),
		);
	}
	return $cards;
}

/* --------------------------------------------------------------- assets */
add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'approach_is_dashboard_page' ) && approach_is_dashboard_page() ) {
		return;
	}
	wp_enqueue_style( 'approach-lms', APPROACH_LMS_URL . 'assets/frontend.css', array(), APPROACH_LMS_VERSION );
	wp_enqueue_script( 'approach-lms', APPROACH_LMS_URL . 'assets/frontend.js', array(), APPROACH_LMS_VERSION, true );

	$user = wp_get_current_user();
	wp_localize_script( 'approach-lms', 'ApproachLMS', array(
		'rest'      => esc_url_raw( rest_url( 'approach/v1/' ) ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'loggedIn'  => is_user_logged_in(),
		'email'     => is_user_logged_in() ? $user->user_email : '',
		'demo'      => approach_lms_demo_mode(),
		'i18n'      => array(
			'title'      => __( 'Enroll in', 'approach-courses' ),
			'name'       => __( 'Full name', 'approach-courses' ),
			'email'      => __( 'Email address', 'approach-courses' ),
			'phone'      => __( 'Phone (optional)', 'approach-courses' ),
			'continue'   => __( 'Continue to secure payment', 'approach-courses' ),
			'demoContinue' => __( 'Enroll now (demo)', 'approach-courses' ),
			'demoNote'   => __( 'Demo mode: no payment is taken. You will be enrolled instantly and your account is created automatically.', 'approach-courses' ),
			'demo'       => __( 'You are enrolled (demo mode, no payment taken).', 'approach-courses' ),
			'working'    => __( 'Please wait…', 'approach-courses' ),
			'note'       => __( 'You will be redirected to Stripe to pay securely. Your account is created automatically after payment.', 'approach-courses' ),
			'close'      => __( 'Close', 'approach-courses' ),
			'signin'     => __( 'Sign in', 'approach-courses' ),
			'error'      => __( 'Something went wrong. Please try again.', 'approach-courses' ),
			'cancelled'  => __( 'Checkout was cancelled. You have not been charged.', 'approach-courses' ),
			'processing' => __( 'Your payment is being confirmed. You will get an email as soon as your access is ready.', 'approach-courses' ),
			'paid'       => __( 'Payment received. Welcome aboard!', 'approach-courses' ),
			'signedout'  => __( 'You have been signed out.', 'approach-courses' ),
		),
	) );
} );

/* ----------------------------------------------------------- shortcodes */
/** [approach_enroll course="slug-or-id" label="Enroll now" class=""] */
add_shortcode( 'approach_enroll', function ( $atts ) {
	$atts   = shortcode_atts( array( 'course' => '', 'label' => '', 'class' => '' ), $atts, 'approach_enroll' );
	$course = approach_lms_get_course( $atts['course'] );
	if ( ! $course || 'publish' !== $course->post_status ) {
		return '';
	}
	if ( is_user_logged_in() && approach_lms_user_has_access( get_current_user_id(), $course->ID ) ) {
		return sprintf( '<a class="apl-btn %s" href="%s">%s</a>', esc_attr( $atts['class'] ), esc_url( approach_lms_dashboard_url( $course->post_name ) ), esc_html__( 'Open course', 'approach-courses' ) );
	}
	$price = approach_lms_course_price_minor( $course->ID );
	$label = $atts['label'] ? $atts['label'] : sprintf( __( 'Enroll now · %s', 'approach-courses' ), approach_lms_money( $price, approach_lms_course_currency( $course->ID ) ) );
	return sprintf(
		'<button type="button" class="apl-btn %s" data-approach-enroll="%d" data-approach-title="%s">%s</button>',
		esc_attr( $atts['class'] ),
		(int) $course->ID,
		esc_attr( $course->post_title ),
		esc_html( $label )
	);
} );

/** [approach_courses] — a simple course grid for any page (Elementor shortcode widget works too). */
add_shortcode( 'approach_courses', function () {
	$cards = approach_lms_cards();
	if ( ! $cards ) {
		return '';
	}
	approach_lms_reviews_enqueue( false );
	ob_start();
	echo '<div class="apl-grid">';
	foreach ( $cards as $c ) {
		echo '<article class="apl-card">';
		if ( $c['image_url'] ) {
			echo '<img class="apl-card-img" src="' . esc_url( $c['image_url'] ) . '" alt="" loading="lazy">';
		}
		echo '<div class="apl-card-body">';
		if ( $c['eyebrow'] ) { echo '<span class="apl-badge">' . esc_html( $c['eyebrow'] ) . '</span>'; }
		echo '<h3>' . esc_html( $c['title'] ) . '</h3>';
		echo '<p>' . esc_html( $c['description'] ) . '</p>';
		if ( ! empty( $c['features'] ) ) {
			echo '<ul class="apl-features">';
			foreach ( $c['features'] as $f ) {
				echo '<li><span>' . esc_html( $f['title'] ) . '</span>' . ( $f['desc'] ? '<small>' . esc_html( $f['desc'] ) . '</small>' : '' ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p class="apl-meta">' . esc_html( $c['lessons'] ) . ' · ' . esc_html( $c['students'] ) . '</p>';
		}
		echo '<div class="apl-card-foot"><strong>' . esc_html( $c['price'] ) . '</strong>';
		if ( $c['owned'] ) {
			echo '<a class="apl-btn" href="' . esc_url( $c['dashboard'] ) . '">' . esc_html__( 'Open course', 'approach-courses' ) . '</a>';
		} elseif ( $c['open'] ) {
			echo '<button type="button" class="apl-btn" data-approach-enroll="' . (int) $c['id'] . '" data-approach-title="' . esc_attr( $c['title'] ) . '">' . esc_html__( 'Enroll now', 'approach-courses' ) . '</button>';
		}
		echo '</div>'; // .apl-card-foot
		// Public reviews under each course: "Check reviews" opens a popup.
		echo approach_lms_reviews_button_html( $c ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside the helper.
		echo '</div></article>'; // .apl-card-body, .apl-card
	}
	echo '</div>';
	return ob_get_clean();
} );

/* ------------------------------------------------------ modal container */
add_action( 'wp_footer', function () {
	if ( function_exists( 'approach_is_dashboard_page' ) && approach_is_dashboard_page() ) {
		return;
	}
	echo '<div id="apl-root" aria-live="polite"></div>';
} );
