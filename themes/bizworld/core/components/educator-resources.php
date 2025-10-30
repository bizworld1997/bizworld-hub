<?php 


/**
 * LearnDash Settings Metabox for Lesson Resources.
 *
 * @since 3.0.0
 * @package bizworld\Core\Components
 */

 if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


function get_lesson_setting($post_id, $meta_key) {
    if (isset($post_id)) {
        // Get the lesson meta
        $lesson_meta = get_post_meta($post_id, '_sfwd-lessons', true);

        // Check if the specific meta key exists in the retrieved metadata
        if (isset($lesson_meta['sfwd-lessons_' . $meta_key])) {
            return $lesson_meta['sfwd-lessons_' . $meta_key];
        } else {
            // Optionally, log the missing key or return a default value
            error_log("Meta key 'sfwd-lessons_$meta_key' not found for post ID $post_id.");
            return null; // Or return a default value if needed
        }
    }
    return null; // Return null if $post_id is not set
}


function is_ressource_enabled($post, $meta_key) {
    // Get the meta value as an array
    $meta_values = get_post_meta($post->ID, '_' . $post->post_type, true);

    // Ensure that $meta_values is an array
    if (is_array($meta_values) && isset($meta_values[$post->post_type . '_' . $meta_key . '_enabled'])) {
        $meta_value = $meta_values[$post->post_type . '_' . $meta_key . '_enabled'];

        // Check if the meta value is 'on'
        if ($meta_value === 'on') {
            return true;
        }
    }

    // Return false if conditions are not met
    return false;
}
//customize
function add_attributes_to_iframes($content) {
    // Utiliser une expression régulière pour trouver tous les iframes
    $pattern = '/<iframe(.*?)>/i';
    
    // Fonction de remplacement pour ajouter les attributs
    $replacement = function($matches) {
        $iframe = $matches[0];
        $attributes = ' allowfullscreen="true" frameborder="0" mozallowfullscreen="true" webkitallowfullscreen="true" loading="lazy"';
        
        // Vérifie si l'iframe se termine par />
        if (substr(trim($iframe), -2) === '/>') {
            $iframe = substr(trim($iframe), 0, -2) . $attributes . ' />';
        } else {
            $iframe = substr(trim($iframe), 0, -1) . $attributes . '>';
        }
        
        return $iframe;
    };
    
    // Appliquer le remplacement
    return preg_replace_callback($pattern, $replacement, $content);
}

function tab_content($post, $meta_key) {
    // Get the meta value as an array
    $meta_values = get_post_meta($post->ID, '_' . $post->post_type, true);

    // Initialize content to an empty string
    $content = '';

    // Check if $meta_values is an array and contains the required key
    if (is_array($meta_values) && isset($meta_values[$post->post_type . '_' . $meta_key])) {
        $content = wp_specialchars_decode(strval($meta_values[$post->post_type . '_' . $meta_key]), ENT_QUOTES);
    }

    // Process content if it's not empty
    if (!empty($content)) {
        $content = do_shortcode($content);
        $content = wpautop($content);
		// Ajouter les attributs aux iframes existants
        $content = add_attributes_to_iframes($content);
    }

    return $content;
}



//TODO V3


function resources_learndash_content_tabs($tabs, $context, $course_id, $user_id) {
	global $post;

	// Display tabs only on lesson page
	if( $context == 'lesson' ) :

		// Add lesson plan tab
		$tabs[] = array(
			'id'        => 'lesson_plan',
			'icon'      => 'bb-icon-file-text', 
			'label'     => __('Lesson Plan', 'bzw-theme'),
			'content'   => tab_content($post, 'lesson_plan'),
			'condition' => is_ressource_enabled($post, 'lesson_plan') && ( is_educator() || is_bzw_admin() ), 
		);

		// Add resources tab
		$tabs[] = array(
			'id'        => 'resources',
			'icon'      => 'bb-icon-file-bookmark', 
			'label'     => __('Resources', 'bzw-theme'),
			'content'   => tab_content($post, 'resources'),
			'condition' => is_ressource_enabled($post, 'resources') && ( is_educator() || is_bzw_admin() ), 
		);

		// Add worksheet tab
		$tabs[] = array(
			'id'        => 'worksheet',
			'icon'      => 'bb-icon-airplay', 
			'label'     => __('Worksheet', 'bzw-theme'),
			'content'   => tab_content($post, 'worksheet'),
			'condition' => is_ressource_enabled($post, 'worksheet'), 
		);

		// Add extension tab
		$tabs[] = array(
			'id'        => 'extension',
			'icon'      => 'bb-icon-article', 
			'label'     => __('Extension', 'bzw-theme'),
			'content'   => tab_content($post, 'extension'),
			'condition' => is_ressource_enabled($post, 'extension'), 
		);

		$is_educator_or_admin = is_educator() || is_bzw_admin();

		// If the user is not a educator or admin, remove the 'materials' tab
		if (!$is_educator_or_admin) {
			foreach ($tabs as $index => $tab) {
				if ($tab['id'] === 'materials') {
					unset($tabs[$index]);
					break; // Break the loop once the tab is removed
				}
			}
		}
	endif;

	return $tabs;
	
}


add_filter('learndash_content_tabs', 'resources_learndash_content_tabs', 10, 4);


add_filter('learndash_metabox_save_fields', 'save_metabox_resources_values', 10, 3);

function save_metabox_resources_values($settings_field_updates, $settings_metabox_key, $settings_screen_id) {
    // Check if the metabox key and screen ID match the lesson screen ID
    if ($settings_metabox_key != 'learndash-lesson-display-content-settings' || 
        $settings_screen_id != 'sfwd-lessons' ||
        true != wp_nonce_field($settings_metabox_key, $settings_metabox_key . '[nonce]')) {
        return $settings_field_updates; // If not, return early
    }

    // Define an array of resource-related field keys
    $resource_field_keys = array(
		'lesson_plan_enabled',
		'lesson_plan',
		'resources_enabled',
        'resources',
        'worksheet_enabled',
        'worksheet',
        'extension_enabled',
        'extension',
    );

    // Iterate over the resource field keys and update the corresponding values
    foreach ($resource_field_keys as $field_key) {
        if (isset($_POST[$settings_metabox_key][$field_key])) {
            $settings_field_updates[$field_key] = $_POST[$settings_metabox_key][$field_key];
        }else {
			// If the checkbox is not set in the $_POST array, set the value to an empty string
			$settings_field_updates[$field_key] = '';
		}
    }

    return $settings_field_updates;
}


add_filter( 'learndash_settings_fields', 'resources_learndash_settings_fields', 10, 2 );


function resources_learndash_settings_fields( $fields, $settings_metabox_key ) {

	global $setting_resources_values, $settings_field_updates, $post_id;

	if ( 'learndash-lesson-display-content-settings' == $settings_metabox_key ) {

		if ( isset( $setting_option_fields['lesson_materials_enabled'] ) ) {
			$setting_option_fields['lesson_materials_enabled']['label'] = esc_html__( 'Worksheets', 'learndash' );
		}
		
		
		$resources = array(

			/* Lesson Plan */
			'lesson_plan_enabled'      => array(
				'name'                => 'lesson_plan_enabled',
				'type'                => 'checkbox-switch',
				'label'               => esc_html__( 'Lesson Plan', 'bzw-theme' ),
				'help_text'           => sprintf(
					// translators: placeholder: lesson, lesson.
					esc_html_x( 'Display lesson plan for this %1$s. This is visible only to the educator.', 'placeholder: lesson', 'bzw-theme' ),
					learndash_get_custom_label_lower( 'lesson' )
				),
				'value'               => get_lesson_setting($post_id, 'lesson_plan_enabled') ?? '',
				'default'             => '',
				'options'             => array(
					'on' => sprintf(
						// translators: placeholder: Lesson.
						esc_html_x( 'Lesson Plan is enabled for this %s', 'placeholder: Lesson', 'bzw-theme' ),
						learndash_get_custom_label( 'lesson' )
					),
					''   => '',
				),
				'child_section_state' => ( 'on' === get_lesson_setting($post_id, 'lesson_plan_enabled') ) ? 'open' : 'closed',
			),
			'lesson_plan'  => array(
				'name'           => 'lesson_plan',
				'type'           => 'wpeditor',
				'parent_setting' => 'lesson_plan_enabled',
				'value'          => get_lesson_setting($post_id, 'lesson_plan'),
				'default'        => '',
				'placeholder'    => esc_html__( 'Add lesson plan content. This field supports HTML.', 'bzw-theme' ),
				'editor_args'    => array(
					'textarea_name' => $settings_metabox_key.'[lesson_plan]',
					'textarea_rows' => 10,
					'tinymce'       => true,
					'media_buttons' => true,
				),
			),

			/* resources */
			'resources_enabled'  => array(
				'name'           => 'resources_enabled',
				'type'           => 'checkbox-switch',
				'value'          => get_lesson_setting($post_id, 'resources_enabled'),
				'default'        => '',
				'label'          => esc_html__( 'Resources', 'bzw-theme' ),
				'help_text'           => sprintf(
					// translators: placeholder: lesson, lesson.
					esc_html_x( 'Display the resources for this %1$s. This is visible only to the educator.', 'placeholder: lesson', 'bzw-theme' ),
					learndash_get_custom_label_lower( 'lesson' )
				),
				'options'             => array(
					'on' => sprintf(
						// translators: placeholder: Lesson.
						esc_html_x( 'Resources are enabled for this %s', 'placeholder: Lesson', 'bzw-theme' ),
						learndash_get_custom_label( 'lesson' )
					),
					''   => '',
				),
				'child_section_state' => ( 'on' === get_lesson_setting($post_id, 'resources_enabled') ) ? 'open' : 'closed',
			),
			'resources'  => array(
				'name'           => 'resources',
				'type'           => 'wpeditor',
				'parent_setting' => 'resources_enabled',
				'value'          => get_lesson_setting($post_id, 'resources'),
				'default'        => '',		
				'placeholder'    => esc_html__( 'Add a list of needed documents or URLs. This field supports HTML.', 'bzw-theme' ),
				'editor_args'    => array(
					'textarea_name' => $settings_metabox_key.'[resources]',
					'textarea_rows' => 3,
				),
			),

			/* worksheet */
			'worksheet_enabled'      => array(
				'name'                => 'worksheet_enabled',
				'type'                => 'checkbox-switch',
				'label'               => esc_html__( 'Worksheet', 'bzw-theme' ),
				'help_text'           => sprintf(
					// translators: placeholder: lesson, lesson.
					esc_html_x( 'Display worksheet for this %1$s. This is visible only to the educator.', 'placeholder: lesson', 'bzw-theme' ),
					learndash_get_custom_label_lower( 'lesson' )
				),
				'value'               => get_lesson_setting($post_id, 'worksheet_enabled') ?? '',
				'default'             => '',
				'options'             => array(
					'on' => sprintf(
						// translators: placeholder: Lesson.
						esc_html_x( 'Worksheet are enabled for this %s', 'placeholder: Lesson', 'bzw-theme' ),
						learndash_get_custom_label( 'lesson' )
					),
					''   => '',
				),
				'child_section_state' => ( 'on' === get_lesson_setting($post_id, 'worksheet_enabled') ) ? 'open' : 'closed',
			),
			'worksheet'  => array(
				'name'           => 'worksheet',
				'type'           => 'wpeditor',
				'parent_setting' => 'worksheet_enabled',
				'value'          =>  get_lesson_setting($post_id, 'worksheet'),
				//'value'          =>  learndash_get_setting($post_id)['worksheet'],
				'default'        => '',
				'placeholder'    => esc_html__( 'Add a list of needed documents or URLs. This field supports HTML.', 'bzw-theme' ),
				'editor_args'    => array(
					'textarea_name' => $settings_metabox_key.'[worksheet]',
					'textarea_rows' => 3,
				),
			),
			/* script */
			'extension_enabled'      => array(
				'name'                => 'extension_enabled',
				'type'                => 'checkbox-switch',
				'label'          	  => esc_html__( 'Extension', 'bzw-theme' ),			
				'value'               => get_lesson_setting($post_id, 'extension_enabled'),
				'help_text'           => sprintf(
					// translators: placeholder: lesson, lesson.
					esc_html_x( 'Display the extension for this %1$s. This is visible only to the educator.', 'placeholder: lesson', 'bzw-theme' ),
					learndash_get_custom_label_lower( 'lesson' )
				),
				'default'             => '',
				'options'             => array(
					'on' => sprintf(
						// translators: placeholder: Lesson.
						esc_html_x( 'Extension is enabled for this %s', 'placeholder: Lesson', 'bzw-theme' ),
						learndash_get_custom_label( 'lesson' )
					),
					''   => '',
				),
				'child_section_state' => ( 'on' === get_lesson_setting($post_id, 'extension_enabled') ) ? 'open' : 'closed',
			),
			'extension'  => array(
				'name'           => 'extension',
				'type'           => 'wpeditor',
				'parent_setting' => 'extension_enabled',
				'value'          => get_lesson_setting($post_id, 'extension'),
				'default'        => '',		
				'placeholder'    => esc_html__( 'Add a list of needed documents or URLs. This field supports HTML.', 'bzw-theme' ),
				'editor_args'    => array(
					'textarea_name' => $settings_metabox_key.'[extension]',
					'textarea_rows' => 3,
				),
			),		
		);

		$fields = array_merge(array_slice($fields, 0, 2, true), $resources, array_slice($fields, 1, count($fields)-1, true));
	}


    return $fields;
}


/**
 * Add custom meta boxes for lesson filtering
 */
add_action('add_meta_boxes', 'bzw_add_lesson_filter_meta_boxes');

function bzw_add_lesson_filter_meta_boxes() {
    add_meta_box(
        'bzw_lesson_filters',
        __('Lesson Filters', 'bzw-theme'),
        'bzw_render_lesson_filter_meta_box',
        'sfwd-lessons',
        'side',
        'default'
    );
}

/**
 * Render the lesson filter meta box
 */
function bzw_render_lesson_filter_meta_box($post) {
    // Add nonce for security
    wp_nonce_field('bzw_lesson_filters_nonce', 'bzw_lesson_filters_nonce_field');
    
    // Get current values
    $library_topics = get_post_meta($post->ID, '_bzw_library_topic', true);
    $content_types = get_post_meta($post->ID, '_bzw_content_type', true);
    
    // Ensure arrays
    $library_topics = is_array($library_topics) ? $library_topics : array();
    $content_types = is_array($content_types) ? $content_types : array();
    
    // Define options
    $topic_options = array(
        'marketing' => __('Marketing', 'bzw-theme'),
        'sel' => __('SEL', 'bzw-theme'),
        'finance' => __('Finance', 'bzw-theme'),
        'am_building' => __('Team Building', 'bzw-theme')
    );
    
    $content_type_options = array(
        'video' => __('Video', 'bzw-theme'),
        'article' => __('Article', 'bzw-theme'),
        'exercise' => __('Exercise', 'bzw-theme')
    );
    ?>
    
    <div class="bzw-lesson-filters">
        <style>
            .bzw-lesson-filters label {
                display: block;
                margin-bottom: 5px;
                font-weight: 600;
            }
            .bzw-lesson-filters .checkbox-group {
                margin-bottom: 20px;
            }
            .bzw-lesson-filters .checkbox-item {
                margin-bottom: 8px;
            }
            .bzw-lesson-filters .checkbox-item input[type="checkbox"] {
                margin-right: 8px;
            }
        </style>
        
        <!-- Library Topic -->
        <div class="checkbox-group">
            <label><?php _e('Library Topic', 'bzw-theme'); ?>:</label>
            <?php foreach ($topic_options as $value => $label): ?>
                <div class="checkbox-item">
                    <label>
                        <input 
                            type="checkbox" 
                            name="bzw_library_topic[]" 
                            value="<?php echo esc_attr($value); ?>"
                            <?php checked(in_array($value, $library_topics)); ?>
                        />
                        <?php echo esc_html($label); ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Content Type -->
        <div class="checkbox-group">
            <label><?php _e('Content Type', 'bzw-theme'); ?>:</label>
            <?php foreach ($content_type_options as $value => $label): ?>
                <div class="checkbox-item">
                    <label>
                        <input 
                            type="checkbox" 
                            name="bzw_content_type[]" 
                            value="<?php echo esc_attr($value); ?>"
                            <?php checked(in_array($value, $content_types)); ?>
                        />
                        <?php echo esc_html($label); ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <?php
}

/**
 * Save the lesson filter meta box data
 */
add_action('save_post_sfwd-lessons', 'bzw_save_lesson_filter_meta_box');

function bzw_save_lesson_filter_meta_box($post_id) {
    // Check nonce
    if (!isset($_POST['bzw_lesson_filters_nonce_field']) || 
        !wp_verify_nonce($_POST['bzw_lesson_filters_nonce_field'], 'bzw_lesson_filters_nonce')) {
        return;
    }
    
    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Save Library Topic
    if (isset($_POST['bzw_library_topic']) && is_array($_POST['bzw_library_topic'])) {
        $library_topics = array_map('sanitize_text_field', $_POST['bzw_library_topic']);
        update_post_meta($post_id, '_bzw_library_topic', $library_topics);
    } else {
        delete_post_meta($post_id, '_bzw_library_topic');
    }
    
    // Save Content Type
    if (isset($_POST['bzw_content_type']) && is_array($_POST['bzw_content_type'])) {
        $content_types = array_map('sanitize_text_field', $_POST['bzw_content_type']);
        update_post_meta($post_id, '_bzw_content_type', $content_types);
    } else {
        delete_post_meta($post_id, '_bzw_content_type');
    }
}

