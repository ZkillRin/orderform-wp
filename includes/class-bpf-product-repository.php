
<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Product_Repository
{
    private static function table()
    {
        global $wpdb;

        return $wpdb->prefix . 'bpf_products';
    }

    public static function get_all($include_inactive = true)
    {
        global $wpdb;

        $where = $include_inactive ? '' : "WHERE status = 'active'";

        return $wpdb->get_results(
            "SELECT * FROM " . self::table() . " {$where} ORDER BY created_at DESC"
        );
    }

    public static function get($id)
    {
        global $wpdb;

        return $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM " . self::table() . " WHERE id = %d LIMIT 1",
                absint($id)
            )
        );
    }


public static function validate_cart_items($selected_items)
{
    if (!is_array($selected_items) || empty($selected_items)) {
        return new WP_Error(
            'empty_cart',
            'No se seleccionaron productos.'
        );
    }

    $validated_items = array();
    $processed_products = array();

    foreach ($selected_items as $item) {
        $product_id = isset($item['product_id'])
            ? absint($item['product_id'])
            : 0;

        $quantity = isset($item['quantity'])
            ? absint($item['quantity'])
            : 0;

        if (!$product_id || !$quantity) {
            return new WP_Error(
                'invalid_product',
                'Hay un producto o una cantidad inválida.'
            );
        }

        if (isset($processed_products[$product_id])) {
            return new WP_Error(
                'duplicate_product',
                'El carrito contiene un producto duplicado.'
                );
}

$processed_products[$product_id] = true;

        $product = self::get($product_id);

        if (!$product || $product->status !== 'active') {
            return new WP_Error(
                'unavailable_product',
                'Uno de los productos seleccionados ya no está disponible.'
            );
        }

        if ($product->stock !== null && $quantity > (int) $product->stock) {
            return new WP_Error(
                'insufficient_stock',
                'No hay suficientes existencias de ' . $product->name . '.'
            );
        }

        $unit_price = (float) $product->price;

        $validated_items[] = array(
            'item_type' => 'product',
            'product_id' => (int) $product->id,
            'item_name' => $product->name,
            'unit_price' => $unit_price,
            'quantity' => $quantity,
            'line_total' => round($unit_price * $quantity, 2),
        );
    }

    return $validated_items;
}
}
