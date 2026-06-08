<?php
/**
 * Plugin Name: Orion Programs Manager
 * Plugin URI: https://orion.planetarium.ee
 * Description: Custom plugin to manage planetarium programs
 * Version: 1.0.0
 * Author: Andrea Tamm
 * Text Domain: orion-programs
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Register Custom Post Type
function orion_register_program_post_type() {
    $labels = array(
        'name' => __('Programs', 'orion-programs'),
        'singular_name' => __('Program', 'orion-programs'),
        'add_new' => __('Add New Program', 'orion-programs'),
        'add_new_item' => __('Add New Program', 'orion-programs'),
        'edit_item' => __('Edit Program', 'orion-programs'),
        'new_item' => __('New Program', 'orion-programs'),
        'view_item' => __('View Program', 'orion-programs'),
        'search_items' => __('Search Programs', 'orion-programs'),
        'not_found' => __('No programs found', 'orion-programs'),
    );
    
    $args = array(
        'labels' => $labels,
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => true,
        'query_var' => true,
        'rewrite' => array('slug' => 'program'),
        'capability_type' => 'post',
        'has_archive' => true,
        'hierarchical' => false,
        'menu_position' => 5,
        'menu_icon' => 'dashicons-star-filled',
        'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
        'show_in_rest' => true,
    );
    
    register_post_type('orion_program', $args);
}
add_action('init', 'orion_register_program_post_type');

// Add Meta Boxes
function orion_add_program_meta_boxes() {
    add_meta_box(
        'orion_program_details',
        __('Program Details', 'orion-programs'),
        'orion_program_details_callback',
        'orion_program',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'orion_add_program_meta_boxes');

// Meta Box Callback
function orion_program_details_callback($post) {
    wp_nonce_field('orion_program_details', 'orion_program_nonce');
    
    $program_date = get_post_meta($post->ID, '_program_date', true);
    $program_time = get_post_meta($post->ID, '_program_time', true);
    $program_duration = get_post_meta($post->ID, '_program_duration', true);
    $program_age_limit = get_post_meta($post->ID, '_program_age_limit', true);
    $program_price = get_post_meta($post->ID, '_program_price', true);
    ?>
    <style>
        .orion-meta-box label {
            display: inline-block;
            width: 150px;
            font-weight: bold;
        }
        .orion-meta-box input {
            width: 200px;
            padding: 5px;
        }
        .orion-meta-box p {
            margin-bottom: 15px;
        }
    </style>
    <div class="orion-meta-box">
        <p>
            <label for="program_date">Program Date:</label>
            <input type="date" id="program_date" name="program_date" value="<?php echo esc_attr($program_date); ?>" required>
        </p>
        <p>
            <label for="program_time">Program Time:</label>
            <input type="time" id="program_time" name="program_time" value="<?php echo esc_attr($program_time); ?>" required>
        </p>
        <p>
            <label for="program_duration">Duration (minutes):</label>
            <input type="number" id="program_duration" name="program_duration" value="<?php echo esc_attr($program_duration); ?>" min="15" max="180" required>
        </p>
        <p>
            <label for="program_age_limit">Age Limit:</label>
            <input type="number" id="program_age_limit" name="program_age_limit" value="<?php echo esc_attr($program_age_limit); ?>" min="0" max="99" required>
            <small>(0 = all ages)</small>
        </p>
        <p>
            <label for="program_price">Price (€):</label>
            <input type="number" step="0.01" id="program_price" name="program_price" value="<?php echo esc_attr($program_price); ?>" min="0" required>
        </p>
    </div>
    <?php
}

// Save Meta Box Data
function orion_save_program_meta($post_id) {
    if (!isset($_POST['orion_program_nonce']) || 
        !wp_verify_nonce($_POST['orion_program_nonce'], 'orion_program_details')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    $fields = array('program_date', 'program_time', 'program_duration', 'program_age_limit', 'program_price');
    
    foreach ($fields as $field) {
        if (isset($_POST[$field])) {
            $value = sanitize_text_field($_POST[$field]);
            
            if ($field === 'program_duration') {
                $value = intval($value);
                if ($value < 15 || $value > 180) $value = 30;
            }
            
            if ($field === 'program_age_limit') {
                $value = intval($value);
                if ($value < 0 || $value > 99) $value = 0;
            }
            
            if ($field === 'program_price') {
                $value = floatval($value);
                if ($value < 0) $value = 0;
            }
            
            update_post_meta($post_id, '_' . $field, $value);
        }
    }
}
add_action('save_post_orion_program', 'orion_save_program_meta');
?>