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

        BPF_Admin_Forms::register_hooks();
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
    }

    public static function enqueue_assets()
    {
        if (
            !isset($_GET['page']) ||
            sanitize_key(wp_unslash($_GET['page'])) !== 'bakpak-forms'
        ) {
            return;
        }

        wp_enqueue_style(
            'bpf-admin',
            BPF_PLUGIN_URL . 'admin/css/bpf-admin.css',
            array(),
            BPF_VERSION
        );
    }
}