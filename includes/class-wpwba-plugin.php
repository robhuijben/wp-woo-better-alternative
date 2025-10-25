<?php

if (! defined('ABSPATH')) {
    exit;
}

class WPWBA_Plugin
{
    const FIELD_GROUP_KEY = 'group_wpwba_better_alternative';
    const FIELD_ALTERNATIVE_PRODUCT_KEY = 'field_wpwba_better_alternative_product';
    const FIELD_ALTERNATIVE_PRODUCT = 'wpwba_better_alternative_product';
    const FIELD_CONVINCING_TEXT = 'wpwba_better_alternative_text';

    public static function init(): void
    {
        add_action('acf/init', [__CLASS__, 'register_acf_fields']);
        add_filter(
            'acf/fields/post_object/query/key=' . self::FIELD_ALTERNATIVE_PRODUCT_KEY,
            [__CLASS__, 'limit_alternative_choices'],
            10,
            3
        );
        add_action('woocommerce_after_single_product_summary', [__CLASS__, 'output_better_alternative'], 15);
    }

    public static function register_acf_fields(): void
    {
        if (! function_exists('acf_add_local_field_group')) {
            return;
        }

        acf_add_local_field_group([
            'key' => self::FIELD_GROUP_KEY,
            'title' => esc_html__('Better Alternative', 'wp-woo-better-alternative'),
            'fields' => [
                [
                    'key' => self::FIELD_ALTERNATIVE_PRODUCT_KEY,
                    'label' => esc_html__('Better alternative product', 'wp-woo-better-alternative'),
                    'name' => self::FIELD_ALTERNATIVE_PRODUCT,
                    'type' => 'post_object',
                    'post_type' => ['product'],
                    'return_format' => 'id',
                    'allow_null' => 1,
                    'ui' => 1,
                ],
                [
                    'key' => 'field_wpwba_better_alternative_text',
                    'label' => esc_html__('Convincing text', 'wp-woo-better-alternative'),
                    'name' => self::FIELD_CONVINCING_TEXT,
                    'type' => 'text',
                    'instructions' => esc_html__(
                        'Short sentence explaining why the alternative is a better choice.',
                        'wp-woo-better-alternative'
                    ),
                    'maxlength' => 200,
                    'placeholder' => esc_html__('E.g. Faster processor and longer battery life.', 'wp-woo-better-alternative'),
                ],
            ],
            'location' => [
                [
                    [
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'product',
                    ],
                ],
            ],
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'instruction_placement' => 'field',
            'active' => true,
        ]);
    }

    /**
     * Restrict the selectable alternative products to the same categories.
     */
    public static function limit_alternative_choices(array $args, array $field, $post_id): array
    {
        $product_id = self::normalize_product_id($post_id);

        if (! $product_id) {
            return $args;
        }

        $args['post__not_in'] = array_unique(
            array_merge(
                $args['post__not_in'] ?? [],
                [$product_id]
            )
        );

        $categories = wp_get_post_terms($product_id, 'product_cat', ['fields' => 'ids']);

        if (is_wp_error($categories) || empty($categories)) {
            return $args;
        }

        $tax_query = $args['tax_query'] ?? [];
        $tax_query[] = [
            'taxonomy' => 'product_cat',
            'field' => 'term_id',
            'terms' => $categories,
        ];

        $args['tax_query'] = $tax_query;

        return $args;
    }

    public static function output_better_alternative(): void
    {
        if (! function_exists('get_field') || ! function_exists('wc_get_product') || ! class_exists('WC_Product') || ! is_product()) {
            return;
        }

        global $product;

        if (! $product instanceof WC_Product) {
            return;
        }

        $product_id = $product->get_id();
        $alternative_id = (int) get_field(self::FIELD_ALTERNATIVE_PRODUCT, $product_id);

        if (! $alternative_id || $alternative_id === $product_id) {
            return;
        }

        $alternative = wc_get_product($alternative_id);

        if (! $alternative || 'publish' !== $alternative->get_status()) {
            return;
        }

        if (! $alternative->is_in_stock()) {
            return;
        }

        $convincing_text = (string) get_field(self::FIELD_CONVINCING_TEXT, $product_id);

        $args = [
            'product' => $product,
            'alternative' => $alternative,
            'text' => $convincing_text,
        ];

        self::render_template('block-better-alternative.php', $args);
    }

    private static function normalize_product_id($post_id): int
    {
        if (is_numeric($post_id)) {
            return (int) $post_id;
        }

        if (is_string($post_id)) {
            if (0 === strpos($post_id, 'product_')) {
                return (int) substr($post_id, strlen('product_'));
            }

            if (preg_match('/\d+/', $post_id, $matches)) {
                return (int) $matches[0];
            }
        }

        $request_post_id = filter_input(INPUT_GET, 'post', FILTER_SANITIZE_NUMBER_INT);
        if ($request_post_id) {
            return (int) $request_post_id;
        }

        return 0;
    }

    private static function render_template(string $template_name, array $args = []): void
    {
        $template = self::locate_template($template_name);

        if (! $template || ! file_exists($template)) {
            return;
        }

        $args = apply_filters('wpwba_template_args', $args, $template_name, $template);

        foreach ($args as $key => $value) {
            ${$key} = $value;
        }

        do_action('wpwba_before_template_part', $template_name, $template, $args);
        include $template;
        do_action('wpwba_after_template_part', $template_name, $template, $args);
    }

    private static function locate_template(string $template_name): string
    {
        $search = [
            'wpwba/' . $template_name,
            'woocommerce/better-alternative/' . $template_name,
            $template_name,
        ];

        $located = locate_template($search);

        if ($located) {
            return $located;
        }

        $fallback = trailingslashit(WPWBA_DIR) . 'templates/' . $template_name;

        return $fallback;
    }
}
