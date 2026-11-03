<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Forms
{
    public static function get_all($status = '')
    {
        return BPF_Form_Repository::get_all($status);
    }

    public static function get_by_id($id)
    {
        return BPF_Form_Repository::get_by_id($id);
    }

    public static function create($title, $description = '')
    {
        $title = sanitize_text_field($title);
        $description = sanitize_textarea_field($description);

        if ($title === '') {
            return new WP_Error(
                'bpf_empty_title',
                __('Form title is required.', 'bakpak-forms')
            );
        }

        $now = current_time('mysql');

        $data = array(
            'title'       => $title,
            'slug'        => self::generate_unique_slug($title),
            'description' => $description,
            'form_schema' => wp_json_encode(array()),
            'status'      => 'draft',
            'created_at'  => $now,
            'updated_at'  => $now,
        );

        $form_id = BPF_Form_Repository::insert($data);

        if ($form_id === false) {
            return new WP_Error(
                'bpf_create_error',
                __('The form could not be created.', 'bakpak-forms')
            );
        }

        return $form_id;
    }

    public static function update($id, $title, $slug, $description = '')
    {
        $id = absint($id);

        if (!self::get_by_id($id)) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $title = sanitize_text_field($title);
        $slug = sanitize_title($slug !== '' ? $slug : $title);
        $description = sanitize_textarea_field($description);

        if ($title === '') {
            return new WP_Error(
                'bpf_empty_title',
                __('Form title is required.', 'bakpak-forms')
            );
        }

        $data = array(
            'title'       => $title,
            'slug'        => self::generate_unique_slug($slug, $id),
            'description' => $description,
            'updated_at'  => current_time('mysql'),
        );

        $updated = BPF_Form_Repository::update($id, $data);

        if ($updated === false) {
            return new WP_Error(
                'bpf_update_error',
                __('The form could not be updated.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function duplicate($id)
    {
        $original = self::get_by_id($id);

        if (!$original) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $copy_title = sprintf(
            __('%s (Copy)', 'bakpak-forms'),
            $original->title
        );

        $now = current_time('mysql');

        $data = array(
            'title'       => $copy_title,
            'slug'        => self::generate_unique_slug($copy_title),
            'description' => $original->description,
            'form_schema' => $original->form_schema,
            'status'      => 'draft',
            'created_at'  => $now,
            'updated_at'  => $now,
        );

        $copy_id = BPF_Form_Repository::insert($data);

        if ($copy_id === false) {
            return new WP_Error(
                'bpf_duplicate_error',
                __('The form could not be duplicated.', 'bakpak-forms')
            );
        }

        return $copy_id;
    }

    public static function archive($id)
    {
        $id = absint($id);

        if (!self::get_by_id($id)) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'status'     => 'archived',
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_archive_error',
                __('The form could not be archived.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function restore($id)
{
    $id = absint($id);

    $form = self::get_by_id($id);

    if (!$form || $form->status !== 'archived') {
        return new WP_Error(
            'bpf_form_not_archived',
            __('Archived form not found.', 'bakpak-forms')
        );
    }

    $updated = BPF_Form_Repository::update(
        $id,
        array(
            'status' => 'draft',
            'updated_at' => current_time('mysql'),
        )
    );

    if ($updated === false) {
        return new WP_Error(
            'bpf_restore_error',
            __('The form could not be restored.', 'bakpak-forms')
        );
    }

    return true;
}

    public static function delete($id)
    {
        $id = absint($id);

        if (!self::get_by_id($id)) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $deleted_submissions = BPF_Form_Repository::delete_submissions($id);

        if ($deleted_submissions === false) {
            return new WP_Error(
                'bpf_delete_submissions_error',
                __('Associated submissions could not be deleted.', 'bakpak-forms')
            );
        }

        $deleted_form = BPF_Form_Repository::delete($id);

        if ($deleted_form === false || $deleted_form === 0) {
            return new WP_Error(
                'bpf_delete_error',
                __('The form could not be deleted.', 'bakpak-forms')
            );
        }

        return true;
    }

    private static function generate_unique_slug($source, $exclude_id = 0)
    {
        $base_slug = sanitize_title($source);

        if ($base_slug === '') {
            $base_slug = 'form';
        }

        $slug = $base_slug;
        $suffix = 2;

        while (BPF_Form_Repository::slug_exists($slug, $exclude_id)) {
            $slug = $base_slug . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
