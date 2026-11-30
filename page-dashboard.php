<?php
/**
 * Template Name: Student Dashboard
 * Template Post Type: page
 *
 * Full-screen student learning dashboard (React app, no theme header/footer).
 * Requires login by default; see approach_dashboard_requires_login in functions.php.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
approach_no_cache();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'ap-dashboard' ); ?>>
<?php wp_body_open(); ?>
<div id="approach-dashboard"></div>
<noscript><p style="padding:2rem;font-family:sans-serif">Please enable JavaScript to use the student dashboard.</p></noscript>
<?php wp_footer(); ?>
</body>
</html>
