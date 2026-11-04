
<?php

if (!defined('ABSPATH')) {
    exit;
}

$back_url = admin_url('admin.php?page=bakpak-forms');

$rich_text = isset($schema['settings']['rich_text']) && is_array($schema['settings']['rich_text'])
    ? $schema['settings']['rich_text']
    : array();

$allowed_rich_html = array(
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

$title_html = !empty($rich_text['title'])
    ? $rich_text['title']
    : esc_html($form->title);

$description_html = !empty($rich_text['description'])
    ? $rich_text['description']
    : esc_html($form->description);

$status_labels = array(
    'draft' => __('Borrador', 'bakpak-forms'),
    'published' => __('Publicado', 'bakpak-forms'),
    'archived' => __('Archivado', 'bakpak-forms'),
);

$status_label = isset($status_labels[$form->status])
    ? $status_labels[$form->status]
    : $form->status;

$sections = isset($schema['sections']) && is_array($schema['sections'])
    ? $schema['sections']
    : array();

$question_count = 0;

foreach ($sections as $section) {
    if (isset($section['questions']) && is_array($section['questions'])) {
        $question_count += count($section['questions']);
    }
}

$schema_json = wp_json_encode(
    $schema,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
?>

<div class="wrap bpf-builder-wrap">

    <div class="bpf-builder-header">
        <a href="<?php echo esc_url($back_url); ?>" class="bpf-back-link">
            <span class="dashicons dashicons-arrow-left-alt2"></span>
            <?php esc_html_e('Volver a formularios', 'bakpak-forms'); ?>
        </a>
    </div>

    <div class="bpf-builder-layout">

        <main class="bpf-builder-main">

            <form
                id="bpf-builder-form"
                method="post"
                action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
            >

                <input type="hidden" name="action" value="bpf_save_schema">

                <input
                    type="hidden"
                    name="form_id"
                    value="<?php echo esc_attr($form->id); ?>"
                >

                <input type="hidden" name="form_title" id="bpf-form-title-value">

                <input type="hidden" name="form_description" id="bpf-form-description-value">

                <?php wp_nonce_field('bpf_save_schema_' . absint($form->id)); ?>

                <textarea
                    name="schema_json"
                    id="bpf-schema-source"
                    hidden
                ><?php echo esc_textarea($schema_json); ?></textarea>

                <div class="bpf-form-details-card">

                    <div class="bpf-form-field">

                        <label for="bpf-form-title">
                            <?php esc_html_e('Título del formulario', 'bakpak-forms'); ?>
                        </label>

                        <div class="bpf-rich-toolbar" data-editor-target="title">

                            <button type="button" data-rich-command="bold" aria-label="Negrita">
                                <strong>B</strong>
                            </button>

                            <button type="button" data-rich-command="italic" aria-label="Cursiva">
                                <em>I</em>
                            </button>

                            <button type="button" data-rich-command="underline" aria-label="Subrayado">
                                <u>U</u>
                            </button>

                            <select data-rich-size aria-label="Tamaño del texto">
                                <option value="">Tamaño</option>
                                <option value="bpf-text-xs">12 px</option>
                                <option value="bpf-text-sm">14 px</option>
                                <option value="bpf-text-md">16 px</option>
                                <option value="bpf-text-lg">18 px</option>
                                <option value="bpf-text-xl">24 px</option>
                                <option value="bpf-text-2xl">32 px</option>
                            </select>

                        </div>

                        <div
                            id="bpf-form-title"
                            class="bpf-rich-editor bpf-form-title"
                            contenteditable="true"
                            role="textbox"
                            aria-label="Título del formulario"
                            data-rich-editor="title"
                            data-placeholder="Escribe el título de tu formulario"
                        ><?php echo wp_kses($title_html, $allowed_rich_html); ?></div>

                    </div>

                    <div class="bpf-form-field">

                        <label for="bpf-form-description">
                            <?php esc_html_e('Descripción general', 'bakpak-forms'); ?>
                        </label>

                        <div class="bpf-rich-toolbar" data-editor-target="description">

                            <button
                                type="button"
                                data-rich-image
                                aria-label="Insertar imagen"
                                title="Insertar imagen"
                            >
                                <span class="dashicons dashicons-format-image"></span>
                            </button>

                            <button type="button" data-rich-command="bold" aria-label="Negrita">
                                <strong>B</strong>
                            </button>

                            <button type="button" data-rich-command="italic" aria-label="Cursiva">
                                <em>I</em>
                            </button>

                            <button type="button" data-rich-command="underline" aria-label="Subrayado">
                                <u>U</u>
                            </button>

                            <select data-rich-size aria-label="Tamaño del texto">
                                <option value="">Tamaño</option>
                                <option value="bpf-text-xs">12 px</option>
                                <option value="bpf-text-sm">14 px</option>
                                <option value="bpf-text-md">16 px</option>
                                <option value="bpf-text-lg">18 px</option>
                                <option value="bpf-text-xl">24 px</option>
                                <option value="bpf-text-2xl">32 px</option>
                            </select>

                        </div>

                        <div
                            id="bpf-form-description"
                            class="bpf-rich-editor bpf-form-description"
                            contenteditable="true"
                            role="textbox"
                            aria-label="Descripción general"
                            data-rich-editor="description"
                            data-placeholder="Describe de qué trata tu formulario (opcional)"
                        ><?php echo wp_kses($description_html, $allowed_rich_html); ?></div>

                    </div>

                </div>

                <div class="bpf-builder-content-heading">
                    <h2><?php esc_html_e('Preguntas', 'bakpak-forms'); ?></h2>

                    <p>
                        <?php esc_html_e('Agrega, edita y organiza las preguntas de tu formulario.', 'bakpak-forms'); ?>
                    </p>
                </div>

                <div id="bpf-builder-canvas" class="bpf-builder-canvas">

                    <div class="bpf-builder-empty">
                        <span class="dashicons dashicons-feedback"></span>

                        <h2><?php esc_html_e('Comienza a crear tu formulario', 'bakpak-forms'); ?></h2>

                        <p>
                            <?php esc_html_e('Selecciona un tipo de pregunta para comenzar.', 'bakpak-forms'); ?>
                        </p>
                    </div>

                </div>

                <div class="bpf-builder-footer">

                    <span class="bpf-builder-status">
                        <?php echo esc_html($status_label); ?>
                    </span>

                    <div class="bpf-builder-footer-actions">

                        <button
                            type="button"
                            class="button"
                            id="bpf-preview-button"
                        >
                            <?php esc_html_e('Vista previa', 'bakpak-forms'); ?>
                        </button>

                        <button
                            type="submit"
                            class="button button-primary"
                        >
                            <?php esc_html_e('Guardar formulario', 'bakpak-forms'); ?>
                        </button>

                    </div>

                </div>

            </form>

        </main>

        <aside class="bpf-builder-sidebar">

            <div class="bpf-sidebar-card">

                <h2><?php esc_html_e('Agregar pregunta', 'bakpak-forms'); ?></h2>

                <p>
                    <?php esc_html_e('Selecciona el tipo de pregunta que deseas agregar.', 'bakpak-forms'); ?>
                </p>

                <div class="bpf-question-types">

                    <button type="button" class="bpf-question-type" data-question-type="short_text">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                        <span><?php esc_html_e('Texto corto', 'bakpak-forms'); ?></span>
                    </button>

                    <button type="button" class="bpf-question-type" data-question-type="paragraph">
                        <span class="dashicons dashicons-text"></span>
                        <span><?php esc_html_e('Párrafo', 'bakpak-forms'); ?></span>
                    </button>

                    <button type="button" class="bpf-question-type" data-question-type="multiple_choice">
                        <span class="dashicons dashicons-marker"></span>
                        <span><?php esc_html_e('Opción múltiple', 'bakpak-forms'); ?></span>
                    </button>

                    <button type="button" class="bpf-question-type" data-question-type="checkboxes">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <span><?php esc_html_e('Casillas de verificación', 'bakpak-forms'); ?></span>
                    </button>

                    <button type="button" class="bpf-question-type" data-question-type="dropdown">
                        <span class="dashicons dashicons-arrow-down-alt2"></span>
                        <span><?php esc_html_e('Lista desplegable', 'bakpak-forms'); ?></span>
                    </button>

                    <button type="button" class="bpf-question-type" data-question-type="file_upload">
                        <span class="dashicons dashicons-upload"></span>
                        <span><?php esc_html_e('Subir archivo', 'bakpak-forms'); ?></span>
                    </button>

                </div>

            </div>

            <div class="bpf-sidebar-card">

                <h2><?php esc_html_e('Información del formulario', 'bakpak-forms'); ?></h2>

                <p>
                    <strong><?php esc_html_e('ID:', 'bakpak-forms'); ?></strong>
                    <?php echo esc_html($form->id); ?>
                </p>

                <p>
                    <strong><?php esc_html_e('Identificador:', 'bakpak-forms'); ?></strong>
                    <?php echo esc_html($form->slug); ?>
                </p>

                <p>
                    <strong><?php esc_html_e('Preguntas:', 'bakpak-forms'); ?></strong>
                    <span id="bpf-question-count">
                        <?php echo esc_html($question_count); ?>
                    </span>
                </p>

            </div>

        </aside>

    </div>

</div>
