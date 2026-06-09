<?php
/**
 * Form Renderer
 *
 * Handles rendering of forms on the frontend.
 *
 * @package Airy_Frontend_Forms
 */

// Security check.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Class AFFCF_Form_Renderer
 *
 * Handles the rendering of forms on the frontend.
 *
 * @since 1.0.0
 */
class AFFCF_Form_Renderer {

	/**
	 * Form model
	 *
	 * @var AFFCF_Form_Model
	 */
	private $form;

	/**
	 * Post ID (for edit mode)
	 *
	 * @var int
	 */
	private $post_id = 0;

	/**
	 * Draft ID (for draft mode)
	 *
	 * @var int
	 */
	private $draft_id = 0;

	/**
	 * Draft data
	 *
	 * @var array
	 */
	private $draft_data = array();

	/**
	 * Is edit mode
	 *
	 * @var bool
	 */
	private $is_edit = false;

	/**
	 * Is draft mode
	 *
	 * @var bool
	 */
	private $is_draft = false;

	/**
	 * Field Manager instance
	 *
	 * @var AFFCF_Field_Manager
	 */
	private $field_manager;

	/**
	 * Constructor
	 *
	 * @param AFFCF_Form_Model $form Form model.
	 * @param int              $post_id Post ID for edit mode.
	 */
	public function __construct( $form, $post_id = 0 ) {
		$this->form          = $form;
		$this->post_id       = absint( $post_id );
		$this->is_edit       = ! empty( $this->post_id );
		$this->field_manager = AFFCF_Field_Manager::get_instance();
	}

	/**
	 * Render the form
	 *
	 * @param int $draft_id Optional draft ID to load.
	 * @return string HTML output.
	 */
	public function render( $draft_id = 0 ) {
		// Load draft data if draft_id provided.
		if ( $draft_id ) {
			$this->load_draft( $draft_id );
		}

		ob_start();

		// Form wrapper.
		echo '<div class="affcf-form-wrapper" id="affcf-form-' . esc_attr( $this->form->id ) . '">';

		// Show draft notice if loading draft.
		if ( $this->is_draft ) {
			echo '<div class="affcf-notice affcf-notice-info">';
			echo '<p>' . esc_html__( 'You are editing a draft. Continue editing or submit when ready.', 'airy-frontend-forms' ) . '</p>';
			echo '</div>';
		}

		// Display messages.
		$this->display_messages();

		// Form element.
		echo '<form method="post" enctype="multipart/form-data" class="affcf-form" id="affcf-form-element-' . esc_attr( $this->form->id ) . '">';

		// Nonce field.
		wp_nonce_field( 'affcf_submit_form_' . $this->form->id, 'affcf_nonce' );

		// Hidden fields.
		echo '<input type="hidden" name="affcf_form_id" value="' . esc_attr( $this->form->id ) . '">';
		echo '<input type="hidden" name="affcf_action" value="submit_form">';

		if ( $this->is_draft ) {
			echo '<input type="hidden" name="affcf_draft_id" value="' . esc_attr( $this->draft_id ) . '">';
		}

		if ( $this->is_edit ) {
			echo '<input type="hidden" name="affcf_post_id" value="' . esc_attr( $this->post_id ) . '">';
		}

		// Render default WordPress fields.
		$this->render_default_fields();

		// Render ACF/SCF field groups.
		$this->render_field_groups();

		// Render taxonomies.
		$this->render_taxonomies();

		// Submit button.
		$this->render_submit_button();

		echo '</form>';
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Load draft data from database
	 *
	 * @param int $draft_id Draft ID.
	 * @return void
	 */
	private function load_draft( $draft_id ) {
		global $wpdb;

		$drafts_table = $wpdb->prefix . 'affcf_drafts';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $wpdb->prefix, plugin-controlled
		$draft = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$drafts_table} WHERE id = %d AND user_id = %d AND form_id = %d",
				$draft_id,
				get_current_user_id(),
				$this->form->id
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter

		if ( $draft ) {
			$this->draft_id = $draft_id;
			$this->is_draft = true;

			// Decode JSON draft data.
			$this->draft_data = json_decode( $draft->draft_data, true );
			if ( ! is_array( $this->draft_data ) ) {
				$this->draft_data = array();
			}
		}
	}

	/**
	 * Render default WordPress fields
	 *
	 * @return void
	 */
	private function render_default_fields() {
		if ( empty( $this->form->default_fields ) ) {
			return;
		}

		foreach ( $this->form->default_fields as $field_name => $config ) {
			if ( empty( $config['enabled'] ) ) {
				continue;
			}

			$this->render_default_field( $field_name, $config );
		}
	}

	/**
	 * Render a single default field
	 *
	 * @param string $field_name Field name (post_title, post_content, etc.).
	 * @param array  $config Field configuration.
	 * @return void
	 */
	private function render_default_field( $field_name, $config ) {
		$value = '';

		// Priority: 1. Draft data, 2. Post data (edit mode).
		if ( $this->is_draft && isset( $this->draft_data[ $field_name ] ) ) {
			// Use draft data.
			$value = $this->draft_data[ $field_name ];
		} elseif ( $this->is_edit ) {
			// Get existing value from post if editing.
			$post = get_post( $this->post_id );
			switch ( $field_name ) {
				case 'post_title':
					$value = $post->post_title;
					break;
				case 'post_content':
					$value = $post->post_content;
					break;
				case 'post_excerpt':
					$value = $post->post_excerpt;
					break;
				case 'featured_image':
					$value = get_post_thumbnail_id( $this->post_id );
					break;
			}
		}

		// Get field configuration.
		$label       = ! empty( $config['label'] ) ? $config['label'] : $this->get_default_label( $field_name );
		$placeholder = ! empty( $config['placeholder'] ) ? $config['placeholder'] : '';
		$required    = ! empty( $config['required'] );
		$help_text   = ! empty( $config['help_text'] ) ? $config['help_text'] : '';

		echo '<div class="affcf-field-wrapper affcf-default-field affcf-field-' . esc_attr( $field_name ) . '">';

		// Label.
		echo '<label for="affcf_' . esc_attr( $field_name ) . '" class="affcf-field-label">';
		echo esc_html( $label );
		if ( $required ) {
			echo ' <span class="affcf-required">*</span>';
		}
		echo '</label>';

		// Render field based on type.
		switch ( $field_name ) {
			case 'post_title':
				echo '<input type="text" 
					id="affcf_' . esc_attr( $field_name ) . '" 
					name="' . esc_attr( $field_name ) . '" 
					class="affcf-input affcf-input-text" 
					value="' . esc_attr( $value ) . '" 
					placeholder="' . esc_attr( $placeholder ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'post_excerpt':
				echo '<textarea 
					id="affcf_' . esc_attr( $field_name ) . '" 
					name="' . esc_attr( $field_name ) . '" 
					class="affcf-input affcf-input-textarea" 
					rows="3"
					placeholder="' . esc_attr( $placeholder ) . '"
					' . ( $required ? 'required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
				break;

			case 'post_content':
				$editor_type = ! empty( $config['editor_type'] ) ? $config['editor_type'] : 'textarea';

				if ( 'wysiwyg' === $editor_type ) {
					wp_editor(
						$value,
						'affcf_' . $field_name,
						array(
							'textarea_name' => $field_name,
							'textarea_rows' => 10,
							'media_buttons' => false,
							'teeny'         => true,
							'quicktags'     => true,
						)
					);
				} else {
					echo '<textarea 
						id="affcf_' . esc_attr( $field_name ) . '" 
						name="' . esc_attr( $field_name ) . '" 
						class="affcf-input affcf-input-textarea affcf-input-content" 
						rows="10"
						placeholder="' . esc_attr( $placeholder ) . '"
						' . ( $required ? 'required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
				}
				break;

			case 'featured_image':
				$feat_attachment_id = absint( $value );

				echo '<div class="affcf-image-field-wp" data-field-key="' . esc_attr( $field_name ) . '">';

				// Hidden input to store attachment ID.
				echo '<input type="hidden"
					id="affcf_' . esc_attr( $field_name ) . '"
					name="' . esc_attr( $field_name ) . '"
					value="' . esc_attr( $feat_attachment_id ) . '"
					class="affcf-image-value"
					' . ( $required ? 'required' : '' ) . '>';

				// Preview.
				if ( $feat_attachment_id ) {
					$image_url = wp_get_attachment_image_url( $feat_attachment_id, 'medium' );
					if ( $image_url ) {
						echo '<div class="affcf-image-preview-wp">';
						echo '<img src="' . esc_url( $image_url ) . '" alt="">';
						echo '<button type="button" class="affcf-remove-image-btn">&times;</button>';
						echo '</div>';
					}
				}

				echo '<span class="affcf-no-image-text"' . ( $feat_attachment_id ? ' style="display:none;"' : '' ) . '>' . esc_html__( 'No image selected', 'airy-frontend-forms' ) . '</span>';
				echo '<button type="button" class="affcf-add-image-btn" data-field-key="' . esc_attr( $field_name ) . '">' . esc_html__( 'Set Featured Image', 'airy-frontend-forms' ) . '</button>';

				echo '</div>';
				break;
		}

		// Help text.
		if ( $help_text ) {
			echo '<p class="affcf-help-text">' . esc_html( $help_text ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Get default label for field
	 *
	 * @param string $field_name Field name.
	 * @return string Label.
	 */
	private function get_default_label( $field_name ) {
		$labels = array(
			'post_title'     => __( 'Title', 'airy-frontend-forms' ),
			'post_content'   => __( 'Content', 'airy-frontend-forms' ),
			'post_excerpt'   => __( 'Excerpt', 'airy-frontend-forms' ),
			'featured_image' => __( 'Featured Image', 'airy-frontend-forms' ),
		);

		return isset( $labels[ $field_name ] ) ? $labels[ $field_name ] : ucwords( str_replace( '_', ' ', $field_name ) );
	}

	/**
	 * Render field groups
	 *
	 * @return void
	 */
	private function render_field_groups() {
		if ( empty( $this->form->field_groups ) ) {
			return;
		}

		foreach ( $this->form->field_groups as $group_config ) {
			if ( empty( $group_config['enabled_fields'] ) ) {
				continue;
			}

			$this->render_field_group( $group_config );
		}
	}

	/**
	 * Render a single field group
	 *
	 * @param array $group_config Group configuration.
	 * @return void
	 */
	private function render_field_group( $group_config ) {
		$group_id = $group_config['group_id'];

		// Get all field groups for this post type to find the fields.
		$all_groups = $this->field_manager->get_field_groups( $this->form->post_type );

		// Find the matching group.
		$matching_group = null;
		foreach ( $all_groups as $group ) {
			if ( $group['id'] === $group_id ) {
				$matching_group = $group;
				break;
			}
		}

		if ( ! $matching_group || empty( $matching_group['fields'] ) ) {
			return;
		}

		$all_fields = $matching_group['fields'];

		if ( empty( $all_fields ) ) {
			return;
		}

		// First, prepare all fields to be rendered.
		$fields_to_render = array();

		foreach ( $group_config['enabled_fields'] as $field_key ) {
			// Find the field.
			$field = $this->find_field( $all_fields, $field_key );

			if ( ! $field ) {
				continue;
			}

			// Get field configuration from form.
			$field_settings = isset( $group_config['field_settings'][ $field_key ] )
				? $group_config['field_settings'][ $field_key ]
				: array();

			// Merge with field settings.
			$field = array_merge( $field, $field_settings );

			// For group/repeater fields, add enabled sub-fields info.
			if ( in_array( $field['type'], array( 'group', 'repeater' ), true ) ) {

				if ( isset( $group_config['sub_fields_data'][ $field_key ] ) ) {
					$field['enabled_sub_fields'] = $group_config['sub_fields_data'][ $field_key ];
				}
			}

			// For relationship fields, ensure we have fresh ACF data with all settings.
			if ( in_array( $field['type'], array( 'relationship', 'post_object', 'page_link' ), true ) ) {
				$field = $this->enhance_relationship_field( $field );
			}

			// Get field value - Priority: 1. Draft data, 2. Post data (edit mode).
			if ( $this->is_draft && isset( $this->draft_data[ $field_key ] ) ) {
				// Use draft data.
				$field['value'] = $this->draft_data[ $field_key ];
			} elseif ( $this->is_edit ) {
				// Get value from post if editing.
				$edit_value = $this->field_manager->get_field_value( $field_key, $this->post_id );

				// Clone sub-fields stored as individual meta rows.
				if ( 'clone' === $field['type'] && ! empty( $field['sub_fields'] ) ) {
					// Clone field with nested sub-fields: assemble from post_meta
					// using each sub-field's prefixed name as meta key.
					$clone_data = array();
					foreach ( $field['sub_fields'] as $sub_field ) {
						$sub_name = isset( $sub_field['name'] ) ? $sub_field['name'] : '';
						if ( ! empty( $sub_name ) ) {
							$meta_value = get_post_meta( $this->post_id, $sub_name, true );
							if ( '' !== $meta_value ) {
								$clone_data[ $sub_name ] = $meta_value;
							}
						}
					}
					if ( ! empty( $clone_data ) ) {
						$edit_value = $clone_data;
					}
				}

				// Clone sub-field as individual top-level field (compound key):
				// The form may expand clone sub-fields into enabled_fields using
				// clone-modified keys (e.g. "field_PARENT_field_CHILD"). Data is
				// saved under the prefixed NAME via ACF's native pipeline.
				// Use acf_get_value() instead of get_post_meta() so that complex
				// sub-field types (group, repeater) trigger their load_value()
				// filters to assemble nested data from individual meta entries.
				if ( empty( $edit_value ) && function_exists( 'acf_get_field' ) ) {
					$sep = strpos( $field_key, '_field_', 6 );
					if ( false !== $sep ) {
						$parent_key = substr( $field_key, 0, $sep );
						if ( strpos( $parent_key, 'field_' ) === 0 ) {
							$parent_field = acf_get_field( $parent_key );
							if ( $parent_field && 'clone' === $parent_field['type'] && ! empty( $parent_field['sub_fields'] ) ) {
								foreach ( $parent_field['sub_fields'] as $sf ) {
									if ( isset( $sf['key'] ) && $sf['key'] === $field_key && ! empty( $sf['name'] ) ) {
										// Use acf_get_value for complex types, get_post_meta for simple.
										if ( function_exists( 'acf_get_value' ) && in_array( $sf['type'], array( 'group', 'repeater', 'flexible_content', 'clone' ), true ) ) {
											$edit_value = acf_get_value( $this->post_id, $sf );
										} else {
											$edit_value = get_post_meta( $this->post_id, $sf['name'], true );
										}
										break;
									}
								}
							}
						}
					}
				}

				$field['value'] = $edit_value;
			}

			$fields_to_render[] = $field;
		}

		// Render fields with accordion/tab grouping support.
		$this->render_fields_with_layout_support( $fields_to_render );
	}

	/**
	 * Render fields with accordion and tab layout support
	 *
	 * @param array $fields Fields to render.
	 * @return void
	 */
	private function render_fields_with_layout_support( $fields ) {
		$count          = count( $fields );
		$i              = 0;
		$accordion_open = false;

		while ( $i < $count ) {
			$field      = $fields[ $i ];
			$field_type = $field['type'];

			// Handle accordion fields.
			if ( 'accordion' === $field_type ) {
				$is_endpoint = ! empty( $field['endpoint'] );

				if ( $is_endpoint ) {
					// Close the current accordion if open.
					if ( $accordion_open ) {
						echo '</div></div>'; // Close accordion-content and accordion-field.
						$accordion_open = false;
					}
				} else {
					// Close previous accordion if open (new accordion starts).
					if ( $accordion_open ) {
						echo '</div></div>';
					}

					// Start new accordion.
					$label      = isset( $field['label'] ) ? $field['label'] : '';
					$open       = isset( $field['open'] ) ? $field['open'] : false;
					$open_class = $open ? ' affcf-accordion-open' : '';

					echo '<div class="affcf-accordion-field' . esc_attr( $open_class ) . '">';
					echo '<div class="affcf-accordion-header">';
					echo '<span class="affcf-accordion-title">' . esc_html( $label ) . '</span>';
					echo '<span class="affcf-accordion-icon">&#9660;</span>';
					echo '</div>';
					echo '<div class="affcf-accordion-content"';
					if ( ! $open ) {
						echo ' style="display: none;"';
					}
					echo '>';

					$accordion_open = true;
				}
				++$i;
				continue;
			}

			// Handle tab fields - collect consecutive tabs and their content fields into a tab group.
			if ( 'tab' === $field_type ) {
				$tabs = array();

				// Collect all consecutive tabs and the fields between them.
				while ( $i < $count && 'tab' === $fields[ $i ]['type'] ) {
					$tab_field  = $fields[ $i ];
					$tab_fields = array();
					++$i;

					// Collect fields until next tab, accordion, or end.
					while ( $i < $count && 'tab' !== $fields[ $i ]['type'] && 'accordion' !== $fields[ $i ]['type'] ) {
						$tab_fields[] = $fields[ $i ];
						++$i;
					}

					$tabs[] = array(
						'tab'    => $tab_field,
						'fields' => $tab_fields,
					);
				}

				// Render the tab group (stays inside accordion if one is open).
				$this->render_tab_group( $tabs );
				continue; // $i already advanced.
			}

			// Render regular field.
			$this->render_field( $field );
			++$i;
		}

		// Close any remaining open accordion.
		if ( $accordion_open ) {
			echo '</div></div>';
		}
	}

	/**
	 * Render a group of tabs as a tabbed interface (WP admin style)
	 *
	 * @param array $tabs Array of tab data, each with 'tab' and 'fields' keys.
	 * @return void
	 */
	private function render_tab_group( $tabs ) {
		if ( empty( $tabs ) ) {
			return;
		}

		$group_id = 'affcf-tabgroup-' . wp_unique_id();

		echo '<div class="affcf-tab-group" data-tab-group="' . esc_attr( $group_id ) . '">';

		// Tab navigation bar.
		echo '<ul class="affcf-tab-nav">';
		foreach ( $tabs as $index => $tab_data ) {
			$active_class = ( 0 === $index ) ? ' active' : '';
			$label        = isset( $tab_data['tab']['label'] ) ? $tab_data['tab']['label'] : '';
			echo '<li class="affcf-tab-nav-item' . esc_attr( $active_class ) . '" data-tab-index="' . esc_attr( $index ) . '">';
			echo '<a href="#">' . esc_html( $label ) . '</a>';
			echo '</li>';
		}
		echo '</ul>';

		// Tab content panels.
		foreach ( $tabs as $index => $tab_data ) {
			$active_class = ( 0 === $index ) ? ' active' : '';

			echo '<div class="affcf-tab-panel' . esc_attr( $active_class ) . '" data-tab-index="' . esc_attr( $index ) . '"';
			if ( 0 !== $index ) {
				echo ' style="display: none;"';
			}
			echo '>';
			foreach ( $tab_data['fields'] as $tab_field ) {
				$this->render_field( $tab_field );
			}
			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Enhance relationship field with fresh ACF data
	 *
	 * @param array $field Field array.
	 * @return array Enhanced field array.
	 */
	private function enhance_relationship_field( $field ) {
		// If ACF is active, fetch fresh field data to ensure we have post_type settings.
		if ( function_exists( 'acf_get_field' ) && ! empty( $field['key'] ) ) {
			$fresh_field = acf_get_field( $field['key'] );

			if ( $fresh_field ) {
				// Merge fresh data, prioritizing post_type from fresh data.
				if ( isset( $fresh_field['post_type'] ) ) {
					$field['post_type'] = $fresh_field['post_type'];
				}

				// Handle 'multiple' setting intelligently.
				if ( 'relationship' === $fresh_field['type'] ) {
					// Relationship fields: ALWAYS default to multiple unless ACF explicitly sets it to 0.
					// This ensures multi-select behavior for relationship fields.
					$field['multiple'] = isset( $fresh_field['multiple'] ) && 0 === $fresh_field['multiple'] ? 0 : 1;
				} else {
					// For post_object and page_link, respect ACF setting exactly.
					$field['multiple'] = isset( $fresh_field['multiple'] ) ? $fresh_field['multiple'] : 0;
				}

				if ( isset( $fresh_field['allow_null'] ) ) {
					$field['allow_null'] = $fresh_field['allow_null'];
				}
			}
		}

		return $field;
	}

	/**
	 * Find field in array by key
	 *
	 * @param array  $fields Fields array.
	 * @param string $field_key Field key to find.
	 * @return array|null Field data or null.
	 */
	private function find_field( $fields, $field_key ) {
		foreach ( $fields as $field ) {
			if ( $field['key'] === $field_key ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * Render a single field
	 *
	 * @param array $field Field configuration.
	 * @return void
	 */
	private function render_field( $field ) {
		$field_type  = $field['type'];
		$field_key   = $field['key'];
		$label       = ! empty( $field['custom_label'] ) ? $field['custom_label'] : $field['label'];
		$required    = ! empty( $field['required'] );
		$help_text   = ! empty( $field['help_text'] ) ? $field['help_text'] : '';
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : '';
		$value       = isset( $field['value'] ) ? $field['value'] : '';

		echo '<div class="affcf-field-wrapper affcf-field-type-' . esc_attr( $field_type ) . '" data-field-key="' . esc_attr( $field_key ) . '">';

		// Label (except for certain types).
		if ( ! in_array( $field_type, array( 'true_false', 'message' ), true ) ) {
			echo '<label for="' . esc_attr( $field_key ) . '" class="affcf-field-label">';
			echo esc_html( $label );
			if ( $required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';
		}

		// Render field based on type.
		switch ( $field_type ) {
			case 'text':
			case 'email':
			case 'url':
			case 'number':
			case 'range':
			case 'password':
				$this->render_text_field( $field, $value, $placeholder, $required );
				break;

			case 'textarea':
				$this->render_textarea_field( $field, $value, $placeholder, $required );
				break;

			case 'select':
				$this->render_select_field( $field, $value, $required );
				break;

			case 'checkbox':
				$this->render_checkbox_field( $field, $value );
				break;

			case 'radio':
			case 'button_group':
				$this->render_radio_field( $field, $value, $required );
				break;

			case 'true_false':
				$this->render_true_false_field( $field, $value );
				break;

			case 'wysiwyg':
				$this->render_wysiwyg_field( $field, $value, $placeholder, $required );
				break;

			case 'file':
				$this->render_file_field( $field, $value, $required );
				break;

			case 'image':
				$this->render_image_field( $field, $value, $required );
				break;

			case 'gallery':
				$this->render_gallery_field( $field, $value, $required );
				break;

			case 'date_picker':
			case 'date_time_picker':
			case 'time_picker':
				$this->render_date_field( $field, $value, $placeholder, $required );
				break;

			case 'color_picker':
				$this->render_color_field( $field, $value, $required );
				break;

			case 'repeater':
				$this->render_repeater_field( $field, $value );
				break;

			case 'group':
				$this->render_group_field( $field, $value );
				break;

			case 'post_object':
			case 'relationship':
			case 'page_link':
				$this->render_relationship_field( $field, $value, $required );
				break;

			case 'taxonomy':
				$this->render_taxonomy_field( $field, $value, $required );
				break;

			case 'link':
				$this->render_link_field( $field, $value, $required );
				break;

			case 'user':
				$this->render_user_field( $field, $value, $required );
				break;

			case 'oembed':
				$this->render_oembed_field( $field, $value, $placeholder, $required );
				break;

			case 'message':
				$this->render_message_field( $field );
				break;

			case 'tab':
				$this->render_tab_field( $field );
				break;

			case 'accordion':
				// Accordions are handled by render_fields_with_layout_support.
				// If called directly, just render as a visual element.
				$acc_label = isset( $field['label'] ) ? $field['label'] : '';
				echo '<div class="affcf-accordion-standalone">';
				echo '<strong>' . esc_html( $acc_label ) . '</strong>';
				echo '</div>';
				break;

			case 'flexible_content':
				$this->render_flexible_content_field( $field, $value );
				break;

			case 'nav_menu':
				$this->render_nav_menu_field( $field, $value, $required );
				break;

			case 'icon_picker':
				$this->render_icon_picker_field( $field, $value, $required );
				break;

			case 'google_map':
				$this->render_google_map_field( $field, $value, $required );
				break;

			case 'clone':
				$this->render_clone_field( $field, $value );
				break;

			default:
				// Unsupported field type message.
				/* translators: %s: field type name */
				echo '<p class="affcf-notice">' . sprintf( esc_html__( 'Field type "%s" is not yet supported.', 'airy-frontend-forms' ), esc_html( $field_type ) ) . '</p>';
				break;
		}

		// Help text.
		if ( $help_text ) {
			echo '<p class="affcf-help-text">' . esc_html( $help_text ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Render text field
	 *
	 * @param array  $field Field configuration.
	 * @param mixed  $value Field value.
	 * @param string $placeholder Placeholder text.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_text_field( $field, $value, $placeholder, $required ) {
		$field_type = $field['type'];

		// Number field with WordPress admin-like spinner.
		if ( 'number' === $field_type ) {
			$min_val  = isset( $field['min'] ) ? $field['min'] : '';
			$max_val  = isset( $field['max'] ) ? $field['max'] : '';
			$step_val = isset( $field['step'] ) ? $field['step'] : '1';

			echo '<div class="affcf-number-field-wp">';
			echo '<input type="number"
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-input"
				value="' . esc_attr( $value ) . '"
				placeholder="' . esc_attr( $placeholder ) . '"
				' . ( '' !== $min_val ? 'min="' . esc_attr( $min_val ) . '"' : '' ) . '
				' . ( '' !== $max_val ? 'max="' . esc_attr( $max_val ) . '"' : '' ) . '
				step="' . esc_attr( $step_val ) . '"
				' . ( $required ? 'required' : '' ) . '>';
			echo '<div class="affcf-number-spinner">';
			echo '<button type="button" class="affcf-number-up" data-field="' . esc_attr( $field['key'] ) . '">&#9650;</button>';
			echo '<button type="button" class="affcf-number-down" data-field="' . esc_attr( $field['key'] ) . '">&#9660;</button>';
			echo '</div>';
			echo '</div>';
			return;
		}

		// URL field with WordPress admin-like globe icon.
		if ( 'url' === $field_type ) {
			echo '<div class="affcf-url-field-wp">';
			echo '<span class="affcf-url-icon dashicons dashicons-admin-site"></span>';
			echo '<input type="url"
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-input"
				value="' . esc_attr( $value ) . '"
				placeholder="' . esc_attr( $placeholder ? $placeholder : 'https://' ) . '"
				' . ( $required ? 'required' : '' ) . '>';
			echo '</div>';
			return;
		}

		// Range field with WordPress admin-like slider.
		if ( 'range' === $field_type ) {
			$min_val  = isset( $field['min'] ) ? $field['min'] : 0;
			$max_val  = isset( $field['max'] ) ? $field['max'] : 100;
			$step_val = isset( $field['step'] ) ? $field['step'] : 1;
			$cur_val  = '' !== $value ? $value : $min_val;

			echo '<div class="affcf-range-field-wp">';
			echo '<input type="range"
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-range-slider"
				value="' . esc_attr( $cur_val ) . '"
				min="' . esc_attr( $min_val ) . '"
				max="' . esc_attr( $max_val ) . '"
				step="' . esc_attr( $step_val ) . '"
				' . ( $required ? 'required' : '' ) . '>';
			echo '<div class="affcf-range-number">';
			echo '<input type="number"
				class="affcf-range-value-input"
				value="' . esc_attr( $cur_val ) . '"
				min="' . esc_attr( $min_val ) . '"
				max="' . esc_attr( $max_val ) . '"
				step="' . esc_attr( $step_val ) . '"
				data-field="' . esc_attr( $field['key'] ) . '">';
			echo '</div>';
			echo '</div>';
			return;
		}

		// Password field with WordPress admin-like styling.
		if ( 'password' === $field_type ) {
			echo '<div class="affcf-password-field-wp">';
			echo '<input type="password"
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-input"
				value="' . esc_attr( $value ) . '"
				placeholder="' . esc_attr( $placeholder ) . '"
				' . ( $required ? 'required' : '' ) . '>';
			echo '<button type="button" class="affcf-password-toggle dashicons dashicons-visibility" data-field="' . esc_attr( $field['key'] ) . '"></button>';
			echo '</div>';
			return;
		}

		// Email field with WordPress admin-like styling.
		if ( 'email' === $field_type ) {
			echo '<div class="affcf-email-field-wp">';
			echo '<input type="email"
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-input"
				value="' . esc_attr( $value ) . '"
				placeholder="' . esc_attr( $placeholder ) . '"
				' . ( $required ? 'required' : '' ) . '>';
			echo '</div>';
			return;
		}

		// Default text field with WordPress admin-like styling.
		echo '<div class="affcf-text-field-wp">';
		echo '<input type="text"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			class="affcf-input"
			value="' . esc_attr( $value ) . '"
			placeholder="' . esc_attr( $placeholder ) . '"
			' . ( $required ? 'required' : '' ) . '>';
		echo '</div>';
	}

	/**
	 * Render textarea field
	 *
	 * @param array  $field Field configuration.
	 * @param mixed  $value Field value.
	 * @param string $placeholder Placeholder text.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_textarea_field( $field, $value, $placeholder, $required ) {
		$rows = isset( $field['rows'] ) ? absint( $field['rows'] ) : 5;

		// WordPress admin-like textarea.
		echo '<div class="affcf-textarea-field-wp">';
		echo '<textarea
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			class="affcf-input"
			rows="' . esc_attr( $rows ) . '"
			placeholder="' . esc_attr( $placeholder ) . '"
			' . ( $required ? 'required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
		echo '</div>';
	}

	/**
	 * Render select field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_select_field( $field, $value, $required ) {
		$multiple = ! empty( $field['multiple'] );
		$choices  = isset( $field['choices'] ) ? $field['choices'] : array();

		// WordPress admin-like select field.
		if ( $multiple ) {
			// Multi-select with WordPress admin-like styling.
			echo '<select
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '[]"
				class="affcf-select-multi-wp"
				multiple
				' . ( $required ? 'required' : '' ) . '
				size="' . absint( min( count( $choices ), 8 ) ) . '">';

			foreach ( $choices as $choice_value => $choice_label ) {
				$selected = is_array( $value ) && in_array( $choice_value, $value, true );

				echo '<option value="' . esc_attr( $choice_value ) . '" ' . selected( $selected, true, false ) . '>';
				echo esc_html( $choice_label );
				echo '</option>';
			}

			echo '</select>';
		} else {
			// Single select with WordPress admin-like styling.
			// Normalize array value to string (can happen for selects inside clone groups).
			if ( is_array( $value ) ) {
				$value = ! empty( $value ) ? reset( $value ) : '';
			}

			echo '<select
				id="' . esc_attr( $field['key'] ) . '"
				name="' . esc_attr( $field['key'] ) . '"
				class="affcf-input affcf-input-select"
				' . ( $required ? 'required' : '' ) . '>';

			echo '<option value="">' . esc_html__( 'Select', 'airy-frontend-forms' ) . '</option>';

			foreach ( $choices as $choice_value => $choice_label ) {
				$selected = ( (string) $value === (string) $choice_value );

				echo '<option value="' . esc_attr( $choice_value ) . '" ' . selected( $selected, true, false ) . '>';
				echo esc_html( $choice_label );
				echo '</option>';
			}

			echo '</select>';
		}
	}

	/**
	 * Render checkbox field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_checkbox_field( $field, $value ) {
		$choices = isset( $field['choices'] ) ? $field['choices'] : array();
		$value   = is_array( $value ) ? $value : array();

		// WordPress admin-like checkbox group.
		echo '<div class="affcf-checkbox-group-wp">';

		foreach ( $choices as $choice_value => $choice_label ) {
			$checked = in_array( $choice_value, $value, true );

			echo '<label>';
			echo '<input type="checkbox"
				name="' . esc_attr( $field['key'] ) . '[]"
				value="' . esc_attr( $choice_value ) . '"
				' . checked( $checked, true, false ) . '>';
			echo '<span>' . esc_html( $choice_label ) . '</span>';
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render radio field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_radio_field( $field, $value, $required ) {
		$choices = isset( $field['choices'] ) ? $field['choices'] : array();

		// Button group field with WordPress admin-like toggle buttons.
		if ( 'button_group' === $field['type'] ) {
			echo '<div class="affcf-button-group-wp">';

			foreach ( $choices as $choice_value => $choice_label ) {
				$checked = ( (string) $value === (string) $choice_value );

				echo '<label class="' . ( $checked ? 'active' : '' ) . '">';
				echo '<input type="radio"
					name="' . esc_attr( $field['key'] ) . '"
					value="' . esc_attr( $choice_value ) . '"
					' . checked( $checked, true, false ) . '
					' . ( $required ? 'required' : '' ) . '>';
				echo '<span>' . esc_html( $choice_label ) . '</span>';
				echo '</label>';
			}

			echo '</div>';
			return;
		}

		// Regular radio field with WordPress admin-like styling.
		echo '<div class="affcf-radio-group-wp">';

		foreach ( $choices as $choice_value => $choice_label ) {
			$checked = ( (string) $value === (string) $choice_value );

			echo '<label>';
			echo '<input type="radio"
				name="' . esc_attr( $field['key'] ) . '"
				value="' . esc_attr( $choice_value ) . '"
				' . checked( $checked, true, false ) . '
				' . ( $required ? 'required' : '' ) . '>';
			echo '<span>' . esc_html( $choice_label ) . '</span>';
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render true/false field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_true_false_field( $field, $value ) {
		$checked = ! empty( $value );
		$message = isset( $field['message'] ) ? $field['message'] : '';

		// WordPress admin-like true/false field.
		echo '<div class="affcf-true-false-wp">';
		echo '<input type="checkbox"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			value="1"
			' . checked( $checked, true, false ) . '>';

		if ( $message ) {
			echo '<span class="affcf-true-false-message">' . esc_html( $message ) . '</span>';
		}

		echo '</div>';
	}

	/**
	 * Render WYSIWYG field
	 *
	 * @param array  $field Field configuration.
	 * @param mixed  $value Field value.
	 * @param string $placeholder Placeholder text.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_wysiwyg_field( $field, $value, $placeholder, $required ) {
		$editor_id = 'affcf_' . str_replace( array( '-', '.' ), '_', $field['key'] );

		wp_editor(
			$value,
			$editor_id,
			array(
				'textarea_name' => $field['key'],
				'textarea_rows' => isset( $field['rows'] ) ? absint( $field['rows'] ) : 10,
				'media_buttons' => false,
				'teeny'         => true,
				'quicktags'     => true,
				'tinymce'       => array(
					'toolbar1' => 'bold,italic,underline,link,unlink,bullist,numlist',
				),
			)
		);

		if ( $required ) {
			echo '<input type="hidden" class="affcf-wysiwyg-required" data-editor="' . esc_attr( $editor_id ) . '" required>';
		}
	}

	/**
	 * Render file field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_file_field( $field, $value, $required ) {
		// Convert to float to prevent "string * int" error.
		// Use 2MB default if not set or 0.
		$max_size   = ( isset( $field['max_size'] ) && $field['max_size'] > 0 )
			? floatval( $field['max_size'] )
			: 2; // MB.
		$mime_types = isset( $field['mime_types'] ) ? $field['mime_types'] : '';

		// Normalize value to attachment ID.
		$attachment_id = 0;
		if ( ! empty( $value ) ) {
			if ( is_numeric( $value ) ) {
				$attachment_id = absint( $value );
			} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
				$attachment_id = absint( $value['ID'] );
			} elseif ( is_object( $value ) && isset( $value->ID ) ) {
				$attachment_id = absint( $value->ID );
			}
		}

		// WordPress admin-like file field.
		echo '<div class="affcf-file-field-wp">';

		// Hidden input for attachment ID.
		echo '<input type="hidden"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			value="' . esc_attr( $attachment_id ) . '"
			class="affcf-file-value"
			' . ( $required ? 'required' : '' ) . '>';

		// Hidden file input.
		echo '<input type="file"
			id="' . esc_attr( $field['key'] ) . '_file"
			name="' . esc_attr( $field['key'] ) . '_file"
			class="affcf-file-input-hidden"
			data-max-size="' . esc_attr( $max_size * 1024 * 1024 ) . '"
			style="display: none;">';

		// File preview (if exists).
		if ( $attachment_id ) {
			$file_url  = wp_get_attachment_url( $attachment_id );
			$file_name = $file_url ? basename( $file_url ) : '';

			if ( $file_name ) {
				echo '<div class="affcf-file-preview-wp">';
				echo '<span class="affcf-file-icon dashicons dashicons-media-default"></span>';
				echo '<span class="affcf-file-name">' . esc_html( $file_name ) . '</span>';
				echo '<span class="affcf-remove-file-btn dashicons dashicons-no-alt" data-field="' . esc_attr( $field['key'] ) . '"></span>';
				echo '</div>';
			}
		}

		// "No file selected" text and Add File button.
		echo '<span class="affcf-no-file-text"' . ( $attachment_id ? ' style="display:none;"' : '' ) . '>' . esc_html__( 'No file selected', 'airy-frontend-forms' ) . '</span>';
		echo '<label for="' . esc_attr( $field['key'] ) . '_file" class="affcf-add-file-btn">' . esc_html__( 'Add File', 'airy-frontend-forms' ) . '</label>';

		echo '</div>';
	}

	/**
	 * Render image field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_image_field( $field, $value, $required ) {
		// Convert to float to prevent "string * int" error.
		// Use 2MB default if not set or 0.
		$max_size = ( isset( $field['max_size'] ) && $field['max_size'] > 0 )
			? floatval( $field['max_size'] )
			: 2; // MB.

		// Normalize value to attachment ID.
		$attachment_id = 0;
		if ( ! empty( $value ) ) {
			// Handle string numbers (from draft data JSON).
			if ( is_string( $value ) && is_numeric( $value ) ) {
				$attachment_id = absint( $value );
			} elseif ( is_numeric( $value ) ) {
				// Return format: Image ID.
				$attachment_id = absint( $value );
			} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
				// Return format: Image Array.
				$attachment_id = absint( $value['ID'] );
			} elseif ( is_object( $value ) && isset( $value->ID ) ) {
				// Return format: Image Object.
				$attachment_id = absint( $value->ID );
			} elseif ( is_string( $value ) && filter_var( $value, FILTER_VALIDATE_URL ) ) {
				// Return format: Image URL - try to get ID from URL.
				$attachment_id = attachment_url_to_postid( $value );
			}
		}

		// WordPress admin-like image field (uses WP Media Library).
		echo '<div class="affcf-image-field-wp" data-field-key="' . esc_attr( $field['key'] ) . '">';

		// Hidden input for attachment ID.
		echo '<input type="hidden"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			value="' . esc_attr( $attachment_id ) . '"
			class="affcf-image-value"
			' . ( $required ? 'required' : '' ) . '>';

		// Image preview (if exists).
		if ( $attachment_id ) {
			$image_url = wp_get_attachment_image_url( $attachment_id, 'medium' );

			if ( $image_url ) {
				echo '<div class="affcf-image-preview-wp">';
				echo '<img src="' . esc_url( $image_url ) . '" alt="">';
				echo '<button type="button" class="affcf-remove-image-btn" data-field="' . esc_attr( $field['key'] ) . '">&times;</button>';
				echo '</div>';
			}
		}

		// "No image selected" text and Add Image button (opens WP Media Library).
		echo '<span class="affcf-no-image-text"' . ( $attachment_id ? ' style="display:none;"' : '' ) . '>' . esc_html__( 'No image selected', 'airy-frontend-forms' ) . '</span>';
		echo '<button type="button" class="affcf-add-image-btn" data-field-key="' . esc_attr( $field['key'] ) . '">' . esc_html__( 'Add Image', 'airy-frontend-forms' ) . '</button>';

		echo '</div>';
	}

	/**
	 * Render gallery field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_gallery_field( $field, $value, $required ) {
		$max_files = isset( $field['max'] ) ? absint( $field['max'] ) : 10;
		// Convert to float to prevent "string * int" error.
		// Use 2MB default if not set or 0.
		$max_size = ( isset( $field['max_size'] ) && $field['max_size'] > 0 )
			? floatval( $field['max_size'] )
			: 2; // MB per file.

		// Normalize value to array of attachment IDs.
		$attachment_ids = array();
		if ( ! empty( $value ) ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					// Handle different ACF return formats AND string numbers from draft.
					if ( is_string( $item ) && is_numeric( $item ) ) {
						// String number from draft JSON.
						$id               = absint( $item );
						$attachment_ids[] = $id;
					} elseif ( is_numeric( $item ) ) {
						// Return format: Image ID.
						$id               = absint( $item );
						$attachment_ids[] = $id;
					} elseif ( is_array( $item ) && isset( $item['ID'] ) ) {
						// Return format: Image Array.
						$id               = absint( $item['ID'] );
						$attachment_ids[] = $id;
					} elseif ( is_object( $item ) && isset( $item->ID ) ) {
						// Return format: Image Object.
						$id               = absint( $item->ID );
						$attachment_ids[] = $id;
					}
				}
			} elseif ( is_string( $value ) && is_numeric( $value ) ) {
				// Single string number.
				$attachment_ids[] = absint( $value );
			} elseif ( is_numeric( $value ) ) {
				// Single ID.
				$attachment_ids[] = absint( $value );
			}
		}

		// WordPress admin-like gallery field.
		echo '<div class="affcf-gallery-field-wp" data-max-files="' . esc_attr( $max_files ) . '" data-field-key="' . esc_attr( $field['key'] ) . '">';

		// Gallery items container.
		echo '<div class="affcf-gallery-items" data-field-key="' . esc_attr( $field['key'] ) . '">';

		if ( ! empty( $attachment_ids ) ) {
			foreach ( $attachment_ids as $attachment_id ) {
				$image_url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );

				if ( $image_url ) {
					echo '<div class="affcf-gallery-item" data-attachment-id="' . esc_attr( $attachment_id ) . '">';
					echo '<img src="' . esc_url( $image_url ) . '" alt="">';
					echo '<button type="button" class="affcf-gallery-item-remove">&times;</button>';
					echo '<input type="hidden" name="' . esc_attr( $field['key'] ) . '[]" value="' . esc_attr( $attachment_id ) . '">';
					echo '</div>';
				}
			}
		}

		echo '</div>'; // .affcf-gallery-items

		// Gallery actions bar.
		echo '<div class="affcf-gallery-actions">';

		// Add to gallery button (opens WP Media Library).
		echo '<button type="button" class="affcf-add-to-gallery-btn" data-field-key="' . esc_attr( $field['key'] ) . '">';
		echo esc_html__( 'Add to gallery', 'airy-frontend-forms' );
		echo '</button>';

		// Bulk actions.
		echo '<div class="affcf-bulk-actions">';
		echo '<select class="affcf-gallery-bulk-select" data-field-key="' . esc_attr( $field['key'] ) . '">';
		echo '<option value="">' . esc_html__( 'Bulk actions', 'airy-frontend-forms' ) . '</option>';
		echo '<option value="remove_all">' . esc_html__( 'Remove all', 'airy-frontend-forms' ) . '</option>';
		echo '</select>';
		echo '</div>';

		echo '</div>'; // .affcf-gallery-actions

		if ( $required ) {
			echo '<input type="hidden" class="affcf-gallery-required" data-field-key="' . esc_attr( $field['key'] ) . '" required>';
		}

		echo '</div>'; // .affcf-gallery-field-wp
	}

	/**
	 * Render date field
	 *
	 * @param array  $field Field configuration.
	 * @param mixed  $value Field value.
	 * @param string $placeholder Placeholder text.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_date_field( $field, $value, $placeholder, $required ) {
		$input_type = 'text';
		$data_type  = '';

		switch ( $field['type'] ) {
			case 'date_picker':
				$input_type = 'date';
				$data_type  = 'date';
				// Convert ACF date value to HTML5 date format (Y-m-d).
				// ACF may store as Ymd (20250219) or return formatted (19/02/2025).
				$value = $this->convert_to_html5_date( $value, 'Y-m-d' );
				break;
			case 'date_time_picker':
				$input_type = 'datetime-local';
				$data_type  = 'datetime';
				// Convert to HTML5 datetime-local format (Y-m-d\TH:i).
				$value = $this->convert_to_html5_date( $value, 'Y-m-d\TH:i' );
				break;
			case 'time_picker':
				$input_type = 'time';
				$data_type  = 'time';
				// Convert to HTML5 time format (H:i).
				$value = $this->convert_to_html5_date( $value, 'H:i' );
				break;
		}

		echo '<input type="' . esc_attr( $input_type ) . '"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			class="affcf-input affcf-input-' . esc_attr( $field['type'] ) . '"
			value="' . esc_attr( $value ) . '"
			placeholder="' . esc_attr( $placeholder ) . '"
			data-type="' . esc_attr( $data_type ) . '"
			' . ( $required ? 'required' : '' ) . '>';
	}

	/**
	 * Convert a date/time value from any ACF format to the target HTML5 format.
	 *
	 * @param string $value  The date/time value in any format.
	 * @param string $target The target format (e.g. 'Y-m-d', 'Y-m-d\TH:i', 'H:i').
	 * @return string Converted value, or original if conversion fails.
	 */
	private function convert_to_html5_date( $value, $target ) {
		if ( empty( $value ) || ! is_string( $value ) ) {
			return '';
		}

		// Try common ACF date/time formats.
		$formats = array(
			'Ymd',             // ACF save format for date_picker (20250219).
			'Y-m-d H:i:s',    // ACF save format for date_time_picker.
			'Y-m-d H:i',      // Datetime without seconds.
			'Y-m-d\TH:i:s',   // ISO 8601 with seconds.
			'Y-m-d\TH:i',     // ISO 8601 without seconds.
			'Y-m-d',           // HTML5 date format.
			'H:i:s',           // ACF save format for time_picker.
			'H:i',             // HTML5 time format.
			'g:i a',           // 12-hour format (2:30 pm).
			'g:i A',           // 12-hour format (2:30 PM).
			'd/m/Y',           // Common display format.
			'd/m/Y g:i a',    // Display format with time.
			'm/d/Y',           // US date format.
			'F j, Y',         // Long date format (February 19, 2025).
			'd-m-Y',           // Dashed European format.
		);

		foreach ( $formats as $format ) {
			$date = DateTime::createFromFormat( $format, $value );
			if ( $date && $date->format( $format ) === $value ) {
				return $date->format( $target );
			}
		}

		// Fallback: try strtotime() for flexible parsing.
		$timestamp = strtotime( $value );
		if ( false !== $timestamp && $timestamp > 0 ) {
			return gmdate( $target, $timestamp );
		}

		return $value;
	}

	/**
	 * Render color picker field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_color_field( $field, $value, $required ) {
		$default_value = isset( $field['default_value'] ) ? $field['default_value'] : '#000000';
		$value         = ! empty( $value ) ? $value : $default_value;

		echo '<input type="color" 
			id="' . esc_attr( $field['key'] ) . '" 
			name="' . esc_attr( $field['key'] ) . '" 
			class="affcf-input affcf-input-color" 
			value="' . esc_attr( $value ) . '"
			' . ( $required ? 'required' : '' ) . '>';
	}

	/**
	 * Render repeater field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_repeater_field( $field, $value ) {
		$min          = isset( $field['min'] ) ? absint( $field['min'] ) : 0;
		$max          = isset( $field['max'] ) ? absint( $field['max'] ) : 0;
		$button_label = isset( $field['button_label'] ) ? $field['button_label'] : __( 'Add Row', 'airy-frontend-forms' );

		// Get sub-fields from field array (already populated by Field Manager).
		$sub_fields = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();

		// Filter sub-fields based on enabled_sub_fields if set.
		if ( isset( $field['enabled_sub_fields'] ) && ! empty( $field['enabled_sub_fields'] ) ) {
			$enabled_keys = $field['enabled_sub_fields'];
			$sub_fields   = array_filter(
				$sub_fields,
				function ( $sub_field ) use ( $enabled_keys ) {
					$key = isset( $sub_field['key'] ) ? $sub_field['key'] : $sub_field['name'];
					return in_array( $key, $enabled_keys, true );
				}
			);
		}

		$value     = is_array( $value ) ? $value : array();
		$row_count = max( count( $value ), $min > 0 ? $min : 1 );

		echo '<div class="affcf-repeater-wrapper"
			data-field-key="' . esc_attr( $field['key'] ) . '"
			data-min="' . esc_attr( $min ) . '"
			data-max="' . esc_attr( $max ) . '">';

		echo '<div class="affcf-repeater-rows">';

		// Render existing rows.
		for ( $i = 0; $i < $row_count; $i++ ) {
			$row_value = isset( $value[ $i ] ) ? $value[ $i ] : array();
			$this->render_repeater_row( $field, $sub_fields, $row_value, $i );
		}

		echo '</div>';

		// Add row button.
		echo '<button type="button" class="affcf-button affcf-add-repeater-row" data-field-key="' . esc_attr( $field['key'] ) . '">';
		echo '<span class="dashicons dashicons-plus-alt"></span> ';
		echo esc_html( $button_label );
		echo '</button>';

		// Template row (hidden).
		echo '<div class="affcf-repeater-template" style="display:none;" data-field-key="' . esc_attr( $field['key'] ) . '">';
		$this->render_repeater_row( $field, $sub_fields, array(), '{INDEX}' );
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render repeater row
	 *
	 * @param array      $field Parent field configuration.
	 * @param array      $sub_fields Sub-fields array.
	 * @param array      $row_value Row value.
	 * @param int|string $index Row index.
	 * @return void
	 */
	private function render_repeater_row( $field, $sub_fields, $row_value, $index ) {
		echo '<div class="affcf-repeater-row" data-index="' . esc_attr( $index ) . '">';

		// Row header.
		echo '<div class="affcf-repeater-row-header">';
		/* translators: %s: row number with HTML span wrapper */
		echo '<span class="affcf-row-number">' . sprintf( esc_html__( 'Row %s', 'airy-frontend-forms' ), '<span class="affcf-row-index">' . esc_html( '{INDEX}' === $index ? '{INDEX}' : $index + 1 ) . '</span>' ) . '</span>';
		echo '<button type="button" class="affcf-remove-repeater-row" aria-label="' . esc_attr__( 'Remove row', 'airy-frontend-forms' ) . '">';
		echo '<span class="dashicons dashicons-trash"></span>';
		echo '</button>';
		echo '</div>';

		// Sub-fields.
		echo '<div class="affcf-repeater-fields">';

		foreach ( $sub_fields as $sub_field ) {
			$sub_field_key  = $sub_field['key'];
			$sub_field_name = $field['key'] . '[' . $index . '][' . $sub_field_key . ']';
			// ACF's get_field() returns repeater rows keyed by sub-field name
			// (not key), so try key first, then name as fallback.
			$sub_field_value = isset( $row_value[ $sub_field_key ] ) ? $row_value[ $sub_field_key ] : '';
			if ( '' === $sub_field_value && ! empty( $sub_field['name'] ) && isset( $row_value[ $sub_field['name'] ] ) ) {
				$sub_field_value = $row_value[ $sub_field['name'] ];
			}

			// Render sub-field.
			echo '<div class="affcf-field-wrapper affcf-sub-field">';

			// Label.
			$label    = ! empty( $sub_field['custom_label'] ) ? $sub_field['custom_label'] : $sub_field['label'];
			$required = ! empty( $sub_field['required'] );

			echo '<label for="' . esc_attr( $sub_field_name ) . '" class="affcf-field-label">';
			echo esc_html( $label );
			if ( $required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';

			// Render based on type.
			$this->render_sub_field( $sub_field, $sub_field_name, $sub_field_value, $required );

			echo '</div>';
		}

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render sub-field (for repeater/group)
	 *
	 * @param array  $field Sub-field configuration.
	 * @param string $field_name Field name attribute.
	 * @param mixed  $value Field value.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_sub_field( $field, $field_name, $value, $required ) {
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : '';

		// For file/image fields in nested structures, construct proper file input name.
		// Convert: group[sub_field] -> group[sub_field_file].
		// Instead of: group[sub_field]_file (which PHP can't parse).
		$file_input_name = $field_name;
		if ( in_array( $field['type'], array( 'file', 'image' ), true ) && false !== strpos( $field_name, '[' ) ) {
			// Remove closing bracket, add _file, then add bracket back.
			$file_input_name = rtrim( $field_name, ']' ) . '_file]';
		} else {
			$file_input_name = $field_name . '_file';
		}

		switch ( $field['type'] ) {
			case 'text':
			case 'email':
			case 'url':
			case 'number':
				$input_type = ( 'number' === $field['type'] ) ? 'number' : 'text';
				echo '<input type="' . esc_attr( $input_type ) . '"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input"
					value="' . esc_attr( $value ) . '"
					placeholder="' . esc_attr( $placeholder ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'range':
				$min_val = isset( $field['min'] ) ? $field['min'] : 0;
				$max_val = isset( $field['max'] ) ? $field['max'] : 100;
				$step    = isset( $field['step'] ) ? $field['step'] : 1;
				echo '<div class="affcf-range-wrapper">';
				echo '<input type="range"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-range-input"
					value="' . esc_attr( $value ? $value : $min_val ) . '"
					min="' . esc_attr( $min_val ) . '"
					max="' . esc_attr( $max_val ) . '"
					step="' . esc_attr( $step ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				echo '<span class="affcf-range-value">' . esc_html( $value ? $value : $min_val ) . '</span>';
				echo '</div>';
				break;

			case 'password':
				echo '<input type="password"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input"
					value="' . esc_attr( $value ) . '"
					placeholder="' . esc_attr( $placeholder ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'textarea':
				echo '<textarea 
					name="' . esc_attr( $field_name ) . '" 
					class="affcf-input" 
					rows="3"
					placeholder="' . esc_attr( $placeholder ) . '"
					' . ( $required ? 'required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
				break;

			case 'select':
				$choices = isset( $field['choices'] ) ? $field['choices'] : array();
				// Normalize array value to string for single select.
				if ( is_array( $value ) ) {
					$value = ! empty( $value ) ? reset( $value ) : '';
				}
				echo '<select name="' . esc_attr( $field_name ) . '" class="affcf-input" ' . ( $required ? 'required' : '' ) . '>';
				echo '<option value="">' . esc_html__( '-- Select --', 'airy-frontend-forms' ) . '</option>';
				foreach ( $choices as $choice_value => $choice_label ) {
					echo '<option value="' . esc_attr( $choice_value ) . '" ' . selected( $value, $choice_value, false ) . '>';
					echo esc_html( $choice_label );
					echo '</option>';
				}
				echo '</select>';
				break;

			case 'checkbox':
				$choices     = isset( $field['choices'] ) ? $field['choices'] : array();
				$value_array = is_array( $value ) ? $value : array();
				echo '<div class="affcf-checkbox-group">';
				foreach ( $choices as $choice_value => $choice_label ) {
					$checked = in_array( $choice_value, $value_array, true );
					echo '<label class="affcf-checkbox-label">';
					echo '<input type="checkbox" name="' . esc_attr( $field_name ) . '[]" value="' . esc_attr( $choice_value ) . '" ' . checked( $checked, true, false ) . '>';
					echo ' ' . esc_html( $choice_label );
					echo '</label>';
				}
				echo '</div>';
				break;

			case 'radio':
				$choices = isset( $field['choices'] ) ? $field['choices'] : array();
				echo '<div class="affcf-radio-group">';
				foreach ( $choices as $choice_value => $choice_label ) {
					$checked = ( (string) $value === (string) $choice_value );
					echo '<label class="affcf-radio-label">';
					echo '<input type="radio" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $choice_value ) . '" ' . checked( $checked, true, false ) . ' ' . ( $required ? 'required' : '' ) . '>';
					echo ' ' . esc_html( $choice_label );
					echo '</label>';
				}
				echo '</div>';
				break;

			case 'button_group':
				$choices = isset( $field['choices'] ) ? $field['choices'] : array();
				echo '<div class="affcf-button-group">';
				foreach ( $choices as $choice_value => $choice_label ) {
					$checked = ( (string) $value === (string) $choice_value );
					echo '<label class="affcf-button-group-item' . ( $checked ? ' active' : '' ) . '">';
					echo '<input type="radio" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $choice_value ) . '" ' . checked( $checked, true, false ) . ' ' . ( $required ? 'required' : '' ) . '>';
					echo '<span>' . esc_html( $choice_label ) . '</span>';
					echo '</label>';
				}
				echo '</div>';
				break;

			case 'file':
				// Normalize value to attachment ID.
				$attachment_id = 0;
				if ( ! empty( $value ) ) {
					if ( is_numeric( $value ) ) {
						$attachment_id = absint( $value );
					} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
						$attachment_id = absint( $value['ID'] );
					} elseif ( is_object( $value ) && isset( $value->ID ) ) {
						$attachment_id = absint( $value->ID );
					}
				}

				echo '<div class="affcf-file-upload-wrapper">';
				// Hidden input for attachment ID.
				echo '<input type="hidden" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $attachment_id ) . '" ' . ( $required ? 'required' : '' ) . '>';

				// File input.
				echo '<input type="file" name="' . esc_attr( $file_input_name ) . '" class="affcf-file-input">';

				// Current file display.
				if ( $attachment_id ) {
					$file_url  = wp_get_attachment_url( $attachment_id );
					$file_name = basename( $file_url );
					echo '<div class="affcf-file-preview">';
					echo '<span class="affcf-file-name">' . esc_html( $file_name ) . '</span>';
					echo '<button type="button" class="affcf-remove-file">' . esc_html__( 'Remove', 'airy-frontend-forms' ) . '</button>';
					echo '</div>';
				} else {
					echo '<div class="affcf-file-preview" style="display:none;"></div>';
				}
				echo '</div>';
				break;

			case 'image':
				// Normalize value to attachment ID.
				$attachment_id = 0;
				if ( ! empty( $value ) ) {
					if ( is_numeric( $value ) ) {
						$attachment_id = absint( $value );
					} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
						$attachment_id = absint( $value['ID'] );
					} elseif ( is_object( $value ) && isset( $value->ID ) ) {
						$attachment_id = absint( $value->ID );
					}
				}

				echo '<div class="affcf-image-field-wp" data-field-key="' . esc_attr( $field_name ) . '">';
				// Hidden input for attachment ID.
				echo '<input type="hidden" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $attachment_id ) . '" class="affcf-image-value" ' . ( $required ? 'required' : '' ) . '>';

				// Image preview.
				if ( $attachment_id ) {
					$image_url = wp_get_attachment_image_url( $attachment_id, 'medium' );
					if ( $image_url ) {
						echo '<div class="affcf-image-preview-wp">';
						echo '<img src="' . esc_url( $image_url ) . '" alt="">';
						echo '<button type="button" class="affcf-remove-image-btn">&times;</button>';
						echo '</div>';
					}
				}

				echo '<span class="affcf-no-image-text"' . ( $attachment_id ? ' style="display:none;"' : '' ) . '>' . esc_html__( 'No image selected', 'airy-frontend-forms' ) . '</span>';
				echo '<button type="button" class="affcf-add-image-btn" data-field-key="' . esc_attr( $field_name ) . '">' . esc_html__( 'Add Image', 'airy-frontend-forms' ) . '</button>';
				echo '</div>';
				break;

			case 'gallery':
				// Normalize value to array of attachment IDs.
				$attachment_ids = array();
				if ( ! empty( $value ) && is_array( $value ) ) {
					foreach ( $value as $item ) {
						if ( is_numeric( $item ) ) {
							$attachment_ids[] = absint( $item );
						} elseif ( is_array( $item ) && isset( $item['ID'] ) ) {
							$attachment_ids[] = absint( $item['ID'] );
						} elseif ( is_object( $item ) && isset( $item->ID ) ) {
							$attachment_ids[] = absint( $item->ID );
						}
					}
				}

				$max_files = isset( $field['max'] ) ? absint( $field['max'] ) : 10;

				echo '<div class="affcf-gallery-field-wp" data-max-files="' . esc_attr( $max_files ) . '" data-field-key="' . esc_attr( $field_name ) . '">';

				// Gallery items container.
				echo '<div class="affcf-gallery-items" data-field-key="' . esc_attr( $field_name ) . '">';
				if ( ! empty( $attachment_ids ) ) {
					foreach ( $attachment_ids as $attachment_id ) {
						$image_url = wp_get_attachment_image_url( $attachment_id, 'thumbnail' );
						if ( $image_url ) {
							echo '<div class="affcf-gallery-item" data-attachment-id="' . esc_attr( $attachment_id ) . '">';
							echo '<img src="' . esc_url( $image_url ) . '" alt="">';
							echo '<button type="button" class="affcf-gallery-item-remove">&times;</button>';
							echo '<input type="hidden" name="' . esc_attr( $field_name ) . '[]" value="' . esc_attr( $attachment_id ) . '">';
							echo '</div>';
						}
					}
				}
				echo '</div>';

				// Gallery actions bar.
				echo '<div class="affcf-gallery-actions">';
				echo '<button type="button" class="affcf-add-to-gallery-btn" data-field-key="' . esc_attr( $field_name ) . '">';
				echo esc_html__( 'Add to gallery', 'airy-frontend-forms' );
				echo '</button>';
				echo '<div class="affcf-bulk-actions">';
				echo '<select class="affcf-gallery-bulk-select" data-field-key="' . esc_attr( $field_name ) . '">';
				echo '<option value="">' . esc_html__( 'Bulk actions', 'airy-frontend-forms' ) . '</option>';
				echo '<option value="remove_all">' . esc_html__( 'Remove all', 'airy-frontend-forms' ) . '</option>';
				echo '</select>';
				echo '</div>';
				echo '</div>';

				echo '</div>';
				break;

			case 'wysiwyg':
				// For sub-fields, use a simple textarea instead of full wp_editor.
				// This avoids issues with multiple TinyMCE instances in repeaters.
				$editor_id = str_replace( array( '[', ']', '-', '.' ), '_', $field_name );
				echo '<div class="affcf-wysiwyg-wrapper">';
				echo '<textarea 
					id="' . esc_attr( $editor_id ) . '" 
					name="' . esc_attr( $field_name ) . '" 
					class="affcf-wysiwyg-editor" 
					rows="8"
					' . ( $required ? 'required' : '' ) . '>' . esc_textarea( $value ) . '</textarea>';
				echo '</div>';
				break;

			case 'date_picker':
			case 'date':
				$value = $this->convert_to_html5_date( $value, 'Y-m-d' );
				echo '<input type="date"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-date-input"
					value="' . esc_attr( $value ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'date_time_picker':
				$value = $this->convert_to_html5_date( $value, 'Y-m-d\TH:i' );
				echo '<input type="datetime-local"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-datetime-input"
					value="' . esc_attr( $value ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'time_picker':
				$value = $this->convert_to_html5_date( $value, 'H:i' );
				echo '<input type="time"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-time-input"
					value="' . esc_attr( $value ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'true_false':
				$checked = ! empty( $value );
				$message = isset( $field['message'] ) ? $field['message'] : '';
				echo '<label class="affcf-true-false-label">';
				echo '<input type="checkbox"
					name="' . esc_attr( $field_name ) . '"
					value="1"
					' . checked( $checked, true, false ) . '>';
				if ( $message ) {
					/* translators: %s: checkbox message text */
					echo ' ' . esc_html( $message );
				}
				echo '</label>';
				break;

			case 'color_picker':
				echo '<input type="color"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-color-input"
					value="' . esc_attr( $value ? $value : '#000000' ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				break;

			case 'group':
				// Render nested group fields.
				$sub_fields = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
				if ( empty( $sub_fields ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No sub-fields in this group.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				$group_value = is_array( $value ) ? $value : array();

				echo '<div class="affcf-nested-group">';
				foreach ( $sub_fields as $sub_field ) {
					$nested_name  = $field_name . '[' . $sub_field['name'] . ']';
					$nested_value = isset( $group_value[ $sub_field['name'] ] ) ? $group_value[ $sub_field['name'] ] : '';
					$nested_req   = ! empty( $sub_field['required'] );

					echo '<div class="affcf-nested-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';
					$nested_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
					echo '<label class="affcf-field-label">' . esc_html( $nested_label );
					if ( $nested_req ) {
						echo ' <span class="affcf-required">*</span>';
					}
					echo '</label>';
					$this->render_sub_field( $sub_field, $nested_name, $nested_value, $nested_req );
					echo '</div>';
				}
				echo '</div>';
				break;

			case 'repeater':
				// Render nested repeater.
				$sub_fields   = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
				$button_label = isset( $field['button_label'] ) ? $field['button_label'] : __( 'Add Row', 'airy-frontend-forms' );
				$min          = isset( $field['min'] ) ? absint( $field['min'] ) : 0;
				$max          = isset( $field['max'] ) ? absint( $field['max'] ) : 0;

				if ( empty( $sub_fields ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No sub-fields in this repeater.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				$repeater_value = is_array( $value ) ? $value : array();
				$row_count      = max( count( $repeater_value ), $min > 0 ? $min : 1 );

				echo '<div class="affcf-nested-repeater affcf-repeater-wrapper" data-field-key="' . esc_attr( $field_name ) . '" data-min="' . esc_attr( $min ) . '" data-max="' . esc_attr( $max ) . '">';
				echo '<div class="affcf-repeater-rows">';

				for ( $i = 0; $i < $row_count; $i++ ) {
					$row_value = isset( $repeater_value[ $i ] ) ? $repeater_value[ $i ] : array();
					echo '<div class="affcf-repeater-row" data-index="' . esc_attr( $i ) . '">';
					echo '<div class="affcf-repeater-row-header">';
					/* translators: %s: row number */
					echo '<span class="affcf-row-number">' . sprintf( esc_html__( 'Row %s', 'airy-frontend-forms' ), '<span class="affcf-row-index">' . esc_html( $i + 1 ) . '</span>' ) . '</span>';
					echo '<button type="button" class="affcf-remove-repeater-row" aria-label="' . esc_attr__( 'Remove row', 'airy-frontend-forms' ) . '"><span class="dashicons dashicons-trash"></span></button>';
					echo '</div>';
					echo '<div class="affcf-repeater-fields">';

					foreach ( $sub_fields as $sub_field ) {
						$sub_name  = $field_name . '[' . $i . '][' . $sub_field['name'] . ']';
						$sub_value = isset( $row_value[ $sub_field['name'] ] ) ? $row_value[ $sub_field['name'] ] : '';
						$sub_req   = ! empty( $sub_field['required'] );

						echo '<div class="affcf-field-wrapper affcf-sub-field">';
						$sub_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
						echo '<label class="affcf-field-label">' . esc_html( $sub_label );
						if ( $sub_req ) {
							echo ' <span class="affcf-required">*</span>';
						}
						echo '</label>';
						$this->render_sub_field( $sub_field, $sub_name, $sub_value, $sub_req );
						echo '</div>';
					}

					echo '</div>';
					echo '</div>';
				}

				echo '</div>';
				echo '<button type="button" class="affcf-button affcf-add-repeater-row" data-field-key="' . esc_attr( $field_name ) . '"><span class="dashicons dashicons-plus-alt"></span> ' . esc_html( $button_label ) . '</button>';

				// Template for new rows.
				echo '<div class="affcf-repeater-template" style="display:none;" data-field-key="' . esc_attr( $field_name ) . '">';
				echo '<div class="affcf-repeater-row" data-index="{INDEX}">';
				echo '<div class="affcf-repeater-row-header">';
				/* translators: %s: row number placeholder */
				echo '<span class="affcf-row-number">' . sprintf( esc_html__( 'Row %s', 'airy-frontend-forms' ), '<span class="affcf-row-index">{INDEX}</span>' ) . '</span>';
				echo '<button type="button" class="affcf-remove-repeater-row" aria-label="' . esc_attr__( 'Remove row', 'airy-frontend-forms' ) . '"><span class="dashicons dashicons-trash"></span></button>';
				echo '</div>';
				echo '<div class="affcf-repeater-fields">';
				foreach ( $sub_fields as $sub_field ) {
					$template_name = $field_name . '[{INDEX}][' . $sub_field['name'] . ']';
					echo '<div class="affcf-field-wrapper affcf-sub-field">';
					$sub_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
					echo '<label class="affcf-field-label">' . esc_html( $sub_label );
					if ( ! empty( $sub_field['required'] ) ) {
						echo ' <span class="affcf-required">*</span>';
					}
					echo '</label>';
					$this->render_sub_field( $sub_field, $template_name, '', ! empty( $sub_field['required'] ) );
					echo '</div>';
				}
				echo '</div>';
				echo '</div>';
				echo '</div>';

				echo '</div>';
				break;

			case 'flexible_content':
				// Render nested flexible content.
				$layouts      = isset( $field['layouts'] ) ? $field['layouts'] : array();
				$button_label = isset( $field['button_label'] ) ? $field['button_label'] : __( 'Add Row', 'airy-frontend-forms' );
				$min          = isset( $field['min'] ) ? absint( $field['min'] ) : 0;
				$max          = isset( $field['max'] ) ? absint( $field['max'] ) : 0;

				if ( empty( $layouts ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No layouts configured.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				$flex_value = is_array( $value ) ? $value : array();

				echo '<div class="affcf-nested-flexible affcf-flexible-content-wrapper" data-field-key="' . esc_attr( $field_name ) . '" data-min="' . esc_attr( $min ) . '" data-max="' . esc_attr( $max ) . '">';
				echo '<div class="affcf-flexible-content-rows">';

				if ( ! empty( $flex_value ) ) {
					foreach ( $flex_value as $index => $row ) {
						$layout_name = isset( $row['acf_fc_layout'] ) ? $row['acf_fc_layout'] : '';
						$layout      = $this->get_flexible_layout( $layouts, $layout_name );
						if ( $layout ) {
							$this->render_nested_flexible_row( $field_name, $layout, $row, $index );
						}
					}
				}

				echo '</div>';

				// Add layout buttons.
				echo '<div class="affcf-flexible-content-add">';
				echo '<div class="affcf-flexible-content-add-label">' . esc_html( $button_label ) . '</div>';
				echo '<div class="affcf-flexible-content-layouts">';
				foreach ( $layouts as $layout ) {
					$layout_label = isset( $layout['label'] ) ? $layout['label'] : $layout['name'];
					echo '<button type="button" class="affcf-add-layout-btn" data-layout="' . esc_attr( $layout['name'] ) . '">' . esc_html( $layout_label ) . '</button>';
				}
				echo '</div>';
				echo '</div>';

				// Layout templates.
				echo '<div class="affcf-flexible-templates" style="display:none;">';
				foreach ( $layouts as $layout ) {
					echo '<script type="text/template" data-layout="' . esc_attr( $layout['name'] ) . '">';
					$this->render_nested_flexible_row( $field_name, $layout, array(), '{{INDEX}}' );
					echo '</script>';
				}
				echo '</div>';

				echo '</div>';
				break;

			case 'link':
				// Normalize link value.
				$link_url    = '';
				$link_title  = '';
				$link_target = '';
				if ( is_array( $value ) ) {
					$link_url    = isset( $value['url'] ) ? $value['url'] : '';
					$link_title  = isset( $value['title'] ) ? $value['title'] : '';
					$link_target = isset( $value['target'] ) ? $value['target'] : '';
				}

				echo '<div class="affcf-link-field-wrapper affcf-sub-link">';
				echo '<div class="affcf-link-url-wrapper">';
				echo '<input type="url" name="' . esc_attr( $field_name ) . '[url]" class="affcf-input affcf-link-url" value="' . esc_attr( $link_url ) . '"' . ( $required ? ' required' : '' ) . ' placeholder="https://">';
				echo '</div>';
				echo '<div class="affcf-link-title-wrapper">';
				echo '<input type="text" name="' . esc_attr( $field_name ) . '[title]" class="affcf-input affcf-link-title" value="' . esc_attr( $link_title ) . '" placeholder="' . esc_attr__( 'Link text', 'airy-frontend-forms' ) . '">';
				echo '</div>';
				echo '<label class="affcf-link-target-label">';
				echo '<input type="checkbox" name="' . esc_attr( $field_name ) . '[target]" value="_blank" ' . checked( '_blank', $link_target, false ) . '>';
				echo ' ' . esc_html__( 'Open in new tab', 'airy-frontend-forms' );
				echo '</label>';
				echo '</div>';
				break;

			case 'user':
				$role       = isset( $field['role'] ) ? $field['role'] : '';
				$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;
				$multiple   = isset( $field['multiple'] ) ? $field['multiple'] : false;

				$user_args = array(
					'orderby' => 'display_name',
					'order'   => 'ASC',
				);
				if ( ! empty( $role ) ) {
					$user_args['role'] = is_array( $role ) ? '' : $role;
					if ( is_array( $role ) ) {
						$user_args['role__in'] = $role;
					}
				}
				$users = get_users( $user_args );

				// Normalize selected IDs.
				$selected_ids = array();
				if ( ! empty( $value ) ) {
					if ( is_array( $value ) ) {
						foreach ( $value as $item ) {
							$selected_ids[] = is_numeric( $item ) ? absint( $item ) : ( isset( $item->ID ) ? absint( $item->ID ) : 0 );
						}
					} else {
						$selected_ids[] = is_numeric( $value ) ? absint( $value ) : 0;
					}
				}

				if ( $multiple ) {
					echo '<select name="' . esc_attr( $field_name ) . '[]" class="affcf-select" multiple' . ( $required ? ' required' : '' ) . '>';
				} else {
					echo '<select name="' . esc_attr( $field_name ) . '" class="affcf-select"' . ( $required ? ' required' : '' ) . '>';
					if ( $allow_null ) {
						echo '<option value="">' . esc_html__( '-- Select User --', 'airy-frontend-forms' ) . '</option>';
					}
				}
				foreach ( $users as $user ) {
					$selected = in_array( $user->ID, $selected_ids, true );
					echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $selected, true, false ) . '>' . esc_html( $user->display_name ) . '</option>';
				}
				echo '</select>';
				break;

			case 'taxonomy':
				$taxonomy   = isset( $field['taxonomy'] ) ? $field['taxonomy'] : 'category';
				$field_type = isset( $field['field_type'] ) ? $field['field_type'] : 'select';
				$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;

				$terms = get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
					)
				);
				if ( is_wp_error( $terms ) || empty( $terms ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No terms available.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				// Normalize selected IDs.
				$selected_ids = array();
				if ( ! empty( $value ) ) {
					if ( is_array( $value ) ) {
						foreach ( $value as $item ) {
							$selected_ids[] = is_numeric( $item ) ? absint( $item ) : ( isset( $item->term_id ) ? absint( $item->term_id ) : 0 );
						}
					} else {
						$selected_ids[] = is_numeric( $value ) ? absint( $value ) : 0;
					}
				}

				if ( 'checkbox' === $field_type ) {
					echo '<div class="affcf-taxonomy-checkboxes">';
					foreach ( $terms as $term ) {
						$checked = in_array( $term->term_id, $selected_ids, true );
						echo '<label><input type="checkbox" name="' . esc_attr( $field_name ) . '[]" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . '> ' . esc_html( $term->name ) . '</label>';
					}
					echo '</div>';
				} elseif ( 'radio' === $field_type ) {
					echo '<div class="affcf-taxonomy-radios">';
					foreach ( $terms as $term ) {
						$checked = in_array( $term->term_id, $selected_ids, true );
						echo '<label><input type="radio" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . ( $required ? ' required' : '' ) . '> ' . esc_html( $term->name ) . '</label>';
					}
					echo '</div>';
				} elseif ( 'multi_select' === $field_type ) {
					echo '<select name="' . esc_attr( $field_name ) . '[]" class="affcf-select" multiple' . ( $required ? ' required' : '' ) . '>';
					foreach ( $terms as $term ) {
						$selected = in_array( $term->term_id, $selected_ids, true );
						echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( $selected, true, false ) . '>' . esc_html( $term->name ) . '</option>';
					}
					echo '</select>';
				} else {
					// Default: select.
					echo '<select name="' . esc_attr( $field_name ) . '" class="affcf-select"' . ( $required ? ' required' : '' ) . '>';
					if ( $allow_null ) {
						echo '<option value="">' . esc_html__( '-- Select --', 'airy-frontend-forms' ) . '</option>';
					}
					foreach ( $terms as $term ) {
						$selected = in_array( $term->term_id, $selected_ids, true );
						echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( $selected, true, false ) . '>' . esc_html( $term->name ) . '</option>';
					}
					echo '</select>';
				}
				break;

			case 'oembed':
				echo '<input type="url" name="' . esc_attr( $field_name ) . '" class="affcf-input affcf-oembed-input" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr__( 'Enter URL (YouTube, Vimeo, etc.)', 'airy-frontend-forms' ) . '"' . ( $required ? ' required' : '' ) . '>';
				break;

			case 'post_object':
			case 'relationship':
			case 'page_link':
				$post_type  = isset( $field['post_type'] ) ? $field['post_type'] : array( 'post' );
				$multiple   = isset( $field['multiple'] ) ? $field['multiple'] : ( 'relationship' === $field['type'] );
				$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;

				$posts = get_posts(
					array(
						'post_type'      => $post_type,
						'posts_per_page' => 100,
						'orderby'        => 'title',
						'order'          => 'ASC',
						'post_status'    => 'publish',
					)
				);

				// Normalize selected IDs.
				$selected_ids = array();
				if ( ! empty( $value ) ) {
					if ( is_array( $value ) ) {
						foreach ( $value as $item ) {
							$selected_ids[] = is_numeric( $item ) ? absint( $item ) : ( isset( $item->ID ) ? absint( $item->ID ) : 0 );
						}
					} else {
						$selected_ids[] = is_numeric( $value ) ? absint( $value ) : 0;
					}
				}

				if ( $multiple ) {
					echo '<select name="' . esc_attr( $field_name ) . '[]" class="affcf-select" multiple' . ( $required ? ' required' : '' ) . '>';
				} else {
					echo '<select name="' . esc_attr( $field_name ) . '" class="affcf-select"' . ( $required ? ' required' : '' ) . '>';
					if ( $allow_null ) {
						echo '<option value="">' . esc_html__( '-- Select --', 'airy-frontend-forms' ) . '</option>';
					}
				}
				foreach ( $posts as $post ) {
					$selected = in_array( $post->ID, $selected_ids, true );
					echo '<option value="' . esc_attr( $post->ID ) . '" ' . selected( $selected, true, false ) . '>' . esc_html( $post->post_title ) . '</option>';
				}
				echo '</select>';
				break;

			case 'message':
				// Message fields are display-only.
				$message = isset( $field['message'] ) ? $field['message'] : '';
				if ( ! empty( $message ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post() sanitizes HTML, message is admin-configured ACF field content
					echo '<div class="affcf-message-field">' . wp_kses_post( wpautop( $message ) ) . '</div>';
				}
				break;

			case 'tab':
			case 'accordion':
				// Layout elements - render as visual dividers in sub-fields.
				$label = isset( $field['label'] ) ? $field['label'] : '';
				echo '<div class="affcf-layout-element affcf-' . esc_attr( $field['type'] ) . '-element">';
				echo '<strong>' . esc_html( $label ) . '</strong>';
				echo '</div>';
				break;

			case 'nav_menu':
				$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;
				$menus      = wp_get_nav_menus();

				if ( empty( $menus ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No navigation menus available.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				$selected_id = 0;
				if ( ! empty( $value ) ) {
					$selected_id = is_numeric( $value ) ? absint( $value ) : ( isset( $value->term_id ) ? absint( $value->term_id ) : 0 );
				}

				echo '<select name="' . esc_attr( $field_name ) . '" class="affcf-select"' . ( $required ? ' required' : '' ) . '>';
				if ( $allow_null ) {
					echo '<option value="">' . esc_html__( '-- Select Menu --', 'airy-frontend-forms' ) . '</option>';
				}
				foreach ( $menus as $menu ) {
					echo '<option value="' . esc_attr( $menu->term_id ) . '" ' . selected( $selected_id, $menu->term_id, false ) . '>' . esc_html( $menu->name ) . '</option>';
				}
				echo '</select>';
				break;

			case 'icon_picker':
				// Icon picker as text input with icon class.
				$icon_value = is_array( $value ) && isset( $value['value'] ) ? $value['value'] : ( is_string( $value ) ? $value : '' );
				echo '<div class="affcf-icon-picker-wrapper">';
				echo '<input type="text"
					name="' . esc_attr( $field_name ) . '"
					class="affcf-input affcf-icon-picker-input"
					value="' . esc_attr( $icon_value ) . '"
					placeholder="' . esc_attr__( 'e.g., fa-star or dashicons-admin-home', 'airy-frontend-forms' ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				if ( ! empty( $icon_value ) ) {
					echo '<span class="affcf-icon-preview"><i class="' . esc_attr( $icon_value ) . '"></i></span>';
				}
				echo '</div>';
				break;

			case 'google_map':
				// Google Map as address text input (simplified for frontend).
				$address = '';
				$lat     = '';
				$lng     = '';
				if ( is_array( $value ) ) {
					$address = isset( $value['address'] ) ? $value['address'] : '';
					$lat     = isset( $value['lat'] ) ? $value['lat'] : '';
					$lng     = isset( $value['lng'] ) ? $value['lng'] : '';
				}

				echo '<div class="affcf-google-map-wrapper">';
				echo '<input type="text"
					name="' . esc_attr( $field_name ) . '[address]"
					class="affcf-input affcf-map-address"
					value="' . esc_attr( $address ) . '"
					placeholder="' . esc_attr__( 'Enter address', 'airy-frontend-forms' ) . '"
					' . ( $required ? 'required' : '' ) . '>';
				echo '<input type="hidden" name="' . esc_attr( $field_name ) . '[lat]" value="' . esc_attr( $lat ) . '" class="affcf-map-lat">';
				echo '<input type="hidden" name="' . esc_attr( $field_name ) . '[lng]" value="' . esc_attr( $lng ) . '" class="affcf-map-lng">';
				echo '</div>';
				break;

			case 'clone':
				// Clone fields should render the cloned field's sub-fields.
				$sub_fields = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();
				if ( empty( $sub_fields ) ) {
					echo '<p class="affcf-notice">' . esc_html__( 'No cloned fields configured.', 'airy-frontend-forms' ) . '</p>';
					break;
				}

				$clone_value = is_array( $value ) ? $value : array();

				echo '<div class="affcf-clone-wrapper">';
				foreach ( $sub_fields as $sub_field ) {
					$clone_name = $field_name . '[' . $sub_field['name'] . ']';
					$clone_val  = isset( $clone_value[ $sub_field['name'] ] ) ? $clone_value[ $sub_field['name'] ] : '';
					$clone_req  = ! empty( $sub_field['required'] );

					echo '<div class="affcf-clone-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';
					$clone_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
					echo '<label class="affcf-field-label">' . esc_html( $clone_label );
					if ( $clone_req ) {
						echo ' <span class="affcf-required">*</span>';
					}
					echo '</label>';
					$this->render_sub_field( $sub_field, $clone_name, $clone_val, $clone_req );
					echo '</div>';
				}
				echo '</div>';
				break;

			default:
				/* translators: %s: sub-field type name */
				echo '<p class="affcf-notice">' . sprintf( esc_html__( 'Sub-field type "%s" not supported in groups/repeaters.', 'airy-frontend-forms' ), esc_html( $field['type'] ) ) . '</p>';
				break;
		}
	}

	/**
	 * Render group field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_group_field( $field, $value ) {

		// Get sub-fields - try multiple sources.
		$sub_fields = array();

		// First, try from field array (from form configuration).
		if ( isset( $field['sub_fields'] ) && ! empty( $field['sub_fields'] ) ) {
			$sub_fields = $field['sub_fields'];
		}

		// If empty and ACF is available, get directly from ACF.
		if ( empty( $sub_fields ) && function_exists( 'acf_get_field' ) ) {
			$fresh_field = acf_get_field( $field['key'] );
			if ( $fresh_field && isset( $fresh_field['sub_fields'] ) ) {
				$sub_fields = $fresh_field['sub_fields'];
			}
		}

		$value = is_array( $value ) ? $value : array();

		if ( empty( $sub_fields ) ) {
			echo '<p class="affcf-notice affcf-error">';
			echo esc_html__( 'No sub-fields found for this group. Please check your field group configuration.', 'airy-frontend-forms' );
			echo '</p>';
			return;
		}

		// Filter sub-fields based on enabled_sub_fields if set.
		if ( isset( $field['enabled_sub_fields'] ) && ! empty( $field['enabled_sub_fields'] ) ) {
			$enabled_keys = $field['enabled_sub_fields'];
			$sub_fields   = array_filter(
				$sub_fields,
				function ( $sub_field ) use ( $enabled_keys ) {
					return in_array( $sub_field['key'], $enabled_keys, true );
				}
			);
		}

		// Check again after filtering.
		if ( empty( $sub_fields ) ) {
			echo '<p class="affcf-notice affcf-info">';
			echo esc_html__( 'No sub-fields have been selected for this group in the form configuration.', 'airy-frontend-forms' );
			echo '</p>';
			return;
		}

		// WordPress admin-like group field with border.
		echo '<div class="affcf-group-wp" data-field-key="' . esc_attr( $field['key'] ) . '">';
		echo '<div class="affcf-group-inner">';

		foreach ( $sub_fields as $sub_field ) {
			$sub_field_key  = $sub_field['key'];
			$sub_field_name = $field['key'] . '[' . $sub_field_key . ']';

			// Try multiple ways to get the value.
			$sub_field_value = '';
			if ( isset( $value[ $sub_field_key ] ) ) {
				$sub_field_value = $value[ $sub_field_key ];
			} elseif ( isset( $value[ $sub_field['name'] ] ) ) {
				// Sometimes ACF uses name instead of key.
				$sub_field_value = $value[ $sub_field['name'] ];
			}

			// Normalize image/gallery values (ACF returns arrays/objects, we need IDs).
			if ( in_array( $sub_field['type'], array( 'image', 'gallery' ), true ) && ! empty( $sub_field_value ) ) {
				if ( 'image' === $sub_field['type'] ) {
					// Single image - normalize to attachment ID.
					if ( is_array( $sub_field_value ) && isset( $sub_field_value['ID'] ) ) {
						$sub_field_value = absint( $sub_field_value['ID'] );
					} elseif ( is_object( $sub_field_value ) && isset( $sub_field_value->ID ) ) {
						$sub_field_value = absint( $sub_field_value->ID );
					} elseif ( is_string( $sub_field_value ) && filter_var( $sub_field_value, FILTER_VALIDATE_URL ) ) {
						$sub_field_value = attachment_url_to_postid( $sub_field_value );
					} elseif ( is_numeric( $sub_field_value ) ) {
						$sub_field_value = absint( $sub_field_value );
					}
				} elseif ( 'gallery' === $sub_field['type'] ) {
					// Gallery - normalize array to array of IDs.
					if ( is_array( $sub_field_value ) ) {
						$normalized_ids = array();
						foreach ( $sub_field_value as $item ) {
							if ( is_numeric( $item ) ) {
								$normalized_ids[] = absint( $item );
							} elseif ( is_array( $item ) && isset( $item['ID'] ) ) {
								$normalized_ids[] = absint( $item['ID'] );
							} elseif ( is_object( $item ) && isset( $item->ID ) ) {
								$normalized_ids[] = absint( $item->ID );
							}
						}
						$sub_field_value = $normalized_ids;
					}
				}
			}

			// Render sub-field with WordPress admin-like styling.
			echo '<div class="affcf-group-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';

			// Label.
			$label    = ! empty( $sub_field['custom_label'] ) ? $sub_field['custom_label'] : $sub_field['label'];
			$required = ! empty( $sub_field['required'] );

			echo '<label for="' . esc_attr( $sub_field_name ) . '" class="affcf-group-field-label">';
			echo esc_html( $label );
			if ( $required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';

			// Render based on type.
			$this->render_sub_field( $sub_field, $sub_field_name, $sub_field_value, $required );

			// Help text.
			if ( ! empty( $sub_field['help_text'] ) ) {
				echo '<p class="affcf-help-text">' . esc_html( $sub_field['help_text'] ) . '</p>';
			}

			echo '</div>';
		}

		echo '</div>'; // .affcf-group-inner
		echo '</div>'; // .affcf-group-wp
	}

	/**
	 * Render relationship field (post_object, relationship, page_link)
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Current value.
	 * @param bool  $required Is required.
	 * @return void
	 */
	private function render_relationship_field( $field, $value, $required ) {

		// Get post types this field can select from.
		$post_types = isset( $field['post_type'] ) ? (array) $field['post_type'] : array( 'post' );

		// Determine if field supports multiple selection.
		if ( 'relationship' === $field['type'] ) {
			// Relationship fields: ALWAYS default to multiple=true unless explicitly set to 0.
			$multiple = isset( $field['multiple'] ) && 0 === $field['multiple'] ? false : true;
		} else {
			// For post_object and page_link, only multiple if explicitly enabled.
			$multiple = ! empty( $field['multiple'] );
		}

		$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;

		// Normalize value to array of post IDs.
		$selected_ids = array();
		if ( ! empty( $value ) ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					// Handle different ACF return formats.
					if ( is_numeric( $item ) ) {
						// Return format: Post ID.
						$selected_ids[] = absint( $item );
					} elseif ( is_array( $item ) && isset( $item['ID'] ) ) {
						// Return format: Post Array.
						$selected_ids[] = absint( $item['ID'] );
					} elseif ( is_object( $item ) && isset( $item->ID ) ) {
						// Return format: Post Object (most common for relationship fields).
						$selected_ids[] = absint( $item->ID );
					}
				}
			} elseif ( is_numeric( $value ) ) {
				// Single ID.
				$selected_ids[] = absint( $value );
			} elseif ( is_object( $value ) && isset( $value->ID ) ) {
				// Single Post Object.
				$selected_ids[] = absint( $value->ID );
			} elseif ( is_array( $value ) && isset( $value['ID'] ) ) {
				// Single Post Array.
				$selected_ids[] = absint( $value['ID'] );
			}
		}

		// Get available posts.
		$posts = get_posts(
			array(
				'post_type'      => $post_types,
				'posts_per_page' => -1,
				'post_status'    => 'publish',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		// Render based on multiple setting.
		if ( $multiple ) {
			// Multiple selection - Use CHECKBOXES for better UX.
			echo '<div class="affcf-relationship-checkboxes">';

			// Add hidden input to ensure field is submitted even if nothing selected.
			echo '<input type="hidden" name="' . esc_attr( $field['key'] ) . '[]" value="" />';

			foreach ( $posts as $post ) {
				$checked     = in_array( $post->ID, $selected_ids, true ) ? 'checked' : '';
				$checkbox_id = esc_attr( $field['key'] ) . '_' . esc_attr( $post->ID );

				echo '<div class="affcf-checkbox-item">';
				echo '<label for="' . esc_attr( $checkbox_id ) . '">';
				echo '<input type="checkbox" ';
				echo 'name="' . esc_attr( $field['key'] ) . '[]" ';
				echo 'id="' . esc_attr( $checkbox_id ) . '" ';
				echo 'value="' . esc_attr( $post->ID ) . '" ';
				echo esc_attr( $checked ) . ' ';
				if ( $required && empty( $selected_ids ) ) {
					// Only make first checkbox required if field is required and nothing selected.
					echo 'class="affcf-checkbox-required" ';
				}
				echo '/>';
				echo '<span>' . esc_html( $post->post_title ) . '</span>';
				echo '</label>';
				echo '</div>';
			}

			echo '</div>';

			// Add validation script for required checkboxes.
			if ( $required ) {
				$field_key_js      = esc_js( $field['key'] );
				$validation_script = "(function() {
					const checkboxes = document.querySelectorAll('input[name=\"{$field_key_js}[]\"]');
					const container = document.querySelector('.affcf-relationship-checkboxes');
					
					function validateCheckboxes() {
						let checked = false;
						checkboxes.forEach(function(cb) {
							if (cb.checked && cb.value !== '') {
								checked = true;
							}
						});
						
						checkboxes.forEach(function(cb) {
							if (checked) {
								cb.removeAttribute('required');
							} else if (cb.value !== '') {
								cb.setAttribute('required', 'required');
							}
						});
					}
					
					checkboxes.forEach(function(cb) {
						cb.addEventListener('change', validateCheckboxes);
					});
					
					validateCheckboxes();
				})();";

				wp_add_inline_script( 'affcf-form-handler', $validation_script );
			}
		} else {
			// Single select - Use DROPDOWN.
			echo '<select name="' . esc_attr( $field['key'] ) . '" ';
			echo 'id="' . esc_attr( $field['key'] ) . '" ';
			echo 'class="affcf-relationship-field affcf-select" ';
			if ( $required ) {
				echo 'required ';
			}
			echo '>';

			if ( $allow_null ) {
				echo '<option value="">-- ' . esc_html__( 'Select', 'airy-frontend-forms' ) . ' --</option>';
			}

			foreach ( $posts as $post ) {
				$selected = in_array( $post->ID, $selected_ids, true ) ? 'selected' : '';
				echo '<option value="' . esc_attr( $post->ID ) . '" ' . esc_attr( $selected ) . '>';
				echo esc_html( $post->post_title );
				echo '</option>';
			}

			echo '</select>';
		}
	}

	/**
	 * Render ACF taxonomy field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_taxonomy_field( $field, $value, $required ) {
		$taxonomy      = isset( $field['taxonomy'] ) ? $field['taxonomy'] : 'category';
		$field_type    = isset( $field['field_type'] ) ? $field['field_type'] : 'checkbox';
		$allow_null    = isset( $field['allow_null'] ) ? $field['allow_null'] : true;
		$add_term      = isset( $field['add_term'] ) ? $field['add_term'] : false;
		$load_terms    = isset( $field['load_terms'] ) ? $field['load_terms'] : false;
		$save_terms    = isset( $field['save_terms'] ) ? $field['save_terms'] : false;
		$return_format = isset( $field['return_format'] ) ? $field['return_format'] : 'id';

		// Get terms.
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			echo '<p class="affcf-notice">' . esc_html__( 'No terms available.', 'airy-frontend-forms' ) . '</p>';
			return;
		}

		// Normalize value to array of IDs.
		$selected_ids = array();
		if ( ! empty( $value ) ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					if ( is_numeric( $item ) ) {
						$selected_ids[] = absint( $item );
					} elseif ( is_object( $item ) && isset( $item->term_id ) ) {
						$selected_ids[] = absint( $item->term_id );
					} elseif ( is_array( $item ) && isset( $item['term_id'] ) ) {
						$selected_ids[] = absint( $item['term_id'] );
					}
				}
			} elseif ( is_numeric( $value ) ) {
				$selected_ids[] = absint( $value );
			} elseif ( is_object( $value ) && isset( $value->term_id ) ) {
				$selected_ids[] = absint( $value->term_id );
			}
		}

		// Render based on field type.
		switch ( $field_type ) {
			case 'checkbox':
				echo '<div class="affcf-taxonomy-checkboxes">';
				foreach ( $terms as $term ) {
					$checked = in_array( $term->term_id, $selected_ids, true );
					echo '<div class="affcf-taxonomy-item">';
					echo '<label>';
					echo '<input type="checkbox" name="' . esc_attr( $field['key'] ) . '[]" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . '>';
					echo ' ' . esc_html( $term->name );
					echo '</label>';
					echo '</div>';
				}
				echo '</div>';
				break;

			case 'radio':
				echo '<div class="affcf-taxonomy-radios">';
				foreach ( $terms as $term ) {
					$checked = in_array( $term->term_id, $selected_ids, true );
					echo '<div class="affcf-taxonomy-item">';
					echo '<label>';
					echo '<input type="radio" name="' . esc_attr( $field['key'] ) . '" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . ( $required ? ' required' : '' ) . '>';
					echo ' ' . esc_html( $term->name );
					echo '</label>';
					echo '</div>';
				}
				echo '</div>';
				break;

			case 'select':
				echo '<select name="' . esc_attr( $field['key'] ) . '" class="affcf-select"' . ( $required ? ' required' : '' ) . '>';
				if ( $allow_null ) {
					echo '<option value="">' . esc_html__( '-- Select --', 'airy-frontend-forms' ) . '</option>';
				}
				foreach ( $terms as $term ) {
					$selected = in_array( $term->term_id, $selected_ids, true );
					echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( $selected, true, false ) . '>';
					echo esc_html( $term->name );
					echo '</option>';
				}
				echo '</select>';
				break;

			case 'multi_select':
				echo '<select name="' . esc_attr( $field['key'] ) . '[]" class="affcf-select" multiple' . ( $required ? ' required' : '' ) . '>';
				foreach ( $terms as $term ) {
					$selected = in_array( $term->term_id, $selected_ids, true );
					echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( $selected, true, false ) . '>';
					echo esc_html( $term->name );
					echo '</option>';
				}
				echo '</select>';
				break;

			default:
				// Default to checkbox.
				echo '<div class="affcf-taxonomy-checkboxes">';
				foreach ( $terms as $term ) {
					$checked = in_array( $term->term_id, $selected_ids, true );
					echo '<div class="affcf-taxonomy-item">';
					echo '<label>';
					echo '<input type="checkbox" name="' . esc_attr( $field['key'] ) . '[]" value="' . esc_attr( $term->term_id ) . '" ' . checked( $checked, true, false ) . '>';
					echo ' ' . esc_html( $term->name );
					echo '</label>';
					echo '</div>';
				}
				echo '</div>';
				break;
		}
	}

	/**
	 * Render link field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_link_field( $field, $value, $required ) {
		// Normalize value.
		$link_url    = '';
		$link_title  = '';
		$link_target = '';

		if ( is_array( $value ) ) {
			$link_url    = isset( $value['url'] ) ? $value['url'] : '';
			$link_title  = isset( $value['title'] ) ? $value['title'] : '';
			$link_target = isset( $value['target'] ) ? $value['target'] : '';
		}

		echo '<div class="affcf-link-field-wrapper">';

		// URL input.
		echo '<div class="affcf-link-url-wrapper">';
		echo '<label class="affcf-link-sub-label">' . esc_html__( 'URL', 'airy-frontend-forms' ) . '</label>';
		echo '<input type="url" name="' . esc_attr( $field['key'] ) . '[url]" class="affcf-input affcf-link-url" value="' . esc_attr( $link_url ) . '"' . ( $required ? ' required' : '' ) . ' placeholder="https://">';
		echo '</div>';

		// Title input.
		echo '<div class="affcf-link-title-wrapper">';
		echo '<label class="affcf-link-sub-label">' . esc_html__( 'Link Text', 'airy-frontend-forms' ) . '</label>';
		echo '<input type="text" name="' . esc_attr( $field['key'] ) . '[title]" class="affcf-input affcf-link-title" value="' . esc_attr( $link_title ) . '" placeholder="' . esc_attr__( 'Link text', 'airy-frontend-forms' ) . '">';
		echo '</div>';

		// Target checkbox.
		echo '<div class="affcf-link-target-wrapper">';
		echo '<label class="affcf-link-target-label">';
		echo '<input type="checkbox" name="' . esc_attr( $field['key'] ) . '[target]" value="_blank" ' . checked( '_blank', $link_target, false ) . '>';
		echo ' ' . esc_html__( 'Open in new tab', 'airy-frontend-forms' );
		echo '</label>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render user field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_user_field( $field, $value, $required ) {
		$role       = isset( $field['role'] ) ? $field['role'] : '';
		$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;
		$multiple   = isset( $field['multiple'] ) ? $field['multiple'] : false;

		// Build user query args.
		$user_args = array(
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);

		if ( ! empty( $role ) ) {
			if ( is_array( $role ) ) {
				$user_args['role__in'] = $role;
			} else {
				$user_args['role'] = $role;
			}
		}

		$users = get_users( $user_args );

		// Normalize value to array of user IDs.
		$selected_ids = array();
		if ( ! empty( $value ) ) {
			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					if ( is_numeric( $item ) ) {
						$selected_ids[] = absint( $item );
					} elseif ( is_object( $item ) && isset( $item->ID ) ) {
						$selected_ids[] = absint( $item->ID );
					} elseif ( is_array( $item ) && isset( $item['ID'] ) ) {
						$selected_ids[] = absint( $item['ID'] );
					}
				}
			} elseif ( is_numeric( $value ) ) {
				$selected_ids[] = absint( $value );
			} elseif ( is_object( $value ) && isset( $value->ID ) ) {
				$selected_ids[] = absint( $value->ID );
			}
		}

		if ( $multiple ) {
			echo '<select name="' . esc_attr( $field['key'] ) . '[]" id="' . esc_attr( $field['key'] ) . '" class="affcf-select affcf-user-select" multiple' . ( $required ? ' required' : '' ) . '>';
		} else {
			echo '<select name="' . esc_attr( $field['key'] ) . '" id="' . esc_attr( $field['key'] ) . '" class="affcf-select affcf-user-select"' . ( $required ? ' required' : '' ) . '>';
			if ( $allow_null ) {
				echo '<option value="">' . esc_html__( '-- Select User --', 'airy-frontend-forms' ) . '</option>';
			}
		}

		foreach ( $users as $user ) {
			$selected = in_array( $user->ID, $selected_ids, true );
			echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $selected, true, false ) . '>';
			echo esc_html( $user->display_name );
			echo '</option>';
		}

		echo '</select>';
	}

	/**
	 * Render oEmbed field
	 *
	 * @param array  $field Field configuration.
	 * @param mixed  $value Field value.
	 * @param string $placeholder Placeholder text.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_oembed_field( $field, $value, $placeholder, $required ) {
		$default_placeholder = __( 'Enter URL', 'airy-frontend-forms' );

		// WordPress admin-like oEmbed field.
		echo '<div class="affcf-oembed-field-wp">';

		// URL input wrapper.
		echo '<div class="affcf-oembed-input-wrapper">';
		echo '<input type="url"
			id="' . esc_attr( $field['key'] ) . '"
			name="' . esc_attr( $field['key'] ) . '"
			class="affcf-input"
			value="' . esc_attr( $value ) . '"
			placeholder="' . esc_attr( $placeholder ? $placeholder : $default_placeholder ) . '"
			' . ( $required ? 'required' : '' ) . '>';
		echo '</div>';

		// Preview area.
		echo '<div class="affcf-oembed-preview">';
		if ( ! empty( $value ) ) {
			$embed = wp_oembed_get( $value );
			if ( $embed ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_oembed_get returns safe HTML from trusted oEmbed providers
				echo $embed;
			} else {
				echo '<div class="affcf-oembed-placeholder">';
				echo '<span class="dashicons dashicons-format-video"></span>';
				echo '</div>';
			}
		} else {
			echo '<div class="affcf-oembed-placeholder">';
			echo '<span class="dashicons dashicons-format-video"></span>';
			echo '</div>';
		}
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render message field (display only)
	 *
	 * @param array $field Field configuration.
	 * @return void
	 */
	private function render_message_field( $field ) {
		$message   = isset( $field['message'] ) ? $field['message'] : '';
		$new_lines = isset( $field['new_lines'] ) ? $field['new_lines'] : 'wpautop';
		$esc_html  = isset( $field['esc_html'] ) ? $field['esc_html'] : false;

		if ( empty( $message ) ) {
			return;
		}

		echo '<div class="affcf-message-field">';

		if ( $esc_html ) {
			$message = esc_html( $message );
		}

		// Handle new lines.
		if ( 'wpautop' === $new_lines ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is conditionally escaped above based on field settings
			echo wp_kses_post( wpautop( $message ) );
		} elseif ( 'br' === $new_lines ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is conditionally escaped above based on field settings
			echo wp_kses_post( nl2br( $message ) );
		} else {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is conditionally escaped above based on field settings
			echo wp_kses_post( $message );
		}

		echo '</div>';
	}

	/**
	 * Render tab field (UI layout element)
	 *
	 * @param array $field Field configuration.
	 * @return void
	 */
	private function render_tab_field( $field ) {
		$label     = isset( $field['label'] ) ? $field['label'] : '';
		$placement = isset( $field['placement'] ) ? $field['placement'] : 'top';

		echo '<div class="affcf-tab-field affcf-tab-placement-' . esc_attr( $placement ) . '">';
		echo '<div class="affcf-tab-label">' . esc_html( $label ) . '</div>';
		echo '</div>';
	}

	/**
	 * Render accordion field (UI layout element)
	 *
	 * @param array $field Field configuration.
	 * @return void
	 */
	private function render_accordion_field( $field ) {
		$label    = isset( $field['label'] ) ? $field['label'] : '';
		$open     = isset( $field['open'] ) ? $field['open'] : false;
		$endpoint = isset( $field['endpoint'] ) ? $field['endpoint'] : false;

		if ( $endpoint ) {
			// End of accordion section.
			echo '</div></div>';
		} else {
			// Start of accordion section.
			$open_class = $open ? ' affcf-accordion-open' : '';

			echo '<div class="affcf-accordion-field' . esc_attr( $open_class ) . '">';
			echo '<div class="affcf-accordion-header">';
			echo '<span class="affcf-accordion-title">' . esc_html( $label ) . '</span>';
			echo '<span class="affcf-accordion-icon">&#9660;</span>';
			echo '</div>';
			echo '<div class="affcf-accordion-content"';
			if ( ! $open ) {
				echo ' style="display: none;"';
			}
			echo '>';
		}
	}

	/**
	 * Render flexible content field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_flexible_content_field( $field, $value ) {
		$layouts      = isset( $field['layouts'] ) ? $field['layouts'] : array();
		$button_label = isset( $field['button_label'] ) ? $field['button_label'] : __( 'Add Row', 'airy-frontend-forms' );
		$min          = isset( $field['min'] ) ? absint( $field['min'] ) : 0;
		$max          = isset( $field['max'] ) ? absint( $field['max'] ) : 0;

		if ( empty( $layouts ) ) {
			echo '<p class="affcf-notice">' . esc_html__( 'No layouts configured for this flexible content field.', 'airy-frontend-forms' ) . '</p>';
			return;
		}

		// Normalize value to array.
		$rows = is_array( $value ) ? $value : array();

		echo '<div class="affcf-flexible-content-wrapper" data-field-key="' . esc_attr( $field['key'] ) . '" data-min="' . esc_attr( $min ) . '" data-max="' . esc_attr( $max ) . '">';

		// Rows container.
		echo '<div class="affcf-flexible-content-rows">';

		if ( ! empty( $rows ) ) {
			foreach ( $rows as $index => $row ) {
				$layout_name = isset( $row['acf_fc_layout'] ) ? $row['acf_fc_layout'] : '';
				$layout      = $this->get_flexible_layout( $layouts, $layout_name );

				if ( $layout ) {
					$this->render_flexible_content_row( $field, $layout, $row, $index );
				}
			}
		}

		echo '</div>';

		// Add row buttons.
		echo '<div class="affcf-flexible-content-add">';
		echo '<div class="affcf-flexible-content-add-label">' . esc_html( $button_label ) . '</div>';
		echo '<div class="affcf-flexible-content-layouts">';
		foreach ( $layouts as $layout ) {
			$layout_label = isset( $layout['label'] ) ? $layout['label'] : $layout['name'];
			echo '<button type="button" class="affcf-add-layout-btn" data-layout="' . esc_attr( $layout['name'] ) . '">';
			echo esc_html( $layout_label );
			echo '</button>';
		}
		echo '</div>';
		echo '</div>';

		// Layout templates for JavaScript - use separate script tags for each layout.
		echo '<div class="affcf-flexible-templates" style="display:none;">';
		foreach ( $layouts as $layout ) {
			echo '<script type="text/template" data-layout="' . esc_attr( $layout['name'] ) . '">';
			$this->render_flexible_content_row( $field, $layout, array(), '{{INDEX}}' );
			echo '</script>';
		}
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Get flexible content layout by name
	 *
	 * @param array  $layouts All layouts.
	 * @param string $name Layout name.
	 * @return array|null Layout or null if not found.
	 */
	private function get_flexible_layout( $layouts, $name ) {
		foreach ( $layouts as $layout ) {
			if ( isset( $layout['name'] ) && $layout['name'] === $name ) {
				return $layout;
			}
		}
		return null;
	}

	/**
	 * Render a flexible content row
	 *
	 * @param array      $field Parent field configuration.
	 * @param array      $layout Layout configuration.
	 * @param array      $row_value Row values.
	 * @param int|string $index Row index.
	 * @return void
	 */
	private function render_flexible_content_row( $field, $layout, $row_value, $index ) {
		$layout_label = isset( $layout['label'] ) ? $layout['label'] : $layout['name'];
		$sub_fields   = isset( $layout['sub_fields'] ) ? $layout['sub_fields'] : array();

		echo '<div class="affcf-flexible-content-row" data-layout="' . esc_attr( $layout['name'] ) . '" data-index="' . esc_attr( $index ) . '">';

		// Row header.
		echo '<div class="affcf-flexible-row-header">';
		echo '<span class="affcf-flexible-row-title">' . esc_html( $layout_label ) . '</span>';
		echo '<div class="affcf-flexible-row-actions">';
		echo '<button type="button" class="affcf-flexible-row-toggle" title="' . esc_attr__( 'Toggle', 'airy-frontend-forms' ) . '">▼</button>';
		echo '<button type="button" class="affcf-flexible-row-remove" title="' . esc_attr__( 'Remove', 'airy-frontend-forms' ) . '">×</button>';
		echo '</div>';
		echo '</div>';

		// Row content.
		echo '<div class="affcf-flexible-row-content">';

		// Hidden input for layout type.
		echo '<input type="hidden" name="' . esc_attr( $field['key'] ) . '[' . esc_attr( $index ) . '][acf_fc_layout]" value="' . esc_attr( $layout['name'] ) . '">';

		// Render sub-fields.
		foreach ( $sub_fields as $sub_field ) {
			$sub_field_name  = $field['key'] . '[' . $index . '][' . $sub_field['name'] . ']';
			$sub_field_value = isset( $row_value[ $sub_field['name'] ] ) ? $row_value[ $sub_field['name'] ] : '';
			$sub_required    = ! empty( $sub_field['required'] );

			echo '<div class="affcf-flexible-sub-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';

			// Label.
			$sub_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
			echo '<label class="affcf-field-label">' . esc_html( $sub_label );
			if ( $sub_required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';

			// Render sub-field.
			$this->render_sub_field( $sub_field, $sub_field_name, $sub_field_value, $sub_required );

			echo '</div>';
		}

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render nested flexible content row (for flexible content inside groups/repeaters)
	 *
	 * @param string     $field_name Parent field name.
	 * @param array      $layout Layout configuration.
	 * @param array      $row_value Row values.
	 * @param int|string $index Row index.
	 * @return void
	 */
	private function render_nested_flexible_row( $field_name, $layout, $row_value, $index ) {
		$layout_label = isset( $layout['label'] ) ? $layout['label'] : $layout['name'];
		$sub_fields   = isset( $layout['sub_fields'] ) ? $layout['sub_fields'] : array();

		echo '<div class="affcf-flexible-content-row" data-layout="' . esc_attr( $layout['name'] ) . '" data-index="' . esc_attr( $index ) . '">';

		// Row header.
		echo '<div class="affcf-flexible-row-header">';
		echo '<span class="affcf-flexible-row-title">' . esc_html( $layout_label ) . '</span>';
		echo '<div class="affcf-flexible-row-actions">';
		echo '<button type="button" class="affcf-flexible-row-toggle" title="' . esc_attr__( 'Toggle', 'airy-frontend-forms' ) . '">▼</button>';
		echo '<button type="button" class="affcf-flexible-row-remove" title="' . esc_attr__( 'Remove', 'airy-frontend-forms' ) . '">×</button>';
		echo '</div>';
		echo '</div>';

		// Row content.
		echo '<div class="affcf-flexible-row-content">';

		// Hidden input for layout type.
		echo '<input type="hidden" name="' . esc_attr( $field_name ) . '[' . esc_attr( $index ) . '][acf_fc_layout]" value="' . esc_attr( $layout['name'] ) . '">';

		// Render sub-fields.
		foreach ( $sub_fields as $sub_field ) {
			$sub_field_name  = $field_name . '[' . $index . '][' . $sub_field['name'] . ']';
			$sub_field_value = isset( $row_value[ $sub_field['name'] ] ) ? $row_value[ $sub_field['name'] ] : '';
			$sub_required    = ! empty( $sub_field['required'] );

			echo '<div class="affcf-flexible-sub-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';

			// Label.
			$sub_label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
			echo '<label class="affcf-field-label">' . esc_html( $sub_label );
			if ( $sub_required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';

			// Render sub-field.
			$this->render_sub_field( $sub_field, $sub_field_name, $sub_field_value, $sub_required );

			echo '</div>';
		}

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render nav menu field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_nav_menu_field( $field, $value, $required ) {
		$allow_null = isset( $field['allow_null'] ) ? $field['allow_null'] : true;

		// Get all navigation menus.
		$menus = wp_get_nav_menus();

		if ( empty( $menus ) ) {
			echo '<p class="affcf-notice">' . esc_html__( 'No navigation menus available.', 'airy-frontend-forms' ) . '</p>';
			return;
		}

		// Normalize value.
		$selected_id = 0;
		if ( ! empty( $value ) ) {
			if ( is_numeric( $value ) ) {
				$selected_id = absint( $value );
			} elseif ( is_object( $value ) && isset( $value->term_id ) ) {
				$selected_id = absint( $value->term_id );
			}
		}

		echo '<select name="' . esc_attr( $field['key'] ) . '" id="' . esc_attr( $field['key'] ) . '" class="affcf-select affcf-nav-menu-select"' . ( $required ? ' required' : '' ) . '>';

		if ( $allow_null ) {
			echo '<option value="">' . esc_html__( '-- Select Menu --', 'airy-frontend-forms' ) . '</option>';
		}

		foreach ( $menus as $menu ) {
			$selected = ( $menu->term_id === $selected_id );
			echo '<option value="' . esc_attr( $menu->term_id ) . '" ' . selected( $selected, true, false ) . '>';
			echo esc_html( $menu->name );
			echo '</option>';
		}

		echo '</select>';
	}

	/**
	 * Render icon picker field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_icon_picker_field( $field, $value, $required ) {
		$field_key = esc_attr( $field['key'] );
		$unique_id = 'affcf-iconpicker-' . wp_unique_id();

		echo '<div class="affcf-icon-picker-wp" id="' . esc_attr( $unique_id ) . '">';

		// Selected icon display area.
		echo '<div class="affcf-icon-picker-selected">';
		echo '<div class="affcf-icon-picker-preview">';
		if ( ! empty( $value ) ) {
			echo '<span class="dashicons ' . esc_attr( $value ) . '"></span>';
		} else {
			echo '<span class="affcf-icon-picker-no-value">' . esc_html__( 'No icon selected', 'airy-frontend-forms' ) . '</span>';
		}
		echo '</div>';
		echo '<button type="button" class="affcf-icon-picker-select-btn">' . esc_html__( 'Select Icon', 'airy-frontend-forms' ) . '</button>';
		if ( ! empty( $value ) ) {
			echo '<button type="button" class="affcf-icon-picker-remove-btn">&times;</button>';
		}
		echo '</div>';

		// Hidden input to store value.
		echo '<input type="hidden" name="' . esc_attr( $field_key ) . '" id="' . esc_attr( $field_key ) . '" value="' . esc_attr( $value ) . '" class="affcf-icon-picker-value"';
		if ( $required ) {
			echo ' required';
		}
		echo '>';

		// Icon picker dropdown/modal.
		echo '<div class="affcf-icon-picker-modal" style="display: none;">';

		// Tabs: Dashicons / URL.
		echo '<div class="affcf-icon-picker-tabs">';
		echo '<a href="#" class="affcf-icon-picker-tab active" data-icon-tab="dashicons">' . esc_html__( 'Dashicons', 'airy-frontend-forms' ) . '</a>';
		echo '<a href="#" class="affcf-icon-picker-tab" data-icon-tab="url">' . esc_html__( 'URL', 'airy-frontend-forms' ) . '</a>';
		echo '</div>';

		// Search bar.
		echo '<div class="affcf-icon-picker-search">';
		echo '<input type="text" class="affcf-icon-picker-search-input" placeholder="' . esc_attr__( 'Search icons...', 'airy-frontend-forms' ) . '">';
		echo '</div>';

		// Dashicons grid content.
		echo '<div class="affcf-icon-picker-content active" data-icon-tab="dashicons">';
		echo '<div class="affcf-icon-picker-grid">';

		$dashicons = $this->get_dashicons_list();
		foreach ( $dashicons as $icon ) {
			$selected_class = ( $value === $icon ) ? ' selected' : '';
			$icon_name      = str_replace( 'dashicons-', '', $icon );
			echo '<div class="affcf-icon-picker-icon' . esc_attr( $selected_class ) . '" data-icon="' . esc_attr( $icon ) . '" title="' . esc_attr( $icon_name ) . '">';
			echo '<span class="dashicons ' . esc_attr( $icon ) . '"></span>';
			echo '</div>';
		}

		echo '</div>'; // grid.
		echo '</div>'; // dashicons content.

		// URL tab content.
		echo '<div class="affcf-icon-picker-content" data-icon-tab="url">';
		echo '<div class="affcf-icon-picker-url-wrapper">';
		echo '<input type="text" class="affcf-icon-picker-url-input" placeholder="' . esc_attr__( 'Enter icon image URL...', 'airy-frontend-forms' ) . '">';
		echo '<button type="button" class="affcf-icon-picker-url-apply">' . esc_html__( 'Apply', 'airy-frontend-forms' ) . '</button>';
		echo '</div>';
		echo '<div class="affcf-icon-picker-url-preview"></div>';
		echo '</div>'; // url content.

		echo '</div>'; // modal.
		echo '</div>'; // wrapper.
	}

	/**
	 * Get list of WordPress dashicons
	 *
	 * @return array List of dashicon class names.
	 */
	private function get_dashicons_list() {
		return array(
			// Admin Menu.
			'dashicons-admin-appearance',
			'dashicons-admin-collapse',
			'dashicons-admin-comments',
			'dashicons-admin-customizer',
			'dashicons-admin-generic',
			'dashicons-admin-home',
			'dashicons-admin-links',
			'dashicons-admin-media',
			'dashicons-admin-multisite',
			'dashicons-admin-network',
			'dashicons-admin-page',
			'dashicons-admin-plugins',
			'dashicons-admin-post',
			'dashicons-admin-settings',
			'dashicons-admin-site',
			'dashicons-admin-site-alt',
			'dashicons-admin-site-alt2',
			'dashicons-admin-site-alt3',
			'dashicons-admin-tools',
			'dashicons-admin-users',
			// Welcome Screen.
			'dashicons-welcome-add-page',
			'dashicons-welcome-comments',
			'dashicons-welcome-learn-more',
			'dashicons-welcome-view-site',
			'dashicons-welcome-widgets-menus',
			'dashicons-welcome-write-blog',
			// Post Formats.
			'dashicons-format-aside',
			'dashicons-format-audio',
			'dashicons-format-chat',
			'dashicons-format-gallery',
			'dashicons-format-image',
			'dashicons-format-quote',
			'dashicons-format-status',
			'dashicons-format-video',
			// Media.
			'dashicons-media-archive',
			'dashicons-media-audio',
			'dashicons-media-code',
			'dashicons-media-default',
			'dashicons-media-document',
			'dashicons-media-interactive',
			'dashicons-media-spreadsheet',
			'dashicons-media-text',
			'dashicons-media-video',
			'dashicons-playlist-audio',
			'dashicons-playlist-video',
			'dashicons-controls-back',
			'dashicons-controls-forward',
			'dashicons-controls-pause',
			'dashicons-controls-play',
			'dashicons-controls-repeat',
			'dashicons-controls-skipback',
			'dashicons-controls-skipforward',
			'dashicons-controls-volumeoff',
			'dashicons-controls-volumeon',
			// Image Editing.
			'dashicons-image-crop',
			'dashicons-image-filter',
			'dashicons-image-flip-horizontal',
			'dashicons-image-flip-vertical',
			'dashicons-image-rotate',
			'dashicons-image-rotate-left',
			'dashicons-image-rotate-right',
			// Taxonomies.
			'dashicons-block-default',
			'dashicons-button',
			'dashicons-category',
			'dashicons-tag',
			// Alignment.
			'dashicons-align-center',
			'dashicons-align-full-width',
			'dashicons-align-left',
			'dashicons-align-none',
			'dashicons-align-pull-left',
			'dashicons-align-pull-right',
			'dashicons-align-right',
			'dashicons-align-wide',
			// Editor.
			'dashicons-editor-aligncenter',
			'dashicons-editor-alignleft',
			'dashicons-editor-alignright',
			'dashicons-editor-bold',
			'dashicons-editor-break',
			'dashicons-editor-code',
			'dashicons-editor-contract',
			'dashicons-editor-customchar',
			'dashicons-editor-expand',
			'dashicons-editor-help',
			'dashicons-editor-indent',
			'dashicons-editor-insertmore',
			'dashicons-editor-italic',
			'dashicons-editor-justify',
			'dashicons-editor-kitchensink',
			'dashicons-editor-ltr',
			'dashicons-editor-ol',
			'dashicons-editor-outdent',
			'dashicons-editor-paragraph',
			'dashicons-editor-paste-text',
			'dashicons-editor-paste-word',
			'dashicons-editor-quote',
			'dashicons-editor-removeformatting',
			'dashicons-editor-rtl',
			'dashicons-editor-spellcheck',
			'dashicons-editor-strikethrough',
			'dashicons-editor-table',
			'dashicons-editor-textcolor',
			'dashicons-editor-ul',
			'dashicons-editor-underline',
			'dashicons-editor-unlink',
			'dashicons-editor-video',
			// WordPress.
			'dashicons-ellipsis',
			'dashicons-wordpress',
			'dashicons-wordpress-alt',
			// Miscellaneous.
			'dashicons-airplane',
			'dashicons-album',
			'dashicons-analytics',
			'dashicons-archive',
			'dashicons-art',
			'dashicons-awards',
			'dashicons-backup',
			'dashicons-bank',
			'dashicons-beer',
			'dashicons-bell',
			'dashicons-book',
			'dashicons-book-alt',
			'dashicons-buddicons-activity',
			'dashicons-buddicons-bbpress-logo',
			'dashicons-buddicons-buddypress-logo',
			'dashicons-buddicons-community',
			'dashicons-buddicons-forums',
			'dashicons-buddicons-friends',
			'dashicons-buddicons-groups',
			'dashicons-buddicons-pm',
			'dashicons-buddicons-replies',
			'dashicons-buddicons-topics',
			'dashicons-buddicons-tracking',
			'dashicons-building',
			'dashicons-businessman',
			'dashicons-businessperson',
			'dashicons-businesswoman',
			'dashicons-calculator',
			'dashicons-calendar',
			'dashicons-calendar-alt',
			'dashicons-camera',
			'dashicons-camera-alt',
			'dashicons-car',
			'dashicons-carrot',
			'dashicons-cart',
			'dashicons-chart-area',
			'dashicons-chart-bar',
			'dashicons-chart-line',
			'dashicons-chart-pie',
			'dashicons-clipboard',
			'dashicons-clock',
			'dashicons-cloud',
			'dashicons-cloud-saved',
			'dashicons-cloud-upload',
			'dashicons-coffee',
			'dashicons-color-picker',
			'dashicons-columns',
			'dashicons-cover-image',
			'dashicons-dashboard',
			'dashicons-desktop',
			'dashicons-dismiss',
			'dashicons-download',
			'dashicons-drumstick',
			'dashicons-edit',
			'dashicons-edit-large',
			'dashicons-edit-page',
			'dashicons-email',
			'dashicons-email-alt',
			'dashicons-email-alt2',
			'dashicons-embed-audio',
			'dashicons-embed-generic',
			'dashicons-embed-photo',
			'dashicons-embed-post',
			'dashicons-embed-video',
			'dashicons-excerpt-view',
			'dashicons-exit',
			'dashicons-external',
			'dashicons-facebook',
			'dashicons-facebook-alt',
			'dashicons-feedback',
			'dashicons-filter',
			'dashicons-flag',
			'dashicons-food',
			'dashicons-forms',
			'dashicons-fullscreen-alt',
			'dashicons-fullscreen-exit-alt',
			'dashicons-games',
			'dashicons-google',
			'dashicons-grid-view',
			'dashicons-groups',
			'dashicons-hammer',
			'dashicons-heart',
			'dashicons-hidden',
			'dashicons-html',
			'dashicons-id',
			'dashicons-id-alt',
			'dashicons-index-card',
			'dashicons-info',
			'dashicons-info-outline',
			'dashicons-insert',
			'dashicons-insert-after',
			'dashicons-insert-before',
			'dashicons-instagram',
			'dashicons-laptop',
			'dashicons-layout',
			'dashicons-leftright',
			'dashicons-lightbulb',
			'dashicons-list-view',
			'dashicons-location',
			'dashicons-location-alt',
			'dashicons-lock',
			'dashicons-marker',
			'dashicons-megaphone',
			'dashicons-menu',
			'dashicons-menu-alt',
			'dashicons-menu-alt2',
			'dashicons-menu-alt3',
			'dashicons-microphone',
			'dashicons-migrate',
			'dashicons-minus',
			'dashicons-money',
			'dashicons-money-alt',
			'dashicons-move',
			'dashicons-nametag',
			'dashicons-networking',
			'dashicons-no',
			'dashicons-no-alt',
			'dashicons-open-folder',
			'dashicons-palmtree',
			'dashicons-paperclip',
			'dashicons-pdf',
			'dashicons-performance',
			'dashicons-pets',
			'dashicons-phone',
			'dashicons-pinterest',
			'dashicons-plugins-checked',
			'dashicons-plus',
			'dashicons-plus-alt',
			'dashicons-plus-alt2',
			'dashicons-portfolio',
			'dashicons-post-status',
			'dashicons-pressthis',
			'dashicons-printer',
			'dashicons-privacy',
			'dashicons-products',
			'dashicons-randomize',
			'dashicons-redo',
			'dashicons-rest-api',
			'dashicons-rss',
			'dashicons-saved',
			'dashicons-schedule',
			'dashicons-screenoptions',
			'dashicons-search',
			'dashicons-share',
			'dashicons-share-alt',
			'dashicons-share-alt2',
			'dashicons-shield',
			'dashicons-shield-alt',
			'dashicons-shortcode',
			'dashicons-slides',
			'dashicons-smartphone',
			'dashicons-smiley',
			'dashicons-sort',
			'dashicons-sos',
			'dashicons-star-empty',
			'dashicons-star-filled',
			'dashicons-star-half',
			'dashicons-sticky',
			'dashicons-store',
			'dashicons-superhero',
			'dashicons-superhero-alt',
			'dashicons-table-col-after',
			'dashicons-table-col-before',
			'dashicons-table-col-delete',
			'dashicons-table-row-after',
			'dashicons-table-row-before',
			'dashicons-table-row-delete',
			'dashicons-tablet',
			'dashicons-testimonial',
			'dashicons-text',
			'dashicons-text-page',
			'dashicons-thumbs-down',
			'dashicons-thumbs-up',
			'dashicons-tickets',
			'dashicons-tickets-alt',
			'dashicons-tide',
			'dashicons-translation',
			'dashicons-trash',
			'dashicons-twitter',
			'dashicons-twitter-alt',
			'dashicons-undo',
			'dashicons-universal-access',
			'dashicons-universal-access-alt',
			'dashicons-unlock',
			'dashicons-update',
			'dashicons-update-alt',
			'dashicons-upload',
			'dashicons-vault',
			'dashicons-video-alt',
			'dashicons-video-alt2',
			'dashicons-video-alt3',
			'dashicons-visibility',
			'dashicons-warning',
			'dashicons-whatsapp',
			'dashicons-xing',
			'dashicons-yes',
			'dashicons-yes-alt',
			'dashicons-youtube',
		);
	}

	/**
	 * Render Google Map field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @param bool  $required Whether field is required.
	 * @return void
	 */
	private function render_google_map_field( $field, $value, $required ) {
		// Parse value - can be array with address, lat, lng.
		$address = '';
		$lat     = '';
		$lng     = '';

		if ( is_array( $value ) ) {
			$address = isset( $value['address'] ) ? $value['address'] : '';
			$lat     = isset( $value['lat'] ) ? $value['lat'] : '';
			$lng     = isset( $value['lng'] ) ? $value['lng'] : '';
		} elseif ( is_string( $value ) ) {
			$address = $value;
		}

		echo '<div class="affcf-google-map-wrapper">';

		// Address input.
		echo '<div class="affcf-map-address-wrapper">';
		echo '<label class="affcf-map-label">' . esc_html__( 'Address', 'airy-frontend-forms' ) . '</label>';
		echo '<input type="text"
			id="' . esc_attr( $field['key'] ) . '_address"
			name="' . esc_attr( $field['key'] ) . '[address]"
			class="affcf-input affcf-map-address"
			value="' . esc_attr( $address ) . '"
			placeholder="' . esc_attr__( 'Enter address or location', 'airy-frontend-forms' ) . '"
			' . ( $required ? 'required' : '' ) . '>';
		echo '</div>';

		// Hidden inputs for coordinates.
		echo '<input type="hidden" name="' . esc_attr( $field['key'] ) . '[lat]" value="' . esc_attr( $lat ) . '" class="affcf-map-lat">';
		echo '<input type="hidden" name="' . esc_attr( $field['key'] ) . '[lng]" value="' . esc_attr( $lng ) . '" class="affcf-map-lng">';

		// Optional: Display coordinates if available.
		if ( ! empty( $lat ) && ! empty( $lng ) ) {
			echo '<p class="affcf-map-coords">';
			/* translators: %1$s: latitude, %2$s: longitude */
			printf( esc_html__( 'Coordinates: %1$s, %2$s', 'airy-frontend-forms' ), esc_html( $lat ), esc_html( $lng ) );
			echo '</p>';
		}

		echo '</div>';
	}

	/**
	 * Render Clone field
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Field value.
	 * @return void
	 */
	private function render_clone_field( $field, $value ) {
		// Clone fields copy the structure of other fields.
		// The sub_fields should contain the cloned fields.
		$sub_fields = isset( $field['sub_fields'] ) ? $field['sub_fields'] : array();

		// If sub_fields are empty, try to get them from ACF.
		if ( empty( $sub_fields ) && function_exists( 'acf_get_field' ) && ! empty( $field['key'] ) ) {
			$full_field = acf_get_field( $field['key'] );
			if ( ! empty( $full_field['sub_fields'] ) ) {
				$sub_fields = $full_field['sub_fields'];
			}
		}

		if ( empty( $sub_fields ) ) {
			echo '<p class="affcf-notice">' . esc_html__( 'No cloned fields available.', 'airy-frontend-forms' ) . '</p>';
			return;
		}

		$clone_value = is_array( $value ) ? $value : array();

		echo '<div class="affcf-clone-wrapper">';

		foreach ( $sub_fields as $sub_field ) {
			$sub_field_key = isset( $sub_field['key'] ) ? $sub_field['key'] : $sub_field['name'];
			$sub_value     = isset( $clone_value[ $sub_field['name'] ] ) ? $clone_value[ $sub_field['name'] ] : '';
			$sub_required  = ! empty( $sub_field['required'] );

			echo '<div class="affcf-clone-field affcf-field-type-' . esc_attr( $sub_field['type'] ) . '">';

			// Label.
			$label = isset( $sub_field['label'] ) ? $sub_field['label'] : $sub_field['name'];
			echo '<label class="affcf-field-label">' . esc_html( $label );
			if ( $sub_required ) {
				echo ' <span class="affcf-required">*</span>';
			}
			echo '</label>';

			// Render sub-field.
			$this->render_sub_field( $sub_field, $field['key'] . '[' . $sub_field['name'] . ']', $sub_value, $sub_required );

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Render taxonomies
	 *
	 * @return void
	 */
	private function render_taxonomies() {

		if ( empty( $this->form->taxonomies ) ) {
			return;
		}

		foreach ( $this->form->taxonomies as $taxonomy_config ) {

			// v1.8.8 working logic: Skip if enabled is empty/false/missing.
			if ( empty( $taxonomy_config['enabled'] ) ) {
				continue;
			}

			$this->render_taxonomy( $taxonomy_config );
		}
	}

	/**
	 * Render a single taxonomy
	 *
	 * @param array $taxonomy_config Taxonomy configuration.
	 * @return void
	 */
	private function render_taxonomy( $taxonomy_config ) {
		$taxonomy     = $taxonomy_config['taxonomy'];
		$label        = ! empty( $taxonomy_config['label'] ) ? $taxonomy_config['label'] : $taxonomy;
		$display_type = ! empty( $taxonomy_config['display_type'] ) ? $taxonomy_config['display_type'] : 'checkbox';
		$required     = ! empty( $taxonomy_config['required'] );
		$help_text    = ! empty( $taxonomy_config['help_text'] ) ? $taxonomy_config['help_text'] : '';

		// Get terms.
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return; // Skip if taxonomy doesn't exist.
		}

		// Get selected terms if editing.
		$selected_terms = array();
		if ( $this->is_edit ) {
			$selected_terms = wp_get_post_terms( $this->post_id, $taxonomy, array( 'fields' => 'ids' ) );
		}

		echo '<div class="affcf-field-wrapper affcf-taxonomy-field" data-taxonomy="' . esc_attr( $taxonomy ) . '">';

		// Label.
		echo '<label class="affcf-field-label">';
		echo esc_html( $label );
		if ( $required ) {
			echo ' <span class="affcf-required">*</span>';
		}
		echo '</label>';

		// If no terms, show helpful message.
		if ( empty( $terms ) ) {
			echo '<div class="affcf-notice affcf-notice-warning">';
			/* translators: %s: taxonomy label */
			echo '<p>' . esc_html( sprintf( __( 'No terms available for "%s". Please add terms to this taxonomy in WordPress admin first.', 'airy-frontend-forms' ), $label ) ) . '</p>';
			echo '<p>';
			echo '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . $taxonomy ) ) . '" target="_blank">';
			echo esc_html__( 'Add Terms', 'airy-frontend-forms' );
			echo ' <span class="dashicons dashicons-external"></span>';
			echo '</a>';
			echo '</p>';
			echo '</div>';
			echo '</div>';
			return;
		}

		// Render based on display type.
		switch ( $display_type ) {
			case 'checkbox':
				$this->render_taxonomy_checkboxes( $taxonomy, $terms, $selected_terms );
				break;

			case 'radio':
				$this->render_taxonomy_radios( $taxonomy, $terms, $selected_terms, $required );
				break;

			case 'dropdown':
			default:
				$this->render_taxonomy_dropdown( $taxonomy, $terms, $selected_terms, $required );
				break;
		}

		// Help text.
		if ( $help_text ) {
			echo '<p class="affcf-help-text">' . esc_html( $help_text ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Render taxonomy as checkboxes
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $terms Array of term objects.
	 * @param array  $selected_terms Array of selected term IDs.
	 * @return void
	 */
	private function render_taxonomy_checkboxes( $taxonomy, $terms, $selected_terms ) {
		echo '<div class="affcf-checkbox-group affcf-taxonomy-checkboxes">';

		foreach ( $terms as $term ) {
			$checked = in_array( $term->term_id, $selected_terms, true );

			echo '<label class="affcf-checkbox-label">';
			echo '<input type="checkbox" 
				name="' . esc_attr( $taxonomy ) . '[]" 
				value="' . esc_attr( $term->term_id ) . '" 
				' . checked( $checked, true, false ) . '>';
			echo ' ' . esc_html( $term->name );
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render taxonomy as radio buttons
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $terms Array of term objects.
	 * @param array  $selected_terms Array of selected term IDs.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_taxonomy_radios( $taxonomy, $terms, $selected_terms, $required ) {
		$selected = ! empty( $selected_terms ) ? $selected_terms[0] : '';

		echo '<div class="affcf-radio-group affcf-taxonomy-radios">';

		foreach ( $terms as $term ) {
			$checked = ( (int) $selected === (int) $term->term_id );

			echo '<label class="affcf-radio-label">';
			echo '<input type="radio" 
				name="' . esc_attr( $taxonomy ) . '" 
				value="' . esc_attr( $term->term_id ) . '" 
				' . checked( $checked, true, false ) . '
				' . ( $required ? 'required' : '' ) . '>';
			echo ' ' . esc_html( $term->name );
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render taxonomy as dropdown
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @param array  $terms Array of term objects.
	 * @param array  $selected_terms Array of selected term IDs.
	 * @param bool   $required Whether field is required.
	 * @return void
	 */
	private function render_taxonomy_dropdown( $taxonomy, $terms, $selected_terms, $required ) {
		echo '<select 
			name="' . esc_attr( $taxonomy ) . '" 
			class="affcf-input affcf-input-select affcf-taxonomy-select"
			' . ( $required ? 'required' : '' ) . '>';

		echo '<option value="">' . esc_html__( '-- Select --', 'airy-frontend-forms' ) . '</option>';

		foreach ( $terms as $term ) {
			$selected = in_array( $term->term_id, $selected_terms, true );

			echo '<option value="' . esc_attr( $term->term_id ) . '" ' . selected( $selected, true, false ) . '>';
			echo esc_html( $term->name );
			echo '</option>';
		}

		echo '</select>';
	}

	/**
	 * Render submit button
	 *
	 * @return void
	 */
	private function render_submit_button() {
		$button_text = $this->is_edit
			? __( 'Update', 'airy-frontend-forms' )
			: __( 'Submit', 'airy-frontend-forms' );

		echo '<div class="affcf-submit-wrapper">';
		echo '<button type="submit" class="affcf-submit-button">';
		echo esc_html( $button_text );
		echo '</button>';

		// Render reCAPTCHA badge if enabled.
		AFFCF_Captcha::render_badge();

		echo '</div>';
	}

	/**
	 * Display success/error messages
	 *
	 * @return void
	 */
	private function display_messages() {
		$user_id = get_current_user_id();

		// Check for success message.
		$success_message = get_transient( 'affcf_submission_success_' . $user_id );
		if ( $success_message ) {
			echo '<div class="affcf-message affcf-message-success">';
			echo '<p>' . esc_html( $success_message ) . '</p>';
			echo '</div>';
			delete_transient( 'affcf_submission_success_' . $user_id );
			delete_transient( 'affcf_submission_post_id_' . $user_id );
		}

		// Check for error message.
		$error_message = get_transient( 'affcf_submission_error_' . $user_id );
		if ( $error_message ) {
			echo '<div class="affcf-message affcf-message-error">';
			echo '<p>' . wp_kses_post( $error_message ) . '</p>';
			echo '</div>';
			delete_transient( 'affcf_submission_error_' . $user_id );
		}
	}
}
