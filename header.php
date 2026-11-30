<?php
/**
 * Site header.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'ap-body' ); ?>>
<?php wp_body_open(); ?>
<?php
// Use an Elementor Pro header template when one is published; otherwise the built-in header.
if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'header' ) ) :
	$menu       = approach_menu_items();
	$cart_count = approach_cart_count();
	$logged_in  = is_user_logged_in();
	$dash_url   = approach_dashboard_url();
	$programs   = home_url( '/#programs' );
	?>
<header class="ap ap-header sticky inset-x-0 top-0 z-50 border-b border-white/10 bg-[#050D36]/95 text-white backdrop-blur-xl">
	<div class="mx-auto flex h-24 max-w-[1440px] items-center justify-between px-5 md:px-8 lg:px-14">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="flex items-center" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php $logo = has_custom_logo() ? wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' ) : false; ?>
			<?php if ( $logo ) : ?>
				<img src="<?php echo esc_url( $logo[0] ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="h-[76px] w-[108px] object-contain">
			<?php else : ?>
				<img src="<?php echo esc_url( approach_img( 'logo-white.png' ) ); ?>" alt="Approach" class="h-[76px] w-[108px] object-contain">
			<?php endif; ?>
		</a>

		<nav class="hidden items-center gap-8 lg:flex" aria-label="<?php esc_attr_e( 'Main navigation', 'approach-tax' ); ?>">
			<?php foreach ( $menu as $item ) : $x = approach_news_nav_extra( $item ); ?>
				<a href="<?php echo esc_url( $item[1] ); ?>" class="text-sm font-semibold text-white/75 transition hover:text-[#FF6652]<?php echo esc_attr( $x['class'] ); ?>"<?php echo $x['aria']; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item[0] ); ?><?php echo $x['badge']; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="hidden items-center gap-2 lg:flex">
			<button type="button" data-ap-panel="account" class="inline-flex items-center gap-2 rounded-full px-4 py-3 text-sm font-bold transition hover:bg-white/10" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open student login', 'approach-tax' ); ?>">
				<?php approach_icon( 'user', 'size-4' ); ?> <?php echo $logged_in ? esc_html__( 'My account', 'approach-tax' ) : esc_html__( 'Student login', 'approach-tax' ); ?>
			</button>
			<?php if ( approach_has_woocommerce() ) : ?>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="relative grid size-11 place-items-center rounded-full border border-white/20 transition hover:border-white/45 hover:bg-white/10" aria-label="<?php esc_attr_e( 'Shopping cart', 'approach-tax' ); ?>">
					<?php approach_icon( 'cart' ); ?>
					<span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-[#FF6652] text-[9px] font-extrabold text-[#050D36]"><?php echo (int) $cart_count; ?></span>
				</a>
			<?php else : ?>
				<button type="button" data-ap-panel="cart" class="relative grid size-11 place-items-center rounded-full border border-white/20 transition hover:border-white/45 hover:bg-white/10" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open shopping cart', 'approach-tax' ); ?>">
					<?php approach_icon( 'cart' ); ?>
					<span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-[#FF6652] text-[9px] font-extrabold text-[#050D36]">0</span>
				</button>
			<?php endif; ?>
			<a href="<?php echo esc_url( $programs ); ?>" class="button-coral"><?php esc_html_e( 'Explore programs', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
		</div>

		<button type="button" data-ap-menu class="grid size-11 place-items-center rounded-xl border border-white/20 lg:hidden" aria-expanded="false" aria-controls="ap-mobile-nav" aria-label="<?php esc_attr_e( 'Toggle navigation', 'approach-tax' ); ?>">
			<span data-ap-menu-open><?php approach_icon( 'menu' ); ?></span>
			<span data-ap-menu-close class="hidden"><?php approach_icon( 'x' ); ?></span>
		</button>
	</div>

	<nav id="ap-mobile-nav" class="hidden border-t border-white/10 bg-[#050D36] px-5 py-5 text-white lg:hidden" aria-label="<?php esc_attr_e( 'Mobile navigation', 'approach-tax' ); ?>">
		<?php foreach ( $menu as $item ) : $x = approach_news_nav_extra( $item ); ?>
			<a href="<?php echo esc_url( $item[1] ); ?>" class="block border-b border-white/10 py-4 font-bold<?php echo $x['class'] ? ' text-white' : ''; ?>"<?php echo $x['aria']; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $item[0] ); ?><?php echo $x['badge']; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endforeach; ?>
		<div class="mt-4 grid grid-cols-2 gap-3">
			<button type="button" data-ap-panel="account" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/20 px-4 py-3 text-sm font-bold">
				<?php approach_icon( 'user', 'size-4' ); ?> <?php echo $logged_in ? esc_html__( 'My account', 'approach-tax' ) : esc_html__( 'Student login', 'approach-tax' ); ?>
			</button>
			<?php if ( approach_has_woocommerce() ) : ?>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="relative inline-flex items-center justify-center gap-2 rounded-full border border-white/20 px-4 py-3 text-sm font-bold">
					<?php approach_icon( 'cart', 'size-4' ); ?> <?php esc_html_e( 'Cart', 'approach-tax' ); ?>
					<span class="grid size-5 place-items-center rounded-full bg-[#FF6652] text-[9px] font-extrabold text-[#050D36]"><?php echo (int) $cart_count; ?></span>
				</a>
			<?php else : ?>
				<button type="button" data-ap-panel="cart" class="relative inline-flex items-center justify-center gap-2 rounded-full border border-white/20 px-4 py-3 text-sm font-bold">
					<?php approach_icon( 'cart', 'size-4' ); ?> <?php esc_html_e( 'Cart', 'approach-tax' ); ?>
					<span class="grid size-5 place-items-center rounded-full bg-[#FF6652] text-[9px] font-extrabold text-[#050D36]">0</span>
				</button>
			<?php endif; ?>
		</div>
		<a href="<?php echo esc_url( $programs ); ?>" class="button-coral mt-5 w-full justify-center"><?php esc_html_e( 'Explore programs', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
	</nav>

	<!-- Dropdown panels (student login / empty cart) -->
	<button type="button" data-ap-overlay aria-label="<?php esc_attr_e( 'Close header panel', 'approach-tax' ); ?>" class="fixed inset-0 top-24 z-40 hidden cursor-default bg-[#050D36]/15 backdrop-blur-[2px]"></button>

	<div data-ap-panel-body="account" class="absolute right-5 top-[calc(100%+0.75rem)] z-50 hidden w-[calc(100%-2.5rem)] max-w-sm overflow-hidden rounded-3xl border border-[#050D36]/10 bg-white text-[#050D36] shadow-[0_24px_70px_rgba(5,13,54,.22)] md:right-8 lg:right-14">
		<div class="p-6">
			<span class="grid size-11 place-items-center rounded-2xl bg-[#e8eee7] text-[#1b473e]"><?php approach_icon( 'user' ); ?></span>
			<p class="mt-5 text-xl font-extrabold tracking-[-.03em]"><?php esc_html_e( 'Student access', 'approach-tax' ); ?></p>
			<?php if ( $logged_in ) : ?>
				<p class="mt-2 text-sm leading-6 text-[#617572]"><?php esc_html_e( 'You are signed in. Continue learning where you left off.', 'approach-tax' ); ?></p>
				<a href="<?php echo esc_url( $dash_url ); ?>" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#FF6652] px-5 py-3.5 text-sm font-extrabold text-[#050D36] transition hover:bg-[#050D36] hover:text-white"><?php esc_html_e( 'Open my dashboard', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
				<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="mt-3 block text-center text-xs font-semibold text-[#81908e] hover:text-[#050D36]"><?php esc_html_e( 'Sign out', 'approach-tax' ); ?></a>
			<?php else : ?>
				<p class="mt-2 text-sm leading-6 text-[#617572]"><?php esc_html_e( 'Sign in is available only to students who have purchased a course or were enrolled by the Approach Tax team.', 'approach-tax' ); ?></p>
				<a href="<?php echo esc_url( wp_login_url( $dash_url ) ); ?>" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#FF6652] px-5 py-3.5 text-sm font-extrabold text-[#050D36] transition hover:bg-[#050D36] hover:text-white"><?php esc_html_e( 'Sign in', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
				<p class="mt-3 text-center text-xs font-semibold text-[#81908e]"><?php esc_html_e( 'New accounts are created after purchase—there is no public registration.', 'approach-tax' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<div data-ap-panel-body="cart" class="absolute right-5 top-[calc(100%+0.75rem)] z-50 hidden w-[calc(100%-2.5rem)] max-w-sm overflow-hidden rounded-3xl border border-[#050D36]/10 bg-white text-[#050D36] shadow-[0_24px_70px_rgba(5,13,54,.22)] md:right-8 lg:right-14">
		<div class="p-6">
			<span class="grid size-11 place-items-center rounded-2xl bg-[#ffe5e1] text-[#050D36]"><?php approach_icon( 'cart' ); ?></span>
			<p class="mt-5 text-xl font-extrabold tracking-[-.03em]"><?php esc_html_e( 'Your cart is empty', 'approach-tax' ); ?></p>
			<p class="mt-2 text-sm leading-6 text-[#617572]"><?php esc_html_e( 'Explore a program and choose the course that fits your next goal.', 'approach-tax' ); ?></p>
			<a href="<?php echo esc_url( $programs ); ?>" data-ap-close class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-[#FF6652] px-5 py-3.5 text-sm font-extrabold text-[#050D36] transition hover:bg-[#050D36] hover:text-white"><?php esc_html_e( 'Browse programs', 'approach-tax' ); ?> <?php approach_icon( 'arrow', 'size-4' ); ?></a>
		</div>
	</div>
</header>
<?php endif; ?>
