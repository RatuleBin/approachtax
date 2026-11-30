<?php
/**
 * 404 template.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main class="ap ap-main bg-[#f6f7f2] text-[#050D36]">
	<div class="mx-auto max-w-[860px] px-5 py-28 text-center md:px-8 md:py-40">
		<p class="section-kicker"><?php esc_html_e( 'Error 404', 'approach-tax' ); ?></p>
		<h1 class="section-title mx-auto mt-5"><?php esc_html_e( 'Page not', 'approach-tax' ); ?> <span><?php esc_html_e( 'found.', 'approach-tax' ); ?></span></h1>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="button-dark mt-10"><?php esc_html_e( 'Back to home', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
	</div>
</main>
<?php get_footer(); ?>
