<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Admin_Forms
{
    public static function register_hooks()
    {
        add_action('admin_post_bpf_restore_form', array(__CLASS__, 'handle_restore'));
        add_action('admin_post_bpf_create_form', array(__CLASS__, 'handle_create'));
        add_action('admin_post_bpf_update_form', array(__CLASS__, 'handle_update'));
        add_action('admin_post_bpf_duplicate_form', array(__CLASS__, 'handle_duplicate'));
        add_action('admin_post_bpf_archive_form', array(__CLASS__, 'handle_archive'));
        add_action('admin_post_bpf_delete_form', array(__CLASS__, 'handle_delete'));
        add_action('admin_post_bpf_publish_form', array(__CLASS__, 'handle_publish'));
        add_action('admin_post_bpf_close_form', array(__CLASS__, 'handle_close'));
        add_action('admin_post_bpf_reopen_form', array(__CLASS__, 'handle_reopen'));
        add_action('admin_post_bpf_unpublish_form', array(__CLASS__, 'handle_unpublish'));
        add_action('admin_post_bpf_export_submissions', array(__CLASS__, 'handle_export_submissions'));
        add_action('admin_post_bpf_export_orders', array('BPF_Admin_Orders', 'handle_export_orders'));
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'bakpak-forms'));
        }

        self::render_notice();

        $action = isset($_GET['action'])
            ? sanitize_key(wp_unslash($_GET['action']))
            : 'list';

        if ($action === 'builder') {
            BPF_Admin_Editor::render_page();
            return;
        }

        if ($action === 'create') {
            $form = null;

            require BPF_PLUGIN_DIR . 'admin/views/form-edit.php';
            return;
        }

        if ($action === 'edit') {
            $form_id = isset($_GET['form_id'])
                ? absint($_GET['form_id'])
                : 0;

            $form = BPF_Forms::get_by_id($form_id);

            if (!$form) {
                wp_die(esc_html__('Form not found.', 'bakpak-forms'));
            }

            require BPF_PLUGIN_DIR . 'admin/views/form-edit.php';
            return;
        }

        if ($action === 'submissions') {
            $form_id = isset($_GET['form_id'])
                ? absint($_GET['form_id'])
                : 0;

            $form = BPF_Forms::get_by_id($form_id);

            if (!$form) {
                wp_die(esc_html__('Form not found.', 'bakpak-forms'));
            }

            require BPF_PLUGIN_DIR . 'admin/views/submissions.php';
            return;
        }

        if ($action === 'view_submission') {
            $form_id = isset($_GET['form_id'])
                ? absint($_GET['form_id'])
                : 0;

            $submission_id = isset($_GET['submission_id'])
                ? absint($_GET['submission_id'])
                : 0;

            $form = BPF_Forms::get_by_id($form_id);

            if (!$form) {
                wp_die(esc_html__('Form not found.', 'bakpak-forms'));
            }

            $submission = BPF_Form_Repository::get_submission(
                $submission_id,
                $form_id
            );

            if (!$submission) {
                wp_die(esc_html__('Submission not found.', 'bakpak-forms'));
            }

            $files = BPF_Form_Repository::get_submission_files($submission_id);

            require BPF_PLUGIN_DIR . 'admin/views/submission-detail.php';
            return;
        }

        $status_filter = isset($_GET['status'])
            ? sanitize_key(wp_unslash($_GET['status']))
            : '';

        $allowed_statuses = array('', 'draft', 'published', 'closed', 'archived');

        if (!in_array($status_filter, $allowed_statuses, true)) {
            $status_filter = '';
        }

        $forms = BPF_Forms::get_all($status_filter);

        $form_ids = array_map(function ($form) {
            return absint($form->id);
        }, $forms);

        $submission_counts = BPF_Form_Repository::get_submission_counts($form_ids);

        require BPF_PLUGIN_DIR . 'admin/views/forms-list.php';
    }

    public static function format_answer($question, $answer)
    {
        if (in_array($question['type'], array('multiple_choice', 'dropdown', 'checkboxes'), true)) {
            $options = isset($question['settings']['options']) ? $question['settings']['options'] : array();
            $selected = is_array($answer) ? $answer : array($answer);
            $labels = array();

            foreach ($options as $index => $option) {
                $option_id = isset($option['id']) ? $option['id'] : $question['id'] . '-option-' . $index;

                if (in_array($option_id, $selected, true)) {
                    $labels[] = $option['label'];
                }
            }

            return implode(', ', $labels);
        }

        if (is_scalar($answer)) {
            return (string) $answer;
        }

        return '';
    }

    public static function handle_export_submissions()
    {
        self::authorize();

        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;

        check_admin_referer('bpf_export_submissions_' . $form_id);

        $form = BPF_Forms::get_by_id($form_id);

        if (!$form) {
            wp_die(
                esc_html__('Form not found.', 'bakpak-forms'),
                '',
                array('response' => 404)
            );
        }

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            $schema = array('sections' => array());
        }

        $questions = array();

        foreach ($schema['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                $questions[] = $question;
            }
        }

        $header = array('#', __('Date', 'bakpak-forms'), __('Status', 'bakpak-forms'));

        $has_triage = BPF_Triage::classify($schema, array()) !== null;

        if ($has_triage) {
            $header[] = 'Nivel';
        }

        foreach ($questions as $question) {
            $header[] = $question['label'];
        }

        $rows = array();
        $purchase_enabled = !empty($schema['settings']['purchase']['enabled']);

$submissions = $purchase_enabled
    ? BPF_Form_Repository::get_payment_submissions($form_id)
    : BPF_Form_Repository::get_submissions($form_id);

$submissions = array_reverse($submissions);

        foreach ($submissions as $submission) {
            $data = json_decode($submission->response_data, true);

            if (!is_array($data)) {
                $data = array();
            }

            $files_by_question = array();

            foreach (BPF_Form_Repository::get_submission_files($submission->id) as $file) {
                $files_by_question[$file->question_id][] = $file->original_name;
            }

            $row = array(
                absint($submission->id),
                BPF_Xlsx_Writer::date_cell($submission->submitted_at),
                (string) (
    $purchase_enabled
        ? (
            isset($submission->order_status)
                ? $submission->order_status
                : ''
        )
        : $submission->status
), 
            );

            if ($has_triage) {
                $row[] = BPF_Triage::export_label($schema, $data);
            }

            foreach ($questions as $question) {
                if ($question['type'] === 'file_upload') {
                    $names = isset($files_by_question[$question['id']])
                        ? $files_by_question[$question['id']]
                        : array();

                    $row[] = implode(', ', $names);
                    continue;
                }

                $answer = isset($data[$question['id']]) ? $data[$question['id']] : null;
                $row[] = self::format_answer($question, $answer);
            }

            $rows[] = $row;
        }

        $path = BPF_Xlsx_Writer::build('Responses', $header, $rows);

        if (is_wp_error($path)) {
            wp_die(esc_html($path->get_error_message()));
        }

        $filename = sanitize_title($form->title);

        if ($filename === '') {
            $filename = 'form-' . $form_id;
        }

        $filename .= '-responses-' . gmdate('Y-m-d') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($path));

        readfile($path);
        unlink($path);
        exit;
    }

    public static function handle_create()
    {
        self::authorize();

        check_admin_referer('bpf_create_form');

        $result = BPF_Forms::create(
            self::get_posted_text('title'),
            self::get_posted_text('description')
        );

        self::redirect(is_wp_error($result) ? 'error' : 'created');
    }

    public static function handle_update()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_update_form_' . $form_id);

        $result = BPF_Forms::update(
            $form_id,
            self::get_posted_text('title'),
            self::get_posted_text('slug'),
            self::get_posted_text('description')
        );

        self::redirect(is_wp_error($result) ? 'error' : 'updated');
    }

    public static function handle_duplicate()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_duplicate_form_' . $form_id);

        $result = BPF_Forms::duplicate($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'duplicated');
    }

    public static function handle_publish()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_publish_form_' . $form_id);

        $result = BPF_Forms::publish($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'published');
    }

    public static function handle_close()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_close_form_' . $form_id);

        $result = BPF_Forms::close($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'closed');
    }

    public static function handle_reopen()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_reopen_form_' . $form_id);

        $result = BPF_Forms::reopen($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'reopened');
    }

    public static function handle_unpublish()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_unpublish_form_' . $form_id);

        $result = BPF_Forms::unpublish($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'unpublished');
    }

    public static function handle_archive()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_archive_form_' . $form_id);

        $result = BPF_Forms::archive($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'archived');
    }

    public static function handle_restore()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_restore_form_' . $form_id);

        $result = BPF_Forms::restore($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'restored');
    }

    public static function handle_delete()
    {
        self::authorize();

        $form_id = self::get_posted_id('form_id');

        check_admin_referer('bpf_delete_form_' . $form_id);

        $result = BPF_Forms::delete($form_id);

        self::redirect(is_wp_error($result) ? 'error' : 'deleted');
    }

    private static function authorize()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'bakpak-forms'));
        }
    }

    private static function get_posted_text($key)
    {
        if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
            return '';
        }

        return wp_unslash($_POST[$key]);
    }

    private static function get_posted_id($key)
    {
        return isset($_POST[$key]) ? absint($_POST[$key]) : 0;
    }

    private static function redirect($notice)
    {
        $url = add_query_arg(
            array(
                'page' => 'bakpak-forms',
                'bpf_notice' => $notice,
            ),
            admin_url('admin.php')
        );

        wp_safe_redirect($url);
        exit;
    }

    private static function render_notice()
    {
        if (!isset($_GET['bpf_notice'])) {
            return;
        }

        $notice = sanitize_key(wp_unslash($_GET['bpf_notice']));

        $messages = array(
            'restored' => __('Formulario restaurado como borrador.', 'bakpak-forms'),
            'created' => __('Formulario creado correctamente.', 'bakpak-forms'),
            'updated' => __('Formulario actualizado correctamente.', 'bakpak-forms'),
            'duplicated' => __('Formulario duplicado correctamente.', 'bakpak-forms'),
            'published' => __('Formulario publicado correctamente.', 'bakpak-forms'),
            'closed' => __('Formulario cerrado correctamente.', 'bakpak-forms'),
            'reopened' => __('Formulario reabierto correctamente.', 'bakpak-forms'),
            'unpublished' => __('Formulario despublicado correctamente.', 'bakpak-forms'),
            'archived' => __('Formulario archivado correctamente.', 'bakpak-forms'),
            'deleted' => __('Formulario eliminado de forma permanente.', 'bakpak-forms'),
            'error' => __('No se pudo completar la operación. Revisa que el formulario tenga título y al menos una pregunta válida antes de publicarlo.', 'bakpak-forms'),
        );

        if (!isset($messages[$notice])) {
            return;
        }

        $type = $notice === 'error' ? 'error' : 'success';

        printf(
            '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
            esc_attr($type),
            esc_html($messages[$notice])
        );
    }
}