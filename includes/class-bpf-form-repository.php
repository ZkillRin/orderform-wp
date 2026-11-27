<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Form_Repository
{
    private static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_forms';
    }

    private static function submissions_table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_submissions';
    }

    private static function files_table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_submission_files';
    }

    public static function get_all($status = '')
    {
        global $wpdb;

        $table = self::table();

        if ($status !== '') {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table} WHERE status = %s ORDER BY updated_at DESC",
                    $status
                )
            );
        }

        return $wpdb->get_results(
            "SELECT * FROM {$table} ORDER BY updated_at DESC"
        );
    }

    public static function get_by_id($id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . " WHERE id = %d",
                absint($id)
            )
        );
    }

    public static function get_by_slug($slug)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . " WHERE slug = %s LIMIT 1",
                sanitize_title($slug)
            )
        );
    }

    public static function slug_exists($slug, $exclude_id = 0)
    {
        global $wpdb;

        $table = self::table();

        if ($exclude_id > 0) {
            $query = $wpdb->prepare(
                "SELECT id FROM {$table} WHERE slug = %s AND id != %d LIMIT 1",
                $slug,
                absint($exclude_id)
            );
        } else {
            $query = $wpdb->prepare(
                "SELECT id FROM {$table} WHERE slug = %s LIMIT 1",
                $slug
            );
        }

        return (bool) $wpdb->get_var($query);
    }

    public static function insert($data)
    {
        global $wpdb;

        $inserted = $wpdb->insert(
            self::table(),
            $data,
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        return $inserted === false ? false : (int) $wpdb->insert_id;
    }

    public static function update($id, $data)
    {
        global $wpdb;

        return $wpdb->update(
            self::table(),
            $data,
            array('id' => absint($id)),
            array_fill(0, count($data), '%s'),
            array('%d')
        );
    }

   public static function insert_submission(
    $form_id,
    $response_data,
    $status = 'received'
) {
    global $wpdb;

    $allowed_statuses = array(
        'received',
        'checkout_started',
        'pending',
        'paid',
        'rejected',
    );

    if (!in_array($status, $allowed_statuses, true)) {
        return false;
    }

    $inserted = $wpdb->insert(
        self::submissions_table(),
        array(
            'form_id' => absint($form_id),
            'response_data' => $response_data,
            'status' => $status,
            'submitted_at' => current_time('mysql'),
        ),
        array('%d', '%s', '%s', '%s')
    );

    return $inserted === false ? false : (int) $wpdb->insert_id;
}

public static function update_submission_status($submission_id, $status)
{
    global $wpdb;

    $allowed_statuses = array(
        'received',
        'checkout_started',
        'pending',
        'paid',
        'rejected',
    );

    if (
        absint($submission_id) < 1 ||
        !in_array($status, $allowed_statuses, true)
    ) {
        return false;
    }

    return $wpdb->update(
        self::submissions_table(),
        array('status' => $status),
        array('id' => absint($submission_id)),
        array('%s'),
        array('%d')
    );
}

    public static function get_submissions($form_id)
    {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    s.*,
                    o.status AS order_status,
                    o.payment_id AS order_payment_id
                FROM " . self::submissions_table() . " s
                LEFT JOIN " . $wpdb->prefix . "bpf_orders o
                    ON o.submission_id = s.id
                WHERE s.form_id = %d
                ORDER BY s.submitted_at DESC",
                absint($form_id)
            )
        );


    }

    public static function get_payment_submissions($form_id)
{
    global $wpdb;

    $submissions = self::submissions_table();
    $orders = $wpdb->prefix . 'bpf_orders';

    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT
                s.*,
                o.status AS order_status,
                o.payment_id AS order_payment_id
            FROM {$submissions} s
            INNER JOIN {$orders} o
                ON o.submission_id = s.id
            WHERE s.form_id = %d
            AND o.payment_id IS NOT NULL
            AND o.payment_id <> ''
            ORDER BY s.submitted_at DESC",
            absint($form_id)
        )
    );
}

    public static function get_submission_counts($form_ids)
{
    global $wpdb;

    if (empty($form_ids)) {
        return array();
    }

    $form_ids = array_map('absint', $form_ids);
    $placeholders = implode(',', array_fill(0, count($form_ids), '%d'));

    $submissions = self::submissions_table();
    $forms = self::table();
    $orders = $wpdb->prefix . 'bpf_orders';

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT s.form_id, COUNT(*) AS total
            FROM {$submissions} s
            INNER JOIN {$forms} f ON f.id = s.form_id
            LEFT JOIN {$orders} o ON o.submission_id = s.id
            WHERE s.form_id IN ($placeholders)
            AND (
                (
                    JSON_VALID(f.form_schema) = 1
                    AND JSON_UNQUOTE(
                        JSON_EXTRACT(f.form_schema, '$.settings.purchase.enabled')
                    ) = 'true'
                    AND o.payment_id IS NOT NULL
                    AND o.payment_id <> ''
                )
                OR
                (
                    (
                        JSON_VALID(f.form_schema) = 0
                        OR JSON_UNQUOTE(
                            JSON_EXTRACT(f.form_schema, '$.settings.purchase.enabled')
                        ) <> 'true'
                        OR JSON_EXTRACT(f.form_schema, '$.settings.purchase.enabled') IS NULL
                    )
                )
            )
            GROUP BY s.form_id",
            $form_ids
        )
    );

    $counts = array();

    foreach ($results as $result) {
        $counts[absint($result->form_id)] = absint($result->total);
    }

    return $counts;
}

    public static function get_submission($submission_id, $form_id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::submissions_table() . "
                WHERE id = %d AND form_id = %d
                LIMIT 1",
                absint($submission_id),
                absint($form_id)
            )
        );
    }

    public static function insert_submission_file($data)
    {
        global $wpdb;

        $inserted = $wpdb->insert(
            self::files_table(),
            array(
                'submission_id' => absint($data['submission_id']),
                'form_id' => absint($data['form_id']),
                'question_id' => sanitize_key($data['question_id']),
                'stored_name' => sanitize_file_name($data['stored_name']),
                'original_name' => sanitize_file_name($data['original_name']),
                'mime_type' => sanitize_text_field($data['mime_type']),
                'file_size' => absint($data['file_size']),
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s')
        );

        return $inserted === false ? false : (int) $wpdb->insert_id;
    }

    public static function get_submission_files($submission_id)
    {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM " . self::files_table() . " WHERE submission_id = %d ORDER BY id ASC",
                absint($submission_id)
            )
        );
    }

    public static function get_submission_file($file_id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::files_table() . " WHERE id = %d LIMIT 1",
                absint($file_id)
            )
        );
    }

    public static function delete_submission_files($submission_id)
    {
        global $wpdb;

        return $wpdb->delete(
            self::files_table(),
            array('submission_id' => absint($submission_id)),
            array('%d')
        );
    }

    public static function delete_submissions($form_id)
    {
        global $wpdb;

        $submission_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT id FROM " . self::submissions_table() . " WHERE form_id = %d",
                absint($form_id)
            )
        );

        foreach ($submission_ids as $submission_id) {
            $files = self::get_submission_files($submission_id);

            foreach ($files as $file) {
                BPF_File_Storage::delete($file->stored_name);
            }

            self::delete_submission_files($submission_id);
        }

        return $wpdb->delete(
            self::submissions_table(),
            array('form_id' => absint($form_id)),
            array('%d')
        );
    }

    public static function get_submission_by_id($submission_id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::submissions_table() . " WHERE id = %d LIMIT 1",
                absint($submission_id)
            )
        );
    }

    public static function delete($id)
    {
        global $wpdb;

        self::delete_submissions($id);

        return $wpdb->delete(
            self::table(),
            array('id' => absint($id)),
            array('%d')
        );
    }
}