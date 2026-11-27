<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Form_Schema
{
    const VERSION = 1;
    const MAX_SECTIONS = 50;
    const MAX_QUESTIONS = 200;
    const MAX_OPTIONS = 100;
    const MAX_FILE_SIZE_MB = 10;
    const MAX_FILES = 1;
    const MAX_CATALOG_ITEMS = 50;

    public static function sanitize_rich_text($content)
    {
        if (!is_string($content)) {
            return '';
        }

        $allowed_html = array(
            'strong' => array(),
            'b' => array(),
            'em' => array(),
            'i' => array(),
            'u' => array(),
            'br' => array(),
            'p' => array(),
            'span' => array(
                'class' => true,
            ),
            'a' => array(
                'href' => true,
                'target' => true,
                'rel' => true,
            ),
            'ul' => array(),
            'ol' => array(),
            'li' => array(),
            'img' => array(
                'src' => true,
                'alt' => true,
                'class' => true,
                'width' => true,
                'height' => true,
                'loading' => true,
            ),
        );

        $clean = wp_kses($content, $allowed_html);

        $allowed_classes = array(
    'bpf-text-xs',
    'bpf-text-sm',
    'bpf-text-md',
    'bpf-text-lg',
    'bpf-text-xl',
    'bpf-text-2xl',
    'bpf-content-image',
    'bpf-image-25',
    'bpf-image-50',
    'bpf-image-75',
    'bpf-image-100',
);

        $clean = preg_replace_callback(
            '/\sclass=(["\'])(.*?)\1/i',
            function ($matches) use ($allowed_classes) {
                $classes = preg_split('/\s+/', trim($matches[2]));
                $classes = array_intersect($classes, $allowed_classes);

                if (empty($classes)) {
                    return '';
                }

                return ' class="' . esc_attr(implode(' ', $classes)) . '"';
            },
            $clean
        );

        return trim($clean);
    }

    private static function supported_types()
    {
        return array(
            'short_text',
            'email',
            'paragraph',
            'multiple_choice',
            'checkboxes',
            'dropdown',
            'file_upload',
        );
    }

    private static function allowed_file_extensions()
    {
        return array(
            'jpg',
            'jpeg',
            'png',
            'webp',
            'pdf',
            'doc',
            'docx',
        );
    }

    public static function default_catalog()
    {
        return array(
            'enabled' => false,
            'position' => 'top',
            'title' => '',
            'items' => array(),
        );
    }

    private static function normalize_money($value)
    {
        if (!is_scalar($value)) {
            return '';
        }

        $value = trim((string) $value);

        if (
            $value === '' ||
            !preg_match('/^\d+(?:\.\d{1,2})?$/', $value) ||
            (float) $value > 99999999.99
        ) {
            return '';
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * Informative price list shown on the public form.
     * It is independent from the purchase / Mercado Pago settings.
     */
    private static function normalize_catalog($catalog, &$used_ids)
    {
        $normalized = self::default_catalog();

        if (!is_array($catalog)) {
            return $normalized;
        }

        $normalized['enabled'] = !empty($catalog['enabled']);

        $position = isset($catalog['position'])
            ? sanitize_key($catalog['position'])
            : 'top';

        $normalized['position'] = in_array($position, array('top', 'bottom'), true)
            ? $position
            : 'top';

        $normalized['title'] = isset($catalog['title']) && is_scalar($catalog['title'])
            ? sanitize_text_field((string) $catalog['title'])
            : '';

        $items = isset($catalog['items']) && is_array($catalog['items'])
            ? array_values($catalog['items'])
            : array();

        if (count($items) > self::MAX_CATALOG_ITEMS) {
            return new WP_Error(
                'bpf_too_many_catalog_items',
                __('The price list contains too many items.', 'bakpak-forms')
            );
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $name = isset($item['name']) && is_scalar($item['name'])
                ? sanitize_text_field((string) $item['name'])
                : '';

            if ($name === '') {
                continue;
            }

            $item_id = self::normalize_id(
                isset($item['id']) ? $item['id'] : '',
                'price',
                $used_ids
            );

            if (is_wp_error($item_id)) {
                return $item_id;
            }

            $price = self::normalize_money(
                isset($item['price']) ? $item['price'] : ''
            );

                        $discount = self::normalize_money(
                isset($item['discount']) ? $item['discount'] : ''
            );

            $normalized['items'][] = array(
                'id' => $item_id,
                'name' => $name,
                'price' => $price,
                             'discount' => $discount,
            );
        }

        return $normalized;
    }

    public static function default_schema()
    {
        return array(
            'schema_version' => self::VERSION,
            'settings' => array(
                'submit_label' => __('Submit response', 'bakpak-forms'),
                'rich_text' => array(
                    'title' => '',
                    'description' => '',
                ),
                'catalog' => self::default_catalog(),
            ),
            'sections' => array(),
        );
    }

    public static function validate($schema)
    {
        if (is_string($schema)) {
            $schema = json_decode($schema, true);

            if (json_last_error() !== JSON_ERROR_NONE || !is_array($schema)) {
                return new WP_Error(
                    'bpf_invalid_json',
                    __('The form structure contains invalid JSON.', 'bakpak-forms')
                );
            }
        }

        if (!is_array($schema)) {
            return new WP_Error(
                'bpf_invalid_schema',
                __('The form structure must be an array.', 'bakpak-forms')
            );
        }

        if (empty($schema)) {
            $schema = self::default_schema();
        }

        $version = isset($schema['schema_version'])
            ? absint($schema['schema_version'])
            : self::VERSION;

        if ($version !== self::VERSION) {
            return new WP_Error(
                'bpf_unsupported_schema_version',
                __('The form structure version is not supported.', 'bakpak-forms')
            );
        }

        $settings = isset($schema['settings']) && is_array($schema['settings'])
            ? $schema['settings']
            : array();

        $submit_label = isset($settings['submit_label'])
            ? sanitize_text_field($settings['submit_label'])
            : '';

        if ($submit_label === '') {
            $submit_label = __('Submit response', 'bakpak-forms');
        }

        $rich_text = isset($settings['rich_text']) && is_array($settings['rich_text'])
            ? $settings['rich_text']
            : array();

            $purchase = isset($settings['purchase']) && is_array($settings['purchase'])
    ? $settings['purchase']
    : array();

$purchase_enabled = !empty($purchase['enabled']);

$purchase_price_raw = isset($purchase['price']) && is_scalar($purchase['price'])
    ? trim((string) $purchase['price'])
    : '';

$purchase_price = '';

if ($purchase_enabled) {
    if (
        $purchase_price_raw === '' ||
        !preg_match('/^\d+(?:\.\d{1,2})?$/', $purchase_price_raw) ||
        (float) $purchase_price_raw <= 0 ||
        (float) $purchase_price_raw > 99999999.99
    ) {
        return new WP_Error(
            'bpf_invalid_purchase_price',
            __('The purchase price must be greater than zero and have no more than two decimal places.', 'bakpak-forms')
        );
    }

    $purchase_price = number_format(
        (float) $purchase_price_raw,
        2,
        '.',
        ''
    );
} elseif (
    $purchase_price_raw !== '' &&
    preg_match('/^\d+(?:\.\d{1,2})?$/', $purchase_price_raw)
) {
    $purchase_price = number_format(
        (float) $purchase_price_raw,
        2,
        '.',
        ''
    );
}

        $title_html = self::sanitize_rich_text(
            isset($rich_text['title']) ? $rich_text['title'] : ''
        );

        $description_html = self::sanitize_rich_text(
            isset($rich_text['description']) ? $rich_text['description'] : ''
        );

        $sections = isset($schema['sections'])
            ? $schema['sections']
            : array();

        if (!is_array($sections)) {
            return new WP_Error(
                'bpf_invalid_sections',
                __('The sections configuration is invalid.', 'bakpak-forms')
            );
        }

        if (count($sections) > self::MAX_SECTIONS) {
            return new WP_Error(
                'bpf_too_many_sections',
                __('The form contains too many sections.', 'bakpak-forms')
            );
        }

        $used_ids = array();
        $normalized_sections = array();
        $question_count = 0;

        foreach (array_values($sections) as $section) {
            if (!is_array($section)) {
                return new WP_Error(
                    'bpf_invalid_section',
                    __('A section contains invalid data.', 'bakpak-forms')
                );
            }

            $section_id = self::normalize_id(
                isset($section['id']) ? $section['id'] : '',
                'section',
                $used_ids
            );

            if (is_wp_error($section_id)) {
                return $section_id;
            }

            $section_title = isset($section['title'])
                ? sanitize_text_field($section['title'])
                : '';

            $questions = isset($section['questions'])
                ? $section['questions']
                : array();

            if (!is_array($questions)) {
                return new WP_Error(
                    'bpf_invalid_questions',
                    __('The questions configuration is invalid.', 'bakpak-forms')
                );
            }

            $normalized_questions = array();

            foreach (array_values($questions) as $question) {
                $question_count++;

                if ($question_count > self::MAX_QUESTIONS) {
                    return new WP_Error(
                        'bpf_too_many_questions',
                        __('The form contains too many questions.', 'bakpak-forms')
                    );
                }

                $normalized_question = self::normalize_question(
                    $question,
                    $used_ids
                );

                if (is_wp_error($normalized_question)) {
                    return $normalized_question;
                }

                $normalized_questions[] = $normalized_question;
            }

            $normalized_sections[] = array(
                'id' => $section_id,
                'title' => $section_title,
                'title_html' => self::sanitize_rich_text(
                    isset($section['title_html']) ? $section['title_html'] : ''
                ),
                'description' => isset($section['description'])
                    ? sanitize_textarea_field($section['description'])
                    : '',
                'description_html' => self::sanitize_rich_text(
                    isset($section['description_html']) ? $section['description_html'] : ''
                ),
                'questions' => $normalized_questions,
            );
        }

        $catalog = self::normalize_catalog(
            isset($settings['catalog']) ? $settings['catalog'] : array(),
            $used_ids
        );

         if (is_wp_error($catalog)) {
            return $catalog;
        }

        $products_enabled = isset($settings['products'])
            && is_array($settings['products'])
            && !empty($settings['products']['enabled'])
            && !$purchase_enabled; // Con compras activas el carrusel ya se muestra solo.

        return array(
            'schema_version' => self::VERSION,
            'settings' => array(
                'submit_label' => $submit_label,
                'rich_text' => array(
                    'title' => $title_html,
                    'description' => $description_html,
                    ),
                    'purchase' => array(
                        'enabled' => $purchase_enabled,
                        'price' => $purchase_price,
                    ),
                    'catalog' => $catalog,
                    'products' => array(
                        'enabled' => $products_enabled,
                    ),
            ),
            'sections' => $normalized_sections,
        );
    }

    public static function encode($schema)
    {
        $validated = self::validate($schema);

        if (is_wp_error($validated)) {
            return $validated;
        }

        $json = wp_json_encode($validated);

        if (!is_string($json)) {
            return new WP_Error(
                'bpf_json_encode_error',
                __('The form structure could not be encoded.', 'bakpak-forms')
            );
        }

        return $json;
    }

    private static function normalize_question($question, &$used_ids)
    {
        if (!is_array($question)) {
            return new WP_Error(
                'bpf_invalid_question',
                __('A question contains invalid data.', 'bakpak-forms')
            );
        }

        $type = isset($question['type'])
            ? sanitize_key($question['type'])
            : '';

        if (!in_array($type, self::supported_types(), true)) {
            return new WP_Error(
                'bpf_invalid_question_type',
                __('A question type is not supported.', 'bakpak-forms')
            );
        }

        $id = self::normalize_id(
            isset($question['id']) ? $question['id'] : '',
            'question',
            $used_ids
        );

        if (is_wp_error($id)) {
            return $id;
        }

        $label = isset($question['label'])
            ? sanitize_text_field($question['label'])
            : '';

        if ($label === '') {
            $label = __('Untitled question', 'bakpak-forms');
        }

        $description = isset($question['description'])
            ? sanitize_textarea_field($question['description'])
            : '';

        $required = !empty($question['required']);

        $settings = isset($question['settings']) && is_array($question['settings'])
            ? $question['settings']
            : array();

        $normalized_settings = self::normalize_question_settings(
            $type,
            $settings,
            $used_ids
        );

        if (is_wp_error($normalized_settings)) {
            return $normalized_settings;
        }

        return array(
            'id' => $id,
            'type' => $type,
            'label' => $label,
            'label_html' => self::sanitize_rich_text(
                isset($question['label_html']) ? $question['label_html'] : ''
            ),
            'description' => $description,
            'description_html' => self::sanitize_rich_text(
                isset($question['description_html']) ? $question['description_html'] : ''
            ),
            'required' => $required,
            'settings' => $normalized_settings,
        );
    }

    private static function normalize_question_settings($type, $settings, &$used_ids)
    {
        if ($type === 'short_text') {
            $max_length = isset($settings['max_length'])
                ? absint($settings['max_length'])
                : 255;

            if ($max_length < 1 || $max_length > 5000) {
                return new WP_Error(
                    'bpf_invalid_text_length',
                    __('The short text length must be between 1 and 5000.', 'bakpak-forms')
                );
            }

            return array(
                'placeholder' => isset($settings['placeholder'])
                    ? sanitize_text_field($settings['placeholder'])
                    : '',
                'max_length' => $max_length,
            );
        }

        if ($type === 'email') {
        return array(
        'placeholder' => isset($settings['placeholder'])
        ? sanitize_text_field($settings['placeholder'])
            : '',
            );
            }

        if ($type === 'paragraph') {
            $max_length = isset($settings['max_length'])
                ? absint($settings['max_length'])
                : 5000;

            if ($max_length < 1 || $max_length > 10000) {
                return new WP_Error(
                    'bpf_invalid_paragraph_length',
                    __('The paragraph length must be between 1 and 10000.', 'bakpak-forms')
                );
            }

            return array(
                'placeholder' => isset($settings['placeholder'])
                    ? sanitize_textarea_field($settings['placeholder'])
                    : '',
                'max_length' => $max_length,
            );
        }

        if (in_array($type, array('multiple_choice', 'checkboxes', 'dropdown'), true)) {
            $options = isset($settings['options'])
                ? $settings['options']
                : array();

            if (!is_array($options) || count($options) > self::MAX_OPTIONS) {
                return new WP_Error(
                    'bpf_invalid_options',
                    __('The question options are invalid.', 'bakpak-forms')
                );
            }

            $normalized_options = array();

            foreach (array_values($options) as $option) {
                if (!is_array($option)) {
                    return new WP_Error(
                        'bpf_invalid_option',
                        __('An answer option contains invalid data.', 'bakpak-forms')
                    );
                }

                $label = isset($option['label'])
                    ? sanitize_text_field($option['label'])
                    : '';

                if ($label === '') {
                    continue;
                }

                $option_id = self::normalize_id(
                    isset($option['id']) ? $option['id'] : '',
                    'option',
                    $used_ids
                );

                if (is_wp_error($option_id)) {
                    return $option_id;
                }

                $normalized_options[] = array(
                    'id' => $option_id,
                    'label' => $label,
                    'label_html' => self::sanitize_rich_text(
                        isset($option['label_html']) ? $option['label_html'] : ''
                    ),
                );
            }

            return array(
                'options' => $normalized_options,
            );
        }

        if ($type === 'file_upload') {
            $extensions = isset($settings['allowed_extensions'])
                ? $settings['allowed_extensions']
                : self::allowed_file_extensions();

            if (!is_array($extensions)) {
                return new WP_Error(
                    'bpf_invalid_file_extensions',
                    __('The allowed file types configuration is invalid.', 'bakpak-forms')
                );
            }

            $normalized_extensions = array();

            foreach ($extensions as $extension) {
                if (!is_string($extension)) {
                    return new WP_Error(
                        'bpf_invalid_file_extension',
                        __('An allowed file type is invalid.', 'bakpak-forms')
                    );
                }

                $extension = strtolower(sanitize_key($extension));

                if (!in_array($extension, self::allowed_file_extensions(), true)) {
                    return new WP_Error(
                        'bpf_unsupported_file_extension',
                        __('A file type is not supported.', 'bakpak-forms')
                    );
                }

                if (!in_array($extension, $normalized_extensions, true)) {
                    $normalized_extensions[] = $extension;
                }
            }

            if (empty($normalized_extensions)) {
                return new WP_Error(
                    'bpf_empty_file_extensions',
                    __('At least one file type must be allowed.', 'bakpak-forms')
                );
            }

            return array(
                'allowed_extensions' => $normalized_extensions,
                'max_files' => self::MAX_FILES,
                'max_file_size_mb' => self::MAX_FILE_SIZE_MB,
            );
        }

        return array();
    }

    private static function normalize_id($value, $prefix, &$used_ids)
    {
        if (!is_string($value) || $value === '') {
            $value = $prefix . '_' . str_replace('-', '', wp_generate_uuid4());
        }

        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value)) {
            return new WP_Error(
                'bpf_invalid_identifier',
                __('A form element contains an invalid identifier.', 'bakpak-forms')
            );
        }

        if (isset($used_ids[$value])) {
            return new WP_Error(
                'bpf_duplicate_identifier',
                __('The form contains duplicated element identifiers.', 'bakpak-forms')
            );
        }

        $used_ids[$value] = true;

        return $value;
    }
}
