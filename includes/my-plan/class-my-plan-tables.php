<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MCF_My_Plan_Tables {

    const DB_VERSION = '1.0.0';

    public static function maybe_upgrade() {
        if ( get_option( 'mcf_my_plan_db_version' ) !== self::DB_VERSION ) {
            self::create();
            update_option( 'mcf_my_plan_db_version', self::DB_VERSION );
        }
    }

    public static function create() {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $prefix          = $wpdb->prefix;

        $sql = array();

        $sql[] = "CREATE TABLE {$prefix}mcf_plan (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            block_start date DEFAULT NULL,
            weeks tinyint(3) unsigned NOT NULL DEFAULT 6,
            session_pattern longtext NULL,
            meal_plan longtext NULL,
            shopping_list longtext NULL,
            reasons longtext NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) {$charset_collate};";

        $sql[] = "CREATE TABLE {$prefix}mcf_session_log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            session_id bigint(20) unsigned NOT NULL,
            session_date date DEFAULT NULL,
            planned_date date DEFAULT NULL,
            moved_from date DEFAULT NULL,
            location varchar(20) DEFAULT NULL,
            warmup varchar(50) DEFAULT NULL,
            feel varchar(50) DEFAULT NULL,
            duration_s int(11) unsigned DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY session_date (session_date)
        ) {$charset_collate};";

        $sql[] = "CREATE TABLE {$prefix}mcf_set_log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            session_id bigint(20) unsigned NOT NULL,
            exercise_id bigint(20) unsigned NOT NULL,
            set_uid varchar(64) NOT NULL,
            set_number tinyint(3) unsigned NOT NULL DEFAULT 1,
            weight decimal(8,2) DEFAULT NULL,
            reps int(11) unsigned DEFAULT NULL,
            unit varchar(20) DEFAULT NULL,
            logged_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY set_uid (set_uid),
            KEY user_exercise_date (user_id, exercise_id, logged_at)
        ) {$charset_collate};";

        $sql[] = "CREATE TABLE {$prefix}mcf_body_log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            log_date date DEFAULT NULL,
            weight decimal(6,2) DEFAULT NULL,
            waist decimal(6,2) DEFAULT NULL,
            hips decimal(6,2) DEFAULT NULL,
            photo_media_id bigint(20) unsigned DEFAULT NULL,
            private tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) {$charset_collate};";

        $sql[] = "CREATE TABLE {$prefix}mcf_checkin (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            week_start date DEFAULT NULL,
            sessions_done int(11) unsigned DEFAULT NULL,
            training_feel varchar(50) DEFAULT NULL,
            hunger varchar(50) DEFAULT NULL,
            pain varchar(50) DEFAULT NULL,
            weight decimal(6,2) DEFAULT NULL,
            note text NULL,
            outcome text NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) {$charset_collate};";

        $sql[] = "CREATE TABLE {$prefix}mcf_help (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            type varchar(30) DEFAULT NULL,
            message text NULL,
            status varchar(20) NOT NULL DEFAULT 'open',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY status (status)
        ) {$charset_collate};";

        foreach ( $sql as $statement ) {
            dbDelta( $statement );
        }
    }
}
