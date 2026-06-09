/**
 * Admin Global JavaScript
 *
 * @package Airy_Frontend_Forms
 */

(function($) {
	'use strict';
	
	/**
	 * Initialize admin functionality
	 */
	$(document).ready(function() {
		// Copy shortcode functionality
		initCopyShortcode();
		
		// Delete form confirmation
		initDeleteConfirmation();
		
		// Settings page functionality
		initSettingsPage();
	});
	
	/**
	 * Initialize copy shortcode buttons
	 */
	function initCopyShortcode() {
		$('.affcf-copy-shortcode').on('click', function(e) {
			e.preventDefault();
			
			var shortcode = $(this).data('shortcode');
			var $button = $(this);
			
			// Copy to clipboard
			navigator.clipboard.writeText(shortcode).then(function() {
				// Visual feedback
				$button.find('.dashicons')
					.removeClass('dashicons-clipboard')
					.addClass('dashicons-yes');
				$button.addClass('button-primary');
				
				// Reset after 2 seconds
				setTimeout(function() {
					$button.find('.dashicons')
						.removeClass('dashicons-yes')
						.addClass('dashicons-clipboard');
					$button.removeClass('button-primary');
				}, 2000);
			}).catch(function(err) {
				alert('Failed to copy shortcode. Please copy manually: ' + shortcode);
			});
		});
	}
	
	/**
	 * Initialize delete form confirmation
	 */
	function initDeleteConfirmation() {
		
		// Use event delegation to handle dynamically added elements
		$(document).on('click', '.affcf-delete-form', function(e) {
			e.preventDefault();
			
			
			if (!confirm(affcfAdmin.strings.confirmDelete)) {
				return;
			}
			
			var formId = $(this).data('form-id');
			var $row = $(this).closest('tr');
			
			
			// Show loading
			$row.css('opacity', '0.5');
			
			// Send AJAX request
			$.ajax({
				url: affcfAdmin.ajaxurl,
				type: 'POST',
				data: {
					action: 'affcf_delete_form',
					nonce: affcfAdmin.nonce,
					form_id: formId
				},
				success: function(response) {
					
					if (response.success) {
						// Remove row with animation
						$row.fadeOut(400, function() {
							$(this).remove();
							
							// Check if table is now empty
							if ($('.wp-list-table tbody tr').length === 0) {
								location.reload();
							}
						});
					} else {
						$row.css('opacity', '1');
						alert(response.data.message || affcfAdmin.strings.error);
					}
				},
				error: function(xhr, status, error) {
					$row.css('opacity', '1');
					alert(affcfAdmin.strings.error);
				}
			});
		});
		
		// Log how many delete buttons exist
		setTimeout(function() {
		}, 100);
	}
	
	/**
	 * Initialize settings page
	 */
	function initSettingsPage() {
		// Page type radio buttons
		$('input[name="dashboard_page_type"], input[name="submit_page_type"], input[name="edit_page_type"]').on('change', function() {
			var $radio = $(this);
			var pageType = $radio.attr('name').replace('_page_type', '');
			var $dropdown = $('select[name*="' + pageType + '"]');
			
			if ($radio.val() === 'custom') {
				$dropdown.prop('disabled', false);
			} else {
				$dropdown.prop('disabled', true);
			}
		});
		
		// Trigger on page load
		$('input[name="dashboard_page_type"]:checked, input[name="submit_page_type"]:checked, input[name="edit_page_type"]:checked').trigger('change');
	}
	
})(jQuery);
