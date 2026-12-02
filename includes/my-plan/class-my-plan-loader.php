<?php
/**
 * My Plan module loader.
 *
 * Drop this module inside mcf-nutrition-planner and require this file
 * from the main plugin file.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MCF_MY_PLAN_VERSION', '0.1.0' );
define( 'MCF_MY_PLAN_ROOT', dirname( dirname( dirname( __FILE__ ) ) ) );

if ( ! defined( 'MCF_MY_PLAN_URL' ) ) {
    define(
        'MCF_MY_PLAN_URL',
        defined( 'MCF_NP_URL' ) ? MCF_NP_URL : plugin_dir_url( MCF_MY_PLAN_ROOT . '/mcf-nutrition-planner.php' )
    );
}

require_once __DIR__ . '/class-my-plan-tables.php';
require_once __DIR__ . '/class-my-plan-access.php';
require_once __DIR__ . '/class-my-plan-rewrites.php';
require_once __DIR__ . '/class-my-plan-rest.php';
require_once __DIR__ . '/class-my-plan-shortcode.php';


final class MCF_My_Plan_Loader {

    public static function init() {
        add_action( 'admin_init', array( 'MCF_My_Plan_Tables', 'maybe_upgrade' ) );
        add_action( 'init', array( 'MCF_My_Plan_Rewrites', 'add_rules' ) );
        add_action( 'init', array( 'MCF_My_Plan_Shortcode', 'register' ) );
        add_action( 'rest_api_init', array( 'MCF_My_Plan_REST', 'register_routes' ) );
        add_filter( 'query_vars', array( 'MCF_My_Plan_Rewrites', 'query_vars' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
    }

    /**
     * Runs once when the plugin is activated.
     */
    public static function activate() {
        MCF_My_Plan_Tables::create();
        update_option( 'mcf_my_plan_db_version', MCF_My_Plan_Tables::DB_VERSION );

        if ( class_exists( 'MCF_My_Plan_Rewrites' ) ) {
            MCF_My_Plan_Rewrites::add_rules();
        }

        flush_rewrite_rules();
    }

    /**
     * Runs once when the plugin is deactivated.
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Load the bundle only on My Plan screens.
     */
    public static function enqueue_assets() {
        if ( ! self::is_my_plan_page() ) {
            return;
        }

        $css = MCF_MY_PLAN_ROOT . '/assets/my-plan/my-plan.css';
        $js  = MCF_MY_PLAN_ROOT . '/assets/my-plan/my-plan.js';

        wp_enqueue_style(
            'mcf-my-plan',
            MCF_MY_PLAN_URL . 'assets/my-plan/my-plan.css',
            array(),
            file_exists( $css ) ? filemtime( $css ) : MCF_MY_PLAN_VERSION
        );

        wp_enqueue_script(
            'mcf-my-plan',
            MCF_MY_PLAN_URL . 'assets/my-plan/my-plan.js',
            array(),
            file_exists( $js ) ? filemtime( $js ) : MCF_MY_PLAN_VERSION,
            true
        );

        wp_localize_script(
            'mcf-my-plan',
            'MCFMyPlan',
            array(
                'root'  => esc_url_raw( rest_url( 'mcf/v1' ) ),
                'nonce' => wp_create_nonce( 'wp_rest' ),
                'home'  => esc_url_raw( home_url( '/my-plan/' ) ),
            )
        );
    }

    /**
     * Is the current request a My Plan screen?
     */
    private static function is_my_plan_page() {
        if ( is_admin() ) {
            return false;
        }

        if ( '' !== MCF_My_Plan_Rewrites::current_route() ) {
            return true;
        }

        if ( is_page( 'my-plan' ) ) {
            return true;
        }

        $post = get_post();
        if ( $post && has_shortcode( $post->post_content, 'mcf_my_plan' ) ) {
            return true;
        }

        return false;
    }
}