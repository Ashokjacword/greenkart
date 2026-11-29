<?php
/**
 * GreenKart WhatsApp Cloud API configuration (example).
 *
 * Copy this file to whatsapp.local.php and fill in your Meta credentials.
 * whatsapp.local.php is ignored by git and must never be committed.
 *
 * Setup steps are documented in docs/whatsapp-setup.md
 */
return [
    // Set true only after credentials and an approved template are ready.
    'enabled' => false,

    // Permanent or temporary system-user access token from Meta.
    'access_token' => '',

    // WhatsApp Business Phone Number ID (not the display phone number).
    'phone_number_id' => '',

    // Graph API version, e.g. v21.0
    'api_version' => 'v21.0',

    // Approved template name in WhatsApp Manager.
    'template_name' => 'greenkart_order_confirmation',

    // Template language code submitted for approval (e.g. en or en_US).
    'template_language' => 'en',

    // Absolute site URL used in the My Orders link (no trailing slash).
    'site_base_url' => 'http://localhost/cmedia/greenkart',

    // Request timeout in seconds.
    'timeout' => 12,

    // Default country code for 10-digit Indian mobiles stored without a prefix.
    'default_country_code' => '91',
];
