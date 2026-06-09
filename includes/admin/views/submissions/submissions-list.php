<?php
/**
 * Submissions List Admin Page
 *
 * @package Airy_Frontend_Forms
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are local to the including method scope, not truly global.

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check permissions.
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'airy-frontend-forms' ) );
}
global $wpdb;
$submissions_table = $wpdb->prefix . 'affcf_submissions';
// Get filter parameters.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading GET parameters for filtering/pagination display only, not for actions
$filter_form = isset( $_GET['filter_form'] ) ? absint( wp_unslash( $_GET['filter_form'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$filter_user = isset( $_GET['filter_user'] ) ? absint( wp_unslash( $_GET['filter_user'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$filter_type = isset( $_GET['filter_type'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$filter_date = isset( $_GET['filter_date'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
// Pagination.
$current_page = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$items_per_page = 20;
$offset         = ( $current_page - 1 ) * $items_per_page;
// Build query.
$where = array( '1=1' );
if ( $filter_form ) {
	$where[] = $wpdb->prepare( 's.form_id = %d', $filter_form );
}
if ( $filter_user ) {
	$where[] = $wpdb->prepare( 's.user_id = %d', $filter_user );
}
if ( $filter_type ) {
	$where[] = $wpdb->prepare( 's.submission_type = %s', $filter_type );
}
if ( $filter_date ) {
	switch ( $filter_date ) {
		case 'today':
			$where[] = 'DATE(s.submission_date) = CURDATE()';
			break;
		case 'week':
			$where[] = 's.submission_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
			break;
		case 'month':
			$where[] = 's.submission_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
			break;
	}
}
$where_clause = implode( ' AND ', $where );
// Get total count.
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, $where_clause built from prepared statements above
$total = $wpdb->get_var( "SELECT COUNT(*) FROM {$submissions_table} s WHERE {$where_clause}" );
// Get submissions.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table names from $wpdb->prefix, $where_clause built from prepared statements above
$submissions = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT s.*,
		 p.post_title,
		 p.post_status,
		 u.display_name as user_name,
		 f.form_name
		 FROM {$submissions_table} s
		 LEFT JOIN {$wpdb->posts} p ON s.post_id = p.ID
		 LEFT JOIN {$wpdb->users} u ON s.user_id = u.ID
		 LEFT JOIN {$wpdb->prefix}affcf_forms f ON s.form_id = f.id
		 WHERE {$where_clause}
		 ORDER BY s.submission_date DESC
		 LIMIT %d OFFSET %d",
		$items_per_page,
		$offset
	)
);
// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
// Get all forms for filter.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Simple query for admin filter dropdown, no user input
$forms = $wpdb->get_results( "SELECT id, form_name FROM {$wpdb->prefix}affcf_forms ORDER BY form_name" );
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
// Calculate pagination.
$total_pages = ceil( $total / $items_per_page );
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Submissions', 'airy-frontend-forms' ); ?></h1>
	
	<hr class="wp-header-end">
	
	<!-- Stats Summary -->
	<div class="affcf-stats-summary" style="margin: 20px 0; display: flex; gap: 20px;">
		<?php
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Table name from $wpdb->prefix, simple statistics queries
		$stats = array(
			'total' => $wpdb->get_var( "SELECT COUNT(*) FROM {$submissions_table}" ),
			'today' => $wpdb->get_var( "SELECT COUNT(*) FROM {$submissions_table} WHERE DATE(submission_date) = CURDATE()" ),
			'week'  => $wpdb->get_var( "SELECT COUNT(*) FROM {$submissions_table} WHERE submission_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)" ),
			'month' => $wpdb->get_var( "SELECT COUNT(*) FROM {$submissions_table} WHERE submission_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)" ),
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		?>
		<div class="affcf-stat-box" style="background: #fff; padding: 15px 20px; border-left: 4px solid #2271b1; min-width: 150px;">
			<div style="font-size: 28px; font-weight: bold; color: #2271b1;"><?php echo esc_html( number_format( $stats['total'] ) ); ?></div>
			<div style="color: #666; margin-top: 5px;"><?php esc_html_e( 'Total Submissions', 'airy-frontend-forms' ); ?></div>
		</div>
		<div class="affcf-stat-box" style="background: #fff; padding: 15px 20px; border-left: 4px solid #00a32a; min-width: 150px;">
			<div style="font-size: 28px; font-weight: bold; color: #00a32a;"><?php echo esc_html( number_format( $stats['today'] ) ); ?></div>
			<div style="color: #666; margin-top: 5px;"><?php esc_html_e( 'Today', 'airy-frontend-forms' ); ?></div>
		</div>
		<div class="affcf-stat-box" style="background: #fff; padding: 15px 20px; border-left: 4px solid #dba617; min-width: 150px;">
			<div style="font-size: 28px; font-weight: bold; color: #dba617;"><?php echo esc_html( number_format( $stats['week'] ) ); ?></div>
			<div style="color: #666; margin-top: 5px;"><?php esc_html_e( 'Last 7 Days', 'airy-frontend-forms' ); ?></div>
		</div>
		<div class="affcf-stat-box" style="background: #fff; padding: 15px 20px; border-left: 4px solid #d63638; min-width: 150px;">
			<div style="font-size: 28px; font-weight: bold; color: #d63638;"><?php echo esc_html( number_format( $stats['month'] ) ); ?></div>
			<div style="color: #666; margin-top: 5px;"><?php esc_html_e( 'Last 30 Days', 'airy-frontend-forms' ); ?></div>
		</div>
	</div>
	
	<!-- Filters -->
	<div class="tablenav top">
		<form method="get" style="display: inline-flex; gap: 10px; align-items: center; margin-bottom: 10px;">
			<input type="hidden" name="page" value="affcf-submissions">
			
			<select name="filter_form" style="min-width: 200px;">
				<option value=""><?php esc_html_e( 'All Forms', 'airy-frontend-forms' ); ?></option>
				<?php foreach ( $forms as $form ) : ?>
					<option value="<?php echo absint( $form->id ); ?>" <?php selected( $filter_form, $form->id ); ?>>
						<?php echo esc_html( $form->form_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			
			<select name="filter_type" style="min-width: 150px;">
				<option value=""><?php esc_html_e( 'All Types', 'airy-frontend-forms' ); ?></option>
				<option value="new" <?php selected( $filter_type, 'new' ); ?>><?php esc_html_e( 'New', 'airy-frontend-forms' ); ?></option>
				<option value="edit" <?php selected( $filter_type, 'edit' ); ?>><?php esc_html_e( 'Edit', 'airy-frontend-forms' ); ?></option>
			</select>
			
			<select name="filter_date" style="min-width: 150px;">
				<option value=""><?php esc_html_e( 'All Time', 'airy-frontend-forms' ); ?></option>
				<option value="today" <?php selected( $filter_date, 'today' ); ?>><?php esc_html_e( 'Today', 'airy-frontend-forms' ); ?></option>
				<option value="week" <?php selected( $filter_date, 'week' ); ?>><?php esc_html_e( 'Last 7 Days', 'airy-frontend-forms' ); ?></option>
				<option value="month" <?php selected( $filter_date, 'month' ); ?>><?php esc_html_e( 'Last 30 Days', 'airy-frontend-forms' ); ?></option>
			</select>
			
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'airy-frontend-forms' ); ?></button>
			
			<?php if ( $filter_form || $filter_user || $filter_type || $filter_date ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-submissions' ) ); ?>" class="button">
					<?php esc_html_e( 'Clear Filters', 'airy-frontend-forms' ); ?>
				</a>
			<?php endif; ?>
			
			<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=affcf-submissions&action=export' ), 'export_submissions' ) ); ?>" 
				class="button button-primary" style="margin-left: auto;">
				<span class="dashicons dashicons-download" style="margin-top: 3px;"></span>
				<?php esc_html_e( 'Export CSV', 'airy-frontend-forms' ); ?>
			</a>
		</form>
	</div>
	
	<!-- Results count -->
	<div style="margin: 10px 0; color: #666;">
		<?php
		printf(
			esc_html(
				/* translators: %s: Number of submissions */
				_n(
					'Showing %s submission',
					'Showing %s submissions',
					$total,
					'airy-frontend-forms'
				)
			),
			esc_html( number_format( $total ) )
		);
		?>
	</div>
	
	<?php if ( empty( $submissions ) ) : ?>
		<div class="affcf-empty-state" style="text-align: center; padding: 60px 20px; background: #fff; border: 1px solid #c3c4c7;">
			<span class="dashicons dashicons-welcome-write-blog" style="font-size: 80px; width: 80px; height: 80px; color: #ddd;"></span>
			<h2><?php esc_html_e( 'No submissions yet', 'airy-frontend-forms' ); ?></h2>
			<p><?php esc_html_e( 'Submissions will appear here once users start submitting forms.', 'airy-frontend-forms' ); ?></p>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th style="width: 50px;"><?php esc_html_e( 'ID', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Post Title', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'User', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Form', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Type', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Status', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Date', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'IP Address', 'airy-frontend-forms' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'airy-frontend-forms' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $submissions as $submission ) : ?>
					<tr>
						<td><?php echo absint( $submission->id ); ?></td>
						<td>
							<strong>
								<?php if ( $submission->post_title ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( $submission->post_id ) ); ?>">
										<?php echo esc_html( $submission->post_title ); ?>
									</a>
								<?php else : ?>
									<em><?php esc_html_e( '(Post deleted)', 'airy-frontend-forms' ); ?></em>
								<?php endif; ?>
							</strong>
						</td>
						<td>
							<?php if ( $submission->user_name ) : ?>
								<a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $submission->user_id ) ); ?>">
									<?php echo esc_html( $submission->user_name ); ?>
								</a>
							<?php else : ?>
								<em><?php esc_html_e( '(User deleted)', 'airy-frontend-forms' ); ?></em>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $submission->form_name ) : ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-add-form&action=edit&form_id=' . $submission->form_id ) ); ?>">
									<?php echo esc_html( $submission->form_name ); ?>
								</a>
							<?php else : ?>
								<em><?php esc_html_e( '(Form deleted)', 'airy-frontend-forms' ); ?></em>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( 'new' === $submission->submission_type ) : ?>
								<span class="affcf-badge" style="background: #d5f0dd; color: #00712b; padding: 3px 8px; border-radius: 3px; font-size: 11px;">
									<?php esc_html_e( 'New', 'airy-frontend-forms' ); ?>
								</span>
							<?php else : ?>
								<span class="affcf-badge" style="background: #e5f5fa; color: #0071a1; padding: 3px 8px; border-radius: 3px; font-size: 11px;">
									<?php esc_html_e( 'Edit', 'airy-frontend-forms' ); ?>
								</span>
							<?php endif; ?>
						</td>
						<td>
							<?php
							$status_colors = array(
								'publish' => array(
									'bg'    => '#d5f0dd',
									'color' => '#00712b',
									'label' => __( 'Published', 'airy-frontend-forms' ),
								),
								'pending' => array(
									'bg'    => '#fcf3cf',
									'color' => '#94660c',
									'label' => __( 'Pending', 'airy-frontend-forms' ),
								),
								'draft'   => array(
									'bg'    => '#e5e5e5',
									'color' => '#555',
									'label' => __( 'Draft', 'airy-frontend-forms' ),
								),
								'trash'   => array(
									'bg'    => '#fbe4e5',
									'color' => '#901b1e',
									'label' => __( 'Trashed', 'airy-frontend-forms' ),
								),
							);

							// Handle deleted posts (post_status is null from LEFT JOIN when post is deleted).
							if ( null === $submission->post_status ) {
								$status_info = array(
									'bg'    => '#f0f0f1',
									'color' => '#646970',
									'label' => __( '(Post Deleted)', 'airy-frontend-forms' ),
								);
							} elseif ( isset( $status_colors[ $submission->post_status ] ) ) {
								// Use predefined status colors.
								$status_info = $status_colors[ $submission->post_status ];
							} else {
								// Unknown status - use default styling.
								$status_info = array(
									'bg'    => '#e5e5e5',
									'color' => '#555',
									'label' => ucfirst( $submission->post_status ),
								);
							}
							?>
							<span class="affcf-status-badge" style="background: <?php echo esc_attr( $status_info['bg'] ); ?>; color: <?php echo esc_attr( $status_info['color'] ); ?>; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">
								<?php echo esc_html( $status_info['label'] ); ?>
							</span>
						</td>
						<td>
							<abbr title="<?php echo esc_attr( $submission->submission_date ); ?>">
								<?php echo esc_html( human_time_diff( strtotime( $submission->submission_date ), time() ) . ' ' . __( 'ago', 'airy-frontend-forms' ) ); ?>
							</abbr>
						</td>
						<td>
							<code style="font-size: 11px;"><?php echo esc_html( $submission->ip_address ?? 'N/A' ); ?></code>
						</td>
						<td>
							<?php if ( $submission->post_id ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $submission->post_id ) ); ?>" class="button button-small">
									<?php esc_html_e( 'View Post', 'airy-frontend-forms' ); ?>
								</a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		
		<!-- Pagination -->
		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'prev_text' => __( '&laquo;', 'airy-frontend-forms' ),
								'next_text' => __( '&raquo;', 'airy-frontend-forms' ),
								'total'     => $total_pages,
								'current'   => $current_page,
							)
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
