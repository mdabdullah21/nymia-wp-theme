<?php
/**
 * Standalone Reviews Embed Template
 * =================================
 * Rendered when accessing: /?nymia_embed=reviews
 * Used for embedding reviews in <iframe> tags on external websites.
 *
 * @package Nymia
 */

if (!defined('ABSPATH')) {
    exit;
}

$theme       = sanitize_text_field($_GET['theme'] ?? 'dark');
$layout      = sanitize_text_field($_GET['layout'] ?? 'carousel');
$featured    = isset($_GET['featured']) ? absint($_GET['featured']) : 1;
$limit       = min(50, max(1, absint($_GET['limit'] ?? 12)));
$gig_id      = absint($_GET['gig_id'] ?? 0);
$title       = sanitize_text_field($_GET['title'] ?? 'What Our Clients Say');

$api_params = array(
    'featured' => $featured,
    'limit'    => $limit,
);
if ($gig_id > 0) {
    $api_params['gig_id'] = $gig_id;
}

$api_url = add_query_arg($api_params, rest_url('nymia/v1/reviews'));
$widget_js = get_template_directory_uri() . '/assets/js/nymia-reviews-embed.js';
?>
<!DOCTYPE html>
<html lang="<?php bloginfo('language'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html($title); ?> - <?php bloginfo('name'); ?></title>
    <style>
        body {
            margin: 0;
            padding: 16px;
            background: <?php echo ($theme === 'light') ? '#f9fafb' : '#141418'; ?>;
            color: <?php echo ($theme === 'light') ? '#111827' : '#f3f4f6'; ?>;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            overflow-x: hidden;
        }
        * {
            box-sizing: border-box;
        }
    </style>
</head>
<body>
    <div id="nymia-reviews-widget" 
         data-api="<?php echo esc_url($api_url); ?>" 
         data-theme="<?php echo esc_attr($theme); ?>" 
         data-layout="<?php echo esc_attr($layout); ?>" 
         data-title="<?php echo esc_attr($title); ?>"></div>

    <script src="<?php echo esc_url($widget_js); ?>" async></script>
</body>
</html>
