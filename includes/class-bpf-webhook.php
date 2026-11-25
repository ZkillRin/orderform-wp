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

    public static function handle($request)
    {
        try {
            return self::process($request);
        } catch (Throwable $e) {
            error_log('BPF WEBHOOK EXCEPTION: ' . get_class($e) . ' | ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
            return self::error('bpf_webhook_exception', 'Unexpected error.', 500);
        }
    }

    private static function send_confirmation_email($local_order)
{
    $submission = BPF_Form_Repository::get_submission_by_id(
        absint($local_order->submission_id)
    );

    $form = BPF_Form_Repository::get_by_id(
        absint($local_order->form_id)
    );

    if (!$submission || !$form) {
        return false;
    }

    $responses = json_decode($submission->response_data, true);

    if (!is_array($responses)) {
        return false;
    }

    $schema = BPF_Form_Schema::validate($form->form_schema);

    if (is_wp_error($schema)) {
        return false;
    }

    $recipient = '';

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
                $recipient = $candidate;
                break 2;
            }
        }
    }

    if (!$recipient) {
        return false;
    }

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

        $mp_total = round((float) $order['total_amount'], 2);
        $local_total = round((float) $local_order->total, 2);

        if (abs($mp_total - $local_total) > 0.009) {
            return self::error('bpf_webhook_amount_mismatch', 'Order amounts do not match.', 409);
        }

        $mp_currency = '';

        if (isset($order['currency_id'])) {
            $mp_currency = strtoupper(trim((string) $order['currency_id']));
        } elseif (isset($order['currency'])) {
            $mp_currency = strtoupper(trim((string) $order['currency']));
        }

        $local_currency = strtoupper(trim((string) $local_order->currency));

        if ($mp_currency === '' || $mp_currency !== $local_currency) {
            return self::error('bpf_webhook_currency_mismatch', 'Order currencies do not match.', 409);
        }

        $order_status = isset($order['status'])
    ? sanitize_key($order['status'])
    : '';

$order_detail = isset($order['status_detail'])
    ? sanitize_key($order['status_detail'])
    : '';

$payments = isset($order['transactions']['payments'])
    && is_array($order['transactions']['payments'])
        ? $order['transactions']['payments']
        : array();

// No modificar ni degradar una orden que ya fue pagada.
if ($local_order->status === 'paid') {
    BPF_Form_Repository::update_submission_status(
        absint($local_order->submission_id),
        'paid'
    );

    return new WP_REST_Response(
        array(
            'success' => true,
            'message' => 'Order was already paid.',
            'order_id' => $order['id'],
        ),
        200
    );
}

// Pago pendiente: debe existir una transacción real.
if (in_array($order_status, array('processing', 'action_required', 'in_review'), true)) {

    $attempt = null;

    foreach ($payments as $payment) {
        if (
            !is_array($payment) ||
            empty($payment['id']) ||
            empty($payment['status'])
        ) {
            continue;
        }

        if (in_array(
            sanitize_key($payment['status']),
            array('processing', 'action_required', 'in_review'),
            true
        )) {
            $attempt = $payment;
            break;
        }
    }

    if ($attempt) {
        $payment_id = sanitize_text_field($attempt['id']);

        $payment_detail = isset($attempt['status_detail'])
            ? sanitize_text_field($attempt['status_detail'])
            : $order_detail;

        $updated = BPF_Order_Repository::update_status(
            $local_order->id,
            'pending',
            $payment_id,
            $payment_detail
        );

        if ($updated === false) {
            return self::error(
                'bpf_webhook_pending_update_failed',
                'Could not update the pending order.',
                500
            );
        }

        $submission_updated = BPF_Form_Repository::update_submission_status(
            absint($local_order->submission_id),
            'pending'
        );

        if ($submission_updated === false) {
            return self::error(
                'bpf_webhook_submission_update_failed',
                'Could not update the pending submission.',
                500
            );
        }

        return new WP_REST_Response(
            array(
                'success' => true,
                'message' => 'Payment is being processed.',
                'order_status' => 'pending',
            ),
            200
        );
    }
}

// Pago rechazado: requiere una transacción identificable.
if ($order_status === 'failed') {

    $attempt = null;

    foreach ($payments as $payment) {
        if (
            !is_array($payment) ||
            empty($payment['id']) ||
            !isset($payment['status']) ||
            $payment['status'] !== 'failed'
        ) {
            continue;
        }

        $attempt = $payment;
        break;
    }

    if ($attempt) {
        $payment_id = sanitize_text_field($attempt['id']);

        $payment_detail = isset($attempt['status_detail'])
            ? sanitize_text_field($attempt['status_detail'])
            : $order_detail;

        $updated = BPF_Order_Repository::update_status(
            $local_order->id,
            'failed',
            $payment_id,
            $payment_detail
        );

        if ($updated === false) {
            return self::error(
                'bpf_webhook_failed_update_error',
                'Could not update the failed order.',
                500
            );
        }

        $submission_updated = BPF_Form_Repository::update_submission_status(
            absint($local_order->submission_id),
            'rejected'
        );

        if ($submission_updated === false) {
            return self::error(
                'bpf_webhook_submission_update_failed',
                'Could not update the rejected submission.',
                500
            );
        }

        return new WP_REST_Response(
            array(
                'success' => true,
                'message' => 'Payment was rejected.',
                'order_status' => 'rejected',
            ),
            200
        );
    }
}

// Una orden creada sin transacción real no es una inscripción.
if (
    $order_status !== 'processed' ||
    $order_detail !== 'accredited'
) {
    return new WP_REST_Response(
        array(
            'success' => true,
            'message' => 'No accredited payment attempt yet.',
            'order_status' => $order_status,
        ),
        200
    );
}

        if (!isset($order['total_paid_amount']) || !is_numeric($order['total_paid_amount'])) {
            return self::error('bpf_webhook_paid_amount_invalid', 'Invalid paid amount.', 409);
        }

        $paid_total = round((float) $order['total_paid_amount'], 2);

        if (abs($paid_total - $local_total) > 0.009) {
            return self::error('bpf_webhook_paid_amount_mismatch', 'The paid amount does not match the local order.', 409);
        }

        if (empty($order['transactions']['payments']) || !is_array($order['transactions']['payments'])) {
            return self::error('bpf_webhook_payments_missing', 'No payment transactions were found.', 409);
        }

        $accredited_payment_id = null;

        foreach ($order['transactions']['payments'] as $payment) {
            if (
                isset($payment['id'], $payment['status'], $payment['status_detail']) &&
                $payment['id'] !== '' &&
                $payment['status'] === 'processed' &&
                $payment['status_detail'] === 'accredited'
            ) {
                $accredited_payment_id = (string) $payment['id'];
                break;
            }
        }

        if ($accredited_payment_id === null) {
            return self::error('bpf_webhook_payment_not_found', 'No accredited payment transaction was found.', 409);
        }

        if ($local_order->status === 'paid') {
            return new WP_REST_Response(
                array(
                    'success' => true,
                    'message' => 'Order was already paid.',
                    'order_id' => $order['id'],
                ),
                200
            );
        }

       $updated = BPF_Order_Repository::update_status(
    $local_order->id,
    'paid',
    $accredited_payment_id,
    'accredited'
);

if ($updated === false) {
    global $wpdb;

    error_log(
        'BPF WEBHOOK: Order update failed: ' .
        $wpdb->last_error
    );

    return self::error(
        'bpf_webhook_order_update_failed',
        'Could not update the paid order.',
        500
    );
}

$submission_updated = BPF_Form_Repository::update_submission_status(
    absint($local_order->submission_id),
    'paid'
);

if ($submission_updated === false) {
    return self::error(
        'bpf_webhook_submission_update_failed',
        'Could not update the paid submission.',
        500
    );
}

        $email_sent = self::send_confirmation_email($local_order);

if (!$email_sent) {
    error_log(
        'BPF WEBHOOK: Confirmation email failed for order ID ' .
        absint($local_order->id)
    );
}

        return new WP_REST_Response(
            array(
                'success' => true,
                'message' => 'Payment verified and local order updated.',
                'order_id' => $order['id'],
                'payment_id' => $accredited_payment_id,
                'order_status' => 'paid',
            ),
            200
        );
    }
}