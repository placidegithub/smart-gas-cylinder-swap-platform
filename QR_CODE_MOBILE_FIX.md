# QR Code Mobile Access Fix

## Problem
When scanning QR codes on mobile devices, you get "connection refused" because the QR code contains `localhost`, which doesn't work on phones.

## Solution
The system now automatically detects your computer's local IP address (like `192.168.1.100`) and uses it in QR codes instead of `localhost`.

## How It Works

1. **Auto-Detection**: The system tries to detect your computer's IP address automatically
2. **QR Code Generation**: QR codes now contain URLs like:
   - ✅ `http://192.168.1.100/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/v.php?id=...`
   - ❌ ~~`http://localhost/...`~~ (old - doesn't work on mobile)

## Testing

1. **Find Your Computer's IP Address**:
   - **Windows**: Open Command Prompt, type `ipconfig`, look for "IPv4 Address"
   - **Mac/Linux**: Open Terminal, type `ifconfig` or `ip addr`

2. **Test the QR Code**:
   - Open: `http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/test_qr_url.php`
   - Check if the detected IP is correct
   - Scan the QR code with your phone (must be on same Wi-Fi network)

3. **Create a New Voucher**:
   - Create a new voucher to generate a new QR code
   - The new QR code will use your IP address
   - Scan it with your phone - it should work!

## Manual Configuration (If Auto-Detection Fails)

If the auto-detection doesn't work, you can manually set your IP address:

1. **Find Your IP Address** (see above)

2. **Update `src/config.php`**:
   ```php
   // Change this line:
   public const BASE_URL = '/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system';
   
   // To this (replace 192.168.1.100 with your actual IP):
   public const BASE_URL = 'http://192.168.1.100/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system';
   ```

3. **Important**: 
   - Use your computer's local IP (usually starts with `192.168.` or `10.`)
   - Make sure your phone is on the same Wi-Fi network
   - The IP might change if you reconnect to Wi-Fi

## Troubleshooting

### "Connection Refused" on Phone

**Problem**: Phone can't connect to the server

**Solutions**:
1. ✅ Make sure phone and computer are on the same Wi-Fi network
2. ✅ Check Windows Firewall - allow Apache/HTTP connections
3. ✅ Verify XAMPP Apache is running
4. ✅ Test by opening `http://YOUR_IP/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/index.php` on your phone's browser

### IP Address Changes

**Problem**: IP address changes when you reconnect to Wi-Fi

**Solution**: 
- Use the test script to check the current IP: `test_qr_url.php`
- Update `BASE_URL` in config if needed
- Or use a static IP address on your router

### QR Code Still Shows localhost

**Problem**: QR codes still contain `localhost` instead of IP

**Solution**:
1. Create a NEW voucher (old QR codes won't update)
2. Check `test_qr_url.php` to see what IP is detected
3. If detection fails, manually set BASE_URL (see above)

## For Production

When deploying to a real server:
1. Update `BASE_URL` in `src/config.php` to your domain:
   ```php
   public const BASE_URL = 'https://yourdomain.com';
   ```
2. QR codes will automatically use your domain
3. Works from anywhere in the world!

## Summary

✅ **Fixed**: QR codes now use IP address instead of localhost  
✅ **Auto-Detection**: System tries to find your IP automatically  
✅ **Mobile Compatible**: QR codes work on phones on same network  
✅ **Test Script**: Use `test_qr_url.php` to verify it's working  

**Next Steps**:
1. Test with `test_qr_url.php`
2. Create a new voucher
3. Scan QR code with phone
4. Should work! 🎉

