<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Informative price list. Expects $catalog (normalized array) in scope.
 * Does not depend on purchase / Mercado Pago being enabled.
 */

if (empty($catalog['enabled']) || empty($catalog['items'])) {
    return;
}

$catalog_title = isset($catalog['title']) ? $catalog['title'] : '';
?>
<section class="bpf-price-list bpf-price-list--<?php echo esc_attr(isset($catalog["position"]) && $catalog["position"] === "bottom" ? "bottom" : "top"); ?>" aria-label="<?php echo esc_attr($catalog_title !== '' ? $catalog_title : __('Precios', 'bakpak-forms')); ?>">

    <?php if ($catalog_title !== '') : ?>
        <h2 class="bpf-price-list-title"><?php echo esc_html($catalog_title); ?></h2>
    <?php endif; ?>

    <ul class="bpf-price-list-items">
        <?php foreach ($catalog['items'] as $catalog_item) : ?>
            <?php
$item_price = isset($catalog_item['price']) ? $catalog_item['price'] : '';
$item_discount = isset($catalog_item['discount']) ? $catalog_item['discount'] : '';
$has_discount = $item_price !== '' && $item_discount !== '' && (float) $item_discount > 0;
$final_price = $has_discount
    ? max(0, (float) $item_price - (float) $item_discount)
    : (float) $item_price;
?>
            <li class="bpf-price-list-item">
                <span class="bpf-price-list-name"><?php echo esc_html($catalog_item['name']); ?></span>

                <?php if ($item_price !== '') : ?>
                    <span class="bpf-price-list-values">
                        <?php if ($has_discount) : ?>
                            <del class="bpf-price-list-old">
                                <span class="bpf-sr-only"><?php esc_html_e('Precio anterior:', 'bakpak-forms'); ?></span>
                                $<?php echo esc_html(number_format_i18n((float) $item_price, 2)); ?>
                            </del>
                        <?php endif; ?>

                        <?php if ($item_price !== '') : ?>
                            <strong class="bpf-price-list-current">
                                $<?php echo esc_html(number_format_i18n($final_price, 2)); ?> MXN
                            </strong>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>

</section>
