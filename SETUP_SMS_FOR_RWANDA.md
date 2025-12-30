# SMS Setup for Rwanda - Critical for Users Without Smartphones

## 🎯 Why SMS is Essential

You're absolutely right - **SMS is critical** for your gas cylinder swap system because:
- Many users don't have smartphones
- Many users don't have email addresses
- Basic phones can receive SMS (which is proof/evidence)
- SMS is the most accessible notification method in Rwanda

## ✅ Current Problem

Your current setup uses `+250728870138` which is your **personal Rwandan number**, but Twilio needs a **Twilio-owned number** to send SMS from.

**The Solution**: Get your **Twilio trial number** (usually US format: `+1XXXXXXXXXX`) and use it as the FROM number. You can still send to Rwandan numbers (+250...) - you just need to verify them first.

---

## 📱 Step-by-Step: Get SMS Working

### Step 1: Get Your Twilio Trial Number

1. **Open Twilio Console**: https://www.twilio.com/console
2. **Login** with your Twilio account
3. **Find your trial number** (choose one method):

   **Method A - Dashboard:**
   - Look at the Dashboard homepage
   - You should see "Phone Numbers" section with your trial number
   
   **Method B - Phone Numbers Page:**
   - Click **"Phone Numbers"** in left sidebar
   - Click **"Manage"** → **"Active numbers"**
   - If you see a number, copy it (format: `+1XXXXXXXXXX`)
   - If you DON'T see a number:
     - Click **"Get Started"** or **"Get a number"**
     - Twilio will show/create your trial number
     - Copy the number (format: `+1XXXXXXXXXX`)

4. **Your number will look like**: `+15017122661` or `+15551234567`
   - ✅ Starts with `+1` (US format)
   - ✅ This is your **Twilio trial number** (FREE)

### Step 2: Update Config File

1. Open `src/config.php`
2. Find line 30:
   ```php
   public const TWILIO_FROM_NUMBER = '+250728870138';
   ```
3. Replace with your Twilio trial number:
   ```php
   public const TWILIO_FROM_NUMBER = '+15017122661';  // Use YOUR actual Twilio number
   ```
4. Save the file

### Step 3: Verify Recipient Phone Numbers (CRITICAL!)

Twilio trial accounts can **only send SMS to verified numbers**. You must verify each phone number before sending SMS to it.

**How to verify phone numbers:**

1. In Twilio Console, go to:
   - **Phone Numbers** → **Manage** → **Verified Caller IDs**
   - OR search for "Verified Caller IDs"

2. Click **"Add a new Caller ID"** or **"Verify a number"**

3. Enter the phone number (e.g., `+250728870138` or `+250786183686`)
   - ✅ Must include country code: `+250...`
   - ✅ Format: `+250728870138`

4. Choose verification method:
   - **SMS** (recommended) - Twilio sends a code to that number
   - **Call** - Twilio calls the number with a code

5. Enter the verification code you receive

6. ✅ Number is now verified - you can send SMS to it!

**Important:**
- Verify **EACH phone number** you want to send SMS to
- For testing, verify your own phone number: `+250728870138`
- For production, you'd verify numbers as customers register (or use a paid Twilio account)

### Step 4: Test SMS

1. Make sure you've verified your test phone number in Step 3
2. Create a voucher with the verified phone number
3. Check:
   - ✅ SMS should arrive on your phone
   - ✅ `logs/sms.log` - shows SMS attempt
   - ✅ Voucher details page - shows "sent" status
   - ✅ Database - notification record shows "sent"

---

## 🔍 Troubleshooting

### Error: "The number provided is not a valid Twilio phone number"

**Problem**: You're using `+250728870138` (your personal number) as FROM number
**Solution**: Use your Twilio trial number (format: `+1XXXXXXXXXX`)

### Error: "The number +250... is unverified"

**Problem**: Recipient phone number not verified
**Solution**: Verify the number in Twilio Console → Verified Caller IDs

### Error: "Trial accounts cannot send messages to unverified numbers"

**Problem**: Twilio trial restriction
**Solution**: Verify the recipient number first (Step 3)

### SMS not arriving?

1. Check `logs/sms_twilio_error.log` - shows exact error
2. Make sure number is verified
3. Make sure FROM number is your Twilio trial number (not +250)
4. Check Twilio Console → Monitor → Logs → Errors for details

---

## 📊 For Your Capstone Project

### Current Situation:
- ✅ **Email**: Works immediately (great for smartphone users)
- ⚠️ **SMS**: Needs Twilio trial number setup (essential for basic phones)

### After Setup:
- ✅ **Email**: Works for smartphone users
- ✅ **SMS**: Works for basic phone users (CRITICAL for Rwanda)
- ✅ **Database**: All notifications tracked
- ✅ **Evidence**: Complete proof system

### What to Demonstrate:
1. Show SMS received on basic phone (proof for users without smartphones)
2. Show email received (proof for smartphone users)
3. Show database records (all notifications stored)
4. Show voucher page (notification status displayed)
5. **Explain**: "The system sends both SMS and Email, ensuring all users receive proof regardless of their device type"

---

## 🚀 Quick Checklist

- [ ] Logged into Twilio Console
- [ ] Found Twilio trial number (format: +1XXXXXXXXXX)
- [ ] Updated `TWILIO_FROM_NUMBER` in `src/config.php`
- [ ] Verified test phone number (`+250728870138`) in Twilio Console
- [ ] Created test voucher with verified phone number
- [ ] Received SMS on phone ✅
- [ ] Checked voucher details page - shows "sent" status
- [ ] Checked database - notification record exists

---

## 💡 Important Notes

1. **Twilio Trial Number**: Usually US format (`+1XXXXXXXXXX`) - this is FREE
2. **Sending to Rwanda**: You CAN send to `+250...` numbers, just verify them first
3. **Trial Limitations**: Can only send to verified numbers (perfect for testing)
4. **Production**: For production, you'd:
   - Buy a Twilio number in Rwanda (if available)
   - OR use a local SMS gateway in Rwanda
   - OR upgrade Twilio account (no verification needed)

5. **Cost**: Twilio trial is FREE with credits - perfect for your capstone!

---

## 🎯 Summary

**For your capstone project to work for ALL users in Rwanda:**
1. ✅ Get Twilio trial number (FREE)
2. ✅ Update config file
3. ✅ Verify recipient phone numbers
4. ✅ Test SMS delivery
5. ✅ Demonstrate to judges: "Works for both smartphones (email) and basic phones (SMS)"

**The system is designed to work for everyone - you just need to complete the Twilio setup!**

