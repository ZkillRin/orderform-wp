<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Admin_Editor
{
    public static function register_hooks()
    {
        add_action(
            'admin_post_bpf_save_schema',
            array(__CLASS__, 'handle_save')
        );
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You are not allowed to access this page.', 'bakpak-forms')
            );
        }

        $form_id = isset($_GET['form_id'])
            ? absint(wp_unslash($_GET['form_id']))
            : 0;

        $form = BPF_Forms::get_by_id($form_id);

        if (!$form) {
            wp_die(
                esc_html__('Form not found.', 'bakpak-forms')
            );
        }

        $schema = BPF_Forms::get_schema($form_id);

        if (is_wp_error($schema)) {
            wp_die(
                esc_html($schema->get_error_message())
            );
        }

        $notice = isset($_GET['bpf_notice'])
            ? sanitize_key(wp_unslash($_GET['bpf_notice']))
            : '';

        $notices = array(
                        'schema_saved' => array(
                'success',
                __('Formulario guardado correctamente.', 'bakpak-forms'),
            ),
            'schema_error' => array(
                'error',
                __('No se pudo guardar el formulario. Revisa la configuración e inténtalo de nuevo.', 'bakpak-forms'),
            ),
        );

        if (isset($notices[$notice])) {
            printf(
                '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
                esc_attr($notices[$notice][0]),
                esc_html($notices[$notice][1])
            );
        }

        require BPF_PLUGIN_DIR . 'admin/views/form-builder.php';
    }

    public static function handle_save()
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You are not allowed to perform this action.', 'bakpak-forms')
            );
        }

        $form_id = isset($_POST['form_id'])
            ? absint(wp_unslash($_POST['form_id']))
            : 0;

        check_admin_referer('bpf_save_schema_' . $form_id);

        $schema_json = isset($_POST['schema_json']) && is_string($_POST['schema_json'])
            ? wp_unslash($_POST['schema_json'])
            : '';

        $form_title = isset($_POST['form_title']) && is_string($_POST['form_title'])
            ? wp_unslash($_POST['form_title'])
            : '';

        $form_description = isset($_POST['form_description']) && is_string($_POST['form_description'])
            ? wp_unslash($_POST['form_description'])
            : '';

        if ($schema_json === '') {
            self::redirect($form_id, 'schema_error');
        }

        $result = BPF_Forms::save_builder(
            $form_id,
            $form_title,
            $form_description,
            $schema_json
        );

        if (is_wp_error($result)) {
            self::redirect($form_id, 'schema_error');
        }

        self::redirect($form_id, 'schema_saved');
    }

    private static function redirect($form_id, $notice)
    {
        $url = add_query_arg(
            array(
                'page' => 'bakpak-forms',
                'action' => 'builder',
                'form_id' => absint($form_id),
                'bpf_notice' => $notice,
            ),
            admin_url('admin.php')
        );

        wp_safe_redirect($url);
        exit;
    }
}
