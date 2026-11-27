<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Temporary access rule while subscriptions are deferred.
 *
 * Replace the return value with an active WooCommerce Subscription check
 * in the final phase. Keep this function name so the rest of the module
 * does not need to change.
 */
function mcf_my_plan_user_has_access() {
    if ( ! is_user_logged_in() ) {
        return false;
    }

    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }

    // Temporary: allow any logged-in user during the build.
    $has_access = true;

    return (bool) apply_filters( 'mcf_my_plan_user_has_access', $has_access, get_current_user_id() );
}
