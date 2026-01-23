# Payment Feature Setup Guide

## Overview

The payment feature allows staff and administrators to collect service charges from customers when they deposit gas cylinders. The system uses HdevPayment API for processing payments.

## Service Charges

Based on cylinder capacity:
- **6kg**: 1,000 RWF
- **12kg**: 2,000 RWF
- **15kg**: 2,500 RWF

## Setup Instructions

### 1. Database Setup

Run the SQL script to create the payments table:

```bash
mysql -u root -p gas_swap_system < create_payments_table.sql
```

Or manually execute the SQL in `create_payments_table.sql`.

### 2. Configuration

The payment API credentials are already configured in `src/config.php`:

```php
public const HDEV_API_ID = 'HDEV-77cf80f8-827f-4fa7-a0af-c094a3917bea-ID';
public const HDEV_API_KEY = 'HDEV-78fcb59b-f73a-481a-bf13-49aa6884f54b-KEY';
```

If you need to update these, edit `src/config.php`.

### 3. How It Works

1. **Create Voucher**: Staff creates a voucher for a customer (as usual)
2. **Initiate Payment**: Staff goes to "Payments" → "Create Payment" and enters the voucher ID
3. **SMS Sent**: System automatically sends SMS to customer with payment link
4. **Customer Pays**: Customer clicks link, sees amount, enters Mobile PIN
5. **Payment Complete**: System updates payment status and sends confirmation

## Usage Flow

### For Staff/Admin:

1. Navigate to **Payments** in the dashboard menu
2. Click **Create Payment**
3. Enter the **Voucher ID** (or select from existing vouchers)
4. Optionally update customer phone number
5. Click **Create Payment & Send SMS**
6. System will:
   - Calculate amount based on cylinder capacity
   - Create payment record
   - Generate secure payment link
   - Send SMS to customer with payment link

### For Customers:

1. Receive SMS with payment link
2. Click the link on their phone
3. See the payment amount
4. Enter their Mobile PIN
5. Complete payment
6. Receive confirmation

## Payment Statuses

- **pending**: Payment created but not yet initiated
- **initiated**: Payment link generated and SMS sent
- **completed**: Customer completed payment successfully
- **failed**: Payment failed
- **cancelled**: Payment was cancelled

## Features

- ✅ Automatic amount calculation based on cylinder size
- ✅ Secure payment links with token verification
- ✅ SMS notifications to customers
- ✅ Payment tracking and history
- ✅ Webhook support for payment gateway callbacks
- ✅ Mobile PIN authentication
- ✅ Professional customer payment interface

## Payment URLs

- **Admin List**: `/payments/list`
- **Create Payment**: `/payments/create`
- **View Payment**: `/payments/view?id={payment_id}`
- **Customer Payment Page**: `/public/payment?id={payment_id}&token={token}`

## Webhook Configuration

The system includes a webhook handler at:
`/public/webhook/payment-callback`

This endpoint receives payment status updates from the HdevPayment gateway.

## Troubleshooting

### Payment not initiating
- Check that HDEV_API_ID and HDEV_API_KEY are correctly set in `src/config.php`
- Verify the API credentials are valid
- Check error logs in `logs/` directory

### SMS not sending
- Verify Twilio configuration in `src/config.php`
- Check SMS logs in `logs/sms.log` and `logs/sms_twilio_error.log`
- Ensure customer phone number is in correct format (+250...)

### Payment link not working
- Verify the token in the URL matches the payment ID
- Check that the payment record exists in the database
- Ensure the payment status is not already "completed"

## Security Notes

- Payment links use secure tokens based on payment ID and session key
- Mobile PINs are not stored in plain text
- All payment transactions are logged in the database
- Webhook endpoints should be secured in production

## API Integration

The system integrates with HdevPayment API:
- Base URL: `https://payment.hdevtech.cloud/api_pay/api`
- Endpoint format: `{base_url}/{api_id}/{api_key}`
- Callback URL: Configured automatically based on your BASE_URL

For production, ensure:
1. Webhook URL is publicly accessible
2. HTTPS is enabled
3. API credentials are kept secure
4. Payment gateway is properly configured

