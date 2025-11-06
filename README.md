WP Biometric Auth (Demo)
========================

This is a **developer/demo** WordPress plugin that demonstrates basic WebAuthn-style registration and authentication flows using `navigator.credentials.create()` and `navigator.credentials.get()`.

Important notes:
- **This demo does NOT perform full signature verification** of WebAuthn assertions/attestations on the server. It performs basic challenge checks and maps credentials to users. Do **NOT** use this code as-is in production.
- Intended for local testing and learning. If you want production-ready WebAuthn:
  - Use an established WebAuthn server library (eg. web-auth/webauthn-lib or a platform SDK).
  - Verify attestation and assertion signatures.
  - Use HTTPS (required by WebAuthn) and properly handle user verification.

How to install:
1. Upload the ZIP to WordPress plugins installer or unzip into `wp-content/plugins/`.
2. Activate the plugin.
3. Log in as a user, go to your profile, and click "Add Biometric" to register a credential (your browser's platform authenticator if available).
4. Log out. On the WP login page, enter your username, then click "Login with Biometric (demo)". Follow browser prompts.

Files included:
- wp-biometric-auth.php — main plugin file
- assets/wpba.js — admin/profile registration JS
- assets/wpba-login.js — login-page authentication JS
- assets/wpba.css — simple styles

Disclaimer: This is a learning/demo implementation.
