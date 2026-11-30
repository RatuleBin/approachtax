<?php
/**
 * Tax News page (/tax-news/): hero, search, filters, featured article, key IRS dates, latest updates, newsletter.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$cats      = approach_news_categories();
$active    = isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$active    = isset( $cats[ $active ] ) ? $active : '';
$term      = isset( $_GET['tn'] ) ? sanitize_text_field( wp_unslash( $_GET['tn'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$filtered  = $active || '' !== $term;
$nl        = isset( $_GET['nl'] ) ? sanitize_key( wp_unslash( $_GET['nl'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$chips     = array(
	''            => array( __( 'All news', 'approach-tax' ), __( 'All', 'approach-tax' ) ),
	'irs'         => array( __( 'IRS News & Updates', 'approach-tax' ), __( 'IRS Updates', 'approach-tax' ) ),
	'approachtax' => array( __( 'ApproachTax Articles', 'approach-tax' ), __( 'Our Articles', 'approach-tax' ) ),
	'external'    => array( __( 'From around the web', 'approach-tax' ), __( 'Web', 'approach-tax' ) ),
);
$fid       = ( ! $filtered && ! is_paged() ) ? approach_news_featured_id() : 0;
$featured  = $fid ? get_post( $fid ) : null;
$dates     = ( ! $filtered && ! is_paged() ) ? approach_news_key_dates() : array();
global $wp_query;
$shown     = (int) $wp_query->post_count;
?>
<main id="content" class="ap ap-main tn-page">
	<section class="tn-hero">
		<div class="tn-wrap">
			<span class="tn-pill"><i></i> <?php esc_html_e( 'TAX NEWS', 'approach-tax' ); ?></span>
			<div class="tn-hero__row">
				<div>
					<h1 class="tn-h1"><?php esc_html_e( 'Stay current.', 'approach-tax' ); ?><br><?php esc_html_e( 'Stay', 'approach-tax' ); ?> <span><?php esc_html_e( 'confident.', 'approach-tax' ); ?></span></h1>
					<p class="tn-lead"><?php esc_html_e( 'IRS updates, plain-English articles from our instructors, and the best tax reporting from around the web — all in one place.', 'approach-tax' ); ?></p>
				</div>
				<form class="tn-search" role="search" method="get" action="<?php echo esc_url( approach_news_archive_url() ); ?>">
					<label for="tn-q"><?php esc_html_e( 'Search Tax News', 'approach-tax' ); ?></label>
					<div class="tn-search__box">
						<input id="tn-q" type="search" name="tn" value="<?php echo esc_attr( $term ); ?>" placeholder="<?php esc_attr_e( 'e.g. PTIN, Form 1099, deadlines', 'approach-tax' ); ?>">
						<button type="submit"><?php esc_html_e( 'Search', 'approach-tax' ); ?></button>
					</div>
				</form>
			</div>
			<nav class="tn-chips" aria-label="<?php esc_attr_e( 'Tax News categories', 'approach-tax' ); ?>">
				<?php foreach ( $chips as $slug => $labels ) :
					$on = ( $slug === $active ) && '' === $term; ?>
					<a href="<?php echo esc_url( approach_news_archive_url( $slug ) ); ?>" class="tn-chip<?php echo $on ? ' is-on' : ''; ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>><span class="tn-long"><?php echo esc_html( $labels[0] ); ?></span><span class="tn-short"><?php echo esc_html( $labels[1] ); ?></span></a>
				<?php endforeach; ?>
			</nav>
			<?php if ( $nl ) :
				$msgs = array(
					'confirmed'    => __( 'You are subscribed. Look for the first Tax News email on Monday.', 'approach-tax' ),
					'unsubscribed' => __( 'You have been unsubscribed. We are sorry to see you go.', 'approach-tax' ),
					'invalid'      => __( 'That link is no longer valid.', 'approach-tax' ),
				); ?>
				<?php if ( isset( $msgs[ $nl ] ) ) : ?><p class="tn-notice" role="status"><?php echo esc_html( $msgs[ $nl ] ); ?></p><?php endif; ?>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $featured ) :
		$fcat = approach_news_cat( $featured->ID );
		$furl = approach_news_card_url( $featured->ID );
		$fext = ( 'external' === $fcat && $furl !== get_permalink( $featured->ID ) );
		$fimg = get_the_post_thumbnail_url( $featured->ID, 'large' );
		?>
		<section class="tn-top">
			<div class="tn-wrap tn-top__grid">
				<article class="tn-feat">
					<div class="tn-feat__art<?php echo $fimg ? ' tn-feat__art--img' : ''; ?>"<?php echo $fimg ? ' style="background-image:url(' . esc_url( $fimg ) . ')"' : ''; ?>>
						<?php if ( ! $fimg ) : ?><span class="tn-feat__c1"></span><span class="tn-feat__c2"></span><?php endif; ?>
						<em><?php esc_html_e( 'Featured', 'approach-tax' ); ?></em>
					</div>
					<div class="tn-feat__body">
						<p class="tn-feat__meta"><span class="tn-badge tn-badge--<?php echo esc_attr( $fcat ); ?>"><?php echo esc_html( approach_news_badge_label( $fcat ) ); ?></span> <?php echo esc_html( approach_news_meta_line( $featured ) ); ?></p>
						<h2 class="tn-feat__title"><a href="<?php echo esc_url( $furl ); ?>"<?php echo $fext ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( get_the_title( $featured ) ); ?></a></h2>
						<p class="tn-feat__text"><?php echo esc_html( wp_trim_words( $featured->post_excerpt ? $featured->post_excerpt : wp_strip_all_tags( strip_shortcodes( $featured->post_content ) ), 30 ) ); ?></p>
						<a class="tn-btn tn-btn--white" href="<?php echo esc_url( $furl ); ?>"<?php echo $fext ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( 'approachtax' === $fcat ? __( 'Read article', 'approach-tax' ) . ' →' : approach_news_cta_label( $fcat ) ); ?></a>
					</div>
				</article>

				<?php if ( $dates ) : ?>
					<aside class="tn-dates" aria-labelledby="tn-dates-title">
						<h2 id="tn-dates-title" class="tn-dates__title"><?php esc_html_e( 'Key IRS dates', 'approach-tax' ); ?></h2>
						<ul>
							<?php foreach ( array_slice( $dates, 0, 4 ) as $d ) :
								$ts = strtotime( $d['date'] . ' 12:00:00 UTC' ); ?>
								<li>
									<time datetime="<?php echo esc_attr( $d['date'] ); ?>" class="tn-dates__chip"><small><?php echo esc_html( strtoupper( gmdate( 'M', $ts ) ) ); ?></small><b><?php echo esc_html( gmdate( 'j', $ts ) ); ?></b></time>
									<span><?php echo esc_html( $d['label'] ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="tn-dates__note"><?php esc_html_e( 'Always confirm dates on IRS.gov.', 'approach-tax' ); ?></p>
					</aside>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<section class="tn-latest" aria-labelledby="tn-latest-title">
		<div class="tn-wrap">
			<div class="tn-latest__head">
				<h2 id="tn-latest-title" class="tn-h2">
					<?php
					if ( '' !== $term ) {
						printf( esc_html__( 'Results for “%s”', 'approach-tax' ), esc_html( $term ) );
					} elseif ( $active ) {
						echo esc_html( $cats[ $active ]['label'] );
					} else {
						esc_html_e( 'Latest', 'approach-tax' );
						echo ' <span>' . esc_html__( 'updates', 'approach-tax' ) . '</span>';
					}
					?>
				</h2>
				<p class="tn-count" data-tn-count aria-live="polite"><?php echo esc_html( sprintf( __( 'Showing %d articles', 'approach-tax' ), $shown ) ); ?></p>
			</div>

			<?php if ( have_posts() ) : ?>
				<div class="tn-grid" data-tn-grid>
					<?php while ( have_posts() ) : the_post(); echo approach_news_card( get_post(), 'grid' ); endwhile; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
				<?php if ( $wp_query->max_num_pages > 1 ) : ?>
					<div class="tn-more">
						<button type="button" class="tn-btn tn-btn--outline" data-tn-more data-page="2"><?php esc_html_e( 'Load more articles', 'approach-tax' ); ?></button>
					</div>
					<noscript><div class="tn-pager"><?php the_posts_pagination(); ?></div></noscript>
				<?php endif; ?>
			<?php else : ?>
				<div class="tn-empty">
					<p><?php echo '' !== $term ? esc_html__( 'No articles match your search yet. Try a different word, such as “PTIN” or “deadline”.', 'approach-tax' ) : esc_html__( 'Nothing here yet. Check back soon.', 'approach-tax' ); ?></p>
					<?php if ( $filtered ) : ?><a class="tn-btn tn-btn--outline" href="<?php echo esc_url( approach_news_archive_url() ); ?>"><?php esc_html_e( 'See all news', 'approach-tax' ); ?></a><?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="tn-band-cta">
		<div class="tn-wrap">
			<div class="tn-nl">
				<span class="tn-nl__c1"></span><span class="tn-nl__c2"></span>
				<h2 class="tn-nl__title"><?php esc_html_e( 'Never miss an IRS', 'approach-tax' ); ?> <span><?php esc_html_e( 'update.', 'approach-tax' ); ?></span></h2>
				<p><?php esc_html_e( 'Get the week’s tax news and new articles in your inbox every Monday. Free for everyone.', 'approach-tax' ); ?></p>
				<?php echo approach_news_subscribe_form( 'page', 'tn-subscribe--row' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	</section>
</main>
<?php get_footer(); ?>
