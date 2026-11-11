<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_File_Storage
{
    const MAX_FILE_SIZE = 10485760;

    private static function allowed_mimes()
    {
        return array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        );
    }

    private static function storage_directory()
    {
        $directory = defined('BPF_PRIVATE_UPLOAD_DIR')
            ? BPF_PRIVATE_UPLOAD_DIR
            : dirname(ABSPATH) . DIRECTORY_SEPARATOR . 'bpf-private';

        return untrailingslashit($directory);
    }

    private static function read_head($path, $length)
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        $data = fread($handle, $length);
        fclose($handle);

        return is_string($data) ? $data : '';
    }

    private static function docx_has_document_part($path)
    {
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();

            if ($zip->open($path) !== true) {
                return false;
            }

            $found = $zip->locateName('word/document.xml') !== false;
            $zip->close();

            return $found;
        }

        $content = file_get_contents($path);

        return is_string($content) && strpos($content, 'word/document.xml') !== false;
    }

    private static function content_matches_extension($path, $extension, $expected_mime)
    {
        if (in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)) {
            $info = @getimagesize($path);

            return is_array($info) && isset($info['mime']) && $info['mime'] === $expected_mime;
        }

        if ($extension === 'pdf') {
            return strpos(self::read_head($path, 1024), '%PDF-') !== false;
        }

        if ($extension === 'doc') {
            return self::read_head($path, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";
        }

        if ($extension === 'docx') {
            return self::read_head($path, 4) === "PK\x03\x04" && self::docx_has_document_part($path);
        }

        return false;
    }

    public static function prepare_storage()
    {
        $directory = self::storage_directory();

        if (strpos(wp_normalize_path($directory), wp_normalize_path(ABSPATH)) === 0) {
            return new WP_Error(
                'bpf_public_storage',
                __('Private file storage must be outside the WordPress installation directory.', 'bakpak-forms')
            );
        }

        if (!is_dir($directory) && !wp_mkdir_p($directory)) {
            return new WP_Error(
                'bpf_storage_unavailable',
                __('Private file storage could not be created.', 'bakpak-forms')
            );
        }

        if (!is_writable($directory)) {
            return new WP_Error(
                'bpf_storage_not_writable',
                __('Private file storage is not writable.', 'bakpak-forms')
            );
        }

        return $directory;
    }

    public static function upload($file, $form_id, $question_id, $settings = array())
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            return new WP_Error('bpf_invalid_upload', __('The uploaded file is invalid.', 'bakpak-forms'));
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('bpf_upload_error', __('The file could not be uploaded.', 'bakpak-forms'));
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            return new WP_Error('bpf_invalid_temporary_file', __('The uploaded file is invalid.', 'bakpak-forms'));
        }

        $size = absint($file['size']);

        if ($size < 1 || $size > self::MAX_FILE_SIZE) {
            return new WP_Error('bpf_file_size', __('Files must be smaller than or equal to 10 MB.', 'bakpak-forms'));
        }

        $original_name = sanitize_file_name($file['name']);
        $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $allowed_mimes = self::allowed_mimes();

        $extensions = isset($settings['allowed_extensions']) && is_array($settings['allowed_extensions'])
            ? array_intersect($settings['allowed_extensions'], array_keys($allowed_mimes))
            : array_keys($allowed_mimes);

        if (!in_array($extension, $extensions, true)) {
            return new WP_Error('bpf_file_extension', __('This file extension is not allowed.', 'bakpak-forms'));
        }

        if (!isset($allowed_mimes[$extension])) {
            return new WP_Error('bpf_file_type', __('The uploaded file type is not valid.', 'bakpak-forms'));
        }

        if (!self::content_matches_extension($file['tmp_name'], $extension, $allowed_mimes[$extension])) {
            return new WP_Error('bpf_file_mime', __('The uploaded file content does not match its extension.', 'bakpak-forms'));
        }

        $directory = self::prepare_storage();

        if (is_wp_error($directory)) {
            return $directory;
        }

        $stored_name = wp_generate_uuid4() . '.' . $extension;
        $destination = $directory . DIRECTORY_SEPARATOR . $stored_name;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return new WP_Error('bpf_file_move', __('The uploaded file could not be stored.', 'bakpak-forms'));
        }

        chmod($destination, 0600);

        return array(
            'stored_name' => $stored_name,
            'original_name' => $original_name,
            'mime_type' => $allowed_mimes[$extension],
            'file_size' => $size,
            'question_id' => sanitize_key($question_id),
            'form_id' => absint($form_id),
        );
    }

    public static function get_file_path($stored_name)
    {
        $stored_name = basename($stored_name);

        if (!preg_match('/^[a-f0-9-]{36}\.(jpg|jpeg|png|webp|pdf|doc|docx)$/i', $stored_name)) {
            return false;
        }

        $directory = self::prepare_storage();

        if (is_wp_error($directory)) {
            return false;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $stored_name;

        return is_file($path) ? $path : false;
    }

    public static function delete($stored_name)
    {
        $path = self::get_file_path($stored_name);

        if (!$path) {
            return false;
        }

        return unlink($path);
    }

    public static function serve_file()
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('You are not allowed to access this file.', 'bakpak-forms'),
                '',
                array('response' => 403)
            );
        }

        $file_id = isset($_GET['file_id']) ? absint($_GET['file_id']) : 0;

        if (!$file_id) {
            wp_die(
                esc_html__('Invalid file.', 'bakpak-forms'),
                '',
                array('response' => 400)
            );
        }

        check_admin_referer('bpf_access_file_' . $file_id);

        $file = BPF_Form_Repository::get_submission_file($file_id);

        if (!$file) {
            wp_die(
                esc_html__('File not found.', 'bakpak-forms'),
                '',
                array('response' => 404)
            );
        }

        $path = self::get_file_path($file->stored_name);

        if (!$path) {
            wp_die(
                esc_html__('File not found.', 'bakpak-forms'),
                '',
                array('response' => 404)
            );
        }

        $allowed_mimes = self::allowed_mimes();
        $extension = strtolower(pathinfo($file->stored_name, PATHINFO_EXTENSION));

        if (
            !isset($allowed_mimes[$extension]) ||
            $file->mime_type !== $allowed_mimes[$extension]
        ) {
            wp_die(
                esc_html__('Invalid file type.', 'bakpak-forms'),
                '',
                array('response' => 403)
            );
        }

        if (headers_sent($sent_file, $sent_line)) {
            wp_die(
                esc_html(sprintf('Headers already sent in %s on line %d.', $sent_file, $sent_line)),
                '',
                array('response' => 500)
            );
        }

        @ini_set('display_errors', '0');
        @ini_set('zlib.output_compression', 'Off');

        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $size = filesize($path);
        $inline = in_array($extension, array('jpg', 'jpeg', 'png', 'webp', 'pdf'), true);
        $download_name = str_replace(array('"', "\r", "\n"), '', basename($file->original_name));

        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $allowed_mimes[$extension]);
        header('Content-Length: ' . $size);
        header(
            'Content-Disposition: ' .
            ($inline ? 'inline' : 'attachment') .
            '; filename="' . $download_name . '"'
        );

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            exit;
        }

        while (!feof($handle)) {
            echo fread($handle, 8192);
            flush();
        }

        fclose($handle);
        exit;
    }
}