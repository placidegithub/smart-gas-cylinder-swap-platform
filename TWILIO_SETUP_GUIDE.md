# Twilio Setup Guide - Using FREE Trial Number

## ✅ Good News: Twilio Trial Includes FREE Phone Number!

When you sign up for Twilio, they **automatically give you a FREE trial phone number**. You don't need to buy one!

## Step 1: Find Your FREE Trial Number

1. **Log in to Twilio Console**: https://www.twilio.com/console

2. **Look for your trial number**:
   - Go to **Phone Numbers** → **Manage** → **Active numbers**
   - OR check the **Dashboard** - it usually shows your trial number
   - OR go to **Phone Numbers** → **Get Started** - it will show your trial number

3. **Your trial number looks like**: `+15017122661` or `+1XXXXXXXXXX`

4. **Copy that number** - it's FREE and you can use it for testing!

## Step 2: Verify Your Rwandan Number (IMPORTANT!)

Twilio Trial accounts can **only send SMS to verified numbers**.

1. In Twilio Console, go to:
   - **Phone Numbers** → **Manage** → **Verified Caller IDs**
   - OR search for "Verified Caller IDs" in the console

2. Click **"Add a new Caller ID"** or **"Verify a number"**

3. Enter your Rwandan number: `+250786183686`

4. Choose verification method:
   - **SMS** (recommended) - Twilio will send you a code
   - **Call** - Twilio will call you with a code

5. Enter the verification code you receive

6. ✅ Once verified, Twilio can send SMS to `+250786183686`

## Step 3: Update Your Config

Open `src/config.php` and fill:

```php
public const TWILIO_SID = 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';  // From Dashboard
public const TWILIO_AUTH_TOKEN = 'your_auth_token_here';           // From Dashboard
public const TWILIO_FROM_NUMBER = '+15017122661';                  // Your FREE trial number
```

## Step 4: Test

1. Create a voucher with phone: `+250786183686`
2. You should receive SMS! 📱

## Troubleshooting

### "No phone numbers found"
- Check **Dashboard** - trial number might be there
- Go to **Phone Numbers** → **Get Started** - it will show/create your trial number

### "Permission denied" or "Region not enabled"
- Make sure you **verified** `+250786183686` in Verified Caller IDs
- Some trial numbers have country restrictions - if your trial number is US-based, you might need to verify the recipient number

### Still not working?
- Check `logs/sms_twilio_error.log` for exact error
- Make sure your Twilio account has trial credits remaining

## Alternative: Use Twilio Test Credentials

If you can't find your trial number, Twilio also provides **test credentials** that work without a real number (but only send to verified numbers):

- Test Account SID: `ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`
- Test Auth Token: `Testxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

But you still need a **From Number** - use your trial number!

---

**Remember**: Twilio trial is FREE and includes:
- ✅ Free phone number
- ✅ Free credits for testing
- ✅ Can send SMS to verified numbers

You don't need to buy anything! 🎉

