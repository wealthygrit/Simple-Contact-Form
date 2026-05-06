<?php
/**
 * Plugin Name: Simple Contact Form
 * Description: A basic contact form plugin with enqueued CSS. Use the shortcode [simple_contact_form].
 * Version: 1.1
 * Author: Wealthtechworld
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Enqueue the Stylesheet
function scf_enqueue_scripts() {
    // wp_enqueue_style( 'handle', 'source-url', dependencies, version, media )
    wp_enqueue_style( 
        'scf-custom-style', 
        plugin_dir_url( __FILE__ ) . 'scf-style.css', 
        array(), 
        '1.1', 
        'all' 
    );
}
add_action( 'wp_enqueue_scripts', 'scf_enqueue_scripts' );

// 2. Display the Form via a Shortcode
function scf_display_form() {
    $response = scf_handle_submission();

    ob_start(); 
    ?>
    
    <div class="scf-form-container">
        <?php 
        // Display the success or error message
        if ( $response ) {
            $class = strpos($response, 'error') !== false || strpos($response, 'failed') !== false ? 'scf-error' : 'scf-success';
            echo '<div class="scf-message ' . esc_attr($class) . '">' . esc_html( $response ) . '</div>';
        }
        ?>
        
        <form action="<?php echo esc_url( $_SERVER['REQUEST_URI'] ); ?>" method="post">
            <div class="scf-form-group">
                <label for="scf_name">Name</label>
                <input type="text" name="scf_name" id="scf_name" class="scf-form-control" required />
            </div>
            
            <div class="scf-form-group">
                <label for="scf_email">Email</label>
                <input type="email" name="scf_email" id="scf_email" class="scf-form-control" required />
            </div>
            
            <div class="scf-form-group">
                <label for="scf_message">Message</label>
                <textarea name="scf_message" id="scf_message" rows="5" class="scf-form-control" required></textarea>
            </div>
            
            <div class="scf-form-group">
                <?php wp_nonce_field( 'scf_submit_form', 'scf_nonce' ); ?>
                <input type="submit" name="scf_submit" value="Send Message" class="scf-submit-btn" />
            </div>
        </form>
    </div>
    
    <?php
    return ob_get_clean(); 
}
add_shortcode( 'simple_contact_form', 'scf_display_form' );

// 3. Handle the Form Submission
function scf_handle_submission() {
    if ( isset( $_POST['scf_submit'] ) ) {
        if ( ! isset( $_POST['scf_nonce'] ) || ! wp_verify_nonce( $_POST['scf_nonce'], 'scf_submit_form' ) ) {
            return 'Security check failed. Please try again.';
        }

        $name    = sanitize_text_field( $_POST['scf_name'] );
        $email   = sanitize_email( $_POST['scf_email'] );
        $message = sanitize_textarea_field( $_POST['scf_message'] );

        $to      = get_option( 'admin_email' ); 
        $subject = 'New Contact Form Submission from ' . $name;
        $body    = "Name: $name\nEmail: $email\n\nMessage:\n$message";
        $headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );

        if ( wp_mail( $to, $subject, $body, $headers ) ) {
            return 'Thank you! Your message has been sent successfully.';
        } else {
            return 'There was an error sending your message. Please try again.';
        }
    }
    return '';
}