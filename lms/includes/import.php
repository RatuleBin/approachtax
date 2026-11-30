<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Import the three original courses (structure, prices and sample quizzes) so the site is not empty.
 * Lesson text is left blank for you to fill in from the course editor.
 *
 * @return int Number of courses created.
 */
function approach_lms_import_sample_courses() {
	$file = APPROACH_LMS_DIR . 'data/sample-courses.json';
	if ( ! file_exists( $file ) ) {
		return 0;
	}
	$courses = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! is_array( $courses ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$created = 0;
	foreach ( $courses as $c ) {
		if ( get_page_by_path( $c['slug'], OBJECT, 'approach_course' ) ) {
			continue; // Never duplicate.
		}
		$post_id = wp_insert_post( array(
			'post_type'    => 'approach_course',
			'post_status'  => 'publish',
			'post_title'   => $c['title'],
			'post_name'    => $c['slug'],
			'post_excerpt' => $c['description'],
		) );
		if ( ! $post_id || is_wp_error( $post_id ) ) {
			continue;
		}
		update_post_meta( $post_id, '_approach_price', number_format( (float) $c['price'], 2, '.', '' ) );
		update_post_meta( $post_id, '_approach_currency', 'usd' );
		update_post_meta( $post_id, '_approach_eyebrow', $c['eyebrow'] );
		update_post_meta( $post_id, '_approach_short_title', $c['shortTitle'] );
		update_post_meta( $post_id, '_approach_instructor', $c['instructor'] );
		update_post_meta( $post_id, '_approach_learners_label', $c['learners'] );
		update_post_meta( $post_id, '_approach_enrollment_open', 'yes' );

		$modules = array();
		foreach ( $c['modules'] as $m ) {
			$modules[] = array(
				'id'          => $m['id'],
				'title'       => $m['title'],
				'description' => $m['description'],
				'lessons'     => $m['lessons'],
			);
		}
		update_post_meta( $post_id, '_approach_curriculum', wp_slash( wp_json_encode( approach_lms_sanitize_curriculum( $modules ) ) ) );

		// Course image from the Approach theme (if present).
		$img = get_theme_root() . '/approach-tax/assets/img/' . $c['image'];
		if ( ! file_exists( $img ) ) {
			$img = get_template_directory() . '/assets/img/' . $c['image'];
		}
		if ( file_exists( $img ) ) {
			$tmp = wp_tempnam( $c['image'] );
			copy( $img, $tmp );
			$att = media_handle_sideload( array( 'name' => $c['image'], 'tmp_name' => $tmp ), $post_id );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $post_id, $att );
			} else {
				@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
		}
		$created++;
	}
	return $created;
}
