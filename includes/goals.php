<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * =========================================================================
 * Goals CPT
 * 
 * =========================================================================
 */

function mcf_register_goal_cpt() {
    $labels = array(
        'name'               => 'Goals',
        'singular_name'      => 'Goal',
        'menu_name'          => 'Goals',
        'add_new'            => 'Add Goal',
        'add_new_item'       => 'Add New Goal',
        'edit_item'          => 'Edit Goal',
        'new_item'           => 'New Goal',
        'view_item'          => 'View Goal',
        'search_items'       => 'Search Goals',
        'not_found'          => 'No goals found',
        'not_found_in_trash' => 'No goals found in Trash',
    );

    register_post_type('mcf_goal', array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-forms',
        'supports'           => array(
            'title'
        ),
        'show_in_rest'       => true,
        'has_archive'        => false,
        'rewrite'            => false,
    ));
}
add_action('init', 'mcf_register_goal_cpt');



