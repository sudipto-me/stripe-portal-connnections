jQuery(document).on('click', '#manage-subscription', function () {
    console.log('subscriptions clicked');
    $('.message-section').css('display', 'none');
    $('.loading-msg').css('display', 'flex');
    jQuery.post(
        stripe_portal_integration.ajax_url,
        { action: 'create_stripe_portal' },
        function (response) {
            if (response.success) {
                window.open(response.data.url, '_blank');
                $('.loading-msg').css('display', 'none');
            } else {
                $('.loading-msg').css('display', 'none');
                $('.message-section p.stripe-error-msg').text(response.data);
                $('.message-section').css('display', 'block');
            }
        }
    );
});