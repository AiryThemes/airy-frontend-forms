<?php
/**
 * Add new form page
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
// Get field manager.
$fm         = AFFCF_Field_Manager::get_instance();
$post_types = $fm->get_available_post_types();
// Handle messages.
$message      = '';
$message_type = 'error';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter to display error message
if ( isset( $_GET['error'] ) ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter to display error message
	$message = sanitize_text_field( wp_unslash( $_GET['error'] ) );
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Add New Form', 'airy-frontend-forms' ); ?></h1>
	
	<?php if ( $message ) : ?>
		<div class="notice notice-<?php echo esc_attr( $message_type ); ?> is-dismissible">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
	<?php endif; ?>
	
	<?php if ( ! $fm->is_available() ) : ?>
		<div class="notice notice-error">
			<p>
				<strong><?php esc_html_e( 'ACF or SCF Required', 'airy-frontend-forms' ); ?></strong><br>
				<?php esc_html_e( 'Please install and activate either Advanced Custom Fields (ACF) or Secure Custom Fields (SCF) to use the form builder.', 'airy-frontend-forms' ); ?>
			</p>
		</div>
	<?php endif; ?>
	
	<form method="post" action="" id="affcf-form-builder" class="affcf-form-builder">
		<?php wp_nonce_field( 'affcf_create_form', 'affcf_form_nonce' ); ?>
		
		<!-- Basic Information -->
		<div class="affcf-form-section">
			<h2><?php esc_html_e( 'Basic Information', 'airy-frontend-forms' ); ?></h2>
			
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
								required 
								placeholder="<?php esc_attr_e( 'e.g., Business Listing Submission', 'airy-frontend-forms' ); ?>">
						<p class="description"><?php esc_html_e( 'A descriptive name for your form', 'airy-frontend-forms' ); ?></p>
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
								<option value="<?php echo esc_attr( $post_type_obj->name ); ?>">
									<?php echo esc_html( $post_type_obj->labels->singular_name ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Select the post type for submissions', 'airy-frontend-forms' ); ?></p>
						
					</td>
				</tr>
				
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Form Status', 'airy-frontend-forms' ); ?></label>
					</th>
					<td>
						<label>
							<input type="radio" name="status" value="active" checked>
							<?php esc_html_e( 'Active', 'airy-frontend-forms' ); ?>
						</label>
						&nbsp;&nbsp;
						<label>
							<input type="radio" name="status" value="inactive">
							<?php esc_html_e( 'Inactive', 'airy-frontend-forms' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Inactive forms will not be displayed on the frontend', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
			</table>
		</div>
		
		<!-- Field Groups Section -->
		<div class="affcf-form-section" id="field-groups-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Field Groups & Fields', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Select which field groups and individual fields to include in this form. You can configure each field by clicking the settings icon.', 'airy-frontend-forms' ); ?></p>
				
				<div id="affcf-field-groups-container">
					<p class="description"><?php esc_html_e( 'Select a post type above to load field groups.', 'airy-frontend-forms' ); ?></p>
				</div>
				
				<!-- Hidden input for field groups JSON -->
				<input type="hidden" name="field_groups_json" id="field_groups_json" value="">
			</div>
		</div>
		
		<!-- Taxonomies Section -->
		<div class="affcf-form-section" id="taxonomies-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Taxonomies', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Configure which taxonomies (categories, tags, etc.) to include in your form.', 'airy-frontend-forms' ); ?></p>
				
				<div id="affcf-taxonomies-container">
					<p class="description"><?php esc_html_e( 'Select a post type above to load taxonomies.', 'airy-frontend-forms' ); ?></p>
				</div>
				
				<!-- Hidden input for taxonomies JSON -->
				<input type="hidden" name="taxonomies_json" id="taxonomies_json" value="">
			</div>
		</div>
		
		<!-- Default WordPress Fields -->
		<div class="affcf-form-section">
			<div class="affcf-form-section-header">
				<h3><?php esc_html_e( 'Default WordPress Fields', 'airy-frontend-forms' ); ?></h3>
			</div>
			<div class="affcf-form-section-body">
				<p class="description"><?php esc_html_e( 'Enable and configure default WordPress post fields', 'airy-frontend-forms' ); ?></p>
				
				<div class="affcf-default-fields-list">
					<!-- Post Title -->
					<div class="affcf-default-field" data-field-name="post_title">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" class="affcf-default-field-checkbox" value="1" checked>
								<span class="dashicons dashicons-editor-textcolor"></span>
								<strong><?php esc_html_e( 'Post Title', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: block;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Title', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Placeholder:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-placeholder widefat" placeholder="<?php esc_attr_e( 'Enter title...', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" class="affcf-default-field-required" checked>
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Post Content -->
					<div class="affcf-default-field" data-field-name="post_content">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-editor-alignleft"></span>
								<strong><?php esc_html_e( 'Post Content', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Content', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Editor Type:', 'airy-frontend-forms' ); ?></strong></label>
								<select class="affcf-default-field-editor-type widefat">
									<option value="wysiwyg"><?php esc_html_e( 'WYSIWYG Editor', 'airy-frontend-forms' ); ?></option>
									<option value="textarea"><?php esc_html_e( 'Simple Textarea', 'airy-frontend-forms' ); ?></option>
								</select>
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Post Excerpt -->
					<div class="affcf-default-field" data-field-name="post_excerpt">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-editor-aligncenter"></span>
								<strong><?php esc_html_e( 'Post Excerpt', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Excerpt', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Placeholder:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-placeholder widefat" placeholder="<?php esc_attr_e( 'Brief description...', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
					
					<!-- Featured Image -->
					<div class="affcf-default-field" data-field-name="featured_image">
						<div class="affcf-default-field-header">
							<label>
								<input type="checkbox" class="affcf-default-field-checkbox" value="1">
								<span class="dashicons dashicons-format-image"></span>
								<strong><?php esc_html_e( 'Featured Image', 'airy-frontend-forms' ); ?></strong>
							</label>
						</div>
						<div class="affcf-field-settings-panel affcf-default-field-settings" style="display: none;">
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Custom Label:', 'airy-frontend-forms' ); ?></strong></label>
								<input type="text" class="affcf-default-field-label widefat" placeholder="<?php esc_attr_e( 'Featured Image', 'airy-frontend-forms' ); ?>">
							</div>
							<div class="affcf-setting-row">
								<label>
									<input type="checkbox" class="affcf-default-field-required">
									<strong><?php esc_html_e( 'Required', 'airy-frontend-forms' ); ?></strong>
								</label>
							</div>
							<div class="affcf-setting-row">
								<label><strong><?php esc_html_e( 'Help Text:', 'airy-frontend-forms' ); ?></strong></label>
								<textarea class="affcf-default-field-help widefat" rows="2" placeholder="<?php esc_attr_e( 'Additional instructions...', 'airy-frontend-forms' ); ?>"></textarea>
							</div>
						</div>
					</div>
				</div>
				
				<!-- Hidden input for default fields JSON -->
				<input type="hidden" name="default_fields_json" id="default_fields_json" value="">
			</div>
		</div>
		
		<!-- Form Behavior -->
		<div class="affcf-form-section">
			<h2><?php esc_html_e( 'Form Behavior', 'airy-frontend-forms' ); ?></h2>
			
			<table class="form-table">
				<tr>
					<th scope="row">
						<label for="submit_button_text"><?php esc_html_e( 'Submit Button Text', 'airy-frontend-forms' ); ?></label>
					</th>
					<td>
						<input type="text" 
								name="settings[submit_button_text]" 
								id="submit_button_text" 
								class="regular-text" 
								value="<?php esc_attr_e( 'Submit for Review', 'airy-frontend-forms' ); ?>" 
								placeholder="<?php esc_attr_e( 'Submit for Review', 'airy-frontend-forms' ); ?>">
					</td>
				</tr>
				
				<tr>
					<th scope="row">
						<label for="success_message"><?php esc_html_e( 'Success Message', 'airy-frontend-forms' ); ?></label>
					</th>
					<td>
						<textarea name="settings[success_message]" 
									id="success_message" 
									rows="3" 
									class="large-text"
									placeholder="<?php esc_attr_e( 'Your post has been submitted and is awaiting review.', 'airy-frontend-forms' ); ?>"><?php esc_html_e( 'Your post has been submitted and is awaiting review.', 'airy-frontend-forms' ); ?></textarea>
					</td>
				</tr>
			</table>
		</div>
		
		<!-- Submit Buttons -->
		<p class="submit">
			<button type="submit" class="button button-primary button-large" name="create_form">
				<?php esc_html_e( 'Create Form', 'airy-frontend-forms' ); ?>
			</button>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=affcf-forms' ) ); ?>" class="button button-large">
				<?php esc_html_e( 'Cancel', 'airy-frontend-forms' ); ?>
			</a>
		</p>
	</form>
</div>
