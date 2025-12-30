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
    // You told me your URL is:
    //   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/index.php
    // So we use the encoded path as BASE_URL:
    public const BASE_URL = '/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system';

    // Security
    public const SESSION_USER_KEY = 'auth_user';

    // QR code settings (for future implementation)
    public const QR_STORAGE_PATH = __DIR__ . '/../public/qr_codes';

    // Twilio SMS settings (fill these with your real Twilio credentials)
    // You get these from https://www.twilio.com/console
    public const TWILIO_SID = 'AC4dfe1aaef57660a6843e58ff2af15743';          // e.g. 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'
    public const TWILIO_AUTH_TOKEN = 'b4e547ba8d724ecca8131b8be9dbcd9d';   // e.g. 'your_auth_token'
    public const TWILIO_FROM_NUMBER = '';  // ⚠️ CRITICAL: Your Twilio trial number (format: '+1XXXXXXXXXX')
    // 
    // FOR SMS TO WORK (Essential for users without smartphones):
    // 1. Get your Twilio trial number from: https://www.twilio.com/console → Phone Numbers → Active numbers
    // 2. It will be US format like: +15017122661 (this is FREE)
    // 3. Paste it above (e.g., '+15017122661')
    // 4. Verify recipient numbers in: Twilio Console → Verified Caller IDs
    // 
    // NOTE: You CAN send to Rwandan numbers (+250...) even with a US FROM number
    // See SETUP_SMS_FOR_RWANDA.md for detailed instructions
    // 
    // HOW TO FIND YOUR TWILIO TRIAL NUMBER:
    // 1. Go to: https://www.twilio.com/console
    // 2. Click: Phone Numbers → Manage → Active numbers
    // 3. Copy your number (format: +1XXXXXXXXXX)
    // 4. Paste it above (e.g., '+15017122661')
    //
    // IMPORTANT NOTES:
    // - Twilio free trial provides a FREE phone number automatically
    // - The FROM number MUST be a Twilio number (usually +1XXXXXXXXXX format)
    // - You CAN send to verified Rwandan numbers (+250...) even with a US FROM number
    // - To verify recipient numbers: Twilio Console → Phone Numbers → Verified Caller IDs → Add a new Caller ID
    // - LEAVE EMPTY if you don't have a Twilio number yet (SMS will be logged but not sent)

    // Email settings (for sending voucher notifications via SMTP)
    public const EMAIL_FROM = 'noreply@gasswap.rw';
    public const EMAIL_FROM_NAME = 'Gas Cylinder Swap System';
    
    // SMTP Settings (Gmail example - you can use any SMTP server)
    public const SMTP_HOST = 'smtp.gmail.com';
    public const SMTP_PORT = 587;
    public const SMTP_USERNAME = 'hniyomwungeri582@gmail.com';  // Your Gmail address (e.g., 'yourname@gmail.com')
    public const SMTP_PASSWORD = 'zqwbubpspxbsluac';  // Your Gmail App Password (REMOVE SPACES!)
    public const SMTP_ENCRYPTION = 'tls';  // 'tls' or 'ssl'
    
    // Note: For Gmail, you need to:
    // 1. Enable 2-Factor Authentication
    // 2. Generate an "App Password" at: https://myaccount.google.com/apppasswords
    // 3. Use that App Password (not your regular Gmail password)
}


