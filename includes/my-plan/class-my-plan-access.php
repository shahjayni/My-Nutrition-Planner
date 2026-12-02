<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Temporary access rule while subscriptions are deferred.
 *
 * Replace the body with an active WooCommerce Subscription check in the
 * final phase. Keep these function names so the rest of the module does
 * not need to change.
 */

/**
 * Does the current user have access to My Plan at all?
 *
 * @return bool
 */
function mcf_my_plan_user_has_access() {
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return false;
    }

    // Staff can always preview the screens.
    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }

    /*
     * Temporary: allow any logged-in user during the build.
     * Set MCF_MY_PLAN_OPEN_BUILD to true in wp-config.php on staging only.
     * When the constant is absent (for example on the live site), this
     * stays locked.
     */
    $has_access = defined( 'MCF_MY_PLAN_OPEN_BUILD' ) && MCF_MY_PLAN_OPEN_BUILD;

    /**
     * Filter whether a member can see My Plan.
     *
     * @param bool $has_access Whether access is granted.
     * @param int  $user_id    The user being checked.
     */
    return (bool) apply_filters( 'mcf_my_plan_user_has_access', $has_access, $user_id );
}

/**
 * Which plan tier is the current user on?
 *
 * Returns 'essentials', 'core' or 'plus'. Staff and the open build period
 * return 'plus' so everything is visible while building.
 *
 * @return string
 */
function mcf_my_plan_user_plan_tier() {
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return 'none';
    }

    if ( current_user_can( 'manage_options' ) ) {
        return 'plus';
    }

    if ( defined( 'MCF_MY_PLAN_OPEN_BUILD' ) && MCF_MY_PLAN_OPEN_BUILD ) {
        return 'plus';
    }

    // Temporary default until subscriptions are wired up.
    $tier = 'plus';

    /**
     * Filter the member's plan tier.
     *
     * @param string $tier    'essentials', 'core' or 'plus'.
     * @param int    $user_id The user being checked.
     */
    $tier = apply_filters( 'mcf_my_plan_user_plan_tier', $tier, $user_id );

    return in_array( $tier, array( 'essentials', 'core', 'plus' ), true ) ? $tier : 'none';
}

/**
 * Does the current user's tier include the meal plan and the Shop?
 *
 * Core and Plus only. Essentials gets a locked card with an upgrade link.
 *
 * @return bool
 */
function mcf_my_plan_user_can_see_meals() {
    if ( ! mcf_my_plan_user_has_access() ) {
        return false;
    }

    return in_array( mcf_my_plan_user_plan_tier(), array( 'core', 'plus' ), true );
}

/**
 * What is the member's current membership status?
 *
 * Returns 'active', 'paused', 'cancelled' or 'none'. The pause screen and
 * the REST layer both read this.
 *
 * @return string
 */
function mcf_my_plan_user_status() {
    $user_id = get_current_user_id();

    if ( ! $user_id ) {
        return 'none';
    }

    if ( current_user_can( 'manage_options' ) ) {
        return 'active';
    }

    if ( defined( 'MCF_MY_PLAN_OPEN_BUILD' ) && MCF_MY_PLAN_OPEN_BUILD ) {
        return 'active';
    }

    // Temporary default until subscriptions are wired up.
    $status = 'active';

    /**
     * Filter the member's membership status.
     *
     * @param string $status  'active', 'paused', 'cancelled' or 'none'.
     * @param int    $user_id The user being checked.
     */
    $status = apply_filters( 'mcf_my_plan_user_status', $status, $user_id );

    return in_array( $status, array( 'active', 'paused', 'cancelled', 'none' ), true ) ? $status : 'none';
}