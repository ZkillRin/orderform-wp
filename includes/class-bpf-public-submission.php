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

        $file_fingerprint = self::file_fingerprint($schema);

        $fingerprint = 'bpf_dup_' . md5(
            $form_id . '|' .
            wp_json_encode($responses) . '|' .
            wp_json_encode($file_fingerprint) . '|' .
            self::client_ip()
        );

        if (get_transient($fingerprint)) {
            self::succeed($form, $is_ajax);
        }

        $saved = BPF_Form_Repository::insert_submission(
            $form_id,
            wp_json_encode($responses)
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

        set_transient($fingerprint, 1, 30);

        self::succeed($form, $is_ajax);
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

    private static function succeed($form, $is_ajax)
    {
        $url = self::thanks_url($form);

        if ($is_ajax) {
            wp_send_json_success(array('redirect' => $url));
        }

        wp_safe_redirect($url);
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
