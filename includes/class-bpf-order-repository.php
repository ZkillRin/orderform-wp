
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

    public static function get_by_submission_id($submission_id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . " WHERE submission_id = %d ORDER BY id DESC LIMIT 1",
                absint($submission_id)
            )
        );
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


public static function get_by_provider_order_id($provider_order_id)
{
    global $wpdb;

    if (
        !is_string($provider_order_id) ||
        $provider_order_id === ''
    ) {
        return null;
    }

    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM " . self::table() . "
            WHERE provider_order_id = %s
            LIMIT 1",
            sanitize_text_field($provider_order_id)
        )
    );
}

    public static function get_stale_pending($min_age_minutes, $max_age_days, $limit = 20)
    {
        global $wpdb;

        $now = current_time('timestamp');

        $newest = gmdate('Y-m-d H:i:s', $now - (absint($min_age_minutes) * MINUTE_IN_SECONDS));
        $oldest = gmdate('Y-m-d H:i:s', $now - (absint($max_age_days) * DAY_IN_SECONDS));

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . "
                WHERE status = %s
                AND provider_order_id IS NOT NULL
                AND provider_order_id <> ''
                AND created_at < %s
                AND created_at > %s
                ORDER BY created_at ASC
                LIMIT %d",
                'pending',
                $newest,
                $oldest,
                absint($limit)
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


public static function save_idempotency_key($order_id, $idempotency_key)
{
    global $wpdb;

    if (
        absint($order_id) < 1 ||
        !is_string($idempotency_key) ||
        $idempotency_key === '' ||
        strlen($idempotency_key) > 100
    ) {
        return false;
    }

    return $wpdb->update(
        self::table(),
        array(
            'idempotency_key' => sanitize_text_field($idempotency_key),
            'updated_at' => current_time('mysql'),
        ),
        array(
            'id' => absint($order_id),
            'idempotency_key' => null,
        ),
        array('%s', '%s'),
        array('%d', '%s')
    );
}


public static function save_provider_order(
    $order_id,
    $provider_order_id,
    $checkout_url,
    $payment_status
) {
    global $wpdb;

    if (
        absint($order_id) < 1 ||
        !is_string($provider_order_id) ||
        $provider_order_id === '' ||
        !is_string($checkout_url) ||
        $checkout_url === ''
    ) {
        return false;
    }

    $checkout_url = esc_url_raw($checkout_url);
    $parsed_url = wp_parse_url($checkout_url);

    if (!is_array($parsed_url)) {
        return false;
    }

    $host = isset($parsed_url['host'])
        ? strtolower($parsed_url['host'])
        : '';

    $is_mercado_pago_url =
        isset($parsed_url['scheme']) &&
        strtolower($parsed_url['scheme']) === 'https' &&
        (
            $host === 'mercadopago.com.mx' ||
            substr($host, -strlen('.mercadopago.com.mx')) === '.mercadopago.com.mx'
        );

    if (!$is_mercado_pago_url) {
        return false;
    }

    return $wpdb->update(
        self::table(),
        array(
            'provider_order_id' => sanitize_text_field($provider_order_id),
            'checkout_url' => $checkout_url,
            'payment_status' => sanitize_text_field($payment_status),
            'updated_at' => current_time('mysql'),
        ),
        array('id' => absint($order_id)),
        array('%s', '%s', '%s', '%s'),
        array('%d')
    );
}





public static function update_status($order_id, $status, $payment_id = null, $payment_status = null)
{
    global $wpdb;

    $order_id = absint($order_id);

    $allowed_statuses = array(
        'pending',
        'paid',
        'failed',
        'cancelled',
        'expired',
        'refunded',
    );

    if (
        $order_id < 1 ||
        !in_array($status, $allowed_statuses, true)
    ) {
        return false;
    }

    $current_order = self::get_by_id($order_id);

    if (!$current_order) {
        return false;
    }

    // Una orden pagada solo puede pasar a "refunded".
    if ($current_order->status === 'paid' && $status !== 'refunded') {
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
        array(
            'id' => $order_id,
            'status' => $current_order->status,
        ),
        $format,
        array('%d', '%s')
    );
}


}
