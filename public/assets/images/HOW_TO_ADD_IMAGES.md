# How to Add Your Own Gas Company Images

## 📸 Quick Guide

1. **Prepare your images** (JPG or PNG format)
2. **Rename them** to match the filenames below
3. **Place them** in the `public/assets/images/` folder
4. **Done!** The dashboard will automatically use your images

## 📁 Required Image Files

Place these files in `public/assets/images/`:

| Filename | Location | Recommended Size |
|----------|----------|------------------|
| `hero-gas-cylinder.jpg` | Hero section (top) | 800x600px or larger |
| `sp-gas.jpg` | Société Pétrolière (SP) | 400x300px or larger |
| `oryx-energies.jpg` | Oryx Energies | 400x300px or larger |
| `tahacel.jpg` | Tahacel Ltd | 400x300px or larger |
| `other-companies.jpg` | Other Companies | 400x300px or larger |

## 🖼️ Image Specifications

- **Format**: **WebP** (preferred), JPG, or PNG
- **Size**: 400x300px minimum (larger is fine, will be auto-resized)
- **File Size**: Keep under 500KB each for fast loading
- **Content**: Gas cylinders, company logos, gas stations, or related images

### WebP Support ✨
The system **automatically supports WebP images** with fallback to JPG/PNG:
- **WebP files** are preferred (smaller file size, better quality)
- If WebP doesn't exist, it uses JPG
- If JPG doesn't exist, it uses stock images

**Example filenames:**
- `sp-gas.webp` (WebP - preferred)
- `sp-gas.jpg` (JPG - fallback)

## ✅ Example

If you have an image called `my-sp-logo.png`:

1. Rename it to `sp-gas.jpg` (or convert to JPG)
2. Copy it to: `public/assets/images/sp-gas.jpg`
3. Refresh your dashboard - it will show your image!

## 🔄 Fallback Behavior

- If your image file doesn't exist, the system automatically uses a free stock image
- No errors will appear - it just falls back gracefully
- This means you can add images one at a time

## 💡 Tips

- **Use real company logos** for authenticity
- **Gas cylinder photos** work great
- **Gas station images** are also good
- **Keep images professional** and relevant
- **Optimize images** before uploading (use tools like TinyPNG)

## 🎨 Where Images Appear

Your images will appear in the **"Supported Gas Companies in Rwanda"** section on the dashboard homepage.

---

**Need help?** Make sure:
- ✅ Images are in `public/assets/images/` folder
- ✅ Filenames match exactly (case-sensitive)
- ✅ File extensions are correct (.jpg, .png, etc.)
- ✅ Images are readable (not corrupted)

