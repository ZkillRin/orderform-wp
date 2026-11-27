<?php

if (!defined('ABSPATH')) {
    exit;
}

$order_items = array();
$buyer_email = '';

if (!empty($order) && !empty($order->id)) {
    $order_items = BPF_Order_Repository::get_items($order->id);

    if (!empty($order->submission_id)) {
        $submission = BPF_Form_Repository::get_submission_by_id(
            absint($order->submission_id)
        );

        $responses = $submission
            ? json_decode($submission->response_data, true)
            : array();

        $schema = BPF_Form_Schema::validate($form->form_schema);

        if (
            !is_wp_error($schema) &&
            is_array($schema) &&
            is_array($responses)
        ) {
            foreach ($schema['sections'] as $section) {
                foreach ($section['questions'] as $question) {
                    if (
                        isset($question['id'], $question['type']) &&
                        $question['type'] === 'email'
                    ) {
                        $qid = sanitize_html_class($question['id']);
                        $candidate = isset($responses[$qid])
                            ? sanitize_email($responses[$qid])
                            : '';

                        if (is_email($candidate)) {
                            $buyer_email = $candidate;
                            break 2;
                        }
                    }
                }
            }
        }
    }
}

$whatsapp_number = '5218115249689'; // +52 1 81 1524 9689

$form_schema_check = BPF_Form_Schema::validate($form->form_schema);
$purchase_on = !is_wp_error($form_schema_check)
    && is_array($form_schema_check)
    && !empty($form_schema_check['settings']['purchase']['enabled']);

$has_order = !empty($order);
$is_paid = $has_order && $order->status === 'paid';
$is_failed = $has_order && in_array($order->status, array('failed', 'cancelled', 'expired'), true);
$is_refunded = $has_order && $order->status === 'refunded';
$has_payment = $has_order && !empty($order->payment_id);
$is_abandoned = $has_order && !$is_paid && !$is_failed && !$is_refunded && !$has_payment;
$is_pending = $has_order && !$is_paid && !$is_failed && !$is_refunded && $has_payment;

// Orden de objetos (no cobro de inscripción): el formulario ya quedó guardado.
$form_saved_only = $has_order && !$purchase_on && ($is_abandoned || $is_failed);

$whatsapp_text = 'Hola, tengo una duda sobre mi registro'
    . ($has_order ? ' (orden ' . $order->order_number . ')' : '')
    . ' en ' . $form->title . '.';
$whatsapp_url = 'https://wa.me/' . $whatsapp_number . '?text=' . rawurlencode($whatsapp_text);

if ($is_paid) {
    $status_label = 'PAGO CONFIRMADO';
} elseif ($is_refunded) {
    $status_label = 'PAGO REEMBOLSADO';
} elseif ($is_failed) {
    $status_label = $order->status === 'failed' ? 'PAGO RECHAZADO' : 'PAGO NO COMPLETADO';
} elseif ($is_abandoned) {
    $status_label = 'SIN PAGO';
} else {
    $status_label = 'PENDIENTE';
}

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html($form->title); ?> | Bakpak Forms</title>
<?php wp_head(); ?>

<link
    rel="stylesheet"
    href="<?php echo esc_url(plugins_url('../css/bpf-thanks.css', __FILE__) . '?ver=' . bpf_asset_version('public/css/bpf-thanks.css')); ?>"
>

</head>

<body class="bpf-thanks-page">

<main class="bpf-thanks-container">

    <section class="bpf-thanks-card">

        <?php if ($form_saved_only) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#10003;</div>
                <h1>¡Tu formulario fue recibido!</h1>
                <p>
                    Tu registro y tus datos quedaron guardados.
                    Solo no se completó el pago de tus objetos.
                </p>
            </header>

        <?php elseif ($is_paid) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#10003;</div>
                <h1>¡Compra confirmada!</h1>
                <p>
                    Tu pago se acreditó correctamente.
                    Gracias por comprar con Bakpak.
                </p>
            </header>

        <?php elseif ($is_refunded) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#8634;</div>
                <h1>Tu pago fue reembolsado</h1>
                <p>
                    El importe de esta compra fue devuelto a tu método de pago.
                </p>
            </header>

        <?php elseif ($is_failed) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#10007;</div>
                <?php if ($order->status === 'failed') : ?>
                    <h1>Tu pago fue rechazado</h1>
                    <p>
                        Mercado Pago no pudo procesar tu pago.
                        Vuelve al formulario y llénalo de nuevo para intentarlo otra vez.
                    </p>
                <?php else : ?>
                    <h1>Tu pago no se completó</h1>
                    <p>
                        El tiempo para pagar terminó o la orden fue cancelada.
                        Vuelve al formulario y llénalo de nuevo para intentarlo otra vez.
                    </p>
                <?php endif; ?>
            </header>

        <?php elseif ($is_abandoned) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#10007;</div>
                <h1>No completaste tu pago</h1>
                <p>
                    No se registró ningún pago para esta orden.
                    Vuelve al formulario para intentarlo de nuevo.
                </p>
            </header>

        <?php elseif ($is_pending) : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#9203;</div>
                <h1>Estamos confirmando tu pago</h1>
                <p>
                    Recibimos tu compra. Estamos esperando la
                    confirmación de Mercado Pago.
                </p>
            </header>

        <?php else : ?>

            <header class="bpf-thanks-hero">
                <div class="bpf-thanks-icon">&#10003;</div>
                <h1>¡Gracias por tu respuesta!</h1>
                <p>Tu información se recibió correctamente.</p>
            </header>

        <?php endif; ?>

        <div class="bpf-thanks-content">

            <?php if ($form_saved_only) : ?>
                <div class="bpf-thanks-note">
                    <strong>¿Qué significa esto?</strong>
                    <p>
                        El pago del destino se realiza por transferencia
                        y se revisa con tu comprobante, que ya recibimos.
                        Lo único que no se completó fue el pago de tus
                        objetos con Mercado Pago, por eso aparece como
                        <b>sin pagar</b>.
                    </p>
                    <p>
                        Si todavía los quieres, puedes intentarlo de nuevo.
                        Si no, no tienes que hacer nada más.
                    </p>
                </div>
            <?php endif; ?>

            <?php if ($has_order) : ?>

                <div class="bpf-thanks-order">
                    <div>
                        <span class="bpf-thanks-label">Número de orden</span>
                        <strong>
                            <?php echo esc_html($order->order_number); ?>
                        </strong>
                    </div>

                    <span class="bpf-thanks-status">
                        <?php echo esc_html($status_label); ?>
                    </span>
                </div>

                <?php if ($buyer_email && ($is_paid || $is_pending)) : ?>
                    <div class="bpf-thanks-email">
                        <strong>Confirmación por correo</strong>
                        <p>
                            Te enviaremos los detalles de tu compra
                            y la confirmación de pago a:
                        </p>
                        <span class="bpf-thanks-email-address">
                            <?php echo esc_html($buyer_email); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order_items)) : ?>

                    <h2 class="bpf-thanks-section-title">
                        Resumen de tu compra
                    </h2>

                    <div class="bpf-thanks-table-wrap">
                        <table class="bpf-thanks-table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio</th>
                                    <th>Importe</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($order_items as $item) : ?>
                                    <tr>
                                        <td>
                                            <?php echo esc_html($item->item_name); ?>
                                        </td>
                                        <td>
                                            <?php echo absint($item->quantity); ?>
                                        </td>
                                        <td>
                                            $<?php echo esc_html(number_format_i18n((float) $item->unit_price, 2)); ?>
                                        </td>
                                        <td>
                                            $<?php echo esc_html(number_format_i18n((float) $item->line_total, 2)); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="bpf-thanks-total">
                        <span>
                            <?php echo $is_paid ? 'Total pagado' : 'Total de la compra'; ?>
                        </span>
                        <strong>
                            $<?php echo esc_html(number_format_i18n((float) $order->total, 2)); ?>
                            <?php echo esc_html($order->currency); ?>
                        </strong>
                    </div>

                <?php endif; ?>

            <?php endif; ?>

            <a
                class="bpf-thanks-button"
                href="<?php echo esc_url(home_url('/forms/' . $form->slug . '/')); ?>"
            >
                <?php echo ($is_abandoned || $is_failed) ? 'Intentar pagar mis objetos de nuevo' : 'Volver al formulario'; ?>
            </a>

            <a
                class="bpf-thanks-whatsapp"
                href="<?php echo esc_url($whatsapp_url); ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                ¿Dudas? Escríbenos por WhatsApp
            </a>

        </div>
    </section>

    <footer class="bpf-thanks-footer">
        Powered by Bakpak Forms
    </footer>

</main>

<?php wp_footer(); ?>

</body>
</html>