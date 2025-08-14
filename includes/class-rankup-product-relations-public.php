<?php
/**
 * Handles the public-facing functionality of the plugin.
 *
 * @package Rankup_Product_Relations
 * @subpackage Includes
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rankup_Product_Relations_Public {

    /**
     * Registers the [rankup_related_products] shortcode.
     */
    public function register_shortcode() {
        add_shortcode( 'rankup_related_products', array( $this, 'render_related_products_shortcode' ) );
    }

    /**
     * Renders related products on the frontend.
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output of related products.
     */
    public function render_related_products_shortcode( $atts ) {
        // Ensure we are on a single product page.
        if ( ! is_product() ) {
            return '';
        }

        // Get plugin settings.
        $section_title   = get_option( 'rankup_product_relations_section_title', __( 'Related to this product:', 'rankup-product-relations' ) );
        $products_limit  = get_option( 'rankup_product_relations_products_limit', 4 );

        // Get the current product ID.
        $product_id = get_the_ID();

        // Get linked product IDs from meta.
        $related_product_ids = get_post_meta( $product_id, Rankup_Product_Relations_Admin::META_KEY, true );
        $related_product_ids = is_array( $related_product_ids ) ? array_map( 'intval', $related_product_ids ) : array();

        // If no related products, return empty.
        if ( empty( $related_product_ids ) ) {
            return '';
        }

        // Apply products limit if set.
        if ( $products_limit > 0 ) {
            $related_product_ids = array_slice( $related_product_ids, 0, $products_limit );
        }

        // Query arguments for related products.
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1, // We already limited the IDs, so get all of them.
            'post__in'       => $related_product_ids,
            'orderby'        => 'post__in', // Maintain the order as in meta data
        );

        $related_products_query = new WP_Query( $args );

        if ( ! $related_products_query->have_posts() ) {
            return '';
        }

        ob_start(); // Start output buffering.
        ?>
        <div class="rankup-product-relations-section woocommerce">
            <h2 class="rankup-product-relations-title"><?php echo esc_html( $section_title ); ?></h2>
            <ul class="products columns-4">
                <?php while ( $related_products_query->have_posts() ) : $related_products_query->the_post(); ?>
                    <?php
                    global $product; // Get the global WooCommerce product object.
                    if ( ! $product ) {
                        $product = wc_get_product( get_the_ID() );
                    }
                    if ( ! $product ) {
                        continue; // Skip if product is invalid.
                    }
                    ?>
                    <li <?php wc_product_class( '', $product ); ?>>
                        <a href="<?php echo esc_url( get_permalink() ); ?>">
                            <?php echo $product->get_image( 'woocommerce_thumbnail' ); // Product image. ?>
                            <h2 class="woocommerce-loop-product__title"><?php echo esc_html( $product->get_name() ); ?></h2>
                            <?php echo $product->get_price_html(); // Product price. ?>
                        </a>
                        <?php woocommerce_template_loop_add_to_cart(); // Add to cart button. ?>
                    </li>
                <?php endwhile; ?>
            </ul>
        </div>
        <?php
        wp_reset_postdata(); // Reset post data.

        return ob_get_clean(); // Return buffered output.
    }

    /**
     * Enqueues public-facing styles.
     */
    public function enqueue_styles() {
        // Load styles only on product pages.
        if ( is_product() ) {
            wp_enqueue_style(
                'rankup-product-relations-styles',
                RANKUP_PRODUCT_RELATIONS_PLUGIN_URL . 'assets/css/style.css',
                array(),
                RANKUP_PRODUCT_RELATIONS_VERSION
            );
        }
    }

    /**
     * Adds the "Accessories" tab to the single product page.
     *
     * @param array $tabs Existing product tabs.
     * @return array Modified product tabs.
     */
    public function add_accessories_product_tab( $tabs ) {
        $display_method = get_option( 'rankup_product_relations_display_method', 'manual' );

        if ( 'tab' === $display_method ) {
            $tabs['rankup_product_accessories'] = array(
                'title'    => __( 'Accessories', 'rankup-product-relations' ),
                'priority' => 50, // Adjust priority as needed
                'callback' => array( $this, 'accessories_product_tab_content' ),
            );
        }
        return $tabs;
    }

    /**
     * Callback function for the "Accessories" tab content.
     */
    public function accessories_product_tab_content() {
        echo do_shortcode( '[rankup_related_products]' );
    }

    /**
     * Conditionally adds the auto-display hook based on plugin settings.
     * This runs on 'wp' hook to ensure product data is available.
     */
    public function maybe_add_auto_display_hook() {
        if ( is_product() ) {
            $display_method = get_option( 'rankup_product_relations_display_method', 'manual' );
            $display_hook   = get_option( 'rankup_product_relations_display_hook', 'woocommerce_after_single_product_summary' );

            if ( 'hook' === $display_method && ! empty( $display_hook ) ) {
                add_action( $display_hook, array( $this, 'display_related_products_auto' ), 10 );
            }
        }
    }

    /**
     * Displays related products automatically via a WooCommerce hook.
     */
    public function display_related_products_auto() {
        echo do_shortcode( '[rankup_related_products]' );
    }
}