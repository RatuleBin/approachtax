<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------ post type */
function approach_lms_register_course_post_type() {
	register_post_type( 'approach_course', array(
		'labels'              => array(
			'name'               => __( 'Courses', 'approach-courses' ),
			'singular_name'      => __( 'Course', 'approach-courses' ),
			'add_new'            => __( 'Add course', 'approach-courses' ),
			'add_new_item'       => __( 'Add new course', 'approach-courses' ),
			'edit_item'          => __( 'Edit course', 'approach-courses' ),
			'all_items'          => __( 'All courses', 'approach-courses' ),
			'menu_name'          => __( 'Approach LMS', 'approach-courses' ),
			'not_found'          => __( 'No courses yet.', 'approach-courses' ),
			'featured_image'     => __( 'Course image', 'approach-courses' ),
			'set_featured_image' => __( 'Set course image', 'approach-courses' ),
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => false,
		'menu_position'       => 26,
		'menu_icon'           => 'dashicons-welcome-learn-more',
		'supports'            => array( 'title', 'excerpt', 'thumbnail' ),
		'capability_type'     => 'post',
		'rewrite'             => false,
		'has_archive'         => false,
		'exclude_from_search' => true,
	) );
}
add_action( 'init', 'approach_lms_register_course_post_type' );

/* ------------------------------------------------------------ metaboxes */
function approach_lms_add_metaboxes() {
	add_meta_box( 'approach_details', __( 'Course details & pricing', 'approach-courses' ), 'approach_lms_render_details_box', 'approach_course', 'normal', 'high' );
	add_meta_box( 'approach_curriculum', __( 'Curriculum: modules, lessons & exams', 'approach-courses' ), 'approach_lms_render_curriculum_box', 'approach_course', 'normal', 'default' );
	add_meta_box( 'approach_students_box', __( 'Enrolled students', 'approach-courses' ), 'approach_lms_render_students_box', 'approach_course', 'side', 'default' );
}
add_action( 'add_meta_boxes', 'approach_lms_add_metaboxes' );

function approach_lms_currency_list() {
	return array( 'usd' => 'USD ($)', 'eur' => 'EUR (€)', 'gbp' => 'GBP (£)', 'cad' => 'CAD', 'aud' => 'AUD', 'htg' => 'HTG', 'bdt' => 'BDT' );
}

function approach_lms_render_details_box( $post ) {
	wp_nonce_field( 'approach_save_course', 'approach_course_nonce' );
	$price    = get_post_meta( $post->ID, '_approach_price', true );
	$currency = approach_lms_course_currency( $post->ID );
	$eyebrow  = get_post_meta( $post->ID, '_approach_eyebrow', true );
	$short    = get_post_meta( $post->ID, '_approach_short_title', true );
	$inst     = get_post_meta( $post->ID, '_approach_instructor', true );
	$learners = get_post_meta( $post->ID, '_approach_learners_label', true );
	$lessons  = get_post_meta( $post->ID, '_approach_lessons_label', true );
	$features = wp_json_encode( approach_lms_course_features( $post->ID ) );
	$open     = get_post_meta( $post->ID, '_approach_enrollment_open', true );
	$open     = ( '' === $open ) ? 'yes' : $open;
	?>
	<table class="form-table approach-form" role="presentation">
		<tr>
			<th><label for="approach_price"><?php esc_html_e( 'Price', 'approach-courses' ); ?></label></th>
			<td>
				<input type="number" step="0.01" min="0.5" id="approach_price" name="approach_price" value="<?php echo esc_attr( $price ); ?>" class="small-text" placeholder="500">
				<select name="approach_currency">
					<?php foreach ( approach_lms_currency_list() as $code => $label ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $currency, $code ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'Charged once through Stripe Checkout. Students get lifetime access.', 'approach-courses' ); ?></p>
			</td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Enrollment', 'approach-courses' ); ?></th>
			<td><label><input type="checkbox" name="approach_enrollment_open" value="yes" <?php checked( $open, 'yes' ); ?>> <?php esc_html_e( 'Open for new purchases', 'approach-courses' ); ?></label></td>
		</tr>
		<tr>
			<th><label for="approach_eyebrow"><?php esc_html_e( 'Badge text', 'approach-courses' ); ?></label></th>
			<td><input type="text" id="approach_eyebrow" name="approach_eyebrow" value="<?php echo esc_attr( $eyebrow ); ?>" class="regular-text" placeholder="Most popular"></td>
		</tr>
		<tr>
			<th><label for="approach_short_title"><?php esc_html_e( 'Short title', 'approach-courses' ); ?></label></th>
			<td><input type="text" id="approach_short_title" name="approach_short_title" value="<?php echo esc_attr( $short ); ?>" class="regular-text" placeholder="Individual Tax Return"><p class="description"><?php esc_html_e( 'Used in the dashboard sidebar. Defaults to the title.', 'approach-courses' ); ?></p></td>
		</tr>
		<tr>
			<th><label for="approach_instructor"><?php esc_html_e( 'Instructor', 'approach-courses' ); ?></label></th>
			<td><input type="text" id="approach_instructor" name="approach_instructor" value="<?php echo esc_attr( $inst ); ?>" class="regular-text" placeholder="Approach Tax Education Team"></td>
		</tr>
		<tr>
			<th><label for="approach_learners_label"><?php esc_html_e( 'Learners label', 'approach-courses' ); ?></label></th>
			<td><input type="text" id="approach_learners_label" name="approach_learners_label" value="<?php echo esc_attr( $learners ); ?>" class="regular-text" placeholder="570 learners"><p class="description"><?php esc_html_e( 'Optional. Leave empty to show the real number of enrolled students.', 'approach-courses' ); ?></p></td>
		</tr>
		<tr>
			<th><label for="approach_lessons_label"><?php esc_html_e( 'Lessons label', 'approach-courses' ); ?></label></th>
			<td><input type="text" id="approach_lessons_label" name="approach_lessons_label" value="<?php echo esc_attr( $lessons ); ?>" class="regular-text" placeholder="25 lessons"><p class="description"><?php esc_html_e( 'Optional. Leave empty to count lessons from the curriculum automatically.', 'approach-courses' ); ?></p></td>
		</tr>
		<tr>
			<th><?php esc_html_e( 'Course features', 'approach-courses' ); ?></th>
			<td>
				<div id="approach-features" class="apl-feat">
					<ul class="apl-feat__list"></ul>
					<button type="button" class="button apl-feat__add">+ <?php esc_html_e( 'Add feature', 'approach-courses' ); ?></button>
					<textarea id="approach_features" name="approach_features" hidden><?php echo esc_textarea( $features ); ?></textarea>
				</div>
				<p class="description"><?php esc_html_e( 'Type a feature, add an optional short description under it, and press Enter for the next one. Drag the handle to reorder. Each item appears with a checkmark (and its description) on the course card. Leave empty to show the lessons and learners labels instead.', 'approach-courses' ); ?></p>
			</td>
		</tr>
	</table>
	<p class="description"><?php esc_html_e( 'Use the Title above as the course name, the Excerpt box for the short description and the Course image box (right) for the card image.', 'approach-courses' ); ?></p>
	<?php
}

function approach_lms_render_curriculum_box( $post ) {
	$curriculum = approach_lms_curriculum( $post->ID );
	?>
	<p class="description"><?php esc_html_e( 'Build the course: add modules, then lessons inside each module. Each lesson can have text sections, a video, a file and a quiz. Lessons marked "Final exam" unlock after every other lesson is complete.', 'approach-courses' ); ?></p>
	<div id="approach-builder" class="approach-builder"></div>
	<textarea id="approach_curriculum_json" name="approach_curriculum" hidden><?php echo esc_textarea( wp_json_encode( $curriculum ) ); ?></textarea>
	<?php
}

function approach_lms_render_students_box( $post ) {
	global $wpdb;
	$t     = approach_lms_table( 'enrollments' );
	$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE course_id = %d AND status = 'active'", $post->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rev   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(amount) FROM $t WHERE course_id = %d AND status = 'active' AND source = 'stripe'", $post->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	printf( '<p><strong>%d</strong> %s</p>', (int) $count, esc_html__( 'active students', 'approach-courses' ) );
	printf( '<p><strong>%s</strong> %s</p>', esc_html( approach_lms_money( $rev, approach_lms_course_currency( $post->ID ) ) ), esc_html__( 'collected', 'approach-courses' ) );
	printf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'edit.php?post_type=approach_course&page=approach-students&course=' . $post->ID ) ), esc_html__( 'View students →', 'approach-courses' ) );
}

/* ------------------------------------------------------------ sanitize */
function approach_lms_clean_lines( $value ) {
	$out = array();
	foreach ( (array) $value as $line ) {
		$line = trim( sanitize_textarea_field( (string) $line ) );
		if ( '' !== $line ) {
			$out[] = $line;
		}
	}
	return $out;
}

function approach_lms_new_id( $prefix = 'x' ) {
	return $prefix . strtolower( wp_generate_password( 8, false, false ) );
}

/**
 * Validate and sanitize the curriculum JSON coming from the builder.
 *
 * @param mixed $raw JSON string or array.
 * @return array
 */
function approach_lms_sanitize_curriculum( $raw ) {
	$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
	if ( ! is_array( $data ) ) {
		return array();
	}
	$types = array( 'video', 'pdf', 'document', 'download' );
	$kinds = array( 'lesson', 'check', 'final' );
	$seen  = array();
	$out   = array();

	foreach ( $data as $module ) {
		if ( ! is_array( $module ) ) { continue; }
		$mid = isset( $module['id'] ) ? sanitize_key( $module['id'] ) : '';
		if ( ! $mid || isset( $seen[ $mid ] ) ) { $mid = approach_lms_new_id( 'm' ); }
		$seen[ $mid ] = true;

		$lessons = array();
		foreach ( ( isset( $module['lessons'] ) && is_array( $module['lessons'] ) ? $module['lessons'] : array() ) as $lesson ) {
			if ( ! is_array( $lesson ) ) { continue; }
			$lid = isset( $lesson['id'] ) ? sanitize_key( $lesson['id'] ) : '';
			if ( ! $lid || isset( $seen[ $lid ] ) ) { $lid = approach_lms_new_id( 'l' ); }
			$seen[ $lid ] = true;

			$sections = array();
			foreach ( ( isset( $lesson['sections'] ) && is_array( $lesson['sections'] ) ? $lesson['sections'] : array() ) as $s ) {
				if ( ! is_array( $s ) ) { continue; }
				$title = isset( $s['title'] ) ? sanitize_text_field( $s['title'] ) : '';
				$paras = approach_lms_clean_lines( isset( $s['paragraphs'] ) ? $s['paragraphs'] : array() );
				$pts   = approach_lms_clean_lines( isset( $s['points'] ) ? $s['points'] : array() );
				if ( '' === $title && ! $paras && ! $pts ) { continue; }
				$sections[] = array( 'title' => $title ? $title : __( 'Section', 'approach-courses' ), 'paragraphs' => $paras, 'points' => $pts );
			}

			$quiz = array();
			foreach ( ( isset( $lesson['quiz'] ) && is_array( $lesson['quiz'] ) ? $lesson['quiz'] : array() ) as $q ) {
				if ( ! is_array( $q ) ) { continue; }
				$question = isset( $q['question'] ) ? sanitize_text_field( $q['question'] ) : '';
				$answers  = approach_lms_clean_lines( isset( $q['answers'] ) ? $q['answers'] : array() );
				if ( '' === $question || count( $answers ) < 2 ) { continue; }
				$correct = isset( $q['correct'] ) ? (int) $q['correct'] : 0;
				$hint        = isset( $q['hint'] ) ? sanitize_textarea_field( $q['hint'] ) : '';
				$explanation = isset( $q['explanation'] ) ? sanitize_textarea_field( $q['explanation'] ) : '';
				$quiz[]  = array(
					'question'    => $question,
					'answers'     => $answers,
					'correct'     => ( $correct >= 0 && $correct < count( $answers ) ) ? $correct : 0,
					'hint'        => $hint,
					'explanation' => $explanation,
				);
			}

			$type = isset( $lesson['type'] ) && in_array( $lesson['type'], $types, true ) ? $lesson['type'] : 'document';
			$kind = isset( $lesson['kind'] ) && in_array( $lesson['kind'], $kinds, true ) ? $lesson['kind'] : 'lesson';

			$lessons[] = array(
				'id'            => $lid,
				'title'         => isset( $lesson['title'] ) ? sanitize_text_field( $lesson['title'] ) : '',
				'type'          => $type,
				'kind'          => $kind,
				'meta'          => isset( $lesson['meta'] ) ? sanitize_text_field( $lesson['meta'] ) : '',
				'minutes'       => isset( $lesson['minutes'] ) ? max( 0, min( 600, (int) $lesson['minutes'] ) ) : 20,
				'videoUrl'      => isset( $lesson['videoUrl'] ) ? esc_url_raw( $lesson['videoUrl'] ) : '',
				'fileUrl'       => isset( $lesson['fileUrl'] ) ? esc_url_raw( $lesson['fileUrl'] ) : '',
				'allowDownload' => ! empty( $lesson['allowDownload'] ),
				'sections'      => $sections,
				'quiz'          => $quiz,
			);
		}

		$out[] = array(
			'id'          => $mid,
			'title'       => isset( $module['title'] ) ? sanitize_text_field( $module['title'] ) : '',
			'description' => isset( $module['description'] ) ? sanitize_text_field( $module['description'] ) : '',
			'lessons'     => $lessons,
		);
	}
	return $out;
}

/* ----------------------------------------------------------------- save */
function approach_lms_save_course( $post_id ) {
	if ( ! isset( $_POST['approach_course_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['approach_course_nonce'] ) ), 'approach_save_course' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$text = array(
		'_approach_eyebrow'        => 'approach_eyebrow',
		'_approach_short_title'    => 'approach_short_title',
		'_approach_instructor'     => 'approach_instructor',
		'_approach_learners_label' => 'approach_learners_label',
		'_approach_lessons_label'  => 'approach_lessons_label',
	);
	foreach ( $text as $meta => $field ) {
		update_post_meta( $post_id, $meta, isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '' );
	}

	$features = array();
	if ( isset( $_POST['approach_features'] ) ) {
		$dec = json_decode( wp_unslash( $_POST['approach_features'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( is_array( $dec ) ? $dec : array() as $f ) {
			$title = is_array( $f ) && isset( $f['title'] ) ? sanitize_text_field( $f['title'] ) : '';
			if ( '' !== $title && count( $features ) < 12 ) {
				$features[] = array( 'title' => $title, 'desc' => isset( $f['desc'] ) ? sanitize_text_field( $f['desc'] ) : '' );
			}
		}
	}
	update_post_meta( $post_id, '_approach_features', wp_slash( wp_json_encode( $features ) ) );

	$price = isset( $_POST['approach_price'] ) ? (float) wp_unslash( $_POST['approach_price'] ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	update_post_meta( $post_id, '_approach_price', $price > 0 ? number_format( $price, 2, '.', '' ) : '' );

	$cur = isset( $_POST['approach_currency'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['approach_currency'] ) ) ) : 'usd';
	update_post_meta( $post_id, '_approach_currency', isset( approach_lms_currency_list()[ $cur ] ) ? $cur : 'usd' );
	update_post_meta( $post_id, '_approach_enrollment_open', isset( $_POST['approach_enrollment_open'] ) ? 'yes' : 'no' );

	if ( isset( $_POST['approach_curriculum'] ) ) {
		$clean = approach_lms_sanitize_curriculum( wp_unslash( $_POST['approach_curriculum'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta( $post_id, '_approach_curriculum', wp_slash( wp_json_encode( $clean ) ) );
	}
}
add_action( 'save_post_approach_course', 'approach_lms_save_course' );

/* ------------------------------------------------------- admin list view */
add_filter( 'manage_approach_course_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['approach_price']    = __( 'Price', 'approach-courses' );
			$new['approach_lessons']  = __( 'Lessons', 'approach-courses' );
			$new['approach_students'] = __( 'Students', 'approach-courses' );
		}
	}
	return $new;
} );
add_action( 'manage_approach_course_posts_custom_column', function ( $col, $post_id ) {
	global $wpdb;
	if ( 'approach_price' === $col ) {
		$p = approach_lms_course_price_minor( $post_id );
		echo $p ? esc_html( approach_lms_money( $p, approach_lms_course_currency( $post_id ) ) ) : '—';
	} elseif ( 'approach_lessons' === $col ) {
		echo (int) approach_lms_lesson_count( $post_id );
	} elseif ( 'approach_students' === $col ) {
		$t = approach_lms_table( 'enrollments' );
		echo (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE course_id = %d AND status = 'active'", $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}
}, 10, 2 );

/* ------------------------------------------------------- admin assets */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || 'approach_course' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style( 'approach-lms-admin', APPROACH_LMS_URL . 'assets/admin.css', array(), APPROACH_LMS_VERSION );
	wp_enqueue_script( 'approach-lms-features', APPROACH_LMS_URL . 'assets/features.js', array(), APPROACH_LMS_VERSION, true );
	wp_enqueue_script( 'approach-lms-admin', APPROACH_LMS_URL . 'assets/admin.js', array(), APPROACH_LMS_VERSION, true );
	wp_localize_script( 'approach-lms-admin', 'ApproachAdmin', array(
		'rest'  => esc_url_raw( rest_url( 'approach/v1/' ) ),
		'nonce' => wp_create_nonce( 'wp_rest' ),
		'canConvertSlides' => function_exists( 'approach_lms_can_convert_slides' ) && approach_lms_can_convert_slides(),
		'slidesViewer'     => true, // .pptx / .ppsx are shown by the browser viewer, no server conversion needed

	) );
} );

/* Never leave courses with sales and no price silently: warn in the editor. */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'approach_course' !== $screen->post_type || 'post' !== $screen->base ) {
		return;
	}
	if ( ! approach_lms_option( 'stripe_secret' ) ) {
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Stripe is not connected yet, so students cannot pay.', 'approach-courses' ),
			esc_url( admin_url( 'edit.php?post_type=approach_course&page=approach-settings' ) ),
			esc_html__( 'Add your Stripe keys', 'approach-courses' )
		);
	}
} );
