# 🚨 URGENT: Fix Notification Issues (CORE FEATURE)

## Critical Issue
Email and SMS notifications are NOT being received after voucher redemption. This is a **CORE FEATURE** of the system.

## Root Cause Analysis

Based on error logs, notifications ARE being attempted, but they're **FAILING** due to:

### 1. Email Issues ❌
- **Error**: SMTP authentication failed
- **Cause**: Gmail App Password is incorrect or expired
- **Current Config**: 
  - Username: `hniyomwungeri582@gmail.com`
  - Password: `tpejrojipteggppp` (may be wrong/expired)

### 2. SMS Issues ❌  
- **Error**: Twilio Error [HTTP 401] Unable to create record: Authenticate
- **Cause**: Twilio credentials (SID or Auth Token) are incorrect
- **Current Config**:
  - SID: `AC4dfe1aaef57660a6843e58ff2af15743`
  - Auth Token: `b4e547ba8d724ecca8131b8be9dbcd9d`
  - From Number: `+14198542813`

## IMMEDIATE FIX STEPS

### Step 1: Fix Email (Priority 1 - Most Users Have Email)

1. **Go to**: https://myaccount.google.com/apppasswords
   
2. **Generate NEW App Password**:
   - Make sure 2-Step Verification is enabled: https://myaccount.google.com/security
   - Click "Select app" → Choose "Mail"
   - Click "Select device" → Choose "Other" → Type "Gas Swap System"
   - Click "Generate"
   - **Copy the 16-character password** (no spaces, all lowercase)

3. **Update `src/config.php`**:
   ```php
   public const SMTP_PASSWORD = 'your-new-16-char-password-here';  // NO SPACES!
   ```

4. **Test Email**:
   - Open: `test_send_notification.php` in browser
   - Enter your email address
   - Click "Test Email"
   - Check your inbox (and spam folder)

### Step 2: Fix SMS (Priority 2 - For Users Without Email)

1. **Go to**: https://www.twilio.com/console

2. **Verify Your Credentials**:
   - Look at your dashboard
   - Copy your **Account SID** (should start with "AC")
   - Copy your **Auth Token** (click "show" to reveal it)

3. **Verify Your Phone Number**:
   - Go to: https://www.twilio.com/console/phone-numbers
   - Check if `+14198542813` is your active number
   - If not, copy your actual Twilio number

4. **Update `src/config.php`** if needed:
   ```php
   public const TWILIO_SID = 'your-actual-account-sid';
   public const TWILIO_AUTH_TOKEN = 'your-actual-auth-token';
   public const TWILIO_FROM_NUMBER = 'your-actual-twilio-number';  // Format: +1XXXXXXXXXX
   ```

5. **Verify Recipient Numbers** (Free Trial Only):
   - Go to: https://www.twilio.com/console/phone-numbers/verified
   - Add phone numbers you want to send SMS to (Rwanda format: +250XXXXXXXXX)
   - Free trial can only send to verified numbers

6. **Test SMS**:
   - Open: `test_send_notification.php` in browser
   - Enter a verified phone number
   - Click "Test SMS"
   - Check your phone

## Verify Fix

After fixing credentials:

1. **Test Notifications**:
   ```
   http://localhost/your-project-path/test_send_notification.php
   ```

2. **Check Configuration**:
   ```
   http://localhost/your-project-path/check_notifications.php
   ```

3. **Test Full Flow**:
   - Create a new voucher
   - Redeem the voucher
   - Check voucher details page - should show notification status
   - Check your email/phone

4. **Check Notification Status**:
   ```
   http://localhost/your-project-path/check_notification_status.php
   ```

## Diagnostic Tools Created

I've created these tools to help you:

1. **`check_notifications.php`** - Checks your configuration
2. **`test_send_notification.php`** - Tests actual email/SMS sending
3. **`check_notification_status.php`** - Shows which notifications were attempted and their status
4. **`test_redemption_notification.php`** - Tests redemption notification for a specific voucher

## Why This Happens

### Email Authentication Failure
- Gmail App Passwords expire or get revoked
- Password might have spaces (must be removed)
- 2-Step Verification might be disabled
- Account security settings changed

### SMS Authentication Failure (401)
- Twilio Auth Token might have been regenerated
- Account might have been suspended
- Credentials might be copied incorrectly (extra spaces)
- Account SID might be wrong

## Quick Test

**Run this NOW to test your current setup**:

1. Open in browser: `test_send_notification.php`
2. Enter your email: `hniyomwungeri582@gmail.com`
3. Click "Test Email"
4. Check logs to see exact error

## Success Indicators

After fixing, you should see:

✅ Email test shows "Email sent successfully"  
✅ SMS test shows "SMS sent successfully"  
✅ Voucher redemption sends email/SMS  
✅ Voucher details page shows "sent" status  
✅ No errors in `logs/email_error.log`  
✅ No errors in `logs/sms_twilio_error.log`  

## If Still Not Working

1. **Check the exact error** in logs:
   ```
   logs/email_error.log
   logs/sms_twilio_error.log
   ```

2. **Check notification database**:
   ```sql
   SELECT * FROM notifications 
   ORDER BY created_at DESC 
   LIMIT 10;
   ```

3. **Verify customer has contact info**:
   ```sql
   SELECT u.id, u.full_name, u.phone, u.email 
   FROM users u
   JOIN swap_vouchers sv ON sv.user_id = u.id
   WHERE sv.status = 'used'
   ORDER BY sv.redeemed_at DESC
   LIMIT 5;
   ```

## Critical Notes

⚠️ **This is a CORE FEATURE** - notifications must work!  
⚠️ **Always test** after changing credentials  
⚠️ **Check spam folder** for emails  
⚠️ **Verify phone numbers** for SMS (free trial limitation)  
⚠️ **Check voucher details page** to see notification status  

## Next Steps After Fix

1. Fix Gmail App Password
2. Fix Twilio credentials
3. Test with `test_send_notification.php`
4. Create and redeem a test voucher
5. Verify notifications are received
6. Check notification status page

---

**The system IS attempting to send notifications, but credentials are wrong. Fix the credentials above and notifications will work!**

