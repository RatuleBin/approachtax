<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Statistics screen: Total Sales, Total Orders, Total Courses, Total Students.
 *
 * Definitions (kept in line with the Students and Payments screens):
 * - Order  = a real paid enrollment (Stripe, amount > 0). Demo and manual enrollments never count.
 * - Sales  = money from orders that are still active. Refunded, disputed, pending and abandoned orders are excluded.
 * - Course = a published course.
 * - Student = anyone listed on the Students screen (has an enrollment record, or the Student role).
 */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=approach_course',
		__( 'Statistics', 'approach-courses' ),
		__( 'Statistics', 'approach-courses' ),
		approach_lms_cap(),
		'approach-statistics',
		'approach_lms_page_statistics'
	);
}, 9 );

/** Gather all statistics in one place. */
function approach_lms_get_statistics() {
	global $wpdb;
	$t = approach_lms_table( 'enrollments' );

	// Paid orders only: real money, not demo or manual enrollments.
	$paid = "amount > 0 AND source NOT IN ('demo','manual')";

	// Sales and orders, grouped by currency so mixed currencies are never added together.
	$rows = $wpdb->get_results( "SELECT currency, COUNT(*) AS orders, SUM(amount) AS sales FROM $t WHERE status = 'active' AND $paid GROUP BY currency ORDER BY sales DESC" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$sales  = array();
	$orders = 0;
	foreach ( (array) $rows as $r ) {
		$sales[ $r->currency ] = (int) $r->sales;
		$orders               += (int) $r->orders;
	}

	$refunded = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'refunded' AND $paid" ); // phpcs:ignore WordPress.DB.PreparedSQL

	// Courses.
	$counts = wp_count_posts( 'approach_course' );
	$courses_published = isset( $counts->publish ) ? (int) $counts->publish : 0;
	$courses_draft     = isset( $counts->draft ) ? (int) $counts->draft : 0;

	// Students: same set the Students screen lists (existing users only).
	$ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM $t WHERE user_id > 0" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$ids = array_map( 'intval', array_unique( array_merge( $ids, get_users( array( 'role' => 'approach_student', 'fields' => 'ID' ) ) ) ) );
	$students = 0;
	if ( $ids ) {
		$q        = new WP_User_Query( array( 'include' => $ids, 'fields' => 'ID', 'number' => 1, 'count_total' => true ) );
		$students = (int) $q->get_total();
	}
	$active_students = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM $t WHERE user_id > 0 AND status = 'active'" ); // phpcs:ignore WordPress.DB.PreparedSQL

	return array(
		'sales'             => $sales,
		'orders'            => $orders,
		'refunded'          => $refunded,
		'courses'           => $courses_published,
		'courses_draft'     => $courses_draft,
		'students'          => $students,
		'students_active'   => $active_students,
	);
}

function approach_lms_page_statistics() {
	if ( ! current_user_can( approach_lms_cap() ) ) { return; }
	$s = approach_lms_get_statistics();

	if ( $s['sales'] ) {
		$sales_html = '';
		foreach ( $s['sales'] as $cur => $minor ) {
			$sales_html .= '<div>' . esc_html( approach_lms_money( $minor, $cur ) ) . '</div>';
		}
	} else {
		$sales_html = '<div>' . esc_html( approach_lms_money( 0, approach_lms_default_currency() ) ) . '</div>';
	}

	$cards = array(
		array(
			'label' => __( 'Total Sales', 'approach-courses' ),
			'value' => $sales_html,
			'note'  => __( 'Paid orders, refunds excluded', 'approach-courses' ),
			'raw'   => true,
		),
		array(
			'label' => __( 'Total Orders', 'approach-courses' ),
			'value' => number_format_i18n( $s['orders'] ),
			/* translators: %s: number of refunded orders */
			'note'  => $s['refunded'] ? sprintf( __( '%s refunded not counted', 'approach-courses' ), number_format_i18n( $s['refunded'] ) ) : __( 'Completed paid orders', 'approach-courses' ),
		),
		array(
			'label' => __( 'Total Courses', 'approach-courses' ),
			'value' => number_format_i18n( $s['courses'] ),
			/* translators: %s: number of draft courses */
			'note'  => $s['courses_draft'] ? sprintf( __( 'Published, plus %s in draft', 'approach-courses' ), number_format_i18n( $s['courses_draft'] ) ) : __( 'Published courses', 'approach-courses' ),
		),
		array(
			'label' => __( 'Total Students', 'approach-courses' ),
			'value' => number_format_i18n( $s['students'] ),
			/* translators: %s: number of students with active access */
			'note'  => sprintf( __( '%s with active access', 'approach-courses' ), number_format_i18n( $s['students_active'] ) ),
		),
	);
	?>
	<style>
		.apl-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;max-width:1100px;margin-top:18px}
		.apl-stat{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:20px 22px;box-shadow:0 1px 1px rgba(0,0,0,.03)}
		.apl-stat__label{margin:0 0 8px;font-size:12px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#50575e}
		.apl-stat__value{font-size:32px;line-height:1.15;font-weight:700;color:#050D36;font-variant-numeric:tabular-nums}
		.apl-stat__value div+div{margin-top:2px}
		.apl-stat__note{margin:8px 0 0;font-size:12px;color:#646970}
	</style>
	<div class="wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Statistics', 'approach-courses' ); ?></h1>
		<hr class="wp-header-end">
		<div class="apl-stats">
			<?php foreach ( $cards as $c ) : ?>
				<div class="apl-stat">
					<p class="apl-stat__label"><?php echo esc_html( $c['label'] ); ?></p>
					<div class="apl-stat__value"><?php echo ! empty( $c['raw'] ) ? wp_kses_post( $c['value'] ) : esc_html( $c['value'] ); ?></div>
					<p class="apl-stat__note"><?php echo esc_html( $c['note'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="description" style="margin-top:16px"><?php esc_html_e( 'Demo and manual enrollments are not counted as sales or orders.', 'approach-courses' ); ?></p>
	</div>
	<?php
}
