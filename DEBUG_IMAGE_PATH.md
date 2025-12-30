# Debug Image Path Issue

## Test Steps

1. **Open test page**: 
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/test_image.php
   ```

2. **Check the generated image path** - it should show the full URL

3. **Try the direct image URL** in browser:
   ```
   http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/public/assets/images/sp-gas.jpg
   ```

4. **If image doesn't load**, check:
   - Browser console (F12) for errors
   - Network tab to see the actual request
   - File permissions

## Common Issues

1. **Path encoding**: Spaces in folder name might need encoding
2. **.htaccess blocking**: Static files should be allowed
3. **File permissions**: Image file should be readable
4. **Browser cache**: Clear cache (Ctrl+F5)

## Quick Fix

If the image path shows `%20` (encoded spaces), try:
- Using the direct file path
- Checking browser console for 404 errors
- Verifying the file exists at the exact path

