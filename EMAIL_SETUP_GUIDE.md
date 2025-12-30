# Email Setup Guide - Gmail SMTP Configuration

## Problem
XAMPP's default `mail()` function doesn't work because there's no local mailserver. We need to use **SMTP** (like Gmail) to send emails.

## Solution: Configure Gmail SMTP

### Step 1: Get Gmail App Password

1. **Go to your Google Account**: https://myaccount.google.com/
2. **Enable 2-Factor Authentication** (if not already enabled):
   - Security → 2-Step Verification → Turn on
3. **Generate App Password**:
   - Security → App passwords
   - Select "Mail" and "Other (Custom name)"
   - Enter name: "Gas Swap System"
   - Click "Generate"
   - **Copy the 16-character password** (e.g., `abcd efgh ijkl mnop`)

### Step 2: Update Config File

Open `src/config.php` and fill in:

```php
public const SMTP_USERNAME = 'yourname@gmail.com';  // Your Gmail address
public const SMTP_PASSWORD = 'abcd efgh ijkl mnop';  // Your App Password (16 chars, no spaces)
```

**Important**: 
- Use your **Gmail address** (the one you want to send FROM)
- Use the **App Password** (not your regular Gmail password!)
- Remove spaces from App Password if it has them

### Step 3: Test

1. Create a voucher with your email address
2. Check your inbox (and spam folder)
3. You should receive a beautiful HTML email with QR code!

## Alternative: Use Other Email Providers

### Outlook/Hotmail:
```php
public const SMTP_HOST = 'smtp-mail.outlook.com';
public const SMTP_PORT = 587;
public const SMTP_USERNAME = 'yourname@outlook.com';
public const SMTP_PASSWORD = 'your_password';
public const SMTP_ENCRYPTION = 'tls';
```

### Yahoo:
```php
public const SMTP_HOST = 'smtp.mail.yahoo.com';
public const SMTP_PORT = 587;
public const SMTP_USERNAME = 'yourname@yahoo.com';
public const SMTP_PASSWORD = 'your_app_password';
public const SMTP_ENCRYPTION = 'tls';
```

## Troubleshooting

### "SMTP authentication failed"
- Check your Gmail App Password is correct
- Make sure 2-Factor Authentication is enabled
- Try generating a new App Password

### "Failed to connect to SMTP server"
- Check your internet connection
- Verify SMTP_HOST and SMTP_PORT are correct
- Check if your firewall is blocking port 587

### Email goes to spam
- This is normal for automated emails
- Tell customers to check spam folder
- In production, set up SPF/DKIM records

## For Capstone Presentation

**You can say:**

> "The system sends email notifications via SMTP (Gmail) to customers' smartphones. This is more reliable than SMS and provides a better user experience with HTML emails containing QR codes that customers can show at destination branches."

This shows:
- ✅ Real email integration (not just mock)
- ✅ Professional approach (SMTP instead of basic mail())
- ✅ Better UX for smartphone users

