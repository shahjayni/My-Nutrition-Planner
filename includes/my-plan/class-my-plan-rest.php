<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MCF_My_Plan_REST {

    public static function register_routes() {
        $namespace = 'mcf/v1';

        register_rest_route(
            $namespace,
            '/today',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( __CLASS__, 'today' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/plan',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( __CLASS__, 'plan' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/session/(?P<id>\d+)',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( __CLASS__, 'session' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/set',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'save_set' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/checklist',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'checklist' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/checkin',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'checkin' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/progress',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( __CLASS__, 'progress' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/body',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'body' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/reminders',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'reminders' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );

        register_rest_route(
            $namespace,
            '/help',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( __CLASS__, 'help' ),
                'permission_callback' => array( __CLASS__, 'can_access' ),
            )
        );
    }

    public static function can_access() {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'mcf_not_logged_in', 'Please log in.', array( 'status' => 401 ) );
        }

        if ( mcf_my_plan_user_status() === 'paused' ) {
            return new WP_Error( 'mcf_paused', 'Your plan is paused.', array( 'status' => 403 ) );
        }

        if ( ! mcf_my_plan_user_has_access() ) {
            return new WP_Error( 'mcf_no_access', 'An active membership is required.', array( 'status' => 403 ) );
        }

        return true;
    }

    public static function today() {
        return rest_ensure_response(
            array(
                'day'        => 1,
                'week'       => 1,
                'phase'      => 'Learn',
                'session'    => array(
                    'name'      => 'Lower body',
                    'minutes'   => 45,
                    'must_do'   => true,
                    'exercises' => 6,
                ),
                'checklist'  => array(),
                'checkin_due'=> false,
                'tip'        => 'Leave one or two reps in reserve on your first week.',
            )
        );
    }

    public static function plan() {
        return rest_ensure_response(
            array(
                'block' => array(
                    'name'   => 'Foundation',
                    'weeks'  => 6,
                    'week'   => 1,
                    'phase'  => 'Learn',
                ),
                'days'  => array(),
            )
        );
    }

    public static function session( $request ) {
        return rest_ensure_response(
            array(
                'id'        => absint( $request['id'] ),
                'name'      => 'Lower body',
                'minutes'   => 45,
                'exercises' => array(),
            )
        );
    }

    public static function save_set( $request ) {
        global $wpdb;

        $user_id = get_current_user_id();
        $params  = $request->get_json_params();

        $set_uid = isset( $params['set_uid'] ) ? sanitize_text_field( $params['set_uid'] ) : '';

        if ( empty( $set_uid ) ) {
            return new WP_Error( 'mcf_missing_set_uid', 'A set_uid is required.', array( 'status' => 400 ) );
        }

        $table = $wpdb->prefix . 'mcf_set_log';

        $wpdb->replace(
            $table,
            array(
                'user_id'     => $user_id,
                'session_id'  => isset( $params['session_id'] ) ? absint( $params['session_id'] ) : 0,
                'exercise_id' => isset( $params['exercise_id'] ) ? absint( $params['exercise_id'] ) : 0,
                'set_uid'     => $set_uid,
                'set_number'  => isset( $params['set_number'] ) ? absint( $params['set_number'] ) : 1,
                'weight'      => isset( $params['weight'] ) ? (float) $params['weight'] : null,
                'reps'        => isset( $params['reps'] ) ? absint( $params['reps'] ) : null,
                'unit'        => isset( $params['unit'] ) ? sanitize_text_field( $params['unit'] ) : 'kg',
                'logged_at'   => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%s', '%d', '%f', '%d', '%s', '%s' )
        );

        return rest_ensure_response( array( 'saved' => true, 'set_uid' => $set_uid ) );
    }

    public static function checklist( $request ) {
        $params = $request->get_json_params();
        $key    = isset( $params['key'] ) ? sanitize_key( $params['key'] ) : '';
        $done   = ! empty( $params['done'] );

        if ( empty( $key ) ) {
            return new WP_Error( 'mcf_missing_key', 'A checklist key is required.', array( 'status' => 400 ) );
        }

        $state = get_user_meta( get_current_user_id(), 'mcf_ui', true );
        $state = is_array( $state ) ? $state : array();
        $state['checklist'] = isset( $state['checklist'] ) && is_array( $state['checklist'] ) ? $state['checklist'] : array();
        $state['checklist'][ $key ] = $done;

        update_user_meta( get_current_user_id(), 'mcf_ui', $state );

        return rest_ensure_response( array( 'saved' => true, 'key' => $key, 'done' => $done ) );
    }

    public static function checkin( $request ) {
        global $wpdb;

        $params = $request->get_json_params();
        $table  = $wpdb->prefix . 'mcf_checkin';

        $wpdb->insert(
            $table,
            array(
                'user_id'       => get_current_user_id(),
                'week_start'    => isset( $params['week_start'] ) ? sanitize_text_field( $params['week_start'] ) : current_time( 'Y-m-d' ),
                'sessions_done' => isset( $params['sessions_done'] ) ? absint( $params['sessions_done'] ) : 0,
                'training_feel' => isset( $params['training_feel'] ) ? sanitize_text_field( $params['training_feel'] ) : '',
                'hunger'        => isset( $params['hunger'] ) ? sanitize_text_field( $params['hunger'] ) : '',
                'pain'          => isset( $params['pain'] ) ? sanitize_text_field( $params['pain'] ) : '',
                'weight'        => isset( $params['weight'] ) ? (float) $params['weight'] : null,
                'note'          => isset( $params['note'] ) ? sanitize_textarea_field( $params['note'] ) : '',
                'created_at'    => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%s', '%s', '%s', '%f', '%s', '%s' )
        );

        return rest_ensure_response( array( 'saved' => true ) );
    }

    public static function progress() {
        return rest_ensure_response( array( 'lifts' => array(), 'sessions' => array() ) );
    }

    public static function body( $request ) {
        global $wpdb;

        $params = $request->get_json_params();
        $table  = $wpdb->prefix . 'mcf_body_log';

        $wpdb->insert(
            $table,
            array(
                'user_id'  => get_current_user_id(),
                'log_date' => isset( $params['log_date'] ) ? sanitize_text_field( $params['log_date'] ) : current_time( 'Y-m-d' ),
                'weight'   => isset( $params['weight'] ) ? (float) $params['weight'] : null,
                'waist'    => isset( $params['waist'] ) ? (float) $params['waist'] : null,
                'hips'     => isset( $params['hips'] ) ? (float) $params['hips'] : null,
                'private'  => 1,
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%f', '%f', '%f', '%d', '%s' )
        );

        return rest_ensure_response( array( 'saved' => true ) );
    }

    public static function reminders( $request ) {
        $params = $request->get_json_params();
        $state  = get_user_meta( get_current_user_id(), 'mcf_ui', true );
        $state  = is_array( $state ) ? $state : array();

        $state['reminders'] = array(
            'time'    => isset( $params['time'] ) ? sanitize_text_field( $params['time'] ) : '07:00',
            'channel' => isset( $params['channel'] ) ? sanitize_text_field( $params['channel'] ) : 'email',
        );

        update_user_meta( get_current_user_id(), 'mcf_ui', $state );

        return rest_ensure_response( array( 'saved' => true ) );
    }

    public static function help( $request ) {
        global $wpdb;

        $params = $request->get_json_params();
        $table  = $wpdb->prefix . 'mcf_help';

        $wpdb->insert(
            $table,
            array(
                'user_id'    => get_current_user_id(),
                'type'       => isset( $params['type'] ) ? sanitize_key( $params['type'] ) : 'message',
                'message'    => isset( $params['message'] ) ? sanitize_textarea_field( $params['message'] ) : '',
                'status'     => 'open',
                'created_at' => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%s', '%s' )
        );

        return rest_ensure_response( array( 'saved' => true ) );
    }
}

