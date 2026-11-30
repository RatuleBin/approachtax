<?php
/** Admin pages: IRS feed review queue, Key IRS dates, Newsletter. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	$parent  = 'edit.php?post_type=tax_news';
	$pending = approach_news_pending_count();
	$bubble  = $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '';
	add_submenu_page( $parent, __( 'IRS feed', 'approach-news' ), __( 'IRS feed', 'approach-news' ) . $bubble, 'manage_options', 'approach-news-irs-feed', 'approach_news_page_feed' );
	add_submenu_page( $parent, __( 'Key IRS dates', 'approach-news' ), __( 'Key IRS dates', 'approach-news' ), 'manage_options', 'approach-news-dates', 'approach_news_page_dates' );
	add_submenu_page( $parent, __( 'Newsletter', 'approach-news' ), __( 'Newsletter', 'approach-news' ), 'manage_options', 'approach-news-newsletter', 'approach_news_page_newsletter' );
} );

/* Tax News menu item: lime highlight and the pending-review count, as in the design. */
add_action( 'admin_menu', function () {
	global $menu;
	$pending = approach_news_pending_count();
	foreach ( (array) $menu as $i => $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=tax_news' === $item[2] ) {
			$menu[ $i ][0] = __( 'Tax News', 'approach-news' ) . ( $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
}, 99 );
add_action( 'admin_head', function () {
	echo '<style>#adminmenu li.menu-icon-tax_news>a.menu-top{background:#e4f27a;color:#0a1640;font-weight:700}#adminmenu li.menu-icon-tax_news>a.menu-top .wp-menu-image:before,#adminmenu li.menu-icon-tax_news>a.menu-top div.wp-menu-name{color:#0a1640}#adminmenu li.menu-icon-tax_news:hover>a.menu-top{background:#d4e66a}#adminmenu li.menu-icon-tax_news .awaiting-mod{background:#FF6652;color:#fff}</style>';
} );

function approach_news_notice( $text, $type = 'success' ) {
	echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
}

/* ================================================================ IRS feed */
function approach_news_page_feed() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$q    = new WP_Query( array( 'post_type' => 'tax_news', 'post_status' => 'pending', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'DESC' ) );
	$url  = (string) get_option( 'approach_news_feed_url', '' );
	$int  = get_option( 'approach_news_feed_interval', 'approach_news_6h' );
	$stat = get_option( 'approach_news_feed_status' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'IRS feed: waiting for review', 'approach-news' ); ?></h1>
		<p><?php esc_html_e( 'New IRS headlines are imported automatically. Nothing appears on the site until you approve it.', 'approach-news' ); ?></p>
		<?php
		$msgs = array(
			'approved'  => __( 'Published.', 'approach-news' ),
			'dismissed' => __( 'Dismissed. It will not be imported again.', 'approach-news' ),
			'saved'     => __( 'Feed settings saved.', 'approach-news' ),
			'checked'   => __( 'Checked the feed.', 'approach-news' ),
		);
		if ( isset( $msgs[ $done ] ) ) {
			approach_news_notice( $msgs[ $done ] );
		}
		if ( isset( $_GET['err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			approach_news_notice( __( 'Could not read the feed: ', 'approach-news' ) . sanitize_text_field( wp_unslash( $_GET['err'] ) ), 'error' );
		}
		if ( ! $url ) {
			approach_news_notice( __( 'Add the IRS feed address on the right to start importing. Until then nothing is imported and you can still write IRS posts by hand.', 'approach-news' ), 'warning' );
		}
		?>
		<div class="tn-two">
			<div>
				<?php if ( ! $q->have_posts() ) : ?>
					<div class="tn-card"><p><?php esc_html_e( 'Nothing is waiting. New headlines will show up here.', 'approach-news' ); ?></p></div>
				<?php endif; ?>
				<?php foreach ( $q->posts as $p ) :
					$approve = wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_review&do=approve&post=' . $p->ID ), 'approach_news_review_' . $p->ID );
					$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_review&do=dismiss&post=' . $p->ID ), 'approach_news_review_' . $p->ID );
					$orig    = approach_news_meta( $p->ID, 'source_link' );
					?>
					<div class="tn-card">
						<div class="meta">
							<?php echo esc_html( sprintf( __( 'Imported %1$s · from %2$s', 'approach-news' ), get_the_date( 'M j, Y', $p ), approach_news_meta( $p->ID, 'source_label', 'IRS newsroom' ) ) ); ?>
							<?php if ( $orig ) : ?><a style="float:right" href="<?php echo esc_url( $orig ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View original ↗', 'approach-news' ); ?></a><?php endif; ?>
						</div>
						<h3><?php echo esc_html( get_the_title( $p ) ); ?></h3>
						<p><?php echo esc_html( $p->post_excerpt ); ?></p>
						<div class="tn-actions">
							<a class="button button-primary" href="<?php echo esc_url( $approve ); ?>"><?php esc_html_e( 'Approve & publish', 'approach-news' ); ?></a>
							<a class="button" href="<?php echo esc_url( get_edit_post_link( $p->ID, 'url' ) ); ?>"><?php esc_html_e( 'Add my summary first', 'approach-news' ); ?></a>
							<a class="button-link" style="align-self:center;margin-left:6px" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Dismiss', 'approach-news' ); ?></a>
						</div>
					</div>
				<?php endforeach; ?>
				<?php if ( $q->found_posts > 20 ) : ?>
					<div class="tn-card"><?php echo esc_html( sprintf( __( '+ %d more waiting', 'approach-news' ), $q->found_posts - 20 ) ); ?></div>
				<?php endif; ?>
			</div>
			<div>
				<form class="tn-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<h3><?php esc_html_e( 'Feed settings', 'approach-news' ); ?></h3>
					<input type="hidden" name="action" value="approach_news_save_feed">
					<?php wp_nonce_field( 'approach_news_save_feed' ); ?>
					<p><label><strong><?php esc_html_e( 'IRS feed address', 'approach-news' ); ?></strong><br>
						<input type="url" class="widefat" name="feed_url" value="<?php echo esc_attr( $url ); ?>" placeholder="[IRS news feed URL]"></label></p>
					<p><label><strong><?php esc_html_e( 'Check for new items', 'approach-news' ); ?></strong><br>
						<select name="interval" class="widefat">
							<?php foreach ( approach_news_import_intervals() as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $int, $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select></label></p>
					<label class="tn-toggle"><span><?php esc_html_e( 'Import as draft (review first)', 'approach-news' ); ?></span><input type="checkbox" name="review" value="1" <?php checked( (int) get_option( 'approach_news_feed_draft', 1 ), 1 ); ?>><i></i></label>
					<label class="tn-toggle"><span><?php esc_html_e( 'Email me when new items arrive', 'approach-news' ); ?></span><input type="checkbox" name="email" value="1" <?php checked( (int) get_option( 'approach_news_feed_email', 1 ), 1 ); ?>><i></i></label>
					<p><button class="button button-primary" name="go" value="save"><?php esc_html_e( 'Save settings', 'approach-news' ); ?></button>
					<button class="button" name="go" value="check"><?php esc_html_e( 'Save & check now', 'approach-news' ); ?></button></p>
					<?php if ( is_array( $stat ) ) : ?>
						<p class="description"><?php echo esc_html( sprintf( __( 'Last check: %s', 'approach-news' ), human_time_diff( $stat['time'] ) . ' ' . __( 'ago', 'approach-news' ) ) ); ?>
						<?php echo ! empty( $stat['ok'] ) ? esc_html( sprintf( __( '(%d new)', 'approach-news' ), (int) $stat['new'] ) ) : esc_html( '— ' . $stat['msg'] ); ?></p>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Use the IRS newsroom RSS address from irs.gov. Items are read with WordPress’s built-in feed reader. When "review first" is off, new items are published automatically.', 'approach-news' ); ?></p>
				</form>
			</div>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_approach_news_save_feed', function () {
	check_admin_referer( 'approach_news_save_feed' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'approach-news' ) ); }
	update_option( 'approach_news_feed_url', isset( $_POST['feed_url'] ) ? esc_url_raw( wp_unslash( $_POST['feed_url'] ) ) : '' );
	$int = isset( $_POST['interval'] ) ? sanitize_key( wp_unslash( $_POST['interval'] ) ) : 'approach_news_6h';
	update_option( 'approach_news_feed_interval', isset( approach_news_import_intervals()[ $int ] ) ? $int : 'approach_news_6h' );
	update_option( 'approach_news_feed_draft', empty( $_POST['review'] ) ? 0 : 1 );
	update_option( 'approach_news_feed_email', empty( $_POST['email'] ) ? 0 : 1 );
	approach_news_schedule( true );
	$args = array( 'post_type' => 'tax_news', 'page' => 'approach-news-irs-feed', 'done' => 'saved' );
	if ( isset( $_POST['go'] ) && 'check' === $_POST['go'] ) {
		$r = approach_news_import_run();
		$args['done'] = 'checked';
		if ( empty( $r['ok'] ) && ! empty( $r['error'] ) && 'no_url' !== $r['error'] ) {
			$args['err'] = rawurlencode( $r['error'] );
		}
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php' ) ) );
	exit;
} );

/* ============================================================ Key IRS dates */
function approach_news_page_dates() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$rows = approach_news_key_dates( true );
	if ( ! $rows ) {
		$rows = array( array( 'date' => '', 'label' => '' ) );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Key IRS dates', 'approach-news' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) { approach_news_notice( __( 'Dates saved.', 'approach-news' ) ); } // phpcs:ignore WordPress.Security.NonceVerification ?>
		<p><?php esc_html_e( 'These appear in the "Key IRS dates" box on the Tax News page and in the "Next IRS deadline" card on the student dashboard. Past dates hide themselves. Always confirm dates on IRS.gov.', 'approach-news' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="approach_news_save_dates">
			<?php wp_nonce_field( 'approach_news_save_dates' ); ?>
			<table class="tn-table"><tbody id="tn-dates">
				<?php foreach ( $rows as $r ) : ?>
					<tr>
						<td style="width:170px"><input type="date" name="date[]" value="<?php echo esc_attr( $r['date'] ); ?>"></td>
						<td><input type="text" class="widefat" name="label[]" value="<?php echo esc_attr( $r['label'] ); ?>" placeholder="<?php esc_attr_e( 'What is due', 'approach-news' ); ?>"></td>
						<td style="width:60px"><a href="#" data-tn-del-row><?php esc_html_e( 'Remove', 'approach-news' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody></table>
			<p><a href="#" class="button" data-tn-add-row="#tn-dates"><?php esc_html_e( '+ Add a date', 'approach-news' ); ?></a></p>
			<?php submit_button( __( 'Save dates', 'approach-news' ) ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_approach_news_save_dates', function () {
	check_admin_referer( 'approach_news_save_dates' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'approach-news' ) ); }
	$dates  = isset( $_POST['date'] ) ? (array) wp_unslash( $_POST['date'] ) : array();
	$labels = isset( $_POST['label'] ) ? (array) wp_unslash( $_POST['label'] ) : array();
	$out    = array();
	foreach ( $dates as $i => $d ) {
		$d = sanitize_text_field( $d );
		$l = isset( $labels[ $i ] ) ? sanitize_text_field( $labels[ $i ] ) : '';
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) && '' !== $l ) {
			$out[] = array( 'date' => $d, 'label' => $l );
		}
	}
	update_option( 'approach_news_key_dates', $out );
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'tax_news', 'page' => 'approach-news-dates', 'saved' => 1 ), admin_url( 'edit.php' ) ) );
	exit;
} );

/* ============================================================== Newsletter */
function approach_news_page_newsletter() {
	global $wpdb;
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$table  = approach_news_subs_table();
	$counts = approach_news_subscriber_counts();
	$next   = wp_next_scheduled( 'approach_news_weekly' );
	$last   = get_option( 'approach_news_last_digest' );
	$queue  = get_option( 'approach_news_queue' );
	$posts  = approach_news_pending_digest_posts();
	$s      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$rows   = $s
		? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE email LIKE %s ORDER BY id DESC LIMIT 200", '%' . $wpdb->esc_like( $s ) . '%' ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		: $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 200" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Newsletter', 'approach-news' ); ?></h1>
		<?php
		$msgs = array(
			'started' => array( __( 'Sending started. Emails go out in small batches over the next few minutes.', 'approach-news' ), 'success' ),
			'empty'   => array( __( 'Nothing to send: no published post has "Email to subscribers" switched on (or they were all sent already).', 'approach-news' ), 'warning' ),
			'nobody'  => array( __( 'There are no confirmed subscribers yet.', 'approach-news' ), 'warning' ),
			'busy'    => array( __( 'A send is already in progress.', 'approach-news' ), 'warning' ),
			'test'    => array( __( 'Test email sent to your address.', 'approach-news' ), 'success' ),
			'testfail'=> array( __( 'The test email could not be sent. Your site may need an SMTP plugin (see the note below).', 'approach-news' ), 'error' ),
			'deleted' => array( __( 'Subscriber removed.', 'approach-news' ), 'success' ),
		);
		if ( isset( $msgs[ $done ] ) ) { approach_news_notice( $msgs[ $done ][0], $msgs[ $done ][1] ); }
		?>
		<div class="tn-two">
			<div>
				<div class="tn-card">
					<h3><?php esc_html_e( 'Weekly email', 'approach-news' ); ?></h3>
					<p><?php echo esc_html( sprintf( __( '%1$d confirmed · %2$d waiting to confirm · %3$d unsubscribed', 'approach-news' ), $counts['active'], $counts['pending'], $counts['unsubscribed'] ) ); ?></p>
					<p><?php echo $next ? esc_html( sprintf( __( 'Next automatic send: %s', 'approach-news' ), wp_date( 'l, M j · g:i a', $next ) ) ) : esc_html__( 'Not scheduled.', 'approach-news' ); ?></p>
					<?php if ( $queue ) : ?><p><strong><?php echo esc_html( sprintf( __( 'Sending now: %1$d of %2$d done', 'approach-news' ), min( (int) $queue['pos'], count( $queue['subs'] ) ), count( $queue['subs'] ) ) ); ?></strong></p><?php endif; ?>
					<?php if ( is_array( $last ) ) : ?><p class="description"><?php echo esc_html( sprintf( __( 'Last send: %1$s, %2$d posts to %3$d people', 'approach-news' ), wp_date( 'M j, Y', $last['time'] ), $last['posts'], $last['sent'] ) ); ?></p><?php endif; ?>
					<h4><?php esc_html_e( 'In the next newsletter', 'approach-news' ); ?></h4>
					<?php if ( $posts ) : ?>
						<ul style="list-style:disc;margin-left:20px"><?php foreach ( $posts as $pid ) : ?><li><a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><?php echo esc_html( get_the_title( $pid ) ); ?></a></li><?php endforeach; ?></ul>
					<?php else : ?>
						<p class="description"><?php esc_html_e( 'No posts yet. Switch on "Email to subscribers" in a published post to include it.', 'approach-news' ); ?></p>
					<?php endif; ?>
					<div class="tn-actions">
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_nl&do=test' ), 'approach_news_nl' ) ); ?>"><?php esc_html_e( 'Send a test to me', 'approach-news' ); ?></a>
						<a class="button button-primary" onclick="return confirm('<?php echo esc_js( __( 'Send the newsletter to all confirmed subscribers now?', 'approach-news' ) ); ?>')" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_nl&do=send' ), 'approach_news_nl' ) ); ?>"><?php esc_html_e( 'Send now', 'approach-news' ); ?></a>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_nl&do=csv' ), 'approach_news_nl' ) ); ?>"><?php esc_html_e( 'Export subscribers (CSV)', 'approach-news' ); ?></a>
					</div>
				</div>

				<div class="tn-card">
					<h3><?php esc_html_e( 'Subscribers', 'approach-news' ); ?></h3>
					<form method="get"><input type="hidden" name="post_type" value="tax_news"><input type="hidden" name="page" value="approach-news-newsletter">
						<input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search email', 'approach-news' ); ?>"> <button class="button"><?php esc_html_e( 'Search', 'approach-news' ); ?></button></form>
					<table class="widefat striped" style="margin-top:12px"><thead><tr><th><?php esc_html_e( 'Email', 'approach-news' ); ?></th><th><?php esc_html_e( 'Status', 'approach-news' ); ?></th><th><?php esc_html_e( 'Joined', 'approach-news' ); ?></th><th></th></tr></thead><tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr><td><?php echo esc_html( $r->email ); ?></td><td><?php echo esc_html( $r->status ); ?></td><td><?php echo esc_html( mysql2date( 'M j, Y', $r->created ) ); ?></td>
						<td><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=approach_news_nl&do=delete&id=' . (int) $r->id ), 'approach_news_nl' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Remove this subscriber?', 'approach-news' ) ); ?>')"><?php esc_html_e( 'Remove', 'approach-news' ); ?></a></td></tr>
					<?php endforeach; if ( ! $rows ) : ?><tr><td colspan="4"><?php esc_html_e( 'No subscribers yet.', 'approach-news' ); ?></td></tr><?php endif; ?>
					</tbody></table>
				</div>
			</div>
			<div class="tn-card" style="border-style:dashed">
				<h3><?php esc_html_e( 'Good to know', 'approach-news' ); ?></h3>
				<p class="description"><?php esc_html_e( 'New subscribers get a confirmation email first and only start receiving the newsletter after they click it. Every email has an unsubscribe link.', 'approach-news' ); ?></p>
				<p class="description"><?php esc_html_e( 'Emails are sent with WordPress’s own mail. For reliable delivery to Gmail and Outlook, install an SMTP plugin (for example WP Mail SMTP) or connect a service such as Brevo or SendGrid.', 'approach-news' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

add_action( 'admin_post_approach_news_nl', function () {
	global $wpdb;
	check_admin_referer( 'approach_news_nl' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'approach-news' ) ); }
	$do    = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	$table = approach_news_subs_table();
	$back  = array( 'post_type' => 'tax_news', 'page' => 'approach-news-newsletter' );

	if ( 'csv' === $do ) {
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=tax-news-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'email', 'status', 'joined', 'confirmed' ) );
		foreach ( $wpdb->get_results( "SELECT email, status, created, confirmed FROM {$table} ORDER BY id" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			// Guard against spreadsheet formula injection.
			fputcsv( $out, array( preg_match( '/^[=+\-@]/', $r->email ) ? "'" . $r->email : $r->email, $r->status, $r->created, $r->confirmed ) );
		}
		fclose( $out );
		exit;
	}
	if ( 'delete' === $do && ! empty( $_GET['id'] ) ) {
		$wpdb->delete( $table, array( 'id' => absint( $_GET['id'] ) ) );
		$back['done'] = 'deleted';
	} elseif ( 'send' === $do ) {
		$back['done'] = approach_news_start_digest();
	} elseif ( 'test' === $do ) {
		$user  = wp_get_current_user();
		$posts = approach_news_pending_digest_posts();
		if ( ! $posts ) {
			$q     = approach_news_query( array( 'posts_per_page' => 3, 'fields' => 'ids' ) );
			$posts = $q->posts;
		}
		$ok = $posts && approach_news_send_html( $user->user_email, '[Test] ' . __( 'This week in tax', 'approach-news' ), approach_news_email_wrap( approach_news_digest_body( $posts ), home_url( '/' ) ) );
		$back['done'] = $ok ? 'test' : 'testfail';
	}
	wp_safe_redirect( add_query_arg( $back, admin_url( 'edit.php' ) ) );
	exit;
} );
