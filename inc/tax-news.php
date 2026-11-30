<?php
/**
 * Tax News: front-end pieces (menu link, cards, homepage section, footer block, assets).
 * The content itself (post type, admin, newsletter, IRS feed) comes from the "Approach Tax News" plugin.
 * Everything here quietly does nothing when that plugin is not active.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Is the Approach Tax News plugin active? */
function approach_news_enabled() {
	return defined( 'APPROACH_NEWS_VERSION' ) && function_exists( 'approach_news_cat' );
}

/** Is the visitor on Tax News (the list or an article)? Used for the menu's active state. */
function approach_news_is_section() {
	return approach_news_enabled() && ( is_post_type_archive( 'tax_news' ) || is_singular( 'tax_news' ) || is_tax( array( 'news_category', 'news_tag' ) ) );
}

/**
 * Add "Tax News" to the menu, between About and Resources, unless the menu already links to it.
 * Each item is [ title, url, flags ]; flags: badge (lime NEW), active (white + coral underline).
 */
function approach_news_menu_inject( $items ) {
	if ( ! approach_news_enabled() ) {
		return $items;
	}
	$flags = array( 'badge' => approach_news_badge_active(), 'active' => approach_news_is_section() );
	foreach ( $items as $i => $it ) {
		if ( isset( $it[1] ) && false !== strpos( (string) $it[1], '/tax-news' ) ) {
			$items[ $i ][2] = $flags;
			return $items;
		}
	}
	$entry  = array( __( 'Tax News', 'approach-tax' ), approach_news_archive_url(), $flags );
	$insert = count( $items ); // default: before the last item, or at the end
	foreach ( $items as $i => $it ) {
		if ( 0 === strcasecmp( trim( $it[0] ), 'About' ) ) {
			$insert = $i + 1;
			break;
		}
		if ( 0 === strcasecmp( trim( $it[0] ), 'Resources' ) ) {
			$insert = $i;
			break;
		}
	}
	array_splice( $items, $insert, 0, array( $entry ) );
	return $items;
}

/** Link markup attributes for a menu item (desktop and mobile share it). */
function approach_news_nav_extra( $item ) {
	$f = isset( $item[2] ) && is_array( $item[2] ) ? $item[2] : array();
	return array(
		'class' => ! empty( $f['active'] ) ? ' tn-nav-active' : '',
		'badge' => ! empty( $f['badge'] ) ? ' <span class="tn-nav-badge">' . esc_html__( 'NEW', 'approach-tax' ) . '</span>' : '',
		'aria'  => ! empty( $f['active'] ) ? ' aria-current="page"' : '',
	);
}

/* ------------------------------------------------------------------ cards */
function approach_news_badge_label( $cat ) {
	$labels = array(
		'irs'         => __( 'IRS News & Updates', 'approach-tax' ),
		'approachtax' => __( 'ApproachTax Article', 'approach-tax' ),
		'external'    => __( 'From Around the Web', 'approach-tax' ),
	);
	return isset( $labels[ $cat ] ) ? $labels[ $cat ] : '';
}

function approach_news_host( $url ) {
	$host = wp_parse_url( (string) $url, PHP_URL_HOST );
	return $host ? preg_replace( '/^www\./', '', $host ) : '';
}

/** "Nov 10, 2026 · IRS.gov" / "Nov 8, 2026 · 6 min read" / "Nov 7, 2026 · via AICPA" */
function approach_news_meta_line( $post, $with_read = true ) {
	$id   = $post->ID;
	$cat  = approach_news_cat( $id );
	$date = get_the_date( 'M j, Y', $post );
	if ( 'irs' === $cat ) {
		$src = approach_news_meta( $id, 'source_label' );
		$host = approach_news_host( approach_news_meta( $id, 'source_link' ) );
		$tail = ( $host && false !== stripos( $host, 'irs.gov' ) ) ? 'IRS.gov' : ( $host ? $host : $src );
		return $date . ( $tail ? ' · ' . $tail : '' );
	}
	if ( 'external' === $cat ) {
		$name = approach_news_meta( $id, 'source_name', approach_news_host( approach_news_meta( $id, 'original_url' ) ) );
		return $date . ( $name ? ' · ' . sprintf( /* translators: %s: source name */ __( 'via %s', 'approach-tax' ), $name ) : '' );
	}
	return $date . ( $with_read ? ' · ' . sprintf( /* translators: %d: minutes */ __( '%d min read', 'approach-tax' ), approach_news_read_minutes( $id ) ) : '' );
}

function approach_news_cta_label( $cat ) {
	if ( 'irs' === $cat ) {
		return __( 'Read update', 'approach-tax' ) . ' →';
	}
	if ( 'external' === $cat ) {
		return __( 'Read on source site', 'approach-tax' ) . ' ↗';
	}
	return __( 'Read article', 'approach-tax' ) . ' →';
}

/**
 * One news card.
 * $variant: 'home' (homepage section) | 'grid' (Tax News page) | 'mini' (Keep reading)
 */
function approach_news_card( $post, $variant = 'grid' ) {
	$id       = $post->ID;
	$cat      = approach_news_cat( $id );
	$url      = approach_news_card_url( $id );
	$external = ( 'external' === $cat && $url !== get_permalink( $id ) );
	$locked   = approach_news_flag( $id, 'students_only' ) && ! is_user_logged_in();
	$summary  = $locked ? '' : wp_trim_words( $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 26 );
	$cover    = get_the_post_thumbnail_url( $id, 'medium_large' );
	$attrs    = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
	$band     = $cover ? ' style="background-image:url(' . esc_url( $cover ) . ')"' : '';
	ob_start();
	?>
	<article class="tn-card tn-card--<?php echo esc_attr( $variant ); ?> tn-card--<?php echo esc_attr( $cat ); ?>">
		<?php if ( 'grid' === $variant ) : ?>
			<div class="tn-card__band<?php echo $cover ? ' tn-card__band--img' : ''; ?>"<?php echo $band; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
				<span class="tn-badge tn-badge--<?php echo esc_attr( $cat ); ?>"><?php echo esc_html( approach_news_badge_label( $cat ) ); ?></span>
			</div>
		<?php endif; ?>
		<div class="tn-card__body">
			<?php if ( 'grid' !== $variant ) : ?>
				<span class="tn-badge tn-badge--<?php echo esc_attr( $cat ); ?>"><?php echo esc_html( approach_news_badge_label( $cat ) ); ?></span>
			<?php endif; ?>
			<?php if ( 'mini' !== $variant ) : ?>
				<p class="tn-card__meta"><?php echo esc_html( approach_news_meta_line( $post ) ); ?><?php if ( approach_news_flag( $id, 'students_only' ) ) : ?> · <span class="tn-lock"><?php esc_html_e( 'Students only', 'approach-tax' ); ?></span><?php endif; ?></p>
			<?php endif; ?>
			<h3 class="tn-card__title"><a href="<?php echo esc_url( $url ); ?>"<?php echo $attrs; // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( get_the_title( $post ) ); ?></a></h3>
			<?php if ( $summary && 'mini' !== $variant ) : ?>
				<p class="tn-card__text"><?php echo esc_html( $summary ); ?></p>
			<?php endif; ?>
			<?php if ( 'mini' !== $variant ) : ?>
				<span class="tn-card__cta" aria-hidden="true"><?php echo esc_html( approach_news_cta_label( $cat ) ); ?></span>
			<?php endif; ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/* ------------------------------------------------------ homepage section */
/** "What's new in tax." section: goes right after Programs. Hidden until there is something to show. */
function approach_news_home_section() {
	if ( ! approach_news_enabled() ) {
		return;
	}
	$posts = approach_news_homepage_posts( 3 );
	if ( ! $posts ) {
		return;
	}
	?>
	<section id="tax-news" class="tn-home scroll-mt-24" aria-labelledby="tn-home-title">
		<div class="tn-home__inner">
			<div class="tn-home__head">
				<div>
					<p class="tn-kicker"><?php esc_html_e( 'Tax News', 'approach-tax' ); ?></p>
					<h2 id="tn-home-title" class="tn-h2"><?php esc_html_e( 'What’s new', 'approach-tax' ); ?> <span><?php esc_html_e( 'in tax.', 'approach-tax' ); ?></span></h2>
				</div>
				<a class="tn-btn tn-btn--outline" href="<?php echo esc_url( approach_news_archive_url() ); ?>"><?php esc_html_e( 'View all news', 'approach-tax' ); ?> →</a>
			</div>
			<div class="tn-home__grid">
				<?php foreach ( $posts as $p ) { echo approach_news_card( $p, 'home' ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	</section>
	<?php
}

/* ----------------------------------------------------------------- footer */
/** Footer: the "Tax News" link column and the "Weekly Tax News" sign-up (two grid cells). */
function approach_news_footer_columns() {
	if ( ! approach_news_enabled() ) {
		return;
	}
	$links = array(
		array( __( 'All news', 'approach-tax' ), approach_news_archive_url() ),
		array( __( 'IRS News & Updates', 'approach-tax' ), approach_news_archive_url( 'irs' ) ),
		array( __( 'ApproachTax Articles', 'approach-tax' ), approach_news_archive_url( 'approachtax' ) ),
		array( __( 'From Around the Web', 'approach-tax' ), approach_news_archive_url( 'external' ) ),
	);
	?>
	<div class="tn-ft__col tn-ft__col--new">
		<h2 class="tn-ft__title"><?php esc_html_e( 'Tax News', 'approach-tax' ); ?><?php if ( approach_news_badge_active() ) : ?> · <?php esc_html_e( 'New', 'approach-tax' ); ?><?php endif; ?></h2>
		<ul>
			<?php foreach ( $links as $l ) : ?>
				<li><a href="<?php echo esc_url( $l[1] ); ?>"><?php echo esc_html( $l[0] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="tn-ft__col tn-ft__col--form">
		<h2 class="tn-ft__title"><?php esc_html_e( 'Weekly Tax News', 'approach-tax' ); ?><?php if ( approach_news_badge_active() ) : ?> · <?php esc_html_e( 'New', 'approach-tax' ); ?><?php endif; ?></h2>
		<p class="tn-ft__note"><?php esc_html_e( 'IRS updates and new articles every Monday.', 'approach-tax' ); ?></p>
		<?php echo approach_news_subscribe_form( 'footer', 'tn-subscribe--stack' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	</div>
	<?php
}

/* ---------------------------------------------------------- article pieces */
/** Adds ids to <h2> headings and returns [ html, toc ] where toc is a list of [ id, text ]. */
function approach_news_prepare_content( $html ) {
	$toc  = array();
	$used = array();
	$html = preg_replace_callback( '/<h2([^>]*)>(.*?)<\/h2>/is', function ( $m ) use ( &$toc, &$used ) {
		$text = trim( wp_strip_all_tags( $m[2] ) );
		if ( '' === $text ) {
			return $m[0];
		}
		$id = sanitize_title( $text );
		$id = $id ? $id : 'section';
		$n  = 2;
		$base = $id;
		while ( isset( $used[ $id ] ) ) {
			$id = $base . '-' . $n++;
		}
		$used[ $id ] = true;
		$toc[]       = array( $id, $text );
		$attrs       = preg_replace( '/\sid="[^"]*"/i', '', $m[1] );
		return '<h2' . $attrs . ' id="' . esc_attr( $id ) . '">' . $m[2] . '</h2>';
	}, $html );
	return array( $html, $toc );
}

/** Three posts to keep reading: matching tags first, then the same category, then the newest. */
function approach_news_related( $post, $limit = 3 ) {
	$ids  = array( $post->ID );
	$out  = array();
	$tags = wp_get_post_terms( $post->ID, 'news_tag', array( 'fields' => 'ids' ) );
	$sets = array();
	if ( $tags && ! is_wp_error( $tags ) ) {
		$sets[] = array( 'tax_query' => array( array( 'taxonomy' => 'news_tag', 'field' => 'term_id', 'terms' => $tags ) ) );
	}
	$sets[] = array( 'tax_query' => approach_news_cat_tax_query( approach_news_cat( $post->ID ) ) );
	$sets[] = array();
	foreach ( $sets as $args ) {
		if ( count( $out ) >= $limit ) {
			break;
		}
		$q = approach_news_query( array_merge( $args, array( 'posts_per_page' => $limit - count( $out ), 'post__not_in' => $ids, 'no_found_rows' => true ) ) );
		foreach ( $q->posts as $p ) {
			$out[] = $p;
			$ids[] = $p->ID;
		}
	}
	return $out;
}

/** The course card data for the "Related program" box, or null. */
function approach_news_program( $post_id ) {
	$cid = (int) approach_news_meta( $post_id, 'program', 0 );
	if ( ! $cid || ! function_exists( 'approach_lms_cards' ) ) {
		return null;
	}
	foreach ( approach_lms_cards() as $c ) {
		if ( (int) $c['id'] === $cid ) {
			return $c;
		}
	}
	return null;
}

function approach_news_initials( $name ) {
	$parts = preg_split( '/\s+/', trim( wp_strip_all_tags( $name ) ) );
	$out   = '';
	foreach ( array_slice( array_filter( $parts ), 0, 2 ) as $p ) {
		$out .= function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( $p, 0, 1 ) ) : strtoupper( substr( $p, 0, 1 ) );
	}
	return $out ? $out : 'AT';
}

function approach_news_author( $post ) {
	$name = approach_news_meta( $post->ID, 'byline' );
	if ( ! $name ) {
		$u    = get_userdata( $post->post_author );
		$name = $u ? $u->display_name : 'Approach Tax';
	}
	return array( $name, approach_news_meta( $post->ID, 'byline_role', 'Approach Tax instructor' ) );
}

/* --------------------------------------------- list, load more and search */
function approach_news_is_filtered() {
	return ! empty( $_GET['ncat'] ) || ( isset( $_GET['tn'] ) && '' !== trim( (string) $_GET['tn'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
}

// The featured article has its own big spot, so the grid skips it on the unfiltered page.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! approach_news_enabled() || is_admin() || ! $q->is_main_query() || ! $q->is_post_type_archive( 'tax_news' ) ) {
		return;
	}
	if ( ! approach_news_is_filtered() ) {
		$fid = approach_news_featured_id();
		if ( $fid ) {
			$q->set( 'post__not_in', array( $fid ) );
		}
	}
}, 20 );

/** REST: more cards for the "Load more articles" button. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'approach/v1', '/news-cards', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $req ) {
			if ( ! approach_news_enabled() ) {
				return new WP_REST_Response( array( 'html' => '', 'more' => false, 'count' => 0 ), 200 );
			}
			$cat  = sanitize_key( (string) $req->get_param( 'ncat' ) );
			$term = sanitize_text_field( (string) $req->get_param( 'tn' ) );
			$args = array(
				'posts_per_page' => 9,
				'paged'          => max( 1, absint( $req->get_param( 'page' ) ) ),
				'tax_query'      => approach_news_cat_tax_query( $cat ),
			);
			if ( '' !== $term ) {
				$args['s'] = $term;
			}
			if ( ! $cat && '' === $term ) {
				$fid = approach_news_featured_id();
				if ( $fid ) {
					$args['post__not_in'] = array( $fid );
				}
			}
			$q    = approach_news_query( $args );
			$html = '';
			foreach ( $q->posts as $p ) {
				$html .= approach_news_card( $p, 'grid' );
			}
			return new WP_REST_Response( array( 'html' => $html, 'more' => $args['paged'] < (int) $q->max_num_pages, 'count' => count( $q->posts ) ), 200 );
		},
	) );
} );

/* ---------------------------------------------------------------- assets */
add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	if ( approach_is_dashboard_page() ) {
		if ( approach_news_enabled() && is_user_logged_in() ) {
			wp_enqueue_style( 'approach-news-dash', $uri . '/assets/css/tax-news-dashboard.css', array(), filemtime( $dir . '/assets/css/tax-news-dashboard.css' ) );
			wp_enqueue_script( 'approach-news-dash', $uri . '/assets/js/tax-news-dashboard.js', array(), filemtime( $dir . '/assets/js/tax-news-dashboard.js' ), true );
			wp_add_inline_script( 'approach-news-dash', 'window.ApproachNews = ' . wp_json_encode( array(
				'rest'  => esc_url_raw( rest_url( 'approach/v1/news/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			) ) . ';', 'before' );
		}
		return;
	}
	wp_enqueue_style( 'approach-news', $uri . '/assets/css/tax-news.css', array( 'approach-main' ), filemtime( $dir . '/assets/css/tax-news.css' ) );
	if ( ! approach_news_enabled() ) {
		return;
	}
	wp_enqueue_script( 'approach-news', $uri . '/assets/js/tax-news.js', array(), filemtime( $dir . '/assets/js/tax-news.js' ), true );
	wp_add_inline_script( 'approach-news', 'window.ApproachNews = ' . wp_json_encode( array(
		'rest'      => esc_url_raw( rest_url( 'approach/v1/' ) ),
		'nonce'     => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		'loggedIn'  => is_user_logged_in(),
		'postId'    => is_singular( 'tax_news' ) ? get_queried_object_id() : 0,
		'onNews'    => is_post_type_archive( 'tax_news' ) || is_singular( 'tax_news' ),
		'ncat'      => isset( $_GET['ncat'] ) ? sanitize_key( wp_unslash( $_GET['ncat'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'q'         => isset( $_GET['tn'] ) ? sanitize_text_field( wp_unslash( $_GET['tn'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
		'i18n'      => array(
			'showing' => __( 'Showing %d articles', 'approach-tax' ),
			'copied'  => __( 'Link copied', 'approach-tax' ),
			'error'   => __( 'Something went wrong. Please try again.', 'approach-tax' ),
			'loading' => __( 'Loading…', 'approach-tax' ),
		),
	) ) . ';', 'before' );
}, 20 );

// Students-only articles are not for search engines.
add_filter( 'wp_robots', function ( $robots ) {
	if ( approach_news_enabled() && is_singular( 'tax_news' ) && approach_news_flag( get_queried_object_id(), 'students_only' ) ) {
		$robots['noindex'] = true;
		$robots['nofollow'] = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
} );

// The signed-in student's visit to Tax News clears the dashboard "new" count (done by JS, so cached pages are fine).

// Category pages of the plugin (/tax-news/category/irs/) are the same list, filtered. Tag pages become a search.
add_action( 'template_redirect', function () {
	if ( ! approach_news_enabled() ) {
		return;
	}
	if ( is_tax( 'news_category' ) ) {
		wp_safe_redirect( approach_news_archive_url( get_queried_object()->slug ), 301 );
		exit;
	}
	if ( is_tax( 'news_tag' ) ) {
		wp_safe_redirect( add_query_arg( 'tn', get_queried_object()->name, approach_news_archive_url() ), 302 );
		exit;
	}
} );
