# QR Code Troubleshooting Guide

## 🔍 Issue: QR Scanner Shows URL But Doesn't Open

If your QR scanner app (QR X2) shows the URL but doesn't open it automatically:

### Solution 1: Click the URL
1. When QR scanner shows the URL
2. **Tap/Click on the URL** in the scanner app
3. It should open in your browser
4. You'll see all voucher details

### Solution 2: Copy and Paste
1. Copy the URL from QR scanner
2. Open your phone browser
3. Paste the URL in address bar
4. Press Go/Enter
5. Voucher details will display

### Solution 3: Use Browser's QR Scanner
1. Open Chrome or Firefox browser
2. Use browser's built-in QR scanner
3. It will open URLs automatically

## ✅ What the URL Should Look Like

**Format 1 (Query Parameter):**
```
/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/v.php?id=6fa3c9d7-6e1b-4932-8e7a-bee971b15187
```

**Format 2 (Path Format - Also Works):**
```
/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php/6fa3c9d7-6e1b-4932-8e7a-bee971b15187
```

Both formats work! The system handles both.

## 🧪 Test the URL Directly

Try opening this URL in your browser (replace with your voucher ID):
```
http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php/6fa3c9d7-6e1b-4932-8e7a-bee971b15187
```

Or with query parameter:
```
http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php?id=6fa3c9d7-6e1b-4932-8e7a-bee971b15187
```

## 🔧 What I Fixed

1. **Improved URL Parsing** - Now handles both formats
2. **Better Error Messages** - Shows what went wrong
3. **URL Decoding** - Handles `%20` (encoded spaces) correctly
4. **UUID Validation** - Ensures voucher ID format is correct

## 📱 For Staff at Destination Branch

When customer shows QR code:

1. **Scan with QR X2 app**
2. **App shows URL** - This is normal
3. **Tap the URL** in the app
4. **Browser opens** with voucher details
5. **All information displays** - Customer name, phone, company, etc.

## 💡 Quick Fix

If URL doesn't work when clicked:

1. **Copy the URL** from QR scanner
2. **Open browser** (Chrome, Firefox, etc.)
3. **Paste URL** in address bar
4. **Add `http://localhost`** at the beginning if needed
5. **Press Enter**

Example:
- QR scanner shows: `/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php/6fa3c9d7-6e1b-4932-8e7a-bee971b15187`
- In browser, use: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/voucher.php/6fa3c9d7-6e1b-4932-8e7a-bee971b15187`

---

**The URL format you're seeing is correct!** Just click/tap it in the QR scanner app to open it. ✅

