<?php

if (!defined('ABSPATH')) {
    exit;
}

$css_path = dirname(__FILE__, 2) . '/css/bpf-submissions.css';

wp_enqueue_style(
    'bpf-submissions',
    plugins_url('admin/css/bpf-submissions.css', dirname(__FILE__, 3) . '/bakpak-forms.php'),
    array(),
    file_exists($css_path) ? filemtime($css_path) : '1.0'
);

$responses = json_decode($submission->response_data, true);

if (!is_array($responses)) {
    $responses = array();
}

$schema = BPF_Form_Schema::validate($form->form_schema);

if (is_wp_error($schema)) {
    $schema = array('sections' => array());
}

$purchase_settings = isset($schema['settings']['purchase'])
    ? $schema['settings']['purchase']
    : array();

$purchase_enabled = !empty($purchase_settings['enabled']);

$payment_submissions = $purchase_enabled
    ? BPF_Form_Repository::get_payment_submissions(absint($form->id))
    : array();

$payment_submission = null;

if ($purchase_enabled) {
    foreach ($payment_submissions as $payment_item) {
        if (absint($payment_item->id) === absint($submission->id)) {
            $payment_submission = $payment_item;
            break;
        }
    }

    if (!$payment_submission) {
        wp_die(
            esc_html__('No payment attempt was found for this response.', 'bakpak-forms')
        );
    }
}

$files_by_question = array();

foreach ($files as $file) {
    $files_by_question[$file->question_id][] = $file;
}

$back_url = add_query_arg(
    array(
        'page' => 'bakpak-forms',
        'action' => 'submissions',
        'form_id' => absint($form->id),
    ),
    admin_url('admin.php')
);

$view_url = function ($id) use ($form) {
    return add_query_arg(
        array(
            'page' => 'bakpak-forms',
            'action' => 'view_submission',
            'form_id' => absint($form->id),
            'submission_id' => absint($id),
        ),
        admin_url('admin.php')
    );
};

$ordered = array();

$navigation_submissions = $purchase_enabled
    ? $payment_submissions
    : BPF_Form_Repository::get_submissions(absint($form->id));

foreach ($navigation_submissions as $item) {
    $ordered[] = array(
        'id' => absint($item->id),
        'timestamp' => (int) mysql2date('U', $item->submitted_at),
    );
}

usort($ordered, function ($a, $b) {
    if ($a['timestamp'] === $b['timestamp']) {
        return $b['id'] - $a['id'];
    }

    return $b['timestamp'] - $a['timestamp'];
});

$position = 0;
$newer_url = '';
$older_url = '';

foreach ($ordered as $index => $item) {
    if ($item['id'] === absint($submission->id)) {
        $position = $index + 1;

        if (isset($ordered[$index - 1])) {
            $newer_url = $view_url($ordered[$index - 1]['id']);
        }

        if (isset($ordered[$index + 1])) {
            $older_url = $view_url($ordered[$index + 1]['id']);
        }

        break;
    }
}

if ($purchase_enabled) {
    $order_status = isset($payment_submission->order_status)
        ? $payment_submission->order_status
        : '';

    $status_labels = array(
        'paid' => 'Pagado',
        'pending' => 'Pendiente',
        'failed' => 'Rechazado',
        'cancelled' => 'Cancelado',
        'expired' => 'Expirado',
        'refunded' => 'Reembolsado',
    );

    $status = isset($status_labels[$order_status])
        ? $status_labels[$order_status]
        : 'Sin estado';

    $tone = 'muted';

    if ($order_status === 'paid') {
        $tone = 'done';
    } elseif ($order_status === 'pending') {
        $tone = 'new';
    }
} else {
    // El formulario siempre es "Recibido"; el pago del objeto se muestra aparte.
    $status = 'received';

    $status_key = 'received';
    $tone = 'muted';

    if (in_array($status_key, array('new', 'pending', 'unread', 'received'), true)) {
        $tone = 'new';
    } elseif (in_array($status_key, array('read', 'reviewed', 'processed', 'completed', 'approved'), true)) {
        $tone = 'done';
    }
}

$date_label = mysql2date(
    get_option('date_format') . ' ' . get_option('time_format'),
    $submission->submitted_at
);

$file_access_url = function ($file) {
    return wp_nonce_url(
        add_query_arg(
            array(
                'action' => 'bpf_access_file',
                'file_id' => absint($file->id),
            ),
            admin_url('admin-post.php')
        ),
        'bpf_access_file_' . absint($file->id)
    );
};

$icon_clip = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.5l-8.5 8.5a5.5 5.5 0 01-7.8-7.8l9-9a3.7 3.7 0 015.2 5.2l-9 9a1.8 1.8 0 01-2.6-2.6l8.2-8.2"/></svg>';
?>

<div class="wrap bpf-resp bpf-detail">
    <div class="bpf-resp-head">
        <div>
            <a href="<?php echo esc_url($back_url); ?>" class="bpf-resp-back">
                &larr; <?php esc_html_e('Back to responses', 'bakpak-forms'); ?>
            </a>
            <h1 class="bpf-d-title"><?php echo esc_html($form->title); ?></h1>
        </div>

        <div class="bpf-d-nav">
            <?php if ($position > 0) : ?>
                <span class="bpf-d-position">
                    <?php echo absint($position); ?> / <?php echo absint(count($ordered)); ?>
                </span>
            <?php endif; ?>

            <a
                href="<?php echo $newer_url !== '' ? esc_url($newer_url) : '#'; ?>"
                class="bpf-btn bpf-btn-light<?php echo $newer_url === '' ? ' is-disabled' : ''; ?>"
            >
                &larr; <?php esc_html_e('Newer', 'bakpak-forms'); ?>
            </a>

            <a
                href="<?php echo $older_url !== '' ? esc_url($older_url) : '#'; ?>"
                class="bpf-btn bpf-btn-light<?php echo $older_url === '' ? ' is-disabled' : ''; ?>"
            >
                <?php esc_html_e('Older', 'bakpak-forms'); ?> &rarr;
            </a>
        </div>
    </div>

    <div class="bpf-detail-layout">
        <div class="bpf-detail-main">
            <?php foreach ($schema['sections'] as $section) : ?>
                <section class="bpf-card-item">
                    <?php if (!empty($section['title'])) : ?>
                        <h2 class="bpf-d-section-title"><?php echo esc_html($section['title']); ?></h2>
                    <?php endif; ?>

                    <?php foreach ($section['questions'] as $question) : ?>
                        <?php
                        $qid = $question['id'];
                        $type = $question['type'];
                        $answer = isset($responses[$qid]) ? $responses[$qid] : null;
                        ?>

                        <div class="bpf-d-q">
                            <div class="bpf-d-label"><?php echo esc_html($question['label']); ?></div>

                            <?php if ($type === 'file_upload') : ?>

                                <?php
                                $question_files = isset($files_by_question[$qid])
                                    ? $files_by_question[$qid]
                                    : array();
                                ?>

                                <?php if (empty($question_files)) : ?>

                                    <div class="bpf-d-empty"><?php esc_html_e('No file uploaded.', 'bakpak-forms'); ?></div>

                                <?php else : ?>

                                    <?php foreach ($question_files as $file) : ?>
                                        <?php
                                        $file_url = $file_access_url($file);
                                        $extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
                                        $is_image = in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true);

                                        if ($is_image) {
                                            $action_label = __('Open image', 'bakpak-forms');
                                        } elseif ($extension === 'pdf') {
                                            $action_label = __('Open PDF', 'bakpak-forms');
                                        } else {
                                            $action_label = __('Download file', 'bakpak-forms');
                                        }

                                        $opens_new_tab = $is_image || $extension === 'pdf';
                                        ?>

                                        <div class="bpf-d-file-block">
                                            <div class="bpf-d-file">
                                                <span class="bpf-d-file-ext"><?php echo esc_html($extension !== '' ? substr($extension, 0, 4) : 'file'); ?></span>

                                                <div class="bpf-d-file-info">
                                                    <div class="bpf-d-file-name"><?php echo esc_html($file->original_name); ?></div>
                                                    <div class="bpf-d-file-size"><?php echo esc_html(size_format($file->file_size)); ?></div>
                                                </div>

                                                <a
                                                    href="<?php echo esc_url($file_url); ?>"
                                                    class="bpf-btn bpf-btn-light"
                                                    <?php echo $opens_new_tab ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
                                                >
                                                    <?php echo esc_html($action_label); ?>
                                                </a>
                                            </div>

                                            <?php if ($is_image) : ?>
                                                <a
                                                    href="<?php echo esc_url($file_url); ?>"
                                                    class="bpf-d-img"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <img
                                                        src="<?php echo esc_url($file_url); ?>"
                                                        alt="<?php echo esc_attr($file->original_name); ?>"
                                                        loading="lazy"
                                                    >
                                                </a>
                                            <?php endif; ?>
                                        </div>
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

                                    <div class="bpf-d-empty"><?php esc_html_e('No answer.', 'bakpak-forms'); ?></div>

                                <?php else : ?>

                                    <div class="bpf-pills">
                                        <?php foreach ($labels as $label) : ?>
                                            <span class="bpf-pill"><?php echo esc_html($label); ?></span>
                                        <?php endforeach; ?>
                                    </div>

                                <?php endif; ?>

                            <?php else : ?>

                                <?php if (is_string($answer) && $answer !== '') : ?>

                                    <div class="bpf-d-value"><?php echo esc_html($answer); ?></div>

                                <?php else : ?>

                                    <div class="bpf-d-empty"><?php esc_html_e('No answer.', 'bakpak-forms'); ?></div>

                                <?php endif; ?>

                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        </div>

        <aside class="bpf-detail-side">
            <div class="bpf-card-item">
                <h2 class="bpf-side-title">
                    <?php printf(esc_html__('Submission #%d', 'bakpak-forms'), absint($submission->id)); ?>
                </h2>

                <?php $triage = BPF_Triage::classify($schema, $responses); ?>

                <?php if ($triage) : ?>
                    <div class="bpf-triage-box bpf-triage-box-<?php echo esc_attr($triage['level']); ?>">
                        <span class="bpf-triage bpf-triage-<?php echo esc_attr($triage['level']); ?>">
                            <i></i><?php echo esc_html('Nivel ' . BPF_Triage::label($triage['level'])); ?>
                        </span>
                        <span class="bpf-triage-reasons">
                            <?php echo esc_html(!empty($triage['reasons']) ? implode(', ', $triage['reasons']) : 'Sin antecedentes médicos'); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <div class="bpf-side-row">
                    <span class="bpf-side-key"><?php esc_html_e('Status:', 'bakpak-forms'); ?></span>
                    <span class="bpf-status bpf-tone-<?php echo esc_attr($tone); ?>">
                    <i></i><?php echo esc_html(!$purchase_enabled ? 'Recibido' : $status); ?>
                    </span>
                </div>

                <?php
                $detail_order = !$purchase_enabled
                    ? BPF_Order_Repository::get_by_submission_id(absint($submission->id))
                    : null;

                if ($detail_order) :
                    $d_state = $detail_order->status;
                    $d_paid_id = !empty($detail_order->payment_id);

                    if ($d_state === 'paid') {
                        $d_label = 'Pagado'; $d_tone = 'done';
                    } elseif ($d_state === 'refunded') {
                        $d_label = 'Reembolsado'; $d_tone = 'muted';
                    } elseif ($d_state === 'pending' && !$d_paid_id) {
                        $d_label = 'Sin pagar'; $d_tone = 'bad';
                    } elseif ($d_state === 'pending') {
                        $d_label = 'Confirmando pago'; $d_tone = 'new';
                    } else {
                        $d_label = 'Rechazado'; $d_tone = 'bad';
                    }
                ?>
                    <div class="bpf-side-row">
                        <span class="bpf-side-key">Objeto:</span>
                        <span class="bpf-status bpf-tone-<?php echo esc_attr($d_tone); ?>">
                            <i></i><?php echo esc_html($d_label); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php
                if (!empty($detail_order)) :
                    $detail_items = BPF_Order_Repository::get_items($detail_order->id);
                ?>
                    <div class="bpf-side-row" style="display:block;">
                        <span class="bpf-side-key">Objetos elegidos:</span>
                        <?php if (empty($detail_items)) : ?>
                            <div class="bpf-side-val">Ninguno</div>
                        <?php else : ?>
                            <?php foreach ($detail_items as $d_item) : ?>
                                <div class="bpf-side-val" style="margin-top:6px;">
                                    <?php echo esc_html($d_item->item_name); ?>
                                    × <?php echo absint($d_item->quantity); ?>
                                    — $<?php echo esc_html(number_format_i18n((float) $d_item->line_total, 2)); ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="bpf-side-val" style="margin-top:8px;font-weight:700;">
                                Total: $<?php echo esc_html(number_format_i18n((float) $detail_order->total, 2)); ?> MXN
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif (!$purchase_enabled) : ?>
                    <div class="bpf-side-row">
                        <span class="bpf-side-key">Objetos elegidos:</span>
                        <span class="bpf-side-val">Ninguno</span>
                    </div>
                <?php endif; ?>

                <div class="bpf-side-row">
                    <span class="bpf-side-key"><?php esc_html_e('Date:', 'bakpak-forms'); ?></span>
                    <span class="bpf-side-val"><?php echo esc_html($date_label); ?></span>
                </div>

                <?php if (!empty($files)) : ?>
                    <div class="bpf-side-files">
                        <div class="bpf-pair-label">
                            <?php echo $icon_clip; ?>
                            <?php esc_html_e('Files', 'bakpak-forms'); ?> (<?php echo absint(count($files)); ?>)
                        </div>

                        <?php foreach ($files as $file) : ?>
                            <?php
                            $extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));
                            $is_image = in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true);
                            $file_url = $file_access_url($file);
                            ?>
                            <a
                                class="bpf-chip"
                                href="<?php echo esc_url($file_url); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="<?php echo esc_attr($file->original_name); ?>"
                            >
                                <?php if ($is_image) : ?>
                                    <img src="<?php echo esc_url($file_url); ?>" alt="" loading="lazy">
                                <?php else : ?>
                                    <span class="bpf-chip-ext"><?php echo esc_html($extension !== '' ? substr($extension, 0, 4) : 'file'); ?></span>
                                <?php endif; ?>
                                <span class="bpf-chip-name"><?php echo esc_html($file->original_name); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>