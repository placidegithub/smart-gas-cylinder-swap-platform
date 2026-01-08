<?php

namespace App;

class Config
{
    // Database settings
    public const DB_HOST = '127.0.0.1';
    public const DB_NAME = 'gas_swap_system';
    public const DB_USER = 'root';
    public const DB_PASS = '';
    public const DB_CHARSET = 'utf8mb4';

    // Base URL of the application (must match the URL path in the browser)
    // Example: '/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system'
    public const BASE_URL = '/your-project-path';

    // Security
    public const SESSION_USER_KEY = 'auth_user';

    // QR code settings
    public const QR_STORAGE_PATH = __DIR__ . '/../public/qr_codes';

    // Twilio SMS settings (fill these with your real Twilio credentials)
    // You get these from https://www.twilio.com/console
    public const TWILIO_SID = 'YOUR_TWILIO_SID_HERE';
    public const TWILIO_AUTH_TOKEN = 'YOUR_TWILIO_AUTH_TOKEN_HERE';
    public const TWILIO_FROM_NUMBER = 'YOUR_TWILIO_NUMBER_HERE';  // Format: '+1XXXXXXXXXX'
    
    // FOR SMS TO WORK (Essential for users without smartphones):
    // 1. Get your Twilio trial number from: https://www.twilio.com/console → Phone Numbers → Active numbers
    // 2. It will be US format like: +15017122661 (this is FREE)
    // 3. Paste it above (e.g., '+15017122661')
    // 4. Verify recipient numbers in: Twilio Console → Verified Caller IDs
    // 
    // NOTE: You CAN send to Rwandan numbers (+250...) even with a US FROM number
    // See SETUP_SMS_FOR_RWANDA.md for detailed instructions

    // Email settings (for sending voucher notifications via SMTP)
    public const SMTP_HOST = 'smtp.gmail.com';
    public const SMTP_PORT = 587;
    public const SMTP_USERNAME = 'your-email@gmail.com';
    public const SMTP_PASSWORD = 'your-app-password';
    public const SMTP_FROM_EMAIL = 'your-email@gmail.com';
    public const SMTP_FROM_NAME = 'Gas Cylinder Swap Platform';
    public const SMTP_ENCRYPTION = 'tls'; // 'tls' or 'ssl'
    
    // Email setup instructions:
    // 1. For Gmail: Use App Password (not regular password)
    //    - Go to: https://myaccount.google.com/apppasswords
    //    - Generate app password for "Mail"
    //    - Use that password above
    // 2. See EMAIL_SETUP_GUIDE.md for detailed instructions
}

