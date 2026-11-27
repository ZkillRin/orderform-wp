<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Google_Sheets
{
    const TOKEN_URI = 'https://oauth2.googleapis.com/token';
    const API_BASE = 'https://sheets.googleapis.com/v4/spreadsheets/';
    const SCOPE = 'https://www.googleapis.com/auth/spreadsheets';
    const TOKEN_TRANSIENT = 'bpf_google_access_token';
    const BATCH_SIZE = 500;
    const PENDING_LIMIT = 50;

    public static function init()
    {
        add_action('bpf_sync_submission', array(__CLASS__, 'sync_submission'));
        add_action('bpf_sync_pending', array(__CLASS__, 'sync_pending'));
        add_action('admin_post_bpf_sync_sheet', array(__CLASS__, 'handle_sync_all'));

        if (!wp_next_scheduled('bpf_sync_pending')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', 'bpf_sync_pending');
        }
    }

    public static function is_configured()
    {
        return function_exists('openssl_sign') && self::credentials() !== false;
    }

    public static function service_email()
    {
        $credentials = self::credentials();

        return $credentials ? $credentials['client_email'] : '';
    }

    public static function normalize_sheet_id($value)
    {
        $value = trim((string) $value);

        if (preg_match('#/spreadsheets/d/([A-Za-z0-9_-]+)#', $value, $matches)) {
            return substr($matches[1], 0, 100);
        }

        return substr(preg_replace('/[^A-Za-z0-9_-]/', '', $value), 0, 100);
    }

    public static function sheet_url($form)
    {
        return 'https://docs.google.com/spreadsheets/d/' . rawurlencode((string) $form->sheet_id) . '/edit';
    }

    public static function queue_submission($form, $submission_id)
    {
        if (empty($form->sheet_id) || !self::is_configured()) {
            return;
        }

        BPF_Form_Repository::set_submission_sheet_status($submission_id, 'pending');

        wp_schedule_single_event(time(), 'bpf_sync_submission', array(absint($submission_id)));
    }

    public static function sync_submission($submission_id)
    {
        $submission_id = absint($submission_id);
        $submission = BPF_Form_Repository::get_submission_by_id($submission_id);

        if (!$submission) {
            return true;
        }

        $form = BPF_Form_Repository::get_by_id($submission->form_id);

        if (!$form || empty($form->sheet_id) || !self::is_configured()) {
            BPF_Form_Repository::set_submission_sheet_status($submission_id, '');

            return true;
        }

        if (!BPF_Form_Repository::claim_submission_sync($submission_id)) {
            return true;
        }

        $result = self::push_submission($submission, $form);

        if (is_wp_error($result)) {
            BPF_Form_Repository::set_submission_sheet_status($submission_id, 'pending');
            self::log($result->get_error_message());

            return false;
        }

        BPF_Form_Repository::set_submission_sheet_status($submission_id, 'synced');

        return true;
    }

    public static function sync_pending()
    {
        foreach (BPF_Form_Repository::get_pending_submission_ids(self::PENDING_LIMIT) as $submission_id) {
            if (!self::sync_submission($submission_id)) {
                break;
            }
        }
    }

    public static function sync_all($form)
    {
        if (!self::is_configured()) {
            return new WP_Error(
                'bpf_google_credentials',
                __('Google credentials are not configured.', 'bakpak-forms')
            );
        }

        $sheet_id = self::normalize_sheet_id(isset($form->sheet_id) ? $form->sheet_id : '');

        if ($sheet_id === '') {
            return new WP_Error(
                'bpf_google_no_sheet',
                __('This form has no Google Sheet linked.', 'bakpak-forms')
            );
        }

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            return $schema;
        }

        $questions = self::questions($schema);
        $title = self::first_sheet_title($sheet_id);

        if (is_wp_error($title)) {
            return $title;
        }

        $rows = array(self::build_header($questions, $schema));

        foreach (array_reverse(BPF_Form_Repository::get_submissions(absint($form->id))) as $submission) {
            $rows[] = self::build_row($submission, $questions, $schema);
        }

        $cleared = self::request(
            'POST',
            $sheet_id,
            'values/' . rawurlencode(self::quote_title($title)) . ':clear',
            (object) array()
        );

        if (is_wp_error($cleared)) {
            return $cleared;
        }

        $start = 1;

        foreach (array_chunk($rows, self::BATCH_SIZE) as $chunk) {
            $written = self::request(
                'PUT',
                $sheet_id,
                'values/' . rawurlencode(self::range($title, 'A' . $start)),
                array('values' => $chunk),
                array('valueInputOption' => 'RAW')
            );

            if (is_wp_error($written)) {
                return $written;
            }

            $start += count($chunk);
        }

        BPF_Form_Repository::mark_form_submissions_synced(absint($form->id));

        return count($rows) - 1;
    }

    public static function handle_sync_all()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'bakpak-forms'));
        }

        $form_id = isset($_GET['form_id']) ? absint($_GET['form_id']) : 0;

        check_admin_referer('bpf_sync_sheet_' . $form_id);

        $form = BPF_Forms::get_by_id($form_id);

        if (!$form) {
            wp_die(
                esc_html__('Form not found.', 'bakpak-forms'),
                '',
                array('response' => 404)
            );
        }

        $result = self::sync_all($form);
        $notice = 'sheet_synced';

        if (is_wp_error($result)) {
            $notice = 'sheet_error';
            set_transient('bpf_sheet_error_' . $form_id, $result->get_error_message(), 120);
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => 'bakpak-forms',
                    'action' => 'submissions',
                    'form_id' => $form_id,
                    'bpf_notice' => $notice,
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    private static function push_submission($submission, $form)
    {
        $sheet_id = self::normalize_sheet_id($form->sheet_id);

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (is_wp_error($schema)) {
            return $schema;
        }

        $questions = self::questions($schema);
        $title = self::first_sheet_title($sheet_id);

        if (is_wp_error($title)) {
            return $title;
        }

        $check = self::request(
            'GET',
            $sheet_id,
            'values/' . rawurlencode(self::range($title, 'A1:A1'))
        );

        if (is_wp_error($check)) {
            return $check;
        }

        $values = array();

        if (empty($check['values'])) {
            $values[] = self::build_header($questions, $schema);
        }

        $values[] = self::build_row($submission, $questions, $schema);

        $result = self::request(
            'POST',
            $sheet_id,
            'values/' . rawurlencode(self::range($title, 'A1')) . ':append',
            array('values' => $values),
            array(
                'valueInputOption' => 'RAW',
                'insertDataOption' => 'INSERT_ROWS',
            )
        );

        return is_wp_error($result) ? $result : true;
    }

    private static function first_sheet_title($sheet_id)
    {
        $data = self::request('GET', $sheet_id, '', null, array('fields' => 'sheets.properties.title'));

        if (is_wp_error($data)) {
            return $data;
        }

        if (empty($data['sheets'][0]['properties']['title'])) {
            return new WP_Error(
                'bpf_google_no_sheet',
                __('The spreadsheet has no sheets.', 'bakpak-forms')
            );
        }

        return (string) $data['sheets'][0]['properties']['title'];
    }

    private static function quote_title($title)
    {
        return "'" . str_replace("'", "''", $title) . "'";
    }

    private static function range($title, $cells)
    {
        return self::quote_title($title) . '!' . $cells;
    }

    private static function questions($schema)
    {
        $questions = array();

        $sections = isset($schema['sections']) && is_array($schema['sections'])
            ? $schema['sections']
            : array();

        foreach ($sections as $section) {
            $section_questions = isset($section['questions']) && is_array($section['questions'])
                ? $section['questions']
                : array();

            foreach ($section_questions as $question) {
                $questions[] = $question;
            }
        }

        return $questions;
    }

    private static function build_header($questions, $schema = array())
    {
        $header = array('#', __('Date', 'bakpak-forms'), __('Status', 'bakpak-forms'));

        foreach ($questions as $question) {
            $header[] = self::cell(isset($question['label']) ? $question['label'] : '');
        }

        // Al final para no desplazar las columnas de hojas ya existentes.
        if (BPF_Triage::classify($schema, array()) !== null) {
            $header[] = 'Nivel';
        }

        return $header;
    }

    private static function build_row($submission, $questions, $schema = array())
    {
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
            mysql2date('Y-m-d H:i:s', $submission->submitted_at),
            (string) $submission->status,
        );

        foreach ($questions as $question) {
            if ($question['type'] === 'file_upload') {
                $names = isset($files_by_question[$question['id']])
                    ? $files_by_question[$question['id']]
                    : array();

                $row[] = self::cell(implode(', ', $names));
                continue;
            }

            $answer = isset($data[$question['id']]) ? $data[$question['id']] : null;
            $row[] = self::cell(self::format_answer($question, $answer));
        }

        if (BPF_Triage::classify($schema, array()) !== null) {
            $row[] = BPF_Triage::export_label($schema, $data);
        }

        return $row;
    }

    private static function format_answer($question, $answer)
    {
        if (in_array($question['type'], array('multiple_choice', 'dropdown', 'checkboxes'), true)) {
            $options = isset($question['settings']['options']) ? $question['settings']['options'] : array();
            $selected = is_array($answer) ? $answer : array($answer);
            $labels = array();

            foreach ($options as $index => $option) {
                $option_id = isset($option['id']) ? $option['id'] : $question['id'] . '-option-' . $index;

                if (in_array($option_id, $selected, true) && isset($option['label'])) {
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

    private static function cell($value)
    {
        $value = (string) $value;

        return mb_strlen($value) > 40000 ? mb_substr($value, 0, 40000) : $value;
    }

    private static function credentials()
    {
        static $cache = null;

        if ($cache !== null) {
            return $cache;
        }

        $cache = false;

        if (!defined('BPF_GOOGLE_CREDENTIALS_FILE')) {
            return $cache;
        }

        $path = BPF_GOOGLE_CREDENTIALS_FILE;

        if (!is_string($path) || !is_readable($path)) {
            return $cache;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (!is_array($data) || empty($data['client_email']) || empty($data['private_key'])) {
            return $cache;
        }

        $cache = array(
            'client_email' => (string) $data['client_email'],
            'private_key' => (string) $data['private_key'],
        );

        return $cache;
    }

    private static function access_token()
    {
        $cached = get_transient(self::TOKEN_TRANSIENT);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = self::credentials();

        if (!$credentials || !function_exists('openssl_sign')) {
            return new WP_Error(
                'bpf_google_credentials',
                __('Google credentials are not configured.', 'bakpak-forms')
            );
        }

        $now = time();

        $unsigned = self::base64url(wp_json_encode(array('alg' => 'RS256', 'typ' => 'JWT')))
            . '.'
            . self::base64url(
                wp_json_encode(
                    array(
                        'iss' => $credentials['client_email'],
                        'scope' => self::SCOPE,
                        'aud' => self::TOKEN_URI,
                        'iat' => $now,
                        'exp' => $now + 3600,
                    )
                )
            );

        $signature = '';

        if (!openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            return new WP_Error(
                'bpf_google_sign',
                __('The Google credentials could not be used to sign the request.', 'bakpak-forms')
            );
        }

        $data = self::parse(
            wp_remote_post(
                self::TOKEN_URI,
                array(
                    'timeout' => 15,
                    'body' => array(
                        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                        'assertion' => $unsigned . '.' . self::base64url($signature),
                    ),
                )
            )
        );

        if (is_wp_error($data)) {
            return $data;
        }

        if (empty($data['access_token'])) {
            return new WP_Error(
                'bpf_google_token',
                __('Google did not return an access token.', 'bakpak-forms')
            );
        }

        $ttl = isset($data['expires_in']) ? max(60, (int) $data['expires_in'] - 120) : 1800;

        set_transient(self::TOKEN_TRANSIENT, $data['access_token'], $ttl);

        return $data['access_token'];
    }

    private static function request($method, $sheet_id, $suffix, $body = null, $query = array())
    {
        $token = self::access_token();

        if (is_wp_error($token)) {
            return $token;
        }

        $url = self::API_BASE . rawurlencode($sheet_id);

        if ($suffix !== '') {
            $url .= '/' . $suffix;
        }

        if (!empty($query)) {
            $url = add_query_arg($query, $url);
        }

        $args = array(
            'method' => $method,
            'timeout' => 20,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json',
            ),
        );

        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $result = self::parse(wp_remote_request($url, $args));

        if (is_wp_error($result)) {
            $error_data = $result->get_error_data();

            if (is_array($error_data) && isset($error_data['status']) && (int) $error_data['status'] === 401) {
                delete_transient(self::TOKEN_TRANSIENT);
            }
        }

        return $result;
    }

    private static function parse($response)
    {
        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($data)) {
            $data = array();
        }

        if ($code < 200 || $code >= 300) {
            $message = 'HTTP ' . $code;

            if (isset($data['error']['message'])) {
                $message = (string) $data['error']['message'];
            } elseif (isset($data['error_description'])) {
                $message = (string) $data['error_description'];
            }

            return new WP_Error(
                'bpf_google_http',
                sprintf(__('Google Sheets error: %s', 'bakpak-forms'), $message),
                array('status' => $code)
            );
        }

        return $data;
    }

    private static function base64url($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function log($message)
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[Bakpak Forms] ' . $message);
        }
    }
}