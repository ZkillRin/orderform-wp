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
        return BPF_Form_Repository::get_by_id(absint($id));
    }

    public static function get_by_slug($slug)
    {
        return BPF_Form_Repository::get_by_slug($slug);
    }

    public static function get_published_by_slug($slug)
    {
        $form = self::get_by_slug($slug);

        if (!$form || $form->status !== 'published') {
            return false;
        }

        return $form;
    }

    public static function get_public_by_slug($slug)
    {
        $form = self::get_by_slug($slug);

        if (!$form || !in_array($form->status, array('published', 'closed'), true)) {
            return false;
        }

        return $form;
    }

    public static function get_schema($id)
    {
        $form = self::get_by_id($id);

        if (!$form) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        return BPF_Form_Schema::validate($form->form_schema);
    }

    public static function save_schema($id, $schema)
    {
        $id = absint($id);

        if (!self::get_by_id($id)) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $json = BPF_Form_Schema::encode($schema);

        if (is_wp_error($json)) {
            return $json;
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'form_schema' => $json,
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_schema_save_error',
                __('The form structure could not be saved.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function save_builder($id, $title, $description, $schema)
    {
        $id = absint($id);

        if (!self::get_by_id($id)) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        $title = sanitize_text_field($title);
        $description = sanitize_textarea_field($description);

        if ($title === '') {
            return new WP_Error(
                'bpf_empty_title',
                __('Form title is required.', 'bakpak-forms')
            );
        }

        $json = BPF_Form_Schema::encode($schema);

        if (is_wp_error($json)) {
            return $json;
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'title' => $title,
                'description' => $description,
                'form_schema' => $json,
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_builder_save_error',
                __('The form could not be saved.', 'bakpak-forms')
            );
        }

        return true;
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

        $schema = BPF_Form_Schema::encode(
            BPF_Form_Schema::default_schema()
        );

        if (is_wp_error($schema)) {
            return $schema;
        }

        $now = current_time('mysql');

        $data = array(
            'title' => $title,
            'slug' => self::generate_unique_slug($title),
            'description' => $description,
            'form_schema' => $schema,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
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
            'title' => $title,
            'slug' => self::generate_unique_slug($slug, $id),
            'description' => $description,
            'updated_at' => current_time('mysql'),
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

    public static function publish($id)
    {
        $id = absint($id);
        $form = self::get_by_id($id);

        if (!$form) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        if ($form->status === 'archived') {
            return new WP_Error(
                'bpf_form_archived',
                __('Archived forms cannot be published.', 'bakpak-forms')
            );
        }

        if (trim($form->title) === '') {
            return new WP_Error(
                'bpf_empty_title',
                __('A form title is required before publishing.', 'bakpak-forms')
            );
        }

        $schema = self::get_schema($id);

        if (is_wp_error($schema)) {
            return $schema;
        }

        $question_count = 0;

        if (is_array($schema) && !empty($schema['sections'])) {
            foreach ($schema['sections'] as $section) {
                if (empty($section['questions']) || !is_array($section['questions'])) {
                    continue;
                }

                foreach ($section['questions'] as $question) {
                    $label = isset($question['label'])
                        ? trim(wp_strip_all_tags($question['label']))
                        : '';

                    $label_html = isset($question['label_html'])
                        ? trim(wp_strip_all_tags($question['label_html']))
                        : '';

                    if ($label === '' && $label_html === '') {
                        continue;
                    }

                    $question_count++;
                }
            }
        }

        if ($question_count === 0) {
            return new WP_Error(
                'bpf_form_without_questions',
                __('Add at least one question before publishing.', 'bakpak-forms')
            );
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'status' => 'published',
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_publish_error',
                __('The form could not be published.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function close($id)
    {
        $id = absint($id);
        $form = self::get_by_id($id);

        if (!$form) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        if ($form->status !== 'published') {
            return new WP_Error(
                'bpf_form_not_published',
                __('Only published forms can be closed.', 'bakpak-forms')
            );
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'status' => 'closed',
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_close_error',
                __('The form could not be closed.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function reopen($id)
    {
        $id = absint($id);
        $form = self::get_by_id($id);

        if (!$form) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        if ($form->status !== 'closed') {
            return new WP_Error(
                'bpf_form_not_closed',
                __('Only closed forms can be reopened.', 'bakpak-forms')
            );
        }

        $updated = BPF_Form_Repository::update(
            $id,
            array(
                'status' => 'published',
                'updated_at' => current_time('mysql'),
            )
        );

        if ($updated === false) {
            return new WP_Error(
                'bpf_reopen_error',
                __('The form could not be reopened.', 'bakpak-forms')
            );
        }

        return true;
    }

    public static function unpublish($id)
    {
        $id = absint($id);
        $form = self::get_by_id($id);

        if (!$form) {
            return new WP_Error(
                'bpf_form_not_found',
                __('Form not found.', 'bakpak-forms')
            );
        }

        if ($form->status === 'archived') {
            return new WP_Error(
                'bpf_form_archived',
                __('Archived forms cannot be unpublished.', 'bakpak-forms')
            );
        }

        if (!in_array($form->status, array('published', 'closed'), true)) {
            return new WP_Error(
                'bpf_form_not_published',
                __('This form is not published.', 'bakpak-forms')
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
                'bpf_unpublish_error',
                __('The form could not be unpublished.', 'bakpak-forms')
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

        $validated_schema = BPF_Form_Schema::validate(
            $original->form_schema
        );

        if (is_wp_error($validated_schema)) {
            return $validated_schema;
        }

        $schema = BPF_Form_Schema::encode($validated_schema);

        if (is_wp_error($schema)) {
            return $schema;
        }

        $copy_title = sprintf(
            __('%s (Copy)', 'bakpak-forms'),
            $original->title
        );

        $now = current_time('mysql');

        $data = array(
            'title' => $copy_title,
            'slug' => self::generate_unique_slug($copy_title),
            'description' => $original->description,
            'form_schema' => $schema,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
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
                'status' => 'archived',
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