
<?php

if (!defined('ABSPATH')) {
    exit;
}
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php esc_html_e('Form unavailable', 'bakpak-forms'); ?> | Bakpak Forms</title>
    <?php wp_head(); ?>
</head>
<body class="bpf-public-body">

    <main class="bpf-public-page">
        <div class="bpf-public-container">
            <div class="bpf-public-error">
                <div class="bpf-public-brand">
                    <span>BAKPAK</span>
                    <span>FORMS</span>
                </div>

                <h1><?php esc_html_e('Form unavailable', 'bakpak-forms'); ?></h1>

                <p>
                    <?php echo esc_html($error_message); ?>
                </p>

                <a href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('Return to homepage', 'bakpak-forms'); ?>
                </a>
            </div>
        </div>
    </main>

    <?php wp_footer(); ?>
</body>
</html>
