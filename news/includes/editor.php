<?php
/**
 * The post editor: a simple classic editor with the category cards on top, as in the design.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Classic editor for Tax News: Bold, Italic, Heading, List, Link, Image, Video, PDF, Key takeaway.
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return 'tax_news' === $type ? false : $use;
}, 20, 2 );

function approach_news_is_edit_screen() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	return $screen && 'tax_news' === $screen->post_type && 'post' === $screen->base;
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}
	$ours = ( 'tax_news' === $screen->post_type ) || false !== strpos( (string) $screen->id, 'approach-news' ) || false !== strpos( (string) $screen->id, 'tax_news' );
	if ( ! $ours ) {
		return;
	}
	wp_enqueue_style( 'approach-news-admin', APPROACH_NEWS_URL . 'assets/admin.css', array(), APPROACH_NEWS_VERSION );
	wp_enqueue_script( 'approach-news-admin', APPROACH_NEWS_URL . 'assets/admin.js', array( 'jquery' ), APPROACH_NEWS_VERSION, true );
} );

add_filter( 'mce_buttons', function ( $buttons, $editor_id ) {
	if ( 'content' === $editor_id && approach_news_is_edit_screen() ) {
		return array( 'bold', 'italic', 'formatselect', 'bullist', 'numlist', 'link', 'unlink', 'tn_takeaway', 'removeformat', 'fullscreen' );
	}
	return $buttons;
}, 20, 2 );
add_filter( 'mce_buttons_2', function ( $buttons ) {
	return approach_news_is_edit_screen() ? array() : $buttons;
}, 20 );
add_filter( 'tiny_mce_before_init', function ( $init ) {
	if ( approach_news_is_edit_screen() ) {
		$init['block_formats'] = 'Paragraph=p;Heading 2 (section)=h2;Heading 3 (sub-section)=h3';
	}
	return $init;
} );
add_filter( 'mce_external_plugins', function ( $plugins ) {
	if ( approach_news_is_edit_screen() ) {
		$plugins['tn_takeaway'] = APPROACH_NEWS_URL . 'assets/mce-takeaway.js?v=' . APPROACH_NEWS_VERSION;
	}
	return $plugins;
} );
add_filter( 'wp_editor_settings', function ( $settings, $editor_id ) {
	if ( 'content' === $editor_id && approach_news_is_edit_screen() ) {
		$settings['media_buttons'] = true; // Image, Video and PDF all go through "Add Media"
		$settings['textarea_rows'] = 20;
	}
	return $settings;
}, 10, 2 );

/* The default excerpt box is replaced by "Short summary" under the title. */
add_action( 'add_meta_boxes_tax_news', function () {
	remove_meta_box( 'postexcerpt', 'tax_news', 'normal' );
	remove_meta_box( 'authordiv', 'tax_news', 'normal' );

	add_meta_box( 'tn_where', __( 'Where it shows', 'approach-news' ), 'approach_news_box_where', 'tax_news', 'side', 'high' );
	add_meta_box( 'tn_program', __( 'Link to program', 'approach-news' ), 'approach_news_box_program', 'tax_news', 'side', 'default' );
	add_meta_box( 'tn_source', __( 'Source details', 'approach-news' ), 'approach_news_box_source', 'tax_news', 'normal', 'high' );
	add_meta_box( 'tn_author', __( 'Author', 'approach-news' ), 'approach_news_box_author', 'tax_news', 'side', 'low' );
	remove_meta_box( 'tagsdiv-news_tag', 'tax_news', 'side' );
	add_meta_box( 'tagsdiv-news_tag', __( 'Tags', 'approach-news' ), 'post_tags_meta_box', 'tax_news', 'side', 'default', array( 'taxonomy' => 'news_tag' ) );
}, 20 );

/* Category cards: the first thing on the screen, above the title. */
add_action( 'edit_form_top', function ( $post ) {
	if ( 'tax_news' !== $post->post_type ) {
		return;
	}
	$current = approach_news_cat( $post->ID );
	if ( 'auto-draft' === $post->post_status ) {
		$req = isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( approach_news_categories()[ $req ] ) ) {
			$current = $req;
		}
	}
	$hints = array(
		'irs'         => __( 'Announcements, deadlines, forms', 'approach-news' ),
		'approachtax' => __( 'Your own educational writing', 'approach-news' ),
		'external'    => __( 'Link + your short take', 'approach-news' ),
	);
	$titles = array(
		'irs'         => __( 'IRS News & Updates', 'approach-news' ),
		'approachtax' => __( 'ApproachTax Article', 'approach-news' ),
		'external'    => __( 'External article', 'approach-news' ),
	);
	wp_nonce_field( 'approach_news_save', 'approach_news_nonce' );
	echo '<div class="tn-field-label">' . esc_html__( 'Category', 'approach-news' ) . '</div><div class="tn-cats" role="radiogroup">';
	foreach ( $titles as $slug => $title ) {
		printf(
			'<label class="tn-cat%1$s"><input type="radio" name="tn_cat" value="%2$s"%3$s><strong>%4$s</strong><span>%5$s</span></label>',
			$slug === $current ? ' is-on' : '',
			esc_attr( $slug ),
			checked( $current, $slug, false ),
			esc_html( $title ),
			esc_html( $hints[ $slug ] )
		);
	}
	echo '</div>';
} );

add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'tax_news' !== $post->post_type ) {
		return;
	}
	echo '<div class="tn-field-label" style="margin-top:18px">' . esc_html__( 'Short summary', 'approach-news' ) . ' <span>(' . esc_html__( 'shown on cards', 'approach-news' ) . ')</span></div>';
	printf( '<input type="text" name="excerpt" id="tn-summary" maxlength="220" value="%s" placeholder="%s" class="tn-summary">', esc_attr( $post->post_excerpt ), esc_attr__( 'One or two sentences. This is what readers see on the cards.', 'approach-news' ) );
	echo '<div class="tn-field-label" style="margin-top:18px">' . esc_html__( 'Article', 'approach-news' ) . '</div>';
} );

function approach_news_box_where( $post ) {
	$new  = 'auto-draft' === $post->post_status;
	$rows = array(
		'featured'      => array( __( 'Feature at top of Tax News', 'approach-news' ), false ),
		'homepage'      => array( __( 'Show on homepage', 'approach-news' ), true ),
		'email'         => array( __( 'Email to subscribers', 'approach-news' ), false ),
		'students_only' => array( __( 'Students only (login required)', 'approach-news' ), false ),
	);
	foreach ( $rows as $key => $row ) {
		$on = $new ? $row[1] : approach_news_flag( $post->ID, $key );
		printf(
			'<label class="tn-toggle"><span>%1$s</span><input type="checkbox" name="tn_%2$s" value="1"%3$s><i></i></label>',
			esc_html( $row[0] ),
			esc_attr( $key ),
			checked( $on, true, false )
		);
	}
	if ( approach_news_flag( $post->ID, 'emailed' ) ) {
		echo '<p class="description">' . esc_html__( 'Already sent in a newsletter.', 'approach-news' ) . '</p>';
	} else {
		echo '<p class="description">' . esc_html__( '"Email to subscribers" adds this post to the next Monday newsletter (Tax News > Newsletter).', 'approach-news' ) . '</p>';
	}
}

function approach_news_box_program( $post ) {
	$courses = approach_news_course_choices();
	$current = (int) approach_news_meta( $post->ID, 'program', 0 );
	if ( ! $courses ) {
		echo '<p class="description">' . esc_html__( 'Install and activate the Approach Courses plugin to link a program here.', 'approach-news' ) . '</p>';
		return;
	}
	echo '<select name="tn_program" style="width:100%"><option value="0">' . esc_html__( 'None', 'approach-news' ) . '</option>';
	foreach ( $courses as $id => $title ) {
		printf( '<option value="%d"%s>%s</option>', (int) $id, selected( $current, $id, false ), esc_html( $title ) );
	}
	echo '</select><p class="description">' . esc_html__( 'Shows a "Related program" card with price and Enroll button beside the article. This turns readers into students.', 'approach-news' ) . '</p>';
}

function approach_news_box_author( $post ) {
	$user = get_userdata( $post->post_author ? $post->post_author : get_current_user_id() );
	printf( '<p>%s <strong>%s</strong></p>', esc_html__( 'Shown as:', 'approach-news' ), esc_html( $user ? $user->display_name : '' ) );
	echo '<label for="tn_byline" class="description">' . esc_html__( 'Use a different name (optional)', 'approach-news' ) . '</label>';
	printf( '<input type="text" id="tn_byline" name="tn_byline" value="%s" style="width:100%%">', esc_attr( approach_news_meta( $post->ID, 'byline' ) ) );
	echo '<label for="tn_byline_role" class="description" style="margin-top:8px;display:block">' . esc_html__( 'Role line', 'approach-news' ) . '</label>';
	printf( '<input type="text" id="tn_byline_role" name="tn_byline_role" value="%s" placeholder="Approach Tax instructor" style="width:100%%">', esc_attr( approach_news_meta( $post->ID, 'byline_role' ) ) );
}

function approach_news_box_source( $post ) {
	$cat = approach_news_cat( $post->ID );
	?>
	<div class="tn-source" data-tn-for="irs"<?php echo 'irs' === $cat ? '' : ' hidden'; ?>>
		<p class="description"><?php esc_html_e( 'IRS posts show a quick summary box at the top and an "Official source" box with a "View on IRS.gov" button at the bottom.', 'approach-news' ); ?></p>
		<label><?php esc_html_e( 'Source link (the IRS.gov page)', 'approach-news' ); ?></label>
		<input type="url" name="tn_source_link" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'source_link' ) ); ?>" placeholder="https://www.irs.gov/...">
		<label><?php esc_html_e( 'Source label (optional)', 'approach-news' ); ?></label>
		<input type="text" name="tn_source_label" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'source_label' ) ); ?>" placeholder="IRS.gov announcement">
		<div class="tn-grid3">
			<div><label><?php esc_html_e( 'What changed', 'approach-news' ); ?></label><input type="text" name="tn_sum_changed" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'sum_changed' ) ); ?>"></div>
			<div><label><?php esc_html_e( 'Who it affects', 'approach-news' ); ?></label><input type="text" name="tn_sum_affects" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'sum_affects' ) ); ?>"></div>
			<div><label><?php esc_html_e( 'Deadline (if any)', 'approach-news' ); ?></label><input type="text" name="tn_sum_deadline" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'sum_deadline' ) ); ?>"></div>
		</div>
	</div>
	<div class="tn-source" data-tn-for="external"<?php echo 'external' === $cat ? '' : ' hidden'; ?>>
		<p class="description"><?php esc_html_e( 'External posts show only your own note (the Article box above: 2-3 sentences on why you recommend it) and a big button to the original. Never paste the full article.', 'approach-news' ); ?></p>
		<label><?php esc_html_e( 'Source name (e.g. AICPA, Forbes)', 'approach-news' ); ?></label>
		<input type="text" name="tn_source_name" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'source_name' ) ); ?>">
		<label><?php esc_html_e( 'Original article link', 'approach-news' ); ?> <em>(<?php esc_html_e( 'required', 'approach-news' ); ?>)</em></label>
		<input type="url" name="tn_original_url" value="<?php echo esc_attr( approach_news_meta( $post->ID, 'original_url' ) ); ?>" placeholder="https://">
	</div>
	<div class="tn-source" data-tn-for="approachtax"<?php echo 'approachtax' === $cat ? '' : ' hidden'; ?>>
		<p class="description"><?php esc_html_e( 'Nothing extra needed. Tip: use "Heading 2" for each section. Readers get an automatic "In this article" list, and the "Key takeaway" button adds a callout box.', 'approach-news' ); ?></p>
	</div>
	<?php
}

add_action( 'save_post_tax_news', function ( $post_id, $post ) {
	if ( ! isset( $_POST['approach_news_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['approach_news_nonce'] ) ), 'approach_news_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$cats = approach_news_categories();
	$cat  = isset( $_POST['tn_cat'] ) ? sanitize_key( wp_unslash( $_POST['tn_cat'] ) ) : 'approachtax';
	$cat  = isset( $cats[ $cat ] ) ? $cat : 'approachtax';
	wp_set_object_terms( $post_id, $cat, 'news_category' );

	foreach ( array( 'featured', 'homepage', 'email', 'students_only' ) as $flag ) {
		update_post_meta( $post_id, '_tn_' . $flag, empty( $_POST[ 'tn_' . $flag ] ) ? '0' : '1' );
	}
	// A post newly switched to "email" can be sent once.
	if ( empty( $_POST['tn_email'] ) ) {
		delete_post_meta( $post_id, '_tn_emailed' );
	}
	$text = array( 'byline', 'byline_role', 'source_label', 'sum_changed', 'sum_affects', 'sum_deadline', 'source_name' );
	foreach ( $text as $k ) {
		update_post_meta( $post_id, '_tn_' . $k, isset( $_POST[ 'tn_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'tn_' . $k ] ) ) : '' );
	}
	foreach ( array( 'source_link', 'original_url' ) as $k ) {
		update_post_meta( $post_id, '_tn_' . $k, isset( $_POST[ 'tn_' . $k ] ) ? esc_url_raw( wp_unslash( $_POST[ 'tn_' . $k ] ) ) : '' );
	}
	update_post_meta( $post_id, '_tn_program', isset( $_POST['tn_program'] ) ? absint( $_POST['tn_program'] ) : 0 );

	// An external post without its original link would be a dead end: keep it as a draft.
	static $busy = false;
	if ( ! $busy && 'external' === $cat && 'publish' === $post->post_status && empty( $_POST['tn_original_url'] ) ) {
		$busy = true;
		wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
		set_transient( 'approach_news_notice_' . get_current_user_id(), __( 'This external post was saved as a draft: add the "Original article link" first, then publish.', 'approach-news' ), 60 );
	}
}, 10, 2 );

add_action( 'admin_notices', function () {
	$key = 'approach_news_notice_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
} );

/** Friendly button labels on the post screen. */
add_filter( 'gettext', function ( $translated, $text ) {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return $translated;
	}
	$screen = get_current_screen();
	if ( $screen && 'tax_news' === $screen->post_type && 'post' === $screen->base ) {
		$map = array( 'Add title' => 'Post title', 'Publish' => 'Publish', 'Featured image' => 'Cover image' );
		if ( isset( $map[ $text ] ) ) {
			return $map[ $text ];
		}
	}
	return $translated;
}, 10, 2 );
