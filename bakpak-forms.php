<?php
/**
 * Plugin Name: Bakpak Forms
 * Description: Create and manage dynamic forms directly from WordPress.
 * Version: 0.1.2
 * Author: Bakpak
 * Text Domain: bakpak-forms
 */

if (!defined('ABSPATH')) {
    exit;
}

define('BPF_VERSION', '0.1.2');

define('BPF_PLUGIN_FILE', __FILE__);
define('BPF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BPF_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Versión de un asset basada en la fecha de modificación del archivo,
 * para que navegadores y cachés descarguen el CSS/JS nuevo tras cada despliegue.
 */
function bpf_asset_version($relative_path)
{
    $path = BPF_PLUGIN_DIR . ltrim($relative_path, '/');

    return file_exists($path) ? (string) filemtime($path) : BPF_VERSION;
}

require_once BPF_PLUGIN_DIR . 'includes/class-bpf-xlsx-writer.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-database.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-activator.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-deactivator.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-form-repository.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-order-repository.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-product-repository.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-mercado-pago.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-webhook.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-reconciler.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-form-schema.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-file-storage.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-forms.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-public.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-public-submission.php';
require_once BPF_PLUGIN_DIR . 'includes/class-bpf-payment-retry.php';

register_activation_hook(
    __FILE__,
    array('BPF_Activator', 'activate')
);

register_deactivation_hook(
    __FILE__,
    array('BPF_Deactivator', 'deactivate')
);

add_action(
    'plugins_loaded',
    array('BPF_Database', 'maybe_upgrade')
);

add_action(
    'plugins_loaded',
    array('BPF_Public', 'init')
);

add_action(
    'plugins_loaded',
    array('BPF_Public_Submission', 'init')
);

add_action(
    'plugins_loaded',
    array('BPF_Payment_Retry', 'init')
);

add_action(
    'plugins_loaded',
    array('BPF_Webhook', 'init')
);

add_action(
    'plugins_loaded',
    array('BPF_Reconciler', 'init')
);

if (is_admin()) {
    require_once BPF_PLUGIN_DIR . 'admin/class-bpf-admin-forms.php';
    require_once BPF_PLUGIN_DIR . 'admin/class-bpf-admin-editor.php';
    require_once BPF_PLUGIN_DIR . 'admin/class-bpf-admin.php';
    require_once BPF_PLUGIN_DIR . 'admin/class-bpf-admin-products.php';
    require_once BPF_PLUGIN_DIR . 'admin/class-bpf-admin-orders.php';
    
    add_action(
        'plugins_loaded',
        array('BPF_Admin', 'init')
    );
    
    add_action(
        'admin_enqueue_scripts',
        function () {
            $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

            if ($page !== 'bakpak-forms') {
                return;
            }

            $path = BPF_PLUGIN_DIR . 'admin/css/bpf-admin-ui.css';

            wp_enqueue_style(
                'bpf-admin-ui',
                BPF_PLUGIN_URL . 'admin/css/bpf-admin-ui.css',
                array(),
                file_exists($path) ? (string) filemtime($path) : BPF_VERSION
            );
        }
    );
}