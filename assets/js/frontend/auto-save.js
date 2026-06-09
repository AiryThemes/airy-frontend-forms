/**
 * Airy Frontend Forms - Auto Save
 * 
 * @package Airy_Frontend_Forms
 */

(function($) {
	'use strict';
	
	const AFFCFAutoSave = {
		
		/**
		 * Auto-save interval ID
		 */
		intervalId: null,
		
		/**
		 * Last saved data hash
		 */
		lastSavedHash: null,
		
		/**
		 * Is saving in progress
		 */
		isSaving: false,
		
		/**
		 * Initialize
		 */
		init: function() {
			
			if (typeof affcfData === 'undefined') {
				return;
			}
			
			// Only initialize if auto-save is enabled
			if (!affcfData.autoSaveEnabled) {
				return;
			}
			
			// Start auto-save
			this.startAutoSave();
			
			// Show draft indicator
			this.showDraftIndicator();
			
			// Load existing draft
			this.loadDraft();
			
			// Bind events
			this.bindEvents();
			
		},
		
		/**
		 * Bind events
		 */
		bindEvents: function() {
			// Manual save button
			$(document).on('click', '.affcf-save-draft', (e) => {
				e.preventDefault();
				this.saveDraft(true); // Force save
			});
			
			// Before leaving page
			$(window).on('beforeunload', (e) => {
				if (this.hasUnsavedChanges()) {
					return affcfData.strings.unsavedChanges || 'You have unsaved changes.';
				}
			});
		},
		
		/**
		 * Start auto-save interval
		 */
		startAutoSave: function() {
			const interval = affcfData.autoSaveInterval * 1000 || 10000; // Default 10 seconds
			
			
			this.intervalId = setInterval(() => {
				this.saveDraft();
			}, interval);
			
		},
		
		/**
		 * Stop auto-save
		 */
		stopAutoSave: function() {
			if (this.intervalId) {
				clearInterval(this.intervalId);
				this.intervalId = null;
			}
		},
		
		/**
		 * Save draft
		 *
		 * @param bool forceSave Force save even if no changes
		 */
		saveDraft: function(forceSave = false) {
			
			const $form = $('.affcf-form');
			
			if ($form.length === 0) {
				return;
			}
			
			
			// Don't save if currently loading a draft to prevent conflicts
			// This prevents auto-save from interfering with checkbox states during draft load
			if (this.isLoading) {
				return;
			}
			
			// Don't save if already saving
			if (this.isSaving) {
				return;
			}
			
			// Disable template row inputs so they are not included in FormData.
			var $templateInputs = $form.find('.affcf-repeater-template [name], .affcf-flexible-templates [name]');
			$templateInputs.prop('disabled', true);

			// Get form data
			const formData = new FormData($form[0]);

			// Re-enable template inputs so cloning still works for add-row.
			$templateInputs.prop('disabled', false);

			// Calculate hash of current data
			const currentHash = this.hashFormData(formData);
			
			// Skip if data hasn't changed (unless force save)
			if (!forceSave && currentHash === this.lastSavedHash) {
				return;
			}
			
			
			// Show saving indicator
			this.showSavingIndicator();
			this.isSaving = true;
			
			// Add action and nonce
			formData.append('action', 'affcf_auto_save');
			formData.append('nonce', affcfData.nonce);
			
			// Save via AJAX
			$.ajax({
				url: affcfData.ajaxurl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: (response) => {
					this.isSaving = false;
					
					if (response.success) {
						this.lastSavedHash = currentHash;
						this.showSavedIndicator();
						
							// Update draft ID if new — ensure affcf_draft_id hidden
						// input exists so the draft can be deleted on submission.
						if (response.data.draft_id) {
							let $draftInput = $form.find('input[name="affcf_draft_id"]');
							if ($draftInput.length === 0) {
								$form.append('<input type="hidden" name="affcf_draft_id" value="' + response.data.draft_id + '">');
							} else {
								$draftInput.val(response.data.draft_id);
							}
						}
					} else {
						this.showErrorIndicator();
					}
				},
				error: (xhr, status, error) => {
					this.isSaving = false;
					this.showErrorIndicator();
				}
			});
		},
		
		/**
		 * Load existing draft
		 */
		loadDraft: function() {
			const $form = $('.affcf-form');
			
			
			// Try to get draft_id from multiple sources
			let draftId = null;
			
			// 1. Check URL parameter first (when coming from dashboard)
			const urlParams = new URLSearchParams(window.location.search);
			const urlDraftId = urlParams.get('draft_id');
			
			if (urlDraftId) {
				draftId = urlDraftId;

				// Add to form as hidden input if not exists
				let $hiddenInput = $form.find('input[name="affcf_draft_id"]');
				if ($hiddenInput.length === 0) {
					$form.append('<input type="hidden" name="affcf_draft_id" value="' + draftId + '">');
				} else {
					$hiddenInput.val(draftId);
				}
			} else {
				// 2. Check form hidden input (when draft already loaded)
				draftId = $form.find('input[name="affcf_draft_id"]').val();
			}
			
			if (!draftId) {
				return;
			}
			
			
			$.ajax({
				url: affcfData.ajaxurl,
				type: 'POST',
				data: {
					action: 'affcf_load_draft',
					nonce: affcfData.nonce,
					draft_id: draftId
				},
				success: (response) => {
					
					if (response.success && response.data.draft_data) {
						this.populateForm(response.data.draft_data);
						this.showDraftLoadedNotice();
					} else {
					}
				},
				error: (xhr, status, error) => {
				}
			});
		},
		
		/**
		 * Populate form with draft data
		 *
		 * @param object draftData Draft data
		 */
		populateForm: function(draftData) {
			const $form = $('.affcf-form');
			
			
			// Set loading flag to prevent auto-save from interfering with form population
			// with checkbox states while we populate the form
			this.isLoading = true;
			
			// Populate each field
			Object.keys(draftData).forEach((fieldName) => {
				const value = draftData[fieldName];
				
				// Skip file/image inputs entirely to prevent DOMException
				// File inputs cannot have their value set programmatically for security reasons
				// This includes: featured_image, file fields, and ACF image/file fields
				if (fieldName === 'featured_image' || 
				    fieldName.includes('_file') || 
				    fieldName.includes('_image') ||
				    fieldName.includes('_gallery')) {
					return; // Skip file inputs to prevent DOMException
				}
				
				// Try to find field with exact name first
				let $field = $form.find(`[name="${fieldName}"]`);
				
				// If not found and field name doesn't end with [], try with []
				// This handles taxonomy fields like "location" → "location[]"
				if ($field.length === 0 && !fieldName.endsWith('[]')) {
					$field = $form.find(`[name="${fieldName}[]"]`);
				}
				
				if ($field.length === 0) {
					return;
				}
				
				// Additional type check before setting value for extra safety
				if ($field.attr('type') === 'file') {
					return;
				}
				
				
				// Handle different field types
				if ($field.is(':checkbox') || $field.is(':radio')) {
					
					if (Array.isArray(value)) {
						value.forEach((val) => {
							const $checkbox = $field.filter(`[value="${val}"]`);
							if ($checkbox.length > 0) {
								$checkbox.prop('checked', true);
							}
						});
					} else {
						$field.filter(`[value="${value}"]`).prop('checked', true);
					}
				} else if ($field.is('select[multiple]')) {
					if (Array.isArray(value)) {
						$field.val(value);
					}
				} else {
					$field.val(value);
				}
			});
			
			
			// Exclude all image/file related inputs from change event triggering
			// This prevents featured_image and ACF image fields from interfering with taxonomies
			const $allInputs = $form.find('input, select, textarea');
			
			const $filteredInputs = $allInputs.not(function() {
				const $input = $(this);
				const inputName = $input.attr('name') || '';
				const inputType = $input.attr('type') || '';
				const inputClass = $input.attr('class') || '';
				
				// EXCLUSION 1: All file inputs
				if (inputType === 'file') {
					return true;
				}
				
				// EXCLUSION 2: WordPress featured_image (both hidden and file)
				if (inputName === 'featured_image' || inputName.indexOf('featured_image') === 0) {
					return true;
				}
				
				// EXCLUSION 3: Any input with affcf-image-input class (file upload inputs)
				if (inputClass.indexOf('affcf-image-input') >= 0) {
					return true;
				}
				
				// EXCLUSION 4: ACF image/file field hidden inputs (have corresponding _file input)
				if (inputName && $form.find('[name="' + inputName + '_file"]').length > 0) {
					return true;
				}
				
				// EXCLUSION 5: Gallery inputs
				if (inputClass.indexOf('affcf-gallery') >= 0 || inputName.indexOf('_files') >= 0) {
					return true;
				}
				
				return false;
			});
			
			
			// Trigger change events only on filtered inputs
			$filteredInputs.trigger('change');
			
			// Delay disabling loading mode to ensure all change events complete
			// and checkboxes are fully rendered before auto-save can run
			setTimeout(() => {
				this.isLoading = false;
			}, 1000); // 1 second delay to ensure everything settles
		},
		
		/**
		 * Hash form data for comparison
		 *
		 * @param FormData formData Form data
		 * @return string Hash
		 */
		hashFormData: function(formData) {
			const values = [];
			
			for (const pair of formData.entries()) {
				// Skip file inputs in hash
				if (pair[1] instanceof File) {
					continue;
				}
				values.push(pair[0] + '=' + pair[1]);
			}
			
			return values.join('|');
		},
		
		/**
		 * Check if form has unsaved changes
		 *
		 * @return bool Has changes
		 */
		hasUnsavedChanges: function() {
			const $form = $('.affcf-form');
			
			if ($form.length === 0) {
				return false;
			}
			
			// Disable template row inputs so they are not included in hash comparison.
			var $templateInputs = $form.find('.affcf-repeater-template [name], .affcf-flexible-templates [name]');
			$templateInputs.prop('disabled', true);

			const formData = new FormData($form[0]);

			$templateInputs.prop('disabled', false);

			const currentHash = this.hashFormData(formData);

			return currentHash !== this.lastSavedHash;
		},
		
		/**
		 * Show draft indicator
		 */
		showDraftIndicator: function() {
			
			if ($('.affcf-draft-indicator').length > 0) {
				return;
			}
			
			const indicatorText = affcfData.strings.autosave || 'Auto-save';
			
			const $indicator = $(`
				<div class="affcf-draft-indicator">
					<span class="affcf-draft-status">
						<span class="affcf-draft-icon"></span>
						<span class="affcf-draft-text">${indicatorText}</span>
					</span>
				</div>
			`);
			
			const $form = $('.affcf-form');
			if ($form.length === 0) {
				return;
			}
			
			$form.before($indicator);
		},
		
		/**
		 * Show saving indicator
		 */
		showSavingIndicator: function() {
			$('.affcf-draft-status')
				.removeClass('affcf-draft-saved affcf-draft-error')
				.addClass('affcf-draft-saving');
			$('.affcf-draft-text').text(affcfData.strings.saving || 'Saving...');
		},
		
		/**
		 * Show saved indicator
		 */
		showSavedIndicator: function() {
			$('.affcf-draft-status')
				.removeClass('affcf-draft-saving affcf-draft-error')
				.addClass('affcf-draft-saved');
			$('.affcf-draft-text').text(affcfData.strings.saved || 'Draft saved');
			
			// Reset after 3 seconds
			setTimeout(() => {
				$('.affcf-draft-status').removeClass('affcf-draft-saved');
				$('.affcf-draft-text').text(affcfData.strings.autosave || 'Auto-save');
			}, 3000);
		},
		
		/**
		 * Show error indicator
		 */
		showErrorIndicator: function() {
			$('.affcf-draft-status')
				.removeClass('affcf-draft-saving affcf-draft-saved')
				.addClass('affcf-draft-error');
			$('.affcf-draft-text').text(affcfData.strings.saveError || 'Save failed');
		},
		
		/**
		 * Show draft loaded notice
		 */
		showDraftLoadedNotice: function() {
			const $notice = $(`
				<div class="affcf-notice affcf-notice-info">
					<p>${affcfData.strings.draftLoaded || 'Draft loaded. Continue editing or submit when ready.'}</p>
				</div>
			`);
			
			$('.affcf-form').before($notice);
			
			// Auto-hide after 5 seconds
			setTimeout(() => {
				$notice.fadeOut(() => $notice.remove());
			}, 5000);
		}
	};

	// Expose globally so form-handler can stop auto-save on submission.
	window.AFFCFAutoSave = AFFCFAutoSave;

	// Initialize when document is ready
	$(document).ready(function() {
		AFFCFAutoSave.init();
	});
	
})(jQuery);
