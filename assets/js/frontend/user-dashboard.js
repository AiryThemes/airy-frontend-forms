/**
 * User Dashboard Scripts
 *
 * @package Airy_Frontend_Forms
 */

(function($) {
	'use strict';
	
	const AFFCFDashboard = {
		
		/**
		 * Initialize
		 */
		init: function() {
			this.bindEvents();
		},
		
		/**
		 * Bind events
		 */
		bindEvents: function() {
			// Delete draft
			$(document).on('click', '.affcf-delete-draft', (e) => {
				e.preventDefault();
				this.deleteDraft($(e.currentTarget));
			});
		},
		
		/**
		 * Delete draft
		 *
		 * @param jQuery $button Button element
		 */
		deleteDraft: function($button) {
			const draftId = $button.data('draft-id');
			
			if (!confirm(affcfData.strings.confirmDeleteDraft || 'Are you sure you want to delete this draft?')) {
				return;
			}
			
			// Disable button
			$button.prop('disabled', true).text(affcfData.strings.deleting || 'Deleting...');
			
			// Send AJAX request
			$.ajax({
				url: affcfData.ajaxurl,
				type: 'POST',
				data: {
					action: 'affcf_delete_draft',
					nonce: affcfData.nonce,
					draft_id: draftId
				},
				success: (response) => {
					if (response.success) {
						// Remove draft card
						$button.closest('.affcf-draft-card').fadeOut(() => {
							$(this).remove();
							
							// Check if no more drafts
							if ($('.affcf-draft-card').length === 0) {
								location.reload();
							}
						});
					} else {
						alert(response.data.message || affcfData.strings.error || 'An error occurred.');
						$button.prop('disabled', false).text(affcfData.strings.delete || 'Delete');
					}
				},
				error: () => {
					alert(affcfData.strings.error || 'An error occurred.');
					$button.prop('disabled', false).text(affcfData.strings.delete || 'Delete');
				}
			});
		}
	};
	
	// Initialize when document is ready
	$(document).ready(function() {
		AFFCFDashboard.init();
	});
	
})(jQuery);
