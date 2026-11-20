<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Database
{
    const SCHEMA_VERSION = '1.3.0';

    public static function install()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $forms_table = $wpdb->prefix . 'bpf_forms';
        $submissions_table = $wpdb->prefix . 'bpf_submissions';
        $files_table = $wpdb->prefix . 'bpf_submission_files';
        $products_table = $wpdb->prefix . 'bpf_products';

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

        $sql_files = "CREATE TABLE {$files_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            submission_id bigint(20) unsigned NOT NULL,
            form_id bigint(20) unsigned NOT NULL,
            question_id varchar(64) NOT NULL,
            stored_name varchar(255) NOT NULL,
            original_name varchar(255) NOT NULL,
            mime_type varchar(100) NOT NULL,
            file_size bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY submission_id (submission_id),
            KEY form_id (form_id),
            KEY question_id (question_id)
        ) {$charset_collate};";

        $sql_products = "CREATE TABLE {$products_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            description text NULL,
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            image_url text NULL,
            stock int(10) unsigned NULL DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status (status)
        ) {$charset_collate};"; 

        dbDelta($sql_forms);
        dbDelta($sql_submissions);
        dbDelta($sql_files);
        dbDelta($sql_products);

        update_option('bpf_db_version', self::SCHEMA_VERSION);
    }

    public static function maybe_upgrade()
    {
        $installed_version = get_option('bpf_db_version', '');

        if (version_compare($installed_version, self::SCHEMA_VERSION, '<')) {
            self::install();
        }
    }
}