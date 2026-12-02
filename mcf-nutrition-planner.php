<?php
/**
 * Plugin Name: My Central Fitness Nutrition Planner
 * Description: Ingredient-based meal planning, macro calculation and shopping list generation for My Central Fitness.
 * Version: 2.0.0
 * Author: My Central Fitness
 * Text Domain: mcf-nutrition-planner
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MCF_NP_VERSION', '2.0.0');
define('MCF_NP_PATH', plugin_dir_path(__FILE__));
define('MCF_NP_URL', plugin_dir_url(__FILE__));

require_once MCF_NP_PATH . 'includes/goals.php';
require_once MCF_NP_PATH . 'includes/calculations.php';
require_once MCF_NP_PATH . 'includes/ajax.php';
require_once MCF_NP_PATH . 'includes/questionnaire.php';
require_once MCF_NP_PATH . 'includes/ingredients.php';
require_once MCF_NP_PATH . 'includes/meals.php';
require_once MCF_NP_PATH . 'includes/exercises.php';


$mcf_my_plan_loader = MCF_NP_PATH . 'includes/my-plan/class-my-plan-loader.php';
if (file_exists($mcf_my_plan_loader)) {
    require_once $mcf_my_plan_loader;
    MCF_My_Plan_Loader::init();
}

/* Assets */
function mcf_np_admin_assets($hook) {
    $screen = get_current_screen();
    if (!$screen || !in_array($screen->post_type, array('mcf_goal', 'mcf_ingredient', 'mcf_meal', 'mcf_exercise'), true)) {
        return;
    }

    wp_enqueue_style('mcf-np-admin', MCF_NP_URL . 'assets/css/admin.css', array(), MCF_NP_VERSION);
    wp_enqueue_script('mcf-np-admin', MCF_NP_URL . 'assets/js/admin.js', array(), MCF_NP_VERSION, true);
}
add_action('admin_enqueue_scripts', 'mcf_np_admin_assets');

function mcf_np_frontend_assets() {
    //wp_enqueue_style('mcf-np-frontend', MCF_NP_URL . 'assets/css/frontend.css', array(), MCF_NP_VERSION);
    wp_enqueue_style('mcf-np-frontend', MCF_NP_URL . 'assets/css/frontend.css', array(), filemtime(MCF_NP_PATH . 'assets/css/frontend.css'));
}
add_action('wp_enqueue_scripts', 'mcf_np_frontend_assets');

register_activation_hook( __FILE__, array( 'MCF_My_Plan_Loader', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MCF_My_Plan_Loader', 'deactivate' ) );

