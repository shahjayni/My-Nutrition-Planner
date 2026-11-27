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
define( 'MCF_MY_PLAN_URL', plugins_url( '', MCF_MY_PLAN_ROOT ) );


require_once __DIR__ . '/class-my-plan-tables.php';
require_once __DIR__ . '/class-my-plan-access.php';
require_once __DIR__ . '/class-my-plan-rewrites.php';
require_once __DIR__ . '/class-my-plan-rest.php';
require_once __DIR__ . '/class-my-plan-shortcode.php';

final class MCF_My_Plan_Loader {

    public static function init() {
        add_action( 'init', array( 'MCF_My_Plan_Tables', 'maybe_upgrade' ) );
        add_action( 'init', array( 'MCF_My_Plan_Rewrites', 'add_rules' ) );
        add_action( 'init', array( 'MCF_My_Plan_Shortcode', 'register' ) );
        add_action( 'rest_api_init', array( 'MCF_My_Plan_REST', 'register_routes' ) );
        add_filter( 'query_vars', array( 'MCF_My_Plan_Rewrites', 'query_vars' ) );
    }
}
