// jQuery(document).on('click', '#manage-subscription', function () {

//     $('.message-section').css('display', 'none');
//     $('.loading-msg').css('display', 'flex');
//     jQuery.post(
//         stripe_portal_integration.ajax_url,
//         { action: 'create_stripe_portal' },
//         function (response) {
//             if (response.success) {
//                 window.open(response.data.url, '_blank');
//                 $('.loading-msg').css('display', 'none');
//             } else {
//                 $('.loading-msg').css('display', 'none');
//                 $('.message-section p.stripe-error-msg').text(response.data);
//                 $('.message-section').css('display', 'block');
//             }
//         }
//     );
// });

jQuery(document).on('change', '.stripe-customer-select', function () {

    const select = jQuery(this);
    const customerId = select.val();

    if ('' != customerId) {
        $('.stripe-integration-subcription-section .single-customer-button-wrapper').attr('data-customer-id', customerId);
        $('.stripe-integration-subcription-section .manage-subscription-btn').removeClass('disabled').attr('data-customer-id', customerId);
        $('.stripe-integration-subcription-section .button-select-msg').addClass('hide');
    } else {
        $('.stripe-integration-subcription-section .single-customer-button-wrapper').attr('data-customer-id', '');
        $('.stripe-integration-subcription-section .manage-subscription-btn').addClass('disabled').attr('data-customer-id', '');
        $('.stripe-integration-subcription-section .button-select-msg').removeClass('hide');
    }
});

jQuery('body').on('click', '.manage-subscription-btn', function (e) {
    const $button = jQuery(this);

    // Prevent multiple clicks
    if ($button.prop('disabled')) return;

    const customerId = $button.attr('data-customer-id');
    const $customerBlock = $button.closest('.single-customer-button-wrapper');
    const $loadingMsg = $customerBlock.find('.loading-msg');
    const $messageSection = $customerBlock.find('.message-section');
    const $errorMsg = $customerBlock.find('.stripe-error-msg');

    // Reset messages
    $messageSection.hide();
    $errorMsg.text('');
    $loadingMsg.show();
    $button.prop('disabled', true);

    jQuery.post(
        ajaxurl,
        {
            action: 'create_stripe_portal',
            customer_id: customerId,
        },
        function (response) {
            $loadingMsg.hide();
            $button.prop('disabled', false);

            if (response.success && response.data.url) {
                window.open(response.data.url, '_blank');
            } else {
                const msg = response.data || 'Unexpected error occurred.';
                $errorMsg.text(msg);
                $messageSection.show();
            }
        }
    ).fail(function () {
        $loadingMsg.hide();
        $button.prop('disabled', false);
        $errorMsg.text('Network error. Please try again.');
        $messageSection.show();
    });
});