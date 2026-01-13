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

        if (! isset($_POST['stripe_customer_id'])) {
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';

        // Parse, clean, and deduplicate input
        $raw_input  = sanitize_text_field($_POST['stripe_customer_id']);
        $new_ids    = array_unique(array_filter(array_map('trim', explode(',', $raw_input))));

        // Get previously saved IDs
        $existing_ids_raw = get_user_meta($user_id, 'stripe_customer_id', true);
        $existing_ids     = array_filter(array_map('trim', explode(',', $existing_ids_raw)));

        // Determine which IDs are newly added
        $newly_added = array_diff($new_ids, $existing_ids);

        foreach ($newly_added as $stripe_id) {
            // Check if already in DB table
            $exists_in_table = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND customer_id = %s",
                $user_id,
                $stripe_id
            ));

            if (! $exists_in_table) {
                // Insert new customer ID into the custom table
                $wpdb->insert(
                    $table_name,
                    [
                        'user_id'      => $user_id,
                        'customer_id'  => $stripe_id,
                        'customer_name' => '', // Optionally add name if you have it
                    ],
                    ['%d', '%s', '%s']
                );
            }
        }

        // Save cleaned, unique, comma-separated string to user meta
        update_user_meta($user_id, 'stripe_customer_id', implode(',', $new_ids));
    }
}
new Dew_Wealth_Stripe_Portal_Users_Management();
