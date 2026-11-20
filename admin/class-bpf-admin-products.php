<?php

if (!defined('ABSPATH')) {
    exit;
}

class BPF_Admin_Products
{
    public static function register_hooks()
    {
        add_action('admin_post_bpf_save_product', array(__CLASS__, 'save'));
        add_action('admin_post_bpf_delete_product', array(__CLASS__, 'delete'));
    }

    private static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'bpf_products';
    }

    public static function get_all($include_inactive = true)
    {
        global $wpdb;
        $where = $include_inactive ? '' : "WHERE status = 'active'";
        return $wpdb->get_results("SELECT * FROM " . self::table() . " {$where} ORDER BY created_at DESC");
    }

    public static function get($id)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::table() . " WHERE id = %d", absint($id)));
    }

    public static function render_page()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('No tienes permisos para acceder a esta página.', 'bakpak-forms'));
        }

        $edit_id = isset($_GET['edit']) ? absint($_GET['edit']) : 0;
        $editing = $edit_id ? self::get($edit_id) : null;
        $products = self::get_all();
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline">Productos</h1>
            <p>Catálogo global: estos productos estarán disponibles para todos los formularios que habilitemos para compra.</p>
            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p>Producto guardado correctamente.</p></div>
            <?php elseif (isset($_GET['deleted'])) : ?>
                <div class="notice notice-success is-dismissible"><p>Producto eliminado.</p></div>
            <?php elseif (isset($_GET['error'])) : ?>
                <div class="notice notice-error"><p>No se pudo guardar el producto. Revisa los datos e inténtalo nuevamente.</p></div>
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:minmax(280px,420px) 1fr;gap:24px;align-items:start;margin-top:20px;">
                <div class="card" style="max-width:none;padding:18px;">
                    <h2 style="margin-top:0"><?php echo $editing ? 'Editar producto' : 'Agregar producto'; ?></h2>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="bpf_save_product">
                        <input type="hidden" name="product_id" value="<?php echo $editing ? absint($editing->id) : 0; ?>">
                        <?php wp_nonce_field('bpf_save_product'); ?>
                        <p><label for="bpf-product-name"><strong>Nombre</strong></label><br>
                        <input class="widefat" id="bpf-product-name" name="name" required maxlength="190" value="<?php echo $editing ? esc_attr($editing->name) : ''; ?>"></p>
                        <p><label for="bpf-product-description"><strong>Descripción</strong></label><br>
                        <textarea class="widefat" id="bpf-product-description" name="description" rows="4"><?php echo $editing ? esc_textarea($editing->description) : ''; ?></textarea></p>
                        <p><label for="bpf-product-price"><strong>Precio (MXN)</strong></label><br>
                        <input class="widefat" type="number" min="0.01" step="0.01" id="bpf-product-price" name="price" required value="<?php echo $editing ? esc_attr($editing->price) : ''; ?>"></p>
                        <p><label for="bpf-product-image"><strong>URL de imagen</strong></label><br>
                        <input class="widefat" type="url" id="bpf-product-image" name="image_url" placeholder="https://..." value="<?php echo $editing ? esc_attr($editing->image_url) : ''; ?>"></p>
                        <p><label for="bpf-product-stock"><strong>Inventario (opcional)</strong></label><br>
                        <input class="widefat" type="number" min="0" id="bpf-product-stock" name="stock" value="<?php echo $editing && $editing->stock !== null ? esc_attr($editing->stock) : ''; ?>" placeholder="Vacío = sin control de inventario"></p>
                        <p><label><input type="checkbox" name="status" value="active" <?php checked(!$editing || $editing->status === 'active'); ?>> Producto activo</label></p>
                        <?php submit_button($editing ? 'Guardar cambios' : 'Agregar producto'); ?>
                        <?php if ($editing) : ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=bpf-products')); ?>">Cancelar</a><?php endif; ?>
                    </form>
                </div>

                <div class="card" style="max-width:none;padding:18px;">
                    <h2 style="margin-top:0">Catálogo de productos</h2>
                    <?php if (empty($products)) : ?>
                        <p>Aún no hay productos. Agrega el primero usando el formulario.</p>
                    <?php else : ?>
                        <table class="widefat striped">
                            <thead><tr><th>Producto</th><th>Precio</th><th>Inventario</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody>
                            <?php foreach ($products as $product) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html($product->name); ?></strong><?php if ($product->image_url) : ?><br><img src="<?php echo esc_url($product->image_url); ?>" alt="" style="width:56px;height:56px;object-fit:cover;margin-top:6px;border-radius:6px"><?php endif; ?></td>
                                    <td><?php echo esc_html('$' . number_format((float) $product->price, 2) . ' MXN'); ?></td>
                                    <td><?php echo $product->stock === null ? 'Sin límite' : esc_html((string) $product->stock); ?></td>
                                    <td><?php echo $product->status === 'active' ? 'Activo' : 'Inactivo'; ?></td>
                                    <td><a href="<?php echo esc_url(add_query_arg(array('page' => 'bpf-products', 'edit' => absint($product->id)), admin_url('admin.php'))); ?>">Editar</a> |
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline" onsubmit="return confirm('¿Eliminar este producto?')">
                                            <input type="hidden" name="action" value="bpf_delete_product"><input type="hidden" name="product_id" value="<?php echo absint($product->id); ?>">
                                            <?php wp_nonce_field('bpf_delete_product_' . absint($product->id)); ?>
                                            <button type="submit" class="button-link-delete">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    public static function save()
    {
        if (!current_user_can('manage_options')) {
            wp_die('No autorizado.');
        }
        check_admin_referer('bpf_save_product');
        global $wpdb;

        $id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $description = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
        $price_raw = isset($_POST['price']) ? wp_unslash($_POST['price']) : '';
        $price = is_numeric($price_raw) ? (float) $price_raw : 0;
        $image_url = isset($_POST['image_url']) ? esc_url_raw(wp_unslash($_POST['image_url'])) : '';
        $stock_raw = isset($_POST['stock']) ? trim((string) wp_unslash($_POST['stock'])) : '';
        $stock = $stock_raw === '' ? null : max(0, absint($stock_raw));

        if ($name === '' || $price <= 0) {
            wp_safe_redirect(admin_url('admin.php?page=bpf-products&error=1'));
            exit;
        }

        $data = array(
            'name' => $name,
            'description' => $description,
            'price' => number_format($price, 2, '.', ''),
            'image_url' => $image_url,
            'status' => !empty($_POST['status']) ? 'active' : 'inactive',
            'stock' => $stock,
            'updated_at' => current_time('mysql'),
        );

        if ($id) {
            $wpdb->update(self::table(), $data, array('id' => $id), array('%s', '%s', '%f', '%s', '%s', '%d', '%s'), array('%d'));
        } else {
            $data['created_at'] = current_time('mysql');
            $wpdb->insert(self::table(), $data, array('%s', '%s', '%f', '%s', '%s', '%d', '%s', '%s'));
        }

        wp_safe_redirect(admin_url('admin.php?page=bpf-products&saved=1'));
        exit;
    }

    public static function delete()
    {
        if (!current_user_can('manage_options')) {
            wp_die('No autorizado.');
        }
        $id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        check_admin_referer('bpf_delete_product_' . $id);
        global $wpdb;
        if ($id) {
            $wpdb->delete(self::table(), array('id' => $id), array('%d'));
        }
        wp_safe_redirect(admin_url('admin.php?page=bpf-products&deleted=1'));
        exit;
    }
}
