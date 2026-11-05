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

    public static function insert_submission($form_id, $response_data)
    {
        global $wpdb;

        $inserted = $wpdb->insert(
            self::submissions_table(),
            array(
                'form_id' => absint($form_id),
                'response_data' => $response_data,
                'status' => 'received',
                'submitted_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s')
        );

        return $inserted === false ? false : (int) $wpdb->insert_id;
    }

    public static function delete_submissions($form_id)
    {
        global $wpdb;

        return $wpdb->delete(
            self::submissions_table(),
            array('form_id' => absint($form_id)),
            array('%d')
        );
    }

    public static function delete($id)
    {
        global $wpdb;

        return $wpdb->delete(
            self::table(),
            array('id' => absint($id)),
            array('%d')
        );
    }
}
