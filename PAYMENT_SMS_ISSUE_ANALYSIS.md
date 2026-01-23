# Payment SMS Notification Issue - Analysis & Solution

## Issue Summary
✅ **Payment Processing**: Working correctly - payment initiated successfully  
❌ **SMS Notification**: Failing - SMS could not be sent to customer  
📍 **Location**: Payment creation flow (PaymentController → PaymentService → NotificationService)

---

## Root Cause

**Africa's Talking API Authentication Failed (HTTP 401)**

The SMS provider is configured to use Africa's Talking with an **invalid or expired API key**:
- Current provider: `SMS_PROVIDER = 'africastalking'`
- Current API key: Begins with `atsk_31842...` (from config.php)
- Status: ❌ Authentication failed (HTTP 401 - "The supplied authentication is invalid")

### Evidence from Logs

From `logs/sms_twilio_error.log` (recent entries):
```
[2026-01-23 08:07:09] Failed to send SMS to +250786183686: Africa's Talking HTTP 401: The supplied authentication is invalid
[2026-01-23 08:07:54] Failed to send SMS to +250786183686: Africa's Talking HTTP 401: The supplied authentication is invalid
[2026-01-23 08:49:05] Failed to send SMS to +250786183686: Africa's Talking HTTP 401: The supplied authentication is invalid
...
[2026-01-23 11:00:27] Failed to send SMS to +250786183686: Africa's Talking HTTP 401: The supplied authentication is invalid
```

---

## How SMS Notification Works in Payment Flow

### Payment Processing Flow
```
1. PaymentController::create()
   ↓
2. PaymentService::initiatePayment()  ← Creates payment record, generates URL
   ↓
3. PaymentService::sendPaymentSMS()  ← Calls NotificationService
   ↓
4. NotificationService::sendPaymentNotification()
   ↓
5. NotificationService::sendSMS()  ← Routes to provider (Africa's Talking)
   ↓
6. NotificationService::sendSMSViaAfricasTalking()  ← HTTP 401 FAILURE HERE
```

### What Actually Happens Now
- ✅ Payment created in database
- ✅ Payment URL generated and stored
- ✅ SMS sending attempt made
- ❌ Authentication fails at Africa's Talking gateway
- ⚠️ User sees message: "Payment initiated successfully, but SMS could not be sent"
- 📝 Error logged to `logs/sms_twilio_error.log`
- 📊 Notification status stored as "failed" in `notifications` table

---

## Solution Options

### Option 1: Fix Africa's Talking (Recommended - Keep Current Provider)

1. **Get New API Credentials**:
   - Go to: https://account.africastalking.com/
   - Log in to your account
   - Navigate to: **Settings → API Keys**
   - Click **Generate** to create a new API key
   - Copy the entire key (format: `atsk_xxxxxx...`)

2. **Update [src/config.php](src/config.php)**:
   ```php
   // Line ~85
   public const AFRICASTALKING_USERNAME = 'your_actual_username';  // Change from 'Sandbox' if needed
   public const AFRICASTALKING_API_KEY = 'atsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';  // Paste new key
   public const AFRICASTALKING_FROM = 'GASSWAP';  // Optional: Your registered sender ID
   ```

3. **Verify Credentials Work**:
   - Go to: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/diagnostics_sms_payment.php`
   - Check configuration status
   - Create a test payment and verify SMS sends

4. **Production Notes**:
   - Africa's Talking is excellent for Rwanda
   - Supports direct Rwandan numbers
   - No need for unverified number lists like Twilio

---

### Option 2: Switch to Twilio

**Pros**:
- More stable for testing
- Good trial account with free credits
- US-based number available immediately

**Cons**:
- Trial accounts require number verification
- Each customer number must be added to Verified Caller IDs

**Steps**:
1. Update [src/config.php](src/config.php):
   ```php
   public const SMS_PROVIDER = 'twilio';
   ```

2. Keep existing Twilio credentials in config (already set)

3. Add customer numbers to Twilio Console → Phone Numbers → Verified Caller IDs

---

### Option 3: Use Rwanda SMS Gateway

If you have credentials from MTN, Airtel, or another local provider:

1. Update [src/config.php](src/config.php):
   ```php
   public const SMS_PROVIDER = 'rwanda_gateway';
   public const RWANDA_SMS_API_URL = 'https://your-gateway.rw/api/send';
   public const RWANDA_SMS_API_KEY = 'your_key';
   ```

---

## Configuration Files

### Files Modified/Created
- **[SMS_PAYMENT_TROUBLESHOOTING.md](SMS_PAYMENT_TROUBLESHOOTING.md)** - User-friendly troubleshooting guide
- **[public/diagnostics_sms_payment.php](public/diagnostics_sms_payment.php)** - Diagnostic dashboard
- **[src/config.php](src/config.php)** - Configuration (needs update with valid credentials)

### Key Code Files
- **[src/Controllers/PaymentController.php](src/Controllers/PaymentController.php)** - Lines 118-130: Calls SMS sending
- **[src/Services/PaymentService.php](src/Services/PaymentService.php)** - Lines 120-128: SMS initiation
- **[src/Services/NotificationService.php](src/Services/NotificationService.php)** - Lines 330-420: Africa's Talking implementation

---

## Database & Logging

### Notification Records
All SMS attempts are logged in `notifications` table:
```sql
SELECT * FROM notifications 
WHERE channel = 'sms' 
ORDER BY created_at DESC;
```

Recent test shows:
- Status: "failed"
- Provider Response: "Africa's Talking HTTP 401: The supplied authentication is invalid"

### Log Files
- **`logs/sms_twilio_error.log`** - SMS errors (currently filled with Africa's Talking auth failures)
- **`logs/sms.log`** - Successful SMS records (empty until auth fixed)

---

## Testing Your Fix

### Step 1: Update Credentials
```php
// In src/config.php, around line 85:
public const AFRICASTALKING_API_KEY = 'atsk_[YOUR_NEW_KEY_HERE]';
```

### Step 2: Clear Old Errors (Optional)
```bash
# Clear error log
echo "" > logs/sms_twilio_error.log
```

### Step 3: Test Payment
1. Go to: Payments → Create Payment
2. Select a voucher
3. Enter phone: +250788556789 (or your test number)
4. Submit form

### Step 4: Verify
1. Check: `public/diagnostics_sms_payment.php`
2. Look for: "Last SMS Activity" showing "SENT" status
3. Check: `notifications` table - status should be "sent"
4. Verify: Customer receives SMS

---

## Impact Assessment

### Current Impact
- ✅ No: Payment functionality blocked
- ❌ Yes: SMS notification not sent
- ⚠️ Yes: Customer doesn't receive payment link via SMS
- ✅ No: Payment can still be accessed via email or direct link

### After Fix
- ✅ SMS notifications will be sent reliably
- ✅ Customers receive payment link immediately
- ✅ Payment completion tracked correctly

---

## Common Issues & Fixes

| Issue | Solution |
|-------|----------|
| HTTP 401 on Africa's Talking | Generate new API key from dashboard |
| HTTP 403 on Africa's Talking | Account may be suspended - check account status |
| Sandbox vs Live credentials | Ensure using LIVE credentials, not Sandbox |
| No SMS received | Check customer number format (+250...) |
| SMS marked as failed but received | Check provider_response in notifications table |

---

## Next Steps

1. **Immediately**: Get valid Africa's Talking API credentials
2. **Update**: [src/config.php](src/config.php) with new API key
3. **Test**: Run a test payment from `public/diagnostics_sms_payment.php`
4. **Monitor**: Check `logs/sms.log` for successful sends
5. **Deploy**: Push changes to production when verified

---

## Support Resources

- **Africa's Talking**: https://africastalking.com/help
- **HdevPayment**: https://payment.hdevtech.cloud
- **Twilio (Alternative)**: https://www.twilio.com/console

---

**Generated**: 2026-01-23  
**Issue**: SMS Payment Notification Failure  
**Provider**: Africa's Talking (HTTP 401 Auth)  
**Status**: Ready for Fix
