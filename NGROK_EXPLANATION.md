# What is ngrok? - Simple Explanation

## What is ngrok?

**ngrok** is a tool that creates a **public URL** that tunnels to your **localhost** server.

Think of it like this:
- Your computer (localhost) = Your private house
- ngrok = A public address that forwards visitors to your house
- The public URL = A temporary address people can use to reach you

---

## What Does `ngrok http 80` Mean?

```bash
ngrok http 80
```

This command means:
- **`ngrok`** = The tool name
- **`http`** = Use HTTP protocol (not HTTPS, though ngrok provides HTTPS too)
- **`80`** = Port number (port 80 is the default HTTP port)

**In simple terms**: "Create a public URL that forwards to my local server running on port 80"

---

## Why Do You Need ngrok?

### The Problem:

Your webhook endpoint is at:
```
http://localhost/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/webhook/twilio-sms-status
```

**But Twilio can't reach `localhost`** because:
- `localhost` only works on YOUR computer
- Twilio's servers are on the internet
- They can't access your private localhost

### The Solution:

ngrok creates a public URL like:
```
https://abc123.ngrok.io
```

This public URL forwards to your localhost, so:
- Twilio can reach: `https://abc123.ngrok.io/webhook/twilio-sms-status`
- ngrok forwards it to: `http://localhost/webhook/twilio-sms-status`
- Your local server receives the request!

---

## How to Use ngrok

### Step 1: Download ngrok

1. Go to: https://ngrok.com/download
2. Download for Windows
3. Extract the `ngrok.exe` file
4. Put it in a folder (e.g., `C:\ngrok\`)

### Step 2: Start Your Local Server

Make sure XAMPP is running:
- Apache should be running on port 80
- Your project should be accessible at `http://localhost/...`

### Step 3: Run ngrok

Open Command Prompt or PowerShell and run:

```bash
cd C:\ngrok
ngrok http 80
```

**Or if ngrok is in your PATH:**
```bash
ngrok http 80
```

### Step 4: See Your Public URL

ngrok will show something like:

```
Session Status                online
Account                       Your Name (Plan: Free)
Version                       3.x.x
Region                        United States (us)
Latency                       -
Web Interface                 http://127.0.0.1:4040
Forwarding                    https://abc123.ngrok.io -> http://localhost:80
Forwarding                    http://abc123.ngrok.io -> http://localhost:80

Connections                   ttl     opn     rt1     rt5     p50     p90
                              0       0       0.00    0.00    0.00    0.00
```

**Important**: Copy the `https://abc123.ngrok.io` URL (the HTTPS one)

### Step 5: Update Your Webhook URL

Now your webhook URL would be:
```
https://abc123.ngrok.io/Smart%20gas%20cylinder%20and%20water%20bottle%20exchange%20system/webhook/twilio-sms-status
```

---

## Important Notes

### 1. **Free ngrok Limitations**

- **URL Changes**: Free ngrok URLs change every time you restart ngrok
- **Session Timeout**: Free sessions may timeout after inactivity
- **Limited Connections**: Free tier has connection limits

**Solution**: For testing, this is fine. For production, use a real domain.

### 2. **Keep ngrok Running**

- ngrok must stay running while you're testing
- If you close ngrok, the public URL stops working
- Keep the Command Prompt/PowerShell window open

### 3. **HTTPS is Automatic**

- ngrok automatically provides HTTPS (secure connection)
- Twilio requires HTTPS for webhooks
- Use the `https://` URL, not `http://`

### 4. **Port 80 vs Other Ports**

- **Port 80** = Default HTTP port (XAMPP Apache)
- **Port 8080** = Alternative port (if Apache uses 8080)
- **Port 3000** = Common for Node.js apps

If your server uses a different port:
```bash
ngrok http 8080  # For port 8080
ngrok http 3000  # For port 3000
```

---

## Example: Using ngrok for Twilio Webhooks

### Without ngrok (Current Situation):
```
❌ Twilio tries: http://localhost/webhook/...
❌ Fails: localhost is not accessible from internet
```

### With ngrok:
```
✅ ngrok creates: https://abc123.ngrok.io
✅ Twilio uses: https://abc123.ngrok.io/webhook/...
✅ ngrok forwards to: http://localhost/webhook/...
✅ Your server receives the webhook!
```

---

## Alternative: Use a Real Domain (For Production)

For production, instead of ngrok, you would:
1. Deploy your app to a real server (not localhost)
2. Use a real domain (e.g., `https://gasswap.rw`)
3. Set up SSL certificate (for HTTPS)
4. Use the real domain in webhook URL

**ngrok is only for testing/development!**

---

## Quick Start Guide

1. **Download ngrok**: https://ngrok.com/download
2. **Extract** `ngrok.exe` to a folder
3. **Start XAMPP** (make sure Apache is running)
4. **Open Command Prompt**:
   ```bash
   cd C:\path\to\ngrok
   ngrok http 80
   ```
5. **Copy the HTTPS URL** (e.g., `https://abc123.ngrok.io`)
6. **Use it in your webhook URL**

---

## Troubleshooting

### "ngrok: command not found"
- Make sure ngrok.exe is in your PATH, or
- Use full path: `C:\ngrok\ngrok.exe http 80`

### "Port 80 is already in use"
- Check if XAMPP Apache is running
- Or use the port Apache is using: `ngrok http 8080`

### "Tunnel session failed"
- Check your internet connection
- Make sure ngrok account is set up (free account is fine)

### "Webhook still not working"
- Make sure ngrok is still running
- Check the ngrok URL is correct
- Verify your local server is accessible at `http://localhost`

---

## Summary

**ngrok** = Creates a public URL that tunnels to your localhost

**`ngrok http 80`** = "Create public URL for my server on port 80"

**Why use it?** = So Twilio (or other services) can reach your localhost webhooks

**For production?** = Use a real domain, not ngrok

**For testing?** = ngrok is perfect!

