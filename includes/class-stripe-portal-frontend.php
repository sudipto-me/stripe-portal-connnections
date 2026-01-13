<?php

/**
 * Stripe integration
 */
if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

class Dew_Wealth_Stripe_Portal_Frontend
{

    /**
     * Class constructor
     */
    public function __construct()
    {
        add_shortcode('show_stripe_id', array($this, 'show_stripe_id_shortcode'));
        add_shortcode('show_stripe_subscriptions', array($this, 'show_stripe_subscriptions_shortcode_callback'));
        add_action('wp_ajax_create_stripe_portal', array($this, 'create_stripe_portal_session'));
        add_action('wp_ajax_nopriv_create_stripe_portal', array($this, 'unauthorized_access'));
        add_action('bp_setup_nav', array($this, 'stripe_custom_user_settings_tab'));
        add_filter('wp_nav_menu_objects', array($this, 'stripe_custom_nav_menu_items'), 10, 2);
    }

    // Add methods for frontend functionalities as needed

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
            echo '<p class="not-login-msg">' . esc_html__('Sorry, you can not see this content without logging into the website.', 'dew-wealth-stripe-portal') . '</p>';
            echo '</div>';
            return ob_get_clean();
        }

        $current_user_id = get_current_user_id();
        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';

        // Fetch all customer IDs for this user
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT customer_id, customer_name FROM $table_name WHERE user_id = %d",
                $current_user_id
            )
        );

        if (empty($results)) {
?>
            <p class="no-stripe-id-msg"><?php echo esc_attr__("Your account is not yet enrolled in Dew Wealth Management’s modern billing & subscription experience.", 'dew-wealth-stripe-portal'); ?></p>
            <p class="no-stripe-id-msg"><?php echo esc_attr__("This can occur either because your account has not yet been migrated or due to a technical issue.", 'dew-wealth-stripe-portal'); ?></p>
            <p class="no-stripe-id-msg"><?php echo esc_attr__("If you believe this is an error, or would like to migrate your account to our new billing experience, please email us at ", 'dew-wealth-stripe-portal') .  '<a href="mailto:billing@dewwealth.com">billing@dewwealth.com</a> ' . __("for further assistance.", 'dew-wealth-stripe-portal'); ?></p>
            <?php
        } else {
            if (count($results) == 1) {
                $customer_id   = esc_attr($results[0]->customer_id);
                $customer_name = esc_html($results[0]->customer_name ?: __('Unnamed Customer', 'dew-wealth-stripe-portal'));
            ?>
                <div class="single-customer-button-wrapper" data-customer-id="<?php echo $customer_id; ?>">
                    <h4 class="stripe-customer-name"><?php echo $customer_name; ?></h4>
                    <button class="manage-subscription-btn" data-customer-id="<?php echo $customer_id; ?>">
                        <?php echo esc_html__('Connect to Billing Portal', 'dew-wealth-stripe-portal'); ?>
                    </button>
                    <div class="loading-msg" style="display:none">
                        <img class="loading-spinner" src="<?php echo Dew_Wealth_Stripe_Portal()->plugin_url() . '/assets/images/loading.gif'; ?>" alt="loading-msg">
                        <p class="waiting-msg"><?php echo esc_html__('Establishing secure connection to your Dew Wealth customer portal.', 'dew-wealth-stripe-portal'); ?></p>
                    </div>
                    <div class="message-section" style="display: none">
                        <p class="stripe-error-msg"></p>
                    </div>
                </div>
            <?php
            } else {

                echo '<div class="stripe-customer-multiselect"><select class="stripe-customer-select" id="stripe-customer-select"><option value="">' . esc_html__('Select a customer', 'dew-wealth-stripe-portal') . '</option>';
                foreach ($results as $row) {
                    $customer_id   = esc_attr($row->customer_id);
                    $customer_name = esc_html($row->customer_name ?: esc_attr__('Unnamed Customer', 'dew-wealth-stripe-portal'));
                    echo '<option value="' . $customer_id . '">' . $customer_name . '</option>';
                }

                echo '</select></div>';

            ?>
                <div class="single-customer-button-wrapper" data-customer-id="">
                    <button class="manage-subscription-btn disabled" data-customer-id="">
                        <?php echo esc_html__('Connect to Billing Portal', 'dew-wealth-stripe-portal'); ?>
                    </button>
                    <div class="button-select-msg">
                        <p class="stripe-error-msg"><?php echo esc_html__('Please select an account from the dropdown above and try again', 'dew-wealth-stripe-portal'); ?></p>
                    </div>
                    <div class="loading-msg" style="display:none">
                        <img class="loading-spinner" src="<?php echo Dew_Wealth_Stripe_Portal()->plugin_url() . '/assets/images/loading.gif'; ?>" alt="loading-msg">
                        <p class="waiting-msg"><?php echo esc_html__('Establishing secure connection to your Dew Wealth customer portal.', 'dew-wealth-stripe-portal'); ?></p>
                    </div>
                    <div class="message-section" style="display: none">
                        <p class="stripe-error-msg"></p>
                    </div>
                </div>
<?php
            }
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
        $requested_customer_id = isset($_POST['customer_id']) ? sanitize_text_field($_POST['customer_id']) : '';
        $stripe_customer_ids = get_user_meta($user_id, 'stripe_customer_id', true);
        if (!empty($stripe_customer_ids)) {
            $stripe_customer_ids = explode(',', $stripe_customer_ids);
        } else {
            $stripe_customer_ids = [];
        }

        if (empty($requested_customer_id)) {
            wp_send_json_error('No Stripe Customer ID given.', 400);
        }

        if (!empty($stripe_customer_id) && !in_array($requested_customer_id, $stripe_customer_ids)) {
            wp_send_json_error('Stripe Customer ID not found.', 400);
        }

        error_log("stripe customer id: " . $requested_customer_id);
        $stripe_secret_key = get_option('stripe_secret_key', '');
        \Stripe\Stripe::setApiKey($stripe_secret_key);

        try {
            $session = \Stripe\BillingPortal\Session::create([
                'customer' => $requested_customer_id,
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
new Dew_Wealth_Stripe_Portal_Frontend();
