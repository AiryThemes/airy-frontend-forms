<?php
/**
 * User Dashboard
 *
 * Displays user's submitted posts and drafts
 *
 * @package Airy_Frontend_Forms
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AFFCF_User_Dashboard
 *
 * Handles rendering of the user dashboard for managing posts and drafts.
 *
 * @since 1.0.0
 */
class AFFCF_User_Dashboard {

	/**
	 * Render dashboard
	 *
	 * @return string Dashboard HTML.
	 */
	public function render() {
		if ( ! is_user_logged_in() ) {
			return $this->render_login_message();
		}

		ob_start();
		?>
		<div class="affcf-dashboard">
			<?php $this->render_dashboard_header(); ?>
			<?php $this->render_dashboard_tabs(); ?>
			<?php $this->render_dashboard_content(); ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render login message
	 *
	 * @return string HTML.
	 */
	private function render_login_message() {
		ob_start();
		?>
		<div class="affcf-login-message">
			<p><?php esc_html_e( 'Please log in to view your dashboard.', 'airy-frontend-forms' ); ?></p>
			<a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="affcf-btn affcf-btn-primary">
				<?php esc_html_e( 'Log In', 'airy-frontend-forms' ); ?>
			</a>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render dashboard header
	 */
	private function render_dashboard_header() {
		$user = wp_get_current_user();
		?>
		<div class="affcf-dashboard-header">
			<h1>
			<?php
			/* translators: %s: user display name */
			printf( esc_html__( 'Welcome, %s', 'airy-frontend-forms' ), esc_html( $user->display_name ) );
			?>
			</h1>
			<p class="affcf-dashboard-intro">
				<?php esc_html_e( 'Manage your posts and drafts below.', 'airy-frontend-forms' ); ?>
			</p>
			
			<?php
			// Show success message if post was deleted.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter to display success message only
			if ( isset( $_GET['deleted'] ) && '1' === $_GET['deleted'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				echo '<div class="affcf-message affcf-message-success">' . esc_html__( 'Post deleted successfully!', 'airy-frontend-forms' ) . '</div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Render dashboard tabs
	 */
	private function render_dashboard_tabs() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for tab display only
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'posts'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="affcf-dashboard-tabs">
			<a href="?tab=posts" class="affcf-tab <?php echo 'posts' === $current_tab ? 'active' : ''; ?>">
				<?php esc_html_e( 'My Posts', 'airy-frontend-forms' ); ?>
				<span class="affcf-tab-count"><?php echo absint( $this->get_posts_count() ); ?></span>
			</a>
			<a href="?tab=drafts" class="affcf-tab <?php echo 'drafts' === $current_tab ? 'active' : ''; ?>">
				<?php esc_html_e( 'Drafts', 'airy-frontend-forms' ); ?>
				<span class="affcf-tab-count"><?php echo absint( $this->get_drafts_count() ); ?></span>
			</a>
		</div>
		<?php
	}

	/**
	 * Render dashboard content
	 */
	private function render_dashboard_content() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for tab display only
		$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'posts'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'drafts' === $current_tab ) {
			$this->render_drafts_tab();
		} else {
			$this->render_posts_tab();
		}
	}

	/**
	 * Render posts tab
	 */
	private function render_posts_tab() {
		$posts = $this->get_user_posts();

		?>
		<div class="affcf-dashboard-content affcf-posts-tab">
			<?php $this->render_posts_filters(); ?>
			
			<?php if ( empty( $posts ) ) : ?>
				<div class="affcf-empty-state">
					<div class="affcf-empty-icon">
						<span class="dashicons dashicons-edit-large"></span>
					</div>
					<h3><?php esc_html_e( 'No posts yet', 'airy-frontend-forms' ); ?></h3>
					<p><?php esc_html_e( 'You haven\'t submitted any posts yet.', 'airy-frontend-forms' ); ?></p>
					<?php $this->render_submit_button(); ?>
				</div>
			<?php else : ?>
				<div class="affcf-posts-table-wrapper">
					<?php $this->render_posts_table( $posts ); ?>
				</div>
				<?php $this->render_pagination(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render drafts tab
	 */
	private function render_drafts_tab() {
		$drafts = $this->get_user_drafts();

		?>
		<div class="affcf-dashboard-content affcf-drafts-tab">
			<?php if ( empty( $drafts ) ) : ?>
				<div class="affcf-empty-state">
					<div class="affcf-empty-icon">
						<span class="dashicons dashicons-media-document"></span>
					</div>
					<h3><?php esc_html_e( 'No drafts', 'airy-frontend-forms' ); ?></h3>
					<p><?php esc_html_e( 'You don\'t have any saved drafts.', 'airy-frontend-forms' ); ?></p>
					<?php $this->render_submit_button(); ?>
				</div>
			<?php else : ?>
				<div class="affcf-drafts-list">
					<?php $this->render_drafts_list( $drafts ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render posts filters
	 */
	private function render_posts_filters() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameters for filter display only
		$current_status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for filter display only
		$current_post_type = isset( $_GET['affcf_type'] ) ? sanitize_text_field( wp_unslash( $_GET['affcf_type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		?>
		<div class="affcf-posts-filters">
			<div class="affcf-filter-buttons">
				<a href="<?php echo esc_url( remove_query_arg( array( 'status', 'paged' ) ) ); ?>"
					class="affcf-filter-btn <?php echo 'all' === $current_status ? 'active' : ''; ?>">
					<?php esc_html_e( 'All', 'airy-frontend-forms' ); ?>
					<span class="count">(<?php echo absint( $this->get_posts_count() ); ?>)</span>
				</a>
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'status' => 'publish',
							'paged'  => false,
						)
					)
				);
				?>
							"
					class="affcf-filter-btn <?php echo 'publish' === $current_status ? 'active' : ''; ?>">
					<?php esc_html_e( 'Published', 'airy-frontend-forms' ); ?>
					<span class="count">(<?php echo absint( $this->get_posts_count( 'publish' ) ); ?>)</span>
				</a>
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'status' => 'pending',
							'paged'  => false,
						)
					)
				);
				?>
							"
					class="affcf-filter-btn <?php echo 'pending' === $current_status ? 'active' : ''; ?>">
					<?php esc_html_e( 'Pending', 'airy-frontend-forms' ); ?>
					<span class="count">(<?php echo absint( $this->get_posts_count( 'pending' ) ); ?>)</span>
				</a>
				<a href="
				<?php
				echo esc_url(
					add_query_arg(
						array(
							'status' => 'draft',
							'paged'  => false,
						)
					)
				);
				?>
							"
					class="affcf-filter-btn <?php echo 'draft' === $current_status ? 'active' : ''; ?>">
					<?php esc_html_e( 'Draft', 'airy-frontend-forms' ); ?>
					<span class="count">(<?php echo absint( $this->get_posts_count( 'draft' ) ); ?>)</span>
				</a>
			</div>

			<?php
			// Post type filters — only show if user has posts in multiple post types.
			$post_type_counts = $this->get_post_type_counts();
			if ( count( $post_type_counts ) > 1 ) :
				?>
				<div class="affcf-filter-buttons affcf-post-type-filters">
					<a href="<?php echo esc_url( remove_query_arg( array( 'affcf_type', 'paged' ) ) ); ?>"
						class="affcf-filter-btn <?php echo 'all' === $current_post_type ? 'active' : ''; ?>">
						<?php esc_html_e( 'All Types', 'airy-frontend-forms' ); ?>
					</a>
					<?php foreach ( $post_type_counts as $pt_slug => $pt_data ) : ?>
						<a href="
						<?php
						echo esc_url(
							add_query_arg(
								array(
									'affcf_type' => $pt_slug,
									'paged'      => false,
								)
							)
						);
						?>
						"
							class="affcf-filter-btn <?php echo $pt_slug === $current_post_type ? 'active' : ''; ?>">
							<?php echo esc_html( $pt_data['label'] ); ?>
							<span class="count">(<?php echo absint( $pt_data['count'] ); ?>)</span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="affcf-filter-actions">
				<?php $this->render_submit_button(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render posts table
	 *
	 * @param array $posts Posts.
	 */
	private function render_posts_table( $posts ) {
		?>
		<table class="affcf-posts-table">
			<thead>
				<tr>
					<th class="affcf-col-title"><?php esc_html_e( 'Title', 'airy-frontend-forms' ); ?></th>
					<th class="affcf-col-status"><?php esc_html_e( 'Status', 'airy-frontend-forms' ); ?></th>
					<th class="affcf-col-date"><?php esc_html_e( 'Date', 'airy-frontend-forms' ); ?></th>
					<th class="affcf-col-actions"><?php esc_html_e( 'Actions', 'airy-frontend-forms' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $posts as $post ) : ?>
					<tr>
						<td class="affcf-col-title">
							<strong><?php echo esc_html( $post->post_title ); ?></strong>
							<?php
							// Show post type label.
							$post_type_obj = get_post_type_object( $post->post_type );
							if ( $post_type_obj ) {
								echo ' <span class="affcf-post-type-badge">' . esc_html( $post_type_obj->labels->singular_name ) . '</span>';
							}

							// Check for rejection.
							global $wpdb;
							$rejections_table = $wpdb->prefix . 'affcf_rejections';
							// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, plugin-controlled
							$rejection = $wpdb->get_row(
								$wpdb->prepare(
									"SELECT rejection_reason, rejected_at, rejected_by
								 FROM {$rejections_table}
								 WHERE post_id = %d
								 ORDER BY rejected_at DESC
								 LIMIT 1",
									$post->ID
								)
							);
							// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

							if ( $rejection && 'draft' === $post->post_status ) :
								?>
								<div class="affcf-rejection-notice" style="margin-top: 8px; padding: 8px; background: #fff3cd; border-left: 3px solid #dba617; font-size: 13px;">
									<strong style="color: #94660c;">⚠️ <?php esc_html_e( 'Rejected', 'airy-frontend-forms' ); ?></strong><br>
									<?php if ( $rejection->rejection_reason ) : ?>
										<em style="color: #666;"><?php echo esc_html( $rejection->rejection_reason ); ?></em>
										<br>
									<?php endif; ?>
									<small style="color: #999;">
										<?php
										echo esc_html( human_time_diff( strtotime( $rejection->rejected_at ), time() ) );
										?>
										<?php esc_html_e( 'ago', 'airy-frontend-forms' ); ?>
									</small>
								</div>
								<?php
							endif;
							?>
							<?php if ( 'publish' === $post->post_status ) : ?>
								<br><a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" target="_blank" class="affcf-view-link">
									<?php esc_html_e( 'View', 'airy-frontend-forms' ); ?>
									<span class="dashicons dashicons-external"></span>
								</a>
							<?php endif; ?>
						</td>
						<td class="affcf-col-status">
							<?php echo wp_kses_post( $this->render_status_badge( $post->post_status ) ); ?>
						</td>
						<td class="affcf-col-date">
							<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $post->post_date ) ) ); ?>
						</td>
						<td class="affcf-col-actions">
							<?php echo wp_kses_post( $this->render_post_actions( $post ) ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render drafts list
	 *
	 * @param array $drafts Drafts.
	 */
	private function render_drafts_list( $drafts ) {
		?>
		<div class="affcf-drafts-grid">
			<?php foreach ( $drafts as $draft ) : ?>
				<?php
				$draft_data = json_decode( $draft->draft_data, true );
				$form_repo  = new AFFCF_Form_Repository();
				$form       = $form_repo->get_by_id( $draft->form_id );
				?>
				<div class="affcf-draft-card">
					<div class="affcf-draft-header">
						<h3 class="affcf-draft-title">
							<?php echo esc_html( $draft_data['post_title'] ?? __( 'Untitled Draft', 'airy-frontend-forms' ) ); ?>
						</h3>
						<span class="affcf-draft-form"><?php echo esc_html( $form->form_name ); ?></span>
					</div>
					<div class="affcf-draft-meta">
						<span class="affcf-draft-date">
							<span class="dashicons dashicons-clock"></span>
							<?php
							printf(
								/* translators: %s: human-readable time difference since last save */
								esc_html__( 'Last saved: %s', 'airy-frontend-forms' ),
								esc_html( human_time_diff( strtotime( $draft->last_saved ), time() ) )
							);
							?>
						</span>
					</div>
					<div class="affcf-draft-actions">
						<?php echo wp_kses_post( $this->render_draft_actions( $draft, $form ) ); ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render status badge
	 *
	 * @param string $status Post status.
	 * @return string HTML.
	 */
	private function render_status_badge( $status ) {
		$badges = array(
			'publish' => array(
				'label' => __( 'Published', 'airy-frontend-forms' ),
				'class' => 'success',
			),
			'pending' => array(
				'label' => __( 'Pending Review', 'airy-frontend-forms' ),
				'class' => 'warning',
			),
			'draft'   => array(
				'label' => __( 'Draft', 'airy-frontend-forms' ),
				'class' => 'info',
			),
			'trash'   => array(
				'label' => __( 'Trashed', 'airy-frontend-forms' ),
				'class' => 'danger',
			),
		);

		$badge = $badges[ $status ] ?? array(
			'label' => ucfirst( $status ),
			'class' => 'default',
		);

		return sprintf(
			'<span class="affcf-badge affcf-badge-%s">%s</span>',
			esc_attr( $badge['class'] ),
			esc_html( $badge['label'] )
		);
	}

	/**
	 * Render post actions
	 *
	 * @param object $post Post object.
	 * @return string HTML.
	 */
	private function render_post_actions( $post ) {
		$actions = array();

		// Get edit page.
		$pages        = get_option( 'affcf_default_pages', array() );
		$edit_page_id = ! empty( $pages['custom_edit_page_id'] )
			? $pages['custom_edit_page_id']
			: ( $pages['edit_page_id'] ?? 0 );

		// Edit link - Show for ALL statuses (pending, draft, AND published).
		// When editing a published post, it will go back to pending for re-review.
		if ( $edit_page_id ) {
			$edit_url  = add_query_arg( 'post_id', $post->ID, get_permalink( $edit_page_id ) );
			$actions[] = sprintf(
				'<a href="%s" class="affcf-action-link affcf-edit-link">%s</a>',
				esc_url( $edit_url ),
				__( 'Edit', 'airy-frontend-forms' )
			);
		}

		// View link - Only for published posts.
		if ( 'publish' === $post->post_status ) {
			$actions[] = sprintf(
				'<a href="%s" target="_blank" class="affcf-action-link affcf-view-link">%s</a>',
				esc_url( get_permalink( $post->ID ) ),
				__( 'View', 'airy-frontend-forms' )
			);
		}

		// Delete link - For pending/draft only (can't delete published posts from frontend).
		if ( in_array( $post->post_status, array( 'pending', 'draft' ), true ) ) {
			$delete_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'  => 'affcf_delete_post',
						'post_id' => $post->ID,
					),
					admin_url( 'admin-post.php' )
				),
				'affcf_delete_post_' . $post->ID
			);
			$actions[]  = sprintf(
				'<a href="%s" class="affcf-action-link affcf-delete-link" onclick="return confirm(\'%s\')">%s</a>',
				esc_url( $delete_url ),
				esc_js( __( 'Are you sure you want to delete this post?', 'airy-frontend-forms' ) ),
				__( 'Delete', 'airy-frontend-forms' )
			);
		}

		return implode( ' | ', $actions );
	}

	/**
	 * Render draft actions
	 *
	 * @param object $draft Draft object.
	 * @param object $form  Form object (used for future extensibility).
	 * @return string HTML.
	 */
	private function render_draft_actions( $draft, $form ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $form kept for future extensibility.
		$actions = array();

		// Get submit page.
		$pages          = get_option( 'affcf_default_pages', array() );
		$submit_page_id = ! empty( $pages['custom_submit_page_id'] )
			? $pages['custom_submit_page_id']
			: ( $pages['submit_page_id'] ?? 0 );

		if ( $submit_page_id ) {
			$continue_url = add_query_arg( 'draft_id', $draft->id, get_permalink( $submit_page_id ) );
			$actions[]    = sprintf(
				'<a href="%s" class="affcf-btn affcf-btn-primary">%s</a>',
				esc_url( $continue_url ),
				__( 'Continue Editing', 'airy-frontend-forms' )
			);
		}

		// Delete button.
		$actions[] = sprintf(
			'<button type="button" class="affcf-btn affcf-btn-danger affcf-delete-draft" data-draft-id="%d">%s</button>',
			$draft->id,
			__( 'Delete', 'airy-frontend-forms' )
		);

		return implode( ' ', $actions );
	}

	/**
	 * Render submit button
	 */
	private function render_submit_button() {
		$pages          = get_option( 'affcf_default_pages', array() );
		$submit_page_id = ! empty( $pages['custom_submit_page_id'] )
			? $pages['custom_submit_page_id']
			: ( $pages['submit_page_id'] ?? 0 );

		if ( $submit_page_id ) {
			printf(
				'<a href="%s" class="affcf-btn affcf-btn-primary">%s</a>',
				esc_url( get_permalink( $submit_page_id ) ),
				esc_html__( 'Submit New Post', 'airy-frontend-forms' )
			);
		}
	}

	/**
	 * Render pagination
	 */
	private function render_pagination() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for pagination display only
		$paged       = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$total_posts = $this->get_posts_count();
		$per_page    = 20;
		$total_pages = ceil( $total_posts / $per_page );

		if ( $total_pages <= 1 ) {
			return;
		}

		?>
		<div class="affcf-pagination">
			<?php if ( $paged > 1 ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'paged', $paged - 1 ) ); ?>" class="affcf-pagination-link affcf-prev">
					&laquo; <?php esc_html_e( 'Previous', 'airy-frontend-forms' ); ?>
				</a>
			<?php endif; ?>
			
			<span class="affcf-pagination-info">
				<?php
				/* translators: 1: current page number, 2: total pages */
				printf( esc_html__( 'Page %1$d of %2$d', 'airy-frontend-forms' ), absint( $paged ), absint( $total_pages ) );
				?>
			</span>
			
			<?php if ( $paged < $total_pages ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'paged', $paged + 1 ) ); ?>" class="affcf-pagination-link affcf-next">
					<?php esc_html_e( 'Next', 'airy-frontend-forms' ); ?> &raquo;
				</a>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Get user's posts
	 *
	 * @return array Posts.
	 */
	private function get_user_posts() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameters for pagination and filtering only
		$paged = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for filtering only
		$status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for post type filtering
		$post_type_filter = isset( $_GET['affcf_type'] ) ? sanitize_text_field( wp_unslash( $_GET['affcf_type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Determine post types for the query.
		$all_post_types = $this->get_form_post_types();
		if ( 'all' !== $post_type_filter && in_array( $post_type_filter, $all_post_types, true ) ) {
			$query_post_types = array( $post_type_filter );
		} else {
			$query_post_types = $all_post_types;
		}

		$args = array(
			'author'         => get_current_user_id(),
			'post_type'      => $query_post_types,
			'posts_per_page' => 20,
			'paged'          => $paged,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to filter posts created by this plugin
				array(
					'key'     => '_affcf_form_id',
					'compare' => 'EXISTS',
				),
			),
		);

		if ( 'all' !== $status ) {
			$args['post_status'] = $status;
		} else {
			$args['post_status'] = array( 'publish', 'pending', 'draft' );
		}

		$query = new WP_Query( $args );

		return $query->posts;
	}

	/**
	 * Get all post types used in forms
	 *
	 * @return array Post types.
	 */
	private function get_form_post_types() {
		// Get all forms.
		$form_repo = new AFFCF_Form_Repository();
		$forms     = $form_repo->get_all( array( 'status' => 'all' ) );

		// Collect unique post types.
		$post_types = array();
		foreach ( $forms as $form ) {
			if ( ! empty( $form->post_type ) && ! in_array( $form->post_type, $post_types, true ) ) {
				$post_types[] = $form->post_type;
			}
		}

		// If no forms or no post types found, default to 'post'.
		if ( empty( $post_types ) ) {
			$post_types = array( 'post' );
		}

		return $post_types;
	}

	/**
	 * Get user's drafts
	 *
	 * @return array Drafts.
	 */
	private function get_user_drafts() {
		$auto_save = AFFCF_Auto_Save::get_instance();
		return $auto_save->get_user_drafts( get_current_user_id() );
	}

	/**
	 * Get posts count
	 *
	 * @param string $status Post status.
	 * @return int Count.
	 */
	private function get_posts_count( $status = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for post type filtering
		$post_type_filter = isset( $_GET['affcf_type'] ) ? sanitize_text_field( wp_unslash( $_GET['affcf_type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Determine post types for the query.
		$all_post_types = $this->get_form_post_types();
		if ( 'all' !== $post_type_filter && in_array( $post_type_filter, $all_post_types, true ) ) {
			$query_post_types = array( $post_type_filter );
		} else {
			$query_post_types = $all_post_types;
		}

		$args = array(
			'author'         => get_current_user_id(),
			'post_type'      => $query_post_types,
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to count posts created by this plugin
				array(
					'key'     => '_affcf_form_id',
					'compare' => 'EXISTS',
				),
			),
		);

		if ( $status ) {
			$args['post_status'] = $status;
		} else {
			$args['post_status'] = array( 'publish', 'pending', 'draft' );
		}

		$query = new WP_Query( $args );

		return $query->found_posts;
	}

	/**
	 * Get post counts grouped by post type for the current user.
	 *
	 * @return array Associative array of post_type => array( 'label' => string, 'count' => int ).
	 */
	private function get_post_type_counts() {
		$all_post_types = $this->get_form_post_types();

		$args = array(
			'author'         => get_current_user_id(),
			'post_type'      => $all_post_types,
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to count posts per post type created by this plugin
				array(
					'key'     => '_affcf_form_id',
					'compare' => 'EXISTS',
				),
			),
		);

		$query  = new WP_Query( $args );
		$counts = array();

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post_id ) {
				$pt = get_post_type( $post_id );
				if ( ! isset( $counts[ $pt ] ) ) {
					$pt_obj        = get_post_type_object( $pt );
					$counts[ $pt ] = array(
						'label' => $pt_obj ? $pt_obj->labels->singular_name : $pt,
						'count' => 0,
					);
				}
				++$counts[ $pt ]['count'];
			}
		}

		return $counts;
	}

	/**
	 * Get drafts count
	 *
	 * @return int Count.
	 */
	private function get_drafts_count() {
		$drafts = $this->get_user_drafts();
		return count( $drafts );
	}
}