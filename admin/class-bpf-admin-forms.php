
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

        $status_filter = isset($_GET['status'])
            ? sanitize_key(wp_unslash($_GET['status']))
            : '';

        $allowed_statuses = array('', 'draft', 'published', 'closed', 'archived');

        if (!in_array($status_filter, $allowed_statuses, true)) {
            $status_filter = '';
        }

        $forms = BPF_Forms::get_all($status_filter);

        require BPF_PLUGIN_DIR . 'admin/views/forms-list.php';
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
            'restored' => __('Form restored as a draft.', 'bakpak-forms'),
            'created' => __('Form created successfully.', 'bakpak-forms'),
            'updated' => __('Form updated successfully.', 'bakpak-forms'),
            'duplicated' => __('Form duplicated successfully.', 'bakpak-forms'),
            'published' => __('Form published successfully.', 'bakpak-forms'),
            'closed' => __('Form closed successfully.', 'bakpak-forms'),
            'reopened' => __('Form reopened successfully.', 'bakpak-forms'),
            'unpublished' => __('Form unpublished successfully.', 'bakpak-forms'),
            'archived' => __('Form archived successfully.', 'bakpak-forms'),
            'deleted' => __('Form permanently deleted.', 'bakpak-forms'),
            'error' => __('The requested operation could not be completed. Check that the form has a title and at least one valid question before publishing.', 'bakpak-forms'),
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
