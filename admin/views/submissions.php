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
        if ($question['type'] !== 'file_upload') {
            $all_questions[] = $question;
        }
    }
}

$summary_questions = array_slice($all_questions, 0, 4);
$extra_questions = array_slice($all_questions, 4);

$purchase_enabled = !empty(
    $schema['settings']['purchase']['enabled']
);

$submissions = $purchase_enabled
    ? BPF_Form_Repository::get_payment_submissions(absint($form->id))
    : BPF_Form_Repository::get_submissions(absint($form->id));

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

$status_tone = function ($status) {
    $status = strtolower($status);

    if (in_array($status, array('new', 'pending', 'unread', 'received'), true)) {
        return 'new';
    }

    if (in_array($status, array('paid', 'read', 'reviewed', 'processed', 'completed', 'approved'), true)) {
    return 'done';
}

    return 'muted';
};

$status_labels = array(
    'paid' => 'Pagado',
    'pending' => 'Pendiente',
    'rejected' => 'Rechazado',
    'cancelled' => 'Cancelado',
    'refunded' => 'Reembolsado',
    'received' => 'Recibido',
    'new' => 'Nuevo',
    'unread' => 'Sin revisar',
    'read' => 'Revisado',
    'reviewed' => 'Revisado',
    'processed' => 'Procesado',
    'completed' => 'Completado',
    'approved' => 'Aprobado',
);

$rows = array();
$statuses = array();
$triage_counts = array('red' => 0, 'yellow' => 0, 'green' => 0);
$has_triage = false;

foreach ($submissions as $submission) {
    $data = json_decode($submission->response_data, true);

    if (!is_array($data)) {
        $data = array();
    }

    $files = array();

    foreach (BPF_Form_Repository::get_submission_files($submission->id) as $file) {
        $extension = strtolower(pathinfo($file->original_name, PATHINFO_EXTENSION));

        $files[] = array(
            'name' => $file->original_name,
            'size' => size_format($file->file_size),
            'extension' => $extension,
            'is_image' => in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true),
            'url' => wp_nonce_url(
                add_query_arg(
                    array(
                        'action' => 'bpf_access_file',
                        'file_id' => absint($file->id),
                    ),
                    admin_url('admin-post.php')
                ),
                'bpf_access_file_' . absint($file->id)
            ),
        );
    }

    $triage = BPF_Triage::classify($schema, $data);

    if ($triage) {
        $has_triage = true;
        $triage_counts[$triage['level']]++;
    }

    $answers = array();

    foreach ($all_questions as $question) {
        $answer = isset($data[$question['id']]) ? $data[$question['id']] : null;

        $answers[] = array(
            'label' => $question['label'],
            'text' => BPF_Admin_Forms::format_answer($question, $answer),
        );
    }

    if ($purchase_enabled) {
    $payment_status = isset($submission->order_status)
        ? $submission->order_status
        : '';

    $status_map = array(
        'paid' => 'paid',
        'pending' => 'pending',
        'failed' => 'rejected',
        'cancelled' => 'rejected',
        'expired' => 'rejected',
        'refunded' => 'refunded',
    );

    $status = isset($status_map[$payment_status])
        ? $status_map[$payment_status]
        : 'received';
} else {
    // El formulario siempre es "Recibido"; el pago del objeto se muestra aparte.
    $status = 'received';
}

$object_label = '';
$object_tone = 'muted';

if (!$purchase_enabled && !empty($submission->order_status)) {
    $order_state = $submission->order_status;
    $has_payment_id = !empty($submission->order_payment_id);

    if ($order_state === 'paid') {
        $object_label = 'Pagado';
        $object_tone = 'done';
    } elseif ($order_state === 'refunded') {
        $object_label = 'Reembolsado';
    } elseif ($order_state === 'pending' && !$has_payment_id) {
        $object_label = 'Sin pagar';
        $object_tone = 'bad';
    } elseif ($order_state === 'pending') {
        $object_label = 'Confirmando pago';
        $object_tone = 'new';
    } else {
        $object_label = 'Rechazado';
        $object_tone = 'bad';
    }
}

    if (!isset($statuses[$status])) {
        $statuses[$status] = 0;
    }

    $statuses[$status]++;

    $rows[] = array(
        'id' => absint($submission->id),
        'timestamp' => (int) mysql2date('U', $submission->submitted_at),
        'date' => mysql2date(
            get_option('date_format') . ' ' . get_option('time_format'),
            $submission->submitted_at
        ),
        'status' => $status,
        'triage' => $triage,
        'object_label' => $object_label,
        'object_tone' => $object_tone,
        'status_label' => isset($status_labels[$status])
    ? $status_labels[$status]
    : ucfirst($status),
        'answers' => $answers,
        'files' => $files,
        'view_url' => add_query_arg(
            array(
                'page' => 'bakpak-forms',
                'action' => 'view_submission',
                'form_id' => absint($form->id),
                'submission_id' => absint($submission->id),
            ),
            admin_url('admin.php')
        ),
    );
}

$render_triage = function ($triage) {
    if (!$triage) {
        return;
    }
    ?>
    <span
        class="bpf-triage bpf-triage-<?php echo esc_attr($triage['level']); ?>"
        title="<?php echo esc_attr(!empty($triage['reasons']) ? implode(', ', $triage['reasons']) : 'Sin antecedentes'); ?>"
    >
        <i></i><?php echo esc_html(BPF_Triage::label($triage['level'])); ?>
    </span>
    <?php
};

$render_pair = function ($label, $text, $full) {
    $is_empty = $text === '';
    ?>
    <div class="bpf-pair">
        <div class="bpf-pair-label"><?php echo esc_html($label); ?></div>
        <div class="bpf-pair-value<?php echo $is_empty ? ' bpf-cell-empty' : ''; ?>">
            <?php echo $is_empty ? '—' : esc_html($full ? $text : wp_trim_words($text, 30)); ?>
        </div>
    </div>
    <?php
};

$render_files = function ($files) {
    if (empty($files)) {
        return;
    }
    ?>
    <div class="bpf-files">
        <?php foreach ($files as $file) : ?>
            <a
                class="bpf-chip"
                href="<?php echo esc_url($file['url']); ?>"
                target="_blank"
                rel="noopener noreferrer"
                title="<?php echo esc_attr($file['name'] . ' (' . $file['size'] . ')'); ?>"
            >
                <?php if ($file['is_image']) : ?>
                    <img src="<?php echo esc_url($file['url']); ?>" alt="" loading="lazy">
                <?php else : ?>
                    <span class="bpf-chip-ext"><?php echo esc_html($file['extension'] !== '' ? substr($file['extension'], 0, 4) : 'file'); ?></span>
                <?php endif; ?>
                <span class="bpf-chip-name"><?php echo esc_html($file['name']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
};

$icon_chevron = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
$icon_open = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg>';
$icon_clip = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.5l-8.5 8.5a5.5 5.5 0 01-7.8-7.8l9-9a3.7 3.7 0 015.2 5.2l-9 9a1.8 1.8 0 01-2.6-2.6l8.2-8.2"/></svg>';
$icon_search = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>';
$icon_cards = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/></svg>';
$icon_table = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/></svg>';
$icon_download = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/></svg>';
$css_path = dirname(__FILE__, 2) . '/css/bpf-submissions.css';

wp_enqueue_style(
    'bpf-submissions',
    plugins_url('admin/css/bpf-submissions.css', dirname(__FILE__, 3) . '/bakpak-forms.php'),
    array(),
    file_exists($css_path) ? filemtime($css_path) : '1.0'
);

$table_colspan = 5 + count($summary_questions) + ($has_triage ? 1 : 0);
?>

<div class="wrap bpf-resp bpf-view-cards" id="bpf-resp">
    <div class="bpf-resp-head">
        <div>
            <a href="<?php echo esc_url($back_url); ?>" class="bpf-resp-back">
                &larr; <?php esc_html_e('Back to forms', 'bakpak-forms'); ?>
            </a>
            <h1 class="bpf-resp-title"><?php echo esc_html($form->title); ?></h1>
        </div>

        <?php if (!empty($rows)) : ?>
            <a href="<?php echo esc_url($export_url); ?>" class="bpf-btn bpf-btn-dark">
                <?php echo $icon_download; ?>
                <?php esc_html_e('Export to Excel', 'bakpak-forms'); ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if (empty($rows)) : ?>

        <div class="bpf-empty">
            <strong><?php esc_html_e('No responses yet.', 'bakpak-forms'); ?></strong>
            <span><?php esc_html_e('New responses will appear here as soon as they arrive.', 'bakpak-forms'); ?></span>
        </div>

    <?php else : ?>

        <div class="bpf-tabs" id="bpf-tabs">
            <button type="button" class="bpf-tab is-active" data-status="all">
                <?php esc_html_e('All', 'bakpak-forms'); ?>
                <span class="bpf-tab-count"><?php echo absint(count($rows)); ?></span>
            </button>

            <?php foreach ($statuses as $status_key => $status_total) : ?>
                <button type="button" class="bpf-tab" data-status="<?php echo esc_attr($status_key); ?>">
                    <?php
echo esc_html(
    isset($status_labels[$status_key])
        ? $status_labels[$status_key]
        : ucfirst($status_key)
);
?>
                    <span class="bpf-tab-count"><?php echo absint($status_total); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <?php if ($has_triage) : ?>
            <div class="bpf-levels" id="bpf-levels">
                <button type="button" class="bpf-level is-active" data-level="all">
                    <?php esc_html_e('All levels', 'bakpak-forms'); ?>
                </button>
                <?php foreach (array('red', 'yellow', 'green') as $level_key) : ?>
                    <button type="button" class="bpf-level bpf-level-<?php echo esc_attr($level_key); ?>" data-level="<?php echo esc_attr($level_key); ?>">
                        <i></i><?php echo esc_html(BPF_Triage::label($level_key)); ?>
                        <span class="bpf-tab-count"><?php echo absint($triage_counts[$level_key]); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="bpf-toolbar">
            <div class="bpf-search">
                <?php echo $icon_search; ?>
                <input
                    type="search"
                    id="bpf-responses-search"
                    placeholder="<?php esc_attr_e('Search responses...', 'bakpak-forms'); ?>"
                    autocomplete="off"
                >
            </div>

            <select class="bpf-select" id="bpf-sort" aria-label="<?php esc_attr_e('Sort', 'bakpak-forms'); ?>">
                <option value="desc"><?php esc_html_e('Newest first', 'bakpak-forms'); ?></option>
                <option value="asc"><?php esc_html_e('Oldest first', 'bakpak-forms'); ?></option>
                <?php if ($has_triage) : ?>
                    <option value="risk"><?php esc_html_e('Severity (red first)', 'bakpak-forms'); ?></option>
                <?php endif; ?>
            </select>

            <div class="bpf-segment" id="bpf-view-switch">
                <button type="button" class="is-active" data-view="cards">
                    <?php echo $icon_cards; ?>
                    <?php esc_html_e('Cards', 'bakpak-forms'); ?>
                </button>
                <button type="button" data-view="table">
                    <?php echo $icon_table; ?>
                    <?php esc_html_e('Table', 'bakpak-forms'); ?>
                </button>
            </div>

            <div class="bpf-toolbar-end">
                <button
                    type="button"
                    class="bpf-link-btn"
                    id="bpf-expand-all"
                    data-expand="<?php esc_attr_e('Expand all', 'bakpak-forms'); ?>"
                    data-collapse="<?php esc_attr_e('Collapse all', 'bakpak-forms'); ?>"
                >
                    <?php esc_html_e('Expand all', 'bakpak-forms'); ?>
                </button>

                <span
                    class="bpf-count"
                    id="bpf-count"
                    data-one="<?php esc_attr_e('%d response', 'bakpak-forms'); ?>"
                    data-many="<?php esc_attr_e('%d responses', 'bakpak-forms'); ?>"
                ></span>
            </div>
        </div>

        <div id="bpf-cards">
            <?php foreach ($rows as $row) : ?>
                <?php $has_more = !empty($extra_questions); ?>
                <article
                    class="bpf-card-item bpf-r-card"
                    data-id="<?php echo absint($row['id']); ?>"
                    data-ts="<?php echo absint($row['timestamp']); ?>"
                    data-status="<?php echo esc_attr($row['status']); ?>"
                    data-level="<?php echo esc_attr($row['triage'] ? $row['triage']['level'] : ''); ?>"
                    data-rank="<?php echo absint($row['triage'] ? BPF_Triage::rank($row['triage']['level']) : 0); ?>"
                >
                    <div class="bpf-r-head">
                        <span class="bpf-r-id">#<?php echo absint($row['id']); ?></span>

                        <?php $render_triage($row['triage']); ?>

                        <span class="bpf-status bpf-tone-<?php echo esc_attr($status_tone($row['status'])); ?>">
                            <i></i><?php echo esc_html($row['status_label']); ?>
                        </span>

                        <?php if ($row['object_label'] !== '') : ?>
                            <span class="bpf-status bpf-object-badge bpf-tone-<?php echo esc_attr($row['object_tone']); ?>">
                                <i></i><?php echo esc_html('Objeto: ' . $row['object_label']); ?>
                            </span>
                        <?php endif; ?>

                        <span class="bpf-r-date"><?php echo esc_html($row['date']); ?></span>

                        <div class="bpf-r-tools">
                            <?php if (!empty($row['files'])) : ?>
                                <span class="bpf-files-count">
                                    <?php echo $icon_clip; ?>
                                    <?php echo absint(count($row['files'])); ?>
                                </span>
                            <?php endif; ?>

                            <a
                                href="<?php echo esc_url($row['view_url']); ?>"
                                class="bpf-icon-btn"
                                title="<?php esc_attr_e('View', 'bakpak-forms'); ?>"
                                aria-label="<?php esc_attr_e('View', 'bakpak-forms'); ?>"
                            >
                                <?php echo $icon_open; ?>
                            </a>

                            <?php if ($has_more) : ?>
                                <button
                                    type="button"
                                    class="bpf-icon-btn bpf-toggle"
                                    aria-expanded="false"
                                    aria-label="<?php esc_attr_e('Show all answers', 'bakpak-forms'); ?>"
                                >
                                    <?php echo $icon_chevron; ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bpf-grid">
                        <?php foreach ($summary_questions as $index => $question) : ?>
                            <?php $render_pair($row['answers'][$index]['label'], $row['answers'][$index]['text'], false); ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($has_more) : ?>
                        <div class="bpf-more" data-more hidden>
                            <div class="bpf-grid" style="margin-top: 0;">
                                <?php foreach ($extra_questions as $offset => $question) : ?>
                                    <?php $index = count($summary_questions) + $offset; ?>
                                    <?php $render_pair($row['answers'][$index]['label'], $row['answers'][$index]['text'], true); ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php $render_files($row['files']); ?>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="bpf-table-card" id="bpf-table-wrap">
            <table class="bpf-t" id="bpf-table">
                <thead>
                    <tr>
                        <th style="width: 70px;">#</th>
                        <?php if ($has_triage) : ?>
                            <th style="width: 100px;"><?php esc_html_e('Level', 'bakpak-forms'); ?></th>
                        <?php endif; ?>
                        <th style="width: 180px;"><?php esc_html_e('Date', 'bakpak-forms'); ?></th>
                        <th style="width: 120px;"><?php esc_html_e('Status', 'bakpak-forms'); ?></th>

                        <?php foreach ($summary_questions as $question) : ?>
                            <th><?php echo esc_html(wp_trim_words($question['label'], 6)); ?></th>
                        <?php endforeach; ?>

                        <th style="width: 80px;"><?php esc_html_e('Files', 'bakpak-forms'); ?></th>
                        <th style="width: 96px;"></th>
                    </tr>
                </thead>

                <?php foreach ($rows as $row) : ?>
                    <tbody
                        class="bpf-t-group"
                        data-id="<?php echo absint($row['id']); ?>"
                        data-ts="<?php echo absint($row['timestamp']); ?>"
                        data-status="<?php echo esc_attr($row['status']); ?>"
                        data-level="<?php echo esc_attr($row['triage'] ? $row['triage']['level'] : ''); ?>"
                        data-rank="<?php echo absint($row['triage'] ? BPF_Triage::rank($row['triage']['level']) : 0); ?>"
                    >
                        <tr class="bpf-t-row">
                            <td><strong>#<?php echo absint($row['id']); ?></strong></td>

                            <?php if ($has_triage) : ?>
                                <td><?php $render_triage($row['triage']); ?></td>
                            <?php endif; ?>

                            <td><?php echo esc_html($row['date']); ?></td>

                            <td>
                                <span class="bpf-status bpf-tone-<?php echo esc_attr($status_tone($row['status'])); ?>">
                                    <i></i><?php echo esc_html($row['status_label']); ?>
                                </span>

                                <?php if ($row['object_label'] !== '') : ?>
                                    <span class="bpf-status bpf-object-badge bpf-tone-<?php echo esc_attr($row['object_tone']); ?>">
                                        <i></i><?php echo esc_html('Objeto: ' . $row['object_label']); ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <?php foreach ($summary_questions as $index => $question) : ?>
                                <?php $text = $row['answers'][$index]['text']; ?>
                                <td>
                                    <?php if ($text === '') : ?>
                                        <span class="bpf-cell-empty">—</span>
                                    <?php else : ?>
                                        <div class="bpf-t-cell"><?php echo esc_html(wp_trim_words($text, 14)); ?></div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>

                            <td>
                                <span class="bpf-badge <?php echo empty($row['files']) ? 'bpf-badge-muted' : ''; ?>">
                                    <?php echo absint(count($row['files'])); ?>
                                </span>
                            </td>

                            <td>
                                <div class="bpf-t-actions">
                                    <a
                                        href="<?php echo esc_url($row['view_url']); ?>"
                                        class="bpf-icon-btn"
                                        title="<?php esc_attr_e('View', 'bakpak-forms'); ?>"
                                        aria-label="<?php esc_attr_e('View', 'bakpak-forms'); ?>"
                                    >
                                        <?php echo $icon_open; ?>
                                    </a>

                                    <?php if (!empty($all_questions) || !empty($row['files'])) : ?>
                                        <button
                                            type="button"
                                            class="bpf-icon-btn bpf-toggle"
                                            aria-expanded="false"
                                            aria-label="<?php esc_attr_e('Show all answers', 'bakpak-forms'); ?>"
                                        >
                                            <?php echo $icon_chevron; ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <?php if (!empty($all_questions) || !empty($row['files'])) : ?>
                            <tr class="bpf-t-detail" data-more hidden>
                                <td colspan="<?php echo absint($table_colspan); ?>">
                                    <div class="bpf-grid">
                                        <?php foreach ($row['answers'] as $answer_item) : ?>
                                            <?php $render_pair($answer_item['label'], $answer_item['text'], true); ?>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php $render_files($row['files']); ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="bpf-empty bpf-hidden" id="bpf-noresults">
            <strong><?php esc_html_e('No matching responses.', 'bakpak-forms'); ?></strong>
            <span><?php esc_html_e('Try a different search or filter.', 'bakpak-forms'); ?></span>
        </div>

        <script>
            (function () {
                var root = document.getElementById('bpf-resp');
                var cardsWrap = document.getElementById('bpf-cards');
                var table = document.getElementById('bpf-table');
                var search = document.getElementById('bpf-responses-search');
                var sortSelect = document.getElementById('bpf-sort');
                var countEl = document.getElementById('bpf-count');
                var noResults = document.getElementById('bpf-noresults');
                var expandBtn = document.getElementById('bpf-expand-all');
                var tabs = Array.prototype.slice.call(document.querySelectorAll('#bpf-tabs .bpf-tab'));
                var viewButtons = Array.prototype.slice.call(document.querySelectorAll('#bpf-view-switch button'));
                var cards = Array.prototype.slice.call(cardsWrap.querySelectorAll('.bpf-r-card'));
                var groups = Array.prototype.slice.call(table.querySelectorAll('.bpf-t-group'));
                var texts = {};
                var state = { status: 'all', level: 'all', term: '', expanded: false };
                var levelButtons = Array.prototype.slice.call(document.querySelectorAll('#bpf-levels .bpf-level'));

                cards.forEach(function (card) {
                    texts[card.getAttribute('data-id')] = card.textContent.toLowerCase().replace(/\s+/g, ' ');
                });

                function matches(item) {
                    var statusOk = state.status === 'all' || item.getAttribute('data-status') === state.status;
                    var termOk = state.term === '' || texts[item.getAttribute('data-id')].indexOf(state.term) !== -1;
                    var levelOk = state.level === 'all' || item.getAttribute('data-level') === state.level;
                    return statusOk && termOk && levelOk;
                }

                function apply() {
                    var visible = 0;

                    cards.forEach(function (card) {
                        var show = matches(card);
                        card.classList.toggle('bpf-hidden', !show);
                        if (show) {
                            visible++;
                        }
                    });

                    groups.forEach(function (group) {
                        group.classList.toggle('bpf-hidden', !matches(group));
                    });

                    var template = visible === 1 ? countEl.getAttribute('data-one') : countEl.getAttribute('data-many');
                    countEl.textContent = template.replace('%d', visible);
                    noResults.classList.toggle('bpf-hidden', visible !== 0);
                    document.getElementById('bpf-table-wrap').classList.toggle('bpf-hidden', visible === 0);
                }

                function sortItems() {
                    var byRisk = sortSelect.value === 'risk';
                    var dir = sortSelect.value === 'asc' ? 1 : -1;

                    function compare(a, b) {
    var priorities = {
        paid: 0,
        pending: 1,
        rejected: 2
    };

    if (byRisk) {
        var rankDiff = Number(b.getAttribute('data-rank')) - Number(a.getAttribute('data-rank'));

        if (rankDiff !== 0) {
            return rankDiff;
        }

        return Number(b.getAttribute('data-ts')) - Number(a.getAttribute('data-ts'));
    }

    var statusA = a.getAttribute('data-status');
    var statusB = b.getAttribute('data-status');

    var priorityA = typeof priorities[statusA] !== 'undefined'
        ? priorities[statusA]
        : 3;

    var priorityB = typeof priorities[statusB] !== 'undefined'
        ? priorities[statusB]
        : 3;

    if (priorityA !== priorityB) {
        return priorityA - priorityB;
    }

    var diff = Number(a.getAttribute('data-ts')) - Number(b.getAttribute('data-ts'));

    if (diff === 0) {
        diff = Number(a.getAttribute('data-id')) - Number(b.getAttribute('data-id'));
    }

    return diff * dir;
}

                    cards.sort(compare).forEach(function (card) {
                        cardsWrap.appendChild(card);
                    });

                    groups.sort(compare).forEach(function (group) {
                        table.appendChild(group);
                    });
                }

                function setItem(item, open) {
                    var more = item.querySelector('[data-more]');

                    if (!more) {
                        return;
                    }

                    more.hidden = !open;
                    item.classList.toggle('is-open', open);

                    var toggle = item.querySelector('.bpf-toggle');

                    if (toggle) {
                        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    }
                }

                function toggleItem(item) {
                    var more = item.querySelector('[data-more]');

                    if (more) {
                        setItem(item, more.hidden);
                    }
                }

                function setView(view) {
                    root.classList.toggle('bpf-view-cards', view === 'cards');
                    root.classList.toggle('bpf-view-table', view === 'table');

                    viewButtons.forEach(function (button) {
                        button.classList.toggle('is-active', button.getAttribute('data-view') === view);
                    });

                    try {
                        window.localStorage.setItem('bpf_responses_view', view);
                    } catch (error) {}
                }

                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        state.status = tab.getAttribute('data-status');
                        tabs.forEach(function (other) {
                            other.classList.toggle('is-active', other === tab);
                        });
                        apply();
                    });
                });

                levelButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        state.level = button.getAttribute('data-level');
                        levelButtons.forEach(function (other) {
                            other.classList.toggle('is-active', other === button);
                        });
                        apply();
                    });
                });

                viewButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        setView(button.getAttribute('data-view'));
                    });
                });

                search.addEventListener('input', function () {
                    state.term = search.value.toLowerCase().trim();
                    apply();
                });

                sortSelect.addEventListener('change', sortItems);

                expandBtn.addEventListener('click', function () {
                    state.expanded = !state.expanded;

                    cards.concat(groups).forEach(function (item) {
                        setItem(item, state.expanded);
                    });

                    expandBtn.textContent = state.expanded
                        ? expandBtn.getAttribute('data-collapse')
                        : expandBtn.getAttribute('data-expand');
                });

                root.addEventListener('click', function (event) {
                    var toggle = event.target.closest('.bpf-toggle');

                    if (toggle) {
                        toggleItem(toggle.closest('.bpf-r-card') || toggle.closest('.bpf-t-group'));
                        return;
                    }

                    var row = event.target.closest('.bpf-t-row');

                    if (row && !event.target.closest('a, button')) {
                        toggleItem(row.closest('.bpf-t-group'));
                    }
                });

                var saved = 'cards';

                try {
                    saved = window.localStorage.getItem('bpf_responses_view') === 'table' ? 'table' : 'cards';
                } catch (error) {}

                setView(saved);
                sortItems();
                apply();
            })();
        </script>

    <?php endif; ?>
</div>