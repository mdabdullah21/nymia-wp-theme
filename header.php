<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, user-scalable=yes">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    
    <!-- Preconnect & Preload Critical Assets for Performance -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="preload" href="<?php echo esc_url(get_stylesheet_uri()); ?>" as="style">
    <link rel="preload" href="<?php echo esc_url(get_template_directory_uri() . '/assets/images/aanur-logo.svg'); ?>" as="image" type="image/svg+xml">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
