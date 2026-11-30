<?php
/**
 * Homepage.
 *
 * If the page assigned as "Homepage" (Settings > Reading) has been built with Elementor,
 * Elementor's content is shown instead of the built-in design below.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

if ( is_page() && approach_is_elementor( get_queried_object_id() ) ) :
	echo '<main id="content" class="ap-main">';
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	echo '</main>';
	get_footer();
	return;
endif;

$avatars = array(
	array( 'DK', '#426e69' ),
	array( 'AR', '#9c643c' ),
	array( 'MJ', '#394e76' ),
	array( 'SP', '#745c80' ),
);
?>
<main id="content" class="ap ap-home overflow-hidden bg-[#f6f7f2] text-[#050D36]">

	<!-- Hero -->
	<section class="relative pt-16 md:pt-20">
		<div class="hero-glow absolute -right-36 top-12 size-[620px] rounded-full"></div>
		<div class="mx-auto grid max-w-[1440px] items-center gap-16 px-5 pb-20 md:px-8 lg:grid-cols-[1.03fr_.97fr] lg:items-stretch lg:px-14 lg:pb-28">
			<div class="hero-copy relative z-10 flex h-full flex-col justify-center">
				<div class="eyebrow"><span class="size-2 rounded-full bg-[#FF6652]"></span> Professional tax education</div>
				<h1 class="hero-title mt-7 font-extrabold leading-[.89] tracking-[-0.075em]">
					Learn tax.<br><span class="whitespace-nowrap">Build <span class="hero-accent font-serif font-normal italic text-[#1b473e]">confidence.</span></span>
				</h1>
				<p class="mt-8 max-w-xl text-lg leading-8 text-[#536a68] md:text-xl">
					Expert-led live classes, real return walkthroughs and a community that helps you turn tax knowledge into a career.
				</p>
				<div class="mt-9 flex flex-col gap-3 sm:flex-row">
					<a href="#programs" class="button-dark justify-center">Find your program <?php approach_icon( 'arrow', 'size-4' ); ?></a>
					<a href="#why-us" class="button-light justify-center"><span class="grid size-7 place-items-center rounded-full bg-[#FF6652]"><?php approach_icon( 'play', 'size-3.5' ); ?></span> See how it works</a>
				</div>
				<div class="mt-10 flex items-center gap-4">
					<div class="flex -space-x-2">
						<?php foreach ( $avatars as $a ) : ?>
							<span class="grid size-10 place-items-center rounded-full border-2 border-[#f6f7f2] text-[10px] font-extrabold text-white" style="background:<?php echo esc_attr( $a[1] ); ?>"><?php echo esc_html( $a[0] ); ?></span>
						<?php endforeach; ?>
					</div>
					<p class="text-sm font-semibold leading-5 text-[#536a68]"><strong class="text-[#050D36]">570+ learners</strong><br>building their future</p>
				</div>
			</div>

			<div class="relative mx-auto h-full w-full max-w-[650px] lg:mx-0">
				<div class="relative h-full min-h-[320px] overflow-hidden rounded-[2.5rem] bg-[#050D36] shadow-[0_30px_90px_rgba(19,58,56,.22)]">
					<img src="<?php echo esc_url( approach_img( 'hero-classroom.jpeg' ) ); ?>" alt="Students attending an online tax class" class="absolute inset-0 size-full object-cover object-center">
				</div>
			</div>
		</div>
	</section>

	<!-- Stats -->
	<section class="border-y border-[#050D36]/10 bg-white">
		<div class="mx-auto grid max-w-[1440px] grid-cols-2 divide-x divide-y divide-[#050D36]/10 px-5 md:grid-cols-4 md:divide-y-0 md:px-8 lg:px-14">
			<?php foreach ( approach_stats() as $stat ) : ?>
				<div class="px-4 py-8 text-center md:py-10">
					<p class="text-3xl font-extrabold tracking-[-.05em] md:text-4xl"><?php echo esc_html( $stat[0] ); ?></p>
					<p class="mt-1 text-xs font-bold uppercase tracking-[.12em] text-[#70817f]"><?php echo esc_html( $stat[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- Why us -->
	<section id="why-us" class="mx-auto max-w-[1440px] scroll-mt-24 px-5 py-24 md:px-8 md:py-32 lg:px-14">
		<div class="grid gap-12 lg:grid-cols-[.78fr_1.22fr] lg:gap-20">
			<div>
				<p class="section-kicker">A smarter way to learn</p>
				<h2 class="section-title mt-5">Everything you need to move <span>forward.</span></h2>
				<p class="mt-6 max-w-md text-base leading-7 text-[#5e7370]">Designed around the way people actually learn—clear lessons, real practice, and support right when you need it.</p>
				<a href="#programs" class="mt-8 inline-flex items-center gap-2 border-b-2 border-[#050D36] pb-1 text-sm font-extrabold">Explore the experience <?php approach_icon( 'arrow', 'size-4' ); ?></a>
			</div>
			<div class="grid gap-4 sm:grid-cols-2">
				<?php foreach ( approach_features() as $i => $f ) : ?>
					<article class="rounded-[1.75rem] border border-[#050D36]/10 p-7 transition duration-300 hover:-translate-y-1 hover:shadow-xl <?php echo 0 === $i ? 'bg-[#050D36] text-white' : 'bg-white'; ?>">
						<span class="grid size-12 place-items-center rounded-2xl <?php echo 0 === $i ? 'bg-[#FF6652] text-[#050D36]' : 'bg-[#edf0e9]'; ?>"><?php approach_icon( $f[0] ); ?></span>
						<h3 class="mt-8 text-xl font-extrabold tracking-[-.03em]"><?php echo esc_html( $f[1] ); ?></h3>
						<p class="mt-3 text-sm leading-6 <?php echo 0 === $i ? 'text-[#b7cbc8]' : 'text-[#637875]'; ?>"><?php echo esc_html( $f[2] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- Programs -->
	<section id="programs" class="scroll-mt-24 py-24 md:py-32">
		<div class="ap-wrap mx-auto px-5 md:px-8">
			<p class="section-kicker">Choose your next step</p>
			<h2 class="section-title mt-5" style="max-width:none">Pick your <span>starting line.</span></h2>
			<?php $cards = approach_program_cards(); $visible = 3; ?>
			<?php if ( ! $cards ) : ?>
				<p class="mt-10 text-lg text-[#617572]">New programs are coming soon.</p>
			<?php endif; ?>
			<div class="prog-grid">
				<?php foreach ( $cards as $n => $p ) : $course = $p['course_data']; ?>
					<article class="prog prog--<?php echo esc_attr( $p['style'] ); ?>"<?php echo $n >= $visible ? ' hidden data-prog-extra' : ''; ?>>
						<div class="prog__top">
							<span class="prog__badge"><?php echo esc_html( $p['badge'] ); ?></span>
							<span class="prog__duration"><?php echo esc_html( $p['duration'] ); ?></span>
						</div>
						<h3 class="prog__title"><?php echo esc_html( $p['title'] ); ?></h3>
						<p class="prog__text"><?php echo esc_html( $p['text'] ); ?></p>
						<div class="prog__body">
							<?php if ( ! empty( $p['modules'] ) ) : ?>
								<ol class="prog__modules">
									<?php foreach ( $p['modules'] as $i => $m ) : ?>
										<li><span class="prog__num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span><span><strong><?php echo esc_html( $m[0] ); ?></strong><small><?php echo esc_html( $m[1] ); ?></small></span></li>
									<?php endforeach; ?>
								</ol>
							<?php elseif ( ! empty( $p['points'] ) ) : ?>
								<ul class="prog__points">
									<?php foreach ( $p['points'] as $pt ) : ?>
										<?php $pt_title = is_array( $pt ) ? $pt['title'] : $pt; $pt_desc = is_array( $pt ) && ! empty( $pt['desc'] ) ? $pt['desc'] : ''; ?>
										<li><?php approach_icon( 'check', 'size-4' ); ?><span><?php echo esc_html( $pt_title ); ?><?php if ( $pt_desc ) : ?><small><?php echo esc_html( $pt_desc ); ?></small><?php endif; ?></span></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</div>
						<div class="prog__foot">
							<p class="prog__price"><?php echo esc_html( $course && ! empty( $course['price'] ) ? $course['price'] : $p['price'] ); ?></p>
							<?php if ( $course && ! empty( $course['owned'] ) ) : ?>
								<a href="<?php echo esc_url( $course['dashboard'] ); ?>" class="prog__btn">Open course &rarr;</a>
							<?php elseif ( $course && ! empty( $course['open'] ) ) : ?>
								<button type="button" data-approach-enroll="<?php echo (int) $course['id']; ?>" data-approach-title="<?php echo esc_attr( $course['title'] ); ?>" class="prog__btn">Enroll &rarr;</button>
							<?php elseif ( $course ) : ?>
								<span class="prog__btn prog__btn--closed">Enrollment closed</span>
							<?php else : ?>
								<a href="<?php echo esc_url( ! empty( $p['url'] ) ? $p['url'] : approach_contact_url() ); ?>" class="prog__btn">Enroll &rarr;</a>
							<?php endif; ?>
						</div>
						<?php if ( ! $course && ! empty( $p['curated'] ) && current_user_can( 'manage_options' ) && approach_plugin_courses() ) : ?>
							<p class="prog__admin">Admin only: not linked to a course. In inc/content.php set 'course' to one of: <?php echo esc_html( implode( ', ', wp_list_pluck( approach_plugin_courses(), 'slug' ) ) ); ?></p>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $cards ) > $visible ) : ?>
				<div class="prog-more-wrap">
					<button type="button" class="prog-more" data-prog-more data-prog-step="3">Load more programs <span data-prog-count>(<?php echo (int) ( count( $cards ) - $visible ); ?>)</span></button>
				</div>
				<noscript><style>.prog[hidden]{display:flex}.prog-more-wrap{display:none}</style></noscript>
			<?php endif; ?>
		</div>
	</section>

	<?php approach_news_home_section(); // Tax News: "What's new in tax." (shows when there are posts marked "Show on homepage") ?>

	<!-- About -->
	<section id="about" class="mx-auto grid max-w-[1440px] scroll-mt-24 gap-14 px-5 py-24 md:px-8 md:py-32 lg:grid-cols-2 lg:items-center lg:px-14">
		<div class="relative min-h-[570px] overflow-hidden rounded-[2.5rem] bg-[#050D36] p-7 text-white md:p-10">
			<div class="absolute -bottom-32 -right-32 size-[420px] rounded-full border-[70px] border-[#FF6652]/10"></div>
			<p class="text-xs font-extrabold uppercase tracking-[.18em] text-[#FF6652]">Your roadmap</p>
			<h3 class="mt-5 max-w-sm text-4xl font-extrabold leading-[1.05] tracking-[-.05em]">From first lesson to career-ready.</h3>
			<div class="relative mt-12 space-y-5">
				<?php $steps = approach_roadmap(); foreach ( $steps as $i => $s ) : ?>
					<div class="flex gap-5">
						<div class="flex flex-col items-center">
							<span class="grid size-10 shrink-0 place-items-center rounded-full text-xs font-extrabold <?php echo 0 === $i ? 'bg-[#FF6652] text-[#050D36]' : 'border border-white/25 text-white'; ?>"><?php echo esc_html( $s[0] ); ?></span>
							<?php if ( $i < count( $steps ) - 1 ) : ?><span class="mt-2 h-9 w-px bg-white/15"></span><?php endif; ?>
						</div>
						<div>
							<p class="font-extrabold"><?php echo esc_html( $s[1] ); ?></p>
							<p class="mt-1 text-sm text-[#a9c1be]"><?php echo esc_html( $s[2] ); ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="lg:pl-10">
			<p class="section-kicker">More than online classes</p>
			<h2 class="section-title mt-5">We make the hard parts feel <span>possible.</span></h2>
			<p class="mt-7 text-lg leading-8 text-[#5b716e]">Preparing for a tax career can feel overwhelming. Approach Tax turns that uncertainty into a clear, supported journey—so you can learn efficiently and show up with confidence.</p>
			<div class="mt-8 grid gap-4 sm:grid-cols-2">
				<?php foreach ( approach_benefits() as $b ) : ?>
					<p class="flex items-center gap-3 text-sm font-extrabold"><span class="grid size-7 place-items-center rounded-full bg-[#FF6652]"><?php approach_icon( 'check', 'size-4' ); ?></span><?php echo esc_html( $b ); ?></p>
				<?php endforeach; ?>
			</div>
			<a href="#why-us" class="button-dark mt-10">Our story <?php approach_icon( 'arrow', 'size-4' ); ?></a>
		</div>
	</section>

	<!-- Testimonial / Google reviews -->
	<section class="bg-[#FF6652] py-20 md:py-24">
		<div class="ap-wrap mx-auto px-5 md:px-8">
			<?php
			/*
			 * Review source, in order of preference:
			 *
			 * 1. The Trustindex "Widgets for Google Reviews" plugin, once a widget is actually set up. It
			 *    stays in sync with the Google listing by itself and needs no API key.
			 * 2. This theme's own widget (inc/google-reviews.php): the real reviews entered in the
			 *    Customizer, which scores itself.
			 *
			 * The check is on the shortcode's OUTPUT, not on shortcode_exists(): activating the plugin
			 * makes the shortcode exist immediately, but until a widget is connected it renders an empty
			 * container. Testing only for the plugin left a blank band on the homepage and hid the working
			 * widget underneath.
			 *
			 * A third option (a "paste embed code" box) used to sit between them. It checked the box
			 * before checking the code, so an empty or malformed paste produced a completely blank
			 * section. It has been removed: two clear sources beat three, one of which could fail silently.
			 */
			$grw_trustindex = approach_google_trustindex_html();
			if ( $grw_trustindex ) :
				?>
				<div class="grw-trustindex"><?php echo $grw_trustindex; // phpcs:ignore WordPress.Security.EscapeOutput -- output of a registered shortcode. ?></div>
				<?php
			else :
				ob_start();
				$grw_ok   = approach_google_reviews_render();
				$grw_html = ob_get_clean();
				if ( $grw_ok ) :
					echo $grw_html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside the renderer.
				else :
					echo $grw_html; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-only note.
					// Nothing configured: point people at the real listing rather than showing a made-up quote.
					$grw_place = approach_google_place();
					?>
					<div class="mx-auto max-w-[1120px] text-center">
						<?php approach_icon( 'quote', 'mx-auto size-10 text-[#1b473e]' ); ?>
						<p class="mx-auto mt-7 max-w-2xl font-serif text-3xl leading-[1.2] italic tracking-[-.025em] md:text-4xl">
							<?php esc_html_e( 'Our students say it best. Read their reviews on Google.', 'approach-tax' ); ?>
						</p>
						<div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
							<a class="button-dark" href="<?php echo esc_url( 'https://www.google.com/maps?cid=' . $grw_place['cid'] ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'See all reviews', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?>
							</a>
							<a class="button-light" href="<?php echo esc_url( 'https://search.google.com/local/writereview?placeid=' . $grw_place['ftid'] ); ?>" target="_blank" rel="noopener">
								<?php esc_html_e( 'Write a review', 'approach-tax' ); ?>
							</a>
						</div>
					</div>
				<?php
				endif;
			endif;
			?>
		</div>
	</section>

	<!-- FAQ -->
	<section id="resources" class="mx-auto grid max-w-[1200px] scroll-mt-24 gap-14 px-5 py-24 md:px-8 md:py-32 lg:grid-cols-[.8fr_1.2fr]">
		<div>
			<p class="section-kicker">Questions, answered</p>
			<h2 class="section-title mt-5">Good to <span>know.</span></h2>
			<p class="mt-5 max-w-sm text-base leading-7 text-[#627673]">Still curious? Our support team is ready to help you find the right path.</p>
			<a href="<?php echo esc_url( approach_contact_url() ); ?>" class="mt-7 inline-flex items-center gap-2 text-sm font-extrabold">Talk to our team <?php approach_icon( 'arrow', 'size-4' ); ?></a>
		</div>
		<div class="divide-y divide-[#050D36]/15 border-y border-[#050D36]/15" data-ap-faq-list>
			<?php foreach ( approach_faqs() as $i => $faq ) : $open = ( 0 === $i ); ?>
				<div>
					<button type="button" data-ap-faq class="flex w-full items-center justify-between gap-5 py-6 text-left text-base font-extrabold md:text-lg" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>">
						<span><?php echo esc_html( $faq[0] ); ?></span>
						<span data-ap-faq-icon class="grid size-9 shrink-0 place-items-center rounded-full border border-[#050D36]/15 transition <?php echo $open ? 'rotate-180 bg-[#050D36] text-white' : ''; ?>"><?php approach_icon( 'chevron', 'size-4' ); ?></span>
					</button>
					<p data-ap-faq-body class="max-w-2xl pb-7 pr-12 text-sm leading-7 text-[#5e7470] <?php echo $open ? '' : 'hidden'; ?>"><?php echo esc_html( $faq[1] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- Final CTA -->
	<section class="px-5 pb-5 md:px-8 lg:px-14">
		<div class="cta-banner">
			<span class="cta-banner__circle cta-banner__circle--coral" aria-hidden="true"></span>
			<span class="cta-banner__circle cta-banner__circle--green" aria-hidden="true"></span>
			<div class="cta-banner__inner">
				<h2 class="cta-banner__title">This upcoming tax season, be the one <span>people call.</span></h2>
				<p class="cta-banner__text">Join the next cohort and start learning this week. No prior tax experience required.</p>
				<div class="cta-banner__actions">
					<a href="#programs" class="cta-banner__btn cta-banner__btn--primary">Find your program &rarr;</a>
					<a href="<?php echo esc_url( approach_contact_url() ); ?>" class="cta-banner__btn cta-banner__btn--ghost">Talk to an advisor</a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
