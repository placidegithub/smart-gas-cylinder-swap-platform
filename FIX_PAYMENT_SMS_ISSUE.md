# Fix Payment SMS Issue

## Problem
Payment is created successfully, but SMS cannot be sent due to Twilio authentication error (HTTP 401).

## Solution

### Option 1: Update Twilio Credentials (Recommended)

1. **Get your Twilio credentials:**
   - Go to: https://www.twilio.com/console
   - Copy your **Account SID** (starts with `AC...`)
   - Copy your **Auth Token** (click to reveal)
   - Get your **Phone Number** from: Phone Numbers → Manage → Active numbers

2. **Update `src/config.php`:**
   ```php
   public const TWILIO_SID = 'YOUR_ACCOUNT_SID_HERE';
   public const TWILIO_AUTH_TOKEN = 'YOUR_AUTH_TOKEN_HERE';
   public const TWILIO_FROM_NUMBER = '+1XXXXXXXXXX'; // Your Twilio number
   ```

3. **Verify recipient phone numbers:**
   - Go to: Twilio Console → Phone Numbers → Verified Caller IDs
   - Add the customer's phone number (e.g., +250786183686)
   - For trial accounts, you MUST verify each recipient number

### Option 2: Manual SMS (Temporary Workaround)

Since the payment URL is generated successfully, you can manually send the SMS:

1. **Copy the payment URL** from the success message:
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/payment?id=1&token=a5204293885a8738
   ```

2. **Send SMS manually** to the customer with this message:
   ```
   Hello! Please pay your service charge of 1,000 RWF for voucher [VOUCHER_ID].
   
   Click to pay: [PAYMENT_URL]
   
   Enter your Mobile PIN to complete payment.
   
   Thank you!
   ```

### Option 3: Use Email Instead (If Available)

If the customer has an email address, the system will try to send email notifications as well.

## Quick Fix Steps

1. **Check Twilio Account Status:**
   - Log in to https://www.twilio.com/console
   - Verify your account is active
   - Check if you have credits/balance

2. **Verify Phone Numbers:**
   - For Twilio trial accounts, you MUST verify each recipient number
   - Go to: Phone Numbers → Verified Caller IDs → Add a new Caller ID
   - Enter the customer's phone number (e.g., +250786183686)

3. **Test SMS:**
   - After updating credentials, test by creating a new payment
   - Check `logs/sms_twilio_error.log` for any new errors

## Current Status

✅ **Payment creation:** Working  
✅ **Payment URL generation:** Working  
❌ **SMS sending:** Failing (Twilio authentication)

The payment link is still accessible and customers can pay manually if you share the URL.

