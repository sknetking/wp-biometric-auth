<?php
// =================================================================
// 1. ADD ADMIN MENU PAGE
// =================================================================
/**
 * Hooks into the 'admin_menu' action to register the main settings page.
 */
add_action('admin_menu', 'wpba_add_settings_page');
function wpba_add_settings_page() {
    add_submenu_page(
        'tools.php',                             // Parent slug: Adds the page under the Tools menu
        'WP Biometric Authentication Settings',  // Page Title
        'Biometric Auth',                        // Menu Title (Kept concise)
        'manage_options',                        // Capability required to access the page
        'wpba-biometric-settings',               // Menu slug (unique identifier)
        'wpba_render_main_settings_page'         // Callback function to display the content
    );
}


// =================================================================
// 2. REGISTER SETTINGS
// =================================================================
/**
 * Hooks into the 'admin_init' action to register the setting fields.
 */
add_action( 'admin_init', 'wpba_register_setting_fields' );
function wpba_register_setting_fields() {
    // 1. Register a setting group (used by settings_fields() in the form)
    register_setting( 
        'wpba_settings_group',             // Group name
        'wpba_global_biometric_enabled',   // Option name for the feature toggle
        'absint'                           // Sanitation callback (ensures it's an absolute integer)
    );

    // 2. Add a settings section (logical grouping for options)
    add_settings_section(
        'wpba_global_options_section',     // ID
        'Woocommerce Biometric Feature Toggle', // Title
        'wpba_print_section_info',         // Callback function to print intro text
        'wpba-biometric-settings'          // Page slug to show the section on
    );

    // 3. Add the individual setting field (the checkbox)
    add_settings_field(
        'wpba_enable_toggle',             // ID
        'Enable Biometric Login',         // Title
        'wpba_render_global_toggle_field',// Callback to render the input field
        'wpba-biometric-settings',        // Page slug
        'wpba_global_options_section'     // Section ID
    );
}

/**
 * Prints the section text for the global options section.
 */
function wpba_print_section_info() {
    echo '<p>Use this switch to woocommerce enable or disable the Biometric/Passkey functionality. <br> For full disable Biometric just deactivate the plugin. </p>';
}

/**
 * Renders the input field for the global enable/disable toggle.
 */
function wpba_render_global_toggle_field() {
    // Get the current value (default is '1' for enabled)
    $is_enabled = get_option( 'wpba_global_biometric_enabled', '1' ); 
    ?>
    <label class="wpba-switch">
        <input type="checkbox"
            name="wpba_global_biometric_enabled"
            value="1"
            <?php checked( '1', $is_enabled ); ?>
        />
        <span class="wpba-slider round"></span>
    </label>
    <p class="description">Turn this ON to show the 'Login with Biometric' button on the frontend on my account page.</p>
    <?php
}


// =================================================================
// 3. RENDER THE MAIN SETTINGS PAGE
// =================================================================
/**
 * Renders the content of the main settings page.
 * This is the callback for add_submenu_page().
 */
function wpba_render_main_settings_page() {
    // Check user capabilities (standard security check)
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    
    // Output the page structure
    ?>
    <div class="wrap">
        <h1>🔑 WP Biometric Authentication Settings</h1>
        
        <form method="post" action="options.php">
            
            <?php
            // Security fields and hidden page input for the settings group
            settings_fields( 'wpba_settings_group' );
            
            // Output all registered sections and fields for the 'wpba-biometric-settings' page
            do_settings_sections( 'wpba-biometric-settings' );
            
            // Standard save button
            submit_button( 'Save Global Settings' );
            ?>
        </form>

        <hr>

        <h2>💻 Shortcode and Usage Instructions</h2>

        <p>Use the following shortcodes to integrate Biometric Login functionality into your site's pages and posts.</p>
        
        <table class="form-table">
            <tbody>
                <tr>
                    <th scope="row">Login Button</th>
                    <td>
                        <code>[wpba_login_button class="my-custom-class" text="Secure Login"]</code>
                        <p class="description">Displays the **Biometric Login button** with optional custom text and CSS class.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Manage Credentials</th>
                    <td>
                        <code>[wpba_manage_credentials]</code>
                        <p class="description">Displays the user interface for **registering and managing Passkeys/Biometric Credentials** on a user-facing page (e.g., My Account).</p>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <hr>
        
        <h3>Preview: Manage Credentials UI</h3>
        <div style="border: 1px solid #ccc; padding: 15px; background: #f9f9f9;">
            <?php echo do_shortcode('[wpba_manage_credentials]'); ?>
        </div>
        <p class="description">**Note:** The actual output will vary based on user login status and device support.</p>
        
    </div>
    <?php
}