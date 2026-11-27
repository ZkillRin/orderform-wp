<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Public_Submission
{
    public static function init()
    {
        add_action('admin_post_nopriv_bpf_submit_form', array(__CLASS__, 'handle'));
        add_action('admin_post_bpf_submit_form', array(__CLASS__, 'handle'));
    }

    public static function service_fee_config()
    {
        if (!defined('BPF_MP_FEE_PERCENT')) {
            return null;
        }

        $percent = (float) BPF_MP_FEE_PERCENT;

        $fixed = defined('BPF_MP_FEE_FIXED')
            ? (float) BPF_MP_FEE_FIXED
            : 0.0;

        $iva = defined('BPF_MP_FEE_IVA')
            ? (float) BPF_MP_FEE_IVA
            : 16.0;

        if (
            $percent < 0 || $percent > 20 ||
            $fixed < 0 || $fixed > 100 ||
            $iva < 0 || $iva > 30 ||
            ($percent <= 0 && $fixed <= 0)
        ) {
            return null;
        }

        return array(
            'percent' => $percent,
            'fixed' => $fixed,
            'iva' => $iva,
            'label' => 'Cargo por servicio',
        );
    }

    private static function service_fee_cents($base_cents)
    {
        $config = self::service_fee_config();

        if (!$config || $base_cents < 1) {
            return 0;
        }

        $factor = 1 + ($config['iva'] / 100);
        $denominator = 1 - (($config['percent'] / 100) * $factor);

        if ($denominator <= 0) {
            return 0;
        }

        $total = (($base_cents / 100) + ($config['fixed'] * $factor)) / $denominator;
        $total_cents = (int) ceil(round($total * 100, 6));

        return max(0, $total_cents - (int) $base_cents);
    }

    public static function service_fee_for($base_price)
    {
        return self::service_fee_cents((int) round((float) $base_price * 100)) / 100;
    }

    public static function handle()
    {
        $is_ajax = !empty($_POST['bpf_ajax']);
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

        $nonce = isset($_POST['bpf_submission_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['bpf_submission_nonce']))
            : '';

        if (!$form_id || !wp_verify_nonce($nonce, 'bpf_submit_form_' . $form_id)) {
            self::fail(
                __('Your session expired. Please reload the page and try again.', 'bakpak-forms'),
                $is_ajax,
                403
            );
        }

        $form = BPF_Form_Repository::get_by_id($form_id);

        if (!$form) {
            self::fail(__('This form is unavailable.', 'bakpak-forms'), $is_ajax, 404);
        }

        if (!empty($_POST['bpf_website'])) {
            self::succeed($form, $is_ajax);
        }

        $public = BPF_Forms::get_public_by_slug($form->slug);

        if (!$public || $public->status === 'closed') {
            self::fail(
                __('This form is no longer accepting responses.', 'bakpak-forms'),
                $is_ajax,
                403
            );
        }

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            self::fail(__('This form is unavailable.', 'bakpak-forms'), $is_ajax, 500);
        }

        $submitted = isset($_POST['responses']) && is_array($_POST['responses'])
            ? wp_unslash($_POST['responses'])
            : array();

        $responses = self::validate_responses($schema, $submitted);

        if (is_wp_error($responses)) {
            self::fail($responses->get_error_message(), $is_ajax, 422);
        }

                $cart_items = array();

        $purchase_enabled = !empty($schema['settings']['purchase']['enabled']);

        $products_enabled = !empty($schema['settings']['products']['enabled']);

        if ($purchase_enabled || $products_enabled) {
            $selected_products = isset($_POST['selected_products'])
                && is_array($_POST['selected_products'])
                    ? wp_unslash($_POST['selected_products'])
                    : array();

            $product_quantities = isset($_POST['product_quantities'])
                && is_array($_POST['product_quantities'])
                    ? wp_unslash($_POST['product_quantities'])
                    : array();

            $selected_items = array();

            foreach ($selected_products as $product_id_raw) {
                if (
                    !is_scalar($product_id_raw) ||
                    !preg_match('/^[1-9]\d*$/', (string) $product_id_raw)
                ) {
                    self::fail(
                        __('One of the selected products is invalid.', 'bakpak-forms'),
                        $is_ajax,
                        422
                    );
                }

                $product_id = absint($product_id_raw);

                if (isset($selected_items[$product_id])) {
                    self::fail(
                        __('A product was selected more than once.', 'bakpak-forms'),
                        $is_ajax,
                        422
                    );
                }

                $quantity_raw = isset($product_quantities[$product_id])
                    ? $product_quantities[$product_id]
                    : '';

                if (
                    !is_scalar($quantity_raw) ||
                    !preg_match('/^[1-9]\d*$/', (string) $quantity_raw)
                ) {
                    self::fail(
                        __('Please enter a valid product quantity.', 'bakpak-forms'),
                        $is_ajax,
                        422
                    );
                }

                $selected_items[$product_id] = array(
                    'product_id' => $product_id,
                    'quantity' => absint($quantity_raw),
                );
            }

            if (!empty($selected_items)) {
                $cart_items = BPF_Product_Repository::validate_cart_items(
                    array_values($selected_items)
                );

                if (is_wp_error($cart_items)) {
                    self::fail(
                        $cart_items->get_error_message(),
                        $is_ajax,
                        422
                    );
                }
            }
        }

        // Hay pago si el formulario cobra inscripción o si eligieron productos.
        $payment_required = $purchase_enabled || !empty($cart_items);

        $payer_email = '';

        if ($payment_required) {
            $email_question_ids = array();

            foreach ($schema['sections'] as $section) {
                foreach ($section['questions'] as $question) {
                    if (isset($question['type']) && $question['type'] === 'email') {
                        $email_question_ids[] = sanitize_html_class($question['id']);
                    }
                }
            }

            if (count($email_question_ids) !== 1) {
                self::fail(
                    __('The form must contain exactly one email field to accept payments.', 'bakpak-forms'),
                    $is_ajax,
                    422
                );
            }

            $email_question_id = $email_question_ids[0];

            $payer_email = isset($responses[$email_question_id])
                ? $responses[$email_question_id]
                : '';

            if (!is_email($payer_email)) {
                self::fail(
                    __('Please provide a valid email address to continue with the payment.', 'bakpak-forms'),
                    $is_ajax,
                    422
                );
            }
        }

        $file_fingerprint = self::file_fingerprint($schema);

        $fingerprint = 'bpf_dup_' . md5(
            $form_id . '|' .
            wp_json_encode($responses) . '|' .
            wp_json_encode($file_fingerprint) . '|' .
            wp_json_encode($cart_items) . '|' .
            self::client_ip()
        );

        $existing_order_id = get_transient($fingerprint);

        if ($existing_order_id) {
                        if (!$payment_required) {
                self::succeed($form, $is_ajax);
            }

            $existing_order = BPF_Order_Repository::get_by_id(
                absint($existing_order_id)
            );

                        if (
                !$existing_order ||
                in_array($existing_order->status, array('failed', 'cancelled', 'expired', 'refunded'), true)
            ) {
                delete_transient($fingerprint);
            } else {
                if (!empty($existing_order->checkout_url)) {
                    self::succeed(
                        $form,
                        $is_ajax,
                        $existing_order->checkout_url
                    );
                }

                $idempotency_key = !empty($existing_order->idempotency_key)
                    ? $existing_order->idempotency_key
                    : wp_generate_uuid4();

                if (empty($existing_order->idempotency_key)) {
                    $key_saved = BPF_Order_Repository::save_idempotency_key(
                        $existing_order->id,
                        $idempotency_key
                    );

                    if ($key_saved !== 1) {
                        self::fail(
                            __('The payment could not be initialized.', 'bakpak-forms'),
                            $is_ajax,
                            500
                        );
                    }
                }

                $existing_items = BPF_Order_Repository::get_items(
                    $existing_order->id
                );

                if (empty($existing_items)) {
                    self::fail(
                        __('The order items could not be retrieved.', 'bakpak-forms'),
                        $is_ajax,
                        500
                    );
                }

                $mp_result = BPF_Mercado_Pago::create_order(
                    array(
                        'order_number' => $existing_order->order_number,
                        'total' => $existing_order->total,
                        'form_slug' => $form->slug,
                        'order_id' => absint($existing_order->id),
                        'form_id' => absint($existing_order->form_id),
                    ),
                    $existing_items,
                    $payer_email,
                    $idempotency_key
                );

                if (is_wp_error($mp_result)) {
                    self::fail(
                        __('We could not connect to the payment service. Please try again.', 'bakpak-forms'),
                        $is_ajax,
                        500
                    );
                }

                $provider_saved = BPF_Order_Repository::save_provider_order(
                    $existing_order->id,
                    $mp_result['provider_order_id'],
                    $mp_result['checkout_url'],
                    $mp_result['payment_status']
                );

                if ($provider_saved !== 1) {
                    self::fail(
                        __('The payment information could not be saved. Please contact support.', 'bakpak-forms'),
                        $is_ajax,
                        500
                    );
                }

                self::succeed(
                    $form,
                    $is_ajax,
                    $mp_result['checkout_url']
                );
            }
        }

           $saved = BPF_Form_Repository::insert_submission(
            $form_id,
            wp_json_encode($responses),
            'received' // El formulario siempre queda recibido; el pago del objeto vive en la orden.
        );

        if (!$saved) {
            self::fail(
                __('Your response could not be saved. Please try again.', 'bakpak-forms'),
                $is_ajax,
                500
            );
        }

        $stored_files = array();

        foreach (self::file_questions($schema) as $question) {
            $qid = sanitize_html_class($question['id']);
            $file = self::get_uploaded_file($qid);

            if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $settings = isset($question['settings']) && is_array($question['settings'])
                ? $question['settings']
                : array();

            $stored = BPF_File_Storage::upload(
                $file,
                $form_id,
                $qid,
                $settings
            );

            if (is_wp_error($stored)) {
                self::cleanup_submission($saved, $stored_files);

                self::fail(
                    $stored->get_error_message(),
                    $is_ajax,
                    422
                );
            }

            $stored_files[] = $stored;

            $file_id = BPF_Form_Repository::insert_submission_file(
                array_merge(
                    $stored,
                    array(
                        'submission_id' => $saved,
                    )
                )
            );

            if (!$file_id) {
                self::cleanup_submission($saved, $stored_files);

                self::fail(
                    __('The uploaded file could not be saved.', 'bakpak-forms'),
                    $is_ajax,
                    500
                );
            }
        }

               if ($payment_required) {
            $order_items = array();

            $registration_cents = 0;

            if ($purchase_enabled) {
                $registration_price = (float) $schema['settings']['purchase']['price'];
                $registration_cents = (int) round($registration_price * 100);

                $order_items[] = array(
                    'item_type' => 'registration',
                    'product_id' => null,
                    'item_name' => 'Inscripción',
                    'unit_price' => number_format($registration_price, 2, '.', ''),
                    'quantity' => 1,
                    'line_total' => number_format($registration_price, 2, '.', ''),
                );
            }

            $subtotal_cents = $registration_cents;

            foreach ($cart_items as $item) {
                $unit_price = (float) $item['unit_price'];
                $quantity = absint($item['quantity']);

                $line_total_cents = (int) round($unit_price * 100) * $quantity;

                $order_items[] = array(
                    'item_type' => 'product',
                    'product_id' => absint($item['product_id']),
                    'item_name' => sanitize_text_field($item['item_name']),
                    'unit_price' => number_format($unit_price, 2, '.', ''),
                    'quantity' => $quantity,
                    'line_total' => number_format($line_total_cents / 100, 2, '.', ''),
                );

                $subtotal_cents += $line_total_cents;
            }

            $subtotal = number_format($subtotal_cents / 100, 2, '.', '');

            $total_cents = $subtotal_cents;
            $fee_cents = self::service_fee_cents($registration_cents);

            if ($fee_cents > 0) {
                $fee_config = self::service_fee_config();
                $fee_amount = number_format($fee_cents / 100, 2, '.', '');

                $order_items[] = array(
                    'item_type' => 'service_fee',
                    'product_id' => null,
                    'item_name' => $fee_config['label'],
                    'unit_price' => $fee_amount,
                    'quantity' => 1,
                    'line_total' => $fee_amount,
                );

                $total_cents += $fee_cents;
            }

            $total = number_format($total_cents / 100, 2, '.', '');

            $order_id = BPF_Order_Repository::create_order(
                array(
                    'order_number' => 'BPF-' . gmdate('YmdHis') . '-' . wp_rand(1000, 9999),
                    'form_id' => $form_id,
                    'submission_id' => $saved,
                    'subtotal' => $subtotal,
                    'total' => $total,
                ),
                $order_items
            );

            if (!$order_id) {
                self::cleanup_submission($saved, $stored_files);

                self::fail(
                    __('The order could not be created. Please try again.', 'bakpak-forms'),
                    $is_ajax,
                    500
                );
            }
        }

        // Correo de "formulario recibido" (con o sin objetos elegidos).
        // Con inscripción cobrada, el correo llega al confirmarse el pago.
        if (!$purchase_enabled) {
            self::send_received_email(
                $form,
                $schema,
                $responses,
                isset($order_items) && $payment_required ? $order_items : array()
            );
        }

     if (!$payment_required) {
            set_transient($fingerprint, 1, 30);
            self::succeed($form, $is_ajax);
        }

        $order = BPF_Order_Repository::get_by_id($order_id);

        if (!$order) {
            self::fail(
                __('The order could not be retrieved.', 'bakpak-forms'),
                $is_ajax,
                500
            );
        }

        $idempotency_key = wp_generate_uuid4();

        $key_saved = BPF_Order_Repository::save_idempotency_key(
            $order_id,
            $idempotency_key
        );

        if ($key_saved !== 1) {
            self::fail(
                __('The payment could not be initialized.', 'bakpak-forms'),
                $is_ajax,
                500
            );
        }

        set_transient($fingerprint, $order_id, 30);

        $mp_result = BPF_Mercado_Pago::create_order(
            array(
                'order_number' => $order->order_number,
                'total' => $order->total,
                'form_slug' => $form->slug,
                'order_id' => absint($order->id),
                'form_id' => absint($order->form_id),
            ),
            $order_items,
            $payer_email,
            $idempotency_key
        );

        if (is_wp_error($mp_result)) {
            self::fail(
                __('We could not connect to the payment service. Please try again.', 'bakpak-forms'),
                $is_ajax,
                500
            );
        }

        $provider_saved = BPF_Order_Repository::save_provider_order(
            $order_id,
            $mp_result['provider_order_id'],
            $mp_result['checkout_url'],
            $mp_result['payment_status']
        );

        if ($provider_saved !== 1) {
            self::fail(
                __('The payment was created, but its information could not be saved. Please contact support.', 'bakpak-forms'),
                $is_ajax,
                500
            );
        }

        self::succeed(
            $form,
            $is_ajax,
            $mp_result['checkout_url']
        );
    }

    private static function validate_responses($schema, $submitted)
    {
        $clean = array();

        $sections = isset($schema['sections']) && is_array($schema['sections'])
            ? $schema['sections']
            : array();

        foreach ($sections as $section) {
            $questions = isset($section['questions']) && is_array($section['questions'])
                ? $section['questions']
                : array();

            foreach ($questions as $question) {
                if (empty($question['id'])) {
                    continue;
                }

                $qid = sanitize_html_class($question['id']);
                $type = isset($question['type']) ? $question['type'] : 'short_text';
                $required = !empty($question['required']);
                $settings = isset($question['settings']) && is_array($question['settings'])
                    ? $question['settings']
                    : array();

                $label = isset($question['label'])
                    ? wp_strip_all_tags($question['label'])
                    : '';

                $raw = isset($submitted[$qid]) ? $submitted[$qid] : null;

                $missing = new WP_Error(
                    'bpf_required',
                    sprintf(
                        __('Please answer the required question: %s', 'bakpak-forms'),
                        $label
                    )
                );

                $invalid = new WP_Error(
                    'bpf_invalid',
                    sprintf(
                        __('The answer to "%s" is not valid.', 'bakpak-forms'),
                        $label
                    )
                );

                switch ($type) {
                    case 'short_text':
                    case 'paragraph':
                        $value = is_string($raw)
                            ? ($type === 'paragraph'
                                ? sanitize_textarea_field($raw)
                                : sanitize_text_field($raw))
                            : '';

                        $max = isset($settings['max_length'])
                            ? absint($settings['max_length'])
                            : 0;

                        if ($max && mb_strlen($value) > $max) {
                            return new WP_Error(
                                'bpf_too_long',
                                sprintf(
                                    __('The answer to "%1$s" exceeds %2$d characters.', 'bakpak-forms'),
                                    $label,
                                    $max
                                )
                            );
                        }

                        if ($required && $value === '') {
                            return $missing;
                        }

                        $clean[$qid] = $value;
                        break;

                    case 'multiple_choice':
                    case 'dropdown':
                        $valid_ids = self::option_ids($settings, $qid);
                        $value = is_string($raw) ? sanitize_text_field($raw) : '';

                        if ($value !== '' && !in_array($value, $valid_ids, true)) {
                            return $invalid;
                        }

                        if ($required && $value === '') {
                            return $missing;
                        }

                        $clean[$qid] = $value;
                        break;

                    case 'checkboxes':
                        $valid_ids = self::option_ids($settings, $qid);
                        $values = array();

                        if (is_array($raw)) {
                            foreach ($raw as $item) {
                                $item = is_string($item)
                                    ? sanitize_text_field($item)
                                    : '';

                                if ($item === '' || !in_array($item, $valid_ids, true)) {
                                    return $invalid;
                                }

                                $values[] = $item;
                            }
                        }

                        $values = array_values(array_unique($values));

                        if ($required && empty($values)) {
                            return $missing;
                        }

                        $clean[$qid] = $values;
                        break;

                    case 'file_upload':
                        $file = self::get_uploaded_file($qid);

                        if ($required && (!$file || $file['error'] === UPLOAD_ERR_NO_FILE)) {
                            return $missing;
                        }

                        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE && $file['error'] !== UPLOAD_ERR_OK) {
                            return new WP_Error(
                                'bpf_upload_error',
                                __('The file could not be uploaded. Please try again.', 'bakpak-forms')
                            );
                        }

                        $clean[$qid] = !empty($file) && $file['error'] === UPLOAD_ERR_OK;
                        break;

                    case 'email':
                        $value = is_string($raw)
                            ? sanitize_email(trim($raw))
                            : '';

                        if ($required && $value === '') {
                            return $missing;
                        }

                        if ($value !== '' && !is_email($value)) {
                            return $invalid;
                        }

                        $clean[$qid] = $value;
                        break;
                }
            }
        }

        return $clean;
    }

    private static function get_uploaded_file($question_id)
    {
        if (
            !isset($_FILES['bpf_files']) ||
            !is_array($_FILES['bpf_files']) ||
            !isset($_FILES['bpf_files']['name'][$question_id])
        ) {
            return null;
        }

        $files = $_FILES['bpf_files'];

        return array(
            'name' => $files['name'][$question_id],
            'type' => isset($files['type'][$question_id]) ? $files['type'][$question_id] : '',
            'tmp_name' => isset($files['tmp_name'][$question_id]) ? $files['tmp_name'][$question_id] : '',
            'error' => isset($files['error'][$question_id]) ? (int) $files['error'][$question_id] : UPLOAD_ERR_NO_FILE,
            'size' => isset($files['size'][$question_id]) ? (int) $files['size'][$question_id] : 0,
        );
    }

    private static function file_questions($schema)
    {
        $file_questions = array();

        $sections = isset($schema['sections']) && is_array($schema['sections'])
            ? $schema['sections']
            : array();

        foreach ($sections as $section) {
            $questions = isset($section['questions']) && is_array($section['questions'])
                ? $section['questions']
                : array();

            foreach ($questions as $question) {
                if (
                    isset($question['type'], $question['id']) &&
                    $question['type'] === 'file_upload'
                ) {
                    $file_questions[] = $question;
                }
            }
        }

        return $file_questions;
    }

    private static function file_fingerprint($schema)
    {
        $fingerprint = array();

        foreach (self::file_questions($schema) as $question) {
            $qid = sanitize_html_class($question['id']);
            $file = self::get_uploaded_file($qid);

            if ($file && $file['error'] === UPLOAD_ERR_OK) {
                $fingerprint[$qid] = array(
                    'name' => sanitize_file_name($file['name']),
                    'size' => absint($file['size']),
                );
            }
        }

        return $fingerprint;
    }

    private static function cleanup_submission($submission_id, $stored_files)
    {
        global $wpdb;

        foreach ($stored_files as $file) {
            BPF_File_Storage::delete($file['stored_name']);
        }

        BPF_Form_Repository::delete_submission_files($submission_id);

        $wpdb->delete(
            $wpdb->prefix . 'bpf_submissions',
            array('id' => absint($submission_id)),
            array('%d')
        );
    }

    private static function option_ids($settings, $qid)
    {
        $options = isset($settings['options']) && is_array($settings['options'])
            ? $settings['options']
            : array();

        $ids = array();

        foreach ($options as $index => $option) {
            $ids[] = isset($option['id'])
                ? sanitize_html_class($option['id'])
                : $qid . '-option-' . $index;
        }

        return $ids;
    }

    private static function client_ip()
    {
        return isset($_SERVER['REMOTE_ADDR'])
            ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
            : '';
    }

    private static function thanks_url($form)
    {
        return home_url('/forms/' . $form->slug . '/thanks/');
    }

    private static function send_received_email($form, $schema, $responses, $order_items)
    {
        $recipient = '';

        foreach ($schema['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                if (!isset($question['id'], $question['type']) || $question['type'] !== 'email') {
                    continue;
                }

                $qid = sanitize_html_class($question['id']);
                $candidate = isset($responses[$qid]) ? sanitize_email($responses[$qid]) : '';

                if (is_email($candidate)) {
                    $recipient = $candidate;
                    break 2;
                }
            }
        }

        if ($recipient === '') {
            return false; // El formulario no tiene correo: no hay a quién escribir.
        }

        $rows = '';
        $total = 0;

        foreach ($order_items as $item) {
            if (!isset($item['item_type']) || $item['item_type'] !== 'product') {
                continue;
            }

            $total += (float) $item['line_total'];

            $rows .= '<tr>'
                . '<td style="padding:10px;border-bottom:1px solid #eee;">' . esc_html($item['item_name']) . '</td>'
                . '<td style="padding:10px;border-bottom:1px solid #eee;">' . absint($item['quantity']) . '</td>'
                . '<td style="padding:10px;border-bottom:1px solid #eee;">$' . number_format((float) $item['line_total'], 2) . ' MXN</td>'
                . '</tr>';
        }

        if ($rows !== '') {
            $objects_html = '<h3>Objetos que elegiste</h3>'
                . '<p>Tu formulario ya quedó registrado. Los objetos se confirman cuando se acredite el pago en Mercado Pago; '
                . 'si todavía no pagas, te llegará otro correo al completarlo.</p>'
                . '<table style="width:100%;border-collapse:collapse;"><thead><tr>'
                . '<th align="left" style="padding:10px;">Objeto</th>'
                . '<th align="left" style="padding:10px;">Cantidad</th>'
                . '<th align="left" style="padding:10px;">Total</th>'
                . '</tr></thead><tbody>' . $rows . '</tbody></table>'
                . '<p style="text-align:right;"><strong>Total: $' . number_format($total, 2) . ' MXN</strong></p>';
        } else {
            $objects_html = '<p>No elegiste ningún objeto, así que no hay ningún pago pendiente.</p>';
        }

        $message = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:30px auto;color:#333;">'
            . '<div style="background:#25400A;padding:25px;text-align:center;color:#fff;">'
            . '<h1 style="margin:0;">¡Recibimos tu formulario!</h1></div>'
            . '<div style="padding:25px;">'
            . '<p>Gracias por enviar <strong>' . esc_html($form->title) . '</strong>. Tus respuestas se guardaron correctamente.</p>'
            . $objects_html
            . '<p>Si tienes dudas, escríbenos por WhatsApp: '
            . '<a href="https://wa.me/5218115249689">+52 1 81 1524 9689</a>.</p>'
            . '</div></div>';

        $sent = wp_mail(
            $recipient,
            'Recibimos tu formulario - ' . $form->title,
            $message,
            array('Content-Type: text/html; charset=UTF-8')
        );

        if (!$sent) {
            error_log('BPF EMAIL: Could not send received email for form ID ' . absint($form->id));
        }

        return (bool) $sent;
    }

    private static function succeed($form, $is_ajax, $redirect_url = '')
    {
        $is_external_redirect = false;

        if ($redirect_url !== '') {
            if (!is_string($redirect_url)) {
                self::fail(
                    __('The payment provider returned an invalid checkout URL.', 'bakpak-forms'),
                    $is_ajax,
                    500
                );
            }

            $redirect_url = esc_url_raw($redirect_url);
            $parsed_url = wp_parse_url($redirect_url);

            $host = isset($parsed_url['host'])
                ? strtolower($parsed_url['host'])
                : '';

            $is_mercado_pago_url =
                is_array($parsed_url) &&
                isset($parsed_url['scheme']) &&
                strtolower($parsed_url['scheme']) === 'https' &&
                (
                    $host === 'mercadopago.com.mx' ||
                    substr($host, -strlen('.mercadopago.com.mx')) === '.mercadopago.com.mx'
                );

            if (!$is_mercado_pago_url) {
                self::fail(
                    __('The payment provider returned an invalid checkout URL.', 'bakpak-forms'),
                    $is_ajax,
                    500
                );
            }

            $is_external_redirect = true;
        } else {
            $redirect_url = self::thanks_url($form);
        }

        if ($is_ajax) {
            wp_send_json_success(
                array(
                    'redirect' => $redirect_url,
                )
            );
        }

        if ($is_external_redirect) {
            wp_redirect($redirect_url);
        } else {
            wp_safe_redirect($redirect_url);
        }

        exit;
    }

    private static function fail($message, $is_ajax, $status = 400)
    {
        if ($is_ajax) {
            wp_send_json_error(array('message' => $message), $status);
        }

        $url = wp_get_referer() ?: home_url('/');
        $url = remove_query_arg('bpf_submission', $url);
        $url = add_query_arg('bpf_submission', 'error', $url);

        wp_safe_redirect($url);
        exit;
    }
}