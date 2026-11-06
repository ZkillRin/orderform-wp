<?php

if (!defined('ABSPATH')) {
    exit;
}

$schema = BPF_Form_Schema::validate($form->form_schema);

if (is_wp_error($schema)) {
    $schema = array('sections' => array());
}

$all_questions = array();

foreach ($schema['sections'] as $section) {
    foreach ($section['questions'] as $question) {
        $all_questions[] = $question;
    }
}

$is_sheet = isset($_GET['layout']) && sanitize_key(wp_unslash($_GET['layout'])) === 'sheet';

if ($is_sheet) {
    $column_questions = $all_questions;
} else {
    $column_questions = array();

    foreach ($all_questions as $question) {
        if ($question['type'] !== 'file_upload') {
            $column_questions[] = $question;
        }
    }

    $column_questions = array_slice($column_questions, 0, 4);
}

$submissions = BPF_Form_Repository::get_submissions(absint($form->id));

$base_args = array(
    'page' => 'bakpak-forms',
    'action' => 'submissions',
    'form_id' => absint($form->id),
);

$table_url = add_query_arg($base_args, admin_url('admin.php'));
$sheet_url = add_query_arg(array_merge($base_args, array('layout' => 'sheet')), admin_url('admin.php'));

$export_url = wp_nonce_url(
    add_query_arg(
        array(
            'action' => 'bpf_export_submissions',
            'form_id' => absint($form->id),
        ),
        admin_url('admin-post.php')
    ),
    'bpf_export_submissions_' . absint($form->id)
);

$back_url = admin_url('admin.php?page=bakpak-forms');
?>

<style>
    .bpf-responses-bar { display: flex; justify-content: space-between; align-items: center; margin: 16px 0; gap: 12px; flex-wrap: wrap; }
    .bpf-responses-bar input[type="search"] { min-width: 280px; }
    .bpf-responses-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .bpf-responses-table { border-radius: 8px; overflow: hidden; }
    .bpf-responses-table th { font-weight: 600; }
    .bpf-responses-table td { vertical-align: middle; }
    .bpf-responses-table tbody tr:hover { background: #f6f7f7; }
    .bpf-cell-empty { color: #a7aaad; }
    .bpf-badge { display: inline-block; padding: 2px 10px; border-radius: 999px; background: #f0f6fc; color: #2271b1; font-size: 12px; }
    .bpf-badge-muted { background: #f6f7f7; color: #787c82; }
    .bpf-sheet-wrap { max-height: 70vh; overflow: auto; border: 1px solid #c3c4c7; border-radius: 8px; background: #fff; }
    .bpf-sheet-wrap .bpf-responses-table { width: max-content; min-width: 100%; border: 0; border-radius: 0; overflow: visible; }
    .bpf-sheet-wrap .bpf-responses-table th { position: sticky; top: 0; z-index: 1; background: #f6f7f7; white-space: nowrap; }
    .bpf-sheet-wrap .bpf-responses-table td { min-width: 160px; max-width: 360px; vertical-align: top; white-space: pre-wrap; word-break: break-word; }
</style>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html($form->title); ?></h1>

    <a href="<?php echo esc_url($back_url); ?>" class="page-title-action">
        <?php esc_html_e('Back to forms', 'bakpak-forms'); ?>
    </a>

    <hr class="wp-header-end">

    <?php if (empty($submissions)) : ?>

        <div class="notice notice-info inline">
            <p><?php esc_html_e('No responses yet.', 'bakpak-forms'); ?></p>
        </div>

    <?php else : ?>

        <div class="bpf-responses-bar">
            <div class="bpf-responses-actions">
                <strong>
                    <?php printf(esc_html__('%d responses', 'bakpak-forms'), count($submissions)); ?>
                </strong>

                <a href="<?php echo esc_url($table_url); ?>" class="button <?php echo $is_sheet ? '' : 'button-primary'; ?>">
                    <?php esc_html_e('Summary', 'bakpak-forms'); ?>
                </a>

                <a href="<?php echo esc_url($sheet_url); ?>" class="button <?php echo $is_sheet ? 'button-primary' : ''; ?>">
                    <?php esc_html_e('Spreadsheet', 'bakpak-forms'); ?>
                </a>
            </div>

            <div class="bpf-responses-actions">
                <input
                    type="search"
                    id="bpf-responses-search"
                    placeholder="<?php esc_attr_e('Search responses...', 'bakpak-forms'); ?>"
                >

                <a href="<?php echo esc_url($export_url); ?>" class="button button-primary">
                    <?php esc_html_e('Export to Excel (CSV)', 'bakpak-forms'); ?>
                </a>
            </div>
        </div>

        <div class="<?php echo $is_sheet ? 'bpf-sheet-wrap' : ''; ?>">
            <table class="wp-list-table widefat striped bpf-responses-table<?php echo $is_sheet ? '' : ' fixed'; ?>" id="bpf-responses-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <th style="width: 170px;"><?php esc_html_e('Date', 'bakpak-forms'); ?></th>

                        <?php foreach ($column_questions as $question) : ?>
                            <th>
                                <?php
                                echo esc_html(
                                    $is_sheet
                                        ? $question['label']
                                        : wp_trim_words($question['label'], 6)
                                );
                                ?>
                            </th>
                        <?php endforeach; ?>

                        <?php if (!$is_sheet) : ?>
                            <th style="width: 90px;"><?php esc_html_e('Files', 'bakpak-forms'); ?></th>
                        <?php endif; ?>

                        <th style="width: 90px;"></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($submissions as $submission) : ?>
                        <?php
                        $data = json_decode($submission->response_data, true);

                        if (!is_array($data)) {
                            $data = array();
                        }

                        $submission_files = BPF_Form_Repository::get_submission_files($submission->id);
                        $file_count = count($submission_files);
                        $files_by_question = array();

                        foreach ($submission_files as $submission_file) {
                            $files_by_question[$submission_file->question_id][] = $submission_file->original_name;
                        }

                        $view_url = add_query_arg(
                            array(
                                'page' => 'bakpak-forms',
                                'action' => 'view_submission',
                                'form_id' => absint($form->id),
                                'submission_id' => absint($submission->id),
                            ),
                            admin_url('admin.php')
                        );
                        ?>
                        <tr>
                            <td><strong>#<?php echo absint($submission->id); ?></strong></td>

                            <td>
                                <?php
                                echo esc_html(
                                    mysql2date(
                                        get_option('date_format') . ' ' . get_option('time_format'),
                                        $submission->submitted_at
                                    )
                                );
                                ?>
                            </td>

                            <?php foreach ($column_questions as $question) : ?>
                                <?php
                                if ($question['type'] === 'file_upload') {
                                    $names = isset($files_by_question[$question['id']])
                                        ? $files_by_question[$question['id']]
                                        : array();

                                    $text = implode(', ', $names);
                                } else {
                                    $answer = isset($data[$question['id']]) ? $data[$question['id']] : null;
                                    $text = BPF_Admin_Forms::format_answer($question, $answer);
                                }
                                ?>
                                <td>
                                    <?php if ($text === '') : ?>
                                        <span class="bpf-cell-empty">—</span>
                                    <?php else : ?>
                                        <?php echo esc_html($is_sheet ? $text : wp_trim_words($text, 12)); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>

                            <?php if (!$is_sheet) : ?>
                                <td>
                                    <span class="bpf-badge <?php echo $file_count ? '' : 'bpf-badge-muted'; ?>">
                                        <?php echo absint($file_count); ?>
                                    </span>
                                </td>
                            <?php endif; ?>

                            <td>
                                <a href="<?php echo esc_url($view_url); ?>" class="button button-small">
                                    <?php esc_html_e('View', 'bakpak-forms'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <script>
            (function () {
                var input = document.getElementById('bpf-responses-search');
                var rows = document.querySelectorAll('#bpf-responses-table tbody tr');

                input.addEventListener('input', function () {
                    var term = input.value.toLowerCase();

                    rows.forEach(function (row) {
                        row.style.display = row.textContent.toLowerCase().indexOf(term) !== -1 ? '' : 'none';
                    });
                });
            })();
        </script>

    <?php endif; ?>
</div>