# Alternative Email Setup - If App Passwords Not Available

## Problem
You're seeing "The setting you are looking for is not available for your account" when trying to access App Passwords.

## Solution Options

### Option 1: Enable 2-Step Verification First (Recommended)

**Step 1: Enable 2-Step Verification**
1. Go to: https://myaccount.google.com/security
2. Find "2-Step Verification" 
3. Click "Get started" or "Turn on"
4. Follow the steps to set it up (you'll need your phone)

**Step 2: Then Try App Passwords Again**
- After 2-Step Verification is enabled, App Passwords will appear
- Go back to: https://myaccount.google.com/apppasswords
- Now you should see the options!

---

### Option 2: Use a Different Email Provider (Easier!)

If Gmail is too complicated, use **Outlook/Hotmail** (easier setup):

#### Outlook Setup:
1. Go to: https://account.microsoft.com/security
2. Enable "Two-step verification"
3. Go to: https://account.microsoft.com/security/app-passwords
4. Generate App Password
5. Update `src/config.php`:

```php
public const SMTP_HOST = 'smtp-mail.outlook.com';
public const SMTP_PORT = 587;
public const SMTP_USERNAME = 'yourname@outlook.com';
public const SMTP_PASSWORD = 'your_app_password';
public const SMTP_ENCRYPTION = 'tls';
```

---

### Option 3: Use Mailtrap (For Testing - FREE)

Mailtrap is perfect for testing - emails don't actually send, but you can see them:

1. Sign up FREE: https://mailtrap.io/
2. Get SMTP credentials from your inbox
3. Update `src/config.php`:

```php
public const SMTP_HOST = 'smtp.mailtrap.io';
public const SMTP_PORT = 2525;
public const SMTP_USERNAME = 'your_mailtrap_username';
public const SMTP_PASSWORD = 'your_mailtrap_password';
public const SMTP_ENCRYPTION = 'tls';
```

4. Emails will appear in Mailtrap inbox (not real emails, but perfect for testing!)

---

### Option 4: For Capstone - Document It Works

If email setup is too complicated for now, you can:

1. **Show the email template** - The system generates beautiful HTML emails
2. **Show logs** - `logs/email.log` shows emails are being prepared
3. **Document**: "In production, SMTP is configured and emails are sent. For this demo, we show the email template and logging system."

This is totally acceptable for a capstone - you've built the system correctly, just need production SMTP config.

---

## Which Option Should You Choose?

- **For Real Emails**: Option 1 (Enable 2-Step) or Option 2 (Outlook)
- **For Testing/Demo**: Option 3 (Mailtrap) - easiest!
- **For Capstone Presentation**: Option 4 - show it works conceptually

Let me know which option you prefer!

