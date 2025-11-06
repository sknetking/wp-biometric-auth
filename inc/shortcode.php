<?php

/**
 * Class WPBA_Shortcodes
 * * Manages the Biometric Login and Credential Management shortcodes.
 */
class WPBA_Shortcodes {

    /**
     * Constructor: Initializes the class and registers shortcodes.
     */
    public function __construct() {
        // The second argument in add_shortcode should be an array:
        // [ $this, 'method_name' ] to call a class method.
        add_shortcode( 'wpba_login_button', [ $this, 'login_button_shortcode' ] );
        add_shortcode( 'wpba_manage_credentials', [ $this, 'manage_credentials_shortcode' ] );
       
    }

    /**
     * Shortcode to display the Biometric Login button.
     * Usage: [wpba_login_button class="my-custom-class" text="Secure Login"]
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output for the biometric login button.
     */
  /**
 * Shortcode to display the Biometric Login button.
 * Usage: [wpba_login_button class="my-custom-class" text="Secure Login"]
 */
        function login_button_shortcode( $atts ) {
            
            // Define default attributes
            $atts = shortcode_atts(
                array(
                    'class' => 'button', // Default class is 'button'
                    'text'  => 'Login With Biometric', // Default button text
                ), 
                $atts, 
                'wpba_login_button'
            );
            
            // Sanitize attributes for safe output
            $button_class = esc_attr( $atts['class'] );
            $button_text = esc_html( $atts['text'] );
            
            // Generate the HTML output
            $output = sprintf(
                '<button type="button" id="wpba-login-button" class="%s">%s</button>',
                $button_class,
                $button_text
            );
            
            return $output;
        }


    /**
     * Shortcode to display Biometric credential management (list, delete, and add button).
     * Usage: [wpba_manage_credentials]
     * * @return string HTML output for the credential management area.
     */
    public function manage_credentials_shortcode() {
        // Check if the user is logged in first.
        if ( ! is_user_logged_in() ) {
            return '<p class="wpba-login-prompt">Please log in to manage your biometric settings.</p>';
        }

        $user_id = get_current_user_id();
        $user_data = get_user_meta( $user_id, 'wpba_credentials', true );
        
        // Start output buffering to capture all HTML output
        ob_start();
        ?>
        
        <div class="wpba-credential-management-area">
                    
            <?php 
            // === 1. Display Registered Credentials (List and Delete) ===
            if ( is_array( $user_data ) && ! empty( $user_data ) ) {
                
                echo '<h3>Registered Devices:</h3>';
                echo '<ul class="user-data">';
                
                foreach ( $user_data as $credential ) {
                    if ( is_array( $credential ) && isset( $credential['id'] ) ) {
                        
                        $id = esc_html( $credential['id'] );
                        
                        // Generate the secure delete URL
                        $delete_url = add_query_arg([
                            'wpba_action'     => 'delete_credential',
                            'credential_id'   => $id,
                            '_wpnonce'        => wp_create_nonce( 'wpba_delete_nonce_' . $user_id ),
                        ], get_permalink() ); // Redirects to the current page after deletion
                        
                        echo '<li>';
                        
                        // Display Credential Information
                        $device_name = isset($credential['name']) ? esc_html($credential['name']) : "Device ID: {$id}";
                        echo $device_name; 
                        
                        // Use an anchor tag styled as a button
                        echo '<a href="' . esc_url( $delete_url ) . '" class="button button-small delete-credential-link">Delete</a>';
                        echo '</li>';
                    }
                }
                echo '</ul>';
                
            } else {
                echo '<p class="description">You have no biometric credentials registered yet.</p>';
            }
            ?>
            
            <hr>
            
            <?php
            // === 2. Display the "Add Biometric" Button ===
            ?>
            <div class="wpba-add-button-wrap">
                <label for="wpba-add-biometric">Register New Device</label>
                <button type="button" id="wpba-add-biometric" class="button button-primary">Add Biometric</button>
                <p class="description">Click here to register a new Passkey, Fingerprint, or Security Key for this account.</p>
            </div>
            
        </div>
        
        <?php
        // Return the buffered content to display the shortcode output
        return ob_get_clean(); 
    }
}
// Instantiate the class to make the shortcodes active.
new WPBA_Shortcodes();