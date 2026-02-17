1. Custom form

<div id="contact-form-container">
    <form id="ajax-contact-form" method="post">
        <p>
            <label for="contact-name">Name:</label>
            <input type="text" id="contact-name" name="contact_name" required>
        </p>
        <p>
            <label for="contact-email">Email:</label>
            <input type="email" id="contact-email" name="contact_email" required>
        </p>
        <p>
            <label for="contact-message">Message:</label>
            <textarea id="contact-message" name="contact_message" required></textarea>
        </p>
        <p>
            <input type="submit" value="Send Message" id="contact-submit">
        </p>
        <div id="form-response"></div>
    </form>
</div>


in functions.php

function enqueue_ajax_form_scripts() {
    wp_enqueue_script('jquery');
    wp_localize_script('jquery', 'ajax_object', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('ajax_contact_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'enqueue_ajax_form_scripts');

wp_enqueue_script('ajax-form', get_template_directory_uri() . '/js/ajax-form.js', array('jquery'), '1.0', true);


3. Create ajax-form.js in your theme folder and enqueue it:

jQuery(document).ready(function($) {
    $('#ajax-contact-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission
        
        var $form = $(this);
        var $submitBtn = $('#contact-submit');
        var $response = $('#form-response');
        
        // Disable submit button and show loading
        $submitBtn.prop('disabled', true).val('Sending...');
        $response.html('<p>Sending message...</p>');
        
        // Get form data
        var formData = {
            action: 'submit_contact_form', // PHP hook name
            nonce: ajax_object.nonce,
            contact_name: $('#contact-name').val(),
            contact_email: $('#contact-email').val(),
            contact_message: $('#contact-message').val()
        };
        
        $.post(ajax_object.ajax_url, formData, function(response) {
            if (response.success) {
                $response.html('<p style="color: green;">Thank you! Message sent successfully.</p>');
                $form[0].reset(); // Clear form
            } else {
                $response.html('<p style="color: red;">Error: ' + response.data + '</p>');
            }
        }).fail(function() {
            $response.html('<p style="color: red;">Connection error. Please try again.</p>');
        }).always(function() {
            $submitBtn.prop('disabled', false).val('Send Message');
        });
    });
});


PHP Handler (in functions.php)

function handle_contact_form_ajax() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'ajax_contact_nonce')) {
        wp_die('Security check failed');
    }
    
    $name = sanitize_text_field($_POST['contact_name']);
    $email = sanitize_email($_POST['contact_email']);
    $message = sanitize_textarea_field($_POST['contact_message']);
    
    // Basic validation
    if (empty($name) || empty($email) || empty($message)) {
        wp_send_json_error('All fields are required.');
    }
    
    if (!is_email($email)) {
        wp_send_json_error('Valid email is required.');
    }
    
    // Process form (save to DB, send email, etc.)
    $to = get_option('admin_email');
    $subject = 'New Contact Form Submission';
    $body = "Name: $name\nEmail: $email\nMessage: $message";
    $headers = array('Content-Type: text/plain; charset=UTF-8', "From: $name <$email>");
    
    $email_sent = wp_mail($to, $subject, $body, $headers);
    
    if ($email_sent) {
        wp_send_json_success('Message sent successfully!');
    } else {
        wp_send_json_error('Failed to send message. Please try again.');
    }
}
add_action('wp_ajax_submit_contact_form', 'handle_contact_form_ajax');
add_action('wp_ajax_nopriv_submit_contact_form', 'handle_contact_form_ajax'); // For non-logged-in users


