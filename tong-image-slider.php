<?php
/**
 * Plugin Name: Tong Image Slider
 * Description: Lightweight image slider with shortcode and admin-managed sliders. Use [tong_slider slider="my-slider"], or [tong_slider ids="1,2,3" autoplay="true" interval="3000" arrows="true" dots="true" effect="slide|fade" captions="false"].
 * Version: 1.0.0
 * Author: Tong
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tong-image-slider
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

define('TIS_VERSION', '1.0.0');
define('TIS_PLUGIN_FILE', __FILE__);
define('TIS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TIS_PLUGIN_URL', plugin_dir_url(__FILE__));

// Meta keys
define('TIS_META_IMAGES', '_tis_images');
define('TIS_META_AUTOPLAY', '_tis_autoplay');
define('TIS_META_INTERVAL', '_tis_interval');
define('TIS_META_ARROWS', '_tis_arrows');
define('TIS_META_DOTS', '_tis_dots');
define('TIS_META_EFFECT', '_tis_effect');
define('TIS_META_CAPTIONS', '_tis_captions');
define('TIS_META_CLASS', '_tis_class');

/**
 * Register custom post type for managed sliders
 */
add_action('init', 'tis_register_cpt');
function tis_register_cpt()
{
    $labels = array(
        'name' => __('Sliders', 'tong-image-slider'),
        'singular_name' => __('Slider', 'tong-image-slider'),
        'add_new' => __('Add New', 'tong-image-slider'),
        'add_new_item' => __('Add New Slider', 'tong-image-slider'),
        'edit_item' => __('Edit Slider', 'tong-image-slider'),
        'new_item' => __('New Slider', 'tong-image-slider'),
        'view_item' => __('View Slider', 'tong-image-slider'),
        'search_items' => __('Search Sliders', 'tong-image-slider'),
        'not_found' => __('No sliders found', 'tong-image-slider'),
        'not_found_in_trash' => __('No sliders found in Trash', 'tong-image-slider'),
        'menu_name' => __('Sliders', 'tong-image-slider'),
    );

    register_post_type('tong_slider', array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => false,
        'supports' => array('title'),
        'menu_icon' => 'dashicons-images-alt2',
        'capability_type' => 'post',
    ));
}

/**
 * Meta boxes
 */
add_action('add_meta_boxes', 'tis_register_meta_boxes');
function tis_register_meta_boxes()
{
    add_meta_box(
        'tis_images_metabox',
        __('Slider Images', 'tong-image-slider'),
        'tis_render_images_metabox',
        'tong_slider',
        'normal',
        'high'
    );

    add_meta_box(
        'tis_settings_metabox',
        __('Slider Settings', 'tong-image-slider'),
        'tis_render_settings_metabox',
        'tong_slider',
        'side',
        'default'
    );
}

function tis_render_images_metabox($post)
{
    wp_nonce_field('tis_save_slider_meta', 'tis_slider_nonce');
    $imageIds = get_post_meta($post->ID, TIS_META_IMAGES, true);
    if (!is_array($imageIds)) $imageIds = array();
    ?>
    <div id="tis-images-metabox">
        <p>
            <button type="button" class="button button-primary" id="tis-add-images"><?php esc_html_e('Add Images', 'tong-image-slider'); ?></button>
        </p>
        <ul id="tis-image-list" class="tis-image-list" data-field="#tis-images-field">
            <?php foreach ($imageIds as $id) :
                $thumb = wp_get_attachment_image($id, 'thumbnail');
                if (!$thumb) continue; ?>
                <li class="tis-image-item" data-id="<?php echo esc_attr($id); ?>">
                    <div class="thumb"><?php echo $thumb; // phpcs:ignore ?></div>
                    <button type="button" class="button-link-delete tis-remove" aria-label="<?php esc_attr_e('Remove', 'tong-image-slider'); ?>">&times;</button>
                </li>
            <?php endforeach; ?>
        </ul>
        <input type="hidden" id="tis-images-field" name="tis_images" value="<?php echo esc_attr(implode(',', array_map('absint', $imageIds))); ?>" />
        <p class="description"><?php esc_html_e('Drag to reorder. Click Add Images to add more.', 'tong-image-slider'); ?></p>
        <p>
            <code>[tong_slider slider="<?php echo esc_html($post->post_name); ?>"]</code>
        </p>
    </div>
    <?php
}

function tis_render_settings_metabox($post)
{
    $autoplay = (bool) get_post_meta($post->ID, TIS_META_AUTOPLAY, true);
    $interval = (int) get_post_meta($post->ID, TIS_META_INTERVAL, true);
    if ($interval <= 0) $interval = 3000;
    $arrows = (bool) get_post_meta($post->ID, TIS_META_ARROWS, true);
    $dots = (bool) get_post_meta($post->ID, TIS_META_DOTS, true);
    $effect = get_post_meta($post->ID, TIS_META_EFFECT, true);
    if (!in_array($effect, array('slide', 'fade'), true)) $effect = 'slide';
    $captions = (bool) get_post_meta($post->ID, TIS_META_CAPTIONS, true);
    $class = (string) get_post_meta($post->ID, TIS_META_CLASS, true);
    ?>
    <div class="tis-settings">
        <p>
            <label><input type="checkbox" name="tis_autoplay" value="1" <?php checked($autoplay); ?> /> <?php esc_html_e('Autoplay', 'tong-image-slider'); ?></label>
        </p>
        <p>
            <label><?php esc_html_e('Interval (ms)', 'tong-image-slider'); ?><br />
                <input type="number" name="tis_interval" value="<?php echo esc_attr($interval); ?>" min="1000" step="100" style="width:100%" />
            </label>
        </p>
        <p>
            <label><input type="checkbox" name="tis_arrows" value="1" <?php checked($arrows); ?> /> <?php esc_html_e('Show arrows', 'tong-image-slider'); ?></label>
        </p>
        <p>
            <label><input type="checkbox" name="tis_dots" value="1" <?php checked($dots); ?> /> <?php esc_html_e('Show dots', 'tong-image-slider'); ?></label>
        </p>
        <p>
            <label><?php esc_html_e('Effect', 'tong-image-slider'); ?><br />
                <select name="tis_effect" style="width:100%">
                    <option value="slide" <?php selected($effect, 'slide'); ?>><?php esc_html_e('Slide', 'tong-image-slider'); ?></option>
                    <option value="fade" <?php selected($effect, 'fade'); ?>><?php esc_html_e('Fade', 'tong-image-slider'); ?></option>
                </select>
            </label>
        </p>
        <p>
            <label><input type="checkbox" name="tis_captions" value="1" <?php checked($captions); ?> /> <?php esc_html_e('Show captions (uses attachment captions)', 'tong-image-slider'); ?></label>
        </p>
        <p>
            <label><?php esc_html_e('Extra CSS class', 'tong-image-slider'); ?><br />
                <input type="text" name="tis_class" value="<?php echo esc_attr($class); ?>" style="width:100%" />
            </label>
        </p>
    </div>
    <?php
}

add_action('save_post', 'tis_save_slider_meta');
function tis_save_slider_meta($postId)
{
    if (!isset($_POST['post_type']) || $_POST['post_type'] !== 'tong_slider') return;
    if (!current_user_can('edit_post', $postId)) return;
    if (!isset($_POST['tis_slider_nonce']) || !wp_verify_nonce(sanitize_text_field($_POST['tis_slider_nonce']), 'tis_save_slider_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    // Images
    $raw = isset($_POST['tis_images']) ? (string) wp_unslash($_POST['tis_images']) : '';
    $ids = array_filter(array_map('absint', array_filter(array_map('trim', explode(',', $raw)))));
    update_post_meta($postId, TIS_META_IMAGES, array_values($ids));

    // Settings
    update_post_meta($postId, TIS_META_AUTOPLAY, isset($_POST['tis_autoplay']) ? 1 : 0);
    $interval = isset($_POST['tis_interval']) ? max(1000, intval($_POST['tis_interval'])) : 3000;
    update_post_meta($postId, TIS_META_INTERVAL, $interval);
    update_post_meta($postId, TIS_META_ARROWS, isset($_POST['tis_arrows']) ? 1 : 0);
    update_post_meta($postId, TIS_META_DOTS, isset($_POST['tis_dots']) ? 1 : 0);
    $effect = isset($_POST['tis_effect']) && in_array($_POST['tis_effect'], array('slide','fade'), true) ? $_POST['tis_effect'] : 'slide';
    update_post_meta($postId, TIS_META_EFFECT, $effect);
    update_post_meta($postId, TIS_META_CAPTIONS, isset($_POST['tis_captions']) ? 1 : 0);
    $class = isset($_POST['tis_class']) ? sanitize_text_field($_POST['tis_class']) : '';
    update_post_meta($postId, TIS_META_CLASS, $class);
}

add_action('admin_enqueue_scripts', 'tis_admin_enqueue_assets');
function tis_admin_enqueue_assets($hook)
{
    global $post_type;
    if ($post_type !== 'tong_slider') return;
    wp_enqueue_media();
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_style('tis-admin', TIS_PLUGIN_URL . 'admin/admin.css', array(), TIS_VERSION);
    wp_enqueue_script('tis-admin', TIS_PLUGIN_URL . 'admin/admin.js', array('jquery', 'jquery-ui-sortable'), TIS_VERSION, true);
}

/**
 * Register shortcode: [tong_slider]
 */
add_shortcode('tong_slider', 'tis_render_slider_shortcode');

/**
 * Render the slider shortcode.
 *
 * @param array $atts
 * @return string
 */
function tis_render_slider_shortcode($atts)
{
    $defaults = array(
        'slider' => '',         // slider ID or slug to load from CPT
        'ids' => '',            // comma-separated attachment IDs
        'autoplay' => 'true',   // true|false
        'interval' => '3000',   // ms
        'arrows' => 'true',     // true|false
        'dots' => 'true',       // true|false
        'effect' => 'slide',    // slide|fade
        'captions' => 'false',  // true|false
        'class' => '',          // extra classes
    );
    $rawAtts = $atts; // capture before merging defaults
    $atts = shortcode_atts($defaults, $atts, 'tong_slider');

    $attachmentIds = array();
    $metaOptions = array();
    $sliderRef = trim((string)$atts['slider']);
    if ($sliderRef !== '') {
        $sliderPost = null;
        if (ctype_digit($sliderRef)) {
            $sliderPost = get_post(absint($sliderRef));
        }
        if (!$sliderPost) {
            $sliderPost = get_page_by_path($sliderRef, OBJECT, 'tong_slider');
        }
        if ($sliderPost && $sliderPost->post_type === 'tong_slider') {
            $imageIds = get_post_meta($sliderPost->ID, TIS_META_IMAGES, true);
            if (is_array($imageIds)) {
                $attachmentIds = array_values(array_filter(array_map('absint', $imageIds)));
            }
            $metaOptions = array(
                'autoplay' => (bool) get_post_meta($sliderPost->ID, TIS_META_AUTOPLAY, true),
                'interval' => (int) get_post_meta($sliderPost->ID, TIS_META_INTERVAL, true),
                'arrows' => (bool) get_post_meta($sliderPost->ID, TIS_META_ARROWS, true),
                'dots' => (bool) get_post_meta($sliderPost->ID, TIS_META_DOTS, true),
                'effect' => (string) get_post_meta($sliderPost->ID, TIS_META_EFFECT, true),
                'captions' => (bool) get_post_meta($sliderPost->ID, TIS_META_CAPTIONS, true),
                'class' => (string) get_post_meta($sliderPost->ID, TIS_META_CLASS, true),
            );
            if ($metaOptions['interval'] <= 0) $metaOptions['interval'] = 3000;
            if (!in_array($metaOptions['effect'], array('slide','fade'), true)) $metaOptions['effect'] = 'slide';
        }
    }

    if (empty($attachmentIds)) {
        // Fallback to ids attribute
        $idStrings = array_filter(array_map('trim', explode(',', (string)$atts['ids'])));
        foreach ($idStrings as $idString) {
            $attachmentIds[] = absint($idString);
        }
        $attachmentIds = array_values(array_filter($attachmentIds, function ($v) { return $v > 0; }));
    }

    if (empty($attachmentIds)) {
        if (is_admin()) {
            return '<div class="notice notice-warning"><p>' . esc_html__('Tong Image Slider: Please provide slider="id-or-slug" or image IDs via ids="1,2,3".', 'tong-image-slider') . '</p></div>';
        }
        return '';
    }

    // Compose options: shortcode atts override meta only if passed explicitly (present in rawAtts)
    $isAutoplayEnabled = array_key_exists('autoplay', $rawAtts) ? filter_var($atts['autoplay'], FILTER_VALIDATE_BOOLEAN) : (isset($metaOptions['autoplay']) ? (bool)$metaOptions['autoplay'] : filter_var($defaults['autoplay'], FILTER_VALIDATE_BOOLEAN));
    $autoplayIntervalMs = array_key_exists('interval', $rawAtts) ? max(1000, intval($atts['interval'])) : (isset($metaOptions['interval']) ? max(1000, (int)$metaOptions['interval']) : max(1000, intval($defaults['interval'])));
    $areArrowsVisible = array_key_exists('arrows', $rawAtts) ? filter_var($atts['arrows'], FILTER_VALIDATE_BOOLEAN) : (isset($metaOptions['arrows']) ? (bool)$metaOptions['arrows'] : filter_var($defaults['arrows'], FILTER_VALIDATE_BOOLEAN));
    $areDotsVisible = array_key_exists('dots', $rawAtts) ? filter_var($atts['dots'], FILTER_VALIDATE_BOOLEAN) : (isset($metaOptions['dots']) ? (bool)$metaOptions['dots'] : filter_var($defaults['dots'], FILTER_VALIDATE_BOOLEAN));
    $isCaptionsVisible = array_key_exists('captions', $rawAtts) ? filter_var($atts['captions'], FILTER_VALIDATE_BOOLEAN) : (isset($metaOptions['captions']) ? (bool)$metaOptions['captions'] : filter_var($defaults['captions'], FILTER_VALIDATE_BOOLEAN));
    $transitionEffect = array_key_exists('effect', $rawAtts) ? (in_array($atts['effect'], array('slide','fade'), true) ? $atts['effect'] : 'slide') : (isset($metaOptions['effect']) ? $metaOptions['effect'] : $defaults['effect']);
    $extraClass = array_key_exists('class', $rawAtts) ? (string)$atts['class'] : (isset($metaOptions['class']) ? (string)$metaOptions['class'] : '');

    $slidesHtml = '';
    foreach ($attachmentIds as $index => $attachmentId) {
        // Build the image HTML with responsive srcset
        $imageHtml = wp_get_attachment_image(
            $attachmentId,
            'large',
            false,
            array(
                'class' => 'tis-image',
                'loading' => 'lazy',
                'decoding' => 'async',
                'aria-hidden' => 'true',
            )
        );

        if (!$imageHtml) {
            continue;
        }

        $captionText = '';
        if ($isCaptionsVisible) {
            $captionText = wp_get_attachment_caption($attachmentId);
        }

        $slidesHtml .= '<div class="tis-slide' . ($index === 0 ? ' is-active' : '') . '">';
        $slidesHtml .= $imageHtml;
        if ($isCaptionsVisible && !empty($captionText)) {
            $slidesHtml .= '<div class="tis-caption">' . esc_html($captionText) . '</div>';
        }
        $slidesHtml .= '</div>';
    }

    if ($slidesHtml === '') {
        return '';
    }

    // Unique ID for this slider instance
    $containerId = 'tis-' . uniqid();

    // Frontend options passed as data attribute
    $options = array(
        'autoplay' => $isAutoplayEnabled,
        'interval' => $autoplayIntervalMs,
        'arrows' => $areArrowsVisible,
        'dots' => $areDotsVisible,
        'effect' => $transitionEffect,
    );

    // Enqueue assets for this shortcode instance
    tis_enqueue_assets();

    $classes = trim('tis-slider is-' . $transitionEffect . ' ' . $extraClass);

    ob_start();
    ?>
    <div id="<?php echo esc_attr($containerId); ?>"
         class="<?php echo esc_attr($classes); ?>"
         data-tis-options='<?php echo wp_kses_data(wp_json_encode($options)); ?>'
         tabindex="0"
         aria-roledescription="carousel"
         aria-label="<?php echo esc_attr__('Image Slider', 'tong-image-slider'); ?>">
        <div class="tis-slider-viewport">
            <div class="tis-slider-track">
                <?php echo $slidesHtml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
        </div>
        <?php if ($areArrowsVisible) : ?>
            <button class="tis-arrow tis-prev" type="button" aria-label="<?php echo esc_attr__('Previous slide', 'tong-image-slider'); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <button class="tis-arrow tis-next" type="button" aria-label="<?php echo esc_attr__('Next slide', 'tong-image-slider'); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        <?php endif; ?>
        <?php if ($areDotsVisible) : ?>
            <div class="tis-dots" aria-hidden="true"></div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Register and enqueue assets.
 */
function tis_enqueue_assets()
{
    // Register first to allow dependency management if needed later
    wp_register_style(
        'tis-slider',
        TIS_PLUGIN_URL . 'assets/css/slider.css',
        array(),
        TIS_VERSION
    );
    wp_register_script(
        'tis-slider',
        TIS_PLUGIN_URL . 'assets/js/slider.js',
        array(),
        TIS_VERSION,
        true
    );

    wp_enqueue_style('tis-slider');
    wp_enqueue_script('tis-slider');
}


