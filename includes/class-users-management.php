<?php

/**
 * Class WordPress User Management.
 */
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
class Dew_Wealth_Stripe_Portal_Users_Management
{

    /**
     * Class constructor
     */
    public function __construct()
    {
        // create user field in the backend.
        add_action('show_user_profile', array($this, 'add_stripe_id_to_user_profile'));
        add_action('edit_user_profile', array($this, 'add_stripe_id_to_user_profile'));

        // save user field in the backend.
        add_action('personal_options_update', array($this, 'save_stripe_id_in_user_profile'));
        add_action('edit_user_profile_update', array($this, 'save_stripe_id_in_user_profile'));
    }

    /**
     * Add stripe customer id in users profile.
     * 
     * @param WP_User $user User Object.
     * 
     * @return void.
     */
    public function add_stripe_id_to_user_profile($user)
    {
?>
        <h3><?php echo esc_html__('WK Stripe Information', 'dew-wealth-stripe-portal'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="stripe_customer_id"><?php echo esc_html__('Stripe Customer ID', 'dew-wealth-stripe-portal'); ?></label></th>
                <td>
                    <input type="text" name="stripe_customer_id" id="stripe_customer_id" value="<?php echo esc_attr(get_user_meta($user->ID, 'stripe_customer_id', true)); ?>" class="regular-text" /><br />
                    <span class="description"><?php echo esc_html__('This is the Stripe Customer ID associated with the user.', 'dew-wealth-stripe-portal'); ?></span>
                </td>
            </tr>
        </table>
<?php
    }

    /**
     * Summary of save_stripe_id_in_user_profile
     * @param mixed $user_id
     * @return bool|void
     */
    public function save_stripe_id_in_user_profile($user_id)
    {
        if (! current_user_can('edit_user', $user_id)) {
            return false;
        }

        if (isset($_POST['stripe_customer_id'])) {
            update_user_meta($user_id, 'stripe_customer_id', sanitize_text_field($_POST['stripe_customer_id']));
        }
    }
}
new Dew_Wealth_Stripe_Portal_Users_Management();
