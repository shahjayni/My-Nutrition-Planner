<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MCF_My_Plan_Shortcode {

    public static function register() {
        add_shortcode( 'mcf_my_plan', array( __CLASS__, 'render' ) );
    }

    public static function render() {
        if ( ! is_user_logged_in() ) {
            $login_url = wp_login_url( get_permalink() );
            return '<div class="mcf-my-plan-gate"><h2>Members only</h2><p>Please log in to open My Plan.</p><p><a class="mcf-btn" href="' . esc_url( $login_url ) . '">Log in</a></p></div>';
        }

        if ( ! mcf_my_plan_user_has_access() ) {
            return '<div class="mcf-my-plan-gate"><h2>My Plan is for members</h2><p>Start Here to choose a plan, or return to the pricing page.</p><p><a class="mcf-btn" href="/start-here/">Start Here</a></p></div>';
        }

        wp_enqueue_style( 'mcf-my-plan', MCF_NP_URL . '/assets/my-plan/my-plan.css', array(), MCF_MY_PLAN_VERSION );
        wp_enqueue_script( 'mcf-my-plan', MCF_NP_URL . '/assets/my-plan/my-plan.js', array(), MCF_MY_PLAN_VERSION, true );

        wp_localize_script(
            'mcf-my-plan',
            'MCFMyPlan',
            array(
                'restUrl' => esc_url_raw( rest_url( 'mcf/v1/' ) ),
                'nonce'   => wp_create_nonce( 'wp_rest' ),
                'userId'  => get_current_user_id(),
            )
        );

        ob_start();
        include MCF_NP_PATH . '/templates/my-plan/app.php';
        return ob_get_clean();
    }
}
