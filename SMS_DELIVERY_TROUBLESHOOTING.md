# SMS Delivery Troubleshooting Guide

## Problem: Twilio Shows "Delivered" But SMS Not Received

If Twilio shows "Delivered" status in your account but you're not actually receiving the SMS on your phone, this guide will help you diagnose and fix the issue.

---

## Understanding Twilio Status

**Important**: Twilio's "Delivered" status means the message was **delivered to the carrier**, NOT necessarily to your phone. The carrier may still:
- Block the message as spam
- Filter it out
- Fail to deliver it to your phone

---

## Common Causes & Solutions

### 1. **Carrier Blocking/Filtering**

**Problem**: Your mobile carrier (MTN, Airtel, etc.) may be blocking international SMS from US numbers.

**Solutions**:
- Check your phone's spam/blocked messages folder
- Contact your carrier to whitelist the Twilio number (`+14198542813`)
- Try a different phone number or carrier
- Check if your phone has SMS filtering enabled

### 2. **Phone Not Receiving International SMS**

**Problem**: Some phones or carriers don't receive international SMS by default.

**Solutions**:
- Enable international SMS in your phone settings
- Contact your carrier to enable international SMS
- Try sending to a different phone number

### 3. **Twilio Trial Account Limitations**

**Problem**: Trial accounts have restrictions that may affect delivery.

**Solutions**:
- Verify the recipient phone number in Twilio Console → Verified Caller IDs
- Upgrade to a paid Twilio account (removes verification requirement)
- Check Twilio Console → Monitor → Logs for detailed error messages

### 4. **Phone Number Format Issues**

**Problem**: Incorrect phone number format can cause delivery issues.

**Solutions**:
- Ensure phone number is in E.164 format: `+250728870138`
- Remove spaces, dashes, or parentheses
- Verify the number is correct

---

## How to Check Actual Delivery Status

### Method 1: Use Webhook Status Callbacks (Recommended)

The system now includes webhook support to track actual delivery status:

1. **For Localhost**: Use ngrok to expose your local server:
   ```bash
   ngrok http 80
   ```
   This will give you a public URL like: `https://abc123.ngrok.io`

2. **Update Webhook URL**: The system automatically includes a status callback URL when sending SMS.

3. **Check Webhook Logs**: 
   - Location: `logs/twilio_webhook.log`
   - This shows actual delivery status updates from Twilio

4. **Check Database**: 
   - The `notifications` table will show updated status:
     - `sent` = Message sent to Twilio
     - `delivered` = Message delivered to phone (from webhook)
     - `failed` = Message failed to deliver

### Method 2: Check Twilio Console

1. Go to: https://www.twilio.com/console
2. Navigate to: **Monitor** → **Logs** → **Messaging**
3. Find your message and check:
   - **Status**: Shows current status
   - **Error Code**: If there's an error, shows the code
   - **Error Message**: Detailed error description

### Method 3: Check Application Logs

- **SMS Log**: `logs/sms.log` - Shows all SMS attempts
- **Error Log**: `logs/sms_twilio_error.log` - Shows any errors
- **Webhook Log**: `logs/twilio_webhook.log` - Shows delivery status updates

---

## Step-by-Step Troubleshooting

### Step 1: Verify Phone Number in Twilio

1. Go to: https://www.twilio.com/console
2. Navigate to: **Phone Numbers** → **Manage** → **Verified Caller IDs**
3. Check if `+250728870138` is verified
4. If not verified:
   - Click **Add a new Caller ID**
   - Enter `+250728870138`
   - Choose verification method (SMS or Call)
   - Enter the verification code

### Step 2: Check Twilio Account Status

1. Go to: https://www.twilio.com/console
2. Check your account status:
   - **Trial Account**: Can only send to verified numbers
   - **Paid Account**: Can send to any number

### Step 3: Test with Different Phone Number

Try sending SMS to a different phone number to see if the issue is specific to one number.

### Step 4: Check Carrier Settings

1. **MTN Rwanda**: 
   - Check spam folder
   - Contact MTN support to whitelist `+14198542813`
   - Enable international SMS

2. **Airtel Rwanda**:
   - Check spam folder
   - Contact Airtel support
   - Enable international SMS

### Step 5: Check Phone Settings

1. **Android**:
   - Settings → Apps → Messages → Notifications
   - Check if SMS filtering is enabled
   - Check spam/blocked messages

2. **iPhone**:
   - Settings → Messages → Filter Unknown Senders
   - Check if filtering is blocking messages

---

## Understanding Status Values

| Status | Meaning |
|--------|---------|
| `pending` | Message queued, not yet sent |
| `sent` | Message sent to Twilio (may not be delivered yet) |
| `delivered` | Message delivered to phone (from webhook) |
| `failed` | Message failed to send or deliver |

**Note**: "Delivered" in Twilio Console may show "Delivered" but the actual phone may not receive it due to carrier filtering.

---

## Webhook Setup (For Production)

To track actual delivery status, set up webhooks:

1. **Get Public URL**: 
   - For localhost: Use ngrok (`ngrok http 80`)
   - For production: Use your domain

2. **Webhook URL Format**:
   ```
   http://your-domain.com/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/webhook/twilio-sms-status
   ```

3. **The system automatically includes this URL** when sending SMS (if not on localhost)

4. **Check Webhook Logs**: `logs/twilio_webhook.log`

---

## Alternative Solutions

### Option 1: Use Local SMS Gateway

For production in Rwanda, consider using a local SMS gateway:
- **Rwanda SMS Gateway**: Contact local providers
- **MTN/Airtel API**: Direct integration with carriers
- **AfricasTalking**: Regional SMS provider

### Option 2: Use Email Only

If SMS continues to have issues:
- Email notifications work reliably
- Email includes QR code image
- Works for smartphone users

### Option 3: Upgrade Twilio Account

- Paid accounts have better delivery rates
- No verification requirement
- Better support

---

## Quick Checklist

- [ ] Phone number verified in Twilio Console
- [ ] Phone number format correct (`+250728870138`)
- [ ] Checked spam/blocked messages folder
- [ ] Checked Twilio Console → Monitor → Logs
- [ ] Checked application logs (`logs/sms_twilio_error.log`)
- [ ] Tried different phone number
- [ ] Contacted carrier support
- [ ] Enabled international SMS on phone
- [ ] Checked phone SMS filtering settings

---

## Still Not Working?

1. **Check Twilio Console** for detailed error messages
2. **Check Application Logs** for errors
3. **Contact Twilio Support** with MessageSid
4. **Contact Your Carrier** to whitelist Twilio number
5. **Try Email Instead** - Email notifications work reliably

---

## Important Notes

- **Trial Accounts**: Can only send to verified numbers
- **International SMS**: May be blocked by carriers
- **Delivery Status**: "Delivered" in Twilio ≠ Received on phone
- **Webhooks**: Provide actual delivery status
- **Email**: More reliable for notifications

---

## For Your Capstone Project

**Demonstration Strategy**:
1. Show that SMS is being sent (Twilio Console shows "Delivered")
2. Show email notifications work (more reliable)
3. Explain that SMS delivery depends on carrier
4. Show database records (all notifications tracked)
5. Explain that in production, you'd use a local SMS gateway

**Key Point**: The system **attempts** to send SMS and tracks it in the database. Actual delivery depends on carrier cooperation, which is outside your control.

