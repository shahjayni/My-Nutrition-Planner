<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MCF_My_Plan_Rewrites {

    /**
     * Send every /my-plan/* path to the My Plan page and keep the
     * sub-path in a query var so the JS router can read it.
     */
    public static function add_rules() {
        add_rewrite_rule(
            '^my-plan(?:/(.*))?/?$',
            'index.php?pagename=my-plan&mcf_my_plan_route=$matches[1]',
            'top'
        );
    }

    /**
     * Register the route query var.
     */
    public static function query_vars( $vars ) {
        $vars[] = 'mcf_my_plan_route';
        return $vars;
    }

    /**
     * The current in-page route, for example "plan/2026-10-05".
     *
     * @return string
     */
    public static function current_route() {
        $route = get_query_var( 'mcf_my_plan_route' );
        return is_string( $route ) ? trim( $route, '/' ) : '';
    }
}