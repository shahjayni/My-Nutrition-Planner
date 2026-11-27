<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shared helpers.
 */
function mcf_np_categories() {
    return array('Protein', 'Carbs', 'Dairy', 'Fats', 'Fruit', 'Grains', 'Herbs/Spices', 'Legumes', 'Nuts/Seeds', 'Vegetable', 'Pantry', 'Extras', 'Other');
}

function mcf_np_number($value) {
    return is_numeric($value) ? (float) $value : 0;
}

function mcf_np_format_number($value, $decimals = 1) {
    $value = (float) $value;
    if (abs($value - round($value)) < 0.05) {
        return number_format_i18n(round($value));
    }
    return number_format_i18n($value, $decimals);
}

function mcf_np_format_calories($value) {
    return mcf_np_format_number($value, 0) . ' cal';
}

function mcf_np_format_grams($value) {
    return mcf_np_format_number($value, 1) . 'g';
}

function mcf_np_empty_totals() {
    return array(
        'calories' => 0,
        'protein' => 0,
        'carbs' => 0,
        'fats' => 0,
    );
}

function mcf_np_add_totals($base, $add, $multiplier = 1) {
    foreach (array('calories', 'protein', 'carbs', 'fats') as $key) {
        $base[$key] = mcf_np_number(isset($base[$key]) ? $base[$key] : 0) + (mcf_np_number(isset($add[$key]) ? $add[$key] : 0) * $multiplier);
    }
    return $base;
}

function mcf_np_get_goal_posts() {
    return get_posts(array(
        'post_type' => 'mcf_goal',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
}

function mcf_np_get_ingredient_posts() {
    return get_posts(array(
        'post_type' => 'mcf_ingredient',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
}

function mcf_np_get_meal_posts() {
    return get_posts(array(
        'post_type' => 'mcf_meal',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
}

function mcf_np_get_ingredient_nutrition($ingredient_id) {
    return array(
        'calories' => mcf_np_number(get_post_meta($ingredient_id, '_mcf_ing_calories', true)),
        'protein' => mcf_np_number(get_post_meta($ingredient_id, '_mcf_ing_protein', true)),
        'carbs' => mcf_np_number(get_post_meta($ingredient_id, '_mcf_ing_carbs', true)),
        'fats' => mcf_np_number(get_post_meta($ingredient_id, '_mcf_ing_fats', true)),
    );
}

function mcf_np_get_ingredient_category($ingredient_id) {
    $category = get_post_meta($ingredient_id, '_mcf_ing_category', true);
    return $category ? $category : 'Other';
}

function mcf_np_calculate_meal_totals($meal_id) {
    $rows = get_post_meta($meal_id, '_mcf_meal_ingredient_rows', true);
    $rows = is_array($rows) ? $rows : array();
    $totals = mcf_np_empty_totals();

    foreach ($rows as $row) {
        $ingredient_id = isset($row['ingredient_id']) ? absint($row['ingredient_id']) : 0;
        $amount = isset($row['amount']) ? mcf_np_number($row['amount']) : 0;

        if (!$ingredient_id || $amount <= 0) {
            continue;
        }

        $ingredient_totals = mcf_np_get_ingredient_nutrition($ingredient_id);
        $totals = mcf_np_add_totals($totals, $ingredient_totals, $amount / 100);
    }

    return $totals;
}

function mcf_np_calculate_plan_totals($plan_id) {
    $rows = get_post_meta($plan_id, '_mcf_plan_meals', true);
    $rows = is_array($rows) ? $rows : array();
    $weekly = mcf_np_empty_totals();

    foreach ($rows as $row) {
        $meal_id = isset($row['meal_id']) ? absint($row['meal_id']) : 0;
        $count = isset($row['count']) ? mcf_np_number($row['count']) : 0;

        if (!$meal_id || $count <= 0) {
            continue;
        }

        $meal_totals = get_post_meta($meal_id, '_mcf_meal_totals', true);
        if (!is_array($meal_totals)) {
            $meal_totals = mcf_np_calculate_meal_totals($meal_id);
        }
        $weekly = mcf_np_add_totals($weekly, $meal_totals, $count);
    }

    return array(
        'weekly' => $weekly,
        'daily' => array(
            'calories' => $weekly['calories'] / 7,
            'protein' => $weekly['protein'] / 7,
            'carbs' => $weekly['carbs'] / 7,
            'fats' => $weekly['fats'] / 7,
        ),
    );
}

function mcf_np_render_macro_cards($totals, $label = '') {
    ob_start();
    ?>
    <div class="mcf-macro-cards" aria-label="<?php echo esc_attr($label ? $label : 'Nutrition totals'); ?>">
        <div class="mcf-macro-card">
            <span>Calories</span>
            <strong><?php echo esc_html(mcf_np_format_calories(isset($totals['calories']) ? $totals['calories'] : 0)); ?></strong>
        </div>
        <div class="mcf-macro-card">
            <span>Protein</span>
            <strong><?php echo esc_html(mcf_np_format_grams(isset($totals['protein']) ? $totals['protein'] : 0)); ?></strong>
        </div>
        <div class="mcf-macro-card">
            <span>Carbs</span>
            <strong><?php echo esc_html(mcf_np_format_grams(isset($totals['carbs']) ? $totals['carbs'] : 0)); ?></strong>
        </div>
        <div class="mcf-macro-card">
            <span>Fats</span>
            <strong><?php echo esc_html(mcf_np_format_grams(isset($totals['fats']) ? $totals['fats'] : 0)); ?></strong>
        </div>
    </div>
    <?php
    return ob_get_clean();
}




