<?php
/**
 * Site footer.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

// Use an Elementor Pro footer template when one is published; otherwise the built-in footer.
if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'footer' ) ) :
	$email     = get_theme_mod( 'approach_email', 'approachtax@gmail.com' );
	$instagram = get_theme_mod( 'approach_instagram', '' );
	$facebook  = get_theme_mod( 'approach_facebook', '' );
	$youtube   = get_theme_mod( 'approach_youtube', '' );
	$terms     = get_theme_mod( 'approach_terms', '' );
	$privacy   = function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '';
	?>
<footer class="ap ap-footer tn-ft">
	<div class="tn-ft__inner">
		<div class="tn-ft__grid">
			<div class="tn-ft__brand">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><img src="<?php echo esc_url( approach_img( 'logo-white.png' ) ); ?>" alt="Approach"></a>
				<p><?php esc_html_e( 'Practical tax education for people ready to turn knowledge into opportunity.', 'approach-tax' ); ?></p>
				<div class="tn-ft__contact">
					<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
					<?php if ( approach_contact_phone() ) : ?><a href="<?php echo esc_url( approach_tel( approach_contact_phone() ) ); ?>"><?php echo esc_html( approach_contact_phone() ); ?></a><?php endif; ?>
				</div>
				<?php if ( $instagram || $facebook || $youtube ) : ?>
					<div class="tn-ft__social">
						<?php if ( $instagram ) : ?><a href="<?php echo esc_url( $instagram ); ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
						<?php if ( $facebook ) : ?><a href="<?php echo esc_url( $facebook ); ?>" target="_blank" rel="noopener">Facebook</a><?php endif; ?>
						<?php if ( $youtube ) : ?><a href="<?php echo esc_url( $youtube ); ?>" target="_blank" rel="noopener">YouTube</a><?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<div class="tn-ft__col">
				<h2 class="tn-ft__title"><?php esc_html_e( 'Programs', 'approach-tax' ); ?></h2>
				<ul>
					<?php $ft_courses = approach_plugin_courses(); ?>
					<?php if ( $ft_courses ) : foreach ( array_slice( $ft_courses, 0, 4 ) as $c ) : ?>
						<li><a href="<?php echo esc_url( home_url( '/#programs' ) ); ?>"><?php echo esc_html( $c['title'] ); ?></a></li>
					<?php endforeach; else : ?>
						<li><a href="<?php echo esc_url( home_url( '/#programs' ) ); ?>"><?php esc_html_e( 'All programs', 'approach-tax' ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>
			<div class="tn-ft__col">
				<h2 class="tn-ft__title"><?php esc_html_e( 'Company', 'approach-tax' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( home_url( '/#about' ) ); ?>"><?php esc_html_e( 'About', 'approach-tax' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/#why-us' ) ); ?>"><?php esc_html_e( 'Why us', 'approach-tax' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/#resources' ) ); ?>"><?php esc_html_e( 'Resources', 'approach-tax' ); ?></a></li>
					<li><a href="<?php echo esc_url( approach_contact_url() ); ?>"><?php esc_html_e( 'Contact', 'approach-tax' ); ?></a></li>
				</ul>
			</div>
			<?php approach_news_footer_columns(); ?>
		</div>
		<div class="tn-ft__bar">
			<p style="margin:0">© <?php echo esc_html( gmdate( 'Y' ) < 2027 ? '2027' : gmdate( 'Y' ) ); ?> Approach Tax. <?php esc_html_e( 'All rights reserved.', 'approach-tax' ); ?></p>
			<nav aria-label="<?php esc_attr_e( 'Legal', 'approach-tax' ); ?>">
				<?php if ( $privacy ) : ?><a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Privacy', 'approach-tax' ); ?></a><?php endif; ?>
				<a href="<?php echo esc_url( approach_refund_url() ); ?>"><?php esc_html_e( 'Refund Policy', 'approach-tax' ); ?></a>
				<?php if ( $terms ) : ?><a href="<?php echo esc_url( $terms ); ?>"><?php esc_html_e( 'Terms', 'approach-tax' ); ?></a><?php endif; ?>
			</nav>
		</div>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
