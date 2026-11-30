<?php
/**
 * Default page template. Pages built with Elementor output full-width;
 * regular pages get a clean, readable container.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content" class="ap-main">
<?php
while ( have_posts() ) :
	the_post();
	if ( approach_is_elementor() ) :
		the_content();
	else :
		?>
		<div class="ap bg-[#f6f7f2] text-[#050D36]">
			<article <?php post_class( 'mx-auto max-w-[860px] px-5 py-20 md:px-8 md:py-28' ); ?>>
				<h1 class="section-title"><?php the_title(); ?></h1>
				<div class="ap-prose mt-10"><?php the_content(); ?></div>
			</article>
		</div>
		<?php
	endif;
endwhile;
?>
</main>
<?php get_footer(); ?>
