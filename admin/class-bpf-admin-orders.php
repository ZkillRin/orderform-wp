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

        $filters = self::get_filters();

        $orders = self::query_orders($filters, 200);
        $total_found = self::count_orders($filters);

        $items_by_order = self::load_items($orders);

        $forms_for_filter = $wpdb->get_results(
            "SELECT id, title FROM {$forms_table} ORDER BY title ASC"
        );

        $export_url = wp_nonce_url(
            add_query_arg(
                array_merge(
                    array('action' => 'bpf_export_orders'),
                    array_filter($filters, function ($v) {
                        return $v !== '' && $v !== 0;
                    })
                ),
                admin_url('admin-post.php')
            ),
            'bpf_export_orders'
        );

        $status_labels = array(
            'pending' => 'Pendiente',
            'paid' => 'Pagado',
            'failed' => 'Fallido',
            'cancelled' => 'Cancelado',
            'expired' => 'Expirado',
            'refunded' => 'Reembolsado',
            'nopayment' => 'Sin pago',
        );

        $filter_status_options = array(
            '' => 'Todos los estados',
            'paid' => 'Pagado',
            'nopayment' => 'Sin pagar',
            'pending' => 'Confirmando pago',
            'rejected' => 'Rechazado / Cancelado / Expirado',
            'refunded' => 'Reembolsado',
        );
        ?>

        <div class="wrap">

            <h1 class="wp-heading-inline">Compras</h1>

            <p>
                Historial de inscripciones y productos comprados
                a través de tus formularios.
            </p>

            <hr class="wp-header-end">

            <form method="get" class="card" style="max-width:none;margin-top:20px;padding:14px 18px;">
                <input type="hidden" name="page" value="bpf-orders">

                <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">

                    <label>
                        <span style="display:block;font-size:12px;margin-bottom:3px;">Buscar</span>
                        <input type="search" name="q" value="<?php echo esc_attr($filters['q']); ?>" placeholder="Orden o correo">
                    </label>

                    <label>
                        <span style="display:block;font-size:12px;margin-bottom:3px;">Estado</span>
                        <select name="status">
                            <?php foreach ($filter_status_options as $value => $label) : ?>
                                <option value="<?php echo esc_attr($value); ?>" <?php selected($filters['status'], $value); ?>>
                                    <?php echo esc_html($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>
                        <span style="display:block;font-size:12px;margin-bottom:3px;">Formulario</span>
                        <select name="form_id">
                            <option value="0">Todos los formularios</option>
                            <?php foreach ($forms_for_filter as $f) : ?>
                                <option value="<?php echo absint($f->id); ?>" <?php selected($filters['form_id'], absint($f->id)); ?>>
                                    <?php echo esc_html($f->title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>
                        <span style="display:block;font-size:12px;margin-bottom:3px;">Desde</span>
                        <input type="date" name="from" value="<?php echo esc_attr($filters['from']); ?>">
                    </label>

                    <label>
                        <span style="display:block;font-size:12px;margin-bottom:3px;">Hasta</span>
                        <input type="date" name="to" value="<?php echo esc_attr($filters['to']); ?>">
                    </label>

                    <button type="submit" class="button button-primary">Filtrar</button>
                    <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=bpf-orders')); ?>">Limpiar</a>

                    <a class="button" style="margin-left:auto;" href="<?php echo esc_url($export_url); ?>">
                        Descargar Excel
                    </a>
                </div>
            </form>

            <div class="card" style="max-width:none;margin-top:20px;padding:18px;">

                <h2 style="margin-top:0;">
                    Historial de compras
                </h2>

                <?php if (empty($orders)) : ?>

                    <p>
                        No hay compras que coincidan con los filtros.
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
                        Mostrando <?php echo absint(count($orders)); ?> de <?php echo absint($total_found); ?> compras
                        (las más recientes primero). El Excel incluye todas las que coinciden con los filtros.
                    </p>

                <?php endif; ?>

            </div>

        </div>

        <?php
    }

    private static function get_filters()
    {
        $valid_status = array('paid', 'nopayment', 'pending', 'rejected', 'refunded');

        $status = isset($_GET['status'])
            ? sanitize_key(wp_unslash($_GET['status']))
            : '';

        if (!in_array($status, $valid_status, true)) {
            $status = '';
        }

        $from = isset($_GET['from']) ? sanitize_text_field(wp_unslash($_GET['from'])) : '';
        $to = isset($_GET['to']) ? sanitize_text_field(wp_unslash($_GET['to'])) : '';

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = '';
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = '';
        }

        return array(
            'status' => $status,
            'form_id' => isset($_GET['form_id']) ? absint($_GET['form_id']) : 0,
            'q' => isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '',
            'from' => $from,
            'to' => $to,
        );
    }

    private static function build_where($filters)
    {
        global $wpdb;

        $where = array('1=1');
        $params = array();

        switch ($filters['status']) {
            case 'paid':
                $where[] = "o.status = 'paid'";
                break;
            case 'nopayment':
                $where[] = "o.status = 'pending' AND (o.payment_id IS NULL OR o.payment_id = '')";
                break;
            case 'pending':
                $where[] = "o.status = 'pending' AND o.payment_id IS NOT NULL AND o.payment_id <> ''";
                break;
            case 'rejected':
                $where[] = "o.status IN ('failed','cancelled','expired')";
                break;
            case 'refunded':
                $where[] = "o.status = 'refunded'";
                break;
        }

        if ($filters['form_id'] > 0) {
            $where[] = 'o.form_id = %d';
            $params[] = $filters['form_id'];
        }

        if ($filters['q'] !== '') {
            $like = '%' . $wpdb->esc_like($filters['q']) . '%';
            $where[] = '(o.order_number LIKE %s OR s.response_data LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }

        if ($filters['from'] !== '') {
            $where[] = 'o.created_at >= %s';
            $params[] = $filters['from'] . ' 00:00:00';
        }

        if ($filters['to'] !== '') {
            $where[] = 'o.created_at <= %s';
            $params[] = $filters['to'] . ' 23:59:59';
        }

        return array(implode(' AND ', $where), $params);
    }

    private static function query_orders($filters, $limit = 0)
    {
        global $wpdb;

        list($where, $params) = self::build_where($filters);

        $sql = "SELECT
                o.*,
                f.title AS form_title,
                f.form_schema,
                s.response_data
            FROM {$wpdb->prefix}bpf_orders o
            LEFT JOIN {$wpdb->prefix}bpf_forms f ON f.id = o.form_id
            LEFT JOIN {$wpdb->prefix}bpf_submissions s ON s.id = o.submission_id
            WHERE {$where}
            ORDER BY o.created_at DESC";

        if ($limit > 0) {
            $sql .= ' LIMIT ' . absint($limit);
        }

        return $wpdb->get_results(
            empty($params) ? $sql : $wpdb->prepare($sql, $params)
        );
    }

    private static function count_orders($filters)
    {
        global $wpdb;

        list($where, $params) = self::build_where($filters);

        $sql = "SELECT COUNT(*)
            FROM {$wpdb->prefix}bpf_orders o
            LEFT JOIN {$wpdb->prefix}bpf_submissions s ON s.id = o.submission_id
            WHERE {$where}";

        return (int) $wpdb->get_var(
            empty($params) ? $sql : $wpdb->prepare($sql, $params)
        );
    }

    private static function load_items($orders)
    {
        global $wpdb;

        $items_by_order = array();

        if (empty($orders)) {
            return $items_by_order;
        }

        $order_ids = array();

        foreach ($orders as $order) {
            $order_ids[] = absint($order->id);
        }

        $placeholders = implode(',', array_fill(0, count($order_ids), '%d'));

        $items = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}bpf_order_items
                WHERE order_id IN ({$placeholders})
                ORDER BY order_id ASC, id ASC",
                $order_ids
            )
        );

        foreach ($items as $item) {
            $items_by_order[absint($item->order_id)][] = $item;
        }

        return $items_by_order;
    }

    public static function handle_export_orders()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permisos para realizar esta acción.', 'bakpak-forms'));
        }

        check_admin_referer('bpf_export_orders');

        $filters = self::get_filters();
        $orders = self::query_orders($filters, 0);
        $items_by_order = self::load_items($orders);

        $status_labels = array(
            'pending' => 'Confirmando pago',
            'paid' => 'Pagado',
            'failed' => 'Rechazado',
            'cancelled' => 'Cancelado',
            'expired' => 'Expirado',
            'refunded' => 'Reembolsado',
            'nopayment' => 'Sin pagar',
        );

        $header = array('Orden', 'Fecha', 'Formulario', 'Correo', 'Estado', 'Compra', 'Total', 'Moneda', 'ID de pago');
        $rows = array();

        foreach ($orders as $order) {
            $oid = absint($order->id);
            $parts = array();

            foreach (isset($items_by_order[$oid]) ? $items_by_order[$oid] : array() as $item) {
                $name = $item->item_type === 'registration' ? 'Inscripción' : $item->item_name;
                $parts[] = $name . ' x' . absint($item->quantity);
            }

            $status_key = $order->status;

            if ($order->status === 'pending' && empty($order->payment_id)) {
                $status_key = 'nopayment';
            }

            $rows[] = array(
                (string) $order->order_number,
                BPF_Xlsx_Writer::date_cell($order->created_at),
                (string) ($order->form_title ? $order->form_title : 'Formulario eliminado'),
                self::get_buyer_email($order->form_schema, $order->response_data),
                isset($status_labels[$status_key]) ? $status_labels[$status_key] : ucfirst($status_key),
                implode('; ', $parts),
                number_format((float) $order->total, 2, '.', ''),
                (string) $order->currency,
                (string) $order->payment_id,
            );
        }

        $path = BPF_Xlsx_Writer::build('Compras', $header, $rows);

        if (is_wp_error($path)) {
            wp_die(esc_html($path->get_error_message()));
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="compras-' . gmdate('Y-m-d') . '.xlsx"');
        header('Content-Length: ' . filesize($path));

        readfile($path);
        unlink($path);
        exit;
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