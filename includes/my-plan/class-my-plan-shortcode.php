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
            return '<div class="mcf-my-plan-gate"><h2>Members only</h2>'
                . '<p>Please log in to open My Plan.</p>'
                . '<p><a class="mcf-btn" href="' . esc_url( $login_url ) . '">Log in</a></p></div>';
        }

        if ( ! mcf_my_plan_user_has_access() ) {
            return '<div class="mcf-my-plan-gate"><h2>My Plan is for members</h2>'
                . '<p>Start Here to choose a plan, or return to the pricing page.</p>'
                . '<p><a class="mcf-btn" href="' . esc_url( home_url( '/start-here/' ) ) . '">Start Here</a></p></div>';
        }

        if ( 'paused' === mcf_my_plan_user_status() ) {
            return '<div class="mcf-my-plan-gate"><h2>Your plan is paused</h2>'
                . '<p>Your logs, check-ins and plan are saved. Restart any time.</p>'
                . '<p><a class="mcf-btn" href="' . esc_url( home_url( '/my-account/' ) ) . '">Restart now</a></p></div>';
        }

        // Assets are enqueued by MCF_My_Plan_Loader::enqueue_assets().
        ob_start();
        include MCF_NP_PATH . 'templates/my-plan/app.php';
        return ob_get_clean();
    }
}