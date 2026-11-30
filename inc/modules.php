<?php
/**
 * Bundled modules: the former "Approach Courses" (LMS) and "Approach Tax News" plugins,
 * now part of the theme (lms/ and news/ folders).
 *
 * If the old standalone plugins are still active, their copy wins and the bundled copy
 * stays off (so nothing is declared twice); an admin notice asks you to deactivate them.
 * All data (courses, students, payments, news, settings) lives in the same database
 * tables/options as before, so nothing is lost when you switch from plugins to this theme.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------ Approach Courses (LMS) ------------------------------ */
if ( ! defined( 'APPROACH_LMS_VERSION' ) ) {
	define( 'APPROACH_LMS_VERSION', '1.5.3' );
	define( 'APPROACH_LMS_FILE', get_template_directory() . '/functions.php' );
	define( 'APPROACH_LMS_DIR', trailingslashit( get_template_directory() . '/lms' ) );
	define( 'APPROACH_LMS_URL', trailingslashit( get_template_directory_uri() . '/lms' ) );
	define( 'APPROACH_LMS_BUNDLED', true );

	require_once APPROACH_LMS_DIR . 'includes/helpers.php';
	require_once APPROACH_LMS_DIR . 'includes/db.php';
	require_once APPROACH_LMS_DIR . 'includes/access.php';
	require_once APPROACH_LMS_DIR . 'includes/post-types.php';
	require_once APPROACH_LMS_DIR . 'includes/stripe.php';
	require_once APPROACH_LMS_DIR . 'includes/rest.php';
	require_once APPROACH_LMS_DIR . 'includes/protected-files.php';
	require_once APPROACH_LMS_DIR . 'includes/frontend.php';
	require_once APPROACH_LMS_DIR . 'includes/import.php';
	require_once APPROACH_LMS_DIR . 'includes/reviews.php';
	if ( is_admin() ) {
		require_once APPROACH_LMS_DIR . 'includes/admin-settings.php';
		require_once APPROACH_LMS_DIR . 'includes/admin-students.php';
		require_once APPROACH_LMS_DIR . 'includes/admin-statistics.php';
		require_once APPROACH_LMS_DIR . 'includes/admin-reviews.php';
	}

	/** Runs when the theme is activated. */
	function approach_lms_activate() {
		approach_lms_install_tables();
		approach_lms_register_role();
		approach_lms_register_course_post_type();
		flush_rewrite_rules();
	}
	add_action( 'after_switch_theme', 'approach_lms_activate' );

	// Keep the database up to date after theme updates. (Themes load after "plugins_loaded", so use "init".)
	add_action( 'init', function () {
		if ( get_option( 'approach_lms_db_version' ) !== APPROACH_LMS_VERSION ) {
			approach_lms_install_tables();
			approach_lms_register_role();
		}
	}, 1 );
}

/* ------------------------------ Approach Tax News ------------------------------ */
if ( ! defined( 'APPROACH_NEWS_VERSION' ) ) {
	define( 'APPROACH_NEWS_VERSION', '1.0.3' );
	define( 'APPROACH_NEWS_FILE', get_template_directory() . '/functions.php' );
	define( 'APPROACH_NEWS_DIR', trailingslashit( get_template_directory() . '/news' ) );
	define( 'APPROACH_NEWS_URL', trailingslashit( get_template_directory_uri() . '/news' ) );
	define( 'APPROACH_NEWS_BUNDLED', true );

	require_once APPROACH_NEWS_DIR . 'includes/helpers.php';
	require_once APPROACH_NEWS_DIR . 'includes/post-type.php';
	require_once APPROACH_NEWS_DIR . 'includes/editor.php';
	require_once APPROACH_NEWS_DIR . 'includes/newsletter.php';
	require_once APPROACH_NEWS_DIR . 'includes/irs-feed.php';
	require_once APPROACH_NEWS_DIR . 'includes/rest.php';
	if ( is_admin() ) {
		require_once APPROACH_NEWS_DIR . 'includes/admin-list.php';
		require_once APPROACH_NEWS_DIR . 'includes/admin-pages.php';
		require_once APPROACH_NEWS_DIR . 'includes/demo.php';
	}

	/** Runs when the theme is activated. */
	function approach_news_activate() {
		approach_news_register_post_type();
		approach_news_ensure_terms();
		approach_news_install_tables();
		delete_option( 'approach_news_db_version' ); // let the init hook finish setup on the next page load
		if ( ! get_option( 'approach_news_launched' ) ) {
			update_option( 'approach_news_launched', time() ); // the lime "NEW" badge shows for 30 days from here
		}
		approach_news_schedule();
		flush_rewrite_rules();
	}
	add_action( 'after_switch_theme', 'approach_news_activate' );

	/** Runs when switching away from this theme: stop the scheduled jobs. */
	function approach_news_deactivate() {
		wp_clear_scheduled_hook( 'approach_news_weekly' );
		wp_clear_scheduled_hook( 'approach_news_import' );
		wp_clear_scheduled_hook( 'approach_news_send_batch' );
		flush_rewrite_rules();
	}
	add_action( 'switch_theme', 'approach_news_deactivate' );

	// Keep the database and schedules current after updates (must run on "init", after the post type is registered).
	add_action( 'init', function () {
		if ( get_option( 'approach_news_db_version' ) !== APPROACH_NEWS_VERSION ) {
			approach_news_install_tables();
			approach_news_ensure_terms();
			approach_news_schedule();
			update_option( 'approach_news_db_version', APPROACH_NEWS_VERSION );
			flush_rewrite_rules( false );
		}
	}, 20 );
}

/* ------------------------------ Notice: old plugins still active ------------------------------ */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	$old = array();
	if ( defined( 'APPROACH_LMS_VERSION' ) && ! defined( 'APPROACH_LMS_BUNDLED' ) ) {
		$old[] = 'Approach Courses';
	}
	if ( defined( 'APPROACH_NEWS_VERSION' ) && ! defined( 'APPROACH_NEWS_BUNDLED' ) ) {
		$old[] = 'Approach Tax News';
	}
	if ( $old ) {
		echo '<div class="notice notice-warning"><p><strong>Approach Tax theme:</strong> ' . esc_html( implode( ' and ', $old ) ) . ' now ship inside the theme. Deactivate and delete the old standalone plugin(s) under Plugins; your data is kept.</p></div>';
	}
} );
