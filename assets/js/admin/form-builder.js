/**
 * Form Builder JavaScript
 * 
 * Handles interactive form building interface
 */

(function($) {
	'use strict';
	
	const FormBuilder = {
		
		// Edit mode tracking
		isEditMode: false,
		savedFieldGroups: [],
		savedDefaultFields: {},
		savedTaxonomies: [],
		
		/**
		 * Initialize
		 */
		init: function() {
			this.bindEvents();
			this.initSortable();
			
			// Check if edit mode (saved data exists in hidden inputs)
			const savedFieldGroupsJson = $('#field_groups_json').val();
			const savedDefaultFieldsJson = $('#default_fields_json').val();
			const savedTaxonomiesJson = $('#taxonomies_json').val();
			
			if (savedFieldGroupsJson || savedDefaultFieldsJson || savedTaxonomiesJson) {
				this.isEditMode = true;
				this.savedFieldGroups = this.parseJsonInput(savedFieldGroupsJson);
				this.savedDefaultFields = this.parseJsonInput(savedDefaultFieldsJson);
				this.savedTaxonomies = this.parseJsonInput(savedTaxonomiesJson);
			}
			
			// Load field groups if post type is already selected (edit mode)
			const postType = $('#form_post_type').val();
			if (postType) {
				this.loadFieldGroups(postType);
				this.loadTaxonomies(postType);
			}
			
			// Initialize default fields from saved data
			if (this.isEditMode) {
				this.initializeDefaultFields();
			}
		},
		
		/**
		 * Bind events
		 */
		bindEvents: function() {
			// Post type change
			$(document).on('change', '#form_post_type', (e) => {
				const postType = $(e.target).val();
				if (postType) {
					this.loadFieldGroups(postType);
					this.loadTaxonomies(postType);
				} else {
					this.clearFieldGroups();
					this.clearTaxonomies();
				}
			});
			
			// Field group checkbox
			$(document).on('change', '.affcf-field-group-checkbox', (e) => {
				const $checkbox = $(e.target);
				const $groupContainer = $checkbox.closest('.affcf-field-group');
				
				if ($checkbox.is(':checked')) {
					$groupContainer.addClass('active');
					$groupContainer.find('.affcf-field-list').slideDown(300);
				} else {
					$groupContainer.removeClass('active');
					$groupContainer.find('.affcf-field-list').slideUp(300);
					// Uncheck all fields in group
					$groupContainer.find('.affcf-field-checkbox').prop('checked', false);
				}
				
				this.updateFieldGroupsInput();
			});
			
			// Individual field checkbox
			$(document).on('change', '.affcf-field-checkbox', (e) => {
				const $checkbox = $(e.target);
				const $fieldItem = $checkbox.closest('.affcf-field-item');
				
				// If unchecking a parent field with sub-fields, uncheck all sub-fields
				if (!$checkbox.is(':checked') && $fieldItem.hasClass('affcf-has-subfields')) {
					$fieldItem.find('.affcf-subfield-checkbox').prop('checked', false);
				}
				
				// If checking a parent field with sub-fields, optionally auto-check sub-fields
				if ($checkbox.is(':checked') && $fieldItem.hasClass('affcf-has-subfields')) {
					// Auto-select all sub-fields when parent is selected
					$fieldItem.find('.affcf-subfield-checkbox').prop('checked', true);
				}
				
				this.updateFieldGroupsInput();
			});
			
			// Sub-field checkbox
			$(document).on('change', '.affcf-subfield-checkbox', (e) => {
				const $checkbox = $(e.target);
				const parentKey = $checkbox.data('parent-key');
				
				// If checking a sub-field, ensure parent field is also checked
				if ($checkbox.is(':checked')) {
					$(`.affcf-field-checkbox[value="${parentKey}"]`).prop('checked', true);
				}
				
				// If unchecking and no sub-fields remain checked, uncheck parent
				const $fieldItem = $checkbox.closest('.affcf-field-item');
				const anySubFieldsChecked = $fieldItem.find('.affcf-subfield-checkbox:checked').length > 0;
				if (!anySubFieldsChecked) {
					$(`.affcf-field-checkbox[value="${parentKey}"]`).prop('checked', false);
				}
				
				this.updateFieldGroupsInput();
			});
			
			// Select all/none in field group
			$(document).on('click', '.affcf-select-all-fields', (e) => {
				e.preventDefault();
				const $group = $(e.target).closest('.affcf-field-group');
				$group.find('.affcf-field-checkbox').prop('checked', true);
				this.updateFieldGroupsInput();
			});
			
			$(document).on('click', '.affcf-select-none-fields', (e) => {
				e.preventDefault();
				const $group = $(e.target).closest('.affcf-field-group');
				$group.find('.affcf-field-checkbox').prop('checked', false);
				this.updateFieldGroupsInput();
			});
			
			// Field settings toggle
			$(document).on('click', '.affcf-field-settings-toggle', (e) => {
				e.preventDefault();
				const $toggle = $(e.target);
				const $settings = $toggle.siblings('.affcf-field-settings-panel');
				
				$settings.slideToggle(300);
				$toggle.find('.dashicons').toggleClass('dashicons-arrow-down dashicons-arrow-up');
			});
			
			// Field settings change
			$(document).on('change input', '.affcf-field-settings input, .affcf-field-settings textarea', () => {
				this.updateFieldGroupsInput();
			});
			
			// Default field checkbox
			$(document).on('change', '.affcf-default-field-checkbox', (e) => {
				const $checkbox = $(e.target);
				const $fieldContainer = $checkbox.closest('.affcf-default-field');
				
				if ($checkbox.is(':checked')) {
					$fieldContainer.find('.affcf-field-settings-panel').slideDown(300);
				} else {
					$fieldContainer.find('.affcf-field-settings-panel').slideUp(300);
				}
				
				this.updateDefaultFieldsInput();
			});
			
			// Default field settings change
			$(document).on('change input', '.affcf-default-field-settings input, .affcf-default-field-settings select', () => {
				this.updateDefaultFieldsInput();
			});
			
			// Taxonomy checkbox
			$(document).on('change', '.affcf-taxonomy-checkbox', (e) => {
				const $checkbox = $(e.target);
				const $taxContainer = $checkbox.closest('.affcf-taxonomy-item');
				
				if ($checkbox.is(':checked')) {
					$taxContainer.find('.affcf-taxonomy-settings-panel').slideDown(300);
				} else {
					$taxContainer.find('.affcf-taxonomy-settings-panel').slideUp(300);
				}
				
				this.updateTaxonomiesInput();
			});
			
			// Taxonomy settings change
			$(document).on('change input', '.affcf-taxonomy-settings input, .affcf-taxonomy-settings select, .affcf-taxonomy-settings textarea', () => {
				this.updateTaxonomiesInput();
			});
		},
		
		/**
		 * Initialize sortable field ordering
		 */
		initSortable: function() {
			if (typeof $.fn.sortable === 'function') {
				$(document).on('mouseenter', '.affcf-field-list', function() {
					if (!$(this).hasClass('ui-sortable')) {
						$(this).sortable({
							handle: '.affcf-field-drag-handle',
							placeholder: 'affcf-field-placeholder',
							opacity: 0.6,
							update: function() {
								FormBuilder.updateFieldGroupsInput();
							}
						});
					}
				});
			}
		},
		
		/**
		 * Load field groups via AJAX
		 */
		loadFieldGroups: function(postType) {
			const $container = $('#affcf-field-groups-container');
			
			
			// Show loading
			$container.html('<div class="affcf-loading"><span class="spinner is-active"></span> ' + (affcfBuilder.strings.loading || 'Loading field groups...') + '</div>');
			
			$.ajax({
				url: affcfBuilder.ajaxurl,
				type: 'POST',
				data: {
					action: 'affcf_get_field_groups',
					nonce: affcfBuilder.nonce,
					post_type: postType
				},
				success: (response) => {
					
					if (response.success) {
						
						if (response.data.debug) {
						}
						
						this.renderFieldGroups(response.data.field_groups);
						this.loadTaxonomies(postType, response.data.taxonomies);
					} else {
						$container.html('<div class="notice notice-error"><p>' + (response.data.message || 'Error loading field groups') + '</p></div>');
					}
				},
				error: (xhr, status, error) => {
					$container.html('<div class="notice notice-error"><p>Failed to load field groups. Please try again.</p></div>');
				}
			});
		},
		
		/**
		 * Render field groups
		 */
		renderFieldGroups: function(fieldGroups) {
			const $container = $('#affcf-field-groups-container');
			
			
			if (!fieldGroups || fieldGroups.length === 0) {
				$container.html('<div class="notice notice-info"><p><strong>No field groups found.</strong><br>Please create field groups in ACF or SCF for this post type.</p></div>');
				return;
			}
			
			let html = '<div class="affcf-field-groups-list">';
			
			fieldGroups.forEach((group) => {
				html += this.renderFieldGroup(group);
			});
			
			html += '</div>';
			
			$container.html(html);
			
			// Apply saved configuration if in edit mode
			if (this.isEditMode && this.savedFieldGroups) {
				const self = this;
				fieldGroups.forEach((group) => {
					self.applySavedFieldGroupConfig(group.id);
				});
				
				// Update JSON to reflect loaded state
				this.updateFieldGroupsInput();
			} else {
			}
		},
		
		/**
		 * Render single field group
		 */
		renderFieldGroup: function(group) {
			let html = `
				<div class="affcf-field-group" data-group-id="${group.id}">
					<div class="affcf-field-group-header">
						<label class="affcf-field-group-label">
							<input type="checkbox" class="affcf-field-group-checkbox" value="${group.id}">
							<span class="affcf-field-group-title"><strong>${group.title}</strong></span>
							<span class="affcf-field-count">(${group.fields ? group.fields.length : 0} fields)</span>
						</label>
						<div class="affcf-field-group-actions">
							<button type="button" class="button button-small affcf-select-all-fields">Select All</button>
							<button type="button" class="button button-small affcf-select-none-fields">Select None</button>
						</div>
					</div>
					<div class="affcf-field-list" style="display: none;">
			`;
			
			if (group.fields && group.fields.length > 0) {
				group.fields.forEach((field) => {
					html += this.renderField(field);
				});
			} else {
				html += '<p class="affcf-no-fields">No fields in this group.</p>';
			}
			
			html += '</div></div>';
			
			return html;
		},
		
		/**
		 * Render single field
		 */
		renderField: function(field) {
			const icon = this.getFieldTypeIcon(field.type);
			const typeLabel = this.getFieldTypeLabel(field.type);
			
			// Check if field has sub-fields (group or repeater)
			const hasSubFields = (field.type === 'group' || field.type === 'repeater') && field.sub_fields && field.sub_fields.length > 0;
			
			let html = `
				<div class="affcf-field-item ${hasSubFields ? 'affcf-has-subfields' : ''}" data-field-key="${field.key}">
					<div class="affcf-field-header">
						<span class="affcf-field-drag-handle dashicons dashicons-move" title="Drag to reorder"></span>
						<label class="affcf-field-label">
							<input type="checkbox" class="affcf-field-checkbox" value="${field.key}">
							<span class="dashicons ${icon}"></span>
							<span class="affcf-field-name">${field.label}</span>
							<span class="affcf-field-type">(${typeLabel})</span>
							${field.required ? '<span class="affcf-required-badge">Required</span>' : ''}
							${hasSubFields ? `<span class="affcf-subfield-count">${field.sub_fields.length} sub-fields</span>` : ''}
						</label>
						<button type="button" class="affcf-field-settings-toggle" title="Configure field">
							<span class="dashicons dashicons-admin-generic"></span>
						</button>
					</div>
					<div class="affcf-field-settings-panel" style="display: none;">
						${this.renderFieldSettings(field)}
					</div>`;
			
			// If has sub-fields, render them
			if (hasSubFields) {
				html += `
					<div class="affcf-subfields-container">
						<div class="affcf-subfields-label">
							<span class="dashicons dashicons-arrow-right-alt2"></span>
							<strong>Sub-fields:</strong>
							<small>(These will appear inside the ${field.type})</small>
						</div>
						<div class="affcf-subfields-list">`;
				
				field.sub_fields.forEach((subField) => {
					const subIcon = this.getFieldTypeIcon(subField.type);
					const subTypeLabel = this.getFieldTypeLabel(subField.type);
					
					html += `
						<div class="affcf-subfield-item" data-field-key="${subField.key}" data-parent-key="${field.key}">
							<label class="affcf-subfield-label">
								<input type="checkbox" class="affcf-subfield-checkbox" value="${subField.key}" data-parent-key="${field.key}">
								<span class="dashicons ${subIcon}"></span>
								<span class="affcf-subfield-name">${subField.label}</span>
								<span class="affcf-subfield-type">(${subTypeLabel})</span>
								${subField.required ? '<span class="affcf-required-badge">Required</span>' : ''}
							</label>
						</div>`;
				});
				
				html += `
						</div>
					</div>`;
			}
			
			html += `</div>`;
			
			return html;
		},
		
		/**
		 * Render field settings
		 */
		renderFieldSettings: function(field) {
			return `
				<div class="affcf-field-settings">
					<div class="affcf-setting-row">
						<label><strong>Custom Label:</strong></label>
						<input type="text" 
							   class="affcf-field-custom-label widefat" 
							   placeholder="${field.label}"
							   data-field-key="${field.key}">
						<p class="description">Override the default field label</p>
					</div>
					<div class="affcf-setting-row">
						<label><strong>Placeholder Text:</strong></label>
						<input type="text" 
							   class="affcf-field-placeholder widefat" 
							   placeholder="Enter placeholder text"
							   data-field-key="${field.key}">
						<p class="description">Text shown when field is empty</p>
					</div>
					<div class="affcf-setting-row">
						<label>
							<input type="checkbox" 
								   class="affcf-field-required" 
								   data-field-key="${field.key}"
								   ${field.required ? 'checked' : ''}>
							<strong>Required Field</strong>
						</label>
						<p class="description">User must fill this field to submit</p>
					</div>
					<div class="affcf-setting-row">
						<label><strong>Help Text:</strong></label>
						<textarea class="affcf-field-help-text widefat" 
								  rows="2" 
								  placeholder="Additional instructions or help text"
								  data-field-key="${field.key}"></textarea>
						<p class="description">Shown below the field as guidance</p>
					</div>
				</div>
			`;
		},
		
		/**
		 * Load taxonomies via AJAX
		 */
		loadTaxonomies: function(postType, taxonomiesData) {
			const $container = $('#affcf-taxonomies-container');
			
			// If taxonomies data already provided, render directly
			if (taxonomiesData !== undefined) {
				this.renderTaxonomies(taxonomiesData);
				return;
			}
			
			// Otherwise load via AJAX
			$container.html('<div class="affcf-loading"><span class="spinner is-active"></span> Loading taxonomies...</div>');
			
			$.ajax({
				url: affcfBuilder.ajaxurl,
				type: 'POST',
				data: {
					action: 'affcf_get_taxonomies',
					nonce: affcfBuilder.nonce,
					post_type: postType
				},
				success: (response) => {
					
					if (response.success) {
						this.renderTaxonomies(response.data.taxonomies);
					} else {
						$container.html('<div class="notice notice-error"><p>' + (response.data.message || 'Error loading taxonomies') + '</p></div>');
					}
				},
				error: (xhr, status, error) => {
					$container.html('<div class="notice notice-error"><p>Failed to load taxonomies. Please try again.</p></div>');
				}
			});
		},
		
		/**
		 * Render taxonomies
		 */
		renderTaxonomies: function(taxonomies) {
			const $container = $('#affcf-taxonomies-container');
			
			
			if (!taxonomies || taxonomies.length === 0) {
				$container.html('<div class="notice notice-info"><p>No taxonomies available for this post type.</p></div>');
				return;
			}
			
			let html = '<div class="affcf-taxonomies-list">';
			
			taxonomies.forEach((taxonomy) => {
				html += this.renderTaxonomy(taxonomy);
			});
			
			html += '</div>';
			
			$container.html(html);
			
			// Apply saved configuration if in edit mode
			if (this.isEditMode && this.savedTaxonomies) {
				const self = this;
				taxonomies.forEach((taxonomy) => {
					self.applySavedTaxonomyConfig(taxonomy.name);
				});
				
				// Update JSON to reflect loaded state
				this.updateTaxonomiesInput();
			} else {
			}
		},
		
		/**
		 * Render single taxonomy
		 */
		renderTaxonomy: function(taxonomy) {
			return `
				<div class="affcf-taxonomy-item" data-taxonomy="${taxonomy.name}">
					<div class="affcf-taxonomy-header">
						<label>
							<input type="checkbox" class="affcf-taxonomy-checkbox" value="${taxonomy.name}">
							<span class="dashicons dashicons-category"></span>
							<strong>${taxonomy.label}</strong>
							<span class="affcf-taxonomy-type">(${taxonomy.hierarchical ? 'Hierarchical' : 'Flat'})</span>
						</label>
					</div>
					<div class="affcf-taxonomy-settings-panel" style="display: none;">
						${this.renderTaxonomySettings(taxonomy)}
					</div>
				</div>
			`;
		},
		
		/**
		 * Render taxonomy settings
		 */
		renderTaxonomySettings: function(taxonomy) {
			return `
				<div class="affcf-taxonomy-settings">
					<div class="affcf-setting-row">
						<label><strong>Custom Label:</strong></label>
						<input type="text" 
							   class="affcf-taxonomy-custom-label widefat" 
							   placeholder="${taxonomy.label}"
							   data-taxonomy="${taxonomy.name}">
					</div>
					<div class="affcf-setting-row">
						<label><strong>Display Type:</strong></label>
						<select class="affcf-taxonomy-display-type widefat" data-taxonomy="${taxonomy.name}">
							<option value="checkbox">Checkbox List</option>
							<option value="radio">Radio Buttons (Single Selection)</option>
							<option value="select">Dropdown (Single Selection)</option>
							<option value="select_multiple">Dropdown (Multiple Selection)</option>
							${!taxonomy.hierarchical ? '<option value="text">Text Input with Autocomplete (Tags)</option>' : ''}
						</select>
					</div>
					<div class="affcf-setting-row">
						<label>
							<input type="checkbox" 
								   class="affcf-taxonomy-required" 
								   data-taxonomy="${taxonomy.name}">
							<strong>Required</strong>
						</label>
					</div>
					<div class="affcf-setting-row">
						<label>
							<input type="checkbox" 
								   class="affcf-taxonomy-allow-new" 
								   data-taxonomy="${taxonomy.name}">
							<strong>Allow Adding New Terms</strong>
						</label>
						<p class="description">Let users create new terms on submission</p>
					</div>
					<div class="affcf-setting-row">
						<label><strong>Help Text:</strong></label>
						<textarea class="affcf-taxonomy-help-text widefat" 
								  rows="2" 
								  placeholder="Instructions for users"
								  data-taxonomy="${taxonomy.name}"></textarea>
					</div>
				</div>
			`;
		},
		
		/**
		 * Update field groups hidden input
		 */
		updateFieldGroupsInput: function() {
			const fieldGroups = [];
			
			$('.affcf-field-group').each(function() {
				const $group = $(this);
				const groupId = $group.data('group-id');
				const isEnabled = $group.find('.affcf-field-group-checkbox').is(':checked');
				
				if (!isEnabled) {
					return;
				}
				
				const enabledFields = [];
				const fieldSettings = {};
				const subFieldsData = {};
				
				$group.find('.affcf-field-checkbox:checked').each(function() {
					const fieldKey = $(this).val();
					enabledFields.push(fieldKey);
					
					// Get field settings
					const $fieldItem = $(this).closest('.affcf-field-item');
					fieldSettings[fieldKey] = {
						custom_label: $fieldItem.find('.affcf-field-custom-label').val() || '',
						placeholder: $fieldItem.find('.affcf-field-placeholder').val() || '',
						required: $fieldItem.find('.affcf-field-required').is(':checked'),
						help_text: $fieldItem.find('.affcf-field-help-text').val() || '',
					};
					
					// Check for sub-fields (group or repeater fields)
					const $subFields = $fieldItem.find('.affcf-subfield-checkbox:checked');
					if ($subFields.length > 0) {
						const enabledSubFields = [];
						$subFields.each(function() {
							enabledSubFields.push($(this).val());
						});
						subFieldsData[fieldKey] = enabledSubFields;
					}
				});
				
				if (enabledFields.length > 0) {
					const groupData = {
						group_id: groupId,
						enabled: true,
						enabled_fields: enabledFields,
						field_settings: fieldSettings
					};
					
					// Add sub-fields data if any
					if (Object.keys(subFieldsData).length > 0) {
						groupData.sub_fields_data = subFieldsData;
					}
					
					fieldGroups.push(groupData);
				}
			});
			
			$('#field_groups_json').val(JSON.stringify(fieldGroups));
		},
		
		/**
		 * Update default fields hidden input
		 */
		updateDefaultFieldsInput: function() {
			const defaultFields = {};
			
			$('.affcf-default-field').each(function() {
				const $field = $(this);
				const fieldName = $field.data('field-name');
				const isEnabled = $field.find('.affcf-default-field-checkbox').is(':checked');
				
				defaultFields[fieldName] = {
					enabled: isEnabled,
					label: $field.find('.affcf-default-field-label').val() || '',
					placeholder: $field.find('.affcf-default-field-placeholder').val() || '',
					required: $field.find('.affcf-default-field-required').is(':checked'),
					help_text: $field.find('.affcf-default-field-help').val() || '',
				};
			});
			
			$('#default_fields_json').val(JSON.stringify(defaultFields));
		},
		
		/**
		 * Update taxonomies hidden input
		 */
		updateTaxonomiesInput: function() {
			const taxonomies = [];
			
			$('.affcf-taxonomy-checkbox:checked').each(function() {
				const $taxItem = $(this).closest('.affcf-taxonomy-item');
				const taxonomy = $(this).val();
				
				taxonomies.push({
					taxonomy: taxonomy,
					enabled: true,
					label: $taxItem.find('.affcf-taxonomy-custom-label').val() || '',
					display_type: $taxItem.find('.affcf-taxonomy-display-type').val() || 'checkbox',
					required: $taxItem.find('.affcf-taxonomy-required').is(':checked'),
					allow_new: $taxItem.find('.affcf-taxonomy-allow-new').is(':checked'),
					help_text: $taxItem.find('.affcf-taxonomy-help-text').val() || '',
				});
			});
			
			$('#taxonomies_json').val(JSON.stringify(taxonomies));
		},
		
		/**
		 * Clear field groups
		 */
		clearFieldGroups: function() {
			$('#affcf-field-groups-container').html('<p class="description">Select a post type to load field groups.</p>');
			$('#field_groups_json').val('');
		},
		
		/**
		 * Clear taxonomies
		 */
		clearTaxonomies: function() {
			$('#affcf-taxonomies-container').html('<p class="description">Select a post type to load taxonomies.</p>');
			$('#taxonomies_json').val('');
		},
		
		/**
		 * Get field type icon
		 */
		getFieldTypeIcon: function(type) {
			const icons = {
				text: 'dashicons-editor-textcolor',
				textarea: 'dashicons-editor-alignleft',
				number: 'dashicons-editor-ol',
				email: 'dashicons-email',
				url: 'dashicons-admin-links',
				select: 'dashicons-menu-alt',
				checkbox: 'dashicons-yes',
				radio: 'dashicons-marker',
				true_false: 'dashicons-editor-removeformatting',
				file: 'dashicons-media-default',
				image: 'dashicons-format-image',
				gallery: 'dashicons-format-gallery',
				wysiwyg: 'dashicons-editor-paste-word',
				date_picker: 'dashicons-calendar-alt',
				color_picker: 'dashicons-art',
				repeater: 'dashicons-editor-ul',
				group: 'dashicons-editor-table',
				relationship: 'dashicons-admin-links',
				taxonomy: 'dashicons-category',
				user: 'dashicons-admin-users',
			};
			
			return icons[type] || 'dashicons-admin-generic';
		},
		
		/**
		 * Get field type label
		 */
		getFieldTypeLabel: function(type) {
			const labels = {
				text: 'Text',
				textarea: 'Textarea',
				number: 'Number',
				email: 'Email',
				url: 'URL',
				select: 'Select',
				checkbox: 'Checkbox',
				radio: 'Radio',
				true_false: 'True/False',
				file: 'File',
				image: 'Image',
				gallery: 'Gallery',
				wysiwyg: 'WYSIWYG',
				date_picker: 'Date Picker',
				color_picker: 'Color Picker',
				repeater: 'Repeater',
				group: 'Group',
				relationship: 'Relationship',
				taxonomy: 'Taxonomy',
				user: 'User',
			};
			
			return labels[type] || type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
		},
		
		/**
		 * Parse JSON input safely
		 */
		parseJsonInput: function(jsonString) {
			if (!jsonString) {
				return null;
			}
			
			try {
				return JSON.parse(jsonString);
			} catch (e) {
				return null;
			}
		},
		
		/**
		 * Initialize default fields from saved data
		 */
		initializeDefaultFields: function() {
			if (!this.savedDefaultFields) {
				return;
			}
			
			const self = this;
			
			// Post Title
			if (this.savedDefaultFields.post_title) {
				const config = this.savedDefaultFields.post_title;
				$('#default_field_post_title').prop('checked', config.enabled || false);
				$('#post_title_label').val(config.label || '');
				$('#post_title_placeholder').val(config.placeholder || '');
				$('#post_title_required').prop('checked', config.required || false);
				$('#post_title_help').val(config.help_text || '');
			}
			
			// Post Content
			if (this.savedDefaultFields.post_content) {
				const config = this.savedDefaultFields.post_content;
				$('#default_field_post_content').prop('checked', config.enabled || false);
				$('#post_content_label').val(config.label || '');
				$('#post_content_editor_type').val(config.editor_type || 'wysiwyg');
				$('#post_content_required').prop('checked', config.required || false);
				$('#post_content_help').val(config.help_text || '');
			}
			
			// Post Excerpt
			if (this.savedDefaultFields.post_excerpt) {
				const config = this.savedDefaultFields.post_excerpt;
				$('#default_field_post_excerpt').prop('checked', config.enabled || false);
				$('#post_excerpt_label').val(config.label || '');
				$('#post_excerpt_placeholder').val(config.placeholder || '');
				$('#post_excerpt_required').prop('checked', config.required || false);
				$('#post_excerpt_help').val(config.help_text || '');
			}
			
			// Featured Image
			if (this.savedDefaultFields.featured_image) {
				const config = this.savedDefaultFields.featured_image;
				$('#default_field_featured_image').prop('checked', config.enabled || false);
				$('#featured_image_label').val(config.label || '');
				$('#featured_image_required').prop('checked', config.required || false);
				$('#featured_image_help').val(config.help_text || '');
			}
		},
		
		/**
		 * Apply saved field group configuration
		 */
		applySavedFieldGroupConfig: function(groupId) {
			
			if (!this.savedFieldGroups || this.savedFieldGroups.length === 0) {
				return;
			}
			
			const savedGroup = this.savedFieldGroups.find(g => g.group_id === groupId);
			
			if (!savedGroup) {
				return;
			}
			
			// Check enabled fields
			if (savedGroup.enabled_fields && savedGroup.enabled_fields.length > 0) {
				savedGroup.enabled_fields.forEach(fieldKey => {
					const $checkbox = $('#field_' + fieldKey);
					$checkbox.prop('checked', true);
				});
			} else {
			}
			
			// Apply field settings
			if (savedGroup.field_settings) {
				Object.keys(savedGroup.field_settings).forEach(fieldKey => {
					const settings = savedGroup.field_settings[fieldKey];
					const $panel = $('#settings_' + fieldKey);
					
					if ($panel.length && settings) {
						if (settings.custom_label !== undefined) {
							$panel.find('.field-custom-label').val(settings.custom_label);
						}
						if (settings.placeholder !== undefined) {
							$panel.find('.field-placeholder').val(settings.placeholder);
						}
						if (settings.required !== undefined) {
							$panel.find('.field-required').prop('checked', settings.required);
						}
						if (settings.help_text !== undefined) {
							$panel.find('.field-help-text').val(settings.help_text);
						}
					}
				});
			}
		},
		
		/**
		 * Apply saved taxonomy configuration
		 */
		applySavedTaxonomyConfig: function(taxonomy) {
			if (!this.savedTaxonomies || this.savedTaxonomies.length === 0) {
				return;
			}
			
			const savedTax = this.savedTaxonomies.find(t => t.taxonomy === taxonomy);
			if (!savedTax) {
				return;
			}
			
			// Find the taxonomy item container by data-taxonomy attribute
			const $taxItem = $('.affcf-taxonomy-item[data-taxonomy="' + taxonomy + '"]');
			if (!$taxItem.length) {
				return;
			}
			
			// Check taxonomy checkbox (find by class, not non-existent ID)
			$taxItem.find('.affcf-taxonomy-checkbox').prop('checked', savedTax.enabled || false);
			
			// Show settings panel if enabled
			if (savedTax.enabled) {
				$taxItem.find('.affcf-taxonomy-settings-panel').show();
			}
			
			// Apply settings using correct class selectors
			if (savedTax.label !== undefined) {
				$taxItem.find('.affcf-taxonomy-custom-label').val(savedTax.label);
			}
			if (savedTax.display_type !== undefined) {
				$taxItem.find('.affcf-taxonomy-display-type').val(savedTax.display_type);
			}
			if (savedTax.required !== undefined) {
				$taxItem.find('.affcf-taxonomy-required').prop('checked', savedTax.required);
			}
			if (savedTax.allow_new !== undefined) {
				$taxItem.find('.affcf-taxonomy-allow-new').prop('checked', savedTax.allow_new);
			}
			if (savedTax.help_text !== undefined) {
				$taxItem.find('.affcf-taxonomy-help-text').val(savedTax.help_text);
			}
		}
	};
	
	// Initialize on document ready
	$(document).ready(function() {
		if ($('#affcf-form-builder').length) {
			FormBuilder.init();
		}
	});
	
})(jQuery);
