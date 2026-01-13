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
        /*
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
            */
        global $wpdb;
        $table_name = $wpdb->prefix . 'dew_wealth_stripe_user_customers';

        \Stripe\Stripe::setApiKey($this->get_stripe_secret_key());

        $email = strtolower($user->user_email);
        $user_id = $user->ID;

        // Get current customer_ids from user meta as array
        $meta_value = get_user_meta($user_id, 'stripe_customer_id', true);
        $existing_customer_ids = $meta_value ? array_map('trim', explode(',', $meta_value)) : [];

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

                // If email matches either primary or alt emails
                if ($customer_email === $email || in_array($email, $alt_emails)) {
                    $customer_id = $customer->id;
                    $customer_name = $customer->name ?? '';

                    // Check DB
                    $exists_in_db = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND customer_id = %s",
                        $user_id,
                        $customer_id
                    ));

                    // Check user meta
                    $meta_ids = (array) get_user_meta($user_id, 'stripe_customer_id');
                    $exists_in_meta = in_array($customer_id, $meta_ids);

                    // Skip if exists
                    if ($exists_in_db && $exists_in_meta) {
                        error_log("Stripe Sync Skipped: Customer {$customer_id} already assigned to user {$user_id}");
                        continue;
                    }

                    if (! $exists_in_db) {
                        // Insert into DB
                        $wpdb->insert($table_name, [
                            'user_id'       => $user_id,
                            'customer_id'   => $customer_id,
                            'customer_name' => $customer_name,
                        ]);
                    }

                    // Append to meta if not present
                    if (! $exists_in_meta) {
                        $existing_customer_ids[] = $customer_id;
                        // Update user meta (append to existing if array)

                    }



                    error_log("Stripe Sync Success: Customer {$customer_id} assigned to user {$user_id}");
                }
            }

            $has_more = $customers->has_more;
            if ($has_more) {
                $last_customer = end($customers->data);
                $starting_after = $last_customer->id;
            }
        }

        // Update user meta with updated comma-separated string
        if (!empty($existing_customer_ids)) {
            $updated_value = implode(',', array_unique($existing_customer_ids));
            update_user_meta($user_id, 'stripe_customer_id', $updated_value);
        }
    }

    /**
     * Summary of get_stripe_secret_key
     */
    public function get_stripe_secret_key()
    {
        return get_option('stripe_secret_key', '');
    }
}

new Dew_Wealth_Stripe_Portal_Stripe_Integration();
