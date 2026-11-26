<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Admin_Orders
{
    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('No tienes permisos para acceder a esta página.', 'bakpak-forms')
            );
        }

        global $wpdb;

        $orders_table = $wpdb->prefix . 'bpf_orders';
        $items_table = $wpdb->prefix . 'bpf_order_items';
        $forms_table = $wpdb->prefix . 'bpf_forms';
        $submissions_table = $wpdb->prefix . 'bpf_submissions';

        $orders = $wpdb->get_results(
            "SELECT
                o.*,
                f.title AS form_title,
                f.form_schema,
                s.response_data
            FROM {$orders_table} o
            LEFT JOIN {$forms_table} f
                ON f.id = o.form_id
            LEFT JOIN {$submissions_table} s
                ON s.id = o.submission_id
            ORDER BY o.created_at DESC
            LIMIT 200"
        );

        $items_by_order = array();

        if (!empty($orders)) {
            $order_ids = array();

            foreach ($orders as $order) {
                $order_ids[] = absint($order->id);
            }

            $placeholders = implode(
                ',',
                array_fill(0, count($order_ids), '%d')
            );

            $items = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                    FROM {$items_table}
                    WHERE order_id IN ({$placeholders})
                    ORDER BY order_id ASC, id ASC",
                    $order_ids
                )
            );

            foreach ($items as $item) {
                $items_by_order[absint($item->order_id)][] = $item;
            }
        }

        $status_labels = array(
            'pending' => 'Pendiente',
            'paid' => 'Pagado',
            'failed' => 'Fallido',
            'cancelled' => 'Cancelado',
            'expired' => 'Expirado',
            'refunded' => 'Reembolsado',
            'nopayment' => 'Sin pago',
        );
        ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">Compras</h1>

            <p>
                Historial de inscripciones y productos comprados
                a través de tus formularios.
            </p>

            <hr class="wp-header-end">

            <div class="card" style="max-width:none;margin-top:20px;padding:18px;">

                <h2 style="margin-top:0;">
                    Historial de compras
                </h2>

                <?php if (empty($orders)) : ?>

                    <p>
                        Todavía no hay compras registradas.
                    </p>

                <?php else : ?>

                    <div style="overflow-x:auto;">

                        <table class="widefat striped">

                            <thead>
                                <tr>
                                    <th>Orden</th>
                                    <th>Formulario de origen</th>
                                    <th>Comprador</th>
                                    <th>Detalle de compra</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($orders as $order) : ?>

                                    <?php
                                    $order_id = absint($order->id);

                                    $items = isset($items_by_order[$order_id])
                                        ? $items_by_order[$order_id]
                                        : array();

                                    $buyer_email = self::get_buyer_email(
                                        $order->form_schema,
                                        $order->response_data
                                    );

                                    $status_key = $order->status;

                                    if (
                                        $order->status === 'pending' &&
                                        empty($order->payment_id)
                                    ) {
                                        $status_key = 'nopayment';
                                    }

                                    $status = isset($status_labels[$status_key])
                                        ? $status_labels[$status_key]
                                        : ucfirst($status_key);

                                    $status_class = sanitize_html_class(
                                        'bpf-order-' . $status_key
                                    );
                                    ?>

                                    <tr>

                                        <td>
                                            <strong>
                                                <?php echo esc_html($order->order_number); ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <strong>
                                                <?php
                                                echo esc_html(
                                                    $order->form_title
                                                        ? $order->form_title
                                                        : 'Formulario eliminado'
                                                );
                                                ?>
                                            </strong>
                                            <br>
                                            <small>
                                                ID: <?php echo absint($order->form_id); ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?php if ($buyer_email) : ?>
                                                <a href="mailto:<?php echo esc_attr($buyer_email); ?>">
                                                    <?php echo esc_html($buyer_email); ?>
                                                </a>
                                            <?php else : ?>
                                                —
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if (!empty($items)) : ?>

                                                <?php foreach ($items as $item) : ?>

                                                    <div style="margin-bottom:7px;">
                                                        <strong>
                                                            <?php
                                                            echo $item->item_type === 'registration'
                                                                ? 'Inscripción'
                                                                : esc_html($item->item_name);
                                                            ?>
                                                        </strong>

                                                        <br>

                                                        <small>
                                                            <?php echo absint($item->quantity); ?>
                                                            ×
                                                            $<?php
                                                            echo esc_html(
                                                                number_format_i18n(
                                                                    (float) $item->unit_price,
                                                                    2
                                                                )
                                                            );
                                                            ?>
                                                        </small>
                                                    </div>

                                                <?php endforeach; ?>

                                            <?php else : ?>

                                                —

                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <strong>
                                                $<?php
                                                echo esc_html(
                                                    number_format_i18n(
                                                        (float) $order->total,
                                                        2
                                                    )
                                                );
                                                ?>
                                            </strong>
                                            <br>
                                            <small>
                                                <?php echo esc_html($order->currency); ?>
                                            </small>
                                        </td>

                                        <td>
                                            <span class="<?php echo esc_attr($status_class); ?>">
                                                <?php echo esc_html($status); ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?php
                                            echo esc_html(
                                                mysql2date(
                                                    'd/m/Y H:i',
                                                    $order->created_at
                                                )
                                            );
                                            ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <p class="description">
                        Se muestran las últimas 200 compras.
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <?php
    }

    private static function get_buyer_email($form_schema, $response_data)
    {
        if (!$form_schema || !$response_data) {
            return '';
        }

        $schema = BPF_Form_Schema::validate($form_schema);

        if (is_wp_error($schema)) {
            return '';
        }

        $responses = json_decode($response_data, true);

        if (!is_array($responses)) {
            return '';
        }

        $sections = isset($schema['sections'])
            && is_array($schema['sections'])
                ? $schema['sections']
                : array();

        foreach ($sections as $section) {
            $questions = isset($section['questions'])
                && is_array($section['questions'])
                    ? $section['questions']
                    : array();

            foreach ($questions as $question) {
                if (
                    !isset($question['id'], $question['type']) ||
                    $question['type'] !== 'email'
                ) {
                    continue;
                }

                $question_id = sanitize_html_class($question['id']);

                $email = isset($responses[$question_id])
                    ? sanitize_email($responses[$question_id])
                    : '';

                if (is_email($email)) {
                    return $email;
                }
            }
        }

        return '';
    }
}