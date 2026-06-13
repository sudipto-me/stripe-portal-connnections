<?php

/**
 * Stripe integration
 */
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Dew_Wealth_Stripe_Portal_Stripe_Integration
{
    /**
     * Class constructor
     */
    public function __construct()
    {
        add_action('wp_login', array($this, 'sync_stripe_customer_id_on_login'), 10, 2);
        add_shortcode('show_stripe_id', array($this, 'show_stripe_id_shortcode'));

        add_shortcode('show_stripe_subscriptions', array($this, 'show_stripe_subscriptions_shortcode_callback'));
        add_action('wp_ajax_create_stripe_portal', array($this, 'create_stripe_portal_session'));
        add_action('wp_ajax_nopriv_create_stripe_portal', array($this, 'unauthorized_access'));
        add_action('bp_setup_nav', array($this, 'stripe_custom_user_settings_tab'));
        add_filter('wp_nav_menu_objects', array($this, 'stripe_custom_nav_menu_items'), 10, 2);
    }

    /**
     * Sync stripe_customer_id when a user or customer is logged in.
     * 
     * @param mixed $user_login
     * @param mixed $user
     * @return void
     */
    public function sync_stripe_customer_id_on_login($user_login, $user)
    {
        $user_id = $user->ID;
        $existing_customer_id = get_user_meta($user_id, 'stripe_customer_id', true);

        if ($existing_customer_id) {
            return;
        }

        $stripe_secret_key = $this->get_stripe_secret_key();
        \Stripe\Stripe::setApiKey($stripe_secret_key);

        try {
            // 1. Try to find customer by primary email
            $customers = \Stripe\Customer::all([
                'email' => $user->user_email,
                'limit' => 1
            ]);

            if (! empty($customers->data)) {
                $stripe_customer_id = $customers->data[0]->id;
                update_user_meta($user_id, 'stripe_customer_id', $stripe_customer_id);
                return;
            }

            // 2. If not found, search through alt emails (paginate through customers)
            $found = false;
            $last_id = null;

            do {
                $params = ['limit' => 100];
                if ($last_id) {
                    $params['starting_after'] = $last_id;
                }

                $all_customers = \Stripe\Customer::all($params);

                error_log("all customers:" . print_r($all_customers, true));

                foreach ($all_customers->data as $customer) {
                    if (isset($customer->metadata->alt_emails) && !empty($customer->metadata->alt_emails)) {
                        $alt_emails = $customer->metadata->alt_emails;
                        $alt_emails = explode(",", $alt_emails);

                        if ((is_array($alt_emails) && in_array(strtolower($user->user_email), $alt_emails))) {
                            $stripe_customer_id = $customer->id;
                            update_user_meta($user_id, 'stripe_customer_id', $stripe_customer_id);
                            $found = true;
                            return;
                        }
                    }

                    // fallback: if billing email is set manually in customer object
                    // if (isset($customer->invoice_settings->billing_email) && strtolower($customer->invoice_settings->billing_email) === strtolower($user->user_email)) {
                    //     $stripe_customer_id = $customer->id;
                    //     update_user_meta($user_id, 'stripe_customer_id', $stripe_customer_id);
                    //     return;
                    // }
                }

                $last_customer = end($customers->data);
                $last_id = $last_customer ? $last_customer->id : null;
            } while (! $found && count($customers->data) === 100);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            error_log('Stripe error: ' . $e->getMessage());
        }
    }

    /**
     * Show strie_id shortcode.
     * @return bool|string
     */
    public function show_stripe_id_shortcode()
    {
        ob_start();

        if (! is_user_logged_in()) {
            echo '<p>' . __('You must be logged in to view your Stripe Customer ID.', 'dew-wealth-stripe-portal') . '</p>';
        }

        $user_id = get_current_user_id();
        $stripe_id = get_user_meta($user_id, 'stripe_customer_id', true);

        if (! $stripe_id) {
            echo  '<p>' . __('Stripe Customer ID not found.', 'dew-wealth-stripe-portal') . '</p>';
        }

        echo  '<p><strong>' . esc_html__('Your Stripe Customer ID:', 'dew-wealth-stripe-portal') . '</strong>' . esc_html($stripe_id) . '</p>';

        return ob_get_clean();
    }

    /**
     * Show stripe_subscriptions button on frontend.
     * 
     * @return bool|string
     */
    public function show_stripe_subscriptions_shortcode_callback()
    {
        ob_start();
        echo '<div class="stripe-integration-subcription-section">';
        if (! is_user_logged_in()) {
            echo '<p class="not-login-msg">' . esc_html__('Sorry, you can not see this content without logging into the website', 'dew-wealth-stripe-portal') . '</p>';
        }

        if (is_user_logged_in()) {

            $current_user_id = get_current_user_id();
            $current_user_stripe_id = get_user_meta($current_user_id, 'stripe_customer_id', true);

            if (empty($current_user_stripe_id)) {
                // echo '<p class="no-stripe-id-msg">' . __("Your account is not yet enrolled in Dew Wealth Management’s modern billing & subscription experience.<br/>This can occur either because your account has not yet been migrated or due to a technical issue.If you believe this is an error, or would like to migrate your account to our new billing experience, please email us at ", '') .  '<a href="mailto:billing@dewwealth.com">billing@dewwealth.com</a> ' . __("for further assistance.", 'dew-wealth-stripe-portal') . '</p>';

?>
                <p class="no-stripe-id-msg"><?php echo __("Your account is not yet enrolled in Dew Wealth Management’s modern billing & subscription experience.", 'dew-wealth-stripe-portal'); ?></p>
                <p class="no-stripe-id-msg"><?php echo __("This can occur either because your account has not yet been migrated or due to a technical issue.", 'dew-wealth-stripe-portal'); ?></p>
                <p class="no-stripe-id-msg"><?php echo __("If you believe this is an error, or would like to migrate your account to our new billing experience, please email us at ", 'dew-wealth-stripe-portal') .  '<a href="mailto:billing@dewwealth.com">billing@dewwealth.com</a> ' . __("for further assistance.", 'dew-wealth-stripe-portal'); ?></p>
            <?php
            } else { ?>

                <button id="manage-subscription"><?php echo esc_html__('Connect to Billing Portal', 'dew-wealth-stripe-portal'); ?></button>
                <div class="loading-msg" style="display:none">
                    <img class="loading-spinner" src="<?php echo Dew_Wealth_Stripe_Portal()->plugin_url() . '/assets/images/loading.gif'; ?>" alt="loading-msg">
                    <p class="waiting-msg"><?php echo esc_html__('Establishing secure connection to your Dew Wealth customer portal.', 'dew-wealth-stripe-portal'); ?></p>
                </div>

                <div class="message-section" style="display: none">
                    <p class="stripe-error-msg"></p>
                </div>
            <?php } ?>

<?php
        }
        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Create stripe portal session for logged in customers.
     * 
     * @return void
     */
    public function create_stripe_portal_session()
    {
        if (! is_user_logged_in()) {
            wp_send_json_error('Unauthorized', 401);
        }

        $user_id = get_current_user_id();
        $stripe_customer_id = get_user_meta($user_id, 'stripe_customer_id', true);

        if (! $stripe_customer_id) {
            wp_send_json_error('Stripe Customer ID not found.', 400);
        }

        $stripe_secret_key = $this->get_stripe_secret_key();
        \Stripe\Stripe::setApiKey($stripe_secret_key);

        try {
            $session = \Stripe\BillingPortal\Session::create([
                'customer' => $stripe_customer_id,
                'return_url' => site_url('/community/'),
            ]);

            wp_send_json_success(['url' => $session->url]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            error_log('Stripe error: ' . $e->getMessage());
            wp_send_json_error('Stripe API error.', 500);
        }
    }

    /**
     * Do not access customers who are not loggedin. 
     * 
     * @return void
     */
    public function unauthorized_access()
    {
        wp_send_json_error('Unauthorized', 401);
    }

    /**
     * Summary of get_stripe_secret_key
     */
    public function get_stripe_secret_key()
    {
        return get_option('stripe_secret_key', '');
    }

    /**
     * Create a custom settings tab for the stripe connect.
     */
    public function stripe_custom_user_settings_tab()
    {
        // create the Custom Tab in the settings navigation
        bp_core_new_subnav_item(
            array(
                'name' => __('Billing', 'dew-wealth-stripe-portal'), // Replace 'Custom Tab' with the name of your tab
                'title' => __('Billing', 'dew-wealth-stripe-portal'), // Replace 'Custom Tab' with the name of your tab
                'slug' => 'manage-subscription', // Change this to your desired slug
                'parent_url' => bp_loggedin_user_domain() . 'settings/',
                'parent_slug' => 'settings',
                'screen_function' => array($this, 'add_custom_user_settings_tab'),
                'position' => 80, // Adjust the position as needed
                'user_has_access' => bp_is_my_profile(),
            )
        );
    }

    /**
     * Custom stripe settings tab functions.
     */
    public function add_custom_user_settings_tab()
    {
        // Loads the Custom Tab content
        $secure_cookie_name = 'buddyboss_user_sw_secure_' . COOKIEHASH;
        $sw_cookie_name = 'buddyboss_user_sw_' . COOKIEHASH;
        if (!isset($_COOKIE[$secure_cookie_name]) && !isset($_COOKIE[$sw_cookie_name])) {
            add_action('bp_template_content', array($this, 'stripe_connect_custom_tab_content'));
            bp_core_load_template('members/single/plugins');
        }
    }

    /**
     * Custom stripe tab content..
     */
    public function stripe_connect_custom_tab_content()
    {
        echo '<h2 class="screen-heading manage-subscription-screen">' . __("Billing", "dew-wealth-stripe-portal") . '</h2>';
        echo do_shortcode("[show_stripe_subscriptions]");
    }

    /**
     * Add stripe custom tab on the buddyboss menu options. 
     * 
     * @param array $items Sorted Menu Items.
     * @param stdClass $args Arguments.
     * 
     * @return array
     */
    public function stripe_custom_nav_menu_items($items, $args)
    {
        if ('header-my-account' !== $args->theme_location) {
            return $items;
        }

        $menu_location = get_nav_menu_locations();
        $menu_name = $menu_location['header-my-account']; // Use your theme's menu location
        $user_header_menu = wp_get_nav_menu_object($menu_name);


        if (! $user_header_menu) return $items;

        $menu_id = $user_header_menu->term_id;
        $existing_items = wp_get_nav_menu_items($menu_id);

        foreach ($existing_items as $items) {
            if ('Billing' == $items->post_title || 'Billing' == $items->title) {
                $items->guid = bp_loggedin_user_domain() . 'settings/manage-subscription';
                $items->url = bp_loggedin_user_domain() . 'settings/manage-subscription';
                $items->type_label = 'BuddyBoss';
            }
        }

        return $existing_items;
    }
}

new Dew_Wealth_Stripe_Portal_Stripe_Integration();
