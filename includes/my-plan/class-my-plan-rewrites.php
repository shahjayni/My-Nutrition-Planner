<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MCF_My_Plan_Rewrites {

    public static function add_rules() {
        add_rewrite_rule( '^my-plan(?:/(.*))?/?$', 'index.php?pagename=my-plan', 'top' );
    }

    public static function query_vars( $vars ) {
        $vars[] = 'mcf_my_plan_route';
        return $vars;
    }
}
