<?php
/*
Plugin Name: WP Biometric Auth
Description:WP Biometric Auth plugin to register biometric credentials (WebAuthn) and login using navigator.credentials. login with finger print without password first time when create user after that set finger print. And every time just login with finger print. 
Version: 1.0.3
Author: Shyam Sahani
*/

if ( ! defined( 'ABSPATH' ) ) exit;

class WP_Biometric_Auth_SK {

    public function __construct(){
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('show_user_profile', [$this, 'profile_field']);
        add_action('edit_user_profile', [$this, 'profile_field']);
        add_action('login_enqueue_scripts', [$this, 'enqueue_login_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_login_assets']);
		
        add_action('wp_ajax_wpba_register_options', [$this, 'ajax_register_options']);
        add_action('wp_ajax_wpba_register_complete', [$this, 'ajax_register_complete']);
        add_action('wp_ajax_nopriv_wpba_auth_options', [$this, 'ajax_auth_options']);
        add_action('wp_ajax_nopriv_wpba_auth_complete', [$this, 'ajax_auth_complete']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
		
		add_filter('registration_errors',[$this,'custom_register_password_validation'], 10, 3);
		add_action('user_register',[$this,'custom_register_save_password']);
		add_action('register_form', [$this,'custom_register_password_fields']);
		
		add_action('init',[$this,'wpba_handle_credential_deletion_get']);
		
// 		handle with woocommerce 
 
       if (class_exists('WooCommerce') && get_option( 'wpba_global_biometric_enabled', '1' ) == '1' ){ 
		  add_action('woocommerce_edit_account_form',[$this,'custom_content_after_account_email']);
		  add_action('woocommerce_login_form',[$this,'wpba_add_biometric_login_button']);
	     }

         include_once plugin_dir_path(__FILE__).'inc/admin-settings.php';
         include_once plugin_dir_path(__FILE__).'inc/shortcode.php';

    }

    public function enqueue_assets(){
        wp_enqueue_script('wpba-js', plugins_url('assets/wpba.js', __FILE__), ['jquery'],'1.0.2', true);
        wp_localize_script('wpba-js', 'WPBA', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'site_origin' => home_url()
        ]);
        wp_enqueue_style('wpba-css', plugins_url('assets/wpba.css', __FILE__), array(), time());
    }

    public function enqueue_login_assets(){
        wp_enqueue_script('wpba-login-js', plugins_url('assets/wpba-login.js', __FILE__), [],time(), true);
        wp_localize_script('wpba-login-js', 'WPBA_LOGIN', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'site_origin' => home_url(),
            'login_nonce' => wp_create_nonce('wpba-login-nonce'),
        ]);
        wp_enqueue_style('wpba-css', plugins_url('assets/wpba.css', __FILE__), array(), time());
    }

    public function profile_field($user){
		// Retrieve the array of credentials for the current user.
// The 'true' argument ensures the serialized data is converted to a PHP array.
$user_data = get_user_meta(get_current_user_id(), 'wpba_credentials', true);

// 1. Always check if the data is a valid non-empty array before looping.
if (is_array($user_data) && !empty($user_data)) {
    
    echo '<h3>Registered Biometric Credentials:</h3>';
    echo '<ul class="user-data">';
    
    foreach ($user_data as $credential) {
        if (is_array($credential) && isset($credential['id'])) {
            $id = esc_html($credential['id']);
            
            // Generate the secure delete URL
            $delete_url = add_query_arg([
                'wpba_action'     => 'delete_credential',
                'credential_id'   => $id,
                '_wpnonce'        => wp_create_nonce('wpba_delete_nonce_' . get_current_user_id()), // Unique Nonce
            ]);
            
            echo "<li>";
            echo "Device ID: {$id} ";
            // Use an anchor tag styled as a button
            echo '<a href="' . esc_url($delete_url) . '" class="button button-small delete-credential-link">Delete</a>';
            echo "</li>";
        }
    }
    echo '</ul>';
}
        ?>
        <h2>Biometric / WebAuthn </h2>
        <table class="form-table">
            <tr>
                <th><label>Add biometric</label></th>
                <td>
                    <button id="wpba-add-biometric" class="button">Add Biometric</button>
					
                    <p class="description">Register a biometric authenticator for this account.</p>
                </td>
            </tr>
        </table>
        <?php
    }

	// WooCommerce specific hook for after email field
function custom_content_after_account_email() {
   	$user_data = get_user_meta(get_current_user_id(), 'wpba_credentials', true);

// 1. Always check if the data is a valid non-empty array before looping.
if (is_array($user_data) && !empty($user_data)) {
    
    echo '<h3>Registered Biometric Credentials:</h3>';
    echo '<ul class="user-data">';
    
    foreach ($user_data as $credential) {
        if (is_array($credential) && isset($credential['id'])) {
            $id = esc_html($credential['id']);
            
            // Generate the secure delete URL
            $delete_url = add_query_arg([
                'wpba_action'     => 'delete_credential',
                'credential_id'   => $id,
                '_wpnonce'        => wp_create_nonce('wpba_delete_nonce_' . get_current_user_id()), // Unique Nonce
            ]);
            
            echo "<li>";
            echo "Device ID: {$id} ";
            // Use an anchor tag styled as a button
            echo '<a href="' . esc_url($delete_url) . '" class="button button-small delete-credential-link">Delete</a>';
            echo "</li>";
        }
    }
    echo '</ul>';
}else{ 
	?>
  <table class="form-table">
            <tr>
                <th><label>Add biometric</label></th>
                <td>
                    <button id="wpba-add-biometric" class="button">Add Biometric</button>
					
                    <p class="description">Register a biometric authenticator and you can login with user id and Biometrics.</p>
                </td>
            </tr>
        </table>

<?php 	
} }
	
	function wpba_add_biometric_login_button() {
    // The button will appear wherever the do_action('woocommerce_login_form') call is made.
    ?>
		<p class="woocommerce-form-row form-row">
			<button type="button" id="wpba-login-button" class="button">
		 </button>
		</p>    
		<?php
	}
	
	
    // AJAX endpoints
function wpba_handle_credential_deletion_get() {
    // Check if the deletion request is present in the URL
    if ( ! isset( $_GET['wpba_action'] ) || $_GET['wpba_action'] !== 'delete_credential' ) {
        return;
    }
    
    $user_id = get_current_user_id();
    $meta_key = 'wpba_credentials';
    
    // 1. Basic Security & Data Validation
    if ( ! $user_id ) {
        wp_die('Error: Must be logged in to delete credentials.');
    }
    
    // Verify the nonce (security token) from the URL
    if ( ! isset($_GET['_wpnonce']) || ! wp_verify_nonce($_GET['_wpnonce'], 'wpba_delete_nonce_' . $user_id) ) {
        wp_die('Security check failed. Please refresh the page.', 'Credential Deletion Error', ['response' => 403]);
    }

    $credential_id_to_delete = sanitize_text_field( $_GET['credential_id'] ?? '' );
    if ( empty($credential_id_to_delete) ) {
        return; // No ID provided
    }

    // 2. Retrieve, Filter, and Update
    $credentials = get_user_meta( $user_id, $meta_key, true );
    if ( ! is_array($credentials) ) {
        $credentials = [];
    }
    
    // Use array_filter to build a new array that excludes the credential to be deleted.
    $updated_credentials = array_filter($credentials, function($credential) use ($credential_id_to_delete) {
        // Keep the credential if its 'id' does NOT match the ID we want to delete.
        return ! ( isset($credential['id']) && $credential['id'] === $credential_id_to_delete );
    });

    // 3. Save and Redirect
    update_user_meta( $user_id, $meta_key, $updated_credentials );
    
    // Redirect back to the profile page to prevent accidental re-deletion on refresh
    wp_safe_redirect( esc_url_raw( remove_query_arg(['wpba_action', 'credential_id', '_wpnonce']) ) );
    exit;
}

	
    private function generate_challenge($len=32){
        return rtrim(strtr(base64_encode(random_bytes($len)), '+/', '-_'), '=');
    }

    public function ajax_register_options(){
        if (!is_user_logged_in()){
            wp_send_json_error('must be logged in');
        }
        $user_id = get_current_user_id();
        $challenge = $this->generate_challenge();
        set_transient('wpba_reg_chal_'.$user_id, $challenge, 300);
        $options = [
            'publicKey' => [
                'challenge' => $this->base64url_decode_to_array($challenge),
                'rp' => ['name' => get_bloginfo('name')],
                'user' => [
                    'id' => $this->base64url_decode_to_array(base64_encode("wp-user-".$user_id)),
                    'name' => wp_get_current_user()->user_login,
                    'displayName' => wp_get_current_user()->display_name ?: wp_get_current_user()->user_login
                ],
                'pubKeyCredParams' => [
                    ['type'=>'public-key','alg'=>-7],
                    ['type'=>'public-key','alg'=>-257]
                ],
                'timeout' => 60000,
                'attestation' => 'none'
            ]
        ];
        wp_send_json_success($options);
    }

    public function ajax_register_complete(){
        if (!is_user_logged_in()){
            wp_send_json_error('must be logged in');
        }
        $user_id = get_current_user_id();
        $body = file_get_contents('php://input');
        $data = json_decode($body, true);
        if (!$data) wp_send_json_error('invalid payload');

        $challenge = get_transient('wpba_reg_chal_'.$user_id);
        if (!$challenge) wp_send_json_error('no challenge');

        // Save the raw attestation for demo purposes.
        $creds = get_user_meta($user_id, 'wpba_credentials', true);
        if (!$creds) $creds = [];
        $creds[] = $data;
        update_user_meta($user_id, 'wpba_credentials', $creds);
        delete_transient('wpba_reg_chal_'.$user_id);
        wp_send_json_success('registered');
    }

    public function ajax_auth_options() {
    // Instead of requiring username, we will return a global challenge
    $challenge = $this->generate_challenge();
    set_transient('wpba_global_auth_chal', $challenge, 300);

    // Build allowCredentials from all users who have credentials registered
    $allow = [];
    $users = get_users([
        'meta_key' => 'wpba_credentials',
        'meta_compare' => 'EXISTS'
    ]);

    foreach ($users as $u) {
        $creds = get_user_meta($u->ID, 'wpba_credentials', true);
        if (is_array($creds)) {
            foreach ($creds as $c) {
                if (!empty($c['id'])) {
                    $allow[] = [
                        'type' => 'public-key',
                        'id' => $this->base64url_decode_to_array($c['id'])
                    ];
                }
            }
        }
    }

    if (empty($allow)) {
        wp_send_json_error('No registered credentials found');
    }

    $options = [
        'publicKey' => [
            'challenge' => $this->base64url_decode_to_array($challenge),
            'timeout' => 60000,
            'allowCredentials' => $allow,
            'userVerification' => 'preferred'
        ]
    ];
    wp_send_json_success($options);
}


   public function ajax_auth_complete() {
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (!$data) wp_send_json_error('invalid payload');

    $challenge = get_transient('wpba_global_auth_chal');
    if (!$challenge) wp_send_json_error('no challenge');

    if (!isset($data['response']['clientDataJSON'])) {
        wp_send_json_error('missing clientDataJSON');
    }

    $clientData = json_decode($this->b64_decode($data['response']['clientDataJSON']), true);
    if (!$clientData) wp_send_json_error('invalid clientDataJSON');
    if (!isset($clientData['challenge'])) {
        wp_send_json_error('no challenge in clientData');
    }

    $received_chal = rtrim(strtr($clientData['challenge'], '+/', '-_'), '=');
    if ($received_chal !== $challenge) {
        wp_send_json_error('challenge mismatch');
    }

    // Now find user by credential ID
    $user_id = null;
    $users = get_users([
        'meta_key' => 'wpba_credentials',
        'meta_compare' => 'EXISTS'
    ]);

    foreach ($users as $u) {
        $creds = get_user_meta($u->ID, 'wpba_credentials', true);
        if (is_array($creds)) {
            foreach ($creds as $c) {
                if (isset($c['id']) && $c['id'] === $data['id']) {
                    $user_id = $u->ID;
                    break 2;
                }
            }
        }
    }

    if (!$user_id) {
        wp_send_json_error('credential not recognized');
    }

    // ✅ Log user in (basic, demo only — in production verify assertion signature)
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);
    delete_transient('wpba_global_auth_chal');
    wp_send_json_success('ok');
}


    // helpers
    private function base64url_decode_to_array($b64){
        // return raw binary as array for JS consumption
        $b = $this->b64_decode($b64);
        $arr = array_values(unpack("C*", $b));
        return $arr;
    }

    private function b64_decode($input){
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $padlen = 4 - $remainder;
            $input .= str_repeat('=', $padlen);
        }
        $input = strtr($input, '-_', '+/');
        return base64_decode($input);
    }

    public function register_rest_routes(){
        register_rest_route('wpba/v1', '/whoami', [
            'methods' => 'GET',
            'callback' => function(){ return rest_ensure_response(['user'=>is_user_logged_in()? wp_get_current_user()->user_login : null]); }
        ]);
    }
	

// Add password fields to the default WP registration form
function custom_register_password_fields() {
    ?>
    <p>
        <label for="password"><?php _e('Password', 'textdomain'); ?><br />
        <input type="password" name="password" id="password" class="input" value="" size="25" /></label>
    </p>
    <p>
        <label for="confirm_password"><?php _e('Confirm Password', 'textdomain'); ?><br />
        <input type="password" name="confirm_password" id="confirm_password" class="input" value="" size="25" /></label>
    </p>
    <?php
}


// Validate passwords before registration
function custom_register_password_validation($errors, $sanitized_user_login, $user_email) {
    if (empty($_POST['password']) || empty($_POST['confirm_password'])) {
        $errors->add('password_error', __('<strong>ERROR</strong>: Please enter and confirm your password.'));
    } elseif ($_POST['password'] !== $_POST['confirm_password']) {
        $errors->add('password_mismatch', __('<strong>ERROR</strong>: Passwords do not match.'));
    } elseif (strlen($_POST['password']) < 6) {
        $errors->add('password_length', __('<strong>ERROR</strong>: Password must be at least 6 characters.'));
    }
    return $errors;
}


// Save the custom password instead of emailing one
function custom_register_save_password($user_id) {
    if (!empty($_POST['password'])) {
        wp_set_password($_POST['password'], $user_id);
    }
}


	
}

new WP_Biometric_Auth_SK();
