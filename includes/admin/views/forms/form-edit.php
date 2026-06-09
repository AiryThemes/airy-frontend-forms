<?php
/**
 * Edit Form Page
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
// Get form ID.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter to identify which form to edit
$form_id = isset( $_GET['form_id'] ) ? absint( wp_unslash( $_GET['form_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! $form_id ) {
	wp_die( esc_html__( 'Invalid form ID.', 'airy-frontend-forms' ) );
}
// Get form data.
$form_repo = new AFFCF_Form_Repository();
$form      = $form_repo->get_by_id( $form_id );
if ( ! $form ) {
	wp_die( esc_html__( 'Form not found.', 'airy-frontend-forms' ) );
}
// Handle error message.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter to display error message
$error_message = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<div class="wrap" id="affcf-form-builder">
	<h1><?php esc_html_e( 'Edit Form', 'airy-frontend-forms' ); ?></h1>
	
	<?php if ( $error_message ) : ?>
		<div class="notice notice-error is-dismissible">
			<p><?php echo esc_html( $error_message ); ?></p>
		</div>
	<?php endif; ?>
	
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="affcf-edit-form">
		<?php wp_nonce_field( 'affcf_update_form', 'affcf_form_nonce' ); ?>
		<input type="hidden" name="action" value="affcf_update_form">
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $form_id ); ?>">
		
		<!-- Basic Information -->
		<div class="affcf-form-section">
			<div class="affcf-form-section-header">
				<h2><?php esc_html_e( 'Basic Information', 'airy-frontend-forms' ); ?></h2>
			</div>
			<div class="affcf-form-section-body">
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="form_name"><?php esc_html_e( 'Form Name', 'airy-frontend-forms' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<input type="text" 
									name="form_name" 
									id="form_name" 
									class="regular-text" 
									value="<?php echo esc_attr( $form->form_name ); ?>"
									required>
							<p class="description"><?php esc_html_e( 'Give your form a descriptive name', 'airy-frontend-forms' ); ?></p>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label for="form_post_type"><?php esc_html_e( 'Post Type', 'airy-frontend-forms' ); ?> <span class="required">*</span></label>
						</th>
						<td>
							<select name="form_post_type" id="form_post_type" class="regular-text" required>
								<option value=""><?php esc_html_e( '-- Select Post Type --', 'airy-frontend-forms' ); ?></option>
								<?php
								$post_types = get_post_types(
									array(
										'public'  => true,
										'show_ui' => true,
									),
									'objects'
								);
								foreach ( $post_types as $post_type_obj ) :
									?>
									<option value="<?php echo esc_attr( $post_type_obj->name ); ?>" <?php selected( $form->post_type, $post_type_obj->name ); ?>>
										<?php echo esc_html( $post_type_obj->labels->singular_name ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Select the post type for submissions', 'airy-frontend-forms' ); ?></p>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label for="status"><?php esc_html_e( 'Status', 'airy-frontend-forms' ); ?></label>
						</th>
						<td>
							<select name="status" id="status">
								<option value="active" <?php selected( $form->status, 'active' ); ?>><?php esc_html_e( 'Active', 'airy-frontend-forms' ); ?></option>
								<option value="inactive" <?php selected( $form->status, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'airy-frontend-forms' ); ?></option>
							</select>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Shortcode', 'airy-frontend-forms' ); ?></label>
						</th>
						<td>
							<code>[affcf_form id="<?php echo esc_attr( $form_id ); ?>"]</code>
			<button type="button" class="button button-small affcf-copy-shortcode" data-shortcode='[affcf_form id="<?php echo esc_attr( $form_id ); ?>"]'>
								<?php esc_html_e( 'Copy', 'airy-frontend-forms' ); ?>
							</button>
							<p class="description"><?php esc_html_e( 'Use this shortcode on any page to display the form', 'airy-frontend-forms' ); ?></p>
						</td>
					</tr>
				</table>
			</div>
		</div>
		
		<!-- Field Groups Section -->
		<div class="affcf-form-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Field Groups & Fields', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Select which field groups and individual fields to include in this form. You can configure each field by clicking the settings icon.', 'airy-frontend-forms' ); ?></p>
				
				<div id="affcf-field-groups-container">
					<div class="affcf-loading">
						<span class="spinner is-active"></span>
						<p><?php esc_html_e( 'Loading field groups...', 'airy-frontend-forms' ); ?></p>
					</div>
				</div>
				
				<!-- Hidden input for field groups JSON -->
				<input type="hidden" name="field_groups_json" id="field_groups_json" value='<?php echo esc_attr( wp_json_encode( $form->field_groups ) ); ?>'>
			</div>
		</div>
		
		<!-- Default WordPress Fields -->
		<div class="affcf-form-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Default WordPress Fields', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Enable and configure default WordPress post fields', 'airy-frontend-forms' ); ?></p>
				
				<div class="affcf-default-fields-list" id="affcf-default-fields-list">
					<!-- Post Title -->
					<div class="affcf-default-field" data-field-name="post_title">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" id="default_field_post_title" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-editor-textcolor"></span>
								<strong><?php esc_html_e( 'Post Title', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="post_title_label" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Title', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Placeholder:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="post_title_placeholder" class="affcf-default-field-placeholder widefat" placeholder="<?php esc_attr_e( 'Enter title...', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" id="post_title_required" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea id="post_title_help" class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Post Content -->
					<div class="affcf-default-field" data-field-name="post_content">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" id="default_field_post_content" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-editor-alignleft"></span>
								<strong><?php esc_html_e( 'Post Content', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="post_content_label" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Content', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Editor Type:', 'airy-frontend-forms' ); ?></strong></label>
								<select id="post_content_editor_type" class="affcf-default-field-editor-type widefat">
									<option value="wysiwyg"><?php esc_html_e( 'WYSIWYG Editor', 'airy-frontend-forms' ); ?></option>
									<option value="textarea"><?php esc_html_e( 'Simple Textarea', 'airy-frontend-forms' ); ?></option>
								</select>
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" id="post_content_required" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea id="post_content_help" class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Post Excerpt -->
					<div class="affcf-default-field" data-field-name="post_excerpt">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" id="default_field_post_excerpt" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-editor-aligncenter"></span>
								<strong><?php esc_html_e( 'Post Excerpt', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="post_excerpt_label" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Excerpt', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Placeholder:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="post_excerpt_placeholder" class="affcf-default-field-placeholder widefat" placeholder="<?php esc_attr_e( 'Brief description...', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" id="post_excerpt_required" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea id="post_excerpt_help" class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Featured Image -->
					<div class="affcf-default-field" data-field-name="featured_image">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" id="default_field_featured_image" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-format-image"></span>
								<strong><?php esc_html_e( 'Featured Image', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" id="featured_image_label" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Featured Image', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" id="featured_image_required" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea id="featured_image_help" class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
				</div>
				
				<!-- Hidden input for default fields JSON -->
				<input type="hidden" name="default_fields_json" id="default_fields_json" value='<?php echo esc_attr( wp_json_encode( $form->default_fields ) ); ?>'>
			</div>
		</div>
		
		<!-- Taxonomies Section -->
		<div class="affcf-form-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Taxonomies', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Configure which taxonomies (categories, tags, etc.) to include in your form.', 'airy-frontend-forms' ); ?></p>
				
				<div id="affcf-taxonomies-container">
					<div class="affcf-loading">
						<span class="spinner is-active"></span>
						<p><?php esc_html_e( 'Loading taxonomies...', 'airy-frontend-forms' ); ?></p>
					</div>
				</div>
				
				<!-- Hidden input for taxonomies JSON -->
				<input type="hidden" name="taxonomies_json" id="taxonomies_json" value='<?php echo esc_attr( wp_json_encode( $form->taxonomies ) ); ?>'>
			</div>
		</div>
		
		<!-- Submit Buttons -->
		<p class="submit">
			<button type="submit" class="button button-primary button-large" name="update_form">
				<?php esc_html_e( 'Update Form', 'airy-frontend-forms' ); ?>
			</button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-forms' ) ); ?>" class="button button-large">
				<?php esc_html_e( 'Cancel', 'airy-frontend-forms' ); ?>
			</a>
		</p>
	</form>
</div>
