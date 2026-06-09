<?php
/**
 * Forms list page
 *
 * @package Airy_Frontend_Forms
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Variables are local to the including method scope, not truly global.

// Security check.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// Check permissions.
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'airy-frontend-forms' ) );
}
// Get all forms.
$form_repo = new AFFCF_Form_Repository();
$forms     = $form_repo->get_all();
// Handle messages.
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading GET parameters to display success messages only
$message      = '';
$message_type = 'success';
if ( isset( $_GET['created'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = __( 'Form created successfully!', 'airy-frontend-forms' );
} elseif ( isset( $_GET['duplicated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = __( 'Form duplicated successfully!', 'airy-frontend-forms' );
} elseif ( isset( $_GET['deleted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = __( 'Form deleted successfully!', 'airy-frontend-forms' );
} elseif ( isset( $_GET['status_changed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = __( 'Form status updated!', 'airy-frontend-forms' );
} elseif ( isset( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$message = __( 'Form updated successfully!', 'airy-frontend-forms' );
}
// phpcs:enable WordPress.Security.NonceVerification.Recommended
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Airy Forms', 'airy-frontend-forms' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-add-form' ) ); ?>" class="page-title-action">
		<?php esc_html_e( 'Add New Form', 'airy-frontend-forms' ); ?>
	</a>
	
	<hr class="wp-header-end">
	
	<?php if ( $message ) : ?>
		<div class="notice notice-<?php echo esc_attr( $message_type ); ?> is-dismissible">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
	<?php endif; ?>
	
	<?php if ( empty( $forms ) ) : ?>
		<div class="affcf-empty-state">
			<div class="affcf-empty-state-icon">
				<span class="dashicons dashicons-feedback"></span>
			</div>
			<h2><?php esc_html_e( 'No forms yet', 'airy-frontend-forms' ); ?></h2>
			<p><?php esc_html_e( 'Create your first frontend submission form to get started!', 'airy-frontend-forms' ); ?></p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-add-form' ) ); ?>" class="button button-primary button-hero">
				<?php esc_html_e( 'Create Your First Form', 'airy-frontend-forms' ); ?>
			</a>
		</div>
	<?php else : ?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th class="manage-column column-primary" style="width: 25%;"><?php esc_html_e( 'Form Name', 'airy-frontend-forms' ); ?></th>
					<th class="manage-column" style="width: 20%;"><?php esc_html_e( 'Shortcode', 'airy-frontend-forms' ); ?></th>
					<th class="manage-column" style="width: 15%;"><?php esc_html_e( 'Post Type', 'airy-frontend-forms' ); ?></th>
					<th class="manage-column" style="width: 10%;"><?php esc_html_e( 'Status', 'airy-frontend-forms' ); ?></th>
					<th class="manage-column" style="width: 15%;"><?php esc_html_e( 'Created', 'airy-frontend-forms' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $forms as $form ) : ?>
					<tr>
						<td class="column-primary" data-colname="<?php esc_html_e( 'Form Name', 'airy-frontend-forms' ); ?>">
							<strong>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-forms&action=edit&form_id=' . $form->id ) ); ?>">
									<?php echo esc_html( $form->form_name ); ?>
								</a>
							</strong>
							<div class="row-actions">
								<span class="edit">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-forms&action=edit&form_id=' . $form->id ) ); ?>">
										<?php esc_html_e( 'Edit', 'airy-frontend-forms' ); ?>
									</a> |
								</span>
								<span class="duplicate">
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=affcf-forms&action=duplicate&form_id=' . $form->id ), 'duplicate-form-' . $form->id ) ); ?>">
										<?php esc_html_e( 'Duplicate', 'airy-frontend-forms' ); ?>
									</a> |
								</span>
								<span class="status">
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=affcf-forms&action=toggle_status&form_id=' . $form->id ), 'toggle-status-' . $form->id ) ); ?>">
										<?php echo ( 'active' === $form->status ) ? esc_html__( 'Deactivate', 'airy-frontend-forms' ) : esc_html__( 'Activate', 'airy-frontend-forms' ); ?>
									</a> |
								</span>
								<span class="trash">
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=affcf-forms&action=delete&form_id=' . $form->id ), 'delete-form-' . $form->id ) ); ?>" 
										class="submitdelete" 
										onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to delete this form? This action cannot be undone.', 'airy-frontend-forms' ) ); ?>');">
										<?php esc_html_e( 'Delete', 'airy-frontend-forms' ); ?>
									</a>
								</span>
			</div>
							<button type="button" class="toggle-row"><span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'airy-frontend-forms' ); ?></span></button>
						</td>
						<td data-colname="<?php esc_html_e( 'Shortcode', 'airy-frontend-forms' ); ?>">
							<code>[affcf_form id="<?php echo absint( $form->id ); ?>"]</code>
							<button type="button" 
									class="button button-small affcf-copy-shortcode" 
									data-shortcode='[affcf_form id="<?php echo absint( $form->id ); ?>"]'>
								<span class="dashicons dashicons-clipboard"></span>
								<?php esc_html_e( 'Copy', 'airy-frontend-forms' ); ?>
							</button>
						</td>
						<td data-colname="<?php esc_html_e( 'Post Type', 'airy-frontend-forms' ); ?>">
							<?php
							$post_type_obj = get_post_type_object( $form->post_type );
							echo $post_type_obj ? esc_html( $post_type_obj->labels->singular_name ) : esc_html( $form->post_type );
							?>
						</td>
						<td data-colname="<?php esc_html_e( 'Status', 'airy-frontend-forms' ); ?>">
							<?php if ( 'active' === $form->status ) : ?>
								<span class="affcf-badge affcf-badge-success">
									<?php esc_html_e( 'Active', 'airy-frontend-forms' ); ?>
								</span>
							<?php else : ?>
								<span class="affcf-badge affcf-badge-inactive">
									<?php esc_html_e( 'Inactive', 'airy-frontend-forms' ); ?>
								</span>
							<?php endif; ?>
						</td>
						<td data-colname="<?php esc_html_e( 'Created', 'airy-frontend-forms' ); ?>">
							<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $form->created_at ) ) ); ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
</style>
