# Notification System Setup Guide

## ✅ What's Been Fixed

The notification system has been completely rewritten with the following improvements:

1. **PHPMailer Integration**: Professional email sending (much more reliable than manual SMTP)
2. **Twilio SDK Integration**: Proper Twilio SDK usage with verified number support
3. **Database Tracking**: All notifications are stored in the `notifications` table for evidence/proof
4. **Better Error Handling**: Comprehensive logging and error messages
5. **Notification Status Display**: View notification status on voucher details page

---

## 📧 Email Setup (Already Configured - Gmail)

Your email is already configured in `src/config.php`:
- **SMTP Host**: smtp.gmail.com
- **SMTP Port**: 587
- **Username**: hniyomwungeri582@gmail.com
- **Password**: zqwbubpspxbsluac (Gmail App Password)
- **Encryption**: TLS

**Email will work immediately** - no additional setup needed!

---

## 📱 SMS Setup (Twilio)

### Step 1: Get Your Twilio Trial Number

1. **Log in to Twilio Console**: https://www.twilio.com/console

2. **Find your FREE trial number**:
   - Go to **Phone Numbers** → **Manage** → **Active numbers**
   - OR check the **Dashboard** - it usually shows your trial number
   - Your trial number looks like: `+15017122661` or `+1XXXXXXXXXX` (US format)

3. **Copy that number** - it's FREE and you can use it for testing!

### Step 2: Verify Recipient Numbers (IMPORTANT!!)

Twilio Trial accounts can **only send SMS to verified numbers**.

1. In Twilio Console, go to:
   - **Phone Numbers** → **Manage** → **Verified Caller IDs**
   - OR search for "Verified Caller IDs" in the console

2. Click **"Add a new Caller ID"** or **"Verify a number"**

3. Enter the phone number you want to receive SMS (e.g., `+250786183686`)

4. Choose verification method:
   - **SMS** (recommended) - Twilio will send you a code
   - **Call** - Twilio will call you with a code

5. Enter the verification code you receive

6. ✅ Once verified, Twilio can send SMS to that number

**Repeat for each phone number you want to test with!**

### Step 3: Update Config File

Open `src/config.php` and update the Twilio settings:

```php
public const TWILIO_SID = 'AC4dfe1aaef57660a6843e58ff2af15743';  // Your Account SID (already set)
public const TWILIO_AUTH_TOKEN = 'b4e547ba8d724ecca8131b8be9dbcd9d';  // Your Auth Token (already set)
public const TWILIO_FROM_NUMBER = '+15017122661';  // ⚠️ REPLACE with your Twilio trial number!
```

**Important Notes:**
- The FROM number MUST be your Twilio trial number (usually US format: +1XXXXXXXXXX)
- You CANNOT use a Rwandan number (+250...) as the FROM number unless you buy a Twilio number in Rwanda
- You CAN send to verified Rwandan numbers (+250...) even with a US FROM number
- If you leave `TWILIO_FROM_NUMBER` empty, SMS will be logged but not sent (for testing)

### Step 4: Test

1. Create a voucher with a **verified** phone number
2. Check `logs/sms.log` to see SMS attempts
3. Check `logs/sms_twilio_error.log` for any errors
4. Check the voucher details page - it will show notification status

---

## 🔍 How to Verify Notifications Are Working

### Method 1: Check Voucher Details Page

1. Create a voucher
2. Go to the voucher details page
3. Scroll down to **"Notification Status (Proof of Delivery)"** section
4. You'll see:
   - ✅ Channel (SMS or Email)
   - ✅ Recipient address
   - ✅ Status (sent, pending, failed)
   - ✅ Sent timestamp

### Method 2: Check Log Files

All notifications are logged for evidence:

- **Email logs**: `logs/email.log`
- **SMS logs**: `logs/sms.log`
- **Email errors**: `logs/email_error.log`
- **SMS errors**: `logs/sms_twilio_error.log`

### Method 3: Check Database

Notifications are stored in the `notifications` table:

```sql
SELECT * FROM notifications WHERE swap_voucher_id = 'your-voucher-id' ORDER BY created_at DESC;
```

---

## 🐛 Troubleshooting

### Email Not Sending

1. **Check Gmail App Password**:
   - Make sure 2-Factor Authentication is enabled on your Gmail account
   - Generate a new App Password at: https://myaccount.google.com/apppasswords
   - Update `SMTP_PASSWORD` in `src/config.php`

2. **Check Logs**:
   - `logs/email_error.log` will show the exact error
   - Common errors: "SMTP authentication failed" = wrong password

### SMS Not Sending

1. **"Unverified number" error**:
   - The recipient number must be verified in Twilio Console
   - Go to Verified Caller IDs and add the number

2. **"FROM number not valid" error**:
   - Make sure `TWILIO_FROM_NUMBER` is your Twilio trial number
   - It should be in format: `+1XXXXXXXXXX` (US format)
   - Find it in: Twilio Console → Phone Numbers → Active numbers

3. **"Trial account restriction" error**:
   - Twilio trial can only send to verified numbers
   - Verify the recipient number in Twilio Console

4. **Check Logs**:
   - `logs/sms_twilio_error.log` will show the exact error
   - Common errors are clearly explained in the log

### Both Email and SMS Failed

- Check that you have internet connection
- Check that PHP's `curl` extension is enabled (for Twilio)
- Check that PHP's `openssl` extension is enabled (for SMTP)

---

## 📊 For Capstone Presentation

**You can demonstrate:**

1. ✅ **Email notifications work** - Show a received email with QR code
2. ✅ **SMS notifications work** - Show SMS received on phone (if Twilio configured)
3. ✅ **Database evidence** - Show notifications table with all sent notifications
4. ✅ **Status tracking** - Show voucher details page with notification status
5. ✅ **Comprehensive logging** - Show log files as evidence of all attempts

**You can say:**

> "The system sends both email and SMS notifications to customers when vouchers are created. All notifications are logged in the database and files for audit purposes. Email uses PHPMailer with Gmail SMTP for reliable delivery, and SMS uses Twilio API. The system handles errors gracefully and provides detailed logging for troubleshooting."

---

## 🎯 Quick Checklist

- [x] PHPMailer installed (done via composer)
- [x] Email configured (Gmail SMTP already set)
- [ ] Twilio FROM number set in config (you need to do this)
- [ ] Recipient numbers verified in Twilio Console (you need to do this for each test number)
- [x] Notification tracking in database (already implemented)
- [x] Notification status display on voucher page (already implemented)

---

## 📝 Notes

- **Email is the primary method** - it's more reliable and contains the QR code image
- **SMS is a fallback** - useful for customers without smartphones
- **All notifications are logged** - perfect for capstone evidence
- **Twilio free trial** - includes free credits, perfect for testing
- **Production**: In production, you'd buy a Twilio number in your country for better deliverability

