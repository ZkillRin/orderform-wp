<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Reconciler
{
    const HOOK = 'bpf_reconcile_orders';
    const MIN_AGE_MINUTES = 30;
    const MAX_AGE_DAYS = 7;
    const EXPIRE_AFTER_HOURS = 26;
    const BATCH_SIZE = 20;

    public static function init()
    {
        add_action(self::HOOK, array(__CLASS__, 'run'));
        add_action('init', array(__CLASS__, 'schedule'));
    }

    public static function schedule()
    {
        if (!wp_next_scheduled(self::HOOK)) {
            wp_schedule_event(time() + 300, 'hourly', self::HOOK);
        }
    }

    public static function unschedule()
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    public static function run()
    {
        $orders = BPF_Order_Repository::get_stale_pending(
            self::MIN_AGE_MINUTES,
            self::MAX_AGE_DAYS,
            self::BATCH_SIZE
        );

        foreach ($orders as $local_order) {
            try {
                self::reconcile($local_order);
            } catch (Throwable $e) {
                error_log('BPF RECONCILER EXCEPTION: order ID ' . absint($local_order->id) . ' | ' . $e->getMessage());
            }
        }
    }

    private static function reconcile($local_order)
    {
        $order = BPF_Mercado_Pago::get_order((string) $local_order->provider_order_id);

        if (is_wp_error($order)) {
            error_log('BPF RECONCILER: Could not fetch MP order for order ID ' . absint($local_order->id));
            return;
        }

        $status = isset($order['status']) ? sanitize_key($order['status']) : '';

        if ($status === '' || $status === 'created') {
            $age = current_time('timestamp') - strtotime($local_order->created_at);

            if ($age > self::EXPIRE_AFTER_HOURS * HOUR_IN_SECONDS) {
                self::expire_locally($local_order);
            }

            return;
        }

        $result = BPF_Webhook::sync_order($order, $local_order);

        if (is_wp_error($result)) {
            error_log('BPF RECONCILER: Sync failed for order ID ' . absint($local_order->id) . ' | ' . $result->get_error_code());
        }
    }

    private static function expire_locally($local_order)
    {
        $updated = BPF_Order_Repository::update_status(
            $local_order->id,
            'expired',
            null,
            'expired'
        );

        if ($updated === 1) {
            BPF_Form_Repository::update_submission_status(
                absint($local_order->submission_id),
                'rejected'
            );
        }
    }
}