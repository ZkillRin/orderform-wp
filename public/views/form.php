<?php

if (!defined('ABSPATH')) {
    exit;
}

$rich_text = isset($schema['settings']['rich_text'])
    ? $schema['settings']['rich_text']
    : array();

$rich_title = isset($rich_text['title'])
    ? $rich_text['title']
    : '';

$rich_description = isset($rich_text['description'])
    ? $rich_text['description']
    : '';

$title_content = $rich_title !== ''
    ? wp_kses_post($rich_title)
    : esc_html($form->title);

$description_content = $rich_description !== ''
    ? wp_kses_post($rich_description)
    : esc_html($form->description);

$is_closed = $form->status === 'closed';

$sections = isset($schema['sections']) && is_array($schema['sections'])
    ? $schema['sections']
    : array();

$submission_status = isset($_GET['bpf_submission'])
    ? sanitize_key(wp_unslash($_GET['bpf_submission']))
    : '';

$question_number = 0;
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html($form->title); ?> | Bakpak Forms</title>
    <?php wp_head(); ?>
</head>

<body class="bpf-preview-page">

    <main class="bpf-preview-container">

        <header class="bpf-preview-header">
            <h1><?php echo $title_content; ?></h1>

            <?php if ($description_content !== '') : ?>
                <div class="bpf-preview-header-description">
                    <?php echo $description_content; ?>
                </div>
            <?php endif; ?>
        </header>

        <section class="bpf-public-content">

            <?php if ($is_closed) : ?>
                <div class="bpf-public-closed">
                    <strong>
                        <?php esc_html_e('Form closed', 'bakpak-forms'); ?>
                    </strong>
                    <p>
                        <?php esc_html_e('This form is no longer accepting responses.', 'bakpak-forms'); ?>
                    </p>
                </div>
            <?php elseif ($submission_status === 'error') : ?>
                <div class="bpf-public-error" role="alert">
                    <?php esc_html_e('Your response could not be submitted. Please try again.', 'bakpak-forms'); ?>
                </div>
            <?php endif; ?>

            <?php if (!$is_closed) : ?>

                <form
                    class="bpf-public-form"
                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                    method="post"
                    data-error-message="<?php echo esc_attr__('Your response could not be submitted. Please try again.', 'bakpak-forms'); ?>"
                >

                    <input type="hidden" name="action" value="bpf_submit_form">
                    <input type="hidden" name="form_id" value="<?php echo esc_attr($form->id); ?>">

                    <?php wp_nonce_field('bpf_submit_form_' . $form->id, 'bpf_submission_nonce'); ?>

                    <input
                        type="text"
                        name="bpf_website"
                        value=""
                        tabindex="-1"
                        autocomplete="off"
                        hidden
                    >

                    <?php foreach ($sections as $section) : ?>
                        <?php
                        $questions = isset($section['questions']) && is_array($section['questions'])
                            ? $section['questions']
                            : array();
                        ?>

                        <?php foreach ($questions as $question) : ?>
                            <?php
                            $question_number++;

                            $question_id = isset($question['id'])
                                ? sanitize_html_class($question['id'])
                                : 'question-' . $question_number;

                            $type = isset($question['type'])
                                ? $question['type']
                                : 'short_text';

                            $settings = isset($question['settings']) && is_array($question['settings'])
                                ? $question['settings']
                                : array();

                            $label_html = isset($question['label_html'])
                                ? $question['label_html']
                                : '';

                            $label = isset($question['label'])
                                ? $question['label']
                                : '';

                            $description_html = isset($question['description_html'])
                                ? $question['description_html']
                                : '';

                            $description = isset($question['description'])
                                ? $question['description']
                                : '';

                            $required = !empty($question['required']);

                            $placeholder = isset($settings['placeholder'])
                                ? $settings['placeholder']
                                : '';

                            $max_length = isset($settings['max_length'])
                                ? absint($settings['max_length'])
                                : 0;

                            $options = isset($settings['options']) && is_array($settings['options'])
                                ? $settings['options']
                                : array();
                            ?>

                            <article class="bpf-preview-question">

                                <div class="bpf-preview-question-heading">
                                    <?php
                                    echo $label_html !== ''
                                        ? wp_kses_post($label_html)
                                        : esc_html($label);
                                    ?>

                                    <?php if ($required) : ?>
                                        <span class="bpf-preview-required">*</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($description_html !== '' || $description !== '') : ?>
                                    <div class="bpf-preview-description">
                                        <?php
                                        echo $description_html !== ''
                                            ? wp_kses_post($description_html)
                                            : esc_html($description);
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <div class="bpf-preview-control">

                                    <?php if ($type === 'short_text') : ?>

                                        <input
                                            type="text"
                                            id="<?php echo esc_attr($question_id); ?>"
                                            name="responses[<?php echo esc_attr($question_id); ?>]"
                                            placeholder="<?php echo esc_attr($placeholder); ?>"
                                            <?php echo $required ? 'required' : ''; ?>
                                            <?php echo $max_length ? 'maxlength="' . esc_attr($max_length) . '"' : ''; ?>
                                        >

                                    <?php elseif ($type === 'paragraph') : ?>

                                        <textarea
                                            id="<?php echo esc_attr($question_id); ?>"
                                            name="responses[<?php echo esc_attr($question_id); ?>]"
                                            rows="5"
                                            placeholder="<?php echo esc_attr($placeholder); ?>"
                                            <?php echo $required ? 'required' : ''; ?>
                                            <?php echo $max_length ? 'maxlength="' . esc_attr($max_length) . '"' : ''; ?>
                                        ></textarea>

                                    <?php elseif ($type === 'multiple_choice' || $type === 'checkboxes') : ?>

                                        <div class="bpf-preview-options">

                                            <?php foreach ($options as $index => $option) : ?>
                                                <?php
                                                $option_id = isset($option['id'])
                                                    ? sanitize_html_class($option['id'])
                                                    : $question_id . '-option-' . $index;

                                                $option_label_html = isset($option['label_html'])
                                                    ? $option['label_html']
                                                    : '';

                                                $option_label = isset($option['label'])
                                                    ? $option['label']
                                                    : '';
                                                ?>

                                                <label class="bpf-preview-option" for="<?php echo esc_attr($option_id); ?>">

                                                    <input
                                                        type="<?php echo $type === 'multiple_choice' ? 'radio' : 'checkbox'; ?>"
                                                        id="<?php echo esc_attr($option_id); ?>"
                                                        name="responses[<?php echo esc_attr($question_id); ?>]<?php echo $type === 'checkboxes' ? '[]' : ''; ?>"
                                                        value="<?php echo esc_attr($option_id); ?>"
                                                        <?php echo $required && $type === 'multiple_choice' ? 'required' : ''; ?>
                                                    >

                                                    <span>
                                                        <?php
                                                        echo $option_label_html !== ''
                                                            ? wp_kses_post($option_label_html)
                                                            : esc_html($option_label);
                                                        ?>
                                                    </span>

                                                </label>
                                            <?php endforeach; ?>

                                        </div>

                                    <?php elseif ($type === 'dropdown') : ?>

                                        <select
                                            id="<?php echo esc_attr($question_id); ?>"
                                            name="responses[<?php echo esc_attr($question_id); ?>]"
                                            <?php echo $required ? 'required' : ''; ?>
                                        >
                                            <option value="">
                                                <?php esc_html_e('Select an option', 'bakpak-forms'); ?>
                                            </option>

                                            <?php foreach ($options as $index => $option) : ?>
                                                <?php
                                                $option_id = isset($option['id'])
                                                    ? sanitize_html_class($option['id'])
                                                    : $question_id . '-option-' . $index;

                                                $option_label = isset($option['label']) ? $option['label'] : '';
                                                ?>
                                                <option value="<?php echo esc_attr($option_id); ?>">
                                                    <?php echo esc_html(wp_strip_all_tags($option_label)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                    <?php elseif ($type === 'file_upload') : ?>

                                        <?php
                                        $allowed_extensions = isset($settings['allowed_extensions'])
                                            && is_array($settings['allowed_extensions'])
                                            ? $settings['allowed_extensions']
                                            : array('jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx');

                                        $accept = implode(
                                            ',',
                                            array_map(
                                                function ($extension) {
                                                    return '.' . sanitize_key($extension);
                                                },
                                                $allowed_extensions
                                            )
                                        );
                                        ?>

                                        <input
                                            type="file"
                                            id="<?php echo esc_attr($question_id); ?>"
                                            accept="<?php echo esc_attr($accept); ?>"
                                        >

                                        <p class="bpf-preview-help">
                                            <?php esc_html_e('File upload will be available soon.', 'bakpak-forms'); ?>
                                        </p>

                                    <?php endif; ?>

                                </div>
                            </article>

                        <?php endforeach; ?>
                    <?php endforeach; ?>

                    <?php
                    $submit_label = isset($schema['settings']['submit_label'])
                        ? $schema['settings']['submit_label']
                        : __('Submit response', 'bakpak-forms');
                    ?>

                    <div class="bpf-public-error bpf-public-feedback" role="alert" hidden></div>

                    <button type="submit" class="bpf-preview-submit">
                        <?php echo esc_html($submit_label); ?>
                    </button>

                </form>

            <?php endif; ?>

        </section>

        <footer class="bpf-public-footer">
            <?php esc_html_e('Powered by Bakpak Forms', 'bakpak-forms'); ?>
        </footer>

    </main>

    <?php wp_footer(); ?>
</body>
</html>