// /assets/js/main.js
// Global AJAX Form handlers, responsive layout controls, and jQuery UI widgets

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Navigation Toggler
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    const hamburgerBtn = document.querySelector('.menu-toggle-hamburger');

    if (hamburgerBtn && sidebar) {
        hamburgerBtn.addEventListener('click', () => {
            sidebar.classList.add('show');
            if (overlay) overlay.classList.add('show');
        });
    }

    if (overlay && sidebar) {
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    // 2. Active Sidebar Link Highlighter
    const currentPath = window.location.pathname;
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        const linkPath = link.getAttribute('href');
        if (linkPath && currentPath.includes(linkPath)) {
            // Remove active from all and add to this
            sidebarLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        }
    });

    // 3. Password Visibility Toggler
    $(document).on('click', '.toggle-password', function() {
        const button = $(this);
        const input = button.closest('.input-group').find('input');
        const icon = button.find('i');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('bi-eye-slash').addClass('bi-eye');
        } else {
            input.attr('type', 'password');
            icon.removeClass('bi-eye').addClass('bi-eye-slash');
        }
    });
});

/**
 * Universal jQuery AJAX Form Submitter with button loading state.
 * Intercepts form submit, sends inputs as FormData, and processes json response.
 */
function setupAjaxForm(formId, successCallback, errorCallback = null) {
    $(formId).on('submit', function(e) {
        e.preventDefault();
        
        const form = this;
        const $form = $(this);
        const formData = new FormData(form);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalText = $submitBtn.html();
        
        // Disable submit button and add loading spinner
        $submitBtn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Processing...'
        );
        
        $.ajax({
            url: $form.attr('action'),
            type: $form.attr('method') || 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                $submitBtn.prop('disabled', false).html(originalText);
                if (successCallback) {
                    successCallback(response, form);
                }
            },
            error: function(xhr, status, error) {
                $submitBtn.prop('disabled', false).html(originalText);
                console.error("AJAX Error details:", xhr.responseText);
                
                if (errorCallback) {
                    errorCallback(xhr, status, error);
                } else {
                    let errMsg = 'A server connection error occurred. Please try again.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    showNotification(errMsg, 'error');
                }
            }
        });
    });
}

/**
 * Perform a simple GET AJAX query.
 */
function fetchAjaxData(url, params, successCallback, errorCallback = null) {
    $.ajax({
        url: url,
        type: 'GET',
        data: params,
        dataType: 'json',
        success: function(response) {
            if (successCallback) successCallback(response);
        },
        error: function(xhr, status, error) {
            console.error("Fetch Data Error:", xhr.responseText);
            if (errorCallback) {
                errorCallback(xhr, status, error);
            } else {
                showNotification('Failed to fetch data from the server.', 'error');
            }
        }
    });
}
