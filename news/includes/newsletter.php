<?php
/**
 * Weekly newsletter: subscribers (double opt-in), the Monday digest, unsubscribe.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function approach_news_subs_table() {
	global $wpdb;
	return $wpdb->prefix . 'approach_news_subs';
}

function approach_news_install_tables() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = approach_news_subs_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta( "CREATE TABLE {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		email varchar(190) NOT NULL,
		status varchar(12) NOT NULL DEFAULT 'pending',
		token varchar(40) NOT NULL,
		source varchar(40) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		confirmed datetime NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY email (email),
		KEY status (status)
	) {$charset};" );
}

/* ---------------------------------------------------------------- schedules */
add_filter( 'cron_schedules', function ( $s ) {
	$s['approach_news_6h']  = array( 'interval' => 6 * HOUR_IN_SECONDS, 'display' => __( 'Every 6 hours', 'approach-news' ) );
	$s['approach_news_12h'] = array( 'interval' => 12 * HOUR_IN_SECONDS, 'display' => __( 'Every 12 hours', 'approach-news' ) );
	return $s;
} );

function approach_news_import_intervals() {
	return array(
		'hourly'            => __( 'Every hour', 'approach-news' ),
		'approach_news_6h'  => __( 'Every 6 hours', 'approach-news' ),
		'approach_news_12h' => __( 'Every 12 hours', 'approach-news' ),
		'daily'             => __( 'Once a day', 'approach-news' ),
	);
}

/** Make sure the Monday newsletter and the IRS feed check are scheduled. */
function approach_news_schedule( $reset_import = false ) {
	if ( ! wp_next_scheduled( 'approach_news_weekly' ) ) {
		$next = new DateTime( 'next monday 08:00', wp_timezone() );
		wp_schedule_event( $next->getTimestamp(), 'weekly', 'approach_news_weekly' );
	}
	$interval = get_option( 'approach_news_feed_interval', 'approach_news_6h' );
	$interval = isset( approach_news_import_intervals()[ $interval ] ) ? $interval : 'approach_news_6h';
	if ( $reset_import ) {
		wp_clear_scheduled_hook( 'approach_news_import' );
	}
	if ( ! wp_next_scheduled( 'approach_news_import' ) ) {
		wp_schedule_event( time() + 300, $interval, 'approach_news_import' );
	}
}

/* -------------------------------------------------------------- subscribing */
/**
 * Add an address and send the confirmation email.
 * @return string ok | invalid | exists | send
 */
function approach_news_subscribe( $email, $source = '' ) {
	global $wpdb;
	$email = sanitize_email( $email );
	if ( ! is_email( $email ) || strlen( $email ) > 190 ) {
		return 'invalid';
	}
	$table = approach_news_subs_table();
	$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE email = %s", $email ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( $row && 'active' === $row->status ) {
		return 'exists';
	}
	$token = wp_generate_password( 32, false, false );
	if ( $row ) {
		$wpdb->update( $table, array( 'token' => $token, 'status' => 'pending' ), array( 'id' => $row->id ) );
	} else {
		$wpdb->insert( $table, array( 'email' => $email, 'status' => 'pending', 'token' => $token, 'source' => sanitize_key( $source ), 'created' => current_time( 'mysql' ) ) );
	}
	$link = add_query_arg( 'tn_confirm', $token, home_url( '/' ) );
	$body = '<p>' . esc_html__( 'Thanks for subscribing to Tax News from Approach Tax.', 'approach-news' ) . '</p>'
		. '<p>' . esc_html__( 'Please confirm your email address to start getting the weekly update every Monday:', 'approach-news' ) . '</p>'
		. '<p><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#FF6648;color:#0a1640;font-weight:800;padding:12px 22px;border-radius:99px;text-decoration:none">' . esc_html__( 'Confirm my subscription', 'approach-news' ) . '</a></p>'
		. '<p style="color:#667;font-size:13px">' . esc_html__( 'If you did not sign up, you can ignore this email.', 'approach-news' ) . '</p>';
	$sent = approach_news_send_html( $email, __( 'Confirm your Tax News subscription', 'approach-news' ), approach_news_email_wrap( $body, '' ) );
	return $sent ? 'ok' : 'send';
}

/** Confirm / unsubscribe links in emails. */
add_action( 'template_redirect', function () {
	global $wpdb;
	$table = approach_news_subs_table();
	if ( ! empty( $_GET['tn_confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$token = sanitize_text_field( wp_unslash( $_GET['tn_confirm'] ) );
		$id    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE token = %s", $token ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $id ) {
			$wpdb->update( $table, array( 'status' => 'active', 'confirmed' => current_time( 'mysql' ) ), array( 'id' => $id ) );
		}
		wp_safe_redirect( add_query_arg( 'nl', $id ? 'confirmed' : 'invalid', approach_news_archive_url() ) );
		exit;
	}
	if ( ! empty( $_GET['tn_unsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$token = sanitize_text_field( wp_unslash( $_GET['tn_unsub'] ) );
		$id    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE token = %s", $token ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $id ) {
			$wpdb->update( $table, array( 'status' => 'unsubscribed' ), array( 'id' => $id ) );
		}
		wp_safe_redirect( add_query_arg( 'nl', $id ? 'unsubscribed' : 'invalid', approach_news_archive_url() ) );
		exit;
	}
} );

function approach_news_subscriber_counts() {
	global $wpdb;
	$table = approach_news_subs_table();
	$rows  = $wpdb->get_results( "SELECT status, COUNT(*) n FROM {$table} GROUP BY status" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$out   = array( 'active' => 0, 'pending' => 0, 'unsubscribed' => 0 );
	foreach ( (array) $rows as $r ) {
		$out[ $r->status ] = (int) $r->n;
	}
	return $out;
}

/* ------------------------------------------------------------------- email */
function approach_news_send_html( $to, $subject, $html, $extra_headers = array() ) {
	$headers = array_merge( array( 'Content-Type: text/html; charset=UTF-8' ), $extra_headers );
	return wp_mail( $to, $subject, $html, $headers );
}

function approach_news_email_wrap( $inner, $unsub_url ) {
	$name = get_bloginfo( 'name' );
	$foot = $unsub_url
		? '<a href="' . esc_url( $unsub_url ) . '" style="color:#8a93a8">' . esc_html__( 'Unsubscribe', 'approach-news' ) . '</a> &middot; '
		: '';
	return '<!doctype html><html><body style="margin:0;background:#f6f7f2;font-family:Arial,Helvetica,sans-serif;color:#0a1640">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">'
		. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:18px;overflow:hidden">'
		. '<tr><td style="background:#0a1640;color:#ffffff;padding:22px 28px;font-size:20px;font-weight:800;letter-spacing:.02em">' . esc_html( strtoupper( $name ) ) . ' <span style="color:#e2f27a;font-weight:600;font-size:13px">&nbsp;Tax News</span></td></tr>'
		. '<tr><td style="padding:28px;font-size:15px;line-height:1.6">' . $inner . '</td></tr>'
		. '<tr><td style="padding:0 28px 26px;font-size:12px;color:#8a93a8">' . $foot . esc_html( $name ) . '</td></tr>'
		. '</table></td></tr></table></body></html>';
}

/** HTML for the posts in a digest. */
function approach_news_digest_body( $post_ids ) {
	$cats = approach_news_categories();
	$html = '<p style="margin:0 0 18px;font-size:18px;font-weight:800">' . esc_html__( 'This week in tax', 'approach-news' ) . '</p>';
	foreach ( $post_ids as $id ) {
		$cat     = approach_news_cat( $id );
		$locked  = approach_news_flag( $id, 'students_only' );
		$summary = $locked ? __( 'For students: sign in to read.', 'approach-news' ) : get_the_excerpt( $id );
		$html   .= '<div style="border:1px solid #e4e5ea;border-radius:14px;padding:16px 18px;margin:0 0 12px">'
			. '<span style="display:inline-block;background:' . esc_attr( $cats[ $cat ]['color'] ) . ';color:#fff;font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:3px 9px;border-radius:99px">' . esc_html( $cats[ $cat ]['label'] ) . '</span>'
			. '<p style="margin:10px 0 4px;font-size:17px;font-weight:800;line-height:1.3"><a href="' . esc_url( get_permalink( $id ) ) . '" style="color:#0a1640;text-decoration:none">' . esc_html( get_the_title( $id ) ) . '</a></p>'
			. ( $summary ? '<p style="margin:0 0 8px;color:#536a68">' . esc_html( wp_trim_words( $summary, 28 ) ) . '</p>' : '' )
			. '<a href="' . esc_url( get_permalink( $id ) ) . '" style="color:#1b473e;font-weight:700;font-size:14px">' . esc_html__( 'Read more', 'approach-news' ) . ' &rarr;</a></div>';
	}
	$html .= '<p style="margin:18px 0 0"><a href="' . esc_url( approach_news_archive_url() ) . '" style="display:inline-block;background:#0a1640;color:#ffffff;font-weight:800;padding:12px 22px;border-radius:99px;text-decoration:none">' . esc_html__( 'See all Tax News', 'approach-news' ) . '</a></p>';
	return $html;
}

/** Posts waiting for the next newsletter: published, "Email to subscribers" on, not yet sent. */
function approach_news_pending_digest_posts() {
	$q = approach_news_query( array(
		'posts_per_page' => 20,
		'fields'         => 'ids',
		'meta_query'     => array(
			array( 'key' => '_tn_email', 'value' => '1' ),
			array( 'key' => '_tn_emailed', 'compare' => 'NOT EXISTS' ),
		),
	) );
	return $q->posts;
}

/* ----------------------------------------------------------- sending queue */
add_action( 'approach_news_weekly', 'approach_news_start_digest' );

/** Start sending the digest to every confirmed subscriber (in small batches, so it never times out). */
function approach_news_start_digest() {
	global $wpdb;
	if ( get_option( 'approach_news_queue' ) ) {
		return 'busy';
	}
	$posts = approach_news_pending_digest_posts();
	if ( ! $posts ) {
		return 'empty';
	}
	$table = approach_news_subs_table();
	$ids   = $wpdb->get_col( "SELECT id FROM {$table} WHERE status = 'active' ORDER BY id" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $ids ) {
		return 'nobody';
	}
	update_option( 'approach_news_queue', array( 'posts' => $posts, 'subs' => array_map( 'intval', $ids ), 'pos' => 0, 'sent' => 0 ), false );
	wp_schedule_single_event( time() + 5, 'approach_news_send_batch' );
	return 'started';
}

add_action( 'approach_news_send_batch', function () {
	global $wpdb;
	$q = get_option( 'approach_news_queue' );
	if ( ! $q || empty( $q['subs'] ) ) {
		delete_option( 'approach_news_queue' );
		return;
	}
	$table = approach_news_subs_table();
	$batch = array_slice( $q['subs'], (int) $q['pos'], 40 );
	// The first post may be deleted or trashed while the queue is still sending: fall back through
	// the other posts, then to the site name, so nobody receives a blank subject.
	$head = '';
	foreach ( (array) $q['posts'] as $pid ) {
		$title = trim( wp_strip_all_tags( get_the_title( $pid ) ) );
		if ( '' !== $title ) {
			$head = $title;
			break;
		}
	}
	if ( '' === $head ) {
		$head = get_bloginfo( 'name' );
	}
	$subj  = sprintf( /* translators: %s: article title */ __( 'This week in tax: %s', 'approach-news' ), $head );
	$body  = approach_news_digest_body( $q['posts'] );
	foreach ( $batch as $sid ) {
		$sub = $wpdb->get_row( $wpdb->prepare( "SELECT email, token, status FROM {$table} WHERE id = %d", $sid ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $sub || 'active' !== $sub->status ) {
			continue;
		}
		$unsub = add_query_arg( 'tn_unsub', $sub->token, home_url( '/' ) );
		approach_news_send_html( $sub->email, $subj, approach_news_email_wrap( $body, $unsub ), array( 'List-Unsubscribe: <' . $unsub . '>' ) );
		$q['sent']++;
	}
	$q['pos'] += 40;
	if ( $q['pos'] >= count( $q['subs'] ) ) {
		foreach ( $q['posts'] as $pid ) {
			update_post_meta( $pid, '_tn_emailed', time() );
		}
		update_option( 'approach_news_last_digest', array( 'time' => time(), 'sent' => $q['sent'], 'posts' => count( $q['posts'] ) ), false );
		delete_option( 'approach_news_queue' );
	} else {
		update_option( 'approach_news_queue', $q, false );
		wp_schedule_single_event( time() + 60, 'approach_news_send_batch' );
	}
} );

/** The subscribe form markup (used on the Tax News page, article pages and the footer). */
function approach_news_subscribe_form( $context = 'page', $class = '' ) {
	ob_start();
	?>
	<form class="tn-subscribe <?php echo esc_attr( $class ); ?>" data-tn-subscribe data-source="<?php echo esc_attr( $context ); ?>" novalidate>
		<label class="screen-reader-text" for="tn-email-<?php echo esc_attr( $context ); ?>"><?php esc_html_e( 'Email address', 'approach-news' ); ?></label>
		<input type="email" id="tn-email-<?php echo esc_attr( $context ); ?>" name="email" placeholder="you@email.com" autocomplete="email" required>
		<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="tn-hp">
		<button type="submit"><?php esc_html_e( 'Subscribe', 'approach-news' ); ?><span aria-hidden="true"> &rarr;</span></button>
		<p class="tn-subscribe__msg" role="status" aria-live="polite"></p>
	</form>
	<?php
	return ob_get_clean();
}
