<?php
/**
 * Template Name: Policies
 * Description: Policies and terms page template
 */

get_header();
$brand_name = get_bloginfo('name') ?: 'Aanur';
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-policies-container">
            <!-- Policies Header -->
            <div class="nymia-policies-header">
                <div class="nymia-policies-header-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    </svg>
                </div>
                <h1><?php esc_html_e('Policies & Terms', 'nymia'); ?></h1>
                <p class="nymia-policies-subtitle"><?php esc_html_e('Your privacy and trust matter to us. Please read our policies carefully.', 'nymia'); ?></p>
                <p class="nymia-policies-date"><?php esc_html_e('Last updated: January 15, 2024', 'nymia'); ?></p>
            </div>

            <!-- Policies Layout with Sidebar -->
            <div class="nymia-policies-layout">
                <!-- Left Sidebar Navigation -->
                <aside class="nymia-policies-sidebar">
                    <div class="nymia-policies-sidebar-sticky">
                        <a href="#privacy" class="nymia-policy-tab-item active" data-tab="privacy">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span><?php esc_html_e('Privacy Policy', 'nymia'); ?></span>
                        </a>
                        <a href="#terms" class="nymia-policy-tab-item" data-tab="terms">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14,2 14,8 20,8"></polyline>
                            </svg>
                            <span><?php esc_html_e('Terms of Service', 'nymia'); ?></span>
                        </a>
                        <a href="#cookies" class="nymia-policy-tab-item" data-tab="cookies">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M12 16v-4"></path>
                                <path d="M12 8h.01"></path>
                            </svg>
                            <span><?php esc_html_e('Cookie Policy', 'nymia'); ?></span>
                        </a>
                        <a href="#community" class="nymia-policy-tab-item" data-tab="community">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <span><?php esc_html_e('Community Guidelines', 'nymia'); ?></span>
                        </a>
                        <a href="#refund" class="nymia-policy-tab-item" data-tab="refund">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                            <span><?php esc_html_e('Refund & Escrow Policy', 'nymia'); ?></span>
                        </a>
                        <a href="#faq" class="nymia-policy-tab-item" data-tab="faq">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                                <line x1="12" y1="17" x2="12.01" y2="17"></line>
                            </svg>
                            <span><?php esc_html_e('FAQ & Help Center', 'nymia'); ?></span>
                        </a>
                    </div>
                </aside>

                <!-- Right Content Area -->
                <div class="nymia-policies-content">
                
                <!-- Privacy Policy -->
                <section id="privacy" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Privacy Policy', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('1. Information We Collect', 'nymia'); ?></h3>
                        <p>We collect information you provide directly to us, such as when you create an account, update your profile, upload content, or communicate with us. This includes your name, email address, username, and any other information you choose to provide.</p>

                        <h3><?php esc_html_e('2. How We Use Your Information', 'nymia'); ?></h3>
                        <p>We use the information we collect to provide, maintain, and improve our services, to develop new services, and to protect <?php echo esc_html($brand_name); ?> and our users. We also use this information to offer you tailored content and communications.</p>

                        <h3><?php esc_html_e('3. Information Sharing', 'nymia'); ?></h3>
                        <p>We do not share your personal information with companies, organizations, or individuals outside of <?php echo esc_html($brand_name); ?> except in the following cases: with your consent, for legal reasons, or to protect rights and safety.</p>

                        <h3><?php esc_html_e('4. Data Security', 'nymia'); ?></h3>
                        <p>We work hard to protect <?php echo esc_html($brand_name); ?> and our users from unauthorized access to or unauthorized alteration, disclosure, or destruction of information we hold. We encrypt many of our services using SSL and review our information collection practices regularly.</p>

                        <h3><?php esc_html_e('5. Your Rights', 'nymia'); ?></h3>
                        <p>You have the right to access, update, or delete your personal information at any time. You can do this by logging into your account settings or by contacting us directly.</p>
                    </div>
                </section>

                <!-- Terms of Service -->
                <section id="terms" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14,2 14,8 20,8"></polyline>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Terms of Service', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('1. Acceptance of Terms', 'nymia'); ?></h3>
                        <p>By accessing and using <?php echo esc_html($brand_name); ?>, you accept and agree to be bound by the terms and provision of this agreement. If you do not agree to these terms, please do not use our services.</p>

                        <h3><?php esc_html_e('2. User Accounts', 'nymia'); ?></h3>
                        <p>You are responsible for maintaining the confidentiality of your account and password. You agree to accept responsibility for all activities that occur under your account or password.</p>

                        <h3><?php esc_html_e('3. Content Guidelines', 'nymia'); ?></h3>
                        <p>You are responsible for the content you upload to <?php echo esc_html($brand_name); ?>. You must not upload content that is illegal, offensive, or infringes on the rights of others. We reserve the right to remove any content that violates these terms.</p>

                        <h3><?php esc_html_e('4. Intellectual Property', 'nymia'); ?></h3>
                        <p>All content on <?php echo esc_html($brand_name); ?>, including text, graphics, logos, and software, is the property of <?php echo esc_html($brand_name); ?> or its content suppliers and is protected by copyright laws.</p>

                        <h3><?php esc_html_e('5. Termination', 'nymia'); ?></h3>
                        <p>We may terminate or suspend your account and access to our services immediately, without prior notice or liability, for any reason, including if you breach the Terms of Service.</p>
                    </div>
                </section>

                <!-- Cookie Policy -->
                <section id="cookies" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M12 16v-4"></path>
                            <path d="M12 8h.01"></path>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Cookie Policy', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('1. What Are Cookies', 'nymia'); ?></h3>
                        <p>Cookies are small text files that are placed on your computer or mobile device when you visit our website. They help us provide you with a better experience and allow certain features to work.</p>

                        <h3><?php esc_html_e('2. How We Use Cookies', 'nymia'); ?></h3>
                        <p>We use cookies for authentication, preferences, analytics, and advertising. Essential cookies are necessary for the website to function, while optional cookies enhance your experience.</p>

                        <h3><?php esc_html_e('3. Types of Cookies We Use', 'nymia'); ?></h3>
                        <p><strong>Essential Cookies:</strong> Required for the website to function properly.<br>
                        <strong>Analytics Cookies:</strong> Help us understand how visitors use our website.<br>
                        <strong>Preference Cookies:</strong> Remember your settings and preferences.<br>
                        <strong>Marketing Cookies:</strong> Track your online activity to help advertisers deliver more relevant content.</p>

                        <h3><?php esc_html_e('4. Managing Cookies', 'nymia'); ?></h3>
                        <p>Most web browsers allow you to control cookies through their settings. However, if you limit the ability of websites to set cookies, you may impact your overall user experience.</p>
                    </div>
                </section>

                <!-- Community Guidelines -->
                <section id="community" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Community Guidelines', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('1. Be Respectful', 'nymia'); ?></h3>
                        <p>Treat everyone with respect. No harassment, bullying, or hate speech. We believe in creating a safe and welcoming environment for all users.</p>

                        <h3><?php esc_html_e('2. Share Authentic Content', 'nymia'); ?></h3>
                        <p>Only share content that you have created or have the right to share. Respect intellectual property rights and give credit where it's due.</p>

                        <h3><?php esc_html_e('3. Protect Privacy', 'nymia'); ?></h3>
                        <p>Don't share private information about yourself or others without permission. This includes phone numbers, addresses, and other personal details.</p>

                        <h3><?php esc_html_e('4. Report Violations', 'nymia'); ?></h3>
                        <p>If you see content that violates our guidelines, please report it. We review all reports and take appropriate action to maintain a positive community.</p>

                        <h3><?php esc_html_e('5. Collaborate & Build', 'nymia'); ?></h3>
                        <p>Aanur is a marketplace to discover, create, and collaborate on professional digital services and content. Engage with the community, support creators, and grow together!</p>
                    </div>
                </section>

                <!-- Refund & Escrow Policy -->
                <section id="refund" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Refund & Escrow Buyer Protection Policy', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('1. Escrow Buyer Protection', 'nymia'); ?></h3>
                        <p>All client payments on Aanur are held safely in Escrow during project execution. The creator receives payout only after the client inspects and approves the delivered work.</p>

                        <h3><?php esc_html_e('2. Order Cancellations & Refunds', 'nymia'); ?></h3>
                        <p>Clients are entitled to cancel and receive a 100% refund if a creator fails to meet the agreed turnaround deadline or if work does not match package requirements after requested revisions.</p>

                        <h3><?php esc_html_e('3. Dispute Mediation', 'nymia'); ?></h3>
                        <p>In the rare event of a dispute, Aanur support arbitrates the order fairly based on chat history, package scope, and submitted files to ensure both parties are protected.</p>
                    </div>
                </section>

                <!-- Frequently Asked Questions -->
                <section id="faq" class="nymia-policy-section">
                    <div class="nymia-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <h2><?php esc_html_e('Help Center & Frequently Asked Questions', 'nymia'); ?></h2>
                    
                    <div class="nymia-policy-text">
                        <h3><?php esc_html_e('How do I order a service or gig?', 'nymia'); ?></h3>
                        <p>Browse through the Services catalog or featured gigs on the homepage. Select the package tier (Basic, Standard, or Premium) that fits your needs and proceed to checkout.</p>

                        <h3><?php esc_html_e('Can I get a custom quote for my project?', 'nymia'); ?></h3>
                        <p>Yes. You can message any seller or sales representative to discuss your unique project scope and receive a custom offer directly in chat.</p>

                        <h3><?php esc_html_e('How do I become a seller?', 'nymia'); ?></h3>
                        <p>Sign in or register an account, click the 'Become a Creator' button, and submit your profile details and skill portfolio for quick verification.</p>
                    </div>
                </section>

                </div>
            </div>

            <!-- Contact Section -->
            <div id="contact" class="nymia-policies-contact">
                <div class="nymia-policies-contact-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                </div>
                <h3><?php esc_html_e('Questions About Our Policies or Need Help?', 'nymia'); ?></h3>
                <p><?php esc_html_e('If you have any questions or require assistance, please contact our support team at:', 'nymia'); ?></p>
                <?php 
                $admin_email = get_option('admin_email', 'aanursoft@gmail.com');
                $contact_email = (strpos($admin_email, 'aanur') !== false) ? $admin_email : 'aanursoft@gmail.com';
                ?>
                <a href="mailto:<?php echo esc_attr($contact_email); ?>" class="nymia-contact-email"><?php echo esc_html($contact_email); ?></a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.nymia-policy-tab-item');
    const sections = document.querySelectorAll('.nymia-policy-section');
    
    // Handle tab click
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Scroll to section
            const targetId = this.getAttribute('href').substring(1);
            const targetSection = document.getElementById(targetId);
            
            if (targetSection) {
                const offset = 100;
                const elementPosition = targetSection.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - offset;
                
                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Update active tab on scroll
    let ticking = false;
    
    window.addEventListener('scroll', function() {
        if (!ticking) {
            window.requestAnimationFrame(function() {
                updateActiveTab();
                ticking = false;
            });
            ticking = true;
        }
    });
    
    function updateActiveTab() {
        let currentSection = '';
        
        sections.forEach(section => {
            const sectionTop = section.offsetTop - 150;
            const sectionBottom = sectionTop + section.offsetHeight;
            
            if (window.pageYOffset >= sectionTop && window.pageYOffset < sectionBottom) {
                currentSection = section.getAttribute('id');
            }
        });
        
        if (currentSection) {
            tabs.forEach(tab => {
                tab.classList.remove('active');
                if (tab.getAttribute('href') === '#' + currentSection) {
                    tab.classList.add('active');
                }
            });
        }
    }
    
    // Initial check
    updateActiveTab();
    
    // Check initial hash
    if (window.location.hash) {
        const hashEl = document.querySelector(window.location.hash);
        if (hashEl) {
            setTimeout(function() {
                const offset = 100;
                const offsetPosition = hashEl.getBoundingClientRect().top + window.pageYOffset - offset;
                window.scrollTo({ top: offsetPosition, behavior: 'smooth' });
            }, 150);
        }
    }
});
</script>

<?php get_footer(); ?>

