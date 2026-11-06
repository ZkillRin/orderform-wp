<?php

if (!defined('ABSPATH')) {
    exit;
}

$page_url = admin_url('admin.php');

$all_forms = BPF_Forms::get_all('');

$status_counts = array(
    'draft' => 0,
    'published' => 0,
    'closed' => 0,
    'archived' => 0,
);

foreach ($all_forms as $item) {
    if (isset($status_counts[$item->status])) {
        $status_counts[$item->status]++;
    }
}

$tabs = array(
    '' => array(__('Todos', 'bakpak-forms'), count($all_forms)),
    'draft' => array(__('Borradores', 'bakpak-forms'), $status_counts['draft']),
    'published' => array(__('Publicados', 'bakpak-forms'), $status_counts['published']),
    'closed' => array(__('Cerrados', 'bakpak-forms'), $status_counts['closed']),
    'archived' => array(__('Archivados', 'bakpak-forms'), $status_counts['archived']),
);

$status_labels = array(
    'draft' => __('Borrador', 'bakpak-forms'),
    'published' => __('Publicado', 'bakpak-forms'),
    'closed' => __('Cerrado', 'bakpak-forms'),
    'archived' => __('Archivado', 'bakpak-forms'),
);

$create_url = add_query_arg(
    array(
        'page' => 'bakpak-forms',
        'action' => 'create',
    ),
    $page_url
);

$spanish_months = array('ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic');

$format_date = function ($mysql_datetime) use ($spanish_months) {
    $timestamp = strtotime((string) $mysql_datetime . ' UTC');

    if ($timestamp === false) {
        return '';
    }

    return gmdate('j', $timestamp)
        . ' ' . $spanish_months[(int) gmdate('n', $timestamp) - 1]
        . ' ' . gmdate('Y H:i', $timestamp);
};

$render_action = function ($action, $form_id, $label, $class = '', $confirm = '') {
    $nonce = wp_create_nonce('bpf_' . $action . '_form_' . absint($form_id));
    ?>
    <form
        method="post"
        action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
        class="bpf-menu-form"
        <?php if ($confirm !== '') : ?>
            onsubmit="return confirm('<?php echo esc_js($confirm); ?>');"
        <?php endif; ?>
    >
        <input type="hidden" name="action" value="<?php echo esc_attr('bpf_' . $action . '_form'); ?>">
        <input type="hidden" name="form_id" value="<?php echo absint($form_id); ?>">
        <input type="hidden" name="_wpnonce" value="<?php echo esc_attr($nonce); ?>">

        <button type="submit" class="bpf-menu-item <?php echo esc_attr($class); ?>">
            <?php echo esc_html($label); ?>
        </button>
    </form>
    <?php
};
?>

<div class="wrap bpf-forms">
    <div class="bpf-forms-header">
        <h1 class="bpf-forms-title"><?php esc_html_e('Formularios', 'bakpak-forms'); ?></h1>

        <a href="<?php echo esc_url($create_url); ?>" class="bpf-btn-primary">
            <?php esc_html_e('Crear formulario', 'bakpak-forms'); ?>
        </a>
    </div>

    <hr class="wp-header-end">

    <nav class="bpf-tabs" aria-label="<?php esc_attr_e('Filtrar formularios por estado', 'bakpak-forms'); ?>">
        <?php foreach ($tabs as $tab_status => $tab) : ?>
            <?php
            $tab_url = $tab_status === ''
                ? add_query_arg(array('page' => 'bakpak-forms'), $page_url)
                : add_query_arg(array('page' => 'bakpak-forms', 'status' => $tab_status), $page_url);
            ?>
            <a href="<?php echo esc_url($tab_url); ?>" class="bpf-tab <?php echo $status_filter === $tab_status ? 'is-active' : ''; ?>">
                <?php echo esc_html($tab[0]); ?>
                <span class="bpf-tab-count"><?php echo absint($tab[1]); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (empty($forms)) : ?>

        <div class="bpf-empty">
            <h2>
                <?php
                echo $status_filter === ''
                    ? esc_html__('Aún no hay formularios', 'bakpak-forms')
                    : esc_html__('No hay formularios con este estado', 'bakpak-forms');
                ?>
            </h2>

            <p>
                <?php
                echo $status_filter === ''
                    ? esc_html__('Crea tu primer formulario para empezar a recibir respuestas.', 'bakpak-forms')
                    : esc_html__('Prueba con otro filtro o crea un formulario nuevo.', 'bakpak-forms');
                ?>
            </p>

            <a href="<?php echo esc_url($create_url); ?>" class="bpf-btn-primary">
                <?php esc_html_e('Crear formulario', 'bakpak-forms'); ?>
            </a>
        </div>

    <?php else : ?>

        <div class="bpf-toolbar">
            <div class="bpf-search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
                <input
                    type="search"
                    id="bpf-forms-search"
                    placeholder="<?php esc_attr_e('Buscar un formulario...', 'bakpak-forms'); ?>"
                    autocomplete="off"
                >
            </div>

            <span class="bpf-count">
                <?php printf(esc_html(_n('%d formulario', '%d formularios', count($forms), 'bakpak-forms')), count($forms)); ?>
            </span>
        </div>

        <div class="bpf-list" id="bpf-forms-list">
            <?php foreach ($forms as $form) : ?>
                <?php
                $form_id = absint($form->id);
                $status = (string) $form->status;
                $is_public = in_array($status, array('published', 'closed'), true);
                $responses = isset($submission_counts[$form_id]) ? absint($submission_counts[$form_id]) : 0;

                $builder_url = add_query_arg(
                    array('page' => 'bakpak-forms', 'action' => 'builder', 'form_id' => $form_id),
                    $page_url
                );

                $edit_url = add_query_arg(
                    array('page' => 'bakpak-forms', 'action' => 'edit', 'form_id' => $form_id),
                    $page_url
                );

                $responses_url = add_query_arg(
                    array('page' => 'bakpak-forms', 'action' => 'submissions', 'form_id' => $form_id),
                    $page_url
                );

                $public_url = home_url('/forms/' . $form->slug . '/');
                ?>
                <div class="bpf-row" data-title="<?php echo esc_attr($form->title); ?>">
                    <div class="bpf-row-main">
                        <a href="<?php echo esc_url($status === 'archived' ? $responses_url : $builder_url); ?>" class="bpf-row-title">
                            <?php echo esc_html($form->title); ?>
                        </a>

                        <div class="bpf-row-meta">
                            <span class="bpf-status">
                                <span class="bpf-dot is-<?php echo esc_attr($status); ?>"></span>
                                <?php echo esc_html(isset($status_labels[$status]) ? $status_labels[$status] : $status); ?>
                            </span>

                            <span>
                                <?php printf(esc_html__('Actualizado el %s', 'bakpak-forms'), esc_html($format_date($form->updated_at))); ?>
                            </span>
                        </div>

                        <div class="bpf-row-id">#<?php echo $form_id; ?></div>
                    </div>

                    <div class="bpf-row-actions">
                        <a
                            href="<?php echo esc_url($responses_url); ?>"
                            class="bpf-resp <?php echo $responses ? '' : 'is-empty'; ?>"
                            title="<?php esc_attr_e('Respuestas', 'bakpak-forms'); ?>"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 20V10M12 20V4M18 20v-7"></path></svg>
                            <?php echo $responses; ?>
                        </a>

                        <?php if ($status !== 'archived') : ?>
                            <a
                                href="<?php echo esc_url($builder_url); ?>"
                                class="bpf-icon-btn"
                                title="<?php esc_attr_e('Editar preguntas', 'bakpak-forms'); ?>"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"></path></svg>
                            </a>
                        <?php endif; ?>

                        <details class="bpf-menu-wrap">
                            <summary class="bpf-icon-btn" title="<?php esc_attr_e('Más acciones', 'bakpak-forms'); ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"></circle><circle cx="12" cy="12" r="1.8"></circle><circle cx="12" cy="19" r="1.8"></circle></svg>
                            </summary>

                            <div class="bpf-menu">
                                <?php if ($status === 'archived') : ?>

                                    <?php $render_action('restore', $form_id, __('Restaurar como borrador', 'bakpak-forms')); ?>

                                <?php else : ?>

                                    <a href="<?php echo esc_url($edit_url); ?>" class="bpf-menu-item">
                                        <?php esc_html_e('Editar detalles', 'bakpak-forms'); ?>
                                    </a>

                                    <?php if ($is_public) : ?>
                                        <a href="<?php echo esc_url($public_url); ?>" class="bpf-menu-item" target="_blank" rel="noopener noreferrer">
                                            <?php esc_html_e('Ver formulario', 'bakpak-forms'); ?>
                                        </a>
                                    <?php endif; ?>

                                    <?php $render_action('duplicate', $form_id, __('Duplicar', 'bakpak-forms')); ?>

                                    <div class="bpf-menu-sep"></div>

                                    <?php if ($status === 'draft') : ?>
                                        <?php $render_action('publish', $form_id, __('Publicar', 'bakpak-forms')); ?>
                                    <?php endif; ?>

                                    <?php if ($status === 'published') : ?>
                                        <?php $render_action('close', $form_id, __('Cerrar formulario', 'bakpak-forms')); ?>
                                    <?php endif; ?>

                                    <?php if ($status === 'closed') : ?>
                                        <?php $render_action('reopen', $form_id, __('Reabrir formulario', 'bakpak-forms')); ?>
                                    <?php endif; ?>

                                    <?php if ($is_public) : ?>
                                        <?php $render_action('unpublish', $form_id, __('Despublicar', 'bakpak-forms')); ?>
                                    <?php endif; ?>

                                    <?php $render_action('archive', $form_id, __('Archivar', 'bakpak-forms')); ?>

                                <?php endif; ?>

                                <div class="bpf-menu-sep"></div>

                                <?php
                                $render_action(
                                    'delete',
                                    $form_id,
                                    __('Eliminar', 'bakpak-forms'),
                                    'is-danger',
                                    __('¿Eliminar este formulario y todas sus respuestas de forma permanente?', 'bakpak-forms')
                                );
                                ?>
                            </div>
                        </details>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="bpf-no-match" id="bpf-forms-no-match">
            <?php esc_html_e('Ningún formulario coincide con tu búsqueda.', 'bakpak-forms'); ?>
        </p>

        <script>
            (function () {
                var input = document.getElementById('bpf-forms-search');
                var rows = document.querySelectorAll('#bpf-forms-list .bpf-row');
                var noMatch = document.getElementById('bpf-forms-no-match');

                input.addEventListener('input', function () {
                    var term = input.value.toLowerCase();
                    var visible = 0;

                    rows.forEach(function (row) {
                        var match = row.getAttribute('data-title').toLowerCase().indexOf(term) !== -1;
                        row.style.display = match ? '' : 'none';

                        if (match) {
                            visible++;
                        }
                    });

                    noMatch.style.display = visible === 0 ? 'block' : 'none';
                });

                document.addEventListener('click', function (event) {
                    document.querySelectorAll('.bpf-menu-wrap[open]').forEach(function (menu) {
                        if (!menu.contains(event.target)) {
                            menu.removeAttribute('open');
                        }
                    });
                });

                document.querySelectorAll('.bpf-menu-wrap').forEach(function (menu) {
                    menu.addEventListener('toggle', function () {
                        menu.closest('.bpf-row').classList.toggle('has-open-menu', menu.hasAttribute('open'));
                    });
                });
            })();
        </script>

    <?php endif; ?>
</div>