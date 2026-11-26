<?php
/**
 * Template part for displaying regular page content
 */
global $post;
$is_first_page_or_dash = is_front_page() || is_home() || is_page('dashboard') || (isset($post) && (in_array($post->post_name, array('dashboard', 'home', 'frontpage')) || stripos($post->post_title, 'dashboard') !== false));
?>

<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
    <header class="entry-header">
        <?php the_title('<h1 class="entry-title">', '</h1>'); ?>
    </header>

    <div class="entry-content">
        <?php
        the_content();

        wp_link_pages(array(
            'before' => '<div class="page-links">' . esc_html__('Pages:', 'nymia'),
            'after'  => '</div>',
        ));
        ?>
    </div>

    <?php if ($is_first_page_or_dash): ?>
        <!-- ======================================== -->
        <!-- 1ST ROW: FEATURED SERVICES & GIGS -->
        <!-- ======================================== -->
        <div class="nymia-dash-first-page-services-wrap" style="margin-top: 24px;">
            <?php get_template_part('template-parts/dashboard-services-row'); ?>
        </div>
        <!-- ======================================== -->
        <!-- 2ND ROW: VERIFIED CLIENT REVIEWS CAROUSEL -->
        <!-- ======================================== -->
        <div style="margin-top: 24px;">
            <?php get_template_part('template-parts/reviews-carousel'); ?>
        </div>
    <?php endif; ?>
</article>
