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
           <?php if (!empty($order)) : ?>

    <?php if ($order->status === 'paid') : ?>

        <div class="bpf-public-success" role="status">
            <strong><?php esc_html_e('Payment confirmed!', 'bakpak-forms'); ?></strong>
            <p><?php esc_html_e('Your payment was received successfully. Thank you for your purchase.', 'bakpak-forms'); ?></p>
            <p>
                <?php
                printf(
                    esc_html__('Order number: %s', 'bakpak-forms'),
                    esc_html($order->order_number)
                );
                ?>
            </p>
        </div>

    <?php else : ?>

        <div class="bpf-public-success" role="status">
            <strong><?php esc_html_e('We are confirming your payment.', 'bakpak-forms'); ?></strong>
            <p><?php esc_html_e('Your response was received, but your payment has not yet been confirmed. Please check again shortly.', 'bakpak-forms'); ?></p>
            <p>
                <?php
                printf(
                    esc_html__('Order number: %s', 'bakpak-forms'),
                    esc_html($order->order_number)
                );
                ?>
            </p>
        </div>

    <?php endif; ?>

<?php else : ?>

    <div class="bpf-public-success" role="status">
        <strong><?php esc_html_e('Thank you for your response!', 'bakpak-forms'); ?></strong>
        <p><?php esc_html_e('Your information has been submitted successfully.', 'bakpak-forms'); ?></p>
    </div>

<?php endif; ?>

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