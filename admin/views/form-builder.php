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

$status = (string) $form->status;

$status_labels = array(
    'draft' => __('Borrador', 'bakpak-forms'),
    'published' => __('Publicado', 'bakpak-forms'),
    'closed' => __('Cerrado', 'bakpak-forms'),
    'archived' => __('Archivado', 'bakpak-forms'),
);

$status_label = isset($status_labels[$status])
    ? $status_labels[$status]
    : $status;

$is_draft = $status === 'draft';
$is_public = in_array($status, array('published', 'closed'), true);

$public_url = home_url('/forms/' . $form->slug . '/');
$publish_nonce = wp_create_nonce('bpf_publish_form_' . absint($form->id));
$preview_css_url = BPF_PLUGIN_URL . 'admin/css/bpf-preview.css';

$schema_json = wp_json_encode(
    $schema,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
?>

<div
    class="wrap bpf-editor"
    id="bpf-editor"
    data-form-id="<?php echo esc_attr($form->id); ?>"
    data-status="<?php echo esc_attr($status); ?>"
    data-publish-nonce="<?php echo esc_attr($publish_nonce); ?>"
    data-public-url="<?php echo esc_url($public_url); ?>"
    data-preview-css="<?php echo esc_url($preview_css_url); ?>"
>

    <form
        id="bpf-builder-form"
        method="post"
        action="<?php echo esc_url('/wp-admin/admin-post.php'); ?>"
    >

        <input type="hidden" name="action" value="bpf_save_schema">

        <input
            type="hidden"
            name="form_id"
            value="<?php echo esc_attr($form->id); ?>"
        >

        <?php wp_nonce_field('bpf_save_schema_' . absint($form->id)); ?>

        <textarea
            name="schema_json"
            id="bpf-schema-source"
            hidden
        ><?php echo esc_textarea($schema_json); ?></textarea>

        <header class="bpf-bar">

            <div class="bpf-bar-group">

                <a href="<?php echo esc_url($back_url); ?>" class="bpf-bar-back">
                    <span data-icon="back"></span>
                    <span><?php esc_html_e('Formularios', 'bakpak-forms'); ?></span>
                </a>

                <span class="bpf-bar-sep"></span>

                <span id="bpf-status-chip" class="bpf-chip is-<?php echo esc_attr($status); ?>">
                    <?php echo esc_html($status_label); ?>
                </span>

                <span
                    id="bpf-save-state"
                    class="bpf-save-state"
                    data-state="saved"
                    role="status"
                    aria-live="polite"
                ><?php esc_html_e('Guardado', 'bakpak-forms'); ?></span>

            </div>

            <div class="bpf-bar-group">

                <span id="bpf-question-count" class="bpf-count"></span>

                <button
                    type="button"
                    id="bpf-undo"
                    class="bpf-icon-button"
                    title="<?php esc_attr_e('Deshacer (Ctrl+Z)', 'bakpak-forms'); ?>"
                    aria-label="<?php esc_attr_e('Deshacer', 'bakpak-forms'); ?>"
                    disabled
                >
                    <span data-icon="undo"></span>
                </button>

                <button
                    type="button"
                    id="bpf-redo"
                    class="bpf-icon-button"
                    title="<?php esc_attr_e('Rehacer (Ctrl+Shift+Z)', 'bakpak-forms'); ?>"
                    aria-label="<?php esc_attr_e('Rehacer', 'bakpak-forms'); ?>"
                    disabled
                >
                    <span data-icon="redo"></span>
                </button>

                <span class="bpf-bar-sep"></span>

                <a
                    id="bpf-view-link"
                    class="bpf-btn is-ghost"
                    href="<?php echo esc_url($public_url); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    <?php echo $is_public ? '' : 'hidden'; ?>
                >
                    <span data-icon="external" data-size="16"></span>
                    <span class="bpf-btn-text-optional"><?php esc_html_e('Ver formulario', 'bakpak-forms'); ?></span>
                </a>

                <button type="button" id="bpf-preview-button" class="bpf-btn">
                    <span data-icon="eye" data-size="16"></span>
                    <span class="bpf-btn-text-optional"><?php esc_html_e('Vista previa', 'bakpak-forms'); ?></span>
                </button>

                <button
                    type="button"
                    id="bpf-save-button"
                    class="bpf-btn is-primary"
                    title="<?php esc_attr_e('Guardar cambios (Ctrl+S)', 'bakpak-forms'); ?>"
                    <?php echo $is_draft ? 'hidden' : ''; ?>
                    disabled
                >
                    <?php esc_html_e('Guardar cambios', 'bakpak-forms'); ?>
                </button>

                <button
                    type="button"
                    id="bpf-publish-button"
                    class="bpf-btn is-primary"
                    <?php echo $is_draft ? '' : 'hidden'; ?>
                >
                    <?php esc_html_e('Publicar', 'bakpak-forms'); ?>
                </button>

            </div>

        </header>

        <main class="bpf-sheet">

            <div class="bpf-cover">

                <div
                    id="bpf-form-title"
                    class="bpf-rich-editor bpf-form-title"
                    contenteditable="true"
                    role="textbox"
                    aria-label="<?php esc_attr_e('Título del formulario', 'bakpak-forms'); ?>"
                    data-placeholder="<?php esc_attr_e('Título del formulario', 'bakpak-forms'); ?>"
                ><?php echo wp_kses($title_html, $allowed_rich_html); ?></div>

                <div
                    id="bpf-form-description"
                    class="bpf-rich-editor bpf-form-description"
                    contenteditable="true"
                    role="textbox"
                    aria-multiline="true"
                    aria-label="<?php esc_attr_e('Descripción del formulario', 'bakpak-forms'); ?>"
                    data-allow-image="1"
                    data-placeholder="<?php esc_attr_e('Describe de qué trata tu formulario (opcional)', 'bakpak-forms'); ?>"
                ><?php echo wp_kses($description_html, $allowed_rich_html); ?></div>

            </div>

            <div id="bpf-builder-canvas" class="bpf-canvas"></div>
            
            
<?php
$purchase_settings = isset($schema['settings']['purchase']) && is_array($schema['settings']['purchase'])
    ? $schema['settings']['purchase']
    : array();

$purchase_enabled = !empty($purchase_settings['enabled']);
$trip_price = isset($purchase_settings['price'])
    ? $purchase_settings['price']
    : '';
?>

<section class="bpf-purchase-settings" id="bpf-purchase-settings">

    <div class="bpf-purchase-header">
        <div>
            <h3 class="bpf-purchase-title">
                <?php esc_html_e('Configuración de compra', 'bakpak-forms'); ?>
            </h3>

            <p class="bpf-purchase-description">
                <?php esc_html_e('Configura el precio de inscripción y habilita el carrito para este formulario.', 'bakpak-forms'); ?>
            </p>
        </div>

        <label class="bpf-switch">
            <input
                type="checkbox"
                id="bpf-purchase-enabled"
                <?php checked($purchase_enabled); ?>
            >
            <span class="bpf-switch-track"></span>
            <span class="bpf-switch-text">
                <?php esc_html_e('Habilitar compras', 'bakpak-forms'); ?>
            </span>
        </label>
    </div>

    <div
        class="bpf-purchase-fields"
        id="bpf-purchase-fields"
        <?php echo $purchase_enabled ? '' : 'hidden'; ?>
    >

        <div class="bpf-field bpf-purchase-price">
            <label class="bpf-field-label" for="bpf-trip-price">
                <?php esc_html_e('Precio del viaje (MXN)', 'bakpak-forms'); ?>
            </label>

            <input
                type="number"
                id="bpf-trip-price"
                min="0.01"
                step="0.01"
                placeholder="Ej. 1500.00"
                value="<?php echo esc_attr($trip_price); ?>"
            >

            <span class="bpf-field-hint">
                <?php esc_html_e('Precio fijo de inscripción para este formulario.', 'bakpak-forms'); ?>
            </span>
        </div>

    </div>

    <p class="bpf-purchase-note">
        <?php esc_html_e('El precio de inscripción será obligatorio y se sumará a los productos adicionales que seleccione el participante.', 'bakpak-forms'); ?>
    </p>

</section>

<?php
$products_enabled = !empty($schema['settings']['products']['enabled']);
?>

<section class="bpf-purchase-settings" id="bpf-products-settings">

    <div class="bpf-purchase-header">
        <div>
            <h3 class="bpf-purchase-title">
                <?php esc_html_e('Carrusel de productos', 'bakpak-forms'); ?>
            </h3>

            <p class="bpf-purchase-description">
                <?php esc_html_e('Muestra los productos en el formulario sin cobrar la inscripción. Solo se cobran en Mercado Pago los productos que la persona agregue; si no agrega ninguno, el formulario se envía normal. No se combina con "Habilitar compras": al activar uno, el otro se apaga.', 'bakpak-forms'); ?>
            </p>
        </div>

        <label class="bpf-switch">
            <input
                type="checkbox"
                id="bpf-products-enabled"
                <?php checked($products_enabled); ?>
            >
            <span class="bpf-switch-track"></span>
            <span class="bpf-switch-text">
                <?php esc_html_e('Mostrar productos', 'bakpak-forms'); ?>
            </span>
        </label>
    </div>

    <p class="bpf-purchase-note">
        <?php esc_html_e('Para cobrar productos el formulario debe tener exactamente una pregunta de correo electrónico.', 'bakpak-forms'); ?>
    </p>

</section>

<?php
$catalog_settings = isset($schema['settings']['catalog']) && is_array($schema['settings']['catalog'])
    ? $schema['settings']['catalog']
    : array();

$catalog_enabled = !empty($catalog_settings['enabled']);
$catalog_title = isset($catalog_settings['title']) ? $catalog_settings['title'] : '';
$catalog_position = isset($catalog_settings['position']) && $catalog_settings['position'] === 'bottom'
    ? 'bottom'
    : 'top';
?>

<section class="bpf-catalog-settings" id="bpf-catalog-settings">

    <div class="bpf-catalog-header">
        <div>
            <h3 class="bpf-catalog-title">
                <?php esc_html_e('Lista de precios', 'bakpak-forms'); ?>
            </h3>

            <p class="bpf-catalog-description">
                <?php esc_html_e('Muestra artículos con su precio dentro del formulario. Es solo informativa y funciona aunque no actives las compras con Mercado Pago.', 'bakpak-forms'); ?>
            </p>
        </div>

        <label class="bpf-switch">
            <input
                type="checkbox"
                id="bpf-catalog-enabled"
                <?php checked($catalog_enabled); ?>
            >
            <span class="bpf-switch-track"></span>
            <span class="bpf-switch-text">
                <?php esc_html_e('Mostrar precios', 'bakpak-forms'); ?>
            </span>
        </label>
    </div>

    <div
        class="bpf-catalog-fields"
        id="bpf-catalog-fields"
        <?php echo $catalog_enabled ? '' : 'hidden'; ?>
    >

        <div class="bpf-catalog-options">
            <div class="bpf-field bpf-catalog-option-title">
                <label class="bpf-field-label" for="bpf-catalog-title">
                    <?php esc_html_e('Título (opcional)', 'bakpak-forms'); ?>
                </label>
                <input
                    type="text"
                    id="bpf-catalog-title"
                    maxlength="120"
                    placeholder="Ej. Precios"
                    value="<?php echo esc_attr($catalog_title); ?>"
                >
            </div>

            <div class="bpf-field bpf-catalog-option-position">
                <label class="bpf-field-label" for="bpf-catalog-position">
                    <?php esc_html_e('Posición', 'bakpak-forms'); ?>
                </label>
                <select id="bpf-catalog-position">
                    <option value="top" <?php selected($catalog_position, 'top'); ?>>
                        <?php esc_html_e('Al inicio del formulario', 'bakpak-forms'); ?>
                    </option>
                    <option value="bottom" <?php selected($catalog_position, 'bottom'); ?>>
                        <?php esc_html_e('Al final del formulario', 'bakpak-forms'); ?>
                    </option>
                </select>
            </div>
        </div>

        <div class="bpf-catalog-columns" aria-hidden="true">
            <span><?php esc_html_e('Artículo', 'bakpak-forms'); ?></span>
            <span><?php esc_html_e('Precio', 'bakpak-forms'); ?></span>
            <span><?php esc_html_e('Descuento (MXN)', 'bakpak-forms'); ?></span>
            <span></span>
        </div>

        <div class="bpf-catalog-items" id="bpf-catalog-items"></div>

        <button type="button" class="bpf-catalog-add" id="bpf-catalog-add">
            + <?php esc_html_e('Agregar artículo', 'bakpak-forms'); ?>
        </button>

        <p class="bpf-catalog-note">
            <?php esc_html_e('Si pones un descuento, el precio se muestra tachado en rojo y junto a él el precio final (precio − descuento, mínimo $0).', 'bakpak-forms'); ?>
        </p>

    </div>

</section>


            <noscript>
                <p class="bpf-cover">
                    <?php esc_html_e('El editor de formularios necesita JavaScript para funcionar.', 'bakpak-forms'); ?>
                </p>
            </noscript>

        </main>

    </form>

</div>