<?php
/**
 * Post Rejection Meta Box
 *
 * Allows admins to reject posts with reason.
 *
 * @package Airy_Frontend_Forms
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Class AFFCF_Rejection_Meta_Box
 *
 * Handles the rejection meta box in the post editor for admin post rejection.
 *
 * @since 1.0.0
 */
class AFFCF_Rejection_Meta_Box {
	use AFFCF_Singleton;

	/**
	 * Initialize
	 */
	protected function init() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_meta_box' ), 10, 2 );
		add_action( 'admin_post_affcf_reject_post', array( $this, 'handle_rejection' ) );

		// AJAX handler for rejection.
		add_action( 'wp_ajax_affcf_reject_post', array( $this, 'ajax_handle_rejection' ) );

		// Enqueue scripts.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue scripts
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_scripts( $hook ) {
		// Only load on post edit screens.
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'affcf-rejection-metabox',
			AFFCF_PLUGIN_URL . 'assets/js/admin/rejection-metabox.js',
			array( 'jquery' ),
			AFFCF_VERSION,
			true
		);

		wp_localize_script(
			'affcf-rejection-metabox',
			'affcfRejection',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'affcf_rejection_ajax' ),
				'strings' => array(
					'processing' => __( 'Processing...', 'airy-frontend-forms' ),
					'success'    => __( 'Post rejected successfully! Redirecting...', 'airy-frontend-forms' ),
					'error'      => __( 'Error: ', 'airy-frontend-forms' ),
					'confirm'    => __( 'Are you sure you want to reject this post?', 'airy-frontend-forms' ),
				),
			)
		);

		// Enqueue admin styles for the meta box.
		wp_enqueue_style(
			'affcf-rejection-metabox',
			AFFCF_PLUGIN_URL . 'assets/css/admin/admin-global.css',
			array(),
			AFFCF_VERSION
		);

		// Add inline styles for meta box.
		$inline_css = '
		.affcf-rejection-metabox .button-primary:hover {
			background: #b32d2e !important;
			border-color: #b32d2e !important;
		}';
		wp_add_inline_style( 'affcf-rejection-metabox', $inline_css );
	}

	/**
	 * Add meta box
	 */
	public function add_meta_box() {
		// Get all post types that might have forms.
		$post_types = get_post_types( array( 'public' => true ), 'names' );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'affcf_rejection',
				__( 'Frontend Form Rejection', 'airy-frontend-forms' ),
				array( $this, 'render_meta_box' ),
				$post_type,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render meta box
	 *
	 * @param WP_Post $post The post object.
	 */
	public function render_meta_box( $post ) {
		// Check if this post was submitted via our plugin.
		$form_id = get_post_meta( $post->ID, '_affcf_form_id', true );

		if ( ! $form_id ) {
			echo '<p style="color: #666;">' . esc_html__( 'This post was not submitted via Airy Forms.', 'airy-frontend-forms' ) . '</p>';
			return;
		}

		// Get form details.
		$form_repo = new AFFCF_Form_Repository();
		$form      = $form_repo->get_by_id( $form_id );

		if ( ! $form ) {
			/* translators: %d: form ID */
			echo '<p style="color: #d63638;">' . esc_html( sprintf( __( 'Form not found (ID: %d)', 'airy-frontend-forms' ), absint( $form_id ) ) ) . '</p>';
			return;
		}

		// Get rejection history.
		global $wpdb;
		$rejections_table = $wpdb->prefix . 'affcf_rejections';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, plugin-controlled
		$rejections = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.*, u.display_name as rejected_by_name
			 FROM {$rejections_table} r
			 LEFT JOIN {$wpdb->users} u ON r.rejected_by = u.ID
			 WHERE r.post_id = %d
			 ORDER BY r.rejected_at DESC",
				$post->ID
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

		// Nonce.
		wp_nonce_field( 'affcf_rejection_' . $post->ID, 'affcf_rejection_nonce' );

		?>
		<div class="affcf-rejection-metabox">
			
			<!-- Form Info -->
			<div class="affcf-form-info" style="margin-bottom: 15px; padding: 10px; background: #f0f6fc; border-left: 3px solid #2271b1;">
				<strong><?php esc_html_e( 'Submitted via:', 'airy-frontend-forms' ); ?></strong><br>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-add-form&action=edit&form_id=' . $form_id ) ); ?>">
					<?php echo esc_html( $form->form_name ); ?>
				</a>
			</div>
			
			<!-- Rejection History -->
			<?php if ( $rejections ) : ?>
				<div class="affcf-rejection-history" style="margin-bottom: 15px;">
					<h4 style="margin: 0 0 10px;"><?php esc_html_e( 'Rejection History', 'airy-frontend-forms' ); ?></h4>
					<?php foreach ( $rejections as $rejection ) : ?>
						<div class="affcf-rejection-item" style="margin-bottom: 10px; padding: 8px; background: #fff3cd; border-left: 3px solid #dba617;">
							<div style="font-size: 11px; color: #666; margin-bottom: 5px;">
								<strong><?php echo esc_html( $rejection->rejected_by_name ); ?></strong> 
								<?php esc_html_e( 'rejected', 'airy-frontend-forms' ); ?>
								<abbr title="<?php echo esc_attr( $rejection->rejected_at ); ?>">
									<?php
									echo esc_html( human_time_diff( strtotime( $rejection->rejected_at ), time() ) );
									?>
									<?php esc_html_e( 'ago', 'airy-frontend-forms' ); ?>
								</abbr>
								<?php if ( $rejection->notified ) : ?>
									<span style="color: #00712b;">✓ <?php esc_html_e( 'Notified', 'airy-frontend-forms' ); ?></span>
								<?php else : ?>
									<span style="color: #d63638;">✗ <?php esc_html_e( 'Not notified', 'airy-frontend-forms' ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $rejection->rejection_reason ) : ?>
								<div style="font-size: 12px; font-style: italic;">
									"<?php echo esc_html( $rejection->rejection_reason ); ?>"
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			
			<!-- Rejection Form -->
			<div class="affcf-rejection-form">
				<h4 style="margin: 0 0 10px;"><?php esc_html_e( 'Reject This Post', 'airy-frontend-forms' ); ?></h4>
				
				<div class="affcf-rejection-controls" data-post-id="<?php echo esc_attr( $post->ID ); ?>">
					<textarea name="rejection_reason" 
								id="affcf_rejection_reason" 
								rows="4" 
								style="width: 100%; margin-bottom: 10px;"
								placeholder="<?php esc_attr_e( 'Enter reason for rejection (will be sent to user)...', 'airy-frontend-forms' ); ?>"></textarea>
					
					<label style="display: block; margin-bottom: 10px;">
						<input type="checkbox" id="affcf_send_notification" value="1" checked>
						<?php esc_html_e( 'Send email notification to user', 'airy-frontend-forms' ); ?>
					</label>
					
					<button type="button" id="affcf_reject_post_btn" class="button button-primary button-large" style="width: 100%; background: #d63638; border-color: #d63638;">
						<span class="dashicons dashicons-dismiss" style="margin-top: 3px;"></span>
						<?php esc_html_e( 'Reject Post & Notify User', 'airy-frontend-forms' ); ?>
					</button>
					
					<p style="font-size: 12px; color: #666; margin: 10px 0 0;">
						<strong><?php esc_html_e( 'Note:', 'airy-frontend-forms' ); ?></strong> 
						<?php esc_html_e( 'The post will be moved to Draft status and the user will be notified so they can edit and resubmit.', 'airy-frontend-forms' ); ?>
					</p>
				</div>
			</div>
			
			<!-- Quick Actions -->
			<div class="affcf-quick-actions" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
				<h4 style="margin: 0 0 10px;"><?php esc_html_e( 'Quick Actions', 'airy-frontend-forms' ); ?></h4>
				<div style="display: flex; gap: 5px; flex-wrap: wrap;">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-submissions' ) ); ?>" class="button button-small">
						<?php esc_html_e( 'View All Submissions', 'airy-frontend-forms' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-add-form&action=edit&form_id=' . $form_id ) ); ?>" class="button button-small">
						<?php esc_html_e( 'Edit Form', 'airy-frontend-forms' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save meta box (not used, but required)
	 *
	 * @param int     $post_id The post ID.
	 * @param WP_Post $post    The post object.
	 */
	public function save_meta_box( $post_id, $post ) {
		// Not used - rejection is handled via separate action.
		unset( $post_id, $post );
	}

	/**
	 * Handle rejection
	 */
	public function handle_rejection() {
		// Verify nonce.
		if ( ! isset( $_POST['affcf_reject_nonce'] ) ) {
			wp_die( esc_html__( 'Security check failed.', 'airy-frontend-forms' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['affcf_reject_nonce'] ) ), 'affcf_reject_post_' . $post_id ) ) {
			wp_die( esc_html__( 'Security check failed.', 'airy-frontend-forms' ) );
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have permission to reject this post.', 'airy-frontend-forms' ) );
		}

		// Get post.
		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_die( esc_html__( 'Post not found.', 'airy-frontend-forms' ) );
		}

		// Get form.
		$form_id = get_post_meta( $post_id, '_affcf_form_id', true );
		if ( ! $form_id ) {
			wp_die( esc_html__( 'This post was not submitted via Airy Forms.', 'airy-frontend-forms' ) );
		}

		$form_repo = new AFFCF_Form_Repository();
		$form      = $form_repo->get_by_id( $form_id );

		if ( ! $form ) {
			wp_die( esc_html__( 'Form not found.', 'airy-frontend-forms' ) );
		}

		// Get rejection reason.
		$reason            = isset( $_POST['rejection_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rejection_reason'] ) ) : '';
		$send_notification = isset( $_POST['send_notification'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['send_notification'] ) );

		// Save rejection to database.
		global $wpdb;
		$rejections_table = $wpdb->prefix . 'affcf_rejections';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert, no WP API available
		$wpdb->insert(
			$rejections_table,
			array(
				'post_id'          => $post_id,
				'rejected_by'      => get_current_user_id(),
				'rejection_reason' => $reason,
				'rejected_at'      => current_time( 'mysql' ),
				'notified'         => $send_notification ? 1 : 0,
			),
			array( '%d', '%d', '%s', '%s', '%d' )
		);

		// Move post to draft status.
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);

		// Send email notification.
		if ( $send_notification ) {
			try {
				$email_manager = new AFFCF_Email_Manager();
				$email_manager->send_post_rejected(
					$post->post_author,
					$post_id,
					$reason,
					$form
				);
			} catch ( Exception $e ) {
				// Email failure should not block rejection - silently continue.
				unset( $e );
			}
		}

		// Redirect back to post editor with success message.
		wp_safe_redirect(
			add_query_arg(
				array(
					'post'           => $post_id,
					'action'         => 'edit',
					'affcf_rejected' => '1',
				),
				admin_url( 'post.php' )
			)
		);
		exit;
	}

	/**
	 * AJAX handler for rejection
	 */
	public function ajax_handle_rejection() {
		// Verify nonce.
		check_ajax_referer( 'affcf_rejection_ajax', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to reject this post.', 'airy-frontend-forms' ),
				)
			);
		}

		// Get post.
		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_send_json_error(
				array(
					'message' => __( 'Post not found.', 'airy-frontend-forms' ),
				)
			);
		}

		// Get form.
		$form_id = get_post_meta( $post_id, '_affcf_form_id', true );
		if ( ! $form_id ) {
			wp_send_json_error(
				array(
					'message' => __( 'This post was not submitted via Airy Forms.', 'airy-frontend-forms' ),
				)
			);
		}

		$form_repo = new AFFCF_Form_Repository();
		$form      = $form_repo->get_by_id( $form_id );

		if ( ! $form ) {
			wp_send_json_error(
				array(
					'message' => __( 'Form not found.', 'airy-frontend-forms' ),
				)
			);
		}

		// Get rejection reason.
		$reason            = isset( $_POST['rejection_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rejection_reason'] ) ) : '';
		$send_notification = isset( $_POST['send_notification'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['send_notification'] ) );

		// Save rejection to database.
		global $wpdb;
		$rejections_table = $wpdb->prefix . 'affcf_rejections';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert, no WP API available
		$result = $wpdb->insert(
			$rejections_table,
			array(
				'post_id'          => $post_id,
				'rejected_by'      => get_current_user_id(),
				'rejection_reason' => $reason,
				'rejected_at'      => current_time( 'mysql' ),
				'notified'         => $send_notification ? 1 : 0,
			),
			array( '%d', '%d', '%s', '%s', '%d' )
		);

		if ( false === $result ) {
			wp_send_json_error(
				array(
					'message' => __( 'Failed to save rejection record.', 'airy-frontend-forms' ),
				)
			);
		}

		// Move post to draft status.
		$update_result = wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			),
			true
		);

		if ( is_wp_error( $update_result ) ) {
			wp_send_json_error(
				array(
					'message' => $update_result->get_error_message(),
				)
			);
		}

		// Send email notification.
		$email_sent = false;
		if ( $send_notification ) {
			try {
				$email_manager = new AFFCF_Email_Manager();
				$email_manager->send_post_rejected(
					$post->post_author,
					$post_id,
					$reason,
					$form
				);
				$email_sent = true;
			} catch ( Exception $e ) {
				// Silently fail email - don't block rejection process.
				// Error is already handled by email manager.
				unset( $e ); // Suppress unused variable warning.
			}
		}

		// Success response.
		wp_send_json_success(
			array(
				'message'      => __( 'Post rejected successfully!', 'airy-frontend-forms' ),
				'email_sent'   => $email_sent,
				'redirect_url' => add_query_arg(
					array(
						'post'           => $post_id,
						'action'         => 'edit',
						'affcf_rejected' => '1',
					),
					admin_url( 'post.php' )
				),
			)
		);
	}
}