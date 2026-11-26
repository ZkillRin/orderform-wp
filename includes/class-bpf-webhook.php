<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Webhook
{
    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(
            'bakpak-forms/v1',
            '/webhook',
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'handle'),
                'permission_callback' => '__return_true',
            )
        );
    }

    private static function error($code, $message, $status)
    {
        return new WP_Error($code, $message, array('status' => $status));
    }

    private static function ok($message, $order_status, $order_id)
    {
        return new WP_REST_Response(
            array(
                'success' => true,
                'message' => $message,
                'order_id' => $order_id,
                'order_status' => $order_status,
            ),
            200
        );
    }

    public static function handle($request)
    {
        try {
            return self::process($request);
        } catch (Throwable $e) {
            error_log('BPF WEBHOOK EXCEPTION: ' . get_class($e) . ' | ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
            return self::error('bpf_webhook_exception', 'Unexpected error.', 500);
        }
    }

    private static function get_payer_context($local_order)
    {
        $submission = BPF_Form_Repository::get_submission_by_id(
            absint($local_order->submission_id)
        );

        $form = BPF_Form_Repository::get_by_id(
            absint($local_order->form_id)
        );

        if (!$submission || !$form) {
            return null;
        }

        $responses = json_decode($submission->response_data, true);

        if (!is_array($responses)) {
            return null;
        }

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            return null;
        }

        foreach ($schema['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                if (
                    !isset($question['id'], $question['type']) ||
                    $question['type'] !== 'email'
                ) {
                    continue;
                }

                $question_id = sanitize_html_class($question['id']);
                $candidate = isset($responses[$question_id])
                    ? sanitize_email($responses[$question_id])
                    : '';

                if (is_email($candidate)) {
                    return array(
                        'recipient' => $candidate,
                        'form' => $form,
                    );
                }
            }
        }

        return null;
    }

    private static function send_confirmation_email($local_order)
    {
        $context = self::get_payer_context($local_order);

        if (!$context) {
            return false;
        }

        $recipient = $context['recipient'];

        $items = BPF_Order_Repository::get_items($local_order->id);
        $items_html = '';

        foreach ($items as $item) {
            $items_html .= '<tr>
                <td style="padding:10px;border-bottom:1px solid #eee;">'
                . esc_html($item->item_name) .
                '</td>
                <td style="padding:10px;border-bottom:1px solid #eee;">'
                . absint($item->quantity) .
                '</td>
                <td style="padding:10px;border-bottom:1px solid #eee;">$'
                . number_format((float) $item->line_total, 2) .
                ' MXN</td>
            </tr>';
        }

        $order_number = esc_html($local_order->order_number);
        $total = number_format((float) $local_order->total, 2);
        $subject = 'Pago confirmado - ' . $local_order->order_number;

        $message = '
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:30px auto;color:#333;">
            <div style="background:#25400A;padding:25px;text-align:center;color:#fff;">
                <h1 style="margin:0;">¡Pago confirmado!</h1>
            </div>
            <div style="padding:25px;">
                <p>Tu pago se ha acreditado correctamente. Gracias por tu compra.</p>
                <p><strong>Número de orden:</strong> ' . $order_number . '</p>
                <h3>Detalle de tu compra</h3>
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th align="left" style="padding:10px;">Producto</th>
                            <th align="left" style="padding:10px;">Cantidad</th>
                            <th align="left" style="padding:10px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>' . $items_html . '</tbody>
                </table>
                <h2 style="text-align:right;">Total: $' . $total . ' MXN</h2>
                <p>Gracias por confiar en nosotros.</p>
            </div>
        </div>';

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
        );

        $sent = wp_mail($recipient, $subject, $message, $headers);

        if (!$sent) {
            error_log(
                'BPF EMAIL: Could not send confirmation for order ID ' .
                absint($local_order->id)
            );
        }

        return (bool) $sent;
    }

    private static function send_payment_issue_email($local_order, $kind)
    {
        $context = self::get_payer_context($local_order);

        if (!$context) {
            return false;
        }

        $recipient = $context['recipient'];
        $form = $context['form'];

        $base_url = defined('BPF_PUBLIC_URL')
            ? untrailingslashit(esc_url_raw(BPF_PUBLIC_URL))
            : untrailingslashit(home_url());

        $retry_url = esc_url($base_url . '/forms/' . sanitize_title($form->slug) . '/');

        $order_number = esc_html($local_order->order_number);
        $total = number_format((float) $local_order->total, 2);

        if ($kind === 'failed') {
            $subject = 'Tu pago fue rechazado - ' . $local_order->order_number;
            $title = 'Pago rechazado';
            $text = 'Tu banco o Mercado Pago rechazó el pago, por lo que tu registro no quedó completo. No se realizó ningún cargo. Puedes volver a llenar el formulario e intentarlo de nuevo.';
        } else {
            $subject = 'Tu pago no se completó - ' . $local_order->order_number;
            $title = 'Pago no completado';
            $text = 'No recibimos la confirmación de tu pago, por lo que tu registro no quedó completo. Si ves algún cargo en tu tarjeta, normalmente se libera solo en unos días. Puedes volver a llenar el formulario e intentarlo de nuevo.';
        }

        $message = '
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:30px auto;color:#333;">
            <div style="background:#8B1E1E;padding:25px;text-align:center;color:#fff;">
                <h1 style="margin:0;">' . esc_html($title) . '</h1>
            </div>
            <div style="padding:25px;">
                <p>' . esc_html($text) . '</p>
                <p><strong>Número de orden:</strong> ' . $order_number . '</p>
                <p><strong>Monto:</strong> $' . $total . ' MXN</p>
                <p style="text-align:center;margin:30px 0;">
                    <a href="' . $retry_url . '" style="background:#25400A;color:#fff;padding:14px 28px;text-decoration:none;border-radius:6px;display:inline-block;">Volver a intentar</a>
                </p>
            </div>
        </div>';

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
        );

        $sent = wp_mail($recipient, $subject, $message, $headers);

        if (!$sent) {
            error_log(
                'BPF EMAIL: Could not send ' . $kind . ' notice for order ID ' .
                absint($local_order->id)
            );
        }

        return (bool) $sent;
    }

    private static function process($request)
    {
        if (!defined('BPF_MP_WEBHOOK_SECRET') || !BPF_MP_WEBHOOK_SECRET) {
            return self::error('bpf_webhook_secret_missing', 'Webhook secret is not configured.', 500);
        }

        $x_signature = $request->get_header('x-signature');
        $x_request_id = $request->get_header('x-request-id');
        $query_params = $request->get_query_params();
        $body = $request->get_json_params();

        $query_id = isset($query_params['data_id']) ? (string) $query_params['data_id'] : '';
        $body_id = (is_array($body) && isset($body['data']['id'])) ? (string) $body['data']['id'] : '';

        $data_id = $body_id !== '' ? $body_id : $query_id;
        $signature_id = $query_id !== '' ? $query_id : $body_id;

        if (
            !is_string($x_signature) ||
            !is_string($x_request_id) ||
            $x_signature === '' ||
            $x_request_id === '' ||
            $data_id === ''
        ) {
            return self::error('bpf_webhook_headers_missing', 'Required webhook data is missing.', 401);
        }

        $signature_parts = array();

        foreach (explode(',', $x_signature) as $part) {
            $key_value = explode('=', trim($part), 2);

            if (count($key_value) !== 2) {
                continue;
            }

            $signature_parts[trim($key_value[0])] = trim($key_value[1]);
        }

        if (
            empty($signature_parts['ts']) ||
            empty($signature_parts['v1']) ||
            !ctype_digit($signature_parts['ts']) ||
            !preg_match('/^[a-f0-9]{64}$/i', $signature_parts['v1'])
        ) {
            return self::error('bpf_webhook_signature_invalid', 'Invalid webhook signature.', 401);
        }

        $manifest =
            'id:' . strtolower($signature_id) . ';' .
            'request-id:' . $x_request_id . ';' .
            'ts:' . $signature_parts['ts'] . ';';

        $expected_signature = hash_hmac('sha256', $manifest, BPF_MP_WEBHOOK_SECRET);

        if (!hash_equals($expected_signature, strtolower($signature_parts['v1']))) {
            return self::error('bpf_webhook_signature_mismatch', 'Webhook signature verification failed.', 401);
        }

        $order = BPF_Mercado_Pago::get_order($data_id);

        if (is_wp_error($order)) {
            return self::error('bpf_webhook_order_lookup_failed', 'Could not verify the Mercado Pago order.', 502);
        }

        if (!isset($order['id']) || strcasecmp((string) $order['id'], $data_id) !== 0) {
            return self::error('bpf_webhook_order_mismatch', 'Mercado Pago order ID does not match.', 401);
        }

        $provider_order_id = (string) $order['id'];
        $local_order = BPF_Order_Repository::get_by_provider_order_id($provider_order_id);

        if (!$local_order) {
            return self::error('bpf_webhook_local_order_not_found', 'Local order was not found.', 404);
        }

        return self::sync_order($order, $local_order);
    }

    public static function sync_order($order, $local_order)
    {
        if (!is_array($order) || !is_object($local_order)) {
            return self::error('bpf_sync_invalid_data', 'Invalid order data.', 500);
        }

        if (
            !isset($order['external_reference']) ||
            (string) $order['external_reference'] !== (string) $local_order->order_number
        ) {
            return self::error('bpf_webhook_reference_mismatch', 'Order reference does not match.', 409);
        }

        if (
            !isset($order['total_amount']) ||
            !is_numeric($order['total_amount']) ||
            !is_numeric($local_order->total)
        ) {
            return self::error('bpf_webhook_amount_invalid', 'Invalid order amount.', 409);
        }

        $local_total = round((float) $local_order->total, 2);

        if (abs(round((float) $order['total_amount'], 2) - $local_total) > 0.009) {
            return self::error('bpf_webhook_amount_mismatch', 'Order amounts do not match.', 409);
        }

        $mp_currency = '';

        if (isset($order['currency_id'])) {
            $mp_currency = strtoupper(trim((string) $order['currency_id']));
        } elseif (isset($order['currency'])) {
            $mp_currency = strtoupper(trim((string) $order['currency']));
        }

        if ($mp_currency === '' || $mp_currency !== strtoupper(trim((string) $local_order->currency))) {
            return self::error('bpf_webhook_currency_mismatch', 'Order currencies do not match.', 409);
        }

        $order_status = isset($order['status']) ? sanitize_key($order['status']) : '';
        $order_detail = isset($order['status_detail']) ? sanitize_key($order['status_detail']) : '';

        $payments = (
            isset($order['transactions']['payments']) &&
            is_array($order['transactions']['payments'])
        ) ? $order['transactions']['payments'] : array();

        $submission_id = absint($local_order->submission_id);

        if ($local_order->status === 'paid' && $order_status !== 'refunded') {
            BPF_Form_Repository::update_submission_status($submission_id, 'paid');

            return self::ok('Order was already paid.', 'paid', $order['id']);
        }

        switch ($order_status) {

            case 'processed':
                if (
                    !isset($order['total_paid_amount']) ||
                    !is_numeric($order['total_paid_amount'])
                ) {
                    return self::error('bpf_webhook_paid_amount_invalid', 'Invalid paid amount.', 409);
                }

                if (abs(round((float) $order['total_paid_amount'], 2) - $local_total) > 0.009) {
                    return self::error('bpf_webhook_paid_amount_mismatch', 'The paid amount does not match the local order.', 409);
                }

                $accredited_id = null;

                foreach ($payments as $payment) {
                    if (
                        is_array($payment) &&
                        !empty($payment['id']) &&
                        isset($payment['status'], $payment['status_detail']) &&
                        $payment['status'] === 'processed' &&
                        $payment['status_detail'] === 'accredited'
                    ) {
                        $accredited_id = (string) $payment['id'];
                        break;
                    }
                }

                if ($accredited_id === null) {
                    return self::error('bpf_webhook_payment_not_found', 'No accredited payment transaction was found.', 409);
                }

                $result = self::apply_status($local_order, 'paid', $accredited_id, 'accredited', 'paid');

                if (is_wp_error($result)) {
                    return $result;
                }

                if ($result === 'changed') {
                    self::send_confirmation_email($local_order);
                }

                return self::ok('Payment verified and local order updated.', 'paid', $order['id']);

            case 'failed':
                $payment = self::find_payment($payments);

                $result = self::apply_status(
                    $local_order,
                    'failed',
                    $payment ? sanitize_text_field($payment['id']) : null,
                    $payment && isset($payment['status_detail'])
                        ? sanitize_text_field($payment['status_detail'])
                        : $order_detail,
                    'rejected'
                );

                if (is_wp_error($result)) {
                    return $result;
                }

                if ($result === 'changed') {
                    self::send_payment_issue_email($local_order, 'failed');
                }

                return self::ok('Payment was rejected.', 'failed', $order['id']);

            case 'canceled':
            case 'cancelled':
            case 'expired':
                $new_status = ($order_status === 'expired' || $order_detail === 'expired')
                    ? 'expired'
                    : 'cancelled';

                $result = self::apply_status(
                    $local_order,
                    $new_status,
                    null,
                    $order_detail !== '' ? $order_detail : $new_status,
                    'rejected'
                );

                if (is_wp_error($result)) {
                    return $result;
                }

                if ($result === 'changed') {
                    self::send_payment_issue_email($local_order, $new_status);
                }

                return self::ok('Order was ' . $new_status . '.', $new_status, $order['id']);

            case 'refunded':
                $payment = self::find_payment($payments);

                $result = self::apply_status(
                    $local_order,
                    'refunded',
                    $payment ? sanitize_text_field($payment['id']) : null,
                    'refunded',
                    null
                );

                if (is_wp_error($result)) {
                    return $result;
                }

                return self::ok('Order was refunded.', 'refunded', $order['id']);

            case 'processing':
            case 'action_required':
                $payment = self::find_payment($payments);

                if (!$payment) {
                    return self::ok('No payment attempt yet.', $order_status, $order['id']);
                }

                $result = self::apply_status(
                    $local_order,
                    'pending',
                    sanitize_text_field($payment['id']),
                    isset($payment['status_detail'])
                        ? sanitize_text_field($payment['status_detail'])
                        : $order_detail,
                    'pending'
                );

                if (is_wp_error($result)) {
                    return $result;
                }

                return self::ok('Payment is being processed.', 'pending', $order['id']);

            default:
                return self::ok('No change needed.', $order_status, $order['id']);
        }
    }

    private static function find_payment($payments)
    {
        $found = null;

        foreach ((array) $payments as $payment) {
            if (is_array($payment) && !empty($payment['id'])) {
                $found = $payment;
            }
        }

        return $found;
    }

    private static function apply_status(
        $local_order,
        $status,
        $payment_id,
        $payment_detail,
        $submission_status
    ) {
        $result = 'unchanged';

        if ($local_order->status !== $status) {
            $updated = BPF_Order_Repository::update_status(
                $local_order->id,
                $status,
                $payment_id,
                $payment_detail
            );

            if ($updated === false) {
                global $wpdb;

                error_log('BPF WEBHOOK: Order update failed: ' . $wpdb->last_error);

                return self::error('bpf_webhook_order_update_failed', 'Could not update the order.', 500);
            }

            if ($updated === 1) {
                $result = 'changed';
            }
        }

        if ($submission_status !== null) {
            $submission_updated = BPF_Form_Repository::update_submission_status(
                absint($local_order->submission_id),
                $submission_status
            );

            if ($submission_updated === false) {
                error_log('BPF WEBHOOK: Submission update failed for order ID ' . absint($local_order->id));
            }
        }

        return $result;
    }
}