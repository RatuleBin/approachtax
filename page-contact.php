<?php
/**
 * Template Name: Contact
 * Template Post Type: page
 *
 * Contact page with a working message form. If the page is built with Elementor,
 * Elementor's content is shown instead.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
// A result page (after sending or an error) must never be served from a page cache.
if ( isset( $_GET['contact'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	approach_no_cache();
}
get_header();

if ( approach_is_elementor() ) :
	echo '<main id="content" class="ap-main">';
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	echo '</main>';
	get_footer();
	return;
endif;

$email  = approach_contact_email();
$phone  = approach_contact_phone();
$tel    = approach_tel( $phone );
$topics = approach_contact_topics();

// Status from the redirect after submitting the form.
$status = isset( $_GET['contact'] ) ? sanitize_key( wp_unslash( $_GET['contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$old    = array( 'name' => '', 'email' => '', 'phone' => '', 'topic' => 'course', 'message' => '' );
if ( ! empty( $_GET['ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	$saved = get_transient( 'approach_contact_form_' . sanitize_key( wp_unslash( $_GET['ref'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( is_array( $saved ) ) {
		$old = array_merge( $old, $saved );
	}
}
if ( is_user_logged_in() && '' === $old['email'] ) {
	$u            = wp_get_current_user();
	$old['email'] = $u->user_email;
	$old['name']  = $u->display_name;
}

$errors = array(
	'name'    => __( 'Please enter your name.', 'approach-tax' ),
	'email'   => __( 'Please enter a valid email address.', 'approach-tax' ),
	'message' => __( 'Please write a message of at least 10 characters.', 'approach-tax' ),
	'limit'   => __( 'You have sent several messages already. Please try again in an hour, or email us directly.', 'approach-tax' ),
	'spam'    => __( 'We could not verify the form. Please wait a few seconds, make sure JavaScript is on, and try again.', 'approach-tax' ),
	'expired' => __( 'This page was open for too long. Please try again.', 'approach-tax' ),
	'send'    => __( 'We could not send your message. Please email us directly instead.', 'approach-tax' ),
);
?>
<main id="content" class="ap ap-contact overflow-hidden bg-[#f6f7f2] text-[#050D36]">

	<section class="relative">
		<div class="hero-glow absolute -right-40 -top-10 size-[520px] rounded-full"></div>
		<div class="relative mx-auto max-w-[1440px] px-5 pb-10 pt-16 md:px-8 md:pt-24 lg:px-14">
			<div class="eyebrow"><span class="size-2 rounded-full bg-[#FF6652]"></span> Get in touch</div>
			<h1 class="mt-7 max-w-3xl text-[clamp(3rem,6.5vw,6rem)] font-extrabold leading-[.92] tracking-[-0.07em]">
				We would love to <span class="font-serif font-normal italic text-[#1b473e]">hear from you.</span>
			</h1>
			<p class="mt-7 max-w-xl text-lg leading-8 text-[#536a68]">Questions about a program, your enrollment, or signing in? Send us a message and our team will reply by email.</p>
		</div>
	</section>

	<section class="mx-auto grid max-w-[1440px] gap-6 px-5 pb-24 pt-6 md:px-8 lg:grid-cols-[.8fr_1.2fr] lg:px-14 lg:pb-32">

		<div class="space-y-4">
			<a href="<?php echo esc_url( 'mailto:' . $email ); ?>" class="group flex items-center gap-5 rounded-[1.75rem] border border-[#050D36]/10 bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-xl">
				<span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#edf0e9] text-[#1b473e]"><?php approach_icon( 'mail', 'size-6' ); ?></span>
				<span class="min-w-0">
					<span class="block text-[10px] font-extrabold uppercase tracking-[.16em] text-[#81908e]">Email us</span>
					<span class="mt-1 block break-words text-lg font-extrabold tracking-[-.02em]"><?php echo esc_html( $email ); ?></span>
				</span>
			</a>

			<?php if ( $phone ) : ?>
			<a href="<?php echo esc_url( $tel ); ?>" class="group flex items-center gap-5 rounded-[1.75rem] border border-[#050D36]/10 bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-xl">
				<span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-[#ffe5e1] text-[#050D36]"><?php approach_icon( 'phone', 'size-6' ); ?></span>
				<span class="min-w-0">
					<span class="block text-[10px] font-extrabold uppercase tracking-[.16em] text-[#81908e]">Call us</span>
					<span class="mt-1 block text-lg font-extrabold tracking-[-.02em]"><?php echo esc_html( $phone ); ?></span>
				</span>
			</a>
			<?php endif; ?>

			<div class="rounded-[1.75rem] bg-[#050D36] p-7 text-white">
				<p class="text-xs font-extrabold uppercase tracking-[.18em] text-[#FF6652]">Before you write</p>
				<p class="mt-4 text-sm leading-6 text-[#b7cbc8]">Many answers are already on the site. Check the FAQ, or read how refunds work.</p>
				<div class="mt-5 flex flex-wrap gap-3">
					<a href="<?php echo esc_url( home_url( '/#resources' ) ); ?>" class="inline-flex items-center gap-2 rounded-full border border-white/25 px-4 py-2.5 text-xs font-extrabold transition hover:bg-white/10">Read the FAQ <?php approach_icon( 'arrow', 'size-3.5' ); ?></a>
					<a href="<?php echo esc_url( approach_refund_url() ); ?>" class="inline-flex items-center gap-2 rounded-full border border-white/25 px-4 py-2.5 text-xs font-extrabold transition hover:bg-white/10">Refund policy <?php approach_icon( 'arrow', 'size-3.5' ); ?></a>
				</div>
			</div>
		</div>

		<div id="contact-form" class="scroll-mt-28 rounded-[2rem] border border-[#050D36]/10 bg-white p-6 shadow-[0_20px_60px_rgba(21,63,60,.07)] md:p-9">
			<h2 class="text-2xl font-extrabold tracking-[-.04em] md:text-3xl">Send us a message</h2>

			<?php if ( 'sent' === $status ) : ?>
				<div role="status" class="mt-6 flex items-start gap-3 rounded-2xl bg-[#e8f3ec] p-5 text-sm font-semibold leading-6 text-[#1b473e]">
					<span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-[#1b473e] text-white"><?php approach_icon( 'check', 'size-3.5' ); ?></span>
					<span>Thank you! Your message was sent. We will reply to the email address you provided.</span>
				</div>
			<?php elseif ( isset( $errors[ $status ] ) ) : ?>
				<div role="alert" class="mt-6 rounded-2xl bg-[#fdecea] p-5 text-sm font-bold leading-6 text-[#a33b2d]"><?php echo esc_html( $errors[ $status ] ); ?></div>
			<?php endif; ?>

			<form method="post" data-ap-contact action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mt-7 grid gap-5 md:grid-cols-2">
				<input type="hidden" name="action" value="approach_contact">
				<input type="hidden" name="human" value="0">
				<div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

				<label class="block">
					<span class="ap-label">Full name</span>
					<input type="text" name="name" required maxlength="120" autocomplete="name" value="<?php echo esc_attr( $old['name'] ); ?>" class="ap-input">
				</label>
				<label class="block">
					<span class="ap-label">Email address</span>
					<input type="email" name="email" required maxlength="190" autocomplete="email" value="<?php echo esc_attr( $old['email'] ); ?>" class="ap-input">
				</label>
				<label class="block">
					<span class="ap-label">Phone (optional)</span>
					<input type="tel" name="phone" maxlength="60" autocomplete="tel" value="<?php echo esc_attr( $old['phone'] ); ?>" class="ap-input">
				</label>
				<label class="block">
					<span class="ap-label">What is this about?</span>
					<select name="topic" class="ap-input">
						<?php foreach ( $topics as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $old['topic'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="block md:col-span-2">
					<span class="ap-label">Your message</span>
					<textarea name="message" required rows="6" minlength="10" maxlength="5000" class="ap-input resize-y"><?php echo esc_textarea( $old['message'] ); ?></textarea>
				</label>
				<div class="md:col-span-2">
					<button type="submit" class="button-coral w-full justify-center py-4 text-base md:w-auto md:px-9">Send message <?php approach_icon( 'send', 'size-4' ); ?></button>
					<p class="mt-4 text-xs leading-5 text-[#81908e]">We use your details only to reply to your message.</p>
				</div>
			</form>
		</div>
	</section>
</main>
<?php get_footer(); ?>
