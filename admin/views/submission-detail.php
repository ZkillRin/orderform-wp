<?php

if (!defined('ABSPATH')) {
    exit;
}

$responses = json_decode($submission->response_data, true);

if (!is_array($responses)) {
    $responses = array();
}

$schema = BPF_Form_Schema::validate($form->form_schema);

if (is_wp_error($schema)) {
    $schema = array('sections' => array());
}

$files_by_question = array();

foreach ($files as $file) {
    $files_by_question[$file->question_id][] = $file;
}
?>

<div class="wrap">
    <h1><?php echo esc_html($form->title); ?></h1>

    <a
        href="<?php
        echo esc_url(
            add_query_arg(
                array(
                    'page' => 'bakpak-forms',
                    'action' => 'submissions',
                    'form_id' => absint($form->id),
                ),
                admin_url('admin.php')
            )
        );
        ?>"
        class="page-title-action"
    >
        <?php esc_html_e('Back to responses', 'bakpak-forms'); ?>
    </a>

    <hr class="wp-header-end">

    <h2>
        <?php
        printf(
            esc_html__('Submission #%d', 'bakpak-forms'),
            absint($submission->id)
        );
        ?>
    </h2>

    <p>
        <strong><?php esc_html_e('Date:', 'bakpak-forms'); ?></strong>
        <?php
        echo esc_html(
            mysql2date(
                get_option('date_format') . ' ' . get_option('time_format'),
                $submission->submitted_at
            )
        );
        ?>
    </p>

    <p>
        <strong><?php esc_html_e('Status:', 'bakpak-forms'); ?></strong>
        <?php echo esc_html(ucfirst($submission->status)); ?>
    </p>

    <?php foreach ($schema['sections'] as $section) : ?>

        <h2><?php echo esc_html($section['title']); ?></h2>

        <?php foreach ($section['questions'] as $question) : ?>

            <?php
            $qid = $question['id'];
            $type = $question['type'];
            $answer = isset($responses[$qid]) ? $responses[$qid] : null;
            ?>

            <div class="postbox" style="padding: 16px; margin-bottom: 16px;">

                <h3 style="margin-top: 0;">
                    <?php echo esc_html($question['label']); ?>
                </h3>

                <?php if ($type === 'file_upload') : ?>

                    <?php $question_files = isset($files_by_question[$qid])
                        ? $files_by_question[$qid]
                        : array(); ?>

                    <?php if (empty($question_files)) : ?>

                        <p><?php esc_html_e('No file uploaded.', 'bakpak-forms'); ?></p>

                    <?php else : ?>

                        <?php foreach ($question_files as $file) : ?>

                            <?php
                            $file_url = wp_nonce_url(
                                add_query_arg(
                                    array(
                                        'action' => 'bpf_access_file',
                                        'file_id' => absint($file->id),
                                    ),
                                    admin_url('admin-post.php')
                                ),
                                'bpf_access_file_' . absint($file->id)
                            );

                            $extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
                            ?>

                            <p>
                                <strong><?php echo esc_html($file->original_name); ?></strong>
                                (<?php echo esc_html(size_format($file->file_size)); ?>)
                            </p>

                            <?php if (in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)) : ?>

                                <p>
                                    <a href="<?php echo esc_url($file_url); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php esc_html_e('Open image', 'bakpak-forms'); ?>
                                    </a>
                                </p>

                                <img
                                    src="<?php echo esc_url($file_url); ?>"
                                    alt="<?php echo esc_attr($file->original_name); ?>"
                                    style="display: block; max-width: 100%; height: auto; max-height: 400px;"
                                >

                            <?php elseif ($extension === 'pdf') : ?>

                                <p>
                                    <a href="<?php echo esc_url($file_url); ?>" target="_blank" rel="noopener noreferrer">
                                        <?php esc_html_e('Open PDF', 'bakpak-forms'); ?>
                                    </a>
                                </p>

                            <?php else : ?>

                                <p>
                                    <a href="<?php echo esc_url($file_url); ?>">
                                        <?php esc_html_e('Download file', 'bakpak-forms'); ?>
                                    </a>
                                </p>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    <?php endif; ?>

                <?php elseif (in_array($type, array('multiple_choice', 'dropdown', 'checkboxes'), true)) : ?>

                    <?php
                    $options = isset($question['settings']['options'])
                        ? $question['settings']['options']
                        : array();

                    $selected_values = is_array($answer) ? $answer : array($answer);
                    $labels = array();

                    foreach ($options as $index => $option) {
                        $option_id = isset($option['id'])
                            ? $option['id']
                            : $qid . '-option-' . $index;

                        if (in_array($option_id, $selected_values, true)) {
                            $labels[] = $option['label'];
                        }
                    }
                    ?>

                    <?php if (empty($labels)) : ?>

                        <p><?php esc_html_e('No answer.', 'bakpak-forms'); ?></p>

                    <?php else : ?>

                        <ul>
                            <?php foreach ($labels as $label) : ?>
                                <li><?php echo esc_html($label); ?></li>
                            <?php endforeach; ?>
                        </ul>

                    <?php endif; ?>

                <?php else : ?>

                    <?php if (is_string($answer) && $answer !== '') : ?>

                        <p style="white-space: pre-wrap;"><?php echo esc_html($answer); ?></p>

                    <?php else : ?>

                        <p><?php esc_html_e('No answer.', 'bakpak-forms'); ?></p>

                    <?php endif; ?>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endforeach; ?>
</div>