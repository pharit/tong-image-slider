# Tong Image Slider

Lightweight image slider for WordPress with a shortcode and an admin-managed Slider content type. No jQuery on the front end, supports autoplay, arrows, dots, slide/fade effects, captions, keyboard, and swipe.

## Features
- Autoplay with configurable interval
- Previous/Next arrows and pagination dots
- Slide or fade transition
- Uses WordPress image sizes and lazy-loading
- Keyboard navigation and touch swipe
- Optional captions from attachment captions
- Admin-managed sliders (CPT) or direct attachment IDs via shortcode

## Requirements
- WordPress 5.8+
- PHP 7.4+

## Installation
1. Copy the `tong-image-slider` folder into `wp-content/plugins/`.
2. In WordPress Admin → Plugins, activate “Tong Image Slider”.
3. Optionally, create managed sliders in Admin → Sliders.

## Usage
### A) Managed Slider (recommended)
1. Admin → Sliders → Add New.
2. Click “Add Images”, select images, drag to reorder, Update.
3. Copy the shortcode shown below the gallery.

Example:
```text
[tong_slider slider="homepage-hero"]
```
You can also pass the numeric slider ID:
```text
[tong_slider slider="123"]
```

### B) Direct IDs (no managed slider)
Use attachment IDs from the Media Library:
```text
[tong_slider ids="12,34,56"]
```

## Shortcode Options
All options are optional when using a managed slider. If provided in the shortcode, they override the stored settings for that render only.

- ids: comma-separated attachment IDs (alternative to `slider`)
- slider: slider ID or slug (from Admin → Sliders)
- autoplay: true | false (default: true)
- interval: milliseconds, min 1000 (default: 3000)
- arrows: true | false (default: true)
- dots: true | false (default: true)
- effect: slide | fade (default: slide)
- captions: true | false (default: false)
- class: extra CSS class to add to the slider container

Examples:
```text
[tong_slider slider="homepage-hero" dots="false" effect="fade"]
[tong_slider ids="10,11,12" autoplay="false" captions="true" class="my-slider"]
```

## Styling Hooks
The slider uses minimal CSS so you can theme it easily.
Key classes:
- `.tis-slider` (root)
- `.tis-slider-viewport`
- `.tis-slider-track`
- `.tis-slide` (each slide)
- `.tis-caption` (when captions enabled)
- `.tis-arrow.tis-prev` / `.tis-arrow.tis-next`
- `.tis-dots` and `.tis-dot`

Override styles in your theme or a custom plugin stylesheet. The plugin enqueues `assets/css/slider.css` on pages where the shortcode is used.

## Accessibility
- The root element has `tabindex="0"` for keyboard focus.
- Keyboard: Left/Right arrows navigate slides.
- Dots/arrows are regular buttons/controls.

## Performance
- Images are output using `wp_get_attachment_image()` with `loading="lazy"` and `decoding="async"`.
- No jQuery on the front end; vanilla JS only.

## Troubleshooting
- No output: Ensure you provided `slider` or `ids` and that the images exist and are publicly available.
- Wrong order: In managed sliders, drag images to reorder and Update the post.
- Styles not applied: Confirm your theme doesn’t dequeue plugin styles and that the page contains the `[tong_slider]` shortcode.

## Changelog
- 1.0.0
  - Initial release: shortcode, managed sliders, autoplay, arrows, dots, slide/fade, captions.

## License
GPL-2.0-or-later. See `LICENSE`.
