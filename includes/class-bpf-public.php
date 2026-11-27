<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Public
{
    public static function init()
    {
        add_action('init', array(__CLASS__, 'register_rewrite_rules'));
        add_filter('query_vars', array(__CLASS__, 'register_query_vars'));
        add_action('template_redirect', array(__CLASS__, 'render_form'));
    }

    public static function register_rewrite_rules()
    {
        add_rewrite_rule(
            '^forms/([^/]+)/thanks/?$',
            'index.php?bpf_form=$matches[1]&bpf_thanks=1',
            'top'
        );

        add_rewrite_rule(
            '^forms/([^/]+)/?$',
            'index.php?bpf_form=$matches[1]',
            'top'
        );
    }

    public static function register_query_vars($vars)
    {
        $vars[] = 'bpf_form';
        $vars[] = 'bpf_thanks';

        return $vars;
    }

    public static function render_form()
    {
        $slug = get_query_var('bpf_form');

        if (!$slug) {
            return;
        }

        $form = BPF_Forms::get_public_by_slug($slug);

        if (!$form) {
            self::render_not_found();
        }

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            self::render_not_found();
        }

        $products = array();

        $purchase_enabled = !empty($schema['settings']['purchase']['enabled']);
        $products_enabled = !empty($schema['settings']['products']['enabled']);

        if ($purchase_enabled || $products_enabled) {
        $products = BPF_Product_Repository::get_all(false);
        }

        self::enqueue_assets();

        nocache_headers();

        if (get_query_var('bpf_thanks')) {
    $order = null;

        if ($purchase_enabled || isset($_GET['bpf_order_id'])) {
        $order_id_raw = isset($_GET['bpf_order_id'])
    ? wp_unslash($_GET['bpf_order_id'])
    : '';

$token = isset($_GET['bpf_token'])
    ? sanitize_text_field(wp_unslash($_GET['bpf_token']))
    : '';

        if (
            !is_scalar($order_id_raw) ||
            !preg_match('/^[1-9]\d*$/', (string) $order_id_raw) ||
            !preg_match('/^[a-f0-9]{64}$/', $token)
        ) {
            self::render_not_found();
        }

        $order_id = absint($order_id_raw);
        $expected_token = hash_hmac(
            'sha256',
            $order_id . '|' . absint($form->id),
            wp_salt('auth')
        );

        if (!hash_equals($expected_token, $token)) {
            self::render_not_found();
        }

        $order = BPF_Order_Repository::get_by_id($order_id);

        if (
            !$order ||
            absint($order->form_id) !== absint($form->id)
        ) {
            self::render_not_found();
        }
    }

    require BPF_PLUGIN_DIR . 'public/views/thanks.php';
    exit;
}

        require BPF_PLUGIN_DIR . 'public/views/form.php';
        exit;
    }

    private static function render_not_found()
    {
        status_header(404);
        nocache_headers();

        $error_message = __('This form is unavailable or does not exist.', 'bakpak-forms');

        require BPF_PLUGIN_DIR . 'public/views/not-found.php';
        exit;
    }

    private static function enqueue_assets()
    {
        wp_enqueue_style(
            'bpf-preview',
            BPF_PLUGIN_URL . 'admin/css/bpf-preview.css',
            array(),
            bpf_asset_version('admin/css/bpf-preview.css')
        );

        wp_enqueue_style(
            'bpf-public',
            BPF_PLUGIN_URL . 'public/css/bpf-public.css',
            array('bpf-preview'),
            bpf_asset_version('public/css/bpf-public.css')
        );

        wp_enqueue_script(
            'bpf-public',
            BPF_PLUGIN_URL . 'public/js/bpf-public.js',
            array(),
            bpf_asset_version('public/js/bpf-public.js'),
            true
        );
    }
}