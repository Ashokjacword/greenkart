# GreenKart WhatsApp Order Confirmation Setup

GreenKart sends order confirmations through the **official Meta WhatsApp Business Platform Cloud API** only. Unofficial WhatsApp Web bots are not used.

## 1. Meta prerequisites

1. Create or use a [Meta Business](https://business.facebook.com/) account.
2. Create a WhatsApp Business app in [Meta Developer](https://developers.facebook.com/).
3. Add the **WhatsApp** product and complete Business verification if required for production.
4. From **WhatsApp → API Setup**, copy:
   - **Temporary or permanent access token**
   - **Phone number ID**
   - **WhatsApp Business Account ID** (for template management)

## 2. Local credentials file

1. Copy `config/whatsapp.example.php` to `config/whatsapp.local.php`.
2. Fill in secrets (never commit `whatsapp.local.php`):

```php
return [
    'enabled' => true,
    'access_token' => 'YOUR_TOKEN',
    'phone_number_id' => 'YOUR_PHONE_NUMBER_ID',
    'api_version' => 'v21.0',
    'template_name' => 'greenkart_order_confirmation',
    'template_language' => 'en',
    'site_base_url' => 'https://your-domain.example/greenkart',
    'timeout' => 12,
    'default_country_code' => '91',
];
```

3. If credentials are missing or `enabled` is `false`, checkout still works and the attempt is logged as `skipped`.

## 3. Create and approve the template

In **WhatsApp Manager → Message templates**, create:

| Field | Value |
| --- | --- |
| Name | `greenkart_order_confirmation` |
| Category | **Utility** (order updates) |
| Language | `en` (or match `template_language`) |

### Template body (exact variable order)

```
Hello {{1}},

Thank you for shopping with GreenKart.

Order: {{2}}
Date: {{3}}
Items: {{4}}
Subtotal: INR {{5}}
Delivery: INR {{6}}
Distance: {{7}}
Grand total: INR {{8}}
Payment: {{9}} ({{10}})
Status: {{11}}

Track your order: {{12}}
```

| Variable | Meaning |
| --- | --- |
| {{1}} | Customer name |
| {{2}} | Order ID |
| {{3}} | Order date |
| {{4}} | Product summary (name × qty) |
| {{5}} | Subtotal |
| {{6}} | Delivery fee |
| {{7}} | Delivery distance or `-` |
| {{8}} | Grand total |
| {{9}} | Payment method |
| {{10}} | Payment status |
| {{11}} | Order status |
| {{12}} | My Orders URL |

Submit for Meta approval before production sends. Utility templates for order updates usually do not require an open 24-hour customer service window.

## 4. Consent / opt-in

- Registration collects mobile number and a WhatsApp opt-in checkbox.
- Checkout updates the member phone when the signed-in member places an order.
- Members who opt out are logged as `skipped` and are not messaged.
- Admin can edit phone and opt-in on the member page.

## 5. When messages are sent

1. Order is saved to MySQL.
2. Order number is generated.
3. Member mobile is read from `members.phone` (fallback: order phone).
4. Template message is sent via Cloud API.
5. Result is stored in `notification_logs` (`sent` / `failed` / `skipped`).
6. API failure never rolls back the order or payment.

Duplicate prevention: a successful `sent` log blocks automatic and admin re-sends for that order. Admin **Retry** is available only for failed/skipped/pending attempts.

## 6. Admin panel

Open **Orders → order details** to see:

- WhatsApp number
- Notification status and time
- Safe API/error summary (token never shown)
- Retry button when allowed

## 7. Localhost testing

1. Keep `enabled => false` until the template is approved, or use Meta’s test numbers.
2. Place a COD/card order and confirm checkout succeeds with WhatsApp disabled (status `skipped`).
3. Enable credentials, place another order to a test number allowed in Meta.
4. Confirm admin order page shows `sent` or a clear failure reason.
5. Retry a failed send without creating a second order.
6. Refresh checkout confirmation — duplicate send must not occur.

## 8. Security notes

- Credentials live only in `config/whatsapp.local.php` (gitignored).
- All Graph API calls are server-side PHP.
- Access tokens are redacted from logs and admin UI.
- Indian 10-digit mobiles are normalized to `91XXXXXXXXXX`.
