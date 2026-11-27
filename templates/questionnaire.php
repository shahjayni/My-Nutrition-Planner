<?php
if (!defined('ABSPATH')) {
    exit;
}

$questions = mcf_get_questionnaire();

$total_questions = count($questions);
$current_question = 1;
$progress = ($current_question / $total_questions) * 100;
?>

<div class="path-progress">
    <div class="path-progress-header">
        <span class="path-progress-title">YOUR PATH</span>
        <span class="path-progress-status">You're on step 1</span>
    </div>

    <div class="path-progress-steps">
        <div class="path-progress-line"></div>

        <div class="path-step active" id="path-step-1">
            <div class="path-step-circle">
                <span>1</span>
            </div>
            <div class="path-step-label">Answer 9 questions</div>
        </div>

        <div class="path-step" id="path-step-2">
            <div class="path-step-circle">
                <span>2</span>
            </div>
            <div class="path-step-label">See your plan</div>
        </div>

        <div class="path-step" id="path-step-3">
            <div class="path-step-circle">
                <span>3</span>
            </div>
            <div class="path-step-label">Start Day 1</div>
        </div>

        <div class="path-step" id="path-step-4">
            <div class="path-step-circle">
                <span>4</span>
            </div>
            <div class="path-step-label">Finish Week 1</div>
        </div>
    </div>
</div>
<div class="mcf-questionnaire" id="mcf-questionnaire">
    <div class="mcf-left">
        <div id="mcf-question-section">
            <!-- Progress -->
            <div class="mcf-question-progress">
                <div class="mcf-question-progress-top">
                    <span class="mcf-question-number" id="mcf-question-number">
                        QUESTION <?php echo esc_html($current_question); ?> OF <?php echo esc_html($total_questions); ?>
                    </span>
                    <span class="time-left"></span>
                </div>
                <div class="mcf-progress-bar">
                    <div class="mcf-progress-fill" id="mcf-progress-fill" style="width: <?php echo esc_attr($progress); ?>%;"></div>
                </div>
            </div>
            <!-- Questions -->
            <div class="mcf-question-steps">
                <?php foreach ($questions as $index => $question) : ?>
                    <?php mcf_render_question( $question, $index + 1, $total_questions ); ?>
                <?php endforeach; ?>
            </div>
            <!-- Navigation -->
            <div class="mcf-question-navigation">
                <button type="button" id="mcf-prev-question" class="mcf-nav-button mcf-back-button">Back</button>
                <button type="button" id="mcf-next-question" class="mcf-nav-button mcf-next-button">Next</button>
                <button type="button" id="mcf-skip-question" class="mcf-nav-button mcf-skip-button">Skip</button>
            </div>
        </div>
        <div id="mcf-plan-result"></div>
    </div>
    <div class="mcf-right">
        <?php include MCF_NP_PATH . 'templates/preview-panel.php'; ?>
    </div>
</div>

