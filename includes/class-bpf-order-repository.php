
<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Order_Repository
{
    private static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_orders';
    }

    private static function items_table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_order_items';
    }

    public static function get_by_id($order_id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . " WHERE id = %d LIMIT 1",
                absint($order_id)
            )
        );
    }

    public static function get_items($order_id)
    {
        global $wpdb;

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM " . self::items_table() . "
                WHERE order_id = %d
                ORDER BY id ASC",
                absint($order_id)
            )
        );
    }


public static function create_order($order_data, $items)
{
    global $wpdb;

    if ($wpdb->query('START TRANSACTION') === false) {
    return false;
}

    $now = current_time('mysql');

    $inserted = $wpdb->insert(
        self::table(),
        array(
            'order_number' => sanitize_text_field($order_data['order_number']),
            'form_id' => absint($order_data['form_id']),
            'submission_id' => !empty($order_data['submission_id'])
                ? absint($order_data['submission_id'])
                : null,
            'status' => 'pending',
            'currency' => 'MXN',
            'subtotal' => $order_data['subtotal'],
            'total' => $order_data['total'],
            'payment_provider' => 'mercado_pago',
            'created_at' => $now,
            'updated_at' => $now,
        ),
        array(
            '%s',
            '%d',
            '%d',
            '%s',
            '%s',
            '%f',
            '%f',
            '%s',
            '%s',
            '%s',
        )
    );

    if ($inserted === false) {
        $wpdb->query('ROLLBACK');
        return false;
    }

    $order_id = (int) $wpdb->insert_id;

    foreach ($items as $item) {
        $item_inserted = $wpdb->insert(
            self::items_table(),
            array(
                'order_id' => $order_id,
                'item_type' => sanitize_key($item['item_type']),
                'product_id' => !empty($item['product_id'])
                    ? absint($item['product_id'])
                    : null,
                'item_name' => sanitize_text_field($item['item_name']),
                'unit_price' => $item['unit_price'],
                'quantity' => absint($item['quantity']),
                'line_total' => $item['line_total'],
                'created_at' => $now,
            ),
            array(
                '%d',
                '%s',
                '%d',
                '%s',
                '%f',
                '%d',
                '%f',
                '%s',
            )
        );

        if ($item_inserted === false) {
            $wpdb->query('ROLLBACK');
            return false;
        }
    }

  
    if ($wpdb->query('COMMIT') === false) {
        $wpdb->query('ROLLBACK');
        return false;
    }

    return $order_id;
}

public static function update_status($order_id, $status, $payment_id = null, $payment_status = null)
{
    global $wpdb;

    $allowed_statuses = array(
        'pending',
        'paid',
        'failed',
        'cancelled',
    );

    if (!in_array($status, $allowed_statuses, true)) {
        return false;
    }

    $data = array(
        'status' => $status,
        'updated_at' => current_time('mysql'),
    );

    $format = array('%s', '%s');

    if ($payment_id !== null) {
        $data['payment_id'] = sanitize_text_field($payment_id);
        $format[] = '%s';
    }

    if ($payment_status !== null) {
        $data['payment_status'] = sanitize_text_field($payment_status);
        $format[] = '%s';
    }

    if ($status === 'paid') {
        $data['paid_at'] = current_time('mysql');
        $format[] = '%s';
    }

    return $wpdb->update(
        self::table(),
        $data,
        array('id' => absint($order_id)),
        $format,
        array('%d')
    );
}
}
