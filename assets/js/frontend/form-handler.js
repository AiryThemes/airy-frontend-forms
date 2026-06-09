/**
 * Airy Frontend Forms - Form Handler
 * 
 * @package Airy_Frontend_Forms
 */

(function($) {
	'use strict';
	
	const AFFCFFormHandler = {
		
		// Version identifier for debugging
		version: '2.2.43-DRAFT-CONTINUE-FIX',
		
		// Initialization flag to prevent multiple init calls
		initialized: false,
		
		/**
		 * Initialize
		 */
		init: function() {
			// Log version first thing
			
			// Prevent multiple initialization
			if (this.initialized) {
				return;
			}
			
			this.bindEvents();
			this.initImageUploads();
			this.initRepeaters();
			this.initGalleries();
			
			// Mark as initialized
			this.initialized = true;
		},
		
		/**
		 * Bind events
		 */
		bindEvents: function() {
			// NOTE: Don't unbind events aggressively - let initialization guard prevent duplicates
			// The initialized flag prevents multiple bindings more safely
			
			// Form submission
			$('.affcf-form').on('submit.affcf', (e) => {
				e.preventDefault();
				this.submitForm($(e.target));
			});
			
			// Image removal
			$(document).on('click.affcf', '.affcf-remove-image', (e) => {
				e.preventDefault();
				this.removeImage($(e.target).closest('.affcf-image-upload-wrapper'));
			});
			
			// File removal
			$(document).on('click.affcf', '.affcf-remove-file', (e) => {
				e.preventDefault();
				this.removeFile($(e.target).closest('.affcf-file-upload-wrapper'));
			});
			
			// File input change
			$(document).on('change.affcf', '.affcf-file-input', (e) => {
				this.handleFileSelect(e.target);
			});
			
			// Note: Image and gallery fields now use WordPress Media Library (wp.media)
			// via .affcf-add-image-btn and .affcf-add-to-gallery-btn click handlers below.
			
			// Gallery item removal
			$(document).on('click.affcf', '.affcf-remove-gallery-item', (e) => {
				e.preventDefault();
				const $item = $(e.target).closest('.affcf-gallery-item');
				const $wrapper = $item.closest('.affcf-gallery-wrapper');
				$item.remove();
				// Update counter
				this.updateGalleryCounter($wrapper);
			});
			
			// Repeater add row
			$(document).on('click.affcf', '.affcf-add-repeater-row', (e) => {
				e.preventDefault();
				this.addRepeaterRow($(e.target));
			});
			
			// Repeater remove row
			$(document).on('click.affcf', '.affcf-remove-repeater-row', (e) => {
				e.preventDefault();
				this.removeRepeaterRow($(e.target).closest('.affcf-repeater-row'));
			});

			// Flexible content add layout
			$(document).on('click.affcf', '.affcf-add-layout-btn', (e) => {
				e.preventDefault();
				this.addFlexibleContentRow($(e.target));
			});

			// Flexible content remove row
			$(document).on('click.affcf', '.affcf-flexible-row-remove', (e) => {
				e.preventDefault();
				this.removeFlexibleContentRow($(e.target).closest('.affcf-flexible-content-row'));
			});

			// Flexible content toggle row
			$(document).on('click.affcf', '.affcf-flexible-row-toggle', (e) => {
				e.preventDefault();
				const $row = $(e.target).closest('.affcf-flexible-content-row');
				$row.find('.affcf-flexible-row-content').slideToggle(200);
			});

			// Accordion toggle
			$(document).on('click.affcf', '.affcf-accordion-header', (e) => {
				e.preventDefault();
				const $accordion = $(e.target).closest('.affcf-accordion-field');
				$accordion.toggleClass('affcf-accordion-open');
				$accordion.find('.affcf-accordion-content').first().slideToggle(200);
			});

			// Range field value display (old style)
			$(document).on('input.affcf', '.affcf-range-input', (e) => {
				const $input = $(e.target);
				const $wrapper = $input.closest('.affcf-range-wrapper');
				$wrapper.find('.affcf-range-value').text($input.val());
			});

			// ============================================
			// WordPress Admin-Like Field Interactions
			// ============================================

			// Number field spinner buttons
			$(document).on('click.affcf', '.affcf-number-up', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-number-field-wp');
				const $input = $wrapper.find('input[type="number"]');
				const step = parseFloat($input.attr('step')) || 1;
				const max = parseFloat($input.attr('max')) || Infinity;
				const current = parseFloat($input.val()) || 0;
				const newVal = Math.min(current + step, max);
				$input.val(newVal).trigger('change');
			});

			$(document).on('click.affcf', '.affcf-number-down', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-number-field-wp');
				const $input = $wrapper.find('input[type="number"]');
				const step = parseFloat($input.attr('step')) || 1;
				const min = parseFloat($input.attr('min')) || -Infinity;
				const current = parseFloat($input.val()) || 0;
				const newVal = Math.max(current - step, min);
				$input.val(newVal).trigger('change');
			});

			// Button group toggle
			$(document).on('change.affcf', '.affcf-button-group-wp input[type="radio"]', (e) => {
				const $input = $(e.target);
				const $wrapper = $input.closest('.affcf-button-group-wp');
				$wrapper.find('label').removeClass('active');
				$input.closest('label').addClass('active');
			});

			// Password visibility toggle
			$(document).on('click.affcf', '.affcf-password-toggle', (e) => {
				e.preventDefault();
				const $btn = $(e.target);
				const $wrapper = $btn.closest('.affcf-password-field-wp');
				const $input = $wrapper.find('input');

				if ($input.attr('type') === 'password') {
					$input.attr('type', 'text');
					$btn.removeClass('dashicons-visibility').addClass('dashicons-hidden');
				} else {
					$input.attr('type', 'password');
					$btn.removeClass('dashicons-hidden').addClass('dashicons-visibility');
				}
			});

			// Range slider sync with number input
			$(document).on('input.affcf', '.affcf-range-slider', (e) => {
				const $slider = $(e.target);
				const $wrapper = $slider.closest('.affcf-range-field-wp');
				const $numberInput = $wrapper.find('.affcf-range-value-input');
				$numberInput.val($slider.val());
			});

			$(document).on('input.affcf', '.affcf-range-value-input', (e) => {
				const $numberInput = $(e.target);
				const $wrapper = $numberInput.closest('.affcf-range-field-wp');
				const $slider = $wrapper.find('.affcf-range-slider');
				const min = parseFloat($slider.attr('min')) || 0;
				const max = parseFloat($slider.attr('max')) || 100;
				let val = parseFloat($numberInput.val()) || min;
				val = Math.max(min, Math.min(max, val));
				$slider.val(val);
				$numberInput.val(val);
			});

			// Remove image (WP admin style)
			$(document).on('click.affcf', '.affcf-remove-image-btn', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-image-field-wp');
				$wrapper.find('.affcf-image-preview-wp').remove();
				$wrapper.find('.affcf-image-value').val('');
				$wrapper.find('.affcf-no-image-text').show();
			});

			// Add Image button - opens WordPress Media Library
			$(document).on('click.affcf', '.affcf-add-image-btn', (e) => {
				e.preventDefault();
				this.openMediaLibraryForImage($(e.target));
			});

			// Add to Gallery button - opens WordPress Media Library (multiple)
			$(document).on('click.affcf', '.affcf-add-to-gallery-btn', (e) => {
				e.preventDefault();
				this.openMediaLibraryForGallery($(e.target));
			});

			// New WordPress admin-like file field
			$(document).on('click.affcf', '.affcf-remove-file-btn', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-file-field-wp');
				$wrapper.find('.affcf-file-preview-wp').remove();
				$wrapper.find('.affcf-file-value').val('');
				$wrapper.find('.affcf-no-file-text').show();
				$wrapper.find('input[type="file"]').val('');
			});

			// Gallery item removal (new WP-admin style)
			$(document).on('click.affcf', '.affcf-gallery-item-remove', (e) => {
				e.preventDefault();
				const $item = $(e.target).closest('.affcf-gallery-item');
				const $wrapper = $item.closest('.affcf-gallery-field-wp');
				$item.remove();
				this.updateGalleryCounter($wrapper);
			});

			// Gallery bulk actions
			$(document).on('change.affcf', '.affcf-gallery-bulk-select', (e) => {
				const $select = $(e.target);
				const action = $select.val();
				const $wrapper = $select.closest('.affcf-gallery-field-wp');

				if (action === 'remove_all') {
					if (confirm('Are you sure you want to remove all images?')) {
						$wrapper.find('.affcf-gallery-items').empty();
						this.updateGalleryCounter($wrapper);
					}
				}

				$select.val(''); // Reset select
			});

			// Accordion toggle (new WP-admin style)
			$(document).on('click.affcf', '.affcf-accordion-header-wp', (e) => {
				e.preventDefault();
				const $accordion = $(e.target).closest('.affcf-accordion-field-wp');
				$accordion.toggleClass('open');
			});

			// ============================================
			// Tab Group Navigation
			// ============================================
			$(document).on('click.affcf', '.affcf-tab-nav-item a', (e) => {
				e.preventDefault();
				const $navItem = $(e.target).closest('.affcf-tab-nav-item');
				const $tabGroup = $navItem.closest('.affcf-tab-group');
				const tabIndex = $navItem.data('tab-index');

				// Update active tab nav.
				$tabGroup.find('.affcf-tab-nav-item').removeClass('active');
				$navItem.addClass('active');

				// Show/hide tab panels.
				$tabGroup.find('.affcf-tab-panel').removeClass('active').hide();
				$tabGroup.find('.affcf-tab-panel[data-tab-index="' + tabIndex + '"]').addClass('active').show();
			});

			// ============================================
			// Icon Picker
			// ============================================

			// Open/close icon picker modal.
			$(document).on('click.affcf', '.affcf-icon-picker-select-btn', (e) => {
				e.preventDefault();
				e.stopPropagation();
				const $wrapper = $(e.target).closest('.affcf-icon-picker-wp');
				const $modal = $wrapper.find('.affcf-icon-picker-modal');

				// Close other open modals.
				$('.affcf-icon-picker-modal').not($modal).hide();

				$modal.toggle();
			});

			// Icon picker tab switching.
			$(document).on('click.affcf', '.affcf-icon-picker-tab', (e) => {
				e.preventDefault();
				const $tab = $(e.target);
				const $modal = $tab.closest('.affcf-icon-picker-modal');
				const tabName = $tab.data('icon-tab');

				$modal.find('.affcf-icon-picker-tab').removeClass('active');
				$tab.addClass('active');

				$modal.find('.affcf-icon-picker-content').removeClass('active').hide();
				$modal.find('.affcf-icon-picker-content[data-icon-tab="' + tabName + '"]').addClass('active').show();
			});

			// Icon picker search/filter.
			$(document).on('input.affcf', '.affcf-icon-picker-search-input', (e) => {
				const query = $(e.target).val().toLowerCase();
				const $modal = $(e.target).closest('.affcf-icon-picker-modal');
				const $icons = $modal.find('.affcf-icon-picker-icon');

				$icons.each(function() {
					const iconName = $(this).data('icon').toLowerCase();
					if (iconName.indexOf(query) !== -1) {
						$(this).removeClass('hidden');
					} else {
						$(this).addClass('hidden');
					}
				});
			});

			// Select a dashicon from the grid.
			$(document).on('click.affcf', '.affcf-icon-picker-icon', (e) => {
				const $icon = $(e.target).closest('.affcf-icon-picker-icon');
				const $wrapper = $icon.closest('.affcf-icon-picker-wp');
				const iconValue = $icon.data('icon');

				// Update hidden input.
				$wrapper.find('.affcf-icon-picker-value').val(iconValue);

				// Update preview.
				$wrapper.find('.affcf-icon-picker-preview').html('<span class="dashicons ' + iconValue + '"></span>');

				// Show remove button if not present.
				if ($wrapper.find('.affcf-icon-picker-remove-btn').length === 0) {
					$wrapper.find('.affcf-icon-picker-select-btn').after('<button type="button" class="affcf-icon-picker-remove-btn">&times;</button>');
				}

				// Update selection state in grid.
				$wrapper.find('.affcf-icon-picker-icon').removeClass('selected');
				$icon.addClass('selected');

				// Close modal.
				$wrapper.find('.affcf-icon-picker-modal').hide();
			});

			// Icon picker URL apply.
			$(document).on('click.affcf', '.affcf-icon-picker-url-apply', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-icon-picker-wp');
				const $urlInput = $wrapper.find('.affcf-icon-picker-url-input');
				const url = $urlInput.val().trim();

				if (url) {
					$wrapper.find('.affcf-icon-picker-value').val(url);
					$wrapper.find('.affcf-icon-picker-preview').html('<img src="' + url + '" alt="Icon" style="max-width:24px;max-height:24px;">');
					$wrapper.find('.affcf-icon-picker-url-preview').html('<img src="' + url + '" alt="Preview">');

					if ($wrapper.find('.affcf-icon-picker-remove-btn').length === 0) {
						$wrapper.find('.affcf-icon-picker-select-btn').after('<button type="button" class="affcf-icon-picker-remove-btn">&times;</button>');
					}

					$wrapper.find('.affcf-icon-picker-modal').hide();
				}
			});

			// Remove selected icon.
			$(document).on('click.affcf', '.affcf-icon-picker-remove-btn', (e) => {
				e.preventDefault();
				const $wrapper = $(e.target).closest('.affcf-icon-picker-wp');
				$wrapper.find('.affcf-icon-picker-value').val('');
				$wrapper.find('.affcf-icon-picker-preview').html('<span class="affcf-icon-picker-no-value">No icon selected</span>');
				$wrapper.find('.affcf-icon-picker-icon').removeClass('selected');
				$(e.target).remove();
			});

			// Close icon picker when clicking outside.
			$(document).on('click.affcf', (e) => {
				if (!$(e.target).closest('.affcf-icon-picker-wp').length) {
					$('.affcf-icon-picker-modal').hide();
				}
			});

		},
		
		/**
		 * Initialize image uploads
		 */
		initImageUploads: function() {
			$('.affcf-image-upload-wrapper').each(function() {
				const $wrapper = $(this);
				const $preview = $wrapper.find('.affcf-image-preview');
				
				// Show preview if image exists
				if ($preview.find('img').length > 0) {
					$preview.show();
				}
			});
		},
		
		/**
		 * Handle file selection
		 */
		handleFileSelect: function(input) {
			const $input = $(input);
			const $wrapper = $input.closest('.affcf-file-upload-wrapper');
			const $preview = $wrapper.find('.affcf-file-preview');
			const file = input.files[0];
			
			if (!file) {
				return;
			}
			
			// Validate file size
			const maxSize = $input.data('max-size') || (2 * 1024 * 1024); // 2MB default
			if (file.size > maxSize) {
				this.showNotice('File size exceeds maximum allowed.', 'error');
				$input.val('');
				return;
			}
			
			// Show preview
			$preview.html(`
				<span class="affcf-file-name">${file.name}</span>
				<button type="button" class="affcf-remove-file">Remove</button>
			`);
			$preview.show();
		},
		
		/**
		 * Handle image selection
		 */
		handleImageSelect: function(input) {
			const self = this;
			const $input = $(input);

			// Original handler for old-style image fields
			const $wrapper = $input.closest('.affcf-image-upload-wrapper');
			const $preview = $wrapper.find('.affcf-image-preview');
			const $hiddenInput = $wrapper.find('input[type="hidden"]');
			const file = input.files[0];


			if (!file) {
				return;
			}

			// Validate file type
			if (!file.type.match('image.*')) {
				self.showNotice('Please select a valid image file.', 'error');
				$input.val('');
				return;
			}

			// Validate file size
			const maxSize = $input.data('max-size') || (2 * 1024 * 1024); // 2MB default
			if (file.size > maxSize) {
				self.showNotice('File size exceeds maximum allowed.', 'error');
				$input.val('');
				return;
			}


			// Show loading state
			$preview.html('<div class="affcf-upload-loading">Uploading...</div>').show();

			// Create FormData for AJAX upload
			const formData = new FormData();
			formData.append('action', 'affcf_upload_image');
			formData.append('nonce', affcfData.nonce);
			formData.append('file', file);

			// Upload to WordPress media library via AJAX
			$.ajax({
				url: affcfData.ajaxurl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: function(response) {

					if (response.success && response.data.attachment_id) {
						const attachmentId = response.data.attachment_id;
						const imageUrl = response.data.url;


						// Update hidden input with attachment ID
						// Use silent update to prevent triggering change events
						// This prevents interference with taxonomy checkboxes during auto-save
						const currentVal = $hiddenInput.val();
						$hiddenInput.val(attachmentId);

						// Only trigger auto-save if value actually changed
						if (currentVal !== attachmentId) {
							// Trigger a delayed auto-save to ensure image data is captured
							if (typeof affcfAutoSave !== 'undefined' && affcfAutoSave.saveForm) {
								setTimeout(function() {
									affcfAutoSave.saveForm(true);
								}, 500);
							}
						}

						// Show preview
						$preview.html('<img src="' + imageUrl + '" alt="Preview">' +
							'<button type="button" class="affcf-remove-image">Remove</button>');
						$preview.show();

					} else {
						self.showNotice('Failed to upload image. Please try again.', 'error');
						$preview.hide();
						$input.val('');
					}
				},
				error: function(xhr, status, error) {
					self.showNotice('Upload error. Please try again.', 'error');
					$preview.hide();
					$input.val('');
				}
			});
		},

		/**
		 * Open WordPress Media Library for single image selection
		 */
		openMediaLibraryForImage: function($button) {
			const self = this;
			const $wrapper = $button.closest('.affcf-image-field-wp');
			const $hiddenInput = $wrapper.find('.affcf-image-value');
			const $noImageText = $wrapper.find('.affcf-no-image-text');

			// Check if wp.media is available
			if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
				self.showNotice('WordPress Media Library is not available. Please make sure you are logged in.', 'error');
				return;
			}

			// Create the media frame
			const frame = wp.media({
				title: 'Select Image',
				button: {
					text: 'Use this image'
				},
				multiple: false,
				library: {
					type: 'image'
				}
			});

			// When an image is selected
			frame.on('select', function() {
				const attachment = frame.state().get('selection').first().toJSON();
				const attachmentId = attachment.id;
				const imageUrl = (attachment.sizes && attachment.sizes.medium)
					? attachment.sizes.medium.url
					: attachment.url;

				// Update hidden input with attachment ID
				$hiddenInput.val(attachmentId);

				// Remove existing preview
				$wrapper.find('.affcf-image-preview-wp').remove();

				// Hide "no image" text
				$noImageText.hide();

				// Create and insert preview
				const $preview = $('<div class="affcf-image-preview-wp">' +
					'<img src="' + imageUrl + '" alt="">' +
					'<button type="button" class="affcf-remove-image-btn">&times;</button>' +
					'</div>');
				$noImageText.before($preview);

				// Trigger auto-save
				if (typeof affcfAutoSave !== 'undefined' && affcfAutoSave.saveForm) {
					setTimeout(function() {
						affcfAutoSave.saveForm(true);
					}, 500);
				}
			});

			// Open the modal
			frame.open();
		},

		/**
		 * Open WordPress Media Library for gallery (multiple image selection)
		 */
		openMediaLibraryForGallery: function($button) {
			const self = this;
			const $wrapper = $button.closest('.affcf-gallery-field-wp');
			const $preview = $wrapper.find('.affcf-gallery-items');
			const maxFiles = parseInt($wrapper.data('max-files')) || 10;
			const fieldKey = $wrapper.data('field-key');

			// Check if wp.media is available
			if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
				self.showNotice('WordPress Media Library is not available. Please make sure you are logged in.', 'error');
				return;
			}

			// Check current count
			const existingCount = $preview.find('.affcf-gallery-item').length;

			// Create the media frame
			const frame = wp.media({
				title: 'Add to Gallery',
				button: {
					text: 'Add to gallery'
				},
				multiple: true,
				library: {
					type: 'image'
				}
			});

			// When images are selected
			frame.on('select', function() {
				const attachments = frame.state().get('selection').toJSON();
				let currentCount = $preview.find('.affcf-gallery-item').length;

				attachments.forEach(function(attachment) {
					// Check max files limit
					if (currentCount >= maxFiles) {
						self.showNotice('Maximum ' + maxFiles + ' images allowed.', 'error');
						return;
					}

					const attachmentId = attachment.id;
					const imageUrl = (attachment.sizes && attachment.sizes.thumbnail)
						? attachment.sizes.thumbnail.url
						: attachment.url;

					// Check if this image is already in the gallery
					if ($preview.find('.affcf-gallery-item[data-attachment-id="' + attachmentId + '"]').length > 0) {
						return; // Skip duplicates
					}

					// Create gallery item
					const $item = $('<div class="affcf-gallery-item" data-attachment-id="' + attachmentId + '">' +
						'<img src="' + imageUrl + '" alt="">' +
						'<button type="button" class="affcf-gallery-item-remove">&times;</button>' +
						'<input type="hidden" name="' + fieldKey + '[]" value="' + attachmentId + '">' +
						'</div>');
					$preview.append($item);
					currentCount++;
				});

				// Update counter
				self.updateGalleryCounter($wrapper);

				// Trigger auto-save
				if (typeof affcfAutoSave !== 'undefined' && affcfAutoSave.saveForm) {
					setTimeout(function() {
						affcfAutoSave.saveForm(true);
					}, 500);
				}
			});

			// Open the modal
			frame.open();
		},
		
		/**
		 * Handle gallery selection
		 */
		handleGallerySelect: function(input) {
			const self = this; // Save reference to avoid 'this' issues
			const $input = $(input);

			const $wrapper = $input.closest('.affcf-gallery-wrapper');
			
			// Prevent concurrent form submissions
			if ($wrapper.data('processing')) {
				return;
			}
			
			// Mark as processing
			$wrapper.data('processing', true);
			
			const $preview = $wrapper.find('.affcf-gallery-preview');
			const files = input.files;
			const maxFiles = parseInt($wrapper.data('max-files')) || 10;
			const maxSize = $input.data('max-size') || (2 * 1024 * 1024);
			
			if (!files.length) {
				$wrapper.data('processing', false);
				return;
			}
			
			// Remove temporary preview items
			$preview.find('.affcf-gallery-item:not([data-attachment-id])').remove();
			
			// Count existing images
			const existingCount = $preview.find('.affcf-gallery-item[data-attachment-id]').length;
			
			// Check max files limit
			if (existingCount + files.length > maxFiles) {
				self.showNotice('Maximum ' + maxFiles + ' images allowed. You have ' + existingCount + ' existing images.', 'error');
				$input.val('');
				$wrapper.data('processing', false);
				return;
			}
			
			// Track processing
			const processingFiles = new Set();
			let processedCount = 0;
			const totalFiles = files.length;
			
			// Process each file
			Array.from(files).forEach(function(file, index) {
				// Check for duplicates
				const fileKey = file.name + '-' + file.size;
				if (processingFiles.has(fileKey)) {
					processedCount++;
					if (processedCount === totalFiles) {
						$wrapper.data('processing', false);
					}
					return;
				}
				
				// Check if already in temporary previews
				const existingTemp = $preview.find('[data-temp-file="' + file.name + '"]');
				if (existingTemp.length > 0) {
					processedCount++;
					if (processedCount === totalFiles) {
						$wrapper.data('processing', false);
					}
					return;
				}
				
				// Validate file type
				if (!file.type.match('image.*')) {
					self.showNotice(file.name + ' is not a valid image file.', 'error');
					processedCount++;
					if (processedCount === totalFiles) {
						$wrapper.data('processing', false);
					}
					return;
				}
				
				// Validate file size
				if (file.size > maxSize) {
					self.showNotice(file.name + ' exceeds maximum file size.', 'error');
					processedCount++;
					if (processedCount === totalFiles) {
						$wrapper.data('processing', false);
					}
					return;
				}
				
				// Mark as processing
				processingFiles.add(fileKey);
				
				// Get field key for hidden inputs
				const fieldKeyForInput = $wrapper.data('field-key');
				
				
				// Create FormData for AJAX upload
				const formData = new FormData();
				formData.append('action', 'affcf_upload_image');
				formData.append('nonce', affcfData.nonce);
				formData.append('file', file);
				
				// Show uploading state
				const $uploadingItem = $('<div class="affcf-gallery-item affcf-uploading" data-temp-file="' + file.name + '">' +
					'<div class="affcf-upload-progress">Uploading...</div>' +
					'</div>');
				$preview.append($uploadingItem);
				
				// Upload to WordPress media library via AJAX
				$.ajax({
					url: affcfData.ajaxurl,
					type: 'POST',
					data: formData,
					processData: false,
					contentType: false,
					success: function(response) {
						
						if (response.success && response.data.attachment_id) {
							
							// Remove uploading placeholder
							$uploadingItem.remove();
							
							// Create actual gallery item with hidden input
							const $item = $('<div class="affcf-gallery-item" data-attachment-id="' + response.data.attachment_id + '">' +
								'<img src="' + response.data.url + '" alt="' + file.name + '">' +
								'<button type="button" class="affcf-remove-gallery-item">×</button>' +
								'<input type="hidden" name="' + fieldKeyForInput + '[]" value="' + response.data.attachment_id + '">' +
								'</div>');
							
							$preview.append($item);
							
							// Update counter
							self.updateGalleryCounter($wrapper);
						} else {
							$uploadingItem.remove();
							self.showNotice('Failed to upload ' + file.name, 'error');
						}
						
						// Mark as processed
						processedCount++;
						if (processedCount === totalFiles) {
							$wrapper.data('processing', false);
							
							// Clear file input
							$input.val('');
						}
					},
					error: function(xhr, status, error) {
						$uploadingItem.remove();
						self.showNotice('Error uploading ' + file.name, 'error');
						
						// Mark as processed
						processedCount++;
						if (processedCount === totalFiles) {
							$wrapper.data('processing', false);
							$input.val('');
						}
					}
				});
			});
		},
		
		/**
		 * Update gallery counter display
		 */
		updateGalleryCounter: function($wrapper) {
			// Check for new WP admin-like gallery
			let $preview = $wrapper.find('.affcf-gallery-items');
			if (!$preview.length) {
				$preview = $wrapper.find('.affcf-gallery-preview');
			}
			const $counter = $wrapper.find('.affcf-gallery-current-count');
			const currentCount = $preview.find('.affcf-gallery-item').length;
			$counter.text(currentCount);
		},
		
		/**
		 * Remove file
		 */
		removeFile: function($wrapper) {
			const $preview = $wrapper.find('.affcf-file-preview');
			const $hiddenInput = $wrapper.find('input[type="hidden"]');
			const $fileInput = $wrapper.find('input[type="file"]');
			
			// Clear preview
			$preview.html('').hide();
			
			// Clear inputs
			$hiddenInput.val('');
			$fileInput.val('');
		},
		
		/**
		 * Remove image
		 */
		removeImage: function($wrapper) {
			const $preview = $wrapper.find('.affcf-image-preview');
			const $hiddenInput = $wrapper.find('input[type="hidden"]');
			const $fileInput = $wrapper.find('input[type="file"]');
			
			// Clear preview
			$preview.html('').hide();
			
			// Clear inputs
			$hiddenInput.val('');
			$fileInput.val('');
		},
		
		/**
		 * Initialize repeater fields
		 */
		initRepeaters: function() {
			$('.affcf-repeater-wrapper').each(function() {
				const $wrapper = $(this);
				const min = parseInt($wrapper.data('min')) || 0;
				const max = parseInt($wrapper.data('max')) || 0;
				
				AFFCFFormHandler.updateRepeaterState($wrapper, min, max);
			});
		},
		
		/**
		 * Initialize gallery fields
		 */
		initGalleries: function() {
			$('.affcf-gallery-wrapper').each(function() {
				const $wrapper = $(this);
				const $preview = $wrapper.find('.affcf-gallery-preview');
				
				// Show preview if images exist
				if ($preview.find('.affcf-gallery-item').length > 0) {
					$preview.show();
				}
			});
		},
		
		/**
		 * Add repeater row
		 */
		addRepeaterRow: function($button) {
			const fieldKey = $button.data('field-key');
			const $wrapper = $button.closest('.affcf-repeater-wrapper');
			const $rowsContainer = $wrapper.find('.affcf-repeater-rows');
			const $template = $wrapper.find('.affcf-repeater-template .affcf-repeater-row').first();
			const min = parseInt($wrapper.data('min')) || 0;
			const max = parseInt($wrapper.data('max')) || 0;
			const currentCount = $rowsContainer.find('.affcf-repeater-row').length;
			
			// Check max limit
			if (max > 0 && currentCount >= max) {
				AFFCFFormHandler.showNotice(`Maximum ${max} rows allowed.`, 'error');
				return;
			}
			
			// Clone template
			const $newRow = $template.clone();
			const newIndex = currentCount;
			
			// Update index in row
			$newRow.attr('data-index', newIndex);
			$newRow.find('.affcf-row-index').text(newIndex + 1);
			
			// Update field names and IDs
			$newRow.find('[name]').each(function() {
				const $field = $(this);
				const name = $field.attr('name');
				if (name) {
					$field.attr('name', name.replace('{INDEX}', newIndex));
				}
			});
			
			$newRow.find('[id]').each(function() {
				const $field = $(this);
				const id = $field.attr('id');
				if (id) {
					$field.attr('id', id.replace('{INDEX}', newIndex));
				}
			});
			
			$newRow.find('[for]').each(function() {
				const $label = $(this);
				const forAttr = $label.attr('for');
				if (forAttr) {
					$label.attr('for', forAttr.replace('{INDEX}', newIndex));
				}
			});
			
			// Append to container
			$rowsContainer.append($newRow);
			
			// Update state
			AFFCFFormHandler.updateRepeaterState($wrapper, min, max);
		},
		
		/**
		 * Remove repeater row
		 */
		removeRepeaterRow: function($row) {
			const $wrapper = $row.closest('.affcf-repeater-wrapper');
			const $rowsContainer = $wrapper.find('.affcf-repeater-rows');
			const min = parseInt($wrapper.data('min')) || 0;
			const max = parseInt($wrapper.data('max')) || 0;
			const currentCount = $rowsContainer.find('.affcf-repeater-row').length;
			
			// Check min limit
			if (min > 0 && currentCount <= min) {
				AFFCFFormHandler.showNotice(`Minimum ${min} row(s) required.`, 'error');
				return;
			}
			
			// Remove row
			$row.remove();
			
			// Reindex remaining rows
			$rowsContainer.find('.affcf-repeater-row').each(function(index) {
				const $row = $(this);
				$row.attr('data-index', index);
				$row.find('.affcf-row-index').text(index + 1);
				
				// Update field names
				$row.find('[name]').each(function() {
					const $field = $(this);
					const name = $field.attr('name');
					if (name) {
						// Replace the row index in the name
						const newName = name.replace(/\[\d+\]/, `[${index}]`);
						$field.attr('name', newName);
					}
				});
			});
			
			// Update state
			AFFCFFormHandler.updateRepeaterState($wrapper, min, max);
		},
		
		/**
		 * Update repeater state
		 */
		updateRepeaterState: function($wrapper, min, max) {
			const $rowsContainer = $wrapper.find('.affcf-repeater-rows');
			const $addButton = $wrapper.find('.affcf-add-repeater-row');
			const currentCount = $rowsContainer.find('.affcf-repeater-row').length;

			// Update add button state
			if (max > 0 && currentCount >= max) {
				$addButton.prop('disabled', true);
			} else {
				$addButton.prop('disabled', false);
			}

			// Update remove button states
			$rowsContainer.find('.affcf-remove-repeater-row').each(function() {
				const $removeBtn = $(this);
				if (min > 0 && currentCount <= min) {
					$removeBtn.prop('disabled', true).css('opacity', '0.5');
				} else {
					$removeBtn.prop('disabled', false).css('opacity', '1');
				}
			});
		},

		/**
		 * Add flexible content row
		 */
		addFlexibleContentRow: function($button) {
			const layoutName = $button.data('layout');
			const $wrapper = $button.closest('.affcf-flexible-content-wrapper');
			const $rowsContainer = $wrapper.find('.affcf-flexible-content-rows');
			const $templates = $wrapper.find('.affcf-flexible-templates');
			const $template = $templates.find(`script[data-layout="${layoutName}"]`);

			const min = parseInt($wrapper.data('min')) || 0;
			const max = parseInt($wrapper.data('max')) || 0;
			const currentCount = $rowsContainer.find('.affcf-flexible-content-row').length;

			// Check max limit
			if (max > 0 && currentCount >= max) {
				AFFCFFormHandler.showNotice(`Maximum ${max} row(s) allowed.`, 'error');
				return;
			}

			if ($template.length === 0) {
				return;
			}

			// Get new index
			const newIndex = currentCount;

			// Get template HTML from script tag
			let templateHTML = $template.html();

			// Replace placeholder index with actual index
			templateHTML = templateHTML.replace(/\{\{INDEX\}\}/g, newIndex);

			const $newRow = $(templateHTML);
			$newRow.attr('data-index', newIndex);

			// Append to container
			$rowsContainer.append($newRow);

			// Update state
			this.updateFlexibleContentState($wrapper, min, max);
		},

		/**
		 * Remove flexible content row
		 */
		removeFlexibleContentRow: function($row) {
			const $wrapper = $row.closest('.affcf-flexible-content-wrapper');
			const $rowsContainer = $wrapper.find('.affcf-flexible-content-rows');
			const min = parseInt($wrapper.data('min')) || 0;
			const max = parseInt($wrapper.data('max')) || 0;
			const currentCount = $rowsContainer.find('.affcf-flexible-content-row').length;

			// Check min limit
			if (min > 0 && currentCount <= min) {
				AFFCFFormHandler.showNotice(`Minimum ${min} row(s) required.`, 'error');
				return;
			}

			// Remove row
			$row.remove();

			// Reindex remaining rows
			$rowsContainer.find('.affcf-flexible-content-row').each(function(index) {
				const $row = $(this);
				$row.attr('data-index', index);

				// Update field names
				$row.find('[name]').each(function() {
					const $field = $(this);
					const name = $field.attr('name');
					if (name) {
						// Replace the row index in the name
						const newName = name.replace(/\[\d+\]/, `[${index}]`);
						$field.attr('name', newName);
					}
				});
			});

			// Update state
			this.updateFlexibleContentState($wrapper, min, max);
		},

		/**
		 * Update flexible content state
		 */
		updateFlexibleContentState: function($wrapper, min, max) {
			const $rowsContainer = $wrapper.find('.affcf-flexible-content-rows');
			const $addButtons = $wrapper.find('.affcf-add-layout-btn');
			const currentCount = $rowsContainer.find('.affcf-flexible-content-row').length;

			// Update add button state
			if (max > 0 && currentCount >= max) {
				$addButtons.prop('disabled', true).css('opacity', '0.5');
			} else {
				$addButtons.prop('disabled', false).css('opacity', '1');
			}

			// Update remove button states
			$rowsContainer.find('.affcf-flexible-row-remove').each(function() {
				const $removeBtn = $(this);
				if (min > 0 && currentCount <= min) {
					$removeBtn.prop('disabled', true).css('opacity', '0.5');
				} else {
					$removeBtn.prop('disabled', false).css('opacity', '1');
				}
			});
		},

		/**
		 * Show notice
		 */
		showNotice: function(message, type = 'notice') {
			const $notice = $(`
				<div class="affcf-${type}">
					${message}
				</div>
			`);
			
			$('.affcf-form-wrapper').prepend($notice);
			
			// Auto-hide after 5 seconds
			setTimeout(() => {
				$notice.fadeOut(300, function() {
					$(this).remove();
				});
			}, 5000);
		},
		
		/**
		 * Submit form
		 */
		submitForm: function($form) {
			// Prevent double submission
			if ($form.data('submitting')) {
				return;
			}

			// Validate form
			if (!this.validateForm($form)) {
				this.showNotice('Please fix the errors and try again.', 'error');
				return;
			}

			// Stop auto-save BEFORE submission to prevent it from
			// re-creating the draft during the AJAX roundtrip.
			if (window.AFFCFAutoSave && window.AFFCFAutoSave.stopAutoSave) {
				window.AFFCFAutoSave.stopAutoSave();
			}

			// Mark as submitting
			$form.data('submitting', true);

			// Show loading
			this.showLoading($form);
			
			// Execute reCAPTCHA if enabled
			if (affcfData.recaptcha && affcfData.recaptcha.enabled) {
				
				grecaptcha.ready(() => {
					grecaptcha.execute(affcfData.recaptcha.siteKey, {
						action: affcfData.recaptcha.action || 'affcf_submit'
					}).then((token) => {
						this.submitFormWithToken($form, token);
					}).catch((error) => {
						this.hideLoading($form);
						$form.data('submitting', false);
						this.showNotice('CAPTCHA verification failed. Please refresh and try again.', 'error');
					});
				});
			} else {
				// No reCAPTCHA, submit directly
				this.submitFormWithToken($form, null);
			}
		},
		
		/**
		 * Submit form with reCAPTCHA token
		 */
		submitFormWithToken: function($form, recaptchaToken) {
			// Disable template row inputs so they are not included in FormData.
			// These are hidden repeater/flexible content templates with placeholder names.
			var $templateInputs = $form.find('.affcf-repeater-template [name], .affcf-flexible-templates [name]');
			$templateInputs.prop('disabled', true);

			// Get form data
			const formData = new FormData($form[0]);

			// Re-enable template inputs so cloning still works for add-row.
			$templateInputs.prop('disabled', false);
			formData.append('action', 'affcf_submit_form');
			
			// Add reCAPTCHA token if present
			if (recaptchaToken) {
				formData.append('g-recaptcha-response', recaptchaToken);
			}
			
			// Submit via AJAX
			$.ajax({
				url: affcfData.ajaxurl,
				type: 'POST',
				data: formData,
				processData: false,
				contentType: false,
				success: (response) => {
					this.hideLoading($form);
					$form.data('submitting', false); // Reset flag
					
					if (response.success) {
						this.handleSuccess(response.data, $form);
					} else {
						this.showNotice(response.data.message || 'An error occurred.', 'error');
					}
				},
				error: (xhr, status, error) => {
					this.hideLoading($form);
					$form.data('submitting', false); // Reset flag
					
					// Try to parse error message from response
					let errorMessage = 'An error occurred. Please try again.';
					
					try {
						const response = xhr.responseJSON || JSON.parse(xhr.responseText);
						
						if (response && response.data) {
							errorMessage = response.data.message || errorMessage;
						}
					} catch(e) {
						// Could not parse error response
					}
					
					this.showNotice(errorMessage, 'error');
				}
			});
		},
		
		/**
		 * Handle successful submission
		 */
		handleSuccess: function(data, $form) {
			// Stop auto-save immediately to prevent it from re-creating
			// the draft that was just deleted on the server during submission.
			if (window.AFFCFAutoSave && window.AFFCFAutoSave.stopAutoSave) {
				window.AFFCFAutoSave.stopAutoSave();
			}

			// Show success message
			this.showNotice(data.message, 'success');

			// Clear form
			$form[0].reset();
			
			// Clear image previews
			$form.find('.affcf-image-preview').html('').hide();
			$form.find('.affcf-file-preview').html('').hide();
			$form.find('.affcf-gallery-preview').html('');
			
			// Clear WYSIWYG editors
			$form.find('.wp-editor-area').each(function() {
				const editorId = $(this).attr('id');
				if (typeof tinymce !== 'undefined' && tinymce.get(editorId)) {
					tinymce.get(editorId).setContent('');
				}
			});
			
			// Scroll to top
			$('html, body').animate({
				scrollTop: $form.offset().top - 100
			}, 500);
			
			// Redirect if configured
			if (data.redirect_url) {
				setTimeout(() => {
					window.location.href = data.redirect_url;
				}, 2000);
			}
		},
		
		/**
		 * Validate form
		 */
		validateForm: function($form) {
			let isValid = true;
			
			// Clear previous errors
			$form.find('.affcf-field-error').remove();
			$form.find('.affcf-has-error').removeClass('affcf-has-error');
			
			// Validate required fields
			$form.find('[required]').each(function() {
				const $field = $(this);
				const $wrapper = $field.closest('.affcf-field-wrapper');
				
				if (!$field.val() || $field.val().trim() === '') {
					isValid = false;
					$wrapper.addClass('affcf-has-error');
					$wrapper.append('<span class="affcf-field-error">This field is required.</span>');
				}
			});
			
			// Validate email fields
			$form.find('input[type="email"]').each(function() {
				const $field = $(this);
				const $wrapper = $field.closest('.affcf-field-wrapper');
				const email = $field.val();
				
				if (email && !AFFCFFormHandler.isValidEmail(email)) {
					isValid = false;
					$wrapper.addClass('affcf-has-error');
					$wrapper.append('<span class="affcf-field-error">Please enter a valid email address.</span>');
				}
			});
			
			// Validate URL fields
			$form.find('input[type="url"]').each(function() {
				const $field = $(this);
				const $wrapper = $field.closest('.affcf-field-wrapper');
				const url = $field.val();
				
				if (url && !AFFCFFormHandler.isValidURL(url)) {
					isValid = false;
					$wrapper.addClass('affcf-has-error');
					$wrapper.append('<span class="affcf-field-error">Please enter a valid URL.</span>');
				}
			});
			
			return isValid;
		},
		
		/**
		 * Validate email
		 */
		isValidEmail: function(email) {
			const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			return re.test(email);
		},
		
		/**
		 * Validate URL
		 */
		isValidURL: function(url) {
			try {
				new URL(url);
				return true;
			} catch (e) {
				return false;
			}
		},
		
		/**
		 * Show loading state
		 */
		showLoading: function($form) {
			const $button = $form.find('.affcf-submit-button');
			$button.prop('disabled', true).addClass('affcf-submitting');
		},
		
		/**
		 * Hide loading state
		 */
		hideLoading: function($form) {
			const $button = $form.find('.affcf-submit-button');
			$button.prop('disabled', false).removeClass('affcf-submitting');
		}
	};
	
	// Initialize on document ready
	$(document).ready(function() {
		if ($('.affcf-form').length) {
			AFFCFFormHandler.init();
		}
	});
	
	// Make available globally
	window.AFFCFFormHandler = AFFCFFormHandler;
	
})(jQuery);

