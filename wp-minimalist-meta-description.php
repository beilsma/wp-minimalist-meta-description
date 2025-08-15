<?php
/*
Plugin Name: Minimalist Meta Description
Description: Lets you add a meta description to any post or page, including custom post types. The description is used for search engines if provided.
Version: 1.0
Author: Ronald Beilsma, Beilsma OÜ
Author URI: https://beilsma.eu
License: GPL-2.0-or-later
Text Domain: wp-minimalist-meta-description
*/

// Load plugin text domain for translations
function wpmmd_load_textdomain() {
    load_plugin_textdomain('wp-minimalist-meta-description', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'wpmmd_load_textdomain');

// Add meta box for meta description
function wpmmd_add_meta_box()
{
    $post_types = apply_filters('wpmmd_supported_post_types', ['post', 'page']);
    foreach ($post_types as $post_type) {
        add_meta_box(
            'meta_description_box',
            __('Search Engine Description', 'wp-minimalist-meta-description'),
            'wpmmd_meta_box_callback',
            $post_type,
            'normal',
            'default'
        );
    }
}

add_action('add_meta_boxes', 'wpmmd_add_meta_box');

// Meta box display callback
function wpmmd_meta_box_callback($post)
{
    $value = get_post_meta($post->ID, '_meta_description', true);
    wp_nonce_field('wpmmd_meta_box', 'wpmmd_meta_box_nonce');
    echo '<label for="meta_description_field">'.esc_html__('Description for search engines:',
            'wp-minimalist-meta-description').'</label>';
    echo '<textarea id="meta_description_field" name="meta_description_field" rows="3" maxlength="160" style="width:100%;margin-top:4px;" aria-label="'.esc_attr__('Description for search engines',
            'wp-minimalist-meta-description').'">'.esc_textarea($value).'</textarea>';
    $current_length = strlen($value);
    echo '<div style="margin:4px 0 0 0;font-size:smaller;color:#666;">
        <span id="meta_description_counter">'.$current_length.'/160</span>
    </div>';
    echo '<script>(function(){
        const textarea = document.getElementById("meta_description_field");
        const counter = document.getElementById("meta_description_counter");
        function updateCounter(){
            counter.textContent = textarea.value.length + "/160";
        }
        textarea.addEventListener("input", updateCounter);
        updateCounter();
    })();</script>';
}

// Save meta description when post is saved
function wpmmd_save_meta_box($post_id)
{
    // Check if our nonce is set
    if ( ! isset($_POST['wpmmd_meta_box_nonce'])) {
        return;
    }
    // Verify that the nonce is valid
    if ( ! wp_verify_nonce($_POST['wpmmd_meta_box_nonce'], 'wpmmd_meta_box')) {
        return;
    }
    // Autosave, do nothing
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    // Check user permissions
    if ( ! current_user_can('edit_post', $post_id)) {
        return;
    }
    // Check if field is set
    if ( ! isset($_POST['meta_description_field'])) {
        return;
    }
    $desc = sanitize_textarea_field($_POST['meta_description_field']);
    if ($desc) {
        update_post_meta($post_id, '_meta_description', $desc);
    } else {
        delete_post_meta($post_id, '_meta_description');
    }
}

add_action('save_post', 'wpmmd_save_meta_box');

// Output the meta tag in the <head> if a description exists
function wpmmd_output_meta_tag()
{
    if (is_singular(apply_filters('wpmmd_supported_post_types', ['post', 'page']))) {
        global $post;
        $desc = get_post_meta($post->ID, '_meta_description', true);
        if ($desc) {
            echo '<meta name="description" content="'.esc_attr($desc).'">\n';
        }
    }
}

add_action('wp_head', 'wpmmd_output_meta_tag');
