<?php

/**
 * Admin Settings.
 */

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
class Dew_Wealth_Stripe_Portal_Admin_Settings
{

    /**
     * Class constructor
     */
    public function __construct()
    {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
    }

    /**
     * Register admin settings.
     */
    public function register_settings()
    {
        register_setting('stripe_portal_settings', 'stripe_secret_key');
    }

    /**
     * Register Admin Menu.
     */
    public function add_admin_menu()
    {
        add_options_page('WK Stripe Portal Settings', 'WK Stripe Portal', 'manage_options', 'stripe-portal-settings', array($this, 'settings_admin_menu_callback'));
    }


    /**
     * Summary of settings_admin_menu_callback
     * @return void
     */
    public function settings_admin_menu_callback()
    {
?>
        <div class="wrap">
            <h1><?php echo esc_html__('WK Stripe Portal Settings', 'dew-wealth-stripe-portal'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('stripe_portal_settings');
                do_settings_sections('stripe_portal_settings');
                ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row"><?php echo esc_html__('Stripe Secret Key', 'dew-wealth-stripe-portal'); ?></th>
                        <td><input type="password" name="stripe_secret_key" value="<?php echo esc_attr(get_option('stripe_secret_key')); ?>" size="50" /></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
<?php
    }
}

new Dew_Wealth_Stripe_Portal_Admin_Settings();
