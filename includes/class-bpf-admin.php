<?php

if (!defined('ABSPATH')) {
    exit;
}


class BPF_Admin
{
  
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menu'));
    }

    public static function register_menu()
    {
        add_menu_page(
            __('Bakpak Forms', 'bakpak-forms'),
            __('Bakpak Forms', 'bakpak-forms'),
            'manage_options',
            'bakpak-forms',
            array(__CLASS__, 'render_page'),
            'dashicons-feedback',
            25
        );
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Bakpak Forms', 'bakpak-forms'); ?></h1>

            <p>
                <?php
                esc_html_e(
                    'Welcome to Bakpak Forms. Your form management workspace will be available here.',
                    'bakpak-forms'
                );
                ?>
            </p>
        </div>
        <?php
    }
}
