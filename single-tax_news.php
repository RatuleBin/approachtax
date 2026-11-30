<?php
/**
 * A Tax News article. Three layouts in one template:
 *  - ApproachTax article: cover, contents list, related program, newsletter box, keep reading
 *  - IRS update: quick summary box at the top and an "Official source" box at the bottom
 *  - From around the web: the admin's own note plus a big button to the original article
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<main id="content" class="ap ap-main tn-page tn-single">
<?php
while ( have_posts() ) :
	the_post();
	$post     = get_post();
	$id       = $post->ID;
	$cat      = approach_news_cat( $id );
	$cats     = approach_news_categories();
	$can_read = approach_news_can_read( $id );
	$title    = get_the_title();
	list( $author, $role ) = approach_news_author( $post );
	$source_link = approach_news_meta( $id, 'source_link' );
	$orig        = approach_news_meta( $id, 'original_url' );
	$src_name    = approach_news_meta( $id, 'source_name', approach_news_host( $orig ) );
	$modified    = get_the_modified_date( 'U' );
	$published   = get_the_date( 'U' );
	$updated     = ( $modified - $published ) > DAY_IN_SECONDS;
	$content_html = '';
	$toc          = array();
	if ( $can_read ) {
		list( $content_html, $toc ) = approach_news_prepare_content( apply_filters( 'the_content', get_the_content() ) );
	}
	$program = ( 'external' !== $cat && $can_read ) ? approach_news_program( $id ) : null;
	$cover   = get_the_post_thumbnail_url( $id, 'large' );
	$share   = rawurlencode( get_permalink() );
	$share_t = rawurlencode( $title );
	?>
	<div class="tn-wrap tn-single__wrap">
		<nav class="tn-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'approach-tax' ); ?>">
			<a href="<?php echo esc_url( approach_news_archive_url() ); ?>"><?php esc_html_e( 'Tax News', 'approach-tax' ); ?></a> /
			<a href="<?php echo esc_url( approach_news_archive_url( $cat ) ); ?>"><?php echo esc_html( $cats[ $cat ]['label'] ); ?></a>
		</nav>

		<div class="tn-single__grid<?php echo ( 'approachtax' === $cat && $can_read ) ? ' has-aside' : ''; ?>">
			<article class="tn-article tn-article--<?php echo esc_attr( $cat ); ?>">
				<span class="tn-badge tn-badge--<?php echo esc_attr( $cat ); ?>"><?php echo esc_html( approach_news_badge_label( $cat ) ); ?></span>
				<h1 class="tn-article__title"><?php echo esc_html( $title ); ?></h1>

				<?php if ( 'approachtax' === $cat ) : ?>
					<div class="tn-byline">
						<span class="tn-avatar" aria-hidden="true"><?php echo esc_html( approach_news_initials( $author ) ); ?></span>
						<p><strong><?php echo esc_html( $author . ', ' . $role ); ?></strong><br>
						<?php echo esc_html( get_the_date( 'M j, Y' ) . ' · ' . sprintf( __( '%d min read', 'approach-tax' ), approach_news_read_minutes( $id ) ) ); ?>
						<?php if ( $updated ) { echo esc_html( ' · ' . sprintf( __( 'Updated %s', 'approach-tax' ), get_the_modified_date( 'M j, Y' ) ) ); } ?></p>
					</div>
				<?php elseif ( 'external' === $cat ) : ?>
					<p class="tn-article__meta"><?php echo esc_html( sprintf( __( 'Shared %s', 'approach-tax' ), get_the_date( 'M j, Y' ) ) ); ?><?php if ( $src_name ) { echo esc_html( ' · ' . sprintf( __( 'Originally published by %s', 'approach-tax' ), $src_name ) ); } ?></p>
				<?php else : ?>
					<p class="tn-article__meta"><?php echo esc_html( get_the_date( 'M j, Y' ) . ' · ' . sprintf( __( '%d min read', 'approach-tax' ), approach_news_read_minutes( $id ) ) ); ?><?php if ( $updated ) { echo esc_html( ' · ' . sprintf( __( 'Updated %s', 'approach-tax' ), get_the_modified_date( 'M j, Y' ) ) ); } ?></p>
				<?php endif; ?>

				<?php if ( ! $can_read ) : ?>
					<?php if ( $post->post_excerpt ) : ?><p class="tn-lead"><?php echo esc_html( $post->post_excerpt ); ?></p><?php endif; ?>
					<div class="tn-gate">
						<p class="tn-gate__label"><?php esc_html_e( 'Students only', 'approach-tax' ); ?></p>
						<h2><?php esc_html_e( 'This article is for Approach Tax students.', 'approach-tax' ); ?></h2>
						<p><?php esc_html_e( 'Sign in to read it. Sign in is available to students who have purchased a course or were enrolled by the Approach Tax team.', 'approach-tax' ); ?></p>
						<a class="tn-btn tn-btn--coral" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Sign in', 'approach-tax' ); ?> →</a>
					</div>
				<?php else : ?>

					<?php if ( 'irs' === $cat ) :
						$rows = array(
							__( 'What changed', 'approach-tax' )   => approach_news_meta( $id, 'sum_changed' ),
							__( 'Who it affects', 'approach-tax' ) => approach_news_meta( $id, 'sum_affects' ),
							__( 'Deadline', 'approach-tax' )       => approach_news_meta( $id, 'sum_deadline' ),
						);
						$rows = array_filter( $rows );
						if ( $rows ) : ?>
							<div class="tn-summary">
								<p class="tn-summary__label"><?php echo esc_html( implode( ' · ', array_keys( $rows ) ) ); ?></p>
								<ul>
									<?php foreach ( $rows as $label => $text ) : ?>
										<li><b><?php echo esc_html( $label ); ?>:</b> <?php echo esc_html( $text ); ?></li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endif;
					endif; ?>

					<?php if ( 'approachtax' === $cat ) : ?>
						<div class="tn-cover"<?php echo $cover ? ' style="background-image:url(' . esc_url( $cover ) . ')"' : ''; ?>>
							<?php if ( ! $cover ) : ?><span class="tn-cover__c1"></span><span class="tn-cover__c2"></span><?php endif; ?>
						</div>
					<?php elseif ( $cover ) : ?>
						<div class="tn-cover tn-cover--short" style="background-image:url(<?php echo esc_url( $cover ); ?>)"></div>
					<?php endif; ?>

					<?php if ( 'external' === $cat ) : ?>
						<div class="tn-why">
							<p class="tn-why__label"><?php esc_html_e( 'Why we recommend it', 'approach-tax' ); ?></p>
							<div class="ap-prose tn-prose"><?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
						</div>
						<?php if ( $orig ) : ?>
							<p><a class="tn-btn tn-btn--coral tn-btn--xl" href="<?php echo esc_url( $orig ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $src_name ? sprintf( __( 'Read the full article on %s', 'approach-tax' ), $src_name ) : __( 'Read the full article', 'approach-tax' ) ); ?> ↗</a></p>
							<p class="tn-fine"><?php esc_html_e( 'Opens in a new tab. External content is provided by its publisher; Approach Tax is not responsible for its accuracy.', 'approach-tax' ); ?></p>
						<?php endif; ?>
						<div class="tn-learn">
							<p><?php esc_html_e( 'Want to learn this properly?', 'approach-tax' ); ?></p>
							<a class="tn-btn tn-btn--lime" href="<?php echo esc_url( home_url( '/#programs' ) ); ?>"><?php esc_html_e( 'See programs', 'approach-tax' ); ?> →</a>
						</div>
					<?php else : ?>
						<div class="ap-prose tn-prose"><?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>

						<?php if ( 'irs' === $cat && $source_link ) :
							$host = approach_news_host( $source_link );
							$btn  = false !== stripos( $host, 'irs.gov' ) ? __( 'View on IRS.gov', 'approach-tax' ) : sprintf( __( 'View on %s', 'approach-tax' ), $host );
							?>
							<div class="tn-official">
								<div><p class="tn-official__label"><?php esc_html_e( 'Official source', 'approach-tax' ); ?></p>
								<p class="tn-official__name"><?php echo esc_html( approach_news_meta( $id, 'source_label', $host ) ); ?></p></div>
								<a class="tn-btn tn-btn--navy" href="<?php echo esc_url( $source_link ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $btn ); ?> ↗</a>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<div class="tn-share">
						<b><?php esc_html_e( 'Share', 'approach-tax' ); ?></b>
						<a class="tn-chip" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . $share ); ?>">Facebook</a>
						<a class="tn-chip" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $share ); ?>">LinkedIn</a>
						<a class="tn-chip" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url( 'https://wa.me/?text=' . $share_t . '%20' . $share ); ?>">WhatsApp</a>
						<button type="button" class="tn-chip" data-tn-copy="<?php echo esc_attr( get_permalink() ); ?>"><?php esc_html_e( 'Copy link', 'approach-tax' ); ?></button>
					</div>
				<?php endif; ?>
			</article>

			<?php if ( 'approachtax' === $cat && $can_read ) : ?>
				<aside class="tn-aside">
					<?php if ( count( $toc ) > 1 ) : ?>
						<nav class="tn-box tn-toc" aria-labelledby="tn-toc-title">
							<p id="tn-toc-title" class="tn-box__label"><?php esc_html_e( 'In this article', 'approach-tax' ); ?></p>
							<ol>
								<?php foreach ( $toc as $t ) : ?><li><a href="#<?php echo esc_attr( $t[0] ); ?>"><?php echo esc_html( $t[1] ); ?></a></li><?php endforeach; ?>
							</ol>
						</nav>
					<?php endif; ?>

					<?php if ( $program ) : ?>
						<div class="tn-program">
							<p class="tn-program__label"><?php esc_html_e( 'Related program', 'approach-tax' ); ?></p>
							<h3><?php echo esc_html( $program['title'] ); ?></h3>
							<?php if ( ! empty( $program['lessons'] ) ) : ?><p class="tn-program__meta"><?php echo esc_html( $program['lessons'] ); ?></p><?php endif; ?>
							<div class="tn-program__foot">
								<?php if ( ! empty( $program['price'] ) ) : ?><b><?php echo esc_html( $program['price'] ); ?></b><?php endif; ?>
								<?php if ( ! empty( $program['owned'] ) ) : ?>
									<a class="tn-btn tn-btn--coral" href="<?php echo esc_url( $program['dashboard'] ); ?>"><?php esc_html_e( 'Open course', 'approach-tax' ); ?> →</a>
								<?php elseif ( ! empty( $program['open'] ) ) : ?>
									<button type="button" class="tn-btn tn-btn--coral" data-approach-enroll="<?php echo (int) $program['id']; ?>" data-approach-title="<?php echo esc_attr( $program['title'] ); ?>"><?php esc_html_e( 'Enroll now', 'approach-tax' ); ?> →</button>
								<?php else : ?>
									<a class="tn-btn tn-btn--coral" href="<?php echo esc_url( home_url( '/#programs' ) ); ?>"><?php esc_html_e( 'See programs', 'approach-tax' ); ?> →</a>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>

					<div class="tn-box tn-box--form">
						<p class="tn-box__title"><?php esc_html_e( 'Get Tax News weekly', 'approach-tax' ); ?></p>
						<?php echo approach_news_subscribe_form( 'article', 'tn-subscribe--stack tn-subscribe--light' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
				</aside>
			<?php endif; ?>
		</div>

		<?php $related = approach_news_related( $post ); if ( $related ) : ?>
			<section class="tn-keep" aria-labelledby="tn-keep-title">
				<h2 id="tn-keep-title" class="tn-h2"><?php esc_html_e( 'Keep', 'approach-tax' ); ?> <span><?php esc_html_e( 'reading', 'approach-tax' ); ?></span></h2>
				<div class="tn-keep__grid">
					<?php foreach ( $related as $r ) { echo approach_news_card( $r, 'mini' ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</section>
		<?php endif; ?>
	</div>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>
