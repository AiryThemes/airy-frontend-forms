/**
 * Rejection Meta Box JavaScript
 * Handles AJAX rejection of posts
 *
 * @package Airy_Frontend_Forms
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        
        /**
         * Handle rejection button click
         */
        $('#affcf_reject_post_btn').on('click', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const $container = $('.affcf-rejection-controls');
            const postId = $container.data('post-id');
            const reason = $('#affcf_rejection_reason').val().trim();
            const sendNotification = $('#affcf_send_notification').is(':checked') ? '1' : '0';
            
            // Confirm action
            if (!confirm(affcfRejection.strings.confirm)) {
                return;
            }
            
            // Disable button and show loading state
            $button.prop('disabled', true);
            const originalText = $button.html();
            $button.html('<span class="dashicons dashicons-update dashicons-spin" style="margin-top: 3px;"></span> ' + affcfRejection.strings.processing);
            
            // Send AJAX request
            $.ajax({
                url: affcfRejection.ajaxurl,
                type: 'POST',
                data: {
                    action: 'affcf_reject_post',
                    nonce: affcfRejection.nonce,
                    post_id: postId,
                    rejection_reason: reason,
                    send_notification: sendNotification
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        $button.html('<span class="dashicons dashicons-yes" style="margin-top: 3px;"></span> ' + affcfRejection.strings.success);
                        $button.css({
                            'background': '#00712b',
                            'border-color': '#00712b'
                        });
                        
                        // Show success notice at the top
                        showNotice('success', response.data.message);
                        
                        // Reload the page after a short delay
                        setTimeout(function() {
                            window.location.href = response.data.redirect_url;
                        }, 1500);
                    } else {
                        // Show error message
                        showNotice('error', affcfRejection.strings.error + response.data.message);
                        
                        // Restore button
                        $button.prop('disabled', false);
                        $button.html(originalText);
                    }
                },
                error: function(xhr, status, error) {
                    // Show error message
                    showNotice('error', affcfRejection.strings.error + error);
                    
                    // Restore button
                    $button.prop('disabled', false);
                    $button.html(originalText);
                }
            });
        });
        
        /**
         * Show admin notice
         */
        function showNotice(type, message) {
            const noticeClass = type === 'success' ? 'notice-success' : 'notice-error';
            const notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Remove existing notices
            $('.wrap > .notice').remove();
            
            // Add new notice
            $('.wrap > h1').after(notice);
            
            // Scroll to top
            $('html, body').animate({ scrollTop: 0 }, 300);
            
            // Initialize dismiss button
            $(document).trigger('wp-updates-notice-added');
        }
    });
    
})(jQuery);
