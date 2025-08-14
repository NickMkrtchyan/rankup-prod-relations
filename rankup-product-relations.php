<?php
/**
 * Plugin Name: RankUP Product Relations
 * Plugin URI:  https://rankup.am/rankup-product-relations
 * Description: RankUP Product Relations allows you to create bidirectional links between WooCommerce products using custom metaboxes, supporting advanced search, filtering, and bulk operations. It displays detailed product information in the admin area and includes a settings page to manage frontend display, custom titles, and product display limits.
 * Version:     1.5.1
 * Author:      RankUP Agency
 * Author URI:  https://rankup.am
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: rankup-product-relations
 * Domain Path: /languages
 *
 * @package Rankup_Product_Relations
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The core plugin class.
 */
final class Rankup_Product_Relations {

    /**
     * The single instance of the class.
     *
     * @var Rankup_Product_Relations
     */
    protected static $instance = null;

    /**
     * The loader that holds and registers all hooks.
     *
     * @var Rankup_Product_Relations_Loader
     */
    protected $loader;

    /**
     * Returns the single instance of the class.
     *
     * @return Rankup_Product_Relations
     */
    public static function get_instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Class constructor.
     */
    protected function __construct() {
        $this->define_constants();
        $this->includes();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->load_textdomain(); // Load text domain
    }

    /**
     * Defines plugin constants.
     */
    private function define_constants() {
        define( 'RANKUP_PRODUCT_RELATIONS_VERSION', '1.5.1' );
        define( 'RANKUP_PRODUCT_RELATIONS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
        define( 'RANKUP_PRODUCT_RELATIONS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
        define( 'RANKUP_PRODUCT_RELATIONS_BASENAME', plugin_basename( __FILE__ ) );
    }

    /**
     * Includes necessary files.
     */
    private function includes() {
        require_once RANKUP_PRODUCT_RELATIONS_PLUGIN_DIR . 'includes/class-rankup-product-relations-loader.php';
        require_once RANKUP_PRODUCT_RELATIONS_PLUGIN_DIR . 'includes/class-rankup-product-relations-admin.php';
        require_once RANKUP_PRODUCT_RELATIONS_PLUGIN_DIR . 'includes/class-rankup-product-relations-public.php';

        $this->loader = new Rankup_Product_Relations_Loader();
    }

    /**
     * Registers all admin-related hooks.
     */
    private function define_admin_hooks() {
        $plugin_admin = new Rankup_Product_Relations_Admin();

        $this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'add_product_relations_metabox' );
        $this->loader->add_action( 'save_post_product', $plugin_admin, 'save_product_relations_data', 10, 2 );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_admin_scripts' );
        $this->loader->add_action( 'admin_menu', $plugin_admin, 'add_plugin_settings_page' ); // Now adds to custom menu
        $this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings_fields' );
        $this->loader->add_action( 'wp_ajax_rankup_product_relations_search_products', $plugin_admin, 'ajax_search_products' ); // AJAX endpoint
        $this->loader->add_filter( 'plugin_action_links_' . RANKUP_PRODUCT_RELATIONS_BASENAME, $plugin_admin, 'add_settings_link' ); // Add settings link on plugins page
    }

    /**
     * Registers all public-facing hooks.
     */
    private function define_public_hooks() {
        $plugin_public = new Rankup_Product_Relations_Public();

        $this->loader->add_action( 'init', $plugin_public, 'register_shortcode' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
        $this->loader->add_filter( 'woocommerce_product_tabs', $plugin_public, 'add_accessories_product_tab' );
        $this->loader->add_action( 'wp', $plugin_public, 'maybe_add_auto_display_hook' );
    }

    /**
     * Loads the plugin text domain for internationalization.
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'rankup-product-relations',
            false,
            dirname( RANKUP_PRODUCT_RELATIONS_BASENAME ) . '/languages/'
        );
    }

    /**
     * Runs the loader to execute all registered hooks.
     */
    public function run() {
        $this->loader->run();
    }
}

/**
 * Initializes the plugin.
 */
function run_rankup_product_relations() {
    Rankup_Product_Relations::get_instance()->run();
}
run_rankup_product_relations();