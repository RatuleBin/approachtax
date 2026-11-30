<?php
/**
 * Admin: Approach LMS > Reviews. See every review, approve, feature or delete.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function approach_lms_reviews_pending_count() {
	global $wpdb;
	$t = approach_lms_table( 'reviews' );
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'pending'" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

add_action( 'admin_menu', function () {
	$pending = approach_lms_reviews_pending_count();
	$label   = __( 'Reviews', 'approach-courses' );
	if ( $pending ) {
		$label .= sprintf( ' <span class="awaiting-mod">%d</span>', $pending );
	}
	add_submenu_page( 'edit.php?post_type=approach_course', __( 'Reviews', 'approach-courses' ), $label, approach_lms_cap(), 'approach-reviews', 'approach_lms_page_reviews' );
} );

function approach_lms_reviews_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'post_type' => 'approach_course', 'page' => 'approach-reviews' ), $args ), admin_url( 'edit.php' ) );
}

function approach_lms_page_reviews() {
	if ( ! current_user_can( approach_lms_cap() ) ) { return; }
	global $wpdb;
	$t        = approach_lms_table( 'reviews' );
	$view     = ( isset( $_GET['view'] ) && 'pending' === $_GET['view'] ) ? 'pending' : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
	$course   = isset( $_GET['course'] ) ? (int) $_GET['course'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$paged    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$per_page = 20;

	$where = array( '1=1' );
	if ( 'pending' === $view ) {
		$where[] = "status = 'pending'";
	}
	if ( $course ) {
		$where[] = $wpdb->prepare( 'course_id = %d', $course );
	}
	$where_sql = implode( ' AND ', $where );
	$total     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $where_sql" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$rows      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $where_sql ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, ( $paged - 1 ) * $per_page ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$pending   = approach_lms_reviews_pending_count();
	$courses   = get_posts( array( 'post_type' => 'approach_course', 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	$notice    = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$messages  = array(
		'approve'  => __( 'Review approved.', 'approach-courses' ),
		'feature'  => __( 'Review featured. It now shows first.', 'approach-courses' ),
		'unfeature'=> __( 'Review is no longer featured.', 'approach-courses' ),
		'delete'   => __( 'Review deleted.', 'approach-courses' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reviews', 'approach-courses' ); ?></h1>
		<?php if ( isset( $messages[ $notice ] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $notice ] ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Reviews from students who paid for a course. The public sees them under each course. You can feature the best ones (they show first), approve pending ones, or delete any review.', 'approach-courses' ); ?>
			<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=approach_course&page=approach-settings' ) ); ?>"><?php esc_html_e( 'Review settings', 'approach-courses' ); ?></a></p>

		<ul class="subsubsub">
			<li><a href="<?php echo esc_url( approach_lms_reviews_admin_url( $course ? array( 'course' => $course ) : array() ) ); ?>" class="<?php echo 'all' === $view ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'approach-courses' ); ?></a> | </li>
			<li><a href="<?php echo esc_url( approach_lms_reviews_admin_url( array_filter( array( 'view' => 'pending', 'course' => $course ) ) ) ); ?>" class="<?php echo 'pending' === $view ? 'current' : ''; ?>"><?php esc_html_e( 'Waiting for approval', 'approach-courses' ); ?> <span class="count">(<?php echo (int) $pending; ?>)</span></a></li>
		</ul>

		<form method="get" style="float:right;margin:0 0 8px">
			<input type="hidden" name="post_type" value="approach_course">
			<input type="hidden" name="page" value="approach-reviews">
			<?php if ( 'pending' === $view ) : ?><input type="hidden" name="view" value="pending"><?php endif; ?>
			<select name="course" onchange="this.form.submit()">
				<option value="0"><?php esc_html_e( 'All courses', 'approach-courses' ); ?></option>
				<?php foreach ( $courses as $c ) : ?>
					<option value="<?php echo (int) $c->ID; ?>" <?php selected( $course, $c->ID ); ?>><?php echo esc_html( $c->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
		</form>

		<table class="wp-list-table widefat fixed striped" style="margin-top:12px;clear:both">
			<thead>
				<tr>
					<th style="width:15%"><?php esc_html_e( 'Student', 'approach-courses' ); ?></th>
					<th style="width:15%"><?php esc_html_e( 'Course', 'approach-courses' ); ?></th>
					<th style="width:9%"><?php esc_html_e( 'Rating', 'approach-courses' ); ?></th>
					<th><?php esc_html_e( 'Review', 'approach-courses' ); ?></th>
					<th style="width:11%"><?php esc_html_e( 'Media', 'approach-courses' ); ?></th>
					<th style="width:12%"><?php esc_html_e( 'Posted', 'approach-courses' ); ?></th>
					<th style="width:19%"><?php esc_html_e( 'Actions', 'approach-courses' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7"><?php echo 'pending' === $view ? esc_html__( 'Nothing is waiting for approval.', 'approach-courses' ) : esc_html__( 'No reviews yet.', 'approach-courses' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) :
				$user   = get_userdata( $r->user_id );
				$post   = get_post( $r->course_id );
				$video  = approach_lms_review_video_payload( $r );
				$images = approach_lms_review_image_paths( $r );
				$act    = function ( $do ) use ( $r ) {
					return wp_nonce_url( admin_url( 'admin-post.php?action=approach_review_action&do=' . $do . '&id=' . (int) $r->id ), 'approach_review_' . (int) $r->id );
				};
				?>
				<tr>
					<td>
						<strong><?php echo esc_html( $user ? $user->display_name : __( 'Former student', 'approach-courses' ) ); ?></strong>
						<?php if ( $user ) : ?><br><span style="color:#6e7781"><?php echo esc_html( $user->user_email ); ?></span><?php endif; ?>
					</td>
					<td><?php echo esc_html( $post ? $post->post_title : '—' ); ?></td>
					<td><span style="color:#b8860b;letter-spacing:1px"><?php echo esc_html( str_repeat( '★', (int) $r->rating ) . str_repeat( '☆', 5 - (int) $r->rating ) ); ?></span></td>
					<td>
						<?php if ( 'pending' === $r->status ) : ?><span style="display:inline-block;padding:1px 8px;border-radius:99px;background:#9a6700;color:#fff;font-size:11px;font-weight:600"><?php esc_html_e( 'Waiting for approval', 'approach-courses' ); ?></span> <?php endif; ?>
						<?php if ( $r->featured ) : ?><span style="display:inline-block;padding:1px 8px;border-radius:99px;background:#FF6652;color:#050D36;font-size:11px;font-weight:600"><?php esc_html_e( 'Featured', 'approach-courses' ); ?></span> <?php endif; ?>
						<div style="white-space:pre-wrap;word-break:break-word"><?php echo esc_html( wp_trim_words( (string) $r->body, 60 ) ); ?></div>
					</td>
					<td>
						<?php foreach ( $images as $i => $p ) : ?>
							<a href="<?php echo esc_url( approach_lms_review_upload_url( $p ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sprintf( /* translators: %d: photo number */ __( 'Photo %d', 'approach-courses' ), $i + 1 ) ); ?></a><br>
						<?php endforeach; ?>
						<?php if ( $video ) : ?>
							<a href="<?php echo esc_url( 'file' === $video['kind'] ? $video['src'] : $r->video_url ); ?>" target="_blank" rel="noopener"><?php echo 'file' === $video['kind'] ? esc_html__( 'Uploaded video', 'approach-courses' ) : esc_html__( 'Video link', 'approach-courses' ); ?></a>
						<?php endif; ?>
						<?php if ( ! $images && ! $video ) : ?>—<?php endif; ?>
					</td>
					<td><?php echo esc_html( approach_lms_local_date( $r->created_at ) ); ?></td>
					<td>
						<?php if ( 'pending' === $r->status ) : ?>
							<a class="button button-primary button-small" href="<?php echo esc_url( $act( 'approve' ) ); ?>"><?php esc_html_e( 'Approve', 'approach-courses' ); ?></a>
						<?php else : ?>
							<a class="button button-small" href="<?php echo esc_url( $act( $r->featured ? 'unfeature' : 'feature' ) ); ?>"><?php echo $r->featured ? esc_html__( 'Unfeature', 'approach-courses' ) : esc_html__( 'Feature', 'approach-courses' ); ?></a>
						<?php endif; ?>
						<a class="button button-small" style="color:#b32d2e;border-color:#b32d2e" href="<?php echo esc_url( $act( 'delete' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this review and its photos / video?', 'approach-courses' ) ); ?>')"><?php esc_html_e( 'Delete', 'approach-courses' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		$pages = (int) ceil( $total / $per_page );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array(
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $paged,
				'total'     => $pages,
				'prev_text' => '‹',
				'next_text' => '›',
			) ) ) . '</div></div>';
		}
		?>
	</div>
	<?php
}

add_action( 'admin_post_approach_review_action', function () {
	if ( ! current_user_can( approach_lms_cap() ) ) { wp_die( 'Not allowed.' ); }
	global $wpdb;
	$t  = approach_lms_table( 'reviews' );
	$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
	$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
	check_admin_referer( 'approach_review_' . $id );

	$course_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT course_id FROM $t WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	switch ( $do ) {
		case 'approve':
			$wpdb->update( $t, array( 'status' => 'published' ), array( 'id' => $id ) );
			break;
		case 'feature':
			$wpdb->update( $t, array( 'featured' => 1 ), array( 'id' => $id, 'status' => 'published' ) );
			break;
		case 'unfeature':
			$wpdb->update( $t, array( 'featured' => 0 ), array( 'id' => $id ) );
			break;
		case 'delete':
			approach_lms_review_delete( $id );
			break;
		default:
			wp_die( 'Unknown action.' );
	}
	if ( $course_id ) {
		approach_lms_review_summary( $course_id, true );
	}
	wp_safe_redirect( approach_lms_reviews_admin_url( array( 'done' => $do ) ) );
	exit;
} );
