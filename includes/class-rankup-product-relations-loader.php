<?php
/**
 * Manages the addition of hooks (actions and filters).
 *
 * @package Rankup_Product_Relations
 * @subpackage Includes
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Rankup_Product_Relations_Loader {

    /**
     * Array of actions.
     *
     * @var array
     */
    protected $actions;

    /**
     * Array of filters.
     *
     * @var array
     */
    protected $filters;

    /**
     * Class constructor.
     */
    public function __construct() {
        $this->actions = array();
        $this->filters = array();
    }

    /**
     * Adds a new action hook.
     *
     * @param string $hook          The name of the WordPress hook.
     * @param object $component     The instance of the class containing the callback function.
     * @param string $callback      The name of the callback function.
     * @param int    $priority      The priority at which the function should be executed.
     * @param int    $accepted_args The number of arguments the function should accept.
     */
    public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Adds a new filter hook.
     *
     * @param string $hook          The name of the WordPress hook.
     * @param object $component     The instance of the class containing the callback function.
     * @param string $callback      The name of the callback function.
     * @param int    $priority      The priority at which the function should be executed.
     * @param int    $accepted_args The number of arguments the function should accept.
     */
    public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Helper function to add hooks to the array.
     *
     * @param array  $hooks         The array of hooks.
     * @param string $hook          The name of the WordPress hook.
     * @param object $component     The instance of the class.
     * @param string $callback      The callback function name.
     * @param int    $priority      The priority.
     * @param int    $accepted_args The number of arguments.
     * @return array                The updated hooks array.
     */
    private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
        $hooks[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args
        );
        return $hooks;
    }

    /**
     * Registers the hooks with all registered actions and filters.
     */
    public function run() {
        foreach ( $this->filters as $hook ) {
            add_filter( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
        }

        foreach ( $this->actions as $hook ) {
            add_action( $hook['hook'], array( $hook['component'], $hook['callback'] ), $hook['priority'], $hook['accepted_args'] );
        }
    }
}