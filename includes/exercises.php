<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * =========================================================================
 * EXERCISE CPT
 * =========================================================================
 */

function mcf_register_exercise_cpt() {
    $labels = array(
        'name'               => 'Exercises',
        'singular_name'      => 'Exercise',
        'menu_name'          => 'Exercises',
        'add_new'            => 'Add Exercise',
        'add_new_item'       => 'Add New Exercise',
        'edit_item'          => 'Edit Exercise',
        'new_item'           => 'New Exercise',
        'view_item'          => 'View Exercise',
        'search_items'       => 'Search Exercises',
        'not_found'          => 'No exercises found',
        'not_found_in_trash' => 'No exercises found in Trash',
    );

    register_post_type('mcf_exercise', array(
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_icon'          => 'dashicons-universal-access',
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
add_action('init', 'mcf_register_exercise_cpt');

/* EXERCISE TAXONOMIES */
/* Primary / secondary muscle. */
function mcf_register_exercise_muscle_taxonomy() {
    register_taxonomy(
        'mcf_muscle',
        'mcf_exercise',
        array(
            'labels' => array(
                'name'          => 'Muscles',
                'singular_name' => 'Muscle',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'hierarchical'      => true,
        )
    );
}
add_action('init', 'mcf_register_exercise_muscle_taxonomy');

/* Equipment */
function mcf_register_exercise_equipment_taxonomy() {
    register_taxonomy(
        'mcf_equipment',
        'mcf_exercise',
        array(
            'labels' => array(
                'name'          => 'Equipment',
                'singular_name' => 'Equipment',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'hierarchical'      => true,
        )
    );
}
add_action('init', 'mcf_register_exercise_equipment_taxonomy');

/* Exercise type */
function mcf_register_exercise_type_taxonomy() {
    register_taxonomy(
        'mcf_exercise_type',
        'mcf_exercise',
        array(
            'labels' => array(
                'name'          => 'Exercise Types',
                'singular_name' => 'Exercise Type',
            ),
            'public'            => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'hierarchical'      => true,
        )
    );
}
add_action('init', 'mcf_register_exercise_type_taxonomy');

/* EXERCISE META BOX */
function mcf_exercise_meta_box() {
    add_meta_box(
        'mcf_exercise_details',
        'Exercise Details',
        'mcf_exercise_details_callback',
        'mcf_exercise',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'mcf_exercise_meta_box');

function mcf_exercise_details_callback($post) {
    wp_nonce_field('mcf_save_exercise_details', 'mcf_exercise_nonce');

    $video_url  = get_post_meta($post->ID, '_mcf_exercise_video_url', true);
    $video_id   = get_post_meta($post->ID, '_mcf_exercise_video_id', true);
    $difficulty = get_post_meta($post->ID, '_mcf_exercise_difficulty', true);
    $rep_min    = get_post_meta($post->ID, '_mcf_exercise_rep_min', true);
    $rep_max    = get_post_meta($post->ID, '_mcf_exercise_rep_max', true);
    $increment  = get_post_meta($post->ID, '_mcf_exercise_increment', true);

    $tips = array();
    for ($i = 1; $i <= 3; $i++) {
        $tips[$i] = get_post_meta($post->ID, '_mcf_exercise_tip_' . $i, true);
    }

    $swaps = get_post_meta($post->ID, '_mcf_exercise_swaps', true);
    if (!is_array($swaps)) {
        $swaps = array();
    }

    $exercise_posts = get_posts(array(
        'post_type'      => 'mcf_exercise',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
        'exclude'        => array($post->ID),
    ));
    ?>
    <table class="form-table">
        <tr>
            <th><label for="mcf_exercise_video_url">Video URL</label></th>
            <td><input type="url" class="regular-text" id="mcf_exercise_video_url" name="mcf_exercise_video_url" value="<?php echo esc_attr($video_url); ?>" placeholder="https://..." /></td>
        </tr>
        <tr>
            <th><label for="mcf_exercise_video_id">Vimeo Video ID</label></th>
            <td>
                <input type="text" class="regular-text" id="mcf_exercise_video_id" name="mcf_exercise_video_id" value="<?php echo esc_attr($video_id); ?>" placeholder="e.g. 123456789" />
                <p class="description">Vimeo ID only, not the full URL. Used for the muted looping demo in the session player.</p>
            </td>
        </tr>
        <tr>
            <th><label for="mcf_exercise_difficulty">Difficulty</label></th>
            <td>
                <select id="mcf_exercise_difficulty" name="mcf_exercise_difficulty">
                    <option value="">Select difficulty</option>
                    <option value="beginner" <?php selected($difficulty, 'beginner'); ?>>Beginner</option>
                    <option value="intermediate" <?php selected($difficulty, 'intermediate'); ?>>Intermediate</option>
                    <option value="advanced" <?php selected($difficulty, 'advanced'); ?>>Advanced</option>
                </select>
            </td>
        </tr>
        <tr>
            <th>Rep Range</th>
            <td>
                <input type="number" min="1" step="1" id="mcf_exercise_rep_min" name="mcf_exercise_rep_min" value="<?php echo esc_attr($rep_min); ?>" style="width:80px;" placeholder="8" />
                <span>to</span>
                <input type="number" min="1" step="1" id="mcf_exercise_rep_max" name="mcf_exercise_rep_max" value="<?php echo esc_attr($rep_max); ?>" style="width:80px;" placeholder="10" />
                <p class="description">Bottom and top of the target reps. Leave blank for timed or distance exercises.</p>
            </td>
        </tr>
        <tr>
            <th><label for="mcf_exercise_increment">Increment</label></th>
            <td>
                <input type="number" min="0" step="0.5" id="mcf_exercise_increment" name="mcf_exercise_increment" value="<?php echo esc_attr($increment); ?>" style="width:100px;" placeholder="2.5" />
                <p class="description">Weight added in kg when the member progresses. For bodyweight use 2 (reps), for timed use 5 (seconds).</p>
            </td>
        </tr>
        <tr>
            <th>Coaching Tips</th>
            <td>
                <?php for ($i = 1; $i <= 3; $i++) : ?>
                    <p>
                        <input type="text" class="regular-text" name="mcf_exercise_tip_<?php echo esc_attr($i); ?>" value="<?php echo esc_attr($tips[$i]); ?>" placeholder="Tip <?php echo esc_attr($i); ?>" />
                    </p>
                <?php endfor; ?>
                <p class="description">Three short cues shown on the exercise screen.</p>
            </td>
        </tr>
        <tr>
            <th>Swaps</th>
            <td>
                <input type="hidden" name="mcf_exercise_swaps_present" value="1" />
                <div id="mcf-swaps-wrap">
                    <?php
                    if (empty($swaps)) {
                        $swaps = array(array('exercise_id' => '', 'tag' => ''));
                    }
                    foreach ($swaps as $index => $swap) :
                        $swap_id  = isset($swap['exercise_id']) ? absint($swap['exercise_id']) : '';
                        $swap_tag = isset($swap['tag']) ? $swap['tag'] : '';
                        ?>
                        <div class="mcf-swap-row" style="margin-bottom:8px;">
                            <select name="mcf_exercise_swaps[<?php echo esc_attr($index); ?>][exercise_id]" style="min-width:240px;">
                                <option value="">Select alternative</option>
                                <?php foreach ($exercise_posts as $exercise_post) : ?>
                                    <option value="<?php echo esc_attr($exercise_post->ID); ?>" <?php selected($swap_id, $exercise_post->ID); ?>>
                                        <?php echo esc_html($exercise_post->post_title); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="mcf_exercise_swaps[<?php echo esc_attr($index); ?>][tag]">
                                <option value="">Tag</option>
                                <option value="easier" <?php selected($swap_tag, 'easier'); ?>>Easier</option>
                                <option value="same" <?php selected($swap_tag, 'same'); ?>>Same</option>
                                <option value="harder" <?php selected($swap_tag, 'harder'); ?>>Harder</option>
                            </select>
                            <button type="button" class="button mcf-remove-swap">Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p>
                    <button type="button" class="button" id="mcf-add-swap">Add swap</button>
                </p>
                <p class="description">Each swap needs an alternative exercise and an Easier, Same or Harder tag.</p>
            </td>
        </tr>
    </table>
    <p>
        Use the main WordPress editor above for the exercise description/instructions and the Featured Image for the exercise image.
    </p>
    <?php
}

/* Save exercise details */
function mcf_save_exercise_details($post_id) {
    if (!isset($_POST['mcf_exercise_nonce']) || !wp_verify_nonce($_POST['mcf_exercise_nonce'], 'mcf_save_exercise_details')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    if (get_post_type($post_id) !== 'mcf_exercise') {
        return;
    }

    if (isset($_POST['mcf_exercise_video_url'])) {
        update_post_meta($post_id, '_mcf_exercise_video_url', esc_url_raw($_POST['mcf_exercise_video_url']));
    }

    if (isset($_POST['mcf_exercise_video_id'])) {
        update_post_meta($post_id, '_mcf_exercise_video_id', sanitize_text_field($_POST['mcf_exercise_video_id']));
    }

    if (isset($_POST['mcf_exercise_difficulty'])) {
        $allowed = array('beginner', 'intermediate', 'advanced');
        $difficulty = sanitize_text_field($_POST['mcf_exercise_difficulty']);

        if (in_array($difficulty, $allowed, true)) {
            update_post_meta($post_id, '_mcf_exercise_difficulty', $difficulty);
        } else {
            delete_post_meta($post_id, '_mcf_exercise_difficulty');
        }
    }

    if (isset($_POST['mcf_exercise_rep_min'])) {
        update_post_meta($post_id, '_mcf_exercise_rep_min', absint($_POST['mcf_exercise_rep_min']));
    }

    if (isset($_POST['mcf_exercise_rep_max'])) {
        update_post_meta($post_id, '_mcf_exercise_rep_max', absint($_POST['mcf_exercise_rep_max']));
    }

    if (isset($_POST['mcf_exercise_increment'])) {
        update_post_meta($post_id, '_mcf_exercise_increment', (float) $_POST['mcf_exercise_increment']);
    }

    for ($i = 1; $i <= 3; $i++) {
        $key = 'mcf_exercise_tip_' . $i;
        if (isset($_POST[$key])) {
            update_post_meta($post_id, '_mcf_exercise_tip_' . $i, sanitize_text_field($_POST[$key]));
        }
    }
    
    if (isset($_POST['mcf_exercise_swaps_present'])) {
        $allowed_tags = array('easier', 'same', 'harder');
        $clean_swaps  = array();
    
        if (isset($_POST['mcf_exercise_swaps']) && is_array($_POST['mcf_exercise_swaps'])) {
            foreach ($_POST['mcf_exercise_swaps'] as $swap) {
                $swap_id  = isset($swap['exercise_id']) ? absint($swap['exercise_id']) : 0;
                $swap_tag = isset($swap['tag']) ? sanitize_text_field($swap['tag']) : '';
    
                if (!$swap_id || $swap_id === $post_id) {
                    continue;
                }
    
                if (!in_array($swap_tag, $allowed_tags, true)) {
                    continue;
                }
    
                if (get_post_type($swap_id) !== 'mcf_exercise') {
                    continue;
                }
    
                $clean_swaps[] = array(
                    'exercise_id' => $swap_id,
                    'tag'         => $swap_tag,
                );
            }
        }
    
        if ($clean_swaps) {
            update_post_meta($post_id, '_mcf_exercise_swaps', $clean_swaps);
        } else {
            delete_post_meta($post_id, '_mcf_exercise_swaps');
        }
    }
}
add_action('save_post_mcf_exercise', 'mcf_save_exercise_details');

function mcf_render_exercise_row($day_index, $exercise_index, $exercise = array()) {
    $exercise_id = isset($exercise['exercise_id']) ? $exercise['exercise_id'] : '';
    $sets = isset($exercise['sets']) ? $exercise['sets'] : '';
    $reps = isset($exercise['reps']) ? $exercise['reps'] : '';
    $duration = isset($exercise['duration']) ? $exercise['duration'] : '';
    $rest = isset($exercise['rest']) ? $exercise['rest'] : '';
    $tempo = isset($exercise['tempo']) ? $exercise['tempo'] : '';
    $rpe = isset($exercise['rpe']) ? $exercise['rpe'] : '';
    $notes = isset($exercise['notes']) ? $exercise['notes'] : '';

    $exercise_posts = get_posts(array(
        'post_type'      => 'mcf_exercise',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    ));
    ?>
    <tr class="mcf-exercise-row">
        <td>
            <select name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][exercise_id]" style="width:100%;">
                <option value="">Select Exercise</option>
                <?php foreach ($exercise_posts as $exercise_post) : ?>
                    <option value="<?php echo esc_attr($exercise_post->ID); ?>" <?php selected($exercise_id, $exercise_post->ID); ?>>
                        <?php echo esc_html($exercise_post->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" min="0" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][sets]" value="<?php echo esc_attr($sets); ?>" style="width:65px;" />
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][reps]" value="<?php echo esc_attr($reps); ?>" style="width:65px;" placeholder="10" />
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][duration]" value="<?php echo esc_attr($duration); ?>" style="width:70px;" placeholder="30 sec"/>
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][rest]" value="<?php echo esc_attr($rest); ?>" style="width:70px;" placeholder="60 sec" />
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][tempo]" value="<?php echo esc_attr($tempo); ?>" style="width:70px;" placeholder="3-1-1" />
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][rpe]" value="<?php echo esc_attr($rpe); ?>" style="width:55px;" placeholder="7" />
        </td>
        <td>
            <input type="text" name="mcf_workouts[<?php echo esc_attr($day_index); ?>][exercises][<?php echo esc_attr($exercise_index); ?>][notes]" value="<?php echo esc_attr($notes); ?>" style="width:150px;" placeholder="Optional" />
        </td>
        <td>
            <button type="button" class="button mcf-remove-exercise">×</button>
        </td>
    </tr>
    <?php
}

function mcf_exercise_admin_scripts() {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'mcf_exercise') {
        return;
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var wrap = document.getElementById('mcf-swaps-wrap');
        var addBtn = document.getElementById('mcf-add-swap');
        if (!wrap || !addBtn) {
            return;
        }

        function reindexRows() {
            var rows = wrap.querySelectorAll('.mcf-swap-row');
            rows.forEach(function (row, index) {
                var exercise = row.querySelector('select[name*="[exercise_id]"]');
                var tag = row.querySelector('select[name*="[tag]"]');
                if (exercise) {
                    exercise.name = 'mcf_exercise_swaps[' + index + '][exercise_id]';
                }
                if (tag) {
                    tag.name = 'mcf_exercise_swaps[' + index + '][tag]';
                }
            });
        }

        addBtn.addEventListener('click', function () {
            var rows = wrap.querySelectorAll('.mcf-swap-row');
            if (!rows.length) {
                return;
            }
            var clone = rows[0].cloneNode(true);
            clone.querySelectorAll('select').forEach(function (select) {
                select.value = '';
            });
            wrap.appendChild(clone);
            reindexRows();
        });

        wrap.addEventListener('click', function (event) {
            if (!event.target.classList.contains('mcf-remove-swap')) {
                return;
            }
            var rows = wrap.querySelectorAll('.mcf-swap-row');
            if (rows.length > 1) {
                event.target.closest('.mcf-swap-row').remove();
            } else {
                rows[0].querySelectorAll('select').forEach(function (select) {
                    select.value = '';
                });
            }
            reindexRows();
        });
    });
    </script>
    <?php
}
add_action('admin_footer', 'mcf_exercise_admin_scripts');
