<?php
/**
 * Settings page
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
// Get current tab.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading GET parameter for tab display only, not for actions
$current_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
// Handle form submission.
if ( isset( $_POST['submit'] ) ) {
	check_admin_referer( 'affcf_settings_' . $current_tab );

	// Get settings instance for sanitization.
	$settings = AFFCF_Settings::get_instance();

	// Save settings based on tab, using proper sanitization callbacks.
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- POST data sanitized via dedicated sanitize methods below
	switch ( $current_tab ) {
		case 'general':
			$sanitized_data = $settings->sanitize_general_settings( isset( $_POST['affcf_settings'] ) ? wp_unslash( $_POST['affcf_settings'] ) : array() );
			update_option( 'affcf_settings', $sanitized_data );
			break;
		case 'pages':
			$sanitized_data = $settings->sanitize_pages_settings( isset( $_POST['affcf_default_pages'] ) ? wp_unslash( $_POST['affcf_default_pages'] ) : array() );
			update_option( 'affcf_default_pages', $sanitized_data );
			break;
		case 'email':
			$sanitized_data = $settings->sanitize_email_templates( isset( $_POST['affcf_email_templates'] ) ? wp_unslash( $_POST['affcf_email_templates'] ) : array() );
			update_option( 'affcf_email_templates', $sanitized_data );
			break;
		case 'security':
			$sanitized_data = $settings->sanitize_security_settings( isset( $_POST['affcf_security_settings'] ) ? wp_unslash( $_POST['affcf_security_settings'] ) : array() );
			update_option( 'affcf_security_settings', $sanitized_data );
			break;
		case 'captcha':
			$sanitized_data = $settings->sanitize_captcha_settings( isset( $_POST['affcf_captcha_settings'] ) ? wp_unslash( $_POST['affcf_captcha_settings'] ) : array() );
			update_option( 'affcf_captcha_settings', $sanitized_data );
			break;
		case 'submission_limits':
			$sanitized_data = $settings->sanitize_submission_limits( isset( $_POST['affcf_submission_limits'] ) ? wp_unslash( $_POST['affcf_submission_limits'] ) : array() );
			update_option( 'affcf_submission_limits', $sanitized_data );
			break;
		case 'rate_limiting':
			$sanitized_data = $settings->sanitize_rate_limit_settings( isset( $_POST['affcf_rate_limit_settings'] ) ? wp_unslash( $_POST['affcf_rate_limit_settings'] ) : array() );
			update_option( 'affcf_rate_limit_settings', $sanitized_data );
			break;
	}
	// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'airy-frontend-forms' ) . '</p></div>';
}
// Get settings.
$general_settings    = get_option( 'affcf_settings', array() );
$pages_settings      = get_option( 'affcf_default_pages', array() );
$email_settings      = get_option( 'affcf_email_templates', array() );
$security_settings   = get_option( 'affcf_security_settings', array() );
$captcha_settings    = get_option( 'affcf_captcha_settings', array() );
$submission_limits   = get_option( 'affcf_submission_limits', array() );
$rate_limit_settings = get_option( 'affcf_rate_limit_settings', array() );
// Define tabs.
$settings_tabs = array(
	'general'           => __( 'General', 'airy-frontend-forms' ),
	'pages'             => __( 'Default Pages', 'airy-frontend-forms' ),
	'email'             => __( 'Email Templates', 'airy-frontend-forms' ),
	'security'          => __( 'Security', 'airy-frontend-forms' ),
	'captcha'           => __( 'CAPTCHA', 'airy-frontend-forms' ),
	'submission_limits' => __( 'Submission Limits', 'airy-frontend-forms' ),
	'rate_limiting'     => __( 'Rate Limiting', 'airy-frontend-forms' ),
);
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Airy Forms Settings', 'airy-frontend-forms' ); ?></h1>
	
	<!-- Tabs -->
	<h2 class="nav-tab-wrapper">
		<?php foreach ( $settings_tabs as $tab_key => $tab_label ) : ?>
			<a href="?page=affcf-settings&tab=<?php echo esc_attr( $tab_key ); ?>" 
				class="nav-tab <?php echo ( $current_tab === $tab_key ) ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $tab_label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>
	
	<form method="post" action="">
		<?php wp_nonce_field( 'affcf_settings_' . $current_tab ); ?>
		
		<?php if ( 'general' === $current_tab ) : ?>
			<!-- General Settings -->
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Auto-Save Drafts', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_settings[auto_save_enabled]" 
									value="1" 
									<?php checked( ! empty( $general_settings['auto_save_enabled'] ) ); ?>>
							<?php esc_html_e( 'Enable auto-save functionality', 'airy-frontend-forms' ); ?>
						</label>
						<br><br>
						<label>
							<?php esc_html_e( 'Auto-save interval (seconds):', 'airy-frontend-forms' ); ?>
							<input type="number" 
									name="affcf_settings[auto_save_interval]" 
									value="<?php echo esc_attr( $general_settings['auto_save_interval'] ?? 10 ); ?>" 
									min="5" 
									max="60" 
									class="small-text">
						</label>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Unique Titles', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_settings[enforce_unique_titles]" 
									value="1" 
									<?php checked( ! empty( $general_settings['enforce_unique_titles'] ) ); ?>>
							<?php esc_html_e( 'Enforce unique post titles', 'airy-frontend-forms' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Prevent duplicate post titles from being submitted', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Draft Cleanup', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<?php esc_html_e( 'Delete drafts older than', 'airy-frontend-forms' ); ?>
							<input type="number" 
									name="affcf_settings[draft_cleanup_days]" 
									value="<?php echo esc_attr( $general_settings['draft_cleanup_days'] ?? 30 ); ?>" 
									min="1" 
									max="365" 
									class="small-text">
							<?php esc_html_e( 'days', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Default Post Status', 'airy-frontend-forms' ); ?></th>
					<td>
						<select name="affcf_settings[default_post_status]">
							<option value="pending" <?php selected( $general_settings['default_post_status'] ?? 'pending', 'pending' ); ?>>
								<?php esc_html_e( 'Pending Review', 'airy-frontend-forms' ); ?>
							</option>
							<option value="draft" <?php selected( $general_settings['default_post_status'] ?? 'pending', 'draft' ); ?>>
								<?php esc_html_e( 'Draft', 'airy-frontend-forms' ); ?>
							</option>
						</select>
						<p class="description"><?php esc_html_e( 'Status for newly submitted posts', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Guest Submissions', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_settings[allow_guest_submissions]" 
									value="1" 
									<?php checked( ! empty( $general_settings['allow_guest_submissions'] ) ); ?>>
							<?php esc_html_e( 'Allow non-logged-in users to submit forms', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Allowed User Roles', 'airy-frontend-forms' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text">
								<span><?php esc_html_e( 'Allowed User Roles', 'airy-frontend-forms' ); ?></span>
							</legend>
							<?php
							// Get all WordPress roles except administrator (they always have permission).
							$all_roles        = wp_roles()->get_names();
							$allowed_roles    = $general_settings['allowed_submission_roles'] ?? array();
							$roles_to_display = array();

							// Remove administrator from the list (they always have permission).
							foreach ( $all_roles as $role_slug => $role_name ) {
								if ( 'administrator' !== $role_slug ) {
									$roles_to_display[ $role_slug ] = translate_user_role( $role_name );
								}
							}

							// Display checkboxes for each role.
							foreach ( $roles_to_display as $role_slug => $role_name ) :
								?>
								<label style="display: block; margin-bottom: 8px;">
									<input type="checkbox" 
											name="affcf_settings[allowed_submission_roles][]" 
											value="<?php echo esc_attr( $role_slug ); ?>"
											<?php checked( in_array( $role_slug, $allowed_roles, true ) ); ?>>
									<?php echo esc_html( $role_name ); ?>
								</label>
								<?php
							endforeach;
							?>
							<p class="description">
								<?php esc_html_e( 'Select which user roles can submit forms. Administrators always have permission. Note: Guest Submissions setting overrides these role settings.', 'airy-frontend-forms' ); ?>
							</p>
						</fieldset>
					</td>
				</tr>
			</table>
			
		<?php elseif ( 'pages' === $current_tab ) : ?>
			<!-- Pages Settings -->
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Dashboard Page', 'airy-frontend-forms' ); ?></th>
					<td>
						<?php
						$dashboard_page_id = $pages_settings['dashboard_page_id'] ?? 0;
						$custom_dashboard  = $pages_settings['custom_dashboard_page_id'] ?? 0;
						?>
						<p>
							<label>
								<input type="radio" 
										name="dashboard_page_type" 
										value="default" 
										<?php checked( empty( $custom_dashboard ) ); ?>>
								<?php esc_html_e( 'Use default page', 'airy-frontend-forms' ); ?>
							</label>
							<?php if ( $dashboard_page_id ) : ?>
								<br>
								<a href="<?php echo esc_url( get_permalink( $dashboard_page_id ) ); ?>" target="_blank">
									<?php echo esc_html( get_the_title( $dashboard_page_id ) ); ?>
								</a>
							<?php endif; ?>
						</p>
						<p>
							<label>
								<input type="radio" 
										name="dashboard_page_type" 
										value="custom" 
										<?php checked( ! empty( $custom_dashboard ) ); ?>>
								<?php esc_html_e( 'Use custom page', 'airy-frontend-forms' ); ?>
							</label>
							<br>
							<?php
							wp_dropdown_pages(
								array(
									'name'             => 'affcf_default_pages[custom_dashboard_page_id]',
									'selected'         => absint( $custom_dashboard ),
									'show_option_none' => esc_html__( 'Select a page', 'airy-frontend-forms' ),
								)
							);
							?>
						</p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Submit Page', 'airy-frontend-forms' ); ?></th>
					<td>
						<?php
						$submit_page_id = $pages_settings['submit_page_id'] ?? 0;
						$custom_submit  = $pages_settings['custom_submit_page_id'] ?? 0;
						?>
						<p>
							<label>
								<input type="radio" 
										name="submit_page_type" 
										value="default" 
										<?php checked( empty( $custom_submit ) ); ?>>
								<?php esc_html_e( 'Use default page', 'airy-frontend-forms' ); ?>
							</label>
							<?php if ( $submit_page_id ) : ?>
								<br>
								<a href="<?php echo esc_url( get_permalink( $submit_page_id ) ); ?>" target="_blank">
									<?php echo esc_html( get_the_title( $submit_page_id ) ); ?>
								</a>
							<?php endif; ?>
						</p>
						<p>
							<label>
								<input type="radio" 
										name="submit_page_type" 
										value="custom" 
										<?php checked( ! empty( $custom_submit ) ); ?>>
								<?php esc_html_e( 'Use custom page', 'airy-frontend-forms' ); ?>
							</label>
							<br>
							<?php
							wp_dropdown_pages(
								array(
									'name'             => 'affcf_default_pages[custom_submit_page_id]',
									'selected'         => absint( $custom_submit ),
									'show_option_none' => esc_html__( 'Select a page', 'airy-frontend-forms' ),
								)
							);
							?>
						</p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Edit Page', 'airy-frontend-forms' ); ?></th>
					<td>
						<?php
						$edit_page_id = $pages_settings['edit_page_id'] ?? 0;
						$custom_edit  = $pages_settings['custom_edit_page_id'] ?? 0;
						?>
						<p>
							<label>
								<input type="radio" 
										name="edit_page_type" 
										value="default" 
										<?php checked( empty( $custom_edit ) ); ?>>
								<?php esc_html_e( 'Use default page', 'airy-frontend-forms' ); ?>
							</label>
							<?php if ( $edit_page_id ) : ?>
								<br>
								<a href="<?php echo esc_url( get_permalink( $edit_page_id ) ); ?>" target="_blank">
									<?php echo esc_html( get_the_title( $edit_page_id ) ); ?>
								</a>
							<?php endif; ?>
						</p>
						<p>
							<label>
								<input type="radio" 
										name="edit_page_type" 
										value="custom" 
										<?php checked( ! empty( $custom_edit ) ); ?>>
								<?php esc_html_e( 'Use custom page', 'airy-frontend-forms' ); ?>
							</label>
							<br>
							<?php
							wp_dropdown_pages(
								array(
									'name'             => 'affcf_default_pages[custom_edit_page_id]',
									'selected'         => absint( $custom_edit ),
									'show_option_none' => esc_html__( 'Select a page', 'airy-frontend-forms' ),
								)
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			
		<?php elseif ( 'email' === $current_tab ) : ?>
			<!-- Email Settings -->
			<p class="description"><?php esc_html_e( 'Customize email notifications sent to users and administrators', 'airy-frontend-forms' ); ?></p>
			
			<div class="notice notice-success inline">
				<p>
					<strong><?php esc_html_e( 'Email Notifications Status:', 'airy-frontend-forms' ); ?></strong><br>
					✅ <?php esc_html_e( 'Email system is fully functional (submission received, published, rejected, admin notification)', 'airy-frontend-forms' ); ?>
				</p>
			</div>
			
			<h3><?php esc_html_e( 'Available Variables', 'airy-frontend-forms' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Use these variables in subject and message fields:', 'airy-frontend-forms' ); ?>
				<code>%username%</code>, <code>%user_email%</code>, <code>%post_title%</code>, 
				<code>%post_url%</code>, <code>%edit_link%</code>, <code>%rejection_reason%</code>, 
				<code>%site_name%</code>, <code>%site_url%</code>, <code>%submission_date%</code>, 
				<code>%admin_edit_link%</code>
			</p>
			
			<table class="form-table">
				<!-- Submission Received Email -->
				<tr>
					<th scope="row" colspan="2">
						<h3><?php esc_html_e( 'Submission Received (User)', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_email_templates[submission_received][enabled]" 
									value="1" 
									<?php checked( ! empty( $email_settings['submission_received']['enabled'] ) ); ?>>
							<?php esc_html_e( 'Send email when user submits a post', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Subject', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_email_templates[submission_received][subject]" 
								value="<?php echo esc_attr( $email_settings['submission_received']['subject'] ?? 'Your submission has been received' ); ?>" 
								class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Message', 'airy-frontend-forms' ); ?></th>
					<td>
						<textarea name="affcf_email_templates[submission_received][message]" 
									rows="8" 
									class="large-text"><?php echo esc_textarea( $email_settings['submission_received']['message'] ?? "Hello %username%,\n\nYour post \"%post_title%\" has been submitted successfully and is awaiting review.\n\nWe will notify you once it has been reviewed.\n\nThank you!" ); ?></textarea>
					</td>
				</tr>
				
				<!-- Post Published Email -->
				<tr>
					<th scope="row" colspan="2">
						<h3><?php esc_html_e( 'Post Published (User)', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_email_templates[post_published][enabled]" 
									value="1" 
									<?php checked( ! empty( $email_settings['post_published']['enabled'] ) ); ?>>
							<?php esc_html_e( 'Send email when post is published', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Subject', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_email_templates[post_published][subject]" 
								value="<?php echo esc_attr( $email_settings['post_published']['subject'] ?? 'Your post has been published' ); ?>" 
								class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Message', 'airy-frontend-forms' ); ?></th>
					<td>
						<textarea name="affcf_email_templates[post_published][message]" 
									rows="8" 
									class="large-text"><?php echo esc_textarea( $email_settings['post_published']['message'] ?? "Hello %username%,\n\nGreat news! Your post \"%post_title%\" has been published.\n\nView it here: %post_url%\n\nThank you!" ); ?></textarea>
					</td>
				</tr>
				
				<!-- Post Rejected Email -->
				<tr>
					<th scope="row" colspan="2">
						<h3><?php esc_html_e( 'Post Rejected (User)', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_email_templates[post_rejected][enabled]" 
									value="1" 
									<?php checked( ! empty( $email_settings['post_rejected']['enabled'] ) ); ?>>
							<?php esc_html_e( 'Send email when post is rejected', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Subject', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_email_templates[post_rejected][subject]" 
								value="<?php echo esc_attr( $email_settings['post_rejected']['subject'] ?? 'Your submission needs attention' ); ?>" 
								class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Message', 'airy-frontend-forms' ); ?></th>
					<td>
						<textarea name="affcf_email_templates[post_rejected][message]" 
									rows="8" 
									class="large-text"><?php echo esc_textarea( $email_settings['post_rejected']['message'] ?? "Hello %username%,\n\nYour post \"%post_title%\" could not be approved for the following reason:\n\n%rejection_reason%\n\nYou can edit and resubmit here: %edit_link%\n\nThank you!" ); ?></textarea>
					</td>
				</tr>
				
				<!-- Admin Notification Email -->
				<tr>
					<th scope="row" colspan="2">
						<h3><?php esc_html_e( 'Admin Notification', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_email_templates[admin_notification][enabled]" 
									value="1" 
									<?php checked( ! empty( $email_settings['admin_notification']['enabled'] ) ); ?>>
							<?php esc_html_e( 'Send email to admin on new submissions', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Subject', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_email_templates[admin_notification][subject]" 
								value="<?php echo esc_attr( $email_settings['admin_notification']['subject'] ?? 'New submission awaiting review' ); ?>" 
								class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Message', 'airy-frontend-forms' ); ?></th>
					<td>
						<textarea name="affcf_email_templates[admin_notification][message]" 
									rows="8" 
									class="large-text"><?php echo esc_textarea( $email_settings['admin_notification']['message'] ?? "A new post has been submitted:\n\nTitle: %post_title%\nAuthor: %username%\nSubmission Date: %submission_date%\n\nReview it here: %admin_edit_link%" ); ?></textarea>
					</td>
				</tr>
			</table>
			
		<?php elseif ( 'security' === $current_tab ) : ?>
			<!-- Security Settings -->
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Honeypot Protection', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_security_settings[enable_honeypot]" 
									value="1" 
									<?php checked( ! empty( $security_settings['enable_honeypot'] ) ); ?>>
							<?php esc_html_e( 'Enable honeypot field for spam protection', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'IP Logging', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_security_settings[enable_ip_logging]" 
									value="1" 
									<?php checked( ! empty( $security_settings['enable_ip_logging'] ) ); ?>>
							<?php esc_html_e( 'Log IP addresses for submissions', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
			</table>
			
		<?php elseif ( 'captcha' === $current_tab ) : ?>
			<!-- CAPTCHA Settings -->
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable CAPTCHA', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_captcha_settings[enabled]" 
									value="1" 
									<?php checked( ! empty( $captcha_settings['enabled'] ) ); ?>>
							<?php esc_html_e( 'Enable Google reCAPTCHA v3', 'airy-frontend-forms' ); ?>
						</label>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Site Key', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_captcha_settings[site_key]" 
								value="<?php echo esc_attr( $captcha_settings['site_key'] ?? '' ); ?>" 
								class="regular-text">
						<p class="description">
							<?php esc_html_e( 'Get your keys from', 'airy-frontend-forms' ); ?> 
							<a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA</a>
						</p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Secret Key', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="text" 
								name="affcf_captcha_settings[secret_key]" 
								value="<?php echo esc_attr( $captcha_settings['secret_key'] ?? '' ); ?>" 
								class="regular-text">
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Score Threshold', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_captcha_settings[score_threshold]" 
								value="<?php echo esc_attr( $captcha_settings['score_threshold'] ?? 0.5 ); ?>" 
								step="0.1" 
								min="0" 
								max="1" 
								class="small-text">
						<p class="description">
							<?php esc_html_e( 'Minimum score required (0.0 - 1.0). Default: 0.5', 'airy-frontend-forms' ); ?><br>
							<strong><?php esc_html_e( 'Score Guide:', 'airy-frontend-forms' ); ?></strong>
							0.9-1.0 = <?php esc_html_e( 'Very strict (may block some real users)', 'airy-frontend-forms' ); ?>,
							0.5-0.7 = <?php esc_html_e( 'Balanced (recommended)', 'airy-frontend-forms' ); ?>,
							0.0-0.4 = <?php esc_html_e( 'Lenient', 'airy-frontend-forms' ); ?>
						</p>
					</td>
				</tr>
				
				<tr>
					<th colspan="2">
						<h3><?php esc_html_e( 'Setup Instructions', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				
				<tr>
					<td colspan="2">
						<div style="background: #f0f0f1; padding: 15px; border-left: 4px solid #2271b1;">
							<p><strong><?php esc_html_e( 'How to Get reCAPTCHA v3 Keys:', 'airy-frontend-forms' ); ?></strong></p>
							<ol>
								<li><?php esc_html_e( 'Visit:', 'airy-frontend-forms' ); ?> <a href="https://www.google.com/recaptcha/admin" target="_blank">https://www.google.com/recaptcha/admin</a></li>
								<li><?php esc_html_e( 'Click "Register a new site"', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Enter a label for your site', 'airy-frontend-forms' ); ?></li>
								<li><strong><?php esc_html_e( 'Important: Select "reCAPTCHA v3" (NOT v2)', 'airy-frontend-forms' ); ?></strong></li>
								<li><?php esc_html_e( 'Add your domain(s)', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Accept terms and submit', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Copy the Site Key and Secret Key', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Paste them in the fields above', 'airy-frontend-forms' ); ?></li>
							</ol>
							
							<p><strong><?php esc_html_e( 'What is reCAPTCHA v3?', 'airy-frontend-forms' ); ?></strong></p>
							<p><?php esc_html_e( 'reCAPTCHA v3 is completely invisible to users. It analyzes user behavior and gives each submission a score (0.0 = likely bot, 1.0 = likely human). No annoying challenges or checkboxes!', 'airy-frontend-forms' ); ?></p>
						</div>
					</td>
				</tr>
			</table>
		<?php endif; ?>
		
		<!-- Submission Limits Tab -->
		<?php if ( 'submission_limits' === $current_tab ) : ?>
			<h2><?php esc_html_e( 'Submission Limits Configuration', 'airy-frontend-forms' ); ?></h2>
			<p><?php esc_html_e( 'Control how many times users can submit forms. Prevent spam and abuse.', 'airy-frontend-forms' ); ?></p>
			
			<table class="form-table">
				<tr>
					<th colspan="2">
						<h3><?php esc_html_e( 'Global Limits (All Forms)', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Global Limit', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_submission_limits[global_limit_enabled]" 
									value="1"
									<?php checked( ! empty( $submission_limits['global_limit_enabled'] ) ); ?>>
							<?php esc_html_e( 'Limit total submissions across all forms', 'airy-frontend-forms' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'When enabled, users cannot exceed this total across all forms combined.', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Maximum Total Submissions', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_submission_limits[global_limit_count]" 
								value="<?php echo esc_attr( $submission_limits['global_limit_count'] ?? 20 ); ?>" 
								min="1" 
								class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum submissions a user can make across all forms (e.g., 20).', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th colspan="2">
						<h3><?php esc_html_e( 'Time-Based Limits', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Time-Based Limits', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_submission_limits[time_based_enabled]" 
									value="1"
									<?php checked( ! empty( $submission_limits['time_based_enabled'] ) ); ?>>
							<?php esc_html_e( 'Limit submissions within a time period', 'airy-frontend-forms' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Restrict how many submissions users can make per day/week/month.', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Time Period', 'airy-frontend-forms' ); ?></th>
					<td>
						<select name="affcf_submission_limits[time_based_period]">
							<option value="day" <?php selected( $submission_limits['time_based_period'] ?? 'month', 'day' ); ?>>
								<?php esc_html_e( 'Daily', 'airy-frontend-forms' ); ?>
							</option>
							<option value="week" <?php selected( $submission_limits['time_based_period'] ?? 'month', 'week' ); ?>>
								<?php esc_html_e( 'Weekly', 'airy-frontend-forms' ); ?>
							</option>
							<option value="month" <?php selected( $submission_limits['time_based_period'] ?? 'month', 'month' ); ?>>
								<?php esc_html_e( 'Monthly', 'airy-frontend-forms' ); ?>
							</option>
						</select>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Maximum per Period', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_submission_limits[time_based_limit]" 
								value="<?php echo esc_attr( $submission_limits['time_based_limit'] ?? 10 ); ?>" 
								min="1" 
								class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum submissions allowed in the selected time period.', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th colspan="2">
						<h3><?php esc_html_e( 'Per-Form Limits', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				
				<tr>
					<td colspan="2">
						<p><?php esc_html_e( 'Set individual limits for specific forms below:', 'airy-frontend-forms' ); ?></p>
						
						<?php
						// Get all forms.
						global $wpdb;
						$forms_table = $wpdb->prefix . 'affcf_forms';
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, simple query
						$forms = $wpdb->get_results( "SELECT id, form_name FROM {$forms_table} ORDER BY form_name ASC" );
						if ( $forms ) :
							$per_form_limits = $submission_limits['per_form_limits'] ?? array();
							?>
							<table class="widefat striped">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Form Name', 'airy-frontend-forms' ); ?></th>
										<th><?php esc_html_e( 'Enable Limit', 'airy-frontend-forms' ); ?></th>
										<th><?php esc_html_e( 'Maximum Submissions', 'airy-frontend-forms' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $forms as $form ) : ?>
										<tr>
											<td><strong><?php echo esc_html( $form->form_name ); ?></strong></td>
											<td>
												<input type="checkbox" 
														name="affcf_submission_limits[per_form_limits][<?php echo absint( $form->id ); ?>][enabled]" 
														value="1"
														<?php checked( ! empty( $per_form_limits[ $form->id ]['enabled'] ) ); ?>>
											</td>
											<td>
												<input type="number" 
														name="affcf_submission_limits[per_form_limits][<?php echo absint( $form->id ); ?>][limit]" 
														value="<?php echo esc_attr( $per_form_limits[ $form->id ]['limit'] ?? 5 ); ?>" 
														min="1" 
														class="small-text">
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php else : ?>
							<p><em><?php esc_html_e( 'No forms found. Create a form first to set per-form limits.', 'airy-frontend-forms' ); ?></em></p>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		<?php endif; ?>
		
		<!-- Rate Limiting Tab -->
		<?php if ( 'rate_limiting' === $current_tab ) : ?>
			<h2><?php esc_html_e( 'Rate Limiting Configuration', 'airy-frontend-forms' ); ?></h2>
			<p><?php esc_html_e( 'Prevent spam attacks by limiting rapid submission attempts. Users who exceed limits will be temporarily locked out.', 'airy-frontend-forms' ); ?></p>
			
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Rate Limiting', 'airy-frontend-forms' ); ?></th>
					<td>
						<label>
							<input type="checkbox" 
									name="affcf_rate_limit_settings[enabled]" 
									value="1"
									<?php checked( ! empty( $rate_limit_settings['enabled'] ) ); ?>>
							<?php esc_html_e( 'Enable rate limiting protection', 'airy-frontend-forms' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Recommended: Keep this enabled to prevent spam attacks.', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Attempts Per Hour', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_rate_limit_settings[attempts_per_hour]" 
								value="<?php echo esc_attr( $rate_limit_settings['attempts_per_hour'] ?? 5 ); ?>" 
								min="1" 
								max="100"
								class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum submission attempts allowed per hour (recommended: 5-10).', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Attempts Per Day', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_rate_limit_settings[attempts_per_day]" 
								value="<?php echo esc_attr( $rate_limit_settings['attempts_per_day'] ?? 20 ); ?>" 
								min="1" 
								max="500"
								class="small-text">
						<p class="description"><?php esc_html_e( 'Maximum submission attempts allowed per day (recommended: 15-30).', 'airy-frontend-forms' ); ?></p>
					</td>
				</tr>
				
				<tr>
					<th scope="row"><?php esc_html_e( 'Lockout Duration', 'airy-frontend-forms' ); ?></th>
					<td>
						<input type="number" 
								name="affcf_rate_limit_settings[lockout_duration]" 
								value="<?php echo esc_attr( $rate_limit_settings['lockout_duration'] ?? 3600 ); ?>" 
								min="300" 
								max="86400"
								class="small-text">
						<span><?php esc_html_e( 'seconds', 'airy-frontend-forms' ); ?></span>
						<p class="description">
							<?php esc_html_e( 'How long users are locked out after exceeding hourly limit.', 'airy-frontend-forms' ); ?><br>
							<strong><?php esc_html_e( 'Common values:', 'airy-frontend-forms' ); ?></strong>
							1800 = 30 <?php esc_html_e( 'minutes', 'airy-frontend-forms' ); ?>,
							3600 = 1 <?php esc_html_e( 'hour', 'airy-frontend-forms' ); ?>,
							7200 = 2 <?php esc_html_e( 'hours', 'airy-frontend-forms' ); ?>
						</p>
					</td>
				</tr>
				
				<tr>
					<th colspan="2">
						<h3><?php esc_html_e( 'How It Works', 'airy-frontend-forms' ); ?></h3>
					</th>
				</tr>
				
				<tr>
					<td colspan="2">
						<div style="background: #f0f0f1; padding: 15px; border-left: 4px solid #2271b1;">
							<p><strong><?php esc_html_e( 'Rate Limiting Flow:', 'airy-frontend-forms' ); ?></strong></p>
							<ol>
								<li><?php esc_html_e( 'User submits form → Attempt counted', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'If hourly limit exceeded → User locked out for specified duration', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'If daily limit exceeded → User blocked until next day', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Logged-in users tracked by User ID', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Guests tracked by IP address + browser fingerprint', 'airy-frontend-forms' ); ?></li>
							</ol>
							
							<p><strong><?php esc_html_e( 'Example Configuration:', 'airy-frontend-forms' ); ?></strong></p>
							<ul>
								<li><?php esc_html_e( 'Hourly Limit: 5 attempts = Prevents rapid spam', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Daily Limit: 20 attempts = Prevents persistent attacks', 'airy-frontend-forms' ); ?></li>
								<li><?php esc_html_e( 'Lockout: 3600 seconds (1 hour) = Temporary ban', 'airy-frontend-forms' ); ?></li>
							</ul>
						</div>
					</td>
				</tr>
			</table>
		<?php endif; ?>
		
		<?php submit_button(); ?>
	</form>
</div>
