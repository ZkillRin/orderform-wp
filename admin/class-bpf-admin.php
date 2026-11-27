<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menu'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_bpf_access_file', array('BPF_File_Storage', 'serve_file'));

        BPF_Admin_Forms::register_hooks();
        BPF_Admin_Editor::register_hooks();
        BPF_Admin_Products::register_hooks();
    }

    public static function register_menu()
    {
        add_menu_page(
            __('Bakpak Forms', 'bakpak-forms'),
            __('Bakpak Forms', 'bakpak-forms'),
            'manage_options',
            'bakpak-forms',
            array('BPF_Admin_Forms', 'render_page'),
            'dashicons-feedback',
            25
        );

        add_submenu_page(
    'bakpak-forms',
    __('Productos', 'bakpak-forms'),
    __('Productos', 'bakpak-forms'),
    'manage_options',
    'bpf-products',
    array('BPF_Admin_Products', 'render_page')
);

        add_submenu_page(
    'bakpak-forms',
    __('Compras', 'bakpak-forms'),
    __('Compras', 'bakpak-forms'),
    'manage_options',
    'bpf-orders',
    array('BPF_Admin_Orders', 'render_page')
);
    }

    public static function enqueue_assets($hook)
    {
        $page = isset($_GET['page'])
    ? sanitize_key(wp_unslash($_GET['page']))
    : '';

if ($page === 'bpf-orders') {
    $css_path = BPF_PLUGIN_DIR . 'admin/css/bpf-orders.css';

    wp_enqueue_style(
        'bpf-admin-orders',
        BPF_PLUGIN_URL . 'admin/css/bpf-orders.css',
        array(),
        file_exists($css_path)
            ? (string) filemtime($css_path)
            : BPF_VERSION
    );

    return;
}

if ($page !== 'bakpak-forms') {
    return;
}

        wp_enqueue_style(
            'bpf-admin',
            BPF_PLUGIN_URL . 'admin/css/bpf-admin.css',
            array(),
            bpf_asset_version('admin/css/bpf-admin.css')
        );

        $action = isset($_GET['action'])
            ? sanitize_key(wp_unslash($_GET['action']))
            : '';

        if ($action === 'builder') {
            wp_enqueue_media();

            wp_enqueue_style(
                'bpf-builder',
                BPF_PLUGIN_URL . 'admin/css/bpf-builder.css',
                array('bpf-admin'),
                bpf_asset_version('admin/css/bpf-builder.css')
            );

            wp_enqueue_script(
                'bpf-form-builder',
                BPF_PLUGIN_URL . 'admin/js/bpf-form-builder.js',
                array(),
                bpf_asset_version('admin/js/bpf-form-builder.js'),
                true
            );

            wp_localize_script(
                'bpf-form-builder',
                'BPFBuilder',
                array(
                    'previewCssUrl' => BPF_PLUGIN_URL . 'admin/css/bpf-preview.css?ver=' . bpf_asset_version('admin/css/bpf-preview.css'),
                )
            );
        }
    }
}
