# SMS Payment Notification Troubleshooting

## Current Status
✅ Payment initiated successfully  
❌ SMS could not be sent to customer  
📍 Location: Payment creation flow

## Root Cause Analysis

The SMS is failing because your **Africa's Talking API credentials are invalid**.

### Error Details
```
Africa's Talking HTTP 401: The supplied authentication is invalid
```

**Last occurrence**: 2026-01-23 11:00:27

### Why This Happens
1. **Expired or revoked API key** - Your Africa's Talking account may have invalidated the API key
2. **Sandbox account issue** - You may need to move from Sandbox to Live credentials
3. **Wrong credentials** - The API key may not match your account

---

## Quick Fix

### Option 1: Use Africa's Talking (Recommended for Rwanda)

1. **Get new credentials**:
   - Go to: https://account.africastalking.com/
   - Log in or create account
   - Navigate to: Settings → API Keys
   - Copy the live API key (not sandbox)

2. **Update config.php**:
   ```php
   public const AFRICASTALKING_USERNAME = 'your_live_username';  // Change 'Sandbox' to your username
   public const AFRICASTALKING_API_KEY = 'atsk_xxxxxx...';  // Paste your NEW API key
   ```

3. **Also set sender ID (optional but recommended)**:
   ```php
   public const AFRICASTALKING_FROM = 'GASSWAP';  // or your approved short code
   ```

4. **Test**: Create a new payment and SMS should now send

---

### Option 2: Switch to Twilio (More Stable)

If you have a Twilio account already configured:

1. **Update config.php**:
   ```php
   public const SMS_PROVIDER = 'twilio';
   ```

2. **Ensure Twilio settings are correct**:
   - `TWILIO_SID` - Account SID from Twilio Console
   - `TWILIO_AUTH_TOKEN` - Auth Token from Twilio Console
   - `TWILIO_FROM_NUMBER` - Your Twilio phone number (e.g., +1XXXXXXXXXX)

3. **Important for Rwanda numbers**:
   - Add each customer phone to: Twilio Console → Phone Numbers → Verified Caller IDs
   - This is required for free trial accounts

---

### Option 3: Use Rwanda SMS Gateway

If you have an SMS gateway provider (MTN, Airtel, etc.):

1. **Update config.php**:
   ```php
   public const SMS_PROVIDER = 'rwanda_gateway';
   public const RWANDA_SMS_API_URL = 'https://your-provider.rw/api/send';
   public const RWANDA_SMS_API_KEY = 'your_api_key';
   public const RWANDA_SMS_SENDER = 'GASSWAP';
   ```

2. **Test the connection** before going live

---

## Verification Steps

After updating credentials:

1. **Create a test payment**:
   - Go to: Payments → Create Payment
   - Fill in payment details
   - Submit payment

2. **Check SMS logs**:
   - View: `logs/sms_twilio_error.log` or error logs
   - Should see "sent" status, not HTTP errors

3. **Verify database**:
   - Check `notifications` table
   - Status should be "sent" for the test SMS

---

## Files to Update

- **[src/config.php](src/config.php)** - SMS provider credentials
- **Check logs**: 
  - `logs/sms.log` - Successful SMS records
  - `logs/sms_twilio_error.log` - SMS errors

---

## Support Information

### Africa's Talking
- **Dashboard**: https://account.africastalking.com/
- **Documentation**: https://africastalking.com/sms
- **Support**: support@africastalking.com

### Twilio
- **Console**: https://www.twilio.com/console
- **Documentation**: https://www.twilio.com/docs/sms

### Common Issues

| Issue | Solution |
|-------|----------|
| HTTP 401 | Invalid API key - get new credentials |
| HTTP 403 | API key blocked - check account status |
| Unverified numbers (Twilio) | Add to Verified Caller IDs in console |
| Sender ID not allowed | Register sender ID with provider |
| Rate limited | Check request limits in account |

---

## Database Impact

SMS failures are **logged but don't block payment**:
- Payment still completes ✓
- SMS notification fails ✗
- User can still access payment via email or link
- Admin can resend SMS from Payment Details page (when feature added)

---

## Next Steps

1. Choose your preferred SMS provider
2. Get valid credentials
3. Update [src/config.php](src/config.php)
4. Test with a payment
5. Verify SMS appears in logs/notifications table
