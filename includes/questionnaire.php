<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
|--------------------------------------------------------------------------
| Shortcode
|--------------------------------------------------------------------------
*/

function mcf_questionnaire_shortcode()
{
    ob_start();
    include MCF_NP_PATH . 'templates/questionnaire.php';
    return ob_get_clean();
}

add_shortcode('mcf_questionnaire', 'mcf_questionnaire_shortcode');


/*
|--------------------------------------------------------------------------
| Assets
|--------------------------------------------------------------------------
*/

function mcf_questionnaire_assets()
{
    wp_enqueue_style(
        'mcf-questionnaire',
        MCF_NP_URL . 'assets/css/questionnaire.css',
        [],
        MCF_NP_VERSION
    );

    wp_enqueue_script(
        'mcf-questionnaire',
        MCF_NP_URL . 'assets/js/questionnaire.js',
        ['jquery'],
        MCF_NP_VERSION,
        true
    );
    
    wp_localize_script(
        'mcf-questionnaire',
        'mcfPlanConfig',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('mcf_nonce'),
            'register_nonce' => wp_create_nonce('mcf_mnonce'),
            'terms_url' => '',
            'privacy_url' => get_privacy_policy_url(),
        )
    );
}

add_action('wp_enqueue_scripts', 'mcf_questionnaire_assets');


/*
|--------------------------------------------------------------------------
| Questionnaire Configuration
|--------------------------------------------------------------------------
*/

function mcf_get_questionnaire()
{
    return [

        [
            'field' => 'goal',
            'type'  => 'goal',
            'title' => 'What is your main goal?',
			'description' => 'Pick the one that matters most right now. You can change it later.'
        ],
        [
            'field' => 'experience',
            'type'  => 'pill',
            'title' => 'What is your experience level?',
			'description' => 'This sets where your first sessions start.',
            'options' => [
                'beginner' => [
                    'label' => 'Beginner',
                    'description' => 'New to training, or coming back after a long break',
                ],
                'intermediate' => [
                    'label' => 'Intermediate',
                    'description' => 'Training regularly for 6 months or more',
                ],
                /*'returning' => [
                    'label' => 'Returning',
                    'description' => '',
                ],
                'advanced' => [
                    'label' => 'Advanced',
                    'description' => '',
                ]*/
            ]
        ],
        [
            'field' => 'location',
            'type'  => 'pill',
            'title' => 'Where do you train?',
			'description' => 'Your plan only uses equipment you have.',
            'options' => [
                'gym'  => 'Gym',
                'home' => 'Home',
                'both' => 'Both'
            ],
            'columns' => 3
        ],
        [
            'field' => 'days',
            'type'  => 'pill',
            'title' => 'How many days per week?',
            'description' => 'Be realistic. A plan you can keep beats a plan that looks impressive.',
            'options' => [
                2 => '2 days',
                3 => '3 days',
                4 => '4 days',
                5 => '5 days'
            ],
            'recommendation' => [
                'value'       => '3',
                'title'       => 'We recommend 3 days a week',
                'description' => 'As a beginner aiming to improve fitness, 3 days gives your body time to recover between sessions while you learn the movements.',
                'button_text' => 'Use recommended',
            ]
        ],
        [
            'field' => 'duration',
            'type'  => 'pill',
            'title' => 'How long is each workout?',
            'description' => 'Includes warm-up. We will never go over this.',
            'options' => [
                '30' => '30 mins',
                '45' => '45 mins',
                '60' => '60 mins',
                '75' => '75 mins',
                '90' => '90 mins'
            ],
            'recommendation' => [
                'value'       => '30',
                'title'       => 'We recommend 30 minutes',
                'description' => 'Short sessions are easier to keep while the habit forms. You will still get a full warm-up and main set.',
                'button_text' => 'Use recommended',
            ],
            'columns' => 3
		],
        [
            'field' => 'plan_length',
            'type'  => 'pill',
            'title' => 'How long do you want your workout plan to be?',
            'description' => 'This is your first training block. When it ends, we build the next one from how it went.',
			'default' => '6',
            'options' => [
                '4' => [
                    'label' => '4 weeks',
                    'description' => 'A quick start to build momentum',
                ],
                '6' => [
                    'label' => '6 weeks',
                    'description' => 'Long enough to make it a habit',
                ],
                '8' => [
                    'label' => '8 weeks',
                    'description' => 'Time to see real, visible change',
                ],
                '12' => [
                    'label' => '12 weeks',
                    'description' => 'A full block that steadily progresses',
                ]
            ],
            'recommendation' => [
                'value'       => '6',
                'title'       => 'We recommend 6 weeks',
                'description' => 'A 6-week first block is long enough to see change and short enough to stay motivated. Then we build your next block from how it went.',
                'button_text' => 'Use recommended',
            ]
		],
		[
			'field' => 'allergy',
			'type'  => 'allergen',
			'title' => 'Any allergies?',
            'description' => 'Select all that apply. Anything you pick is removed from every recipe.'
		],
        [
            'field' => 'dietary_requirements',
            'type'  => 'dietary_requirements',
            'title' => 'Any dietary requirements?',
            'description' => 'We will only suggest recipes that fit.'
        ],
        [
			'type'  => 'group',
			'title' => 'Calorie and meal target',
			'description' => 'We need these to set an accurate calorie and protein range. Without them the meal plan would just be a guess.',
            'recommendation' => 'Only used to work out your targets. Never shown to anyone and never sold.',
			'fields' => [
				[
					'field' => 'age',
					'type' => 'number',
					'title' => 'Age (18 or over)',
					'suffix' => 'years',
					'min' => 18,
					'max' => 90,
					'placeholder' => 'e.g. 42'
				],
				[
					'field' => 'gender',
					'type' => 'select',
					'title' => 'Sex',
					'options' => [
						'' => 'Select Gender',
						'male' => 'Male',
						'female' => 'Female'
					]
				],
				[
					'field' => 'height',
					'type' => 'number',
					'title' => 'Height',
					'suffix' => 'cm',
					'min' => 120,
					'max' => 230,
					'placeholder' => 'e.g. 165'
				],
				[
					'field' => 'weight',
					'type' => 'number',
					'title' => 'Weight',
					'suffix' => 'kg',
					'min' => 35,
					'max' => 250,
					'placeholder' => 'e.g. 72'
				],
				[
					'field' => 'activity',
					'type' => 'select',
					'title' => 'Daily activity (outside workouts)',
					'options' => [
						'' => 'Select Activity',
						'sedentary' => 'Mostly sitting (desk job)',
						'light' => 'Light (on my feet some of the day)',
						'moderate' => 'Moderate (on my feet most of the day)',
						'active' => 'Active (physical job)'
					]
				]
			]
		]
    ];
}

/*
|--------------------------------------------------------------------------
| Generic Question Renderer
|--------------------------------------------------------------------------
*/
function mcf_render_question($question, $number, $total)
{
    ?>
    <section class="mcf-question">
        <span class="mcf-question-number">Question <?php echo esc_html($number); ?> of <?php echo esc_html($total); ?></span>
        <h2><?php echo esc_html($question['title']); ?></h2>
		<?php if ($question['description'] != '') { ?><p><?php echo esc_html($question['description']); ?></p><?php } ?>
        <?php
        // Group of questions
        if ($question['type'] === 'group') {
            echo '<div class="mcf-question-group">';
            $recommendation = $question['recommendation'] ?? null;
            echo '<div class="privacy-notice">';
                echo '<span class="privacy-notice-icon"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span>';
                echo '<span class="privacy-notice-text">'.esc_html($recommendation).'</span>';
            echo '</div>';
            foreach ($question['fields'] as $field) {
                mcf_render_question_field($field, 1);
            }
            echo '</div>';
            return;
        }
        // Single question
        mcf_render_question_field($question, 0);
        ?>

    </section>
    <?php
}

function mcf_render_question_field($question, $group) {
    switch ($question['type']) {

        case 'goal':
            mcf_render_goal_options($question);
            break;

        case 'dietary_requirements':
            mcf_render_dietary_options($question);
            break;

        case 'allergen':
            mcf_render_allergen_options($question);
            break;

        case 'pill':
            ?>
            <div class="mcf-sub-question">
                <?php if($group == 1) { ?><h4><?php echo esc_html($question['title']); ?></h4><?php } ?>
                <?php mcf_render_pill_options($question); ?>
            </div>
            <?php
            break;

        case 'pill-multiselect':
            ?>
            <div class="mcf-sub-question">
                <?php if($group == 1) { ?><h4><?php echo esc_html($question['title']); ?></h4><?php } ?>
                <?php mcf_render_pill_multiselect_options($question); ?>
            </div>
            <?php
            break;

        case 'number':
            ?>
            <div class="mcf-sub-question">
                <?php if($group == 1) { ?><h4><?php echo esc_html($question['title']); ?></h4><?php } ?>
                <?php mcf_render_number_input($question); ?>
            </div>
            <?php
            break;
		case 'select':
			?>
			<div class="mcf-sub-question">
				<?php if($group == 1) { ?><h4><?php echo esc_html($question['title']); ?></h4><?php } ?>
				<?php mcf_render_select($question); ?>
			</div>
			<?php
			break;
    }
}
/*
function mcf_render_question($question, $number, $total) {
    ?>

    <section class="mcf-question">
        <span class="mcf-question-number">
            Question <?php echo esc_html($number); ?> of <?php echo esc_html($total); ?>
        </span>

        <h2>
            <?php echo esc_html($question['title']); ?>
        </h2>

        <?php
        switch ($question['type']) {
            case 'goal':
                mcf_render_goal_options($question);
                break;

            case 'pill':
                mcf_render_pill_options($question);
                break;

            case 'number':
                mcf_render_number_input($question);
                break;
        }
        ?>
    </section>
    <?php
}*/

/* Goal Renderer */
function mcf_render_goal_options($question) {
    $goals = get_posts([
        'post_type' => 'mcf_goal',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC'
    ]);

    echo '<div class="mcf-pill-group">';
    foreach ($goals as $goal) {
        ?>
        <button type="button" class="mcf-pill" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($goal->post_name); ?>" data-goal-id="<?php echo esc_attr($goal->ID); ?>">
            <?php echo esc_html($goal->post_title); ?>
        </button>
        <?php
    }
    echo '</div>';
}

/* Dietary Renderer */
function mcf_render_dietary_options($question) {
    $terms = get_terms(array(
        'taxonomy'   => 'mcf_dietary',
        'hide_empty' => false,
    ));
    
    echo '<div class="mcf-pill-group">';
    foreach ($terms as $term) { ?>
        <button type="button" class="mcf-pill" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($term->slug); ?>" data-term-id="<?php echo esc_attr($term->term_id); ?>">
            <?php echo esc_html($term->name); ?>
        </button>
        <?php
    }
    echo '</div>';
}

/* Allergen Renderer */
function mcf_render_allergen_options($question) {
    $terms = get_terms(array(
        'taxonomy'   => 'mcf_meal_allergen',
        'hide_empty' => false,
    ));
    
    echo '<div class="mcf-pill-group">';
    echo '<button type="button" class="mcf-pill-multiselect" data-field="'.esc_attr($question['field']).'" data-value="none" data-term-id="0">No allergies</button>';
	foreach ($terms as $term) { ?>
        <button type="button" class="mcf-pill-multiselect" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($term->slug); ?>" data-term-id="<?php echo esc_attr($term->term_id); ?>">
            <?php echo esc_html($term->name); ?>
        </button>
        <?php
    }
    echo '</div>';
}

/* Pill Renderer */
function mcf_render_pill_options($question) {
    $recommendation = $question['recommendation'] ?? null;
    $recommended_value = isset($recommendation['value']) ? (string) $recommendation['value'] : '';
    // Recommendation Card
    if ($recommendation && $recommended_value !== '') {
        ?>
        <div class="mcf-recommendation-card">
            <div class="mcf-recommendation-icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg></div>
            <div class="mcf-recommendation-content">
                <h4><?php echo esc_html($recommendation['title']); ?></h4>
                <?php if (!empty($recommendation['description'])) : ?><p><?php echo esc_html($recommendation['description']); ?></p><?php endif; ?>
                <button type="button" class="mcf-use-recommendation" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($recommended_value); ?>">
                    <?php echo esc_html($recommendation['button_text'] ?? 'Use recommended'); ?>
                </button>
            </div>
        </div>
        <?php
    }
    
    $class = (isset($question['columns'])) ? 'mcf-pill-'.$question['columns'].'-columns' : '';
    echo '<div class="mcf-pill-group '.$class.'">';
    foreach ($question['options'] as $value => $option) {
         // Support both simple string options and array options.
        if (is_array($option)) {
            $label = $option['label'];
            $description = $option['description'] ?? '';
        } else {
            $label = $option;
            $description = '';
        }
        // Define recommendation status for each option
        $is_recommended = ($recommendation && (string) $value === $recommended_value);
        ?>
        <button type="button" class="mcf-pill <?php echo $is_recommended ? 'mcf-pill-recommended' : ''; ?>" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($value); ?>" data-label="<?php echo esc_html($label); ?>">
            <span class="mcf-pill-label"><?php echo esc_html($label); ?></span>
            <?php if ($description !== '') : ?>
                <span class="mcf-pill-description"><?php echo esc_html($description); ?></span>
            <?php endif; ?>
            <?php if ($is_recommended) : ?>
                <span class="mcf-recommended-badge">RECOMMENDED</span>
            <?php endif; ?>
        </button>
        <?php
    }
    echo '</div>';
}

/* Pill Multiselect Renderer */
function mcf_render_pill_multiselect_options($question) {
    echo '<div class="mcf-pill-group">';
    foreach ($question['options'] as $value => $label) {
        ?>
        <button type="button" class="mcf-pill-multiselect" data-field="<?php echo esc_attr($question['field']); ?>" data-value="<?php echo esc_attr($value); ?>">
            <?php echo esc_html($label); ?>
        </button>
        <?php
    }
    echo '</div>';
}

/* Number Renderer */
function mcf_render_number_input($question) {
    ?>
    <div class="mcf-number-group">
        <input type="number" class="mcf-input" data-field="<?php echo esc_attr($question['field']); ?>" placeholder="<?php echo esc_attr($question['placeholder']); ?>" min="<?php echo esc_attr($question['min']); ?>" max="<?php echo esc_attr($question['max']); ?>" />
        <span><?php echo esc_html($question['suffix']); ?></span>
    </div>
    <div class="mcf-field-error mcf-<?php echo esc_attr($question['field']); ?>-error"></div>
    <?php
}

/* Select Renderer */
function mcf_render_select($question) {
    ?>
    <select class="mcf-select" data-field="<?php echo esc_attr($question['field']); ?>">
        <?php foreach ($question['options'] as $value => $label) : ?>
            <option value="<?php echo esc_attr($value); ?>"><?php echo esc_html($label); ?></option>
        <?php endforeach; ?>
    </select>
    <?php
}


