<?php

/**
 * Plugin Name: Dew Wealth Stripe Customer Portal Integration
 * Description: Sync Stripe Customer ID with WordPress users and integrates a seamless Stripe Customer Portal access.
 * Version: 1.0.4
 * Author: The Wunderkind Company
 * Text Domain: dew-wealth-stripe-portal
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Dew_Wealth_Stripe_Portal
{
    /**
     * This plugin's instance
     *
     * @var Dew_Wealth_Stripe_Portal The one true Dew_Wealth_Add_To_Calender
     * @since 1.0
     */
    private static $instance;

    /**
     * Dew_Wealth_Stripe_Portal version.	
     *
     * @var string
     * @since 1.0.0
     */
    public $version = '1.0.4';


    /**
     * Dew_Wealth_Stripe_Portal constructor.
     */
    public function __construct()
    {
        $this->define_constants();
        register_activation_hook(__FILE__, array($this, 'activate_plugin'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate_plugin'));

        add_action('plugins_loaded', array($this, 'init_plugin'));
    }

    /**
     * Define all constants
     * @return void
     * @since 1.0.0
     */
    public function define_constants()
    {
        $this->define('DEW_WEALTH_STRIPE_PORTAL_VERSION', $this->version);
        $this->define('DEW_WEALTH_STRIPE_PORTAL_FILE', __FILE__);
        $this->define('DEW_WEALTH_STRIPE_PORTAL_DIR', dirname(__FILE__));
        $this->define('DEW_WEALTH_STRIPE_PORTAL_INC_DIR', dirname(__FILE__) . '/includes');
    }

    /**
     * Define constant if not already defined
     *
     * @param string $name
     * @param string|bool $value
     *
     * @return void
     * @since 1.0.0
     *
     */
    private function define($name, $value)
    {
        if (! defined($name)) {
            define($name, $value);
        }
    }

    /**
     * Main Dew_Wealth_Stripe_Portal Instance
     *
     * Ensures that only one instance of Dew_Wealth_Stripe_Portal exists in memory at any one time.
     *
     * @return Dew_Wealth_Stripe_Portal The one true Dew_Wealth_Stripe_Portal
     * @since 1.0.0
     */
    public static function init()
    {
        if (! isset(self::$instance) && ! (self::$instance instanceof Dew_Wealth_Stripe_Portal)) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Register activation hook
     */
    public function activate_plugin() {}

    /**
     * Register deactivation hook.
     */
    public function deactivate_plugin() {}

    /**
     * Return plugin version.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_version()
    {
        return $this->version;
    }

    /**
     * Plugin URL getter.
     *
     * @return string
     * @since 1.0.0
     */
    public function plugin_url()
    {
        return untrailingslashit(plugins_url('/', __FILE__));
    }

    /**
     * Plugin path getter.
     *
     * @return string
     * @since 1.0.0
     */
    public function plugin_path()
    {
        return untrailingslashit(plugin_dir_path(__FILE__));
    }

    /**
     * Plugin base path name getter.
     *
     * @return string
     * @since 1.0.0
     */
    public function plugin_basename()
    {
        return plugin_basename(__FILE__);
    }

    /**
     * Initialize plugin for localization
     *
     * @return void
     * @since 1.0.0
     *
     */
    public function localization_setup()
    {
        load_plugin_textdomain('dew-wealth-stripe-portal', false, plugin_basename(dirname(__FILE__)) . '/i18n/languages');
    }

    /**
     * Throw error on object clone
     */
    public function __clone()
    {
        _doing_it_wrong(__FUNCTION__, __('Cheatin&#8217; huh?', 'dew-wealth-stripe-portal'), '1.0.0');
    }

    /**
     * Disable unserializing of the class
     */
    public function __wakeup()
    {
        _doing_it_wrong(__FUNCTION__, __('Cheatin&#8217; huh?', 'dew-wealth-stripe-portal'), '1.0.0');
    }

    /**
     * Load the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public function init_plugin()
    {
        $this->includes();
        $this->init_hooks();
    }

    /**
     * Include required core files.
     * @since 1.0.0
     */
    public function includes()
    {
        require_once plugin_dir_path(__FILE__) . 'vendor/autoload.php';
        // Include necessary files here.
        if (is_admin()) {
            require_once __DIR__ . '/includes/admin/class-admin-settings.php';
        }
        require_once __DIR__ . '/includes/class-users-management.php';
        require_once __DIR__ . '/includes/class-stripe-portal-integration.php';
        do_action('dew_wealth_stripe_portal_loaded');
    }


    /**
     * Hook into actions and filters.
     *
     * @since 1.0.0
     */
    private function init_hooks()
    {
        add_action('wp_enqueue_scripts', array($this, 'stripe_portal_enqueue_scripts'));
        add_action('plugins_loaded', array($this, 'localization_setup'));
    }

    public function stripe_portal_enqueue_scripts()
    {
        wp_enqueue_style('stripe-portal-styles', plugins_url('/', __FILE__) . 'assets/css/stripe-portal.css', [], time());
        wp_enqueue_script('stripe-portal-script', plugins_url('/', __FILE__) . 'assets/js/stripe-portal.js', array('jquery'), time(), array('in_footer' => true));
        wp_localize_script('stripe-portal-script', 'stripe_portal_integration', array(
            'ajax_url' => admin_url('admin-ajax.php')
        ));
    }
}

/**
 * The main function responsible for returning the one true Dew Wealth Add to Calender instance.
 *
 * @return Dew_Wealth_Stripe_Portal
 * @since 1.0.0
 */
function Dew_Wealth_Stripe_Portal()
{
    return Dew_Wealth_Stripe_Portal::init();
}

Dew_Wealth_Stripe_Portal();
