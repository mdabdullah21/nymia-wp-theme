<?php
/**
 * ========================================
 * NYMIA THEME - FRONT PAGE TEMPLATE
 * ========================================
 * High-priority template for the site root/home page.
 * Displays the dark Nymia layout with left sidebar, top header,
 * 1st row of services showcase, dashboard feeds, and suggestions right sidebar.
 *
 * @package Nymia
 * @version 4.0.3
 */

get_header(); ?>

<!-- ======================================== -->
<!-- MAIN CONTAINER -->
<!-- ======================================== -->
<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-content-wrapper">
            <div class="nymia-content">
                <?php
                if (is_user_logged_in()) {
                    get_template_part('template-parts/dashboard');
                } else {
                    get_template_part('template-parts/landing-marketplace');
                }
                ?>
            </div>
            
            <?php get_template_part('template-parts/sidebar-right'); ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
