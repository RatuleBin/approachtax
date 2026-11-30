<?php
/**
 * Single post template.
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
				<p class="section-kicker"><?php echo esc_html( get_the_date() ); ?></p>
				<h1 class="section-title mt-5"><?php the_title(); ?></h1>
				<?php if ( has_post_thumbnail() ) : ?>
					<div class="mt-10 overflow-hidden rounded-[2rem]"><?php the_post_thumbnail( 'large', array( 'class' => 'w-full' ) ); ?></div>
				<?php endif; ?>
				<div class="ap-prose mt-10"><?php the_content(); ?></div>
			</article>
		</div>
		<?php
	endif;
endwhile;
?>
</main>
<?php get_footer(); ?>
