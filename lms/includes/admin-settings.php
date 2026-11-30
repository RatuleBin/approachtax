<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	$parent = 'edit.php?post_type=approach_course';
	add_submenu_page( $parent, __( 'Students', 'approach-courses' ), __( 'Students', 'approach-courses' ), approach_lms_cap(), 'approach-students', 'approach_lms_page_students' );
	add_submenu_page( $parent, __( 'Payments', 'approach-courses' ), __( 'Payments', 'approach-courses' ), approach_lms_cap(), 'approach-payments', 'approach_lms_page_payments' );
	add_submenu_page( $parent, __( 'Settings', 'approach-courses' ), __( 'Settings', 'approach-courses' ), approach_lms_cap(), 'approach-settings', 'approach_lms_page_settings' );
} );

add_action( 'admin_init', function () {
	register_setting( 'approach_lms', 'approach_lms_settings', array( 'sanitize_callback' => 'approach_lms_sanitize_settings' ) );
} );

function approach_lms_sanitize_settings( $in ) {
	$old = get_option( 'approach_lms_settings', array() );
	$out = array();
	$out['stripe_secret']         = isset( $old['stripe_secret'] ) ? $old['stripe_secret'] : '';
	$out['stripe_webhook_secret'] = isset( $old['stripe_webhook_secret'] ) ? $old['stripe_webhook_secret'] : '';

	// Accept only correctly shaped keys, and say clearly what is wrong otherwise.
	$new_secret = isset( $in['stripe_secret'] ) ? trim( sanitize_text_field( $in['stripe_secret'] ) ) : '';
	if ( '' !== $new_secret ) {
		if ( 0 === strpos( $new_secret, 'pk_' ) ) {
			add_settings_error( 'approach_lms_settings', 'approach_pk', __( 'That is a PUBLISHABLE key (pk_...). Stripe Checkout needs the SECRET key (sk_test_... or sk_live_...). The key was not saved.', 'approach-courses' ), 'error' );
		} elseif ( ! preg_match( '/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/', $new_secret ) ) {
			add_settings_error( 'approach_lms_settings', 'approach_sk', __( 'That does not look like a Stripe secret key. It should start with sk_test_ or sk_live_. The key was not saved.', 'approach-courses' ), 'error' );
		} else {
			$out['stripe_secret'] = $new_secret;
		}
	}
	$new_hook = isset( $in['stripe_webhook_secret'] ) ? trim( sanitize_text_field( $in['stripe_webhook_secret'] ) ) : '';
	if ( '' !== $new_hook ) {
		if ( 0 === strpos( $new_hook, 'whsec_' ) ) {
			$out['stripe_webhook_secret'] = $new_hook;
		} else {
			add_settings_error( 'approach_lms_settings', 'approach_whsec', __( 'The webhook signing secret should start with whsec_. It was not saved.', 'approach-courses' ), 'error' );
		}
	}
	$out['payment_mode'] = ( isset( $in['payment_mode'] ) && 'stripe' === $in['payment_mode'] ) ? 'stripe' : 'auto';
	if ( ! empty( $in['clear_stripe'] ) ) {
		$out['stripe_secret']         = '';
		$out['stripe_webhook_secret'] = '';
	}
	$cur                 = isset( $in['currency'] ) ? strtolower( sanitize_text_field( $in['currency'] ) ) : 'usd';
	$out['currency']     = isset( approach_lms_currency_list()[ $cur ] ) ? $cur : 'usd';
	$out['send_emails']  = ( isset( $in['send_emails'] ) && 'no' === $in['send_emails'] ) ? 'no' : 'yes';
	$out['notify_admin'] = ( isset( $in['notify_admin'] ) && 'no' === $in['notify_admin'] ) ? 'no' : 'yes';
	$out['notify_email'] = isset( $in['notify_email'] ) ? sanitize_email( $in['notify_email'] ) : '';
	$out['reviews_enabled']    = ( isset( $in['reviews_enabled'] ) && 'no' === $in['reviews_enabled'] ) ? 'no' : 'yes';
	$out['reviews_who']        = ( isset( $in['reviews_who'] ) && 'enrolled' === $in['reviews_who'] ) ? 'enrolled' : 'paid';
	$out['reviews_moderation'] = ( isset( $in['reviews_moderation'] ) && 'yes' === $in['reviews_moderation'] ) ? 'yes' : 'no';
	$out['reviews_max_mb']     = isset( $in['reviews_max_mb'] ) ? max( 1, min( 1000, (int) $in['reviews_max_mb'] ) ) : 50;
	return $out;
}

function approach_lms_page_settings() {
	if ( ! current_user_can( approach_lms_cap() ) ) { return; }

	if ( isset( $_POST['approach_import'] ) && check_admin_referer( 'approach_import_sample' ) ) {
		$n = approach_lms_import_sample_courses();
		printf( '<div class="notice notice-success"><p>%s</p></div>', esc_html( sprintf( _n( '%d course imported.', '%d courses imported.', $n, 'approach-courses' ), $n ) ) );
	}

	if ( isset( $_GET['demo_cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$n = (int) $_GET['demo_cleared']; // phpcs:ignore WordPress.Security.NonceVerification
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( _n( '%d demo enrollment removed.', '%d demo enrollments removed.', $n, 'approach-courses' ), $n ) ) );
	}

	$secret  = approach_lms_option( 'stripe_secret' );
	$webhook = approach_lms_option( 'stripe_webhook_secret' );
	$secret_ok = (bool) preg_match( '/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/', (string) $secret );
	$mode    = '';
	if ( $secret ) {
		$mode = ( 0 === strpos( $secret, 'sk_live' ) || 0 === strpos( $secret, 'rk_live' ) ) ? 'live' : 'test';
	}
	$hook_url = rest_url( 'approach/v1/stripe-webhook' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Approach LMS settings', 'approach-courses' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'approach_lms' ); ?>
			<h2><?php esc_html_e( 'Stripe', 'approach-courses' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( 'Status', 'approach-courses' ); ?></th>
					<td>
						<?php if ( $secret && ! $secret_ok ) : ?>
							<span style="color:#b32d2e;font-weight:600"><?php esc_html_e( 'The saved key is not a valid SECRET key (it must start with sk_test_ or sk_live_; pk_ keys do not work). Paste the correct one below.', 'approach-courses' ); ?></span>
							<?php if ( approach_lms_demo_mode() ) : ?><br><span style="color:#9a6700"><?php esc_html_e( 'Until then the site stays in demo mode: students are enrolled for free.', 'approach-courses' ); ?></span><?php endif; ?>
						<?php elseif ( ! $secret && approach_lms_demo_mode() ) : ?>
							<span style="color:#9a6700;font-weight:600"><?php esc_html_e( 'DEMO / TEST MODE: no real payments. Students are enrolled instantly and for free until a Stripe secret key is saved.', 'approach-courses' ); ?></span>
						<?php elseif ( ! $secret ) : ?>
							<span style="color:#b32d2e;font-weight:600"><?php esc_html_e( 'Not connected: checkout will not work until a Stripe secret key is saved.', 'approach-courses' ); ?></span>
						<?php else : ?>
							<span style="color:#1a7f37;font-weight:600"><?php echo esc_html( 'live' === $mode ? __( 'Connected (LIVE mode: real payments)', 'approach-courses' ) : __( 'Connected (TEST mode: no real money)', 'approach-courses' ) ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
				<?php if ( defined( 'APPROACH_LMS_STRIPE_SECRET' ) ) : ?>
				<tr><th></th><td><em><?php esc_html_e( 'The secret key is set in wp-config.php and overrides the field below.', 'approach-courses' ); ?></em></td></tr>
				<?php endif; ?>
				<tr>
					<th><label for="stripe_secret"><?php esc_html_e( 'Secret key', 'approach-courses' ); ?></label></th>
					<td>
						<input type="password" id="stripe_secret" name="approach_lms_settings[stripe_secret]" class="regular-text" autocomplete="new-password" placeholder="<?php echo $secret ? esc_attr( '••••••••' . substr( $secret, -4 ) ) : 'sk_test_… or sk_live_…'; ?>">
						<p class="description"><?php esc_html_e( 'Stripe Dashboard → Developers → API keys → Secret key. Leave blank to keep the saved key.', 'approach-courses' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="stripe_webhook_secret"><?php esc_html_e( 'Webhook signing secret', 'approach-courses' ); ?></label></th>
					<td>
						<input type="password" id="stripe_webhook_secret" name="approach_lms_settings[stripe_webhook_secret]" class="regular-text" autocomplete="new-password" placeholder="<?php echo $webhook ? esc_attr( '••••••••' . substr( $webhook, -4 ) ) : 'whsec_…'; ?>">
						<p class="description"><?php esc_html_e( 'Created when you add the webhook endpoint below. Leave blank to keep the saved value.', 'approach-courses' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Webhook URL', 'approach-courses' ); ?></th>
					<td>
						<input type="text" readonly class="large-text code" value="<?php echo esc_attr( $hook_url ); ?>" onclick="this.select()">
						<p class="description">
							<?php esc_html_e( 'In Stripe → Developers → Webhooks → Add endpoint, paste this URL and select these events:', 'approach-courses' ); ?>
							<code>checkout.session.completed</code>, <code>checkout.session.async_payment_succeeded</code>, <code>checkout.session.async_payment_failed</code>, <code>checkout.session.expired</code>, <code>charge.refunded</code>, <code>charge.dispute.created</code>
						</p>
					</td>
				</tr>
				<?php if ( $secret ) : ?>
				<tr>
					<th><?php esc_html_e( 'Disconnect', 'approach-courses' ); ?></th>
					<td><label><input type="checkbox" name="approach_lms_settings[clear_stripe]" value="1"> <?php esc_html_e( 'Remove the saved Stripe keys when I save', 'approach-courses' ); ?></label></td>
				</tr>
				<?php endif; ?>
			</table>

			<h2><?php esc_html_e( 'General', 'approach-courses' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( 'Payment mode', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[payment_mode]" value="auto" <?php checked( approach_lms_option( 'payment_mode', 'auto' ), 'auto' ); ?>> <?php esc_html_e( 'Automatic: demo mode until a Stripe secret key is saved, then real payments', 'approach-courses' ); ?></label><br>
						<label><input type="radio" name="approach_lms_settings[payment_mode]" value="stripe" <?php checked( approach_lms_option( 'payment_mode', 'auto' ), 'stripe' ); ?>> <?php esc_html_e( 'Stripe only: never enroll for free (choose this when the site goes live)', 'approach-courses' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><label for="currency"><?php esc_html_e( 'Default currency', 'approach-courses' ); ?></label></th>
					<td>
						<select id="currency" name="approach_lms_settings[currency]">
							<?php foreach ( approach_lms_currency_list() as $code => $label ) : ?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( approach_lms_default_currency(), $code ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Student emails', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[send_emails]" value="yes" <?php checked( approach_lms_option( 'send_emails', 'yes' ), 'yes' ); ?>> <?php esc_html_e( 'Send enrollment and password emails', 'approach-courses' ); ?></label><br>
						<label><input type="radio" name="approach_lms_settings[send_emails]" value="no" <?php checked( approach_lms_option( 'send_emails', 'yes' ), 'no' ); ?>> <?php esc_html_e( 'Do not send', 'approach-courses' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Notify me of new sales', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[notify_admin]" value="yes" <?php checked( approach_lms_option( 'notify_admin', 'yes' ), 'yes' ); ?>> <?php esc_html_e( 'Yes', 'approach-courses' ); ?></label>
						<label style="margin-left:1em"><input type="radio" name="approach_lms_settings[notify_admin]" value="no" <?php checked( approach_lms_option( 'notify_admin', 'yes' ), 'no' ); ?>> <?php esc_html_e( 'No', 'approach-courses' ); ?></label>
						<p><input type="email" name="approach_lms_settings[notify_email]" class="regular-text" value="<?php echo esc_attr( approach_lms_option( 'notify_email', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></p>
					</td>
				</tr>
			</table>
			<h2><?php esc_html_e( 'Reviews', 'approach-courses' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Students who bought a course can rate it and add text, photos or a video. The public sees the reviews under each course. Manage them under Approach LMS > Reviews.', 'approach-courses' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th><?php esc_html_e( 'Reviews', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[reviews_enabled]" value="yes" <?php checked( approach_lms_option( 'reviews_enabled', 'yes' ), 'yes' ); ?>> <?php esc_html_e( 'On', 'approach-courses' ); ?></label>
						<label style="margin-left:1em"><input type="radio" name="approach_lms_settings[reviews_enabled]" value="no" <?php checked( approach_lms_option( 'reviews_enabled', 'yes' ), 'no' ); ?>> <?php esc_html_e( 'Off', 'approach-courses' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Who can write a review', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[reviews_who]" value="paid" <?php checked( approach_lms_option( 'reviews_who', 'paid' ), 'paid' ); ?>> <?php esc_html_e( 'Only students who paid for the course (recommended)', 'approach-courses' ); ?></label><br>
						<label><input type="radio" name="approach_lms_settings[reviews_who]" value="enrolled" <?php checked( approach_lms_option( 'reviews_who', 'paid' ), 'enrolled' ); ?>> <?php esc_html_e( 'Any enrolled student, including students you added manually', 'approach-courses' ); ?></label>
						<p class="description"><?php esc_html_e( 'A student can only review a course they own, and only once per course. While the site is in demo mode, demo enrollments can review so you can show the feature to your client. Everyone can read reviews.', 'approach-courses' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Approve reviews first', 'approach-courses' ); ?></th>
					<td>
						<label><input type="radio" name="approach_lms_settings[reviews_moderation]" value="no" <?php checked( approach_lms_option( 'reviews_moderation', 'no' ), 'no' ); ?>> <?php esc_html_e( 'No, reviews appear straight away', 'approach-courses' ); ?></label><br>
						<label><input type="radio" name="approach_lms_settings[reviews_moderation]" value="yes" <?php checked( approach_lms_option( 'reviews_moderation', 'no' ), 'yes' ); ?>> <?php esc_html_e( 'Yes, I approve each review before the public sees it', 'approach-courses' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><label for="reviews_max_mb"><?php esc_html_e( 'Largest video upload (MB)', 'approach-courses' ); ?></label></th>
					<td>
						<input type="number" min="1" max="1000" id="reviews_max_mb" name="approach_lms_settings[reviews_max_mb]" value="<?php echo esc_attr( (int) approach_lms_option( 'reviews_max_mb', 50 ) ); ?>" class="small-text">
						<p class="description"><?php echo esc_html( sprintf( /* translators: %d: megabytes */ __( 'Your server currently allows uploads up to %d MB, so students can never upload more than that. Students can always paste a YouTube or Vimeo link for longer videos. Photos: up to 4 per review, 5 MB each.', 'approach-courses' ), (int) floor( wp_max_upload_size() / MB_IN_BYTES ) ) ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<?php
		global $wpdb;
		$demo_rows = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . approach_lms_table( 'enrollments' ) . " WHERE source = 'demo'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( $demo_rows ) :
			?>
		<hr>
		<h2><?php esc_html_e( 'Demo enrollments', 'approach-courses' ); ?></h2>
		<p><?php echo esc_html( sprintf( /* translators: %d: number of enrollments */ _n( '%d free demo enrollment exists.', '%d free demo enrollments exist.', $demo_rows, 'approach-courses' ), $demo_rows ) ); ?> <?php esc_html_e( 'Before handing the site to your client, remove them so only real students remain. Student accounts are kept (delete them under Students if you want).', 'approach-courses' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Remove all demo enrollments and their lesson progress?', 'approach-courses' ) ); ?>')">
			<?php wp_nonce_field( 'approach_clear_demo' ); ?>
			<input type="hidden" name="action" value="approach_clear_demo">
			<?php submit_button( __( 'Remove all demo enrollments', 'approach-courses' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php endif; ?>

		<hr>
		<h2><?php esc_html_e( 'Starter content', 'approach-courses' ); ?></h2>
		<p><?php esc_html_e( 'Import your three existing courses (Individual Tax Return, Credit System, Pro Traders Hub) with their modules, lessons, prices and images. Existing courses are never duplicated. Lesson text is empty, so add it from each course editor.', 'approach-courses' ); ?></p>
		<form method="post">
			<?php wp_nonce_field( 'approach_import_sample' ); ?>
			<input type="hidden" name="approach_import" value="1">
			<?php submit_button( __( 'Import starter courses', 'approach-courses' ), 'secondary', 'submit', false ); ?>
		</form>

		<hr>
		<h2><?php esc_html_e( 'Shortcodes', 'approach-courses' ); ?></h2>
		<p><code>[approach_courses]</code> — <?php esc_html_e( 'a grid of all published courses with Enroll buttons.', 'approach-courses' ); ?></p>
		<p><code>[approach_reviews course="credit-system"]</code> — <?php esc_html_e( 'the reviews of one course on any page (reviews already show under each course in the grid above, and students get a Review button on their dashboard).', 'approach-courses' ); ?></p>
		<p><code>[approach_enroll course="credit-system" label="Enroll now"]</code> — <?php esc_html_e( 'a single Enroll button for any page, including Elementor (use the Shortcode widget).', 'approach-courses' ); ?></p>
	</div>
	<?php
}

/* ---- remove all demo enrollments (before going live) ---- */
add_action( 'admin_post_approach_clear_demo', function () {
	if ( ! current_user_can( approach_lms_cap() ) ) { wp_die( 'Not allowed.' ); }
	check_admin_referer( 'approach_clear_demo' );
	global $wpdb;
	$t    = approach_lms_table( 'enrollments' );
	$rows = $wpdb->get_results( "SELECT id, user_id, course_id FROM $t WHERE source = 'demo'" ); // phpcs:ignore WordPress.DB.PreparedSQL
	foreach ( (array) $rows as $r ) {
		// Keep progress when the same student also has a real (paid or manual) enrollment in that course.
		$other = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE user_id = %d AND course_id = %d AND source <> 'demo' AND status = 'active' LIMIT 1", $r->user_id, $r->course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		if ( ! $other ) {
			$wpdb->delete( approach_lms_table( 'progress' ), array( 'user_id' => (int) $r->user_id, 'course_id' => (int) $r->course_id ) );
		}
		$wpdb->delete( $t, array( 'id' => (int) $r->id ) );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=approach_course&page=approach-settings&demo_cleared=' . count( (array) $rows ) ) );
	exit;
} );

/* ---- reminder while the site is in demo mode ---- */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( approach_lms_cap() ) || ! approach_lms_demo_mode() ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen ) {
		return;
	}
	$show = in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) || 'approach_course' === $screen->post_type || false !== strpos( $screen->id, 'approach' );
	if ( ! $show ) {
		return;
	}
	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
		esc_html__( 'Approach LMS is in DEMO mode.', 'approach-courses' ),
		esc_html__( 'Students are enrolled for free and no money is collected. To receive real payments, add your Stripe secret key.', 'approach-courses' ),
		esc_url( admin_url( 'edit.php?post_type=approach_course&page=approach-settings' ) ),
		esc_html__( 'Open payment settings', 'approach-courses' )
	);
} );
