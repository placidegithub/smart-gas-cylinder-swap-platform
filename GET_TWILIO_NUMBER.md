# How to Get Your Twilio Trial Number

## ⚠️ Important Note
Your current number `+250728870138` is a **Rwandan number**, but Twilio trial numbers are usually in **US format** (`+1XXXXXXXXXX`). You need to find your actual Twilio number from the Twilio Console.

## Step-by-Step Guide

### Step 1: Log into Twilio Console
1. Go to: https://www.twilio.com/console
2. Log in with your Twilio account credentials

### Step 2: Find Your Trial Number
You have several ways to find it:

**Method A: From Dashboard (Easiest)**
1. On the dashboard, look for "Phone Numbers" section
2. You should see your trial number displayed there (format: `+1XXXXXXXXXX`)

**Method B: From Phone Numbers Page**
1. Click on **"Phone Numbers"** in the left sidebar
2. Click **"Manage"** → **"Active numbers"**
3. You should see your trial number listed (format: `+1XXXXXXXXXX`)
4. If you don't see any numbers, click **"Get Started"** - Twilio will show/create your trial number

**Method C: From Phone Numbers → Get Started**
1. Click **"Phone Numbers"** → **"Get Started"**
2. Twilio will display your trial number or help you get one

### Step 3: Copy Your Number
- Your number will look like: `+15017122661` or `+15551234567`
- It will start with `+1` (US format)
- Copy the entire number including the `+` sign

### Step 4: Update Config File
1. Open `src/config.php`
2. Find line 30: `public const TWILIO_FROM_NUMBER = '+250728870138';`
3. Replace it with: `public const TWILIO_FROM_NUMBER = '+1XXXXXXXXXX';` (use your actual number)

### Step 5: Verify Recipient Numbers
For Twilio trial, you can only send SMS to **verified numbers**:

1. In Twilio Console, go to: **Phone Numbers** → **Verified Caller IDs**
2. Click **"Add a new Caller ID"**
3. Enter the phone number you want to receive SMS (e.g., `+250728870138`)
4. Choose verification method (SMS or Call)
5. Enter the verification code you receive
6. ✅ Number is now verified - you can send SMS to it!

## What If I Don't Have a Twilio Number?

**Option 1: Use Email Only (Recommended for Capstone)**
- Email notifications work perfectly
- Just leave `TWILIO_FROM_NUMBER` empty or remove it
- You can still demonstrate the system with email

**Option 2: Get a Twilio Trial Number**
- Sign up for Twilio (free trial)
- Get your free trial number
- Verify recipient numbers
- Then SMS will work

## Testing

After updating the config:
1. Create a voucher with a **verified** phone number
2. Check `logs/sms.log` - should show SMS attempt
3. Check `logs/sms_twilio_error.log` - will show any errors
4. If successful, you'll receive SMS on the verified number
5. Check voucher details page - notification status will show "sent" or "failed"

## Common Errors

**Error: "The number provided is not a valid Twilio phone number"**
- ❌ You're using a non-Twilio number (like `+250728870138`)
- ✅ Solution: Use your Twilio trial number (format: `+1XXXXXXXXXX`)

**Error: "Unable to create record: The number +250... is unverified"**
- ❌ Recipient number not verified in Twilio
- ✅ Solution: Verify the number in Twilio Console → Verified Caller IDs

**Error: "Trial accounts cannot send messages to unverified numbers"**
- ❌ Twilio trial restriction
- ✅ Solution: Verify the recipient number first

---

## Quick Checklist

- [ ] Logged into Twilio Console
- [ ] Found trial number (format: +1XXXXXXXXXX)
- [ ] Updated `TWILIO_FROM_NUMBER` in `src/config.php`
- [ ] Verified recipient phone numbers in Twilio Console
- [ ] Tested by creating a voucher

---

**Remember**: The system works perfectly with email only! SMS is optional for your capstone project. Email notifications with QR codes are the primary method and work immediately.

