<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Database
{
        const SCHEMA_VERSION = '1.6.0';

    public static function install()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $forms_table = $wpdb->prefix . 'bpf_forms';
        $submissions_table = $wpdb->prefix . 'bpf_submissions';
        $files_table = $wpdb->prefix . 'bpf_submission_files';
        $products_table = $wpdb->prefix . 'bpf_products';
        $orders_table = $wpdb->prefix . 'bpf_orders';
        $order_items_table = $wpdb->prefix . 'bpf_order_items';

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

        $sql_orders = "CREATE TABLE {$orders_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_number varchar(50) NOT NULL,
            form_id bigint(20) unsigned NOT NULL,
            submission_id bigint(20) unsigned NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            currency varchar(10) NOT NULL DEFAULT 'MXN',
            subtotal decimal(10,2) NOT NULL DEFAULT 0.00,
            total decimal(10,2) NOT NULL DEFAULT 0.00,
            payment_provider varchar(30) NOT NULL DEFAULT 'mercado_pago',
            provider_order_id varchar(100) NULL,
            idempotency_key varchar(100) NULL,
            payment_id varchar(100) NULL,
            payment_status varchar(100) NULL,
            checkout_url text NULL,
            created_at datetime NOT NULL,
            paid_at datetime NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY order_number (order_number),
            KEY form_id (form_id),
            KEY submission_id (submission_id),
            KEY status (status),
            KEY payment_id (payment_id)
        ) {$charset_collate};";

        $sql_order_items = "CREATE TABLE {$order_items_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint(20) unsigned NOT NULL,
            item_type varchar(20) NOT NULL,
            product_id bigint(20) unsigned NULL,
            item_name varchar(190) NOT NULL,
            unit_price decimal(10,2) NOT NULL DEFAULT 0.00,
            quantity int(10) unsigned NOT NULL DEFAULT 1,
            line_total decimal(10,2) NOT NULL DEFAULT 0.00,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY order_id (order_id),
            KEY product_id (product_id),
            KEY item_type (item_type)
        ) {$charset_collate};";

        dbDelta($sql_forms);
        dbDelta($sql_submissions);
        dbDelta($sql_files);
        dbDelta($sql_products);
        dbDelta($sql_orders);
        dbDelta($sql_order_items);

                 $indexes = $wpdb->get_results(
            "SHOW INDEX FROM {$orders_table}",
            ARRAY_A
        );

        if ($wpdb->last_error) {
            return;
        }

        $existing_indexes = array();

        foreach ($indexes as $index) {
            $existing_indexes[] = $index['Key_name'];
        }

        if (!in_array('provider_order_id', $existing_indexes, true)) {
            $result = $wpdb->query(
                "ALTER TABLE {$orders_table}
                ADD UNIQUE KEY provider_order_id (provider_order_id)"
            );

            if ($result === false) {
                return;
            }
        }

        if (!in_array('idempotency_key', $existing_indexes, true)) {
            $result = $wpdb->query(
                "ALTER TABLE {$orders_table}
                ADD UNIQUE KEY idempotency_key (idempotency_key)"
            );

            if ($result === false) {
                return;
            }
        }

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