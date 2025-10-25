<?php

if (! defined('ABSPATH')) {
    exit;
}

if (empty($alternative) || ! $alternative instanceof WC_Product) {
    return;
}

$alternative_id = $alternative->get_id();
$permalink = get_permalink($alternative_id);
$image_html = $alternative->get_image('woocommerce_thumbnail');
$price_html = $alternative->get_price_html();
$stock_html = function_exists('wc_get_stock_html') ? wc_get_stock_html($alternative) : '';
?>

<section class="p-4 bg-white" aria-labelledby="wpwba-better-alt-title">
    <h2 class="wpwba-better-alt__title" id="wpwba-better-alt-title">
        <?php esc_html_e('Better alternative', 'wp-woo-better-alternative'); ?>
    </h2>

    <div class="flex gap-x-6">
        <div>
            <?php if ($image_html) : ?>
                <a class="wpwba-better-alt__image" href="<?php echo esc_url($permalink); ?>">
                    <?php echo wp_kses_post($image_html); ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="flex flex-col">
            <h3>
                <a class="wpwba-better-alt__name" href="<?php echo esc_url($permalink); ?>">
                    <?php echo esc_html($alternative->get_name()); ?>
                </a>
            </h3>
            <div>
                <?php if (! empty($text)) : ?>
                    <p class="wpwba-better-alt__text">
                        <?php echo esc_html($text); ?>
                    </p>
                <?php endif; ?>
                <?php if ($price_html) : ?>
                    <div class="wpwba-better-alt__price">
                        <?php echo wp_kses_post($price_html); ?>
                    </div>
                <?php endif; ?>
                <?php if ($stock_html) : ?>
                    <div class="wpwba-better-alt__stock">
                        <?php echo wp_kses_post($stock_html); ?>
                    </div>
                <?php endif; ?>
                <a class="button wpwba-better-alt__button" href="<?php echo esc_url($permalink); ?>">
                    <?php esc_html_e('View product', 'wp-woo-better-alternative'); ?>
                </a>
            </div>
        </div>
    </div>
</section>
