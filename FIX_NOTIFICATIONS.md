# Fix Notification Issues (SMS/Email Not Working)

## Problem
After redeeming a voucher, you're not receiving SMS or email notifications.

## Root Cause
Based on the error logs:
1. **Email**: SMTP authentication is failing
2. **SMS**: Twilio authentication is failing (401 error)

## Solution

### Step 1: Fix Email Configuration

Your current email config in `src/config.php`:
```php
public const SMTP_USERNAME = 'hniyomwungeri582@gmail.com';
public const SMTP_PASSWORD = 'zqwbubpspxbsluac';
```

**The problem**: Gmail is rejecting the authentication. This could be because:
- App Password is incorrect
- App Password was revoked
- 2-Step Verification is disabled
- Gmail security settings changed

**Fix**:

1. **Go to**: https://myaccount.google.com/apppasswords

2. **Generate a NEW App Password**:
   - Select "Mail" as the app
   - Select "Other" as the device (or your device name)
   - Click "Generate"
   - Copy the 16-character password (no spaces)

3. **Update `src/config.php`**:
   ```php
   public const SMTP_PASSWORD = 'your-new-16-char-password';  // NO SPACES!
   ```

4. **Verify Gmail Settings**:
   - Make sure 2-Step Verification is enabled: https://myaccount.google.com/security
   - Make sure "Less secure app access" is NOT needed (App Password is better)

### Step 2: Fix SMS Configuration (Twilio)

Your current Twilio config shows 401 errors, meaning authentication failed.

**Check your Twilio credentials**:

1. **Go to**: https://www.twilio.com/console

2. **Verify your Account SID and Auth Token**:
   - Look at the dashboard - your SID should start with "AC"
   - Copy the Auth Token (click to reveal)

3. **Update `src/config.php`** if needed:
   ```php
   public const TWILIO_SID = 'AC4dfe1aaef57660a6843e58ff2af15743';  // Should start with AC
   public const TWILIO_AUTH_TOKEN = 'your-correct-auth-token';  // Get from Twilio Console
   public const TWILIO_FROM_NUMBER = '+14198542813';  // Your Twilio phone number
   ```

4. **Verify your Twilio Phone Number**:
   - Go to: https://www.twilio.com/console/phone-numbers
   - Make sure you have an active phone number
   - Copy the number (format: +1XXXXXXXXXX)
   - Update `TWILIO_FROM_NUMBER` if needed

5. **Verify Recipient Numbers** (for free trial):
   - Go to: https://www.twilio.com/console/phone-numbers/verified
   - Add the phone numbers you want to send SMS to
   - Free trial can only send to verified numbers

### Step 3: Test Your Configuration

Run the diagnostic tool:

```bash
# In browser:
http://localhost/your-project-path/check_notifications.php

# Or via command line:
php check_notifications.php
```

This will show you:
- ✅ What's configured correctly
- ❌ What needs fixing
- Recent error logs

### Step 4: Test Notification Sending

After fixing config, test with a specific voucher:

```bash
# Get a voucher ID from your database or from a recent voucher
php test_redemption_notification.php <voucher-id>

# Or in browser:
http://localhost/your-project-path/test_redemption_notification.php?voucher_id=your-voucher-id
```

### Step 5: Check Voucher Details

After redeeming a voucher:
1. Go to the voucher details page
2. Scroll down to "Notification Status" section
3. You'll see:
   - ✅ Which notifications were sent successfully
   - ❌ Which notifications failed and why

## Common Issues and Solutions

### Issue 1: "SMTP authentication failed"
- **Solution**: Regenerate Gmail App Password
- **Check**: Make sure password has no spaces
- **Verify**: 2-Step Verification is enabled

### Issue 2: "Twilio Error: [HTTP 401] Unable to create record"
- **Solution**: Verify your Twilio Account SID and Auth Token
- **Check**: Make sure credentials are copied correctly (no extra spaces)
- **Note**: Free trial can only send to verified phone numbers

### Issue 3: "Customer has no email/phone"
- **Solution**: When creating voucher, make sure to enter customer email
- **Check**: View voucher details to see customer information
- **Fix**: Update customer record in database if needed

### Issue 4: "Could not connect to SMTP host"
- **Solution**: Check your internet connection
- **Check**: Make sure Gmail SMTP servers are accessible
- **Try**: Using a different SMTP server (Outlook, etc.)

## Quick Test Checklist

- [ ] Gmail App Password is generated and updated in config
- [ ] Twilio credentials are correct (SID and Auth Token)
- [ ] Twilio phone number is correct
- [ ] Recipient phone numbers are verified (for free trial)
- [ ] Customer has email or phone when voucher is created
- [ ] Test notification script runs without errors
- [ ] Check voucher details page shows notification attempts

## After Fixing

1. Try redeeming a voucher again
2. Check the voucher details page for notification status
3. Check your email inbox (and spam folder)
4. Check your phone for SMS
5. Check error logs if still failing:
   - `logs/email_error.log`
   - `logs/sms_twilio_error.log`

## Still Not Working?

1. **Check the logs**:
   ```bash
   # Windows PowerShell:
   Get-Content logs\email_error.log -Tail 10
   Get-Content logs\sms_twilio_error.log -Tail 10
   ```

2. **Run diagnostic**:
   - Open `check_notifications.php` in browser

3. **Test manually**:
   - Run `test_redemption_notification.php` with a voucher ID

4. **Check database**:
   - Verify customer has email/phone in `users` table
   - Check `notifications` table to see what was attempted

## Need More Help?

The notification system logs everything to the database. Check the `notifications` table:

```sql
SELECT * FROM notifications 
WHERE swap_voucher_id = 'your-voucher-id' 
ORDER BY created_at DESC;
```

This shows:
- Which notifications were attempted
- What the status is (sent, failed, pending)
- Error messages if failed

