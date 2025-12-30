# Assets Directory

## Video
To use your own video:
1. Place your video file in `public/assets/videos/` (e.g., `gas-cylinder-video.mp4`)
2. Update the video source in `views/dashboard/index.php`:
   ```html
   <source src="<?= $baseUrl ?>/assets/videos/gas-cylinder-video.mp4" type="video/mp4">
   ```

## Images
To use your own gas cylinder images:
1. Place images in `public/assets/images/`
2. Update image sources in `views/dashboard/index.php`

## Recommended Video Specifications
- Format: MP4 (H.264 codec)
- Resolution: 1920x1080 or 1280x720
- Duration: 10-30 seconds (looping)
- File size: Keep under 5MB for web performance

## Image Specifications
- Format: JPG or PNG
- Resolution: 600x400px or higher
- File size: Optimize to under 200KB each

