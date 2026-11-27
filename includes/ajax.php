<?php

if (!defined('ABSPATH')) {
    exit;
}


/*
mcf_questionnaire_preview()
mcf_calculate_macros()
mcf_match_plan()
*/

/**
 * =========================================================================
 * FIND NUTRITION PLAN FOR QUESTIONNAIRE
 * =========================================================================
 */
add_action('wp_ajax_mcf_find_nutrition_plan', 'mcf_find_nutrition_plan');
add_action('wp_ajax_nopriv_mcf_find_nutrition_plan', 'mcf_find_nutrition_plan');


/**
 * =========================================================================
 * NUTRITION PLAN GENERATOR - USING EXISTING MCF MEAL CPT
 * =========================================================================
 */

/**
 * Get taxonomy slugs assigned to a post.
 */
function mcf_np_get_post_term_slugs($post_id, $taxonomy) {

    $terms = wp_get_object_terms(
        $post_id,
        $taxonomy,
        array('fields' => 'slugs')
    );

    return is_wp_error($terms) ? array() : $terms;
}


/**
 * Get allergens from both the meal and its ingredients.
 *
 * This is important because your allergen taxonomy is also
 * registered against mcf_ingredient.
 */
function mcf_np_get_meal_allergens($meal_id) {

    $allergens = mcf_np_get_post_term_slugs(
        $meal_id,
        'mcf_meal_allergen'
    );

    $ingredient_rows = get_post_meta(
        $meal_id,
        '_mcf_meal_ingredient_rows',
        true
    );

    if (!is_array($ingredient_rows)) {
        $ingredient_rows = array();
    }

    foreach ($ingredient_rows as $row) {

        $ingredient_id = isset($row['ingredient_id'])
            ? absint($row['ingredient_id'])
            : 0;

        if (!$ingredient_id) {
            continue;
        }

        $ingredient_allergens = mcf_np_get_post_term_slugs(
            $ingredient_id,
            'mcf_meal_allergen'
        );

        $allergens = array_merge(
            $allergens,
            $ingredient_allergens
        );
    }

    return array_values(array_unique($allergens));
}


/**
 * Normalize meal nutrition totals.
 *
 * Your existing Meal CPT stores totals in _mcf_meal_totals.
 */
function mcf_np_normalize_meal_totals($meal_id) {

    $totals = get_post_meta(
        $meal_id,
        '_mcf_meal_totals',
        true
    );

    if (!is_array($totals)) {
        return false;
    }

    $calories = isset($totals['calories'])
        ? (float) $totals['calories']
        : 0;

    if ($calories <= 0) {
        return false;
    }

    return array(
        'calories' => $calories,
        'protein'  => isset($totals['protein'])
            ? (float) $totals['protein']
            : 0,
        'carbs'    => isset($totals['carbs'])
            ? (float) $totals['carbs']
            : 0,
        'fats'     => isset($totals['fats'])
            ? (float) $totals['fats']
            : 0,
    );
}


/**
 * Get a readable questionnaire answer.
 */
function mcf_np_get_answer_label($questionnaire, $key) {

    if (empty($questionnaire[$key])) {
        return '';
    }

    $answer = $questionnaire[$key];

    if (!empty($answer['label'])) {
        return sanitize_text_field(
            urldecode($answer['label'])
        );
    }

    if (isset($answer['value'])) {

        if (is_array($answer['value'])) {
            return implode(', ', $answer['value']);
        }

        return sanitize_text_field($answer['value']);
    }

    return '';
}


/**
 * Find eligible meals from the existing CPT.
 */
function mcf_np_get_eligible_meals($questionnaire) {

    $goal_id = isset($questionnaire['goal']['goalID'])
        ? absint($questionnaire['goal']['goalID'])
        : 0;

    $experience = isset($questionnaire['experience']['value'])
        ? sanitize_key($questionnaire['experience']['value'])
        : '';

    $dietary_value = isset($questionnaire['dietary_requirements']['value'])
        ? $questionnaire['dietary_requirements']['value']
        : array();

    $dietary_tags = is_array($dietary_value)
        ? array_map('sanitize_key', $dietary_value)
        : (empty($dietary_value) ? array() : array(sanitize_key($dietary_value)));

    $allergen_value = isset($questionnaire['allergy']['value'])
        ? $questionnaire['allergy']['value']
        : array();

    $allergens = is_array($allergen_value)
        ? array_map('sanitize_key', $allergen_value)
        : (empty($allergen_value) ? array() : array(sanitize_key($allergen_value)));

    $budget = isset($questionnaire['budget']['value'])
        ? sanitize_key($questionnaire['budget']['value'])
        : '';

    $cooking_time = isset($questionnaire['cooking_time']['value'])
        ? sanitize_key($questionnaire['cooking_time']['value'])
        : '';

    $meals = get_posts(array(
        'post_type'      => 'mcf_meal',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    ));

    $eligible_meals = array();

    foreach ($meals as $meal) {

        $meal_id = $meal->ID;

        /*
         * Fitness goal.
         *
         * Meals without selected goal IDs are treated as
         * general-purpose meals.
         */
        $meal_goal_ids = get_post_meta(
            $meal_id,
            '_mcf_meal_goal_ids',
            true
        );

        $meal_goal_ids = is_array($meal_goal_ids)
            ? array_map('absint', $meal_goal_ids)
            : array();

        if (
            $goal_id &&
            !empty($meal_goal_ids) &&
            !in_array($goal_id, $meal_goal_ids, true)
        ) {
            continue;
        }

        /*
         * Allergens.
         *
         * Exclude a meal if either the meal or any of its
         * ingredients contain a selected allergen.
         */
        $meal_allergens = mcf_np_get_meal_allergens($meal_id);

        if (!empty(array_intersect($allergens, $meal_allergens))) {
            continue;
        }

        /*
         * Dietary preferences.
         *
         * A selected dietary preference must be assigned
         * directly to the meal.
         */
        $meal_dietary = mcf_np_get_post_term_slugs(
            $meal_id,
            'mcf_dietary'
        );

        if (
            !empty($dietary_tags) &&
            !empty(array_diff($dietary_tags, $meal_dietary))
        ) {
            continue;
        }

        /*
         * Budget preference, if supplied.
         */
        if ($budget) {

            $meal_budget = get_post_meta(
                $meal_id,
                '_mcf_meal_budget_level',
                true
            );

            if (!empty($meal_budget) && $meal_budget !== $budget) {
                continue;
            }
        }

        /*
         * Cooking time preference, if supplied.
         */
        if ($cooking_time) {

            $meal_prep_time = get_post_meta(
                $meal_id,
                '_mcf_meal_prep_time',
                true
            );

            if (
                !empty($meal_prep_time) &&
                function_exists('mcf_np_cooking_time_matches_prep_time') &&
                !mcf_np_cooking_time_matches_prep_time(
                    $cooking_time,
                    $meal_prep_time
                )
            ) {
                continue;
            }
        }

        /*
         * Nutrition totals.
         */
        $totals = mcf_np_normalize_meal_totals($meal_id);

        if (!$totals) {
            continue;
        }

        /*
         * Meal type.
         */
        $meal_type = sanitize_key(
            get_post_meta($meal_id, '_mcf_meal_type', true)
        );

        if (!$meal_type) {
            continue;
        }

        /*
         * Store eligible meal.
         */
        $eligible_meals[$meal_type][] = array(
            'id'     => $meal_id,
            'title'  => get_the_title($meal_id),
            'type'   => $meal_type,
            'image'  => get_the_post_thumbnail_url($meal_id, 'medium') ?: '',
            'totals' => $totals,
        );
    }

    return $eligible_meals;
}


/**
 * Select the closest meal for a particular meal slot.
 *
 * Considers calories, protein, carbohydrates and fats.
 * Previously selected meals receive a repetition penalty.
 */
function mcf_np_select_meal(
    $candidates,
    $slot_targets,
    $usage_count
) {

    $best_meal = null;
    $best_score = PHP_FLOAT_MAX;

    foreach ($candidates as $meal) {

        $totals = $meal['totals'];

        $calorie_difference = abs(
            $totals['calories'] - $slot_targets['calories']
        ) / max(1, $slot_targets['calories']);

        $protein_difference = abs(
            $totals['protein'] - $slot_targets['protein']
        ) / max(1, $slot_targets['protein']);

        $carb_difference = abs(
            $totals['carbs'] - $slot_targets['carbs']
        ) / max(1, $slot_targets['carbs']);

        $fat_difference = abs(
            $totals['fats'] - $slot_targets['fats']
        ) / max(1, $slot_targets['fats']);

        $score =
            ($calorie_difference * 1.0) +
            ($protein_difference * 1.25) +
            ($carb_difference * 0.5) +
            ($fat_difference * 0.5);

        /*
         * Encourage meal variation across the 14-day cycle.
         */
        $times_used = isset($usage_count[$meal['id']])
            ? $usage_count[$meal['id']]
            : 0;

        $score += $times_used * 1.5;

        if ($score < $best_score) {
            $best_score = $score;
            $best_meal = $meal;
        }
    }

    return $best_meal;
}


/**
 * Generate the 14-day meal rotation.
 */
function mcf_np_generate_14_day_rotation(
    $eligible_meals,
    $targets
) {

    /*
     * Daily distribution:
     *
     * Breakfast = 25%
     * Lunch     = 30%
     * Dinner    = 30%
     * Snack     = 15%
     */
    $slots = array(
        'breakfast' => 0.25,
        'lunch'     => 0.30,
        'dinner'    => 0.30,
        'snack'     => 0.15,
    );

    $slot_labels = array(
        'breakfast' => 'Breakfast',
        'lunch'     => 'Lunch',
        'dinner'    => 'Dinner',
        'snack'     => 'Snack',
    );

    /*
     * Verify all four meal types have available meals.
     */
    foreach ($slots as $type => $percentage) {

        if (empty($eligible_meals[$type])) {

            return new WP_Error(
                'missing_meal_type',
                'We are still adding ' .
                $slot_labels[$type] .
                ' meals. Save your plan and we will email it within 24 hours'
            );
        }
    }

    $rotation = array();

    /*
     * Track how often each meal has been used in the cycle.
     */
    $usage_count = array();

    for ($day = 1; $day <= 14; $day++) {

        $day_meals = array();

        $day_totals = array(
            'calories' => 0,
            'protein'  => 0,
            'carbs'    => 0,
            'fats'     => 0,
        );

        foreach ($slots as $type => $percentage) {

            $slot_targets = array(
                'calories' => $targets['calories'] * $percentage,
                'protein'  => $targets['protein'] * $percentage,
                'carbs'    => $targets['carbs'] * $percentage,
                'fats'     => $targets['fats'] * $percentage,
            );

            $selected_meal = mcf_np_select_meal(
                $eligible_meals[$type],
                $slot_targets,
                $usage_count
            );

            if (!$selected_meal) {
                return new WP_Error(
                    'meal_selection_failed',
                    'Unable to generate the meal rotation.'
                );
            }

            $meal_id = $selected_meal['id'];

            $usage_count[$meal_id] = isset($usage_count[$meal_id])
                ? $usage_count[$meal_id] + 1
                : 1;

            $selected_meal['label'] = $slot_labels[$type];

            $day_meals[] = $selected_meal;

            foreach ($day_totals as $key => $value) {

                $day_totals[$key] += $selected_meal['totals'][$key];
            }
        }

        $rotation[] = array(
            'day'     => $day,
            'meals'   => $day_meals,
            'totals'  => array_map('round', $day_totals),
        );
    }

    return $rotation;
}


/**
 * Generate workout preview using the existing Exercise CPT.
 */
function mcf_np_get_workout_preview($questionnaire) {

    if (!post_type_exists('mcf_exercise')) {
        return array();
    }

    $experience = isset($questionnaire['experience']['value'])
        ? sanitize_key($questionnaire['experience']['value'])
        : '';

    $tax_query = array();

    if (
        $experience &&
        taxonomy_exists('mcf_exercise_difficulty')
    ) {
        $tax_query[] = array(
            'taxonomy' => 'mcf_exercise_difficulty',
            'field'    => 'slug',
            'terms'    => $experience,
        );
    }

    if (taxonomy_exists('mcf_exercise_equipment')) {
        $tax_query[] = array(
            'taxonomy' => 'mcf_exercise_equipment',
            'field'    => 'slug',
            'terms'    => array('bodyweight', 'dumbbell'),
            'operator' => 'IN',
        );
    }

    $args = array(
        'post_type'      => 'mcf_exercise',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'orderby'        => 'rand',
    );

    if (!empty($tax_query)) {
        $args['tax_query'] = $tax_query;
    }

    $posts = get_posts($args);

    $exercises = array();

    foreach ($posts as $post) {

        $exercises[] = array(
            'id'    => $post->ID,
            'title' => get_the_title($post->ID),
        );
    }

    return $exercises;
}


/**
 * =========================================================================
 * MAIN AJAX HANDLER
 * =========================================================================
 */

function mcf_find_nutrition_plan() {

    /*
     * Security.
     *
     * Add the nonce to your localized JavaScript as shown below.
     */
    if (!check_ajax_referer('mcf_nonce', 'nonce', false)) {

        wp_send_json_error(array(
            'message' => 'AJAX nonce verification failed.',
            'received_nonce' => !empty($_POST['nonce']),
        ), 403);
    }

    if (empty($_POST['nutrition_data'])) {
        wp_send_json_error(array(
            'message' => 'Nutrition data is missing.',
        ));
    }

    $data = json_decode(
        wp_unslash($_POST['nutrition_data']),
        true
    );

    if (!is_array($data) || empty($data['nutritionData']) || !is_array($data['nutritionData'])) {
        wp_send_json_error(array(
            'message' => 'Invalid nutrition data.',
        ));
    }

    $nutrition_data = $data['nutritionData'];
    $questionnaire = isset($nutrition_data['questionnaire']) ? $nutrition_data['questionnaire'] : array();
    $calculation = isset($nutrition_data['calculation']) ? $nutrition_data['calculation'] : array();
    if (!is_array($questionnaire) || !is_array($calculation)) {
        wp_send_json_error(array(
            'message' => 'Invalid questionnaire or calculation data.',
        ));
    }

    /* User targets. */
    $targets = array(
        'calories' => isset($calculation['target_calories']) ? (float) $calculation['target_calories'] : 0,
        'protein' => isset($calculation['protein']) ? (float) $calculation['protein'] : 0,
        'carbs' => isset($calculation['carbs']) ? (float) $calculation['carbs'] : 0,
        'fats' => isset($calculation['fats']) ? (float) $calculation['fats'] : 0,
    );

    if ($targets['calories'] <= 0) {
        wp_send_json_error(array(
            'message' => 'Invalid daily calorie target.',
        ));
    }

    /* Plan duration. */
    $plan_length = isset($questionnaire['plan_length']['value']) ? absint($questionnaire['plan_length']['value']) : 6;
    if ($plan_length < 1 || $plan_length > 52) {
        wp_send_json_error(array(
            'message' => 'Invalid plan duration.',
        ));
    }
    $total_days = $plan_length * 7;

    /* Retrieve eligible meals. */
    $eligible_meals = mcf_np_get_eligible_meals($questionnaire);
    if (is_wp_error($eligible_meals)) {
        wp_send_json_error(array(
            'message' => $eligible_meals->get_error_message(),
        ));
    }

    /* Generate 14-day rotation. */
    $rotation = mcf_np_generate_14_day_rotation(
        $eligible_meals,
        $targets
    );
    if (is_wp_error($rotation)) {
        wp_send_json_error(array(
            'message' => $rotation->get_error_message(),
        ));
    }

    /* Extend rotation to the selected plan duration. */
    $days = array();
    for ($day = 1; $day <= $total_days; $day++) {
        $rotation_index = ($day - 1) % 14;
        $day_data = $rotation[$rotation_index];
        $day_data['day'] = $day;
        $days[] = $day_data;
    }

    /* Workout preview. */
    $workout_preview = mcf_np_get_workout_preview($questionnaire);

    /* Questionnaire summary. */
    $answer_keys = array(
        'goal',
        'experience',
        'location',
        'days',
        'duration',
        'plan_length',
        'allergy',
        'dietary_requirements',
        'activity',
    );

    $answers = array();
    foreach ($answer_keys as $key) {

        if (!empty($questionnaire[$key])) {
            $answers[$key] = array(
                'question' => isset($questionnaire[$key]['question']) ? sanitize_text_field(urldecode($questionnaire[$key]['question'])) : ucwords(str_replace('_', ' ', $key)),
                'label' => mcf_np_get_answer_label($questionnaire, $key),
                'value' => $questionnaire[$key]['value'],
            );
        }
    }

    /* Personalised reasons. */
    $reasons = array();
    if (!empty($answers['goal']['label'])) {
        $reasons[] = array(
            'title' => $answers['goal']['label'],
            'description' => 'Your nutrition targets are based on your selected fitness goal.',
        );
    }

    if (!empty($answers['experience']['label'])) {
        $reasons[] = array(
            'title' => $answers['experience']['label'],
            'description' => 'Your exercise preview considers your experience level.',
        );
    }

    if (!empty($answers['location']['label'])) {
        $reasons[] = array(
            'title' => $answers['location']['label'],
            'description' => 'Your training location has been included in your questionnaire summary.',
        );
    }

    if (!empty($answers['days']['label'])) {
        $reasons[] = array(
            'title' => $answers['days']['label'] . ', ' . $answers['duration']['label'],
            'description' => 'Your workout schedule follows your selected days and session duration.',
        );
    }

    if (!empty($answers['dietary_requirements']['label'])) {
        $reasons[] = array(
            'title' => $answers['dietary_requirements']['label'],
            'description' => 'Your meal selection follows your dietary preference.',
        );
    }

    if (!empty($answers['allergy']['label'])) {
        $reasons[] = array(
            'title' => 'Allergy exclusions',
            'description' => 'Meals containing your selected allergens have been excluded.',
        );
    }

    /* Plan title. */
    $goal_label = !empty($answers['goal']['label']) ? $answers['goal']['label'] : 'Fitness';
    $plan_title = 'Your ' . $plan_length . '-week ' . $goal_label . ' plan';

    /*
     * Preview token.
     *
     * This lets us retrieve the generated plan later when
     * the visitor registers.
     */
    $plan_token = wp_generate_password(32, false, false);
    $preview_data = array(
        'plan' => array(
            'title'    => $plan_title,
            'duration' => $plan_length,
            'total_days' => $total_days,
            'calories' => round($targets['calories']),
            'protein'  => round($targets['protein']),
            'carbs'    => round($targets['carbs']),
            'fats'     => round($targets['fats']),
            'training_days' => isset($questionnaire['days']['value'])
                ? absint($questionnaire['days']['value'])
                : 0,
            'training_duration' => isset($questionnaire['duration']['value'])
                ? absint($questionnaire['duration']['value'])
                : 0,
        ),

        'days' => $days,
        'workout_preview' => $workout_preview,
        'answers' => $answers,
        'reasons' => $reasons,
        'questionnaire' => $questionnaire,
        'calculation' => $calculation,
    );

    /*
     * Keep the preview for 24 hours.
     * No WordPress user account is required at this stage.
     */
    set_transient(
        'mcf_preview_' . $plan_token,
        $preview_data,
        DAY_IN_SECONDS
    );

    /* * AJAX response. */
    wp_send_json_success(array(
        'message'    => 'Your personalised plan is ready.',
        'plan_token' => $plan_token,
        'plan'       => $preview_data['plan'],
        'days'       => $preview_data['days'],
        'day_one'    => $preview_data['days'][0],
        'workout_preview' => $preview_data['workout_preview'],
        'answers'    => $preview_data['answers'],
        'reasons'    => $preview_data['reasons'],
    ));
}


/**
 * =========================================================================
 * REGISTER USER AND SAVE GENERATED NUTRITION PLAN
 * =========================================================================
 */

add_action('wp_ajax_nopriv_mcf_register_and_start_plan', 'mcf_register_and_start_plan');
add_action('wp_ajax_mcf_register_and_start_plan', 'mcf_register_and_start_plan');

function mcf_register_and_start_plan() {

    check_ajax_referer('mcf_mnonce', 'nonce');
    $first_name = isset($_POST['first_name']) ? sanitize_text_field(wp_unslash($_POST['first_name'])) : '';
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    $mobile = isset($_POST['mobile']) ? sanitize_text_field(wp_unslash($_POST['mobile'])) : '';
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
    $plan_token = isset($_POST['plan_token']) ? sanitize_text_field(wp_unslash($_POST['plan_token'])) : '';
    $age_confirmation = isset($_POST['age_confirmation']) ? absint($_POST['age_confirmation']) : 0;
    $reminders = isset($_POST['reminders']) ? absint($_POST['reminders']) : 0;

    /* * Validate required fields. */
    if (!$first_name || !$email || !$password || !$plan_token) {
        wp_send_json_error(array(
            'message' => 'Please complete all required fields.',
        ));
    }

    if (!is_email($email)) {
        wp_send_json_error(array(
            'message' => 'Please enter a valid email address.',
        ));
    }

    if (strlen($password) < 8) {
        wp_send_json_error(array(
            'message' => 'Password must contain at least 8 characters.',
        ));
    }

    if (!$age_confirmation) {
        wp_send_json_error(array(
            'message' => 'Please confirm that you are 18 or older.',
        ));
    }

    /* * Retrieve generated plan. */
    $plan = get_transient(
        'mcf_preview_' . $plan_token
    );

    if (!is_array($plan)) {
        wp_send_json_error(array(
            'message' => 'Your plan preview has expired. Please generate your plan again.',
        ));
    }

    /* * Check email. */
    if (email_exists($email)) {
        wp_send_json_error(array(
            'message' => 'An account with this email already exists. Please log in instead.',
        ));
    }

    /* * Create WordPress account. */
    $user_id = wp_create_user(
        $email,
        $password,
        $email
    );

    if (is_wp_error($user_id)) {
        wp_send_json_error(array(
            'message' => $user_id->get_error_message(),
        ));
    }

    /* * User details. */
    wp_update_user(array(
        'ID'           => $user_id,
        'display_name' => $first_name,
        'first_name'   => $first_name,
    ));

    update_user_meta(
        $user_id,
        'mcf_mobile',
        $mobile
    );

    update_user_meta(
        $user_id,
        'mcf_training_reminders',
        $reminders
    );

    /*
     * Save generated plan.
     *
     * This stores the complete 14-day rotation expanded
     * to the user's selected plan duration.
     */
    update_user_meta(
        $user_id,
        'mcf_nutrition_plan',
        $plan
    );

    update_user_meta(
        $user_id,
        'mcf_nutrition_plan_started',
        current_time('mysql')
    );

    /* Remove temporary preview. */
    delete_transient(
        'mcf_preview_' . $plan_token
    );

    /* Log the user in. */
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);
    wp_send_json_success(array(
        'message' => 'Your account and nutrition plan have been created.',
        'user_id' => $user_id,
        'redirect' => home_url('/my-plan/'),
    ));
}
