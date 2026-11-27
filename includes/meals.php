<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * =========================================================================
 * Meal CPT
 * 
 * =========================================================================
 */

function mcf_register_meal_cpt() {
    $labels = array(
        'name'               => 'Meals',
        'singular_name'      => 'Meal',
        'menu_name'          => 'Meals',
        'add_new'            => 'Add Meal',
        'add_new_item'       => 'Add New Meal',
        'edit_item'          => 'Edit Meal',
        'new_item'           => 'New Meal',
        'view_item'          => 'View Meal',
        'search_items'       => 'Search Meals',
        'not_found'          => 'No meals found',
        'not_found_in_trash' => 'No meals found in Trash',
    );

    register_post_type('mcf_meal', array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-food',
        'supports'           => array(
            'title',
            'editor',
            'thumbnail',
        ),
        'show_in_rest'       => true,
        'has_archive'        => false,
        'rewrite'            => false,
    ));
}
add_action('init', 'mcf_register_meal_cpt');

/* Use the classic WordPress editor for Meals only. */
/*add_filter('use_block_editor_for_post_type', function ($use_block_editor, $post_type) {
    if ($post_type === 'mcf_meal') {
        return false;
    }

    return $use_block_editor;
}, 10, 2);*/


/* MEAL META BOX */
/* Budget levels */
function mcf_np_budget_levels() {
    return array(
        'low'    => 'Low',
        'medium' => 'Medium',
        'high'   => 'High',
    );
}

/* Meal types */
function mcf_np_meal_types() {
    return array(
        'breakfast' => 'Breakfast',
        'lunch'     => 'Lunch',
        'dinner'    => 'Dinner',
        'snack'     => 'Snack',
    );
}

/* Meal prep times */
function mcf_np_prep_times() {
    return array(
        'under-10' => 'Under 10 minutes',
        '10-20'    => '10-20 minutes',
        '20-30'    => '20-30 minutes',
        '30-45'    => '30-45 minutes',
        '45-plus'  => '45+ minutes',
    );
}

/* Meal difficulty */
function mcf_np_difficulty_levels() {
    return array(
        'easy'   => 'Easy',
        'medium' => 'Medium',
        'hard'   => 'Hard',
    );
}

/** Validate a submitted choice against allowed options. */
function mcf_np_validate_choice($value, $allowed_options, $default = '') {
    if (!is_array($allowed_options)) {
        return $default;
    }

    $value = sanitize_text_field($value);
    if (array_key_exists($value, $allowed_options)) {
        return $value;
    }

    return $default;
}

function mcf_meal_meta_box() {
    add_meta_box(
        'mcf_meal_details',
        'Meal Details',
        'mcf_np_render_meal_details_metabox',
        'mcf_meal',
        'normal',
        'high'
    );
    add_meta_box(
        'mcf_meal_builder',
        'Meal Builder',
        'mcf_np_render_meal_builder_metabox',
        'mcf_meal',
        'normal',
        'high'
    );
    add_meta_box(
        'mcf_meal_totals',
        'Meal Nutrition Totals',
        'mcf_np_render_meal_totals_metabox',
        'mcf_meal',
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'mcf_meal_meta_box');

/* MEAL DETAILS */
function mcf_np_render_meal_details_metabox($post) {
    wp_nonce_field(
        'mcf_np_save_meal_details',
        'mcf_np_meal_details_nonce'
    );

    /*
     * Existing values.
     */
    $meal_type = get_post_meta(
        $post->ID,
        '_mcf_meal_type',
        true
    );
    
    $selected_goal_ids = get_post_meta(
        $post->ID,
        '_mcf_meal_goal_ids',
        true
    );
    $selected_goal_ids = is_array($selected_goal_ids) ? array_map('absint', $selected_goal_ids) : array();
    $mcf_goals = get_posts(array(
        'post_type'      => 'mcf_goal',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));

    $prep_time = get_post_meta(
        $post->ID,
        '_mcf_meal_prep_time',
        true
    );
    $difficulty = get_post_meta(
        $post->ID,
        '_mcf_meal_difficulty',
        true
    );
    $budget_level = get_post_meta(
        $post->ID,
        '_mcf_meal_budget_level',
        true
    );
    ?>

    <p class="mcf-np-help-text">
        Define the meal characteristics used when selecting meals
        for nutrition plan templates.
    </p>
    <table class="form-table mcf-np-form-table">
        <tbody>
            <!-- Meal Type -->
            <tr>
                <th><label for="mcf_meal_type">Meal Type</label></th>
                <td>
                    <select id="mcf_meal_type" name="mcf_meal_type">
                        <option value="">Select meal type</option>
                        <?php foreach (mcf_np_meal_types() as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($meal_type, $value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">
                        Choose whether this is breakfast, lunch,
                        dinner or a snack.
                    </p>
                </td>
            </tr>
            <!-- Goal Selection -->
            <tr>
                <th><label>Fitness Goals</label></th>
                <td>
                    <?php if (!empty($mcf_goals)) : ?>
                        <?php foreach ($mcf_goals as $goal) : ?>
                            <label style="display:block;margin-bottom:8px;">
                                <input type="checkbox" name="mcf_meal_goal_ids[]" value="<?php echo esc_attr($goal->ID); ?>" <?php checked( in_array((int) $goal->ID, $selected_goal_ids, true) ); ?> />
                                <?php echo esc_html($goal->post_title); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">
                            Select all fitness goals for which this meal
                            is suitable. Goals are loaded from your existing
                            Goals database.
                        </p>
                    <?php else : ?>
                        <p class="description">
                            No goals found. Please add goals under the
                            Goals menu first.
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            <!-- Prep Time -->
            <tr>
                <th><label for="mcf_meal_prep_time">Prep Time</label></th>
                <td>
                    <select id="mcf_meal_prep_time" name="mcf_meal_prep_time">
                        <option value="">Select prep time</option>
                        <?php foreach (mcf_np_prep_times() as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($prep_time,$value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <!-- Difficulty -->
            <tr>
                <th><label for="mcf_meal_difficulty">Difficulty</label></th>
                <td>
                    <select id="mcf_meal_difficulty" name="mcf_meal_difficulty">
                        <option value="">Select difficulty</option>
                        <?php foreach (mcf_np_difficulty_levels() as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($difficulty, $value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <!-- Budget -->
            <tr>
                <th><label for="mcf_meal_budget_level">Budget Level</label></th>
                <td>
                    <select id="mcf_meal_budget_level" name="mcf_meal_budget_level">
                        <option value="">Select budget level</option>
                        <?php foreach (mcf_np_budget_levels() as $value => $label) : ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($budget_level, $value); ?>>
                                <?php echo esc_html($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        </tbody>
    </table>
    <?php
}

/* MEAL BUILDER */
function mcf_np_render_meal_builder_metabox($post) {
    wp_nonce_field(
        'mcf_np_save_meal',
        'mcf_np_meal_nonce'
    );

    $rows = get_post_meta(
        $post->ID,
        '_mcf_meal_ingredient_rows',
        true
    );

    $rows = is_array($rows)
        ? $rows
        : array();

    $ingredients = mcf_np_get_ingredient_posts();
    ?>

    <p class="mcf-np-help-text">
        Build the meal from your Ingredient Database.
        Amounts are entered as grams or ml, then nutrition totals
        are calculated from each ingredient's per-100g values.
    </p>

    <?php if (empty($ingredients)) : ?>
        <div class="notice notice-warning inline">
            <p>
                Add ingredients first under
                <strong>Ingredients</strong>,
                then return here to build the meal.
            </p>
        </div>
    <?php endif; ?>

    <table class="widefat striped mcf-np-table" id="mcf-meal-ingredients-table">
        <thead>
            <tr>
                <th>Ingredient</th>
                <th>Amount used (g/ml)</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $index => $row) : ?>
                <tr>
                    <td>
                        <?php
                        echo mcf_np_render_ingredient_select(
                            'mcf_meal_ingredients[' . esc_attr($index) . '][ingredient_id]',
                            isset($row['ingredient_id']) ? absint($row['ingredient_id']) : 0
                        );
                        ?>
                    </td>
                    <td>
                        <input type="number" step="1" min="0" name="mcf_meal_ingredients[<?php echo esc_attr($index); ?>][amount]" value="<?php echo esc_attr(isset($row['amount']) ? $row['amount'] : ''); ?>" placeholder="150" />
                    </td>
                    <td>
                        <button type="button" class="button-link-delete mcf-remove-row">Remove</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <button type="button" class="button mcf-add-row" data-target="mcf-meal-ingredients-table" data-template="mcf-meal-row-template">Add ingredient</button>

    <template id="mcf-meal-row-template">
        <tr>
            <td><?php echo mcf_np_render_ingredient_select('mcf_meal_ingredients[__INDEX__][ingredient_id]', 0); ?></td>
            <td>
                <input type="number" step="1" min="0" name="mcf_meal_ingredients[__INDEX__][amount]" value="" placeholder="150" />
            </td>
            <td>
                <button type="button" class="button-link-delete mcf-remove-row">Remove</button>
            </td>
        </tr>
    </template>
    <?php
}

/* MEAL TOTALS */
function mcf_np_render_meal_totals_metabox($post) {
    $totals = get_post_meta(
        $post->ID,
        '_mcf_meal_totals',
        true
    );

    if (!is_array($totals)) {
        $totals = mcf_np_calculate_meal_totals($post->ID);
    }

    echo '<p class="mcf-np-help-text">Updates when you save the meal.</p>';
    echo mcf_np_render_macro_cards($totals, 'Meal nutrition totals');
}

/* Register taxonomies for MCF Meals */

/* Register the shared Dietary Preferences taxonomy. */
function mcf_np_register_dietary_taxonomy() {

    register_taxonomy(
        'mcf_dietary',
        array('mcf_meal', 'mcf_ingredient'),
        array(
            'labels' => array(
                'name'          => 'Dietary Preferences',
                'singular_name' => 'Dietary Preference',
                'menu_name'     => 'Dietary Preferences',
                'add_new_item'  => 'Add New Dietary Preference',
                'edit_item'     => 'Edit Dietary Preference',
                'search_items'  => 'Search Dietary Preferences',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'query_var'         => true,
            'rewrite'           => false,
            'hierarchical' => true,
            'meta_box_cb'  => 'post_categories_meta_box',
        )
    );
}
add_action('init', 'mcf_np_register_dietary_taxonomy', 25);

/* Register the shared Dietary Preferences taxonomy. */
function mcf_np_register_allergen_taxonomy() {

    register_taxonomy(
        'mcf_meal_allergen',
        array('mcf_meal', 'mcf_ingredient'),
        array(
            'labels' => array(
                'name'          => 'Meal Allergens',
                'singular_name' => 'Meal Allergens',
                'menu_name'     => 'Meal Allergens',
                'add_new_item'  => 'Add New Meal Allergen',
                'edit_item'     => 'Edit Meal Allergen',
                'search_items'  => 'Search Meal Allergens',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'query_var'         => true,
            'rewrite'           => false,
            'hierarchical' => true,
            'meta_box_cb'  => 'post_categories_meta_box',
        )
    );
}
add_action('init', 'mcf_np_register_allergen_taxonomy', 25);

function mcf_np_register_meal_taxonomies() {
    $taxonomies = array(
        'mcf_meal_cuisine' => array(
            'name'        => 'Cuisines',
            'singular'    => 'Cuisine',
            'hierarchical'=> true,
            'meta_box'    => true,
        ),
        'mcf_meal_tag' => array(
            'name'        => 'Meal Tags',
            'singular'    => 'Meal Tag',
            'hierarchical'=> false,
            'meta_box'    => true,
        ),
    );

    foreach ($taxonomies as $taxonomy => $config) {
        $labels = array(
            'name'              => $config['name'],
            'singular_name'     => $config['singular'],
            'search_items'      => 'Search ' . $config['name'],
            'all_items'         => 'All ' . $config['name'],
            'edit_item'         => 'Edit ' . $config['singular'],
            'update_item'       => 'Update ' . $config['singular'],
            'add_new_item'      => 'Add New ' . $config['singular'],
            'new_item_name'     => 'New ' . $config['singular'],
            'menu_name'         => $config['name'],
        );

        register_taxonomy(
            $taxonomy,
            array('mcf_meal'),
            array(
                'labels'            => $labels,
                'public'            => false,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'hierarchical'      => $config['hierarchical'],
                'meta_box_cb'       => $config['meta_box']
                    ? null
                    : false,
                'query_var'         => true,
                'rewrite'           => false,
            )
        );
    }
}
add_action('init', 'mcf_np_register_meal_taxonomies', 20);

/* Add initial terms to meal taxonomies */
function mcf_np_seed_meal_taxonomy_terms() {
    $term_groups = array(
        'mcf_dietary' => array(
            'vegetarian'   => 'Vegetarian',
            'vegan'        => 'Vegan',
            'pescatarian'  => 'Pescatarian',
            'high-protein' => 'High Protein',
            'low-carb'     => 'Low Carb',
            'balanced'     => 'Balanced',
            'gluten-free'  => 'Gluten Free',
            'dairy-free'   => 'Dairy Free',
            'high-fiber'   => 'High Fiber',
        ),
        
        'mcf_meal_allergen' => array(
            'dairy'     => 'Dairy',
            'eggs'      => 'Eggs',
            'gluten'    => 'Gluten',
            'peanuts'   => 'Peanuts',
            'tree-nuts' => 'Tree Nuts',
            'soy'       => 'Soy',
            'fish'      => 'Fish',
            'shellfish' => 'Shellfish',
            'sesame'    => 'Sesame',
        ),
        
        'mcf_meal_cuisine' => array(
            'indian'        => 'Indian',
            'italian'       => 'Italian',
            'mediterranean' => 'Mediterranean',
            'mexican'       => 'Mexican',
            'asian'         => 'Asian',
            'american'      => 'American',
            'middle-eastern'=> 'Middle Eastern',
        ),

        'mcf_meal_tag' => array(
            'high-protein' => 'High Protein',
            'low-carb'     => 'Low Carb',
            'high-fiber'   => 'High Fiber',
            'dairy-free'   => 'Dairy Free',
            'gluten-free'  => 'Gluten Free',
            'quick-prep'   => 'Quick Preparation',
        ),
    );

    foreach ($term_groups as $taxonomy => $terms) {

        foreach ($terms as $slug => $name) {

            if (!term_exists($slug, $taxonomy)) {
                wp_insert_term(
                    $name,
                    $taxonomy,
                    array('slug' => $slug)
                );
            }
        }
    }
}
add_action('init', 'mcf_np_seed_meal_taxonomy_terms', 30);

/**
 * Use checkbox-based taxonomy metaboxes.
 */
add_filter('wp_terms_checklist_args', 'mcf_np_taxonomy_checklist_args', 10, 2);
function mcf_np_taxonomy_checklist_args($args, $post_id) {
    if (empty($args['taxonomy'])) {
        return $args;
    }

    $supported_taxonomies = array(
        'mcf_dietary',
        'mcf_meal_allergen',
    );

    if (in_array($args['taxonomy'], $supported_taxonomies, true)) {
        $args['checked_ontop'] = false;
    }

    return $args;
}

/* MEAL SELECT */
function mcf_np_render_meal_select($name, $selected) {
    $meals = mcf_np_get_meal_posts();
    ob_start();
    ?>
    <select name="<?php echo esc_attr($name); ?>">
        <option value="">Select meal</option>
        <?php foreach ($meals as $meal) : ?>
            <option value="<?php echo esc_attr($meal->ID); ?>" <?php selected((int) $selected, $meal->ID); ?>>
                <?php echo esc_html(get_the_title($meal)); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
    return ob_get_clean();
}

/* MEAL DETAILS SAVE */
function mcf_np_save_meal_details($post_id) {

    if (!isset($_POST['mcf_np_meal_details_nonce']) || !wp_verify_nonce( sanitize_text_field(wp_unslash($_POST['mcf_np_meal_details_nonce'])), 'mcf_np_save_meal_details' )) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    /* Meal Type */
    $meal_types = mcf_np_meal_types();
    $meal_type = isset($_POST['mcf_meal_type']) ? sanitize_text_field(wp_unslash($_POST['mcf_meal_type'])) : '';
    $meal_type = mcf_np_validate_choice($meal_type, $meal_types, '');

    update_post_meta(
        $post_id,
        '_mcf_meal_type',
        $meal_type
    );

    /* Prep Time */
    $prep_times = mcf_np_prep_times();
    $prep_time = isset($_POST['mcf_meal_prep_time']) ? sanitize_text_field(wp_unslash($_POST['mcf_meal_prep_time'])) : '';
    $prep_time = mcf_np_validate_choice($prep_time, $prep_times, '');

    update_post_meta(
        $post_id,
        '_mcf_meal_prep_time',
        $prep_time
    );

    /* Difficulty */
    $difficulty_levels = mcf_np_difficulty_levels();
    $difficulty = isset($_POST['mcf_meal_difficulty']) ? sanitize_text_field(wp_unslash($_POST['mcf_meal_difficulty'])) : '';
    $difficulty = mcf_np_validate_choice($difficulty, $difficulty_levels, '');

    update_post_meta(
        $post_id,
        '_mcf_meal_difficulty',
        $difficulty
    );

    /* Budget */
    $budget_levels = mcf_np_budget_levels();
    $budget_level = isset($_POST['mcf_meal_budget_level']) ? sanitize_text_field(wp_unslash($_POST['mcf_meal_budget_level'])) : '';
    $budget_level = mcf_np_validate_choice($budget_level, $budget_levels, '');

    update_post_meta(
        $post_id,
        '_mcf_meal_budget_level',
        $budget_level
    );
    
    
    /* Fitness Goals */
    $submitted_goal_ids = (isset($_POST['mcf_meal_goal_ids']) && is_array($_POST['mcf_meal_goal_ids'])) ? wp_unslash($_POST['mcf_meal_goal_ids']) : array();
    $valid_goal_ids = array();
    
    foreach ($submitted_goal_ids as $goal_id) {
        $goal_id = absint($goal_id);
        if ($goal_id > 0 && get_post_type($goal_id) === 'mcf_goal' && get_post_status($goal_id) === 'publish') {
            $valid_goal_ids[] = $goal_id;
        }
    }
    
    $valid_goal_ids = array_values(
        array_unique($valid_goal_ids)
    );
    
    update_post_meta(
        $post_id,
        '_mcf_meal_goal_ids',
        $valid_goal_ids
    );

}
add_action('save_post_mcf_meal', 'mcf_np_save_meal_details');

/* MEAL BUILDER SAVE */
function mcf_np_save_meal($post_id) {

    if (!isset($_POST['mcf_np_meal_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mcf_np_meal_nonce'])), 'mcf_np_save_meal')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (wp_is_post_revision($post_id)) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $clean_rows = array();
    $rows = (isset($_POST['mcf_meal_ingredients']) && is_array($_POST['mcf_meal_ingredients'])) ? wp_unslash($_POST['mcf_meal_ingredients']) : array();

    foreach ($rows as $row) {
        $ingredient_id = isset($row['ingredient_id']) ? absint($row['ingredient_id']) : 0;
        $amount = isset($row['amount']) ? mcf_np_number($row['amount']) : 0;

        if ($ingredient_id && $amount > 0) {
            $clean_rows[] = array(
                'ingredient_id' => $ingredient_id,
                'amount'        => $amount,
            );
        }
    }

    update_post_meta(
        $post_id,
        '_mcf_meal_ingredient_rows',
        $clean_rows
    );

    /*
     * Recalculate nutrition automatically.
     */
    update_post_meta(
        $post_id,
        '_mcf_meal_totals',
        mcf_np_calculate_meal_totals(
            $post_id
        )
    );
}
add_action('save_post_mcf_meal', 'mcf_np_save_meal');

/**
 * -------------------------------------------------------------------------
 * MEAL ADMIN COLUMNS
 * -------------------------------------------------------------------------
 */
function mcf_np_meal_columns($columns) {
    return array(
        'cb'          => isset($columns['cb']) ? $columns['cb'] : '<input type="checkbox" />',
        'title'       => 'Meal',
        'mcf_type'    => 'Meal Type',
        'mcf_dietary'     => 'Dietary Preferences',
        'mcf_allergens'   => 'Allergens',
        'mcf_calories'=> 'Calories',
        'date'        => 'Date',
    );
}
add_filter('manage_mcf_meal_posts_columns', 'mcf_np_meal_columns');

/* Display meal column values. */
function mcf_np_meal_column_content($column, $post_id) {

    switch ($column) {

        /* Meal Type */
        case 'mcf_type':
            $meal_type = get_post_meta($post_id, '_mcf_meal_type', true);
            $meal_types = mcf_np_meal_types();

            echo isset($meal_types[$meal_type]) ? esc_html($meal_types[$meal_type]) : '—';
            break;
            
        /* Dietary Preferences */
        case 'mcf_dietary':
            $terms = get_the_terms($post_id, 'mcf_dietary');
            if (is_wp_error($terms) || empty($terms)) {
                echo '—';
                break;
            }
        
            $labels = array();
            foreach ($terms as $term) {
                $labels[] = $term->name;
            }
            echo esc_html(implode(', ', $labels));
            break;

        /* Allergens */
        case 'mcf_allergens':
            $terms = get_the_terms($post_id, 'mcf_meal_allergen');
            if (is_wp_error($terms) || empty($terms)) {
                echo '—';
                break;
            }
        
            $labels = array();
            foreach ($terms as $term) {
                $labels[] = $term->name;
            }
            echo esc_html(implode(', ', $labels));
            break;
        
        /* Calories */
        case 'mcf_calories':
            $totals = get_post_meta($post_id, '_mcf_meal_totals', true);

            if (is_array($totals) && isset($totals['calories'])) {
                echo esc_html( number_format_i18n( round((float) $totals['calories']) ) );
            } else {
                echo '—';
            }
            break;
    }
}
add_action('manage_mcf_meal_posts_custom_column', 'mcf_np_meal_column_content', 10, 2);



