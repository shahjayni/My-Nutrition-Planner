<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * =========================================================================
 * Ingredients CPT
 * 
 * =========================================================================
 */

function mcf_register_ingredient_cpt() {
    $labels = array(
        'name'               => 'Ingredients',
        'singular_name'      => 'Ingredient',
        'menu_name'          => 'Ingredients',
        'add_new'            => 'Add Ingredient',
        'add_new_item'       => 'Add New Ingredient',
        'edit_item'          => 'Edit Ingredient',
        'new_item'           => 'New Ingredient',
        'view_item'          => 'View Ingredient',
        'search_items'       => 'Search Ingredients',
        'not_found'          => 'No ingredients found',
        'not_found_in_trash' => 'No ingredients found in Trash',
    );

    register_post_type('mcf_ingredient', array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-carrot',
        'supports'           => array(
            'title'
        ),
        'show_in_rest'       => true,
        'has_archive'        => false,
        'rewrite'            => false,
    ));
}
add_action('init', 'mcf_register_ingredient_cpt');

/* Ingredient META BOX */
function mcf_ingredient_meta_box() {
    add_meta_box(
        'mcf_ingredient_nutrition',
        'Nutrition Per 100g',
        'mcf_np_render_ingredient_metabox',
        'mcf_ingredient',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'mcf_ingredient_meta_box');

/* INGREDIENT METABOX */
function mcf_np_render_ingredient_metabox($post) {
    wp_nonce_field(
        'mcf_np_save_ingredient',
        'mcf_np_ingredient_nonce'
    );

    /* Existing values */
    $category = get_post_meta(
        $post->ID,
        '_mcf_ing_category',
        true
    );
    $calories = get_post_meta(
        $post->ID,
        '_mcf_ing_calories',
        true
    );
    $protein = get_post_meta(
        $post->ID,
        '_mcf_ing_protein',
        true
    );
    $carbs = get_post_meta(
        $post->ID,
        '_mcf_ing_carbs',
        true
    );
    $fats = get_post_meta(
        $post->ID,
        '_mcf_ing_fats',
        true
    );
    $source = get_post_meta(
        $post->ID,
        '_mcf_ing_source',
        true
    );
    ?>

    <p class="mcf-np-help-text">
        Enter the ingredient information and nutrition values.
        Nutrition values should normally be entered based on the
        base quantity specified below.
    </p>
    <table class="form-table mcf-np-form-table">
        <tbody>
            <!-- Category -->
            <tr>
                <th><label for="mcf_ing_category">Category</label></th>
                <td>
                    <select id="mcf_ing_category" name="mcf_ing_category">
                        <option value="">Select category</option>
                        <?php foreach (mcf_np_categories() as $option) : ?>
                            <option value="<?php echo esc_attr($option); ?>" <?php selected($category, $option); ?>>
                                <?php echo esc_html($option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <!-- Calories -->
            <tr>
                <th><label for="mcf_ing_calories">Calories per 100g</label></th>
                <td>
                    <input type="number" step="0.01" min="0" id="mcf_ing_calories" name="mcf_ing_calories" value="<?php echo esc_attr($calories); ?>" placeholder="0" />
                    <p class="description">Calories for the base quantity.</p>
                </td>
            </tr>
            <!-- Protein -->
            <tr>
                <th><label for="mcf_ing_protein">Protein per 100g</label></th>
                <td>
                    <input type="number" step="0.01" min="0" id="mcf_ing_protein" name="mcf_ing_protein" value="<?php echo esc_attr($protein); ?>" placeholder="0" />
                    <p class="description">Protein in grams for the base quantity.</p>
                </td>
            </tr>
            <!-- Carbs -->
            <tr>
                <th><label for="mcf_ing_carbs">Carbs per 100g</label></th>
                <td>
                    <input type="number" step="0.01" min="0" id="mcf_ing_carbs" name="mcf_ing_carbs" value="<?php echo esc_attr($carbs); ?>" placeholder="0" />
                    <p class="description">Carbohydrates in grams for the base quantity.</p>
                </td>
            </tr>
            <!-- Fats -->
            <tr>
                <th><label for="mcf_ing_fats">Fats per 100g</label></th>
                <td>
                    <input type="number" step="0.01" min="0" id="mcf_ing_fats" name="mcf_ing_fats" value="<?php echo esc_attr($fats); ?>" placeholder="0" />
                    <p class="description">Fat in grams for the base quantity.</p>
                </td>
            </tr>
            <!-- Source / Note -->
            <tr>
                <th><label for="mcf_ing_source">Source or Note</label></th>
                <td>
                    <input type="text" class="widefat" id="mcf_ing_source" name="mcf_ing_source" value="<?php echo esc_attr($source); ?>" placeholder="Food label, FSANZ, USDA, supplier data..." />
                </td>
            </tr>
        </tbody>
    </table>
    <?php
}

/* INGREDIENT SELECT */
function mcf_np_render_ingredient_select($name, $selected) {
    $ingredients = mcf_np_get_ingredient_posts();
    ob_start();
    ?>

    <select name="<?php echo esc_attr($name); ?>">
        <option value="">Select ingredient</option>
        <?php foreach ($ingredients as $ingredient) : ?>
            <option value="<?php echo esc_attr($ingredient->ID); ?>" <?php selected((int) $selected, $ingredient->ID); ?>>
                <?php echo esc_html(get_the_title($ingredient)); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
    return ob_get_clean();
}

/* INGREDIENT SAVE */
function mcf_np_save_ingredient($post_id) {

    /* Security checks. */
    if (!isset($_POST['mcf_np_ingredient_nonce']) || !wp_verify_nonce( sanitize_text_field( wp_unslash($_POST['mcf_np_ingredient_nonce']) ), 'mcf_np_save_ingredient' )) {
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

    /* Numeric fields */
    $numeric_fields = array(
        '_mcf_ing_calories' => 'mcf_ing_calories',
        '_mcf_ing_protein' => 'mcf_ing_protein',
        '_mcf_ing_carbs' => 'mcf_ing_carbs',
        '_mcf_ing_fats' => 'mcf_ing_fats',
    );

    foreach ($numeric_fields as $meta_key => $post_key) {
        $value = isset($_POST[$post_key]) ? mcf_np_number(wp_unslash($_POST[$post_key])) : 0;

        if ($value < 0) {
            $value = 0;
        }

        update_post_meta(
            $post_id,
            $meta_key,
            $value
        );
    }

    /* Category */
    $categories = mcf_np_categories();
    $category = isset($_POST['mcf_ing_category']) ? sanitize_text_field(wp_unslash($_POST['mcf_ing_category'])) : '';

    if (!in_array($category, $categories, true)) {
        $category = '';
    }
    update_post_meta(
        $post_id,
        '_mcf_ing_category',
        $category
    );

    $source = isset($_POST['mcf_ing_source']) ? sanitize_text_field(wp_unslash($_POST['mcf_ing_source'])) : '';
    update_post_meta(
        $post_id,
        '_mcf_ing_source',
        $source
    );
}
add_action('save_post_mcf_ingredient', 'mcf_np_save_ingredient');


/**
 * -------------------------------------------------------------------------
 * INGREDIENT ADMIN COLUMNS
 * -------------------------------------------------------------------------
 */
function mcf_np_ingredient_columns($columns) {
    return array(
        'cb'              => isset($columns['cb']) ? $columns['cb'] : '<input type="checkbox" />',
        'title'           => 'Ingredient',
        'mcf_category'    => 'Category',
        'mcf_dietary'     => 'Dietary Preferences',
        'mcf_allergens'   => 'Allergens',
        'date'            => 'Date',
    );
}
add_filter('manage_mcf_ingredient_posts_columns', 'mcf_np_ingredient_columns');

/* Display ingredient column values. */
function mcf_np_ingredient_column_content($column, $post_id) {

    switch ($column) {
        /* Category */
        case 'mcf_category':
            $category = get_post_meta($post_id, '_mcf_ing_category', true);
            echo !empty($category) ? esc_html($category) : '—';
            break;

        /* Dietary Tags */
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
    }
}
add_action('manage_mcf_ingredient_posts_custom_column', 'mcf_np_ingredient_column_content', 10, 2);



