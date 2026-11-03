<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Database
{
  
    const SCHEMA_VERSION = '1.0.0';

    public static function install()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $forms_table = $wpdb->prefix . 'bpf_forms';
        $submissions_table = $wpdb->prefix . 'bpf_submissions';

        $sql_forms = "CREATE TABLE {$forms_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            slug varchar(200) NOT NULL,
            description text NULL,
            form_schema longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'draft',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug),
            KEY status (status)
        ) {$charset_collate};";

        $sql_submissions = "CREATE TABLE {$submissions_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_id bigint(20) unsigned NOT NULL,
            response_data longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'received',
            submitted_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY form_id (form_id),
            KEY status (status),
            KEY submitted_at (submitted_at)
        ) {$charset_collate};";

        dbDelta($sql_forms);
        dbDelta($sql_submissions);

        update_option('bpf_db_version', self::SCHEMA_VERSION);
    }
}