<?php
/**
 * Handles the admin-side functionality of the plugin.
 *
 * @package Rankup_Product_Relations
 * @subpackage Includes
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rankup_Product_Relations_Admin {

    /**
     * Meta key for storing related products.
     *
     * @var string
     */
    const META_KEY = '_rankup_product_linked_products';

    /**
     * Flag to prevent recursion during saving.
     * Used for bidirectional linking.
     *
     * @var bool
     */
    private static $is_updating_bidirectional = false;

    /**
     * Adds a metabox for related products on the product edit page.
     */
    public function add_product_relations_metabox() {
        add_meta_box(
            'rankup_product_relations',
            __( 'Related Products', 'rankup-product-relations' ),
            array( $this, 'render_product_relations_metabox' ),
            'product', // WooCommerce post type
            'side',    // Metabox position (normal, advanced, side)
            'default'
        );
    }

    /**
     * Renders the content of the metabox.
     *
     * @param WP_Post $post The current post object.
     */
    public function render_product_relations_metabox( $post ) {
        // Add nonce field for security.
        wp_nonce_field( 'rankup_product_relations_save_data', 'rankup_product_relations_nonce_field' );

        // Get current linked products (IDs only, as full data will be fetched via AJAX).
        $current_linked_products_ids = get_post_meta( $post->ID, self::META_KEY, true );
        $current_linked_products_ids = is_array( $current_linked_products_ids ) ? array_map( 'intval', $current_linked_products_ids ) : array();

        // Collect all unique categories for filtering.
        $all_categories = get_terms( array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ) );
        $category_options = array( '' => __( 'All categories', 'rankup-product-relations' ) );
        foreach ( $all_categories as $cat ) {
            $category_options[ $cat->term_id ] = $cat->name;
        }
        ?>
        <div class="rankup-product-relations-metabox">
            <p class="description"><?php esc_html_e( 'Select products that should be linked to this product. The link will be bidirectional.', 'rankup-product-relations' ); ?></p>

            <div class="rankup-product-relations-filters">
                <input type="text" id="rankup-product-relations-search" placeholder="<?php esc_attr_e( 'Search by name, SKU, category...', 'rankup-product-relations' ); ?>" class="widefat" />
                <button type="button" id="rankup-product-relations-clear-search" class="button button-small"><?php esc_html_e( 'Clear search', 'rankup-product-relations' ); ?></button>

                <div class="filter-group">
                    <label for="rankup-product-relations-category-filter"><?php esc_html_e( 'Category:', 'rankup-product-relations' ); ?></label>
                    <select id="rankup-product-relations-category-filter">
                        <?php foreach ( $category_options as $term_id => $name ) : ?>
                            <option value="<?php echo esc_attr( $term_id ); ?>"><?php echo esc_html( $name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" id="rankup-product-relations-apply-filters" class="button button-small"><?php esc_html_e( 'Apply filters', 'rankup-product-relations' ); ?></button>
                <button type="button" id="rankup-product-relations-clear-filters" class="button button-small"><?php esc_html_e( 'Reset filters', 'rankup-product-relations' ); ?></button>
            </div>

            <div class="rankup-product-relations-bulk-actions">
                <button type="button" id="rankup-product-relations-select-all-visible" class="button button-secondary"><?php esc_html_e( 'Select all visible', 'rankup-product-relations' ); ?></button>
                <button type="button" id="rankup-product-relations-deselect-all-visible" class="button button-secondary"><?php esc_html_e( 'Deselect all visible', 'rankup-product-relations' ); ?></button>
            </div>

            <div class="rankup-product-relations-list-wrapper rankup-product-relations-table-view" data-selected-product-ids='<?php echo esc_attr( wp_json_encode( $current_linked_products_ids ) ); ?>'>
                <div class="rankup-product-relations-loading-overlay">
                    <div class="rankup-product-relations-spinner"></div>
                </div>
                <table class="rankup-product-relations-table">
                    <thead>
                        <tr>
                            <th></th> <th><?php esc_html_e( 'Image', 'rankup-product-relations' ); ?></th>
                            <th class="sortable" data-sort="name"><?php esc_html_e( 'Name', 'rankup-product-relations' ); ?><span class="sort-indicator"></span></th>
                            <th class="sortable" data-sort="category_names"><?php esc_html_e( 'Category', 'rankup-product-relations' ); ?><span class="sort-indicator"></span></th>
                            <th><?php esc_html_e( 'SKU', 'rankup-product-relations' ); ?></th>
                            <th><?php esc_html_e( 'Price', 'rankup-product-relations' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        </tbody>
                </table>
                <div class="rankup-product-relations-pagination">
                    <button type="button" id="rankup-product-relations-prev-page" class="button button-small">&lt;</button>
                    <span id="rankup-product-relations-page-info"><?php esc_html_e( 'Page 1 of 1', 'rankup-product-relations' ); ?></span>
                    <button type="button" id="rankup-product-relations-next-page" class="button button-small">&gt;</button>
                </div>
            </div>
            <input type="hidden" name="rankup_product_relations_field[]" id="rankup-product-relations-selected-ids-input" value="" />
        </div>
        <?php
    }

    /**
     * Enqueues admin scripts and styles.
     *
     * @param string $hook The current admin page hook.
     */
    public function enqueue_admin_scripts( $hook ) {
        // Only load on product edit screen or our settings page.
        if ( 'post.php' === $hook || 'post-new.php' === $hook || strpos($hook, 'rankup-product-relations-settings') !== false ) {
            global $post;
            // For product edit screen
            if ( ($post && 'product' === $post->post_type) || strpos($hook, 'rankup-product-relations-settings') !== false ) {
                wp_enqueue_style(
                    'rankup-product-relations-admin-styles',
                    RANKUP_PRODUCT_RELATIONS_PLUGIN_URL . 'assets/css/admin-style.css',
                    array(),
                    RANKUP_PRODUCT_RELATIONS_VERSION
                );

                // Only enqueue search script on product edit screen
                if ( $post && 'product' === $post->post_type ) {
                    wp_enqueue_script(
                        'rankup-product-relations-metabox-search',
                        RANKUP_PRODUCT_RELATIONS_PLUGIN_URL . 'assets/js/metabox-search.js',
                        array( 'jquery' ),
                        RANKUP_PRODUCT_RELATIONS_VERSION,
                        true // In footer
                    );

                    // Localize script to pass PHP variables to JavaScript
                    wp_localize_script( 'rankup-product-relations-metabox-search', 'RankupProductRelations', array(
                        'ajaxurl'            => admin_url( 'admin-ajax.php' ),
                        'nonce'              => wp_create_nonce( 'rankup_product_relations_nonce_field' ), // Pass nonce for AJAX
                        'mainProductId'      => $post->ID,
                        'productsPerPage'    => get_option( 'rankup_product_relations_products_per_page_metabox', 10 ), // Get setting
                        'i18n'               => array( // Internationalization strings for JS
                            'noCategory'     => __( 'No category', 'rankup-product-relations' ),
                            'pageOf'         => __( 'Page %1$s of %2$s', 'rankup-product-relations' ),
                            'loading'        => __( 'Loading...', 'rankup-product-relations' ),
                            'noProductsFound' => __( 'No products found.', 'rankup-product-relations' ),
                            'image'          => __( 'Image', 'rankup-product-relations' ),
                            'name'           => __( 'Name', 'rankup-product-relations' ),
                            'category'       => __( 'Category', 'rankup-product-relations' ),
                            'sku'            => __( 'SKU', 'rankup-product-relations' ),
                            'price'          => __( 'Price', 'rankup-product-relations' ),
                        ),
                    ) );
                }
            }
        }
    }

    /**
     * Saves metabox data and handles bidirectional linking.
     *
     * @param int     $post_id The ID of the current post.
     * @param WP_Post $post    The current post object.
     */
    public function save_product_relations_data( $post_id, $post ) {
        // Check if this call was initiated by our bidirectional update.
        if ( self::$is_updating_bidirectional ) {
            return; // Prevent infinite loop.
        }

        // Check nonce field for security.
        if ( ! isset( $_POST['rankup_product_relations_nonce_field'] ) || ! wp_verify_nonce( $_POST['rankup_product_relations_nonce_field'], 'rankup_product_relations_save_data' ) ) {
            return;
        }

        // Check autosave.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check post revision.
        if ( wp_is_post_revision( $post_id ) ) {
            return;
        }

        // Check user capabilities.
        if ( ! current_user_can( 'edit_product', $post_id ) ) {
            return;
        }

        // Get old linked products.
        $old_linked_products = get_post_meta( $post_id, self::META_KEY, true );
        $old_linked_products = is_array( $old_linked_products ) ? array_map( 'intval', $old_linked_products ) : array();

        // Get new linked products from POST data.
        // This will now come from the hidden input #rankup-product-relations-selected-ids-input
        $new_linked_products = isset( $_POST['rankup_product_relations_field'] ) ? array_map( 'intval', (array) $_POST['rankup_product_relations_field'] ) : array();
        $new_linked_products = array_filter( $new_linked_products ); // Remove empty values.
        $new_linked_products = array_unique($new_linked_products); // Ensure unique IDs


        // Set the flag to prevent recursion when updating linked posts.
        self::$is_updating_bidirectional = true;

        // Update meta for *added* linked products (reverse link).
        foreach ( $added_products = array_diff( $new_linked_products, $old_linked_products ) as $linked_product_id ) {
            $current_product_links = get_post_meta( $linked_product_id, self::META_KEY, true );
            $current_product_links = is_array( $current_product_links ) ? array_map( 'intval', $current_product_links ) : array();

            if ( ! in_array( $post_id, $current_product_links ) ) {
                $current_product_links[] = $post_id;
                update_post_meta( $linked_product_id, self::META_KEY, array_unique( $current_product_links ) );
            }
        }

        // Update meta for *removed* linked products (remove reverse link).
        foreach ( $removed_products = array_diff( $old_linked_products, $new_linked_products ) as $linked_product_id ) {
            $current_product_links = get_post_meta( $linked_product_id, self::META_KEY, true );
            $current_product_links = is_array( $current_product_links ) ? array_map( 'intval', $current_product_links ) : array();

            $key = array_search( $post_id, $current_product_links );
            if ( $key !== false ) {
                unset( $current_product_links[ $key ] );
                update_post_meta( $linked_product_id, self::META_KEY, array_values( $current_product_links ) ); // Re-index array.
            }
        }

        // Reset the flag after all bidirectional operations are complete.
        self::$is_updating_bidirectional = false;

        // Save meta for the current post.
        update_post_meta( $post_id, self::META_KEY, $new_linked_products );
    }

    /**
     * Adds the plugin settings page to the custom "RankUP Tools" menu.
     */
    public function add_plugin_settings_page() {
        add_menu_page(
            __( 'RankUP Tools', 'rankup-product-relations' ), // Page title
            __( 'RankUP Tools', 'rankup-product-relations' ), // Menu title
            'manage_options', // Capability required
            'rankup-tools',   // Menu slug (parent slug)
            '',               // Callback function (empty if it's a dummy parent)
            'dashicons-admin-tools', // Icon
            80                // Position
        );

        add_submenu_page(
            'rankup-tools', // Parent slug
            __( 'Product Relations Settings', 'rankup-product-relations' ), // Page title
            __( 'Product Relations', 'rankup-product-relations' ), // Menu title
            'manage_options', // Capability required
            'rankup-product-relations-settings', // Menu slug
            array( $this, 'render_settings_page' ) // Callback function to render the page
        );
    }

    /**
     * Renders the plugin settings page.
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Product Relations Settings', 'rankup-product-relations' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'rankup_product_relations_settings_group' ); // Group name for settings
                do_settings_sections( 'rankup-product-relations-settings' );  // Page slug
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Registers settings fields for the plugin.
     */
    public function register_settings_fields() {
        // Register the settings themselves.
        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_display_method', // Option name
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_display_method' ),
                'default'           => 'manual',
            )
        );

        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_display_hook', // Option name for custom hook
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => 'woocommerce_after_single_product_summary',
            )
        );

        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_section_title', // Option name for custom title
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => __( 'Related to this product:', 'rankup-product-relations' ),
            )
        );

        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_products_limit', // Option name for products limit
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint', // Absolute integer
                'default'           => 4, // Default limit
            )
        );

        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_metabox_display_type', // Metabox display type
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_metabox_display_type' ),
                'default'           => 'table', // Default to table view
            )
        );

        register_setting(
            'rankup_product_relations_settings_group', // Option group
            'rankup_product_relations_products_per_page_metabox', // New: Products per page in metabox
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 10, // Default to 10 products per page in metabox
            )
        );


        // Add a settings section.
        add_settings_section(
            'rankup_product_relations_general_section', // ID
            __( 'Display Settings', 'rankup-product-relations' ), // Title
            array( $this, 'general_settings_section_callback' ), // Callback
            'rankup-product-relations-settings' // Page slug
        );

        // Add the display method field.
        add_settings_field(
            'rankup_product_relations_display_method_field', // ID
            __( 'Frontend Display Method', 'rankup-product-relations' ), // Title
            array( $this, 'display_method_callback' ), // Callback
            'rankup-product-relations-settings', // Page slug
            'rankup_product_relations_general_section' // Section ID
        );

        // Add the custom hook field.
        add_settings_field(
            'rankup_product_relations_display_hook_field', // ID
            __( 'Hook for Automatic Display', 'rankup-product-relations' ), // Title
            array( $this, 'display_hook_callback' ), // Callback
            'rankup-product-relations-settings', // Page slug
            'rankup_product_relations_general_section' // Section ID
        );

        // Add the custom section title field.
        add_settings_field(
            'rankup_product_relations_section_title_field', // ID
            __( 'Section Title', 'rankup-product-relations' ), // Title
            array( $this, 'section_title_callback' ), // Callback
            'rankup-product-relations-settings', // Page slug
            'rankup_product_relations_general_section' // Section ID
        );

        // Add the products limit field.
        add_settings_field(
            'rankup_product_relations_products_limit_field', // ID
            __( 'Maximum Number of Products', 'rankup-product-relations' ), // Title
            array( $this, 'products_limit_callback' ), // Callback
            'rankup-product-relations-settings', // Page slug
            'rankup_product_relations_general_section' // Section ID
        );

        // New: Add the metabox display type field.
        add_settings_field(
            'rankup_product_relations_metabox_display_type_field', // ID
            __( 'View of the "Related Products" Metabox', 'rankup-product-relations' ), // Title
            array( $this, 'metabox_display_type_callback' ), // Callback
            'rankup-product-relations-settings', // Page slug
            'rankup_product_relations_general_section' // Section ID
        );

        // New: Products per page in metabox setting
        add_settings_field(
            'rankup_product_relations_products_per_page_metabox_field',
            __( 'Products per Page (Metabox)', 'rankup-product-relations' ),
            array( $this, 'products_per_page_metabox_callback' ),
            'rankup-product-relations-settings',
            'rankup_product_relations_general_section'
        );
    }

    /**
     * Callback for the general settings section.
     */
    public function general_settings_section_callback() {
        echo '<p>' . esc_html__( 'Configure the plugin behavior.', 'rankup-product-relations' ) . '</p>';
    }

    /**
     * Callback for the display method radio buttons.
     */
    public function display_method_callback() {
        $display_method = get_option( 'rankup_product_relations_display_method', 'manual' );
        ?>
        <label>
            <input type="radio" name="rankup_product_relations_display_method" value="manual" <?php checked( 'manual', $display_method ); ?> />
            <?php esc_html_e( 'Manually (use shortcode [rankup_related_products])', 'rankup-product-relations' ); ?>
        </label><br>
        <label>
            <input type="radio" name="rankup_product_relations_display_method" value="tab" <?php checked( 'tab', $display_method ); ?> />
            <?php esc_html_e( 'In a new tab "Accessories"', 'rankup-product-relations' ); ?>
        </label><br>
        <label>
            <input type="radio" name="rankup_product_relations_display_method" value="hook" <?php checked( 'hook', $display_method ); ?> />
            <?php esc_html_e( 'Automatically via WooCommerce hook', 'rankup-product-relations' ); ?>
        </label>
        <?php
    }

    /**
     * Callback for the custom hook dropdown.
     */
    public function display_hook_callback() {
        $display_hook = get_option( 'rankup_product_relations_display_hook', 'woocommerce_after_single_product_summary' );
        $hooks = array(
            'woocommerce_before_single_product'       => __( 'Before product', 'rankup-product-relations' ),
            'woocommerce_before_single_product_summary' => __( 'Before product summary', 'rankup-product-relations' ),
            'woocommerce_single_product_summary'      => __( 'In product summary', 'rankup-product-relations' ),
            'woocommerce_after_single_product_summary'  => __( 'After product summary (recommended)', 'rankup-product-relations' ),
            'woocommerce_after_single_product'        => __( 'After product', 'rankup-product-relations' ),
            'woocommerce_after_main_content'          => __( 'After main content', 'rankup-product-relations' ),
        );
        ?>
        <select name="rankup_product_relations_display_hook" id="rankup_product_relations_display_hook">
            <?php foreach ( $hooks as $hook_name => $hook_label ) : ?>
                <option value="<?php echo esc_attr( $hook_name ); ?>" <?php selected( $hook_name, $display_hook ); ?>>
                    <?php echo esc_html( $hook_label ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description"><?php esc_html_e( 'Select the hook to which the related products block will be attached if the "Automatically via hook" method is selected.', 'rankup-product-relations' ); ?></p>
        <?php
    }

    /**
     * Callback for the custom section title field.
     */
    public function section_title_callback() {
        $section_title = get_option( 'rankup_product_relations_section_title', __( 'Related to this product:', 'rankup-product-relations' ) );
        ?>
        <input type="text" name="rankup_product_relations_section_title" value="<?php echo esc_attr( $section_title ); ?>" class="regular-text" />
        <p class="description"><?php esc_html_e( 'The title that will be displayed above the list of related products on the frontend.', 'rankup-product-relations' ); ?></p>
        <?php
    }

    /**
     * Callback for the products limit field.
     */
    public function products_limit_callback() {
        $products_limit = get_option( 'rankup_product_relations_products_limit', 4 );
        ?>
        <input type="number" name="rankup_product_relations_products_limit" value="<?php echo esc_attr( $products_limit ); ?>" min="-1" step="1" />
        <p class="description"><?php esc_html_e( 'Maximum number of related products to display on the frontend. Set -1 to display all.', 'rankup-product-relations' ); ?></p>
        <?php
    }

    /**
     * New: Callback for the metabox display type radio buttons.
     */
    public function metabox_display_type_callback() {
        $display_type = get_option( 'rankup_product_relations_metabox_display_type', 'table' ); // Default to table
        ?>
        <label>
            <input type="radio" name="rankup_product_relations_metabox_display_type" value="table" <?php checked( 'table', $display_type ); ?> />
            <?php esc_html_e( 'Table (like in Google Sheets, with categories in a column)', 'rankup-product-relations' ); ?>
        </label>
        <?php
    }

    /**
     * New: Callback for products per page in metabox setting.
     */
    public function products_per_page_metabox_callback() {
        $products_per_page = get_option( 'rankup_product_relations_products_per_page_metabox', 10 );
        ?>
        <input type="number" name="rankup_product_relations_products_per_page_metabox" value="<?php echo esc_attr( $products_per_page ); ?>" min="1" step="1" />
        <p class="description"><?php esc_html_e( 'Number of products to display on one page in the metabox.', 'rankup-product-relations' ); ?></p>
        <?php
    }

    /**
     * Sanitizes the display method setting.
     *
     * @param string $input The input value.
     * @return string The sanitized value.
     */
    public function sanitize_display_method( $input ) {
        $valid_methods = array( 'manual', 'tab', 'hook' );
        if ( in_array( $input, $valid_methods, true ) ) {
            return $input;
        }
        return 'manual'; // Default to manual if invalid.
    }

    /**
     * New: Sanitizes the metabox display type setting.
     *
     * @param string $input The input value.
     * @return string The sanitized value.
     */
    public function sanitize_metabox_display_type( $input ) {
        $valid_types = array( 'table' ); // Only table is valid now
        if ( in_array( $input, $valid_types, true ) ) {
            return $input;
        }
        return 'table'; // Default to table if invalid.
    }

    /**
     * AJAX callback to search products for the metabox.
     */
    public function ajax_search_products() {
        // Use wp_verify_nonce instead of check_ajax_referer for more flexibility on where nonce is passed
        if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( $_POST['security'], 'rankup_product_relations_nonce_field' ) ) {
            wp_send_json_error( 'Nonce verification failed.' );
        }

        $search_term = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
        $category_id = isset( $_POST['category_id'] ) ? absint( $_POST['category_id'] ) : 0;
        $products_per_page = isset( $_POST['products_per_page'] ) ? absint( $_POST['products_per_page'] ) : 10;
        $current_page = isset( $_POST['paged'] ) ? absint( $_POST['paged'] ) : 1;
        $sort_column = isset( $_POST['sort_column'] ) ? sanitize_text_field( wp_unslash( $_POST['sort_column'] ) ) : '';
        $sort_direction = isset( $_POST['sort_direction'] ) ? sanitize_text_field( wp_unslash( $_POST['sort_direction'] ) ) : 'asc';
        $main_product_id = isset( $_POST['main_product_id'] ) ? absint( $_POST['main_product_id'] ) : 0;

        // Get currently selected products for the main product being edited
        $current_linked_products_ids = get_post_meta( $main_product_id, self::META_KEY, true );
        $current_linked_products_ids = is_array( $current_linked_products_ids ) ? array_map( 'intval', $current_linked_products_ids ) : array();

        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $products_per_page,
            'paged'          => $current_page,
            'exclude'        => array( $main_product_id ), // Exclude the current product being edited
        );

        // Search query
        if ( ! empty( $search_term ) ) {
            // Modify args to search in title AND SKU
            $args['s'] = $search_term;
            $args['meta_query'] = array(
                'relation' => 'OR',
                array(
                    'key'     => '_sku',
                    'value'   => $search_term,
                    'compare' => 'LIKE',
                ),
                array(
                    'key'     => 'title', // This uses 's' to search titles. Add a dummy to prevent breaking OR relation
                    'value'   => $search_term,
                    'compare' => 'LIKE',
                ),
            );
            // The 's' parameter will handle title/content. meta_query for SKU.
            // WP_Query's 's' parameter is not ideal for combined search across multiple fields directly.
            // For a truly robust combined search (title, SKU, category name),
            // you might need a custom SQL query or a more advanced search plugin.
        }

        // Category filter
        if ( $category_id > 0 ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $category_id,
                ),
            );
        }

        // Sorting
        if ( ! empty( $sort_column ) ) {
            if ( $sort_column === 'name' ) {
                $args['orderby'] = 'title';
                $args['order']   = $sort_direction;
            } elseif ( $sort_column === 'category_names' ) {
                // Sorting by category name in WP_Query is complex.
                // It requires joining term tables. For simplicity in AJAX,
                // we'll sort by title as a fallback if category_names is chosen.
                $args['orderby'] = 'title';
                $args['order']   = $sort_direction;
            }
        }

        $products_query = new WP_Query( $args );
        $products_data = array();

        if ( $products_query->have_posts() ) {
            while ( $products_query->have_posts() ) {
                $products_query->the_post();
                $product_id = get_the_ID();
                $product_obj = wc_get_product( $product_id );

                if ( ! $product_obj ) {
                    continue;
                }

                $product_thumbnail_url = get_the_post_thumbnail_url( $product_id, 'thumbnail' );
                $category_names = array();
                $category_ids = array();
                $terms = get_the_terms( $product_id, 'product_cat' );
                if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                    foreach ( $terms as $term ) {
                        $category_names[] = $term->name;
                        $category_ids[] = $term->term_id;
                    }
                }
                $display_categories = empty($category_names) ? __( 'No category', 'rankup-product-relations' ) : implode( ', ', $category_names );

                $products_data[] = array(
                    'id'                 => $product_id,
                    'name'               => $product_obj->get_name(),
                    'thumbnail'          => $product_thumbnail_url ? $product_thumbnail_url : wc_placeholder_img_src(),
                    'sku'                => $product_obj->get_sku(),
                    'price'              => wc_get_price_to_display( $product_obj ),
                    'category_names'     => $category_names,
                    'category_ids'       => $category_ids,
                    'display_categories' => $display_categories,
                    'is_selected'        => in_array( $product_id, $current_linked_products_ids ), // Check against currently linked products
                );
            }
        }
        wp_reset_postdata();

        wp_send_json_success( array(
            'products'      => $products_data,
            'total_products'=> $products_query->found_posts,
            'total_pages'   => $products_query->max_num_pages,
            'current_page'  => $current_page,
        ) );
    }

    /**
     * Adds a settings link to the plugin actions on the plugins page.
     *
     * @param array $links The existing action links.
     * @return array The modified action links.
     */
    public function add_settings_link( $links ) {
        $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=rankup-product-relations-settings' ) ) . '">' . __( 'Settings', 'rankup-product-relations' ) . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }
}