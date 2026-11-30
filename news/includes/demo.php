<?php
/**
 * Demo content: sample posts with cover images, so the pages can be seen filled in.
 * Tax News > Demo content. Everything it adds is marked and can be removed in one click.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=tax_news', __( 'Demo content', 'approach-news' ), __( 'Demo content', 'approach-news' ), 'manage_options', 'approach-news-demo', 'approach_news_page_demo' );
}, 30 );

/** The sample posts. 'days' = how many days ago they were published. */
function approach_news_demo_items() {
	$demo_note = '<p><em>Demo post: replace this with a real IRS update, or delete it (Tax News &gt; Demo content &gt; Remove).</em></p>';
	return array(
		array(
			'img' => 'first-filing-season', 'cat' => 'approachtax', 'days' => 2, 'featured' => 1, 'home' => 1,
			'title' => 'Your first filing season as a preparer: a week-by-week checklist',
			'summary' => 'From renewing your PTIN to setting up client intake, here is what to get done before January.',
			'tags' => 'PTIN, filing season, beginners',
			'body' => '<p>Your first filing season goes much better when the boring setup work is finished before the first client walks in. Use this checklist and work through it one week at a time.</p>
<h2>Week 1: Renew your PTIN</h2>
<p>Every paid preparer needs a current PTIN before preparing returns. Start here so nothing blocks you in January. Renewal is done online through your IRS account, and it is much easier when you do it before the rush.</p>
[takeaway]No valid PTIN, no paid returns. Renew first, then move on to everything else.[/takeaway]
<h2>Week 2: Set up client intake</h2>
<p>Decide how clients will send you their documents and information. A simple intake form, a secure upload method and a checklist of what you need (IDs, income documents, last year&rsquo;s return) will save hours of back and forth.</p>
<h2>Week 3: Choose your software</h2>
<p>Pick tax software you can learn well and that fits your client mix. Take advantage of any free trial, and check how it handles e-filing, client signatures and storing returns safely.</p>
<h2>Week 4: Practice returns</h2>
<p>Prepare a handful of practice returns, from a simple W-2 return to one with a dependent and a small business. Every error you find now is one you will not make for a paying client.</p>
<p>Keep this list handy and tick it off as you go. By the time filing season opens you will already feel like a professional.</p>',
		),
		array(
			'img' => 'filing-season-start', 'cat' => 'irs', 'days' => 4, 'home' => 1,
			'title' => 'Filing season start date announced: what it means for your clients',
			'summary' => 'When the IRS begins accepting returns, and how to plan your intake calendar around it.',
			'source_link' => 'https://www.irs.gov/newsroom', 'source_label' => 'IRS.gov announcement',
			'sum_changed' => 'The IRS has set the date it starts accepting 2026 returns.', 'sum_affects' => 'Every preparer and every individual filer.', 'sum_deadline' => 'Check the date on IRS.gov and plan intake around it.',
			'body' => $demo_note . '<p>Each year the IRS announces when it will start accepting and processing individual returns. Until that date, you can still collect documents, prepare returns and get clients ready, but nothing can be accepted for processing.</p>
<h2>What it means for you</h2>
<p>Use the weeks before the opening date to book client appointments, send document checklists and finish returns that only need the final e-file step. Clients who file early with all their paperwork ready are the easiest to serve.</p>
[takeaway]Prepare everything you can before the opening date, so you can transmit the same day it opens.[/takeaway]',
		),
		array(
			'img' => 'efile-rejections', 'cat' => 'external', 'days' => 6, 'home' => 1,
			'title' => 'How e-file rejections happen, and how to fix the common ones',
			'summary' => 'A practical guide our team recommends for new preparers.',
			'source_name' => 'Example Tax Publisher', 'original_url' => 'https://example.com/e-file-rejections',
			'body' => '<p>New preparers often panic at their first rejected return. This article walks through the usual causes (mismatched names, Social Security numbers and prior-year details) and shows how to fix each one in minutes. It is a good one to bookmark before you e-file your first return.</p><p><em>Demo post: replace the source name and link with a real article, or delete it.</em></p>',
		),
		array(
			'img' => 'dependents-qualifying-relatives', 'cat' => 'approachtax', 'days' => 8,
			'title' => 'Dependents vs. qualifying relatives: the tests, explained simply',
			'summary' => 'A plain-English walkthrough with examples you will see in your first returns.',
			'tags' => 'dependents, credits, beginners',
			'body' => '<p>Claiming a dependent sounds simple until you meet a real family. The rules split people into two groups: a <strong>qualifying child</strong> and a <strong>qualifying relative</strong>. Each group has its own tests, and a person has to pass every test in one group.</p>
<h2>The qualifying child tests</h2>
<p>Think of five questions: Is the person related to the taxpayer in a covered way? Are they under the age limit (or a full-time student, or permanently disabled)? Did they live with the taxpayer for more than half the year? Did they provide no more than half of their own support? Are they not filing a joint return, except to claim a refund?</p>
[takeaway]If the answer to any test is &ldquo;no&rdquo;, the person is not a qualifying child. Move on to the qualifying relative tests.[/takeaway]
<h2>The qualifying relative tests</h2>
<p>A qualifying relative does not need to be young or live in the home in every case, but the taxpayer must provide more than half of their support, and the person&rsquo;s own income must stay under the yearly gross income limit. Always check the current limit in the IRS instructions, because it changes.</p>
<h2>Why it matters</h2>
<p>Dependents affect filing status, credits and deductions, so a mistake here can change the whole return. When you are unsure, ask the client the questions in order and write down their answers in the file.</p>',
		),
		array(
			'img' => 'ptin-renewal', 'cat' => 'irs', 'days' => 10,
			'title' => 'PTIN renewal is open: steps to renew before January',
			'summary' => 'Every paid preparer needs a current PTIN. Here is how to renew it.',
			'source_link' => 'https://www.irs.gov/tax-professionals', 'source_label' => 'IRS.gov announcement',
			'sum_changed' => 'PTIN renewal for the new year is open.', 'sum_affects' => 'Anyone who prepares federal returns for pay.', 'sum_deadline' => 'Renew before the new filing season starts.',
			'body' => $demo_note . '<p>Preparer Tax Identification Numbers have to be renewed every year. Renewing early means you can start preparing returns the moment the season opens.</p>
<h2>How to renew</h2>
<p>Sign in to your online PTIN account, review your information, answer the renewal questions and submit. Keep the confirmation for your records.</p>',
		),
		array(
			'img' => 'new-forms-2026', 'cat' => 'irs', 'days' => 13,
			'title' => 'New and updated forms for the 2026 tax year',
			'summary' => 'A roundup of the drafts and final forms the IRS has released so far.',
			'source_link' => 'https://www.irs.gov/forms-instructions', 'source_label' => 'IRS forms and instructions',
			'sum_changed' => 'Several 2026 forms and instructions have been released or updated.', 'sum_affects' => 'Preparers and software users.', 'sum_deadline' => '',
			'body' => $demo_note . '<p>Before you prepare 2026 returns, check the IRS forms page for the final versions of the forms you use most. Drafts can change, so rely on final forms and instructions for client work.</p>',
		),
		array(
			'img' => 'schedule-c-business-expenses', 'cat' => 'approachtax', 'days' => 16,
			'title' => 'Schedule C basics: what counts as a business expense',
			'summary' => 'The ordinary-and-necessary rule, common deductions and the records to keep.',
			'tags' => 'Schedule C, self-employed, deductions',
			'body' => '<p>Schedule C is where self-employed clients report their business income and expenses. Most mistakes come from one question: does this cost really belong to the business?</p>
<h2>The ordinary-and-necessary rule</h2>
<p>An expense should be common in the client&rsquo;s kind of business and helpful for running it. A photographer&rsquo;s camera passes easily. A family vacation does not.</p>
[takeaway]Business and personal costs must stay separate. When a cost is mixed, only the business part can be deducted.[/takeaway]
<h2>Common deductions</h2>
<p>Supplies, software, advertising, professional fees, business insurance and a reasonable share of vehicle or home costs are all common. Each one has its own rules, so confirm the details before you claim them.</p>
<h2>Records to keep</h2>
<p>Receipts, invoices, bank statements and a mileage log are your proof. Teach clients to save them all year, not in April.</p>',
		),
		array(
			'img' => 'credit-services', 'cat' => 'external', 'days' => 18,
			'title' => 'Why tax pros are adding credit services to their practice',
			'summary' => 'Selected reading for students of the Credit System program.',
			'source_name' => 'Example Finance Journal', 'original_url' => 'https://example.com/tax-pros-credit-services',
			'body' => '<p>Many preparers already know their clients&rsquo; finances better than anyone. This piece looks at why more of them are offering credit-related services as a second income stream, which fits well with what you learn in our Credit System program.</p><p><em>Demo post: replace the source name and link with a real article, or delete it.</em></p>',
		),
		array(
			'img' => 'afsp-explained', 'cat' => 'approachtax', 'days' => 21,
			'title' => 'AFSP explained: is the Annual Filing Season Program right for you?',
			'summary' => 'What the Record of Completion gets you, and who should take it.',
			'tags' => 'AFSP, credentials, continuing education',
			'body' => '<p>The Annual Filing Season Program (AFSP) is a voluntary IRS program for return preparers who are not attorneys, CPAs or enrolled agents. Finishing it earns you a Record of Completion for the year.</p>
<h2>What you need to do</h2>
<p>You complete a set amount of continuing education each year, including a federal tax refresher and ethics, you hold a current PTIN, and you agree to follow the practice rules. The exact hours and exemptions can change, so always confirm them on IRS.gov.</p>
[takeaway]AFSP is optional, but it can give you limited representation rights and a listing in the IRS directory of preparers.[/takeaway]
<h2>Who should take it</h2>
<p>If you prepare returns regularly and want to show clients that you invest in your skills, it is worth a look. It is a good first step before considering a higher credential.</p>',
		),
		array(
			'img' => 'scam-alert', 'cat' => 'irs', 'days' => 24,
			'title' => 'Scam alert: phishing emails pretending to be the IRS',
			'summary' => 'Warning signs to share with your clients this season.',
			'source_link' => 'https://www.irs.gov/newsroom', 'source_label' => 'IRS.gov announcement',
			'sum_changed' => 'Phishing attempts that copy IRS messages are on the rise.', 'sum_affects' => 'Taxpayers and preparers.', 'sum_deadline' => '',
			'body' => $demo_note . '<p>The IRS does not start contact with taxpayers by email to ask for personal or financial details. Messages that demand quick action, threaten arrest or contain odd links should be treated as scams.</p>
<h2>What to tell your clients</h2>
<p>Do not click links or open attachments in these emails. Go to IRS.gov directly, and forward suspicious messages to phishing@irs.gov.</p>
[takeaway]When in doubt, do not click. Type the website address yourself.[/takeaway]',
		),
		array(
			'img' => 'intake-questions', 'cat' => 'external', 'days' => 27,
			'title' => 'Five client intake questions every new preparer should ask',
			'summary' => 'A short reading list item for your first meetings with clients.',
			'source_name' => 'Example Preparer Blog', 'original_url' => 'https://example.com/client-intake-questions',
			'body' => '<p>A good intake meeting prevents most mistakes later. This post lists five questions about income, family changes, life events and documents that uncover what is missing before you start the return.</p><p><em>Demo post: replace the source name and link with a real article, or delete it.</em></p>',
		),
		array(
			'img' => 'form-1099k', 'cat' => 'approachtax', 'days' => 0, 'draft' => 1,
			'title' => 'Understanding Form 1099-K for gig workers',
			'summary' => 'What the form reports, and how to handle it on a client return.',
			'tags' => '1099-K, gig economy',
			'body' => '<p>This is a draft. Add your own article here, then press Publish.</p>',
		),
	);
}

function approach_news_demo_ids() {
	return get_posts( array( 'post_type' => 'tax_news', 'post_status' => 'any', 'meta_key' => '_tn_demo', 'meta_value' => '1', 'fields' => 'ids', 'numberposts' => 100 ) );
}

/** Demo cover images. Tracked on their own so a demo post whose cover was swapped still loses its image. */
function approach_news_demo_attachment_ids() {
	return get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_tn_demo', 'meta_value' => '1', 'fields' => 'ids', 'numberposts' => 200 ) );
}

/** Copy a bundled image into the Media Library and return the attachment id. */
function approach_news_demo_attach( $file, $title, $parent ) {
	$path = APPROACH_NEWS_DIR . 'assets/demo/' . $file . '.jpg';
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up = wp_upload_bits( 'tax-news-' . $file . '.jpg', null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! empty( $up['error'] ) ) {
		return 0;
	}
	$att = wp_insert_attachment( array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $title,
		'post_status'    => 'inherit',
	), $up['file'], $parent );
	if ( ! $att || is_wp_error( $att ) ) {
		return 0;
	}
	wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
	update_post_meta( $att, '_wp_attachment_image_alt', $title );
	update_post_meta( $att, '_tn_demo', '1' );
	return (int) $att;
}

function approach_news_demo_import() {
	if ( approach_news_demo_ids() ) {
		return 0;
	}
	approach_news_ensure_terms();
	$courses = array_keys( approach_news_course_choices() );
	$count   = 0;
	foreach ( approach_news_demo_items() as $i => $it ) {
		$when = time() - ( (int) $it['days'] * DAY_IN_SECONDS ) - ( $i * 3600 );
		$id   = wp_insert_post( array(
			'post_type'     => 'tax_news',
			'post_status'   => ! empty( $it['draft'] ) ? 'draft' : 'publish',
			'post_title'    => $it['title'],
			'post_excerpt'  => $it['summary'],
			'post_content'  => $it['body'],
			'post_author'   => get_current_user_id(),
			'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $when ) ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $when ),
		), true );
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		wp_set_object_terms( $id, $it['cat'], 'news_category' );
		if ( ! empty( $it['tags'] ) ) {
			wp_set_object_terms( $id, array_map( 'trim', explode( ',', $it['tags'] ) ), 'news_tag' );
		}
		$meta = array(
			'demo' => '1', 'homepage' => empty( $it['home'] ) ? '0' : '1', 'featured' => empty( $it['featured'] ) ? '0' : '1',
			'email' => '0', 'students_only' => '0',
		);
		foreach ( array( 'source_link', 'source_label', 'sum_changed', 'sum_affects', 'sum_deadline', 'source_name', 'original_url' ) as $k ) {
			if ( ! empty( $it[ $k ] ) ) {
				$meta[ $k ] = $it[ $k ];
			}
		}
		if ( 'approachtax' === $it['cat'] && $courses ) {
			$meta['program'] = (int) $courses[0];
		}
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_tn_' . $k, $v );
		}
		$att = approach_news_demo_attach( $it['img'], $it['title'], $id );
		if ( $att ) {
			set_post_thumbnail( $id, $att );
		}
		$count++;
	}
	return $count;
}

function approach_news_demo_remove() {
	// Collect the images before deleting the posts: deleting a post first would lose the link.
	$images = approach_news_demo_attachment_ids();
	$n      = 0;
	foreach ( approach_news_demo_ids() as $id ) {
		$thumb    = get_post_thumbnail_id( $id );
		$images[] = $thumb;
		wp_delete_post( $id, true );
		$n++;
	}
	foreach ( array_unique( array_filter( array_map( 'intval', $images ) ) ) as $att ) {
		if ( '1' === get_post_meta( $att, '_tn_demo', true ) ) {
			wp_delete_attachment( $att, true );
		}
	}
	return $n;
}

function approach_news_page_demo() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$has  = approach_news_demo_ids();
	$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Demo content', 'approach-news' ); ?></h1>
		<?php
		if ( 'added' === $done ) { approach_news_notice( __( 'Demo posts added. Open the Tax News page on your site to see them.', 'approach-news' ) ); }
		if ( 'removed' === $done ) { approach_news_notice( __( 'Demo posts and their images removed.', 'approach-news' ) ); }
		?>
		<div class="tn-card">
			<h3><?php esc_html_e( 'See Tax News filled in', 'approach-news' ); ?></h3>
			<p><?php esc_html_e( 'Adds 12 sample posts (4 ApproachTax articles, 4 IRS updates, 3 external picks and 1 draft), each with a cover image, tags, the homepage picks and a featured article. The IRS and external posts are examples only: replace them with real updates and links.', 'approach-news' ); ?></p>
			<div class="tn-actions">
				<?php if ( ! $has ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_demo&do=add' ), 'approach_news_demo' ) ); ?>"><?php esc_html_e( 'Add demo posts', 'approach-news' ); ?></a>
				<?php else : ?>
					<span class="button" aria-disabled="true"><?php echo esc_html( sprintf( __( '%d demo posts are on the site', 'approach-news' ), count( $has ) ) ); ?></span>
					<a class="button" href="<?php echo esc_url( approach_news_archive_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View Tax News', 'approach-news' ); ?></a>
					<a class="button" onclick="return confirm('<?php echo esc_js( __( 'Delete all demo posts and their images? Posts you wrote yourself are not touched.', 'approach-news' ) ); ?>')" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_demo&do=remove' ), 'approach_news_demo' ) ); ?>"><?php esc_html_e( 'Remove demo content', 'approach-news' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_approach_news_demo', function () {
	check_admin_referer( 'approach_news_demo' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'approach-news' ) ); }
	$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	if ( 'add' === $do ) {
		approach_news_demo_import();
		$done = 'added';
	} else {
		approach_news_demo_remove();
		$done = 'removed';
	}
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'tax_news', 'page' => 'approach-news-demo', 'done' => $done ), admin_url( 'edit.php' ) ) );
	exit;
} );

/** First-run hint on an empty list. */
add_action( 'admin_notices', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'edit-tax_news' !== $screen->id || current_user_can( 'manage_options' ) === false ) {
		return;
	}
	$counts = wp_count_posts( 'tax_news' );
	if ( array_sum( array_map( 'intval', (array) $counts ) ) > 0 ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'No Tax News posts yet.', 'approach-news' ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=tax_news&page=approach-news-demo' ) ) . '">' . esc_html__( 'Add demo posts with images to see how it looks', 'approach-news' ) . '</a></p></div>';
} );
