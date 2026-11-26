<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Mercado_Pago
{
    const API_URL = 'https://api.mercadopago.com/v1/orders';
    const EXPIRATION_TIME = 'PT24H';

    public static function create_order(
        $order,
        $items,
        $payer_email,
        $idempotency_key
    ) {
        if (
            !defined('BPF_MP_ACCESS_TOKEN') ||
            !BPF_MP_ACCESS_TOKEN
        ) {
            return new WP_Error(
                'bpf_mp_missing_token',
                __('Mercado Pago Access Token is not configured.', 'bakpak-forms')
            );
        }

        if (
            !is_array($order) ||
            !is_array($items) ||
            empty($items) ||
            !is_email($payer_email)
        ) {
            return new WP_Error(
                'bpf_mp_invalid_data',
                __('Invalid payment information.', 'bakpak-forms')
            );
        }

        if (
            !is_string($idempotency_key) ||
            $idempotency_key === '' ||
            strlen($idempotency_key) > 128
        ) {
            return new WP_Error(
                'bpf_mp_invalid_idempotency_key',
                __('Invalid payment idempotency key.', 'bakpak-forms')
            );
        }

        if (
            !isset($order['order_number']) ||
            !isset($order['total'])
        ) {
            return new WP_Error(
                'bpf_mp_invalid_order',
                __('The local order is incomplete.', 'bakpak-forms')
            );
        }

        if (!is_numeric($order['total'])) {
            return new WP_Error(
                'bpf_mp_invalid_total',
                __('The order total is invalid.', 'bakpak-forms')
            );
        }

        $total = number_format(
            (float) $order['total'],
            2,
            '.',
            ''
        );

        if ((float) $total <= 0) {
            return new WP_Error(
                'bpf_mp_invalid_total',
                __('The order total must be greater than zero.', 'bakpak-forms')
            );
        }

        $mp_items = array();
        $items_total = 0;

        foreach ($items as $item) {
            if (is_object($item)) {
                $item = (array) $item;
            }

            if (
                !is_array($item) ||
                !isset($item['item_name'], $item['unit_price'], $item['quantity'])
            ) {
                return new WP_Error(
                    'bpf_mp_invalid_item',
                    __('An order item is incomplete.', 'bakpak-forms')
                );
            }

            if (
                !is_numeric($item['unit_price']) ||
                !is_numeric($item['quantity'])
            ) {
                return new WP_Error(
                    'bpf_mp_invalid_item',
                    __('An order item contains invalid numeric values.', 'bakpak-forms')
                );
            }

            $title = sanitize_text_field($item['item_name']);
            $unit_price_value = (float) $item['unit_price'];
            $quantity_value = (float) $item['quantity'];

            if (
                $title === '' ||
                $unit_price_value < 0 ||
                $quantity_value < 1 ||
                floor($quantity_value) !== $quantity_value
            ) {
                return new WP_Error(
                    'bpf_mp_invalid_item',
                    __('An order item contains invalid information.', 'bakpak-forms')
                );
            }

            $unit_price = number_format(
                $unit_price_value,
                2,
                '.',
                ''
            );

            $quantity = (int) $quantity_value;

            $mp_items[] = array(
                'title' => $title,
                'unit_price' => $unit_price,
                'quantity' => $quantity,
            );

            $items_total += (float) $unit_price * $quantity;
        }

        if (abs($items_total - (float) $total) > 0.009) {
            return new WP_Error(
                'bpf_mp_total_mismatch',
                __('The order items do not match the order total.', 'bakpak-forms')
            );
        }

        if (
            empty($order['order_id']) ||
            empty($order['form_id']) ||
            empty($order['form_slug'])
        ) {
            return new WP_Error(
                'bpf_invalid_return_data',
                __('The payment return information is incomplete.', 'bakpak-forms')
            );
        }

        $order_id = absint($order['order_id']);
        $form_id = absint($order['form_id']);

        $token = hash_hmac(
            'sha256',
            $order_id . '|' . $form_id,
            wp_salt('auth')
        );

        $public_url = defined('BPF_PUBLIC_URL')
            ? untrailingslashit(esc_url_raw(BPF_PUBLIC_URL))
            : '';

        $parsed_public_url = wp_parse_url($public_url);

        if (
            !is_array($parsed_public_url) ||
            empty($parsed_public_url['scheme']) ||
            strtolower($parsed_public_url['scheme']) !== 'https' ||
            empty($parsed_public_url['host']) ||
            !empty($parsed_public_url['path']) ||
            !empty($parsed_public_url['query']) ||
            !empty($parsed_public_url['fragment'])
        ) {
            return new WP_Error(
                'bpf_invalid_public_url',
                __('The public return URL is invalid.', 'bakpak-forms')
            );
        }

        $thanks_url = add_query_arg(
            array(
                'bpf_order_id' => $order_id,
                'bpf_token' => $token,
            ),
            $public_url . '/forms/' . sanitize_title($order['form_slug']) . '/thanks/'
        );

        $body = array(
            'type' => 'online',
            'processing_mode' => 'manual',
            'total_amount' => $total,
            'external_reference' => sanitize_text_field(
                $order['order_number']
            ),
            'payer' => array(
                'email' => sanitize_email($payer_email),
            ),
            'items' => $mp_items,
            'expiration_time' => self::EXPIRATION_TIME,
            'config' => array(
                'online' => array(
                    'success_url' => $thanks_url,
                    'failure_url' => $thanks_url,
                    'pending_url' => $thanks_url,
                    'auto_return' => 'approved',
                ),
            ),
        );

        $response = wp_remote_post(
            self::API_URL,
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . BPF_MP_ACCESS_TOKEN,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'X-Idempotency-Key' => $idempotency_key,
                ),
                'body' => wp_json_encode($body),
            )
        );

        if (is_wp_error($response)) {
            return new WP_Error(
                'bpf_mp_connection_error',
                __('Could not connect to Mercado Pago.', 'bakpak-forms')
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = json_decode(
            wp_remote_retrieve_body($response),
            true
        );

        if (
            $status_code < 200 ||
            $status_code >= 300 ||
            !is_array($response_body) ||
            empty($response_body['id']) ||
            empty($response_body['checkout_url'])
        ) {
            return new WP_Error(
                'bpf_mp_api_error',
                __('Mercado Pago could not create the payment order.', 'bakpak-forms'),
                array(
                    'status' => $status_code,
                    'api_error' => isset($response_body['message'])
                        ? sanitize_text_field($response_body['message'])
                        : '',
                )
            );
        }

        return array(
            'provider_order_id' => sanitize_text_field(
                $response_body['id']
            ),
            'checkout_url' => esc_url_raw(
                $response_body['checkout_url']
            ),
            'payment_status' => isset($response_body['status'])
                ? sanitize_text_field($response_body['status'])
                : 'created',
        );
    }

    public static function get_order($provider_order_id)
    {
        if (
            !defined('BPF_MP_ACCESS_TOKEN') ||
            !BPF_MP_ACCESS_TOKEN
        ) {
            return new WP_Error(
                'bpf_mp_token_missing',
                'Mercado Pago access token is not configured.'
            );
        }

        if (
            !is_string($provider_order_id) ||
            $provider_order_id === ''
        ) {
            return new WP_Error(
                'bpf_mp_order_id_invalid',
                'Invalid Mercado Pago order ID.'
            );
        }

        $url = self::API_URL . '/' . rawurlencode(
            $provider_order_id
        );

        $response = wp_remote_get(
            $url,
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . BPF_MP_ACCESS_TOKEN,
                    'Accept' => 'application/json',
                ),
            )
        );

        if (is_wp_error($response)) {
            return new WP_Error(
                'bpf_mp_order_request_failed',
                'Could not retrieve Mercado Pago order.'
            );
        }

        $status_code = wp_remote_retrieve_response_code($response);

        $response_body = json_decode(
            wp_remote_retrieve_body($response),
            true
        );

        if (
            $status_code !== 200 ||
            !is_array($response_body) ||
            empty($response_body['id'])
        ) {
            return new WP_Error(
                'bpf_mp_order_response_invalid',
                'Mercado Pago returned an invalid order response.'
            );
        }

        return $response_body;
    }
}