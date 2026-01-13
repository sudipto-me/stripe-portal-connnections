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
        add_menu_page('Wk Stripe Portal', esc_html__('WK Stripe Portal', 'dew-wealth-stripe-portal'), 'manage_options', 'wk-stripe-portal', array($this, 'stripe_portal_admin_menu'), 'dashicons-admin-generic');

        add_submenu_page('wk-stripe-portal', esc_html__('Assign Customers', 'dew-wealth-stripe-portal'), 'Assign Customers', 'manage_options', 'stripe-assign-customers', array($this, 'assign_customers_page_menu_page_callback'));

        add_submenu_page('wk-stripe-portal', esc_html__('Unassign Customers', 'dew-wealth-stripe-portal'), 'Unassign Customers', 'manage_options', 'stripe-unassign-customers', array($this, 'unassign_customers_page_menu_page_callback'));

        add_submenu_page('wk-stripe-portal', esc_html__('Settings', 'dew-wealth-stripe-portal'), 'Settings', 'manage_options', 'stripe-portal-settings', array($this, 'settings_admin_menu_callback'));

        //add_options_page('WK Stripe Portal Settings', 'WK Stripe Portal', 'manage_options', 'stripe-portal-settings', array($this, 'settings_admin_menu_callback'));
    }

    /**
     * Register main admin menu.
     * @return void
     */
    public function stripe_portal_admin_menu()
    {
        echo '<div class="wrap"><h1>' . esc_html__('Stripe Portal Dashboard', 'dew-wealth-stripe-portal') . '</h1><p>' . esc_html__('Use the submenus to manage Stripe customers and settings.', 'dew-wealth-stripe-portal') . '</p></div>';
    }


    /**
     * Setings for the stripe portal admin options.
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

    /**
     * Assign customers page callback.
     * This function allows admin to assign Stripe customers to users.
     */
    public function assign_customers_page_menu_page_callback()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';
        \Stripe\Stripe::setApiKey(get_option('stripe_secret_key'));

        if (isset($_POST['assign_customers']) && current_user_can('manage_options')) {
            $user_id = intval($_POST['user_id']);
            $identifier = sanitize_text_field($_POST['identifier']);

            if (! empty($identifier) && $user_id > 0) {
                $existing = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND customer_id = %s", $user_id, $identifier));

                // If the customer ID or email is not already assigned to the user
                if ($existing == 0) {
                    $new_customer_id = null;

                    if (strpos($identifier, 'cus_') === 0) {
                        $customer = \Stripe\Customer::retrieve($identifier);
                        if ($customer && empty($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND customer_id = %s", $user_id, $identifier)))) {
                            $wpdb->insert(
                                $table_name,
                                array(
                                    'user_id' => $user_id,
                                    'customer_id' => $identifier,
                                    'customer_name' => $customer->name ?? ''
                                )
                            );
                            $new_customer_id = $identifier;

                            // ✅ Update user meta
                            if ($new_customer_id) {
                                $meta_key = 'stripe_customer_id';
                                $existing_meta = get_user_meta($user_id, $meta_key, true);
                                $ids = array_filter(array_map('trim', explode(',', $existing_meta)));

                                if (! in_array($new_customer_id, $ids)) {
                                    $ids[] = $new_customer_id;
                                    update_user_meta($user_id, $meta_key, implode(',', $ids));
                                }
                            }
                        }
                    } else {
                        $new_customer_id = $this->assign_stripe_customer_id_by_email($user_id, $identifier); // Make sure this returns the newly assigned ID
                    }
                }
            }
        }

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Assign Stripe Customers', 'dew-wealth-stripe-portal') . '</h1>';
        echo '<form method="post">';
        echo '<table class="form-table">';
        echo '<tr><th scope="row">' . esc_html__('Select User', 'dew-wealth-stripe-portal') . '</th><td><select name="user_id">';

        $users = get_users();
        usort($users, function ($a, $b) {
            return strcmp($a->user_login, $b->user_login);
        });

        $user_selected = $_POST['user_id'] ?? 0;

        foreach ($users as $user) {
            $selected = ($user_selected == $user->ID) ? 'selected' : '';
            echo '<option value="' . esc_attr($user->ID) . '" ' . $selected . '>' . esc_html($user->user_login) . '</option>';
        }

        echo '</select></td></tr>';
        echo '<tr><th scope="row">' . esc_html__('Customer ID or Email', 'dew-wealth-stripe-portal') . '</th><td><input type="text" name="identifier" required></td></tr>';
        echo '</table>';
        submit_button(esc_html__('Assign Customer', 'dew-wealth-stripe-portal'), 'primary', 'assign_customers');
        echo '</form>';

        if ($user_selected) {
            $assignments = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_selected));
            echo '<h2>' . esc_html__('Assigned Customers', 'dew-wealth-stripe-portal') . '</h2>';
            if (! empty($assignments)) {
                echo '<table class="widefat"><thead><tr><th>' . esc_html__('Customer ID', 'dew-wealth-stripe-portal') . '</th><th>' . esc_html__('Name', 'dew-wealth-stripe-portal') . '</th></tr></thead><tbody>';
                foreach ($assignments as $row) {
                    echo '<tr><td>' . esc_html($row->customer_id) . '</td><td>' . esc_html($row->customer_name) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<p>' . esc_html__('No customers assigned.', 'dew-wealth-stripe-portal') . '</p>';
            }
        }

        echo '</div>';
    }

    /**
     * Assign Stripe customer ID by email.
     * This function retrieves Stripe customers and assigns them to a user based on their email.
     *
     * @param int $user_id The user ID to assign the customer to.
     * @param string $email The email address to search for.
     */
    public function assign_stripe_customer_id_by_email($user_id, $email)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';

        \Stripe\Stripe::setApiKey(get_option('stripe_secret_key'));

        $has_more = true;
        $starting_after = null;

        while ($has_more) {
            $params = ['limit' => 100];
            if ($starting_after) {
                $params['starting_after'] = $starting_after;
            }

            $customers = \Stripe\Customer::all($params);


            foreach ($customers->data as $customer) {
                $customer_email = isset($customer->email) ? strtolower($customer->email) : '';
                $alt_emails = isset($customer->metadata->alt_emails) ? explode(',', strtolower($customer->metadata->alt_emails)) : [];

                if ($customer_email === strtolower($email) || in_array(strtolower($email), $alt_emails)) {
                    $already_exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND customer_id = %s", $user_id, $customer->id));
                    if (! $already_exists) {
                        $customer_name = isset($customer->name) ? $customer->name : '';
                        $new_customer_id = $customer->id;

                        $wpdb->insert(
                            $table_name,
                            array(
                                'user_id' => $user_id,
                                'customer_id' => $customer->id,
                                'customer_name' => $customer_name
                            )
                        );
                        // ✅ Update user meta
                        if ($new_customer_id) {
                            $meta_key = 'stripe_customer_id';
                            $existing_meta = get_user_meta($user_id, $meta_key, true);
                            $ids = array_filter(array_map('trim', explode(',', $existing_meta)));

                            if (! in_array($new_customer_id, $ids)) {
                                $ids[] = $new_customer_id;
                                update_user_meta($user_id, $meta_key, implode(',', $ids));
                            }
                        }
                    }
                }
            }

            $has_more = $customers->has_more;
            if ($has_more) {
                $last_customer = end($customers->data);
                $starting_after = $last_customer->id;
            }
        }
    }

    /**
     * Unassign customers page callback.
     * This function allows admin to unassign Stripe customers from users.
     */
    public function unassign_customers_page_menu_page_callback()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';

        $user_selected = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Unassign Stripe Customers', 'dew-wealth-stripe-portal') . '</h1>';
        echo '<form method="post">';
        echo '<table class="form-table">';
        echo '<tr valign="top"><th scope="row">' . esc_html__('Select User', 'dew-wealth-stripe-portal') . '</th><td><select name="user_id">';

        $users = get_users();
        foreach ($users as $user) {
            $selected = ($user_selected === $user->ID) ? 'selected' : '';
            echo '<option value="' . esc_attr($user->ID) . '" ' . $selected . '>' . esc_html($user->user_login) . '</option>';
        }

        echo '</select></td></tr>';
        echo '</table>';
        submit_button(esc_html__('Show Assigned Customers', 'dew-wealth-stripe-portal'), 'primary', 'show_customers');
        echo '</form>';

        if (isset($_POST['show_customers']) && $user_selected) {
            $assignments = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_selected));

            if (! empty($assignments)) {
                echo '<h2>' . esc_html__('Assigned Customers', 'dew-wealth-stripe-portal') . '</h2>';
                echo '<form method="post">';
                echo '<input type="hidden" name="user_id" value="' . esc_attr($user_selected) . '" />';
                echo '<table class="widefat"><thead><tr><th>' . esc_html__('Customer ID', 'dew-wealth-stripe-portal') . '</th><th>' . esc_html__('Customer Name', 'dew-wealth-stripe-portal') . '</th><th>' . esc_html__('Action', 'dew-wealth-stripe-portal') . '</th></tr></thead><tbody>';

                foreach ($assignments as $row) {
                    echo '<tr><td>' . esc_html($row->customer_id) . '</td><td>' . esc_html($row->customer_name) . '</td><td>';
                    echo '<button type="submit" name="unassign_customer_id" value="' . esc_attr($row->customer_id) . '" class="button">' . esc_html__('Unassign', 'dew-wealth-stripe-portal') . '</button>';
                    echo '</td></tr>';
                }

                echo '</tbody></table>';
                echo '</form>';
            } else {
                echo '<p>' . esc_html__('No customers assigned to this user.', 'dew-wealth-stripe-portal') . '</p>';
            }
        }

        if (isset($_POST['unassign_customer_id']) && current_user_can('manage_options')) {
            $user_id = intval($_POST['user_id']);
            $customer_id = sanitize_text_field($_POST['unassign_customer_id']);

            $wpdb->delete($table_name, array(
                'user_id' => $user_id,
                'customer_id' => $customer_id
            ));

            $existing_ids = get_user_meta($user_id, 'stripe_customer_id', true);
            if (! empty($existing_ids)) {
                $ids_array = explode(',', $existing_ids);
                $ids_array = array_filter($ids_array, function ($id) use ($customer_id) {
                    return trim($id) !== $customer_id;
                });
                update_user_meta($user_id, 'stripe_customer_id', implode(',', $ids_array));
            }

            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Customer unassigned successfully.', 'dew-wealth-stripe-portal') . '</p></div>';
        }

        echo '</div>';
    }
}

new Dew_Wealth_Stripe_Portal_Admin_Settings();
