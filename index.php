<?php
/**
 * Fallback template (blog index, archives, search).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main class="ap ap-main bg-[#f6f7f2] text-[#050D36]">
	<div class="mx-auto max-w-[1100px] px-5 py-20 md:px-8 md:py-28">
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<h1 class="section-title"><?php single_post_title(); ?></h1>
		<?php elseif ( is_archive() ) : ?>
			<h1 class="section-title"><?php the_archive_title(); ?></h1>
		<?php elseif ( is_search() ) : ?>
			<h1 class="section-title"><?php printf( esc_html__( 'Search: %s', 'approach-tax' ), esc_html( get_search_query() ) ); ?></h1>
		<?php endif; ?>

		<div class="mt-12 grid gap-6 md:grid-cols-2">
			<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
				<article <?php post_class( 'course-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="block overflow-hidden rounded-[1.4rem]"><?php the_post_thumbnail( 'large', array( 'class' => 'h-56 w-full object-cover' ) ); ?></a>
					<?php endif; ?>
					<div class="p-5">
						<p class="section-kicker"><?php echo esc_html( get_the_date() ); ?></p>
						<h2 class="mt-3 text-2xl font-extrabold tracking-[-.03em]"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="mt-3 text-sm leading-6 text-[#617572]"><?php the_excerpt(); ?></div>
					</div>
				</article>
			<?php endwhile; else : ?>
				<p class="text-lg text-[#617572]"><?php esc_html_e( 'Nothing found.', 'approach-tax' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="mt-12 text-sm font-bold"><?php the_posts_pagination(); ?></div>
	</div>
</main>
<?php get_footer(); ?>
