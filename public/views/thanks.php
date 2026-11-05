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
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html($form->title); ?> | Bakpak Forms</title>
    <?php wp_head(); ?>
</head>

<body class="bpf-preview-page">
    <main class="bpf-preview-container">

        <section class="bpf-public-content">
            <div class="bpf-public-success" role="status">
                <strong><?php esc_html_e('Thank you for your response!', 'bakpak-forms'); ?></strong>
                <p><?php esc_html_e('Your information has been submitted successfully.', 'bakpak-forms'); ?></p>
            </div>

            <p>
                <a href="<?php echo esc_url(home_url('/forms/' . $form->slug . '/')); ?>">
                    <?php esc_html_e('Submit another response', 'bakpak-forms'); ?>
                </a>
            </p>
        </section>

        <footer class="bpf-public-footer">
            <?php esc_html_e('Powered by Bakpak Forms', 'bakpak-forms'); ?>
        </footer>

    </main>

    <?php wp_footer(); ?>
</body>
</html>