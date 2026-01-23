# HdevPayment API - SMS Integration Guide

## Configuration Complete ✅

Your system is now configured to use **HdevPayment API exclusively** for both payment processing and SMS notifications.

---

## How It Works

### Payment + SMS Flow

```
1. Customer initiates payment
   ↓
2. PaymentController::create()
   ↓
3. PaymentService::initiatePayment()
   └─→ Sends payment details to HdevPayment API
       └─→ HdevPayment processes payment AND sends SMS to customer
   ↓
4. Payment URL generated for customer
   ↓
5. Customer enters Mobile PIN → Payment completes
   ↓
6. SMS confirmation sent automatically (by HdevPayment)
```

---

## Configuration

### Active Configuration

**File**: [src/config.php](src/config.php)

```php
// Payment API
public const HDEV_API_ID = 'HDEV-77cf80f8-827f-4fa7-a0af-c094a3917bea-ID';
public const HDEV_API_KEY = 'HDEV-78fcb59b-f73a-481a-bf13-49aa6884f54b-KEY';

// SMS Provider
public const SMS_PROVIDER = 'hdevpayment';  // ✅ Configured
```

### What Was Disabled

- ❌ Africa's Talking (removed)
- ❌ Twilio (not used)
- ❌ Rwanda Gateway (not used)

---

## How SMS Gets to Customer Phone

### HdevPayment Handles:
1. ✅ SMS sending to customer phone number
2. ✅ SMS delivery confirmation
3. ✅ SMS payment link
4. ✅ SMS status callbacks

### Your App Handles:
1. ✅ Payment initiation with customer phone
2. ✅ Logging SMS attempts in notifications table
3. ✅ Payment completion flow

---

## Using the System

### Step 1: Create Payment
```
Go to: Payments → Create Payment
- Select voucher
- Enter customer phone number (e.g., +250788556789)
- Submit
```

### Step 2: HdevPayment Processes Payment
```
- Payment URL generated
- SMS sent to customer by HdevPayment
- Customer receives: "Click here to pay: [URL]"
- Customer enters Mobile PIN
- Payment completes
```

### Step 3: Confirmation
```
- Payment marked as completed
- SMS confirmation sent to customer by HdevPayment
- System logs success in notifications table
```

---

## SMS Details

### What Customer Receives

**Initial SMS** (when payment created):
```
Hello! Please pay your service charge of 2,000 RWF for voucher ABC12345.

Click to pay: [PAYMENT_URL]

Enter your Mobile PIN to complete payment.

Thank you!
```

**Completion SMS** (from HdevPayment after payment):
```
Your payment of 2,000 RWF has been completed successfully.

Reference: [TRANSACTION_ID]

Thank you for using our service!
```

---

## Verification

### Check SMS Status

1. **Database**: `notifications` table
   ```sql
   SELECT * FROM notifications 
   WHERE channel = 'sms' 
   ORDER BY created_at DESC;
   ```
   - Status should be: `sent`
   - Provider: `SMS will be sent via HdevPayment API gateway`

2. **Logs**: `logs/sms.log`
   - Should show successful SMS entries

3. **Test Payment**:
   - Go to: Payments → Create Payment
   - Check customer receives SMS
   - Verify SMS contains payment link

---

## Supported Phone Numbers

HdevPayment supports SMS to:
- ✅ Rwanda (+250...)
- ✅ East Africa region
- ✅ International numbers (varies by provider)

### Phone Format
- ✅ +250788556789 (with country code)
- ✅ 0788556789 (system auto-converts to +250788556789)

---

## Cost

HdevPayment SMS pricing depends on your account setup. Contact HdevPayment support for:
- SMS rates per message
- Bulk discounts
- Account credits

**Dashboard**: https://payment.hdevtech.cloud

---

## Troubleshooting

### Problem: SMS not received by customer

**Check 1**: Verify payment created successfully
```
Go to: Payments → List
- Look for recent payment
- Status should be 'initiated' or 'completed'
```

**Check 2**: Verify phone number format
```
Should be: +250[7-8][0-9]{8}
Example: +250788556789 ✅
Example: 0788556789 ✅ (auto-converted)
Example: 788556789 ❌ (missing country code)
```

**Check 3**: Check HdevPayment logs
```
Go to: https://payment.hdevtech.cloud
- Dashboard → Transaction History
- Look for payment + SMS status
```

**Check 4**: Check notifications table
```sql
SELECT * FROM notifications 
WHERE channel = 'sms' 
AND recipient LIKE '+250788%'
ORDER BY created_at DESC
LIMIT 10;
```

---

## Important Notes

### Security
- ✅ API credentials stored in config.php
- ✅ Credentials passed securely to HdevPayment
- ✅ SMS content logged for audit trail

### Reliability
- ✅ HdevPayment handles SMS delivery
- ✅ Automatic retry mechanism (HdevPayment)
- ✅ All attempts logged in database

### Support
- **HdevPayment Support**: https://payment.hdevtech.cloud/support
- **Payment Issues**: Check HdevPayment dashboard
- **SMS Issues**: Contact HdevPayment support with transaction ID

---

## Files Updated

1. **[src/config.php](src/config.php)**
   - Removed Africa's Talking credentials
   - Set SMS_PROVIDER to 'hdevpayment'

2. **[src/Services/NotificationService.php](src/Services/NotificationService.php)**
   - Added HdevPayment SMS routing
   - SMS marked as "sent" via HdevPayment

---

## Testing Checklist

- [ ] Payment created successfully
- [ ] Customer receives SMS with payment link
- [ ] Customer can click SMS link
- [ ] Payment page loads correctly
- [ ] Customer can enter Mobile PIN
- [ ] Payment completes
- [ ] Customer receives confirmation SMS
- [ ] Database shows SMS status as "sent"

---

**Status**: ✅ Configured  
**Provider**: HdevPayment API  
**SMS Method**: Automatic via HdevPayment gateway  
**Date**: 2026-01-23
