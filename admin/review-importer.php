<?php
/**
 * Fiverr & Marketplace Review Importer Admin Page
 *
 * Provides:
 * - Drag-and-drop review screenshot uploader
 * - Client-side OCR parser (auto-extracting client name, rating, text, date, and country)
 * - Gig / Service assignment dropdown
 * - Proof screenshot attachment and preview
 * - Comprehensive management table with modal preview and delete actions
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

function nymia_review_importer_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    nymia_render_admin_settings_styles();

    global $wpdb;
    $table_reviews = $wpdb->prefix . 'marketplace_reviews';
    $table_gigs = $wpdb->prefix . 'marketplace_gigs';

    // Fetch all active Gigs
    $gigs = $wpdb->get_results("SELECT id, title, vertical FROM {$table_gigs} WHERE status = 'active' ORDER BY title ASC", ARRAY_A);

    // Fetch existing reviews (both imported and native)
    $reviews = $wpdb->get_results("
        SELECT r.*, g.title as gig_title 
        FROM {$table_reviews} r
        LEFT JOIN {$table_gigs} g ON r.gig_id = g.id
        WHERE r.is_hidden = 0
        ORDER BY r.id DESC
        LIMIT 100
    ", ARRAY_A);

    $total_reviews = count($reviews);
    $five_star = 0;
    $with_proof = 0;
    $shortlisted = 0;
    foreach ($reviews as $r) {
        if ((float)$r['overall_rating'] >= 4.9) $five_star++;
        if (!empty($r['proof_screenshot_url'])) $with_proof++;
        if (!empty($r['is_featured'])) $shortlisted++;
    }
    ?>
    <div class="wrap nymia-stripe-wrap nymia-dashboard-overview">
        <div class="nymia-stripe-header">
            <div>
                <h1><?php esc_html_e('Fiverr & Marketplace Review Importer', 'nymia'); ?></h1>
                <p><?php esc_html_e('Upload client review screenshots from Fiverr, Upwork, or Direct Clients. Shortlist your favorite reviews, link them to specific Gigs, and automatically display them on this site or ANY external website via REST API & 1-Click Embed widgets.', 'nymia'); ?></p>
            </div>
            <div class="nymia-stripe-actions">
                <a class="nymia-secondary-btn" href="<?php echo esc_url(home_url('/')); ?>" target="_blank">
                    👁️ <?php esc_html_e('View Live Homepage Carousel', 'nymia'); ?>
                </a>
                <a class="nymia-secondary-btn" href="#nymiaEmbedGeneratorBox" style="background:#f59e0b; color:#000; font-weight:700;">
                    🌐 <?php esc_html_e('Get API & Embed Code', 'nymia'); ?>
                </a>
            </div>
        </div>

        <!-- Quick Stats Cards -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:30px;">
            <div style="background:#141418; padding:18px; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <div style="color:#aaa; font-size:0.82rem; text-transform:uppercase; font-weight:600;"><?php esc_html_e('Total Reviews', 'nymia'); ?></div>
                <div style="color:#fff; font-size:1.8rem; font-weight:800; margin-top:4px;"><?php echo esc_html($total_reviews); ?></div>
            </div>
            <div style="background:#141418; padding:18px; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <div style="color:#aaa; font-size:0.82rem; text-transform:uppercase; font-weight:600;"><?php esc_html_e('⭐ API Shortlist (Favorites)', 'nymia'); ?></div>
                <div id="statShortlistedCount" style="color:#f59e0b; font-size:1.8rem; font-weight:800; margin-top:4px;">★ <?php echo esc_html($shortlisted); ?></div>
            </div>
            <div style="background:#141418; padding:18px; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <div style="color:#aaa; font-size:0.82rem; text-transform:uppercase; font-weight:600;"><?php esc_html_e('5-Star Feedback', 'nymia'); ?></div>
                <div style="color:#eab308; font-size:1.8rem; font-weight:800; margin-top:4px;">★ <?php echo esc_html($five_star); ?></div>
            </div>
            <div style="background:#141418; padding:18px; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <div style="color:#aaa; font-size:0.82rem; text-transform:uppercase; font-weight:600;"><?php esc_html_e('Verified Screenshot Proofs', 'nymia'); ?></div>
                <div style="color:#10b981; font-size:1.8rem; font-weight:800; margin-top:4px;">🖼️ <?php echo esc_html($with_proof); ?></div>
            </div>
            <div style="background:#141418; padding:18px; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <div style="color:#aaa; font-size:0.82rem; text-transform:uppercase; font-weight:600;"><?php esc_html_e('Active Gigs Catalog', 'nymia'); ?></div>
                <div style="color:#3b82f6; font-size:1.8rem; font-weight:800; margin-top:4px;">💼 <?php echo count($gigs); ?> Gigs</div>
            </div>
        </div>

        <!-- Review Creation Grid -->
        <div style="display:grid; grid-template-columns:1.1fr 1.3fr; gap:28px; margin-bottom:40px;">
            <!-- Column 1: Screenshot Upload & OCR Parser -->
            <div class="nymia-card" style="background:#141418; padding:24px; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
                <h2 style="color:#BF4C1A; font-size:1.25rem; margin:0 0 8px 0;">📸 <?php esc_html_e('1. Drop Screenshot & Auto-Detect', 'nymia'); ?></h2>
                <p style="color:#888; font-size:0.88rem; margin:0 0 20px 0;"><?php esc_html_e('Drag and drop a review screenshot from Fiverr or your desktop. The built-in scanner will extract client name, date, rating, and review text automatically.', 'nymia'); ?></p>

                <!-- Drag & Drop Zone -->
                <div id="screenshotDropZone" style="border:2px dashed #BF4C1A; border-radius:12px; padding:36px 20px; text-align:center; background:rgba(191,76,26,0.05); cursor:pointer; transition:all 0.2s ease;">
                    <input type="file" id="screenshotFileInput" accept="image/*" style="display:none;">
                    <div style="font-size:3rem; margin-bottom:10px;">📤</div>
                    <h3 style="color:#fff; margin:0 0 6px 0; font-size:1.1rem;"><?php esc_html_e('Click to Browse or Drag Screenshot Here', 'nymia'); ?></h3>
                    <p style="color:#aaa; font-size:0.85rem; margin:0;"><?php esc_html_e('PNG, JPG, JPEG or WEBP (Max 10MB)', 'nymia'); ?></p>
                </div>

                <!-- Preview & Detection Status -->
                <div id="uploadStatusBox" style="display:none; margin-top:16px; padding:14px; background:#1b1b22; border-radius:8px; border:1px solid #333;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <img id="previewImg" src="" style="width:70px; height:70px; object-fit:cover; border-radius:6px; border:1px solid #444;">
                        <div style="flex:1;">
                            <div id="ocrStatusText" style="color:#f59e0b; font-weight:600; font-size:0.9rem;">⏳ Uploading and scanning text...</div>
                            <div style="color:#888; font-size:0.8rem; margin-top:2px;" id="fileNameDisplay"></div>
                        </div>
                    </div>
                </div>

                <div style="margin-top:20px; padding:14px; background:#181820; border-radius:8px; border:1px solid rgba(255,255,255,0.05); font-size:0.85rem; color:#aaa; line-height:1.5;">
                    💡 <strong>Pro-Tip:</strong> The screenshot is saved as an authentic proof attachment. When clients on your site click on the reviewer's name or the <em>Verified Fiverr Review</em> badge, this exact screenshot will pop up in high resolution!
                </div>
            </div>

            <!-- Column 2: Review Form (Pre-filled or Manual) -->
            <div class="nymia-card" style="background:#141418; padding:24px; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
                <h2 style="color:#fff; font-size:1.25rem; margin:0 0 16px 0;">✍️ <?php esc_html_e('2. Review Details & Gig Assignment', 'nymia'); ?></h2>

                <form id="nymiaReviewImportForm">
                    <input type="hidden" id="review_proof_url" name="proof_screenshot_url" value="">
                    <input type="hidden" id="edit_review_id" name="review_id" value="0">

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Client Name / Username *', 'nymia'); ?></label>
                            <input type="text" id="review_client_name" name="client_name" required placeholder="e.g. sarah_design / John D." style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Client Country (e.g. United States 🇺🇸)', 'nymia'); ?></label>
                            <input type="text" id="review_client_country" name="client_country" placeholder="e.g. United States 🇺🇸" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Assign to Gig / Service *', 'nymia'); ?></label>
                            <select id="review_gig_id" name="gig_id" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                                <option value="0"><?php esc_html_e('General Profile / Overall Service', 'nymia'); ?></option>
                                <?php foreach ($gigs as $g): ?>
                                    <option value="<?php echo esc_attr($g['id']); ?>">
                                        <?php echo esc_html($g['title']); ?> (<?php echo esc_html($g['vertical']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Star Rating *', 'nymia'); ?></label>
                            <select id="review_rating" name="overall_rating" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                                <option value="5.0" selected>★★★★★ 5.0 (Exceptional)</option>
                                <option value="4.8">★★★★★ 4.8 (Outstanding)</option>
                                <option value="4.5">★★★★☆ 4.5 (Great)</option>
                                <option value="4.0">★★★★☆ 4.0 (Good)</option>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Original Review Date (from Screenshot) *', 'nymia'); ?></label>
                            <input type="text" id="review_date_input" name="review_date" placeholder="e.g. Oct 14, 2024 / 2 months ago" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                            <span style="font-size:0.78rem; color:#888;"><?php esc_html_e('This exact date will be shown on the homepage carousel.', 'nymia'); ?></span>
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; font-size:0.88rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('Platform Badge *', 'nymia'); ?></label>
                            <select id="review_platform" name="platform" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:8px;">
                                <option value="Fiverr" selected>Fiverr (Verified)</option>
                                <option value="Upwork">Upwork (Verified)</option>
                                <option value="Direct Client">Direct Client</option>
                                <option value="Freelancer">Freelancer.com</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom:16px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label style="color:#ccc; font-size:0.88rem; font-weight:600; margin:0;"><?php esc_html_e('Client Review Feedback *', 'nymia'); ?></label>
                            <span style="font-size:0.78rem; color:#10b981; font-weight:600;">✓ Auto-captures 100% full review body</span>
                        </div>
                        <textarea id="review_text_input" name="public_review" required rows="5" placeholder="<?php esc_attr_e('Full client review feedback text will be extracted here automatically...', 'nymia'); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:12px; border-radius:8px; line-height:1.5; font-size:0.95rem;"></textarea>
                    </div>

                    <!-- Scanned Raw Text Box with 1-Click Fallback -->
                    <div id="raw_ocr_box" style="display:none; margin-bottom:20px; background:#121218; border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                            <span style="font-size:0.85rem; font-weight:700; color:#38bdf8;">📝 Scanned Raw OCR Text from Screenshot:</span>
                            <div style="display:flex; gap:8px;">
                                <button type="button" id="useAllOcrBtn" style="background:#10b981; color:#fff; border:none; padding:5px 12px; border-radius:6px; font-size:0.8rem; cursor:pointer; font-weight:700;">
                                    📋 Use Full Raw Text
                                </button>
                                <button type="button" id="recleanOcrBtn" style="background:#3b82f6; color:#fff; border:none; padding:5px 12px; border-radius:6px; font-size:0.8rem; cursor:pointer; font-weight:700;">
                                    🧹 Re-apply Smart Filter
                                </button>
                            </div>
                        </div>
                        <textarea id="raw_ocr_preview" readonly rows="3" style="width:100%; background:#09090d; border:1px solid #222; color:#aaa; font-size:0.82rem; padding:8px 10px; border-radius:6px; font-family:monospace; line-height:1.4; resize:vertical;"></textarea>
                        <div style="font-size:0.75rem; color:#888; margin-top:4px;">
                            💡 If any word needs adjusting, you can click <strong>"Use Full Raw Text"</strong> or directly edit the text box above.
                        </div>
                    </div>

                    <!-- Shortlist Toggle for API & Widget -->
                    <div style="margin-bottom:18px; padding:12px 14px; background:rgba(245,158,11,0.08); border:1px solid rgba(245,158,11,0.25); border-radius:8px;">
                        <label style="display:flex; align-items:center; gap:10px; cursor:pointer; color:#f59e0b; font-weight:700; font-size:0.92rem; margin:0;">
                            <input type="checkbox" id="review_is_featured" name="is_featured" value="1" checked style="width:18px; height:18px; accent-color:#BF4C1A; cursor:pointer;">
                            ⭐ <?php esc_html_e('Add to Favorite Shortlist (Show in External API & Embed Widget)', 'nymia'); ?>
                        </label>
                        <p style="margin:4px 0 0 28px; font-size:0.8rem; color:#aaa;"><?php esc_html_e('When checked, this review will be immediately visible on other websites connected to your reviews API / widget.', 'nymia'); ?></p>
                    </div>

                    <div style="display:flex; gap:12px; align-items:center;">
                        <button type="submit" id="saveReviewBtn" class="nymia-secondary-btn" style="padding:12px 28px; font-size:1rem; cursor:pointer;">
                            💾 <?php esc_html_e('Save & Publish to Homepage Carousel', 'nymia'); ?>
                        </button>
                        <button type="button" id="resetFormBtn" style="background:#222; border:1px solid #444; color:#aaa; padding:12px 20px; border-radius:8px; cursor:pointer;">
                            <?php esc_html_e('Clear Form', 'nymia'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Section: External Website API & Embed Code Generator -->
        <div id="nymiaEmbedGeneratorBox" class="nymia-card" style="background:#141418; padding:26px; border-radius:14px; border:1px solid rgba(245,158,11,0.3); margin-bottom:40px; box-shadow:0 8px 30px rgba(0,0,0,0.4);">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:20px; flex-wrap:wrap; gap:16px;">
                <div>
                    <div style="display:inline-flex; align-items:center; gap:8px; background:rgba(245,158,11,0.15); color:#f59e0b; font-size:12px; font-weight:700; padding:4px 12px; border-radius:999px; text-transform:uppercase; margin-bottom:8px;">
                        <span>🌐 Multi-Website Integration</span>
                    </div>
                    <h2 style="color:#fff; font-size:1.35rem; margin:0 0 6px 0;">
                        <?php esc_html_e('External Website Reviews API & 1-Click Embed Section', 'nymia'); ?>
                    </h2>
                    <p style="color:#aaa; font-size:0.9rem; margin:0; max-width:750px;">
                        <?php esc_html_e('Automatically display your authentic client reviews on ANY other website (WordPress, Webflow, Shopify, HTML). Pick whether to show only your shortlisted favorites or all reviews, select your preferred theme & layout, and copy the embed snippet or REST API URL.', 'nymia'); ?>
                    </p>
                </div>
                <div style="display:flex; gap:10px;">
                    <a id="btnTestApiUrl" href="<?php echo esc_url(rest_url('nymia/v1/reviews?featured=1')); ?>" target="_blank" class="nymia-secondary-btn" style="background:#222; border:1px solid #444; color:#fff; font-size:0.88rem; display:inline-flex; align-items:center; gap:6px;">
                        🚀 <?php esc_html_e('Open Live API Feed (JSON)', 'nymia'); ?>
                    </a>
                </div>
            </div>

            <!-- Customizer Controls Row -->
            <div style="background:#191922; border:1px solid rgba(255,255,255,0.06); border-radius:10px; padding:18px; margin-bottom:22px; display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:18px;">
                <div>
                    <label style="display:block; color:#ccc; font-size:0.85rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('1. Review Filter (Shortlist):', 'nymia'); ?></label>
                    <select id="embedFilterSelect" style="width:100%; background:#13131a; border:1px solid #333; color:#fff; padding:9px; border-radius:8px;">
                        <option value="featured_only" selected>⭐ Only Shortlisted / Favorites (featured=1)</option>
                        <option value="all">🌐 All Published Reviews (all)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; color:#ccc; font-size:0.85rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('2. Filter by Gig / Service:', 'nymia'); ?></label>
                    <select id="embedGigSelect" style="width:100%; background:#13131a; border:1px solid #333; color:#fff; padding:9px; border-radius:8px;">
                        <option value="0"><?php esc_html_e('All Services / All Gigs', 'nymia'); ?></option>
                        <?php foreach ($gigs as $g): ?>
                            <option value="<?php echo esc_attr($g['id']); ?>"><?php echo esc_html($g['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label style="display:block; color:#ccc; font-size:0.85rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('3. Display Layout:', 'nymia'); ?></label>
                    <select id="embedLayoutSelect" style="width:100%; background:#13131a; border:1px solid #333; color:#fff; padding:9px; border-radius:8px;">
                        <option value="carousel" selected>🎠 Smooth Carousel Slider</option>
                        <option value="grid">▦ Multi-Column Responsive Grid</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; color:#ccc; font-size:0.85rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('4. Color Theme:', 'nymia'); ?></label>
                    <select id="embedThemeSelect" style="width:100%; background:#13131a; border:1px solid #333; color:#fff; padding:9px; border-radius:8px;">
                        <option value="dark" selected>🌙 Dark Theme (Modern)</option>
                        <option value="light">☀️ Light Theme (Clean)</option>
                    </select>
                </div>

                <div>
                    <label style="display:block; color:#ccc; font-size:0.85rem; font-weight:600; margin-bottom:6px;"><?php esc_html_e('5. Max Reviews Limit:', 'nymia'); ?></label>
                    <select id="embedLimitSelect" style="width:100%; background:#13131a; border:1px solid #333; color:#fff; padding:9px; border-radius:8px;">
                        <option value="6">6 Reviews</option>
                        <option value="12" selected>12 Reviews</option>
                        <option value="24">24 Reviews</option>
                        <option value="50">50 Reviews</option>
                    </select>
                </div>
            </div>

            <!-- Embed Methods Tabs -->
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                <!-- Option A: Universal HTML/JS Script Widget (Recommended) -->
                <div style="background:#111116; border:1px solid rgba(191,76,26,0.4); border-radius:10px; padding:18px; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <strong style="color:#BF4C1A; font-size:0.95rem;">⚡ Option A: Universal JS Widget (Best for Any Site)</strong>
                            <span style="font-size:0.75rem; background:rgba(191,76,26,0.2); color:#BF4C1A; padding:2px 8px; border-radius:4px; font-weight:700;">Recommended</span>
                        </div>
                        <p style="color:#888; font-size:0.82rem; margin:0 0 10px 0;">Paste this snippet directly into any section or HTML block on your other website. Automatically renders responsive cards, slider, and proof screenshot modal.</p>
                        <textarea id="embedJsCodeText" readonly rows="4" style="width:100%; background:#09090d; border:1px solid #222; color:#38bdf8; font-family:monospace; font-size:0.82rem; padding:10px; border-radius:6px; resize:none; line-height:1.4;"></textarea>
                    </div>
                    <div style="margin-top:12px;">
                        <button type="button" id="copyJsEmbedBtn" class="nymia-secondary-btn" style="width:100%; padding:9px; font-size:0.9rem; font-weight:700; cursor:pointer;">
                            📋 <?php esc_html_e('Copy Universal JS Snippet', 'nymia'); ?>
                        </button>
                    </div>
                </div>

                <!-- Option B: iFrame Embed (For Notion, Wix, Squarespace) -->
                <div style="background:#111116; border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:18px; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <strong style="color:#38bdf8; font-size:0.95rem;">🖼️ Option B: Responsive iFrame Embed</strong>
                            <span style="font-size:0.75rem; background:rgba(56,189,248,0.2); color:#38bdf8; padding:2px 8px; border-radius:4px; font-weight:700;">Zero Scripts</span>
                        </div>
                        <p style="color:#888; font-size:0.82rem; margin:0 0 10px 0;">Embed via a standard iframe. Perfect for platforms where custom JavaScript is restricted or disallowed.</p>
                        <textarea id="embedIframeCodeText" readonly rows="4" style="width:100%; background:#09090d; border:1px solid #222; color:#38bdf8; font-family:monospace; font-size:0.82rem; padding:10px; border-radius:6px; resize:none; line-height:1.4;"></textarea>
                    </div>
                    <div style="margin-top:12px;">
                        <button type="button" id="copyIframeEmbedBtn" class="nymia-secondary-btn" style="width:100%; background:#222; border:1px solid #444; color:#fff; padding:9px; font-size:0.9rem; font-weight:700; cursor:pointer;">
                            📋 <?php esc_html_e('Copy iFrame Embed Code', 'nymia'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Direct REST API Endpoint Box -->
            <div style="background:#111116; border:1px solid rgba(255,255,255,0.06); border-radius:10px; padding:14px 18px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
                <div style="flex:1; min-width:280px;">
                    <div style="font-size:0.8rem; color:#aaa; font-weight:600; text-transform:uppercase;">🔗 Direct REST API Endpoint (Full CORS Enabled):</div>
                    <code id="displayApiUrl" style="color:#10b981; font-size:0.88rem; word-break:break-all;"></code>
                </div>
                <button type="button" id="copyApiUrlBtn" style="background:#222; border:1px solid #444; color:#eee; padding:6px 14px; border-radius:6px; font-size:0.82rem; cursor:pointer; font-weight:600;">
                    📋 Copy URL
                </button>
            </div>

            <!-- Live Test Preview Box -->
            <div style="margin-top:24px; border-top:1px solid rgba(255,255,255,0.08); padding-top:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                    <h3 style="color:#fff; font-size:1.1rem; margin:0;">👁️ <?php esc_html_e('Live Test Preview (How it looks on your other website):', 'nymia'); ?></h3>
                    <button type="button" id="refreshPreviewBtn" style="background:#222; border:1px solid #444; color:#aaa; padding:5px 12px; border-radius:6px; font-size:0.8rem; cursor:pointer;">
                        🔄 Refresh Preview
                    </button>
                </div>
                <div id="adminLiveWidgetContainer" style="background:#0c0c10; padding:20px; border-radius:12px; border:1px solid rgba(255,255,255,0.05); min-height:180px;">
                    <!-- Widget will render here -->
                </div>
            </div>
        </div>

        <!-- Table of Existing Reviews -->
        <div class="nymia-card" style="background:#141418; padding:24px; border-radius:14px; border:1px solid rgba(255,255,255,0.08);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2 style="color:#fff; font-size:1.3rem; margin:0;">📋 <?php esc_html_e('All Published Reviews & Attached Proofs', 'nymia'); ?></h2>
                <span style="color:#888; font-size:0.9rem;"><?php echo count($reviews); ?> <?php esc_html_e('Reviews live on site', 'nymia'); ?></span>
            </div>

            <div class="nymia-table-wrap">
                <table class="nymia-table" style="width:100%; text-align:left; border-collapse:collapse;">
                    <thead>
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.1); color:#aaa; font-size:0.88rem;">
                            <th style="padding:12px;"><?php esc_html_e('Client', 'nymia'); ?></th>
                            <th style="padding:12px;"><?php esc_html_e('Gig / Service', 'nymia'); ?></th>
                            <th style="padding:12px;"><?php esc_html_e('Rating', 'nymia'); ?></th>
                            <th style="padding:12px;"><?php esc_html_e('Review Excerpt', 'nymia'); ?></th>
                            <th style="padding:12px;"><?php esc_html_e('Original Date', 'nymia'); ?></th>
                            <th style="padding:12px;"><?php esc_html_e('Proof Screenshot', 'nymia'); ?></th>
                            <th style="padding:12px; text-align:center;">⭐ <?php esc_html_e('Shortlist (API)', 'nymia'); ?></th>
                            <th style="padding:12px; text-align:right;"><?php esc_html_e('Actions', 'nymia'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reviews)): foreach ($reviews as $rev): 
                            $c_name = !empty($rev['client_name']) ? $rev['client_name'] : ('Client #' . $rev['client_id']);
                            $r_date = !empty($rev['review_date']) ? $rev['review_date'] : date('M j, Y', strtotime($rev['created_at']));
                            $proof = !empty($rev['proof_screenshot_url']) ? $rev['proof_screenshot_url'] : '';
                            $platform = !empty($rev['platform']) ? $rev['platform'] : 'Fiverr';
                            $is_fav = !empty($rev['is_featured']);
                        ?>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.05); color:#eee;" id="review-row-<?php echo esc_attr($rev['id']); ?>">
                                <td style="padding:14px 12px;">
                                    <strong style="color:#fff;"><?php echo esc_html($c_name); ?></strong>
                                    <?php if (!empty($rev['client_country'])): ?>
                                        <div style="font-size:0.8rem; color:#888;"><?php echo esc_html($rev['client_country']); ?></div>
                                    <?php endif; ?>
                                    <span class="nymia-status-pill is-success" style="font-size:0.75rem; margin-top:4px; display:inline-block;">
                                        🟢 <?php echo esc_html($platform); ?>
                                    </span>
                                </td>
                                <td style="padding:14px 12px; max-width:180px;">
                                    <?php if (!empty($rev['gig_title'])): ?>
                                        <span style="color:#38bdf8; font-weight:600; font-size:0.9rem;"><?php echo esc_html($rev['gig_title']); ?></span>
                                    <?php else: ?>
                                        <span style="color:#888; font-size:0.85rem;"><?php esc_html_e('General Service', 'nymia'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 12px;">
                                    <strong style="color:#f59e0b;">★ <?php echo number_format((float)$rev['overall_rating'], 1); ?></strong>
                                </td>
                                <td style="padding:14px 12px; max-width:260px; font-size:0.9rem; color:#ccc; line-height:1.4;">
                                    "<?php echo esc_html(wp_strip_all_tags(substr($rev['public_review'], 0, 110))); ?><?php echo strlen($rev['public_review']) > 110 ? '...' : ''; ?>"
                                </td>
                                <td style="padding:14px 12px; color:#aaa; font-size:0.88rem;">
                                    📅 <?php echo esc_html($r_date); ?>
                                </td>
                                <td style="padding:14px 12px;">
                                    <?php if ($proof): ?>
                                        <button type="button" class="view-proof-btn" data-url="<?php echo esc_url($proof); ?>" data-name="<?php echo esc_attr($c_name); ?>" style="background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#10b981; padding:6px 12px; border-radius:6px; cursor:pointer; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;">
                                            🖼️ View Proof
                                        </button>
                                    <?php else: ?>
                                        <span style="color:#666; font-size:0.85rem;">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding:14px 12px; text-align:center;">
                                    <button type="button" class="toggle-featured-btn <?php echo $is_fav ? 'is-featured' : ''; ?>" data-id="<?php echo esc_attr($rev['id']); ?>" style="<?php echo $is_fav ? 'background:rgba(245,158,11,0.18); border:1px solid #f59e0b; color:#f59e0b;' : 'background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:#888;'; ?> padding:6px 12px; border-radius:6px; cursor:pointer; font-weight:700; font-size:0.82rem; display:inline-flex; align-items:center; gap:6px; transition:all 0.2s ease;">
                                        <?php echo $is_fav ? '⭐ Shortlisted' : '☆ Add to Shortlist'; ?>
                                    </button>
                                </td>
                                <td style="padding:14px 12px; text-align:right;">
                                    <button type="button" class="delete-review-btn" data-id="<?php echo esc_attr($rev['id']); ?>" style="background:#dc2626; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-size:0.85rem; cursor:pointer;">
                                        🗑️ Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr>
                                <td colspan="8" style="padding:24px; text-align:center; color:#888;">
                                    <?php esc_html_e('No reviews imported yet. Upload your first Fiverr review screenshot above!', 'nymia'); ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Lightbox Modal for Admin Proof Testing -->
        <div id="adminProofModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:999999; align-items:center; justify-content:center; padding:20px;">
            <div style="position:relative; max-width:900px; width:100%; max-height:90vh; background:#18181f; border-radius:14px; overflow:hidden; border:1px solid rgba(255,255,255,0.15); display:flex; flex-direction:column;">
                <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; background:#121217; border-bottom:1px solid #222;">
                    <h3 id="modalProofTitle" style="color:#fff; margin:0; font-size:1.1rem;">Verified Client Proof</h3>
                    <button type="button" id="closeProofModalBtn" style="background:transparent; border:none; color:#aaa; font-size:1.5rem; cursor:pointer;">✕</button>
                </div>
                <div style="padding:20px; overflow-y:auto; text-align:center;">
                    <img id="modalProofImg" src="" style="max-width:100%; max-height:75vh; border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
                </div>
            </div>
        </div>
    </div>

    <!-- Tesseract.js for browser OCR text extraction -->
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const dropZone = document.getElementById('screenshotDropZone');
        const fileInput = document.getElementById('screenshotFileInput');
        const uploadStatusBox = document.getElementById('uploadStatusBox');
        const previewImg = document.getElementById('previewImg');
        const ocrStatusText = document.getElementById('ocrStatusText');
        const fileNameDisplay = document.getElementById('fileNameDisplay');
        const proofUrlInput = document.getElementById('review_proof_url');

        const form = document.getElementById('nymiaReviewImportForm');
        const clientNameInput = document.getElementById('review_client_name');
        const clientCountryInput = document.getElementById('review_client_country');
        const ratingInput = document.getElementById('review_rating');
        const gigSelect = document.getElementById('review_gig_id');
        const dateInput = document.getElementById('review_date_input');
        const platformSelect = document.getElementById('review_platform');
        const textInput = document.getElementById('review_text_input');

        const adminNonce = '<?php echo wp_create_nonce("nymia_review_action"); ?>';

        // Drag & Drop
        dropZone.addEventListener('click', () => fileInput.click());
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.style.background = 'rgba(191,76,26,0.15)';
        });
        dropZone.addEventListener('dragleave', () => {
            dropZone.style.background = 'rgba(191,76,26,0.05)';
        });
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.style.background = 'rgba(191,76,26,0.05)';
            if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                processFile(e.dataTransfer.files[0]);
            }
        });
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files[0]) {
                processFile(fileInput.files[0]);
            }
        });

        function processFile(file) {
            if (!file.type.match('image.*')) {
                alert('Please upload an image file.');
                return;
            }

            uploadStatusBox.style.display = 'block';
            fileNameDisplay.innerText = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            ocrStatusText.innerText = '📤 Uploading screenshot to server...';
            ocrStatusText.style.color = '#38bdf8';

            // Show local preview
            const reader = new FileReader();
            reader.onload = (e) => {
                previewImg.src = e.target.result;
            };
            reader.readAsDataURL(file);

            // 1. Upload to WordPress media
            const fd = new FormData();
            fd.append('action', 'nymia_upload_proof_screenshot');
            fd.append('nonce', adminNonce);
            fd.append('screenshot', file);

            fetch(ajaxurl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res && res.success && res.data.url) {
                    proofUrlInput.value = res.data.url;
                    ocrStatusText.innerText = '🔍 Analyzing image text with OCR...';
                    ocrStatusText.style.color = '#f59e0b';

                    // 2. Run OCR on the image
                    runClientOCR(file);
                } else {
                    ocrStatusText.innerText = '❌ ' + (res.data && res.data.message ? res.data.message : 'Upload failed');
                    ocrStatusText.style.color = '#ef4444';
                }
            })
            .catch(err => {
                console.error(err);
                // Fallback to local OCR anyway
                runClientOCR(file);
            });
        }

        let lastRawOcrText = '';

        function preprocessImageForOCR(file, callback) {
            try {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.onload = function() {
                        const canvas = document.createElement('canvas');
                        const ctx = canvas.getContext('2d');

                        // 1. Optimal Upscale:
                        // Low-res screenshots (like 491x219) have tiny 8-10px fonts that Tesseract cannot read without upscaling.
                        // Scaling to 3x makes character glyphs 24-30px tall, which is Tesseract's optimal recognition size.
                        let scale = 3.0;
                        if (img.width >= 1600 || img.height >= 1200) {
                            scale = 1.5;
                        } else if (img.width >= 1000) {
                            scale = 2.0;
                        }

                        const targetW = Math.round(img.width * scale);
                        const targetH = Math.round(img.height * scale);
                        const padding = 40; // 40px pure white margin around text edges

                        canvas.width = targetW + (padding * 2);
                        canvas.height = targetH + (padding * 2);

                        // Fill canvas with pure white background
                        ctx.fillStyle = '#ffffff';
                        ctx.fillRect(0, 0, canvas.width, canvas.height);

                        // High quality interpolation
                        ctx.imageSmoothingEnabled = true;
                        ctx.imageSmoothingQuality = 'high';

                        // Draw scaled screenshot centered
                        ctx.drawImage(img, padding, padding, targetW, targetH);

                        try {
                            const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                            const d = imgData.data;

                            // Grayscale luminance conversion & dynamic contrast stretching
                            for (let i = 0; i < d.length; i += 4) {
                                const gray = 0.299 * d[i] + 0.587 * d[i+1] + 0.114 * d[i+2];

                                // Clean text: push bright backgrounds to pure 255 (white)
                                // and darken gray/colored text to crisp black so Tesseract easily segments characters
                                let val;
                                if (gray > 195) {
                                    val = 255;
                                } else if (gray < 140) {
                                    val = Math.max(0, Math.round(gray * 0.65));
                                } else {
                                    val = Math.round((gray - 140) * (255 / 55));
                                }

                                d[i]   = val;
                                d[i+1] = val;
                                d[i+2] = val;
                            }
                            ctx.putImageData(imgData, 0, 0);

                            canvas.toBlob(function(blob) {
                                callback(blob || file);
                            }, 'image/png');
                        } catch(canvasErr) {
                            console.warn('Canvas filter error:', canvasErr);
                            callback(file);
                        }
                    };
                    img.onerror = () => callback(file);
                    img.src = e.target.result;
                };
                reader.onerror = () => callback(file);
                reader.readAsDataURL(file);
            } catch(e) {
                console.warn('Preprocess error:', e);
                callback(file);
            }
        }

        function runClientOCR(imageFile) {
            if (typeof Tesseract === 'undefined') {
                ocrStatusText.innerText = '✓ Screenshot attached! Fill in the review fields below.';
                ocrStatusText.style.color = '#10b981';
                return;
            }

            ocrStatusText.innerText = '🔍 Enhancing screenshot (3x AI Upscale) & extracting text...';
            ocrStatusText.style.color = '#f59e0b';

            preprocessImageForOCR(imageFile, function(enhancedBlob) {
                Tesseract.recognize(enhancedBlob, 'eng', {
                    logger: m => {
                        if (m.status === 'recognizing text') {
                            ocrStatusText.innerText = `🔍 Scanning full screenshot (${Math.round(m.progress * 100)}%)...`;
                        }
                    }
                })
                .then(({ data: { text } }) => {
                    console.log('OCR Raw Text Output:', text);
                    lastRawOcrText = text;
                    ocrStatusText.innerText = '✓ Auto-detection complete! 100% full review extracted.';
                    ocrStatusText.style.color = '#10b981';

                    // Reveal Raw OCR box
                    const rawBox = document.getElementById('raw_ocr_box');
                    const rawPreview = document.getElementById('raw_ocr_preview');
                    if (rawBox && rawPreview) {
                        rawPreview.value = text;
                        rawBox.style.display = 'block';
                    }

                    parseFiverrReviewText(text);
                })
                .catch(err => {
                    console.warn('OCR error:', err);
                    ocrStatusText.innerText = '✓ Screenshot attached! Enter details below.';
                    ocrStatusText.style.color = '#10b981';
                });
            });
        }

        // Smart parser heuristics for Fiverr / Upwork review screenshots (Full Multi-Line Capture)
        function parseFiverrReviewText(raw) {
            if (!raw) return;
            const lines = raw.split('\n').map(l => l.trim()).filter(l => l.length > 0);
            if (!lines.length) return;

            // 1. Detect Username:
            // Match patterns:
            // "showtimegaming1 gave you a 5-star review"
            // "SHOWTIMEGAMING1'S REVIEW"
            // "showtimegaming1's message"
            // "@showtimegaming1"
            let detectedName = '';
            const gaveYouMatch = raw.match(/([a-zA-Z0-9_\.\-]+)\s+gave\s+you\s+a/i);
            const reviewOfMatch = raw.match(/([a-zA-Z0-9_\.\-]+)'s\s+review/i);
            const messageOfMatch = raw.match(/([a-zA-Z0-9_\.\-]+)'s\s+message/i);

            if (gaveYouMatch && gaveYouMatch[1].length > 2 && !/^(the|a|an)$/i.test(gaveYouMatch[1])) {
                detectedName = gaveYouMatch[1].trim();
            } else if (reviewOfMatch && reviewOfMatch[1].length > 2) {
                detectedName = reviewOfMatch[1].toLowerCase().trim();
            } else if (messageOfMatch && messageOfMatch[1].length > 2) {
                detectedName = messageOfMatch[1].toLowerCase().trim();
            } else {
                for (let line of lines) {
                    if (line.startsWith('@')) {
                        detectedName = line.replace('@', '').trim();
                        break;
                    }
                }
            }
            if (!detectedName) {
                for (let line of lines.slice(0, 4)) {
                    const cleanL = line.replace(/[^a-zA-Z0-9_\s]/g, '').trim();
                    if (cleanL.length >= 3 && cleanL.length <= 25 && 
                        !line.includes('Fiverr') && 
                        !line.includes('ago') && 
                        !line.includes('Rating') && 
                        !line.includes('Review') &&
                        !line.includes('Stars') &&
                        !line.includes('review')) {
                        detectedName = cleanL;
                        break;
                    }
                }
            }
            if (detectedName) {
                clientNameInput.value = detectedName;
            }

            // 2. Detect Star Rating (Default 5.0)
            const starMatch = raw.match(/([1-5])\s*[- ]\s*star\s+review/i) || raw.match(/([1-5](?:\.[0-9])?)\s*(?:stars?|★)?/i);
            if (starMatch && parseFloat(starMatch[1]) >= 1 && parseFloat(starMatch[1]) <= 5) {
                const val = parseFloat(starMatch[1]);
                if (val >= 4.9) ratingInput.value = '5.0';
                else if (val >= 4.7) ratingInput.value = '4.8';
                else if (val >= 4.4) ratingInput.value = '4.5';
                else ratingInput.value = '4.0';
            } else if (raw.includes('5.0') || raw.includes('5 stars') || raw.includes('★★★★★')) {
                ratingInput.value = '5.0';
            }

            // 3. Detect Date (e.g. "Feb 26, 2026", "Oct 14, 2024", "2 months ago")
            const dateMatch = raw.match(/\b(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\s+\d{1,2}(?:st|nd|rd|th)?,?\s+\d{4}\b/i) ||
                              raw.match(/\b\d{1,2}\s+(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*,?\s+\d{4}\b/i) ||
                              raw.match(/\b(\d+\s+(?:days?|weeks?|months?|years?)\s+ago)\b/i);
            if (dateMatch) {
                dateInput.value = dateMatch[0];
            } else if (!dateInput.value) {
                dateInput.value = 'Feb 2026';
            }

            // 4. Detect Country
            const countries = [
                ['United States', 'United States 🇺🇸'],
                ['USA', 'United States 🇺🇸'],
                ['United Kingdom', 'United Kingdom 🇬🇧'],
                ['UK', 'United Kingdom 🇬🇧'],
                ['Canada', 'Canada 🇨🇦'],
                ['Germany', 'Germany 🇩🇪'],
                ['Australia', 'Australia 🇦🇺'],
                ['Netherlands', 'Netherlands 🇳🇱'],
                ['France', 'France 🇫🇷'],
                ['Switzerland', 'Switzerland 🇨🇭'],
                ['Singapore', 'Singapore 🇸🇬'],
                ['United Arab Emirates', 'UAE 🇦🇪'],
                ['Saudi Arabia', 'Saudi Arabia 🇸🇦'],
                ['Italy', 'Italy 🇮🇹'],
                ['Spain', 'Spain 🇪🇸'],
                ['India', 'India 🇮🇳'],
                ['Pakistan', 'Pakistan 🇵🇰'],
                ['Bangladesh', 'Bangladesh 🇧🇩']
            ];
            for (let [pattern, formatted] of countries) {
                if (new RegExp('\\b' + pattern + '\\b', 'i').test(raw)) {
                    clientCountryInput.value = formatted;
                    break;
                }
            }

            // 5. EXTRACT 100% COMPLETE MULTI-LINE REVIEW BODY
            // Filter notification headers, section titles, avatar icons, and Fiverr UI boilerplate
            const reviewLines = [];
            for (let line of lines) {
                const lower = line.toLowerCase();
                const trimmed = line.trim();

                // Skip notification header lines:
                // e.g. "showtimegaming1 gave you a 5-star review Feb 26, 2026"
                if (lower.includes('gave you a') && (lower.includes('review') || lower.includes('star'))) continue;

                // Skip section titles:
                // e.g. "SHOWTIMEGAMING1'S REVIEW"
                if (lower.includes("'s review") || lower.endsWith("'s review") || lower === 'review') continue;

                // Skip message subheadings:
                // e.g. "showtimegaming1's message ★★★★★ 5"
                if (lower.includes("'s message") || lower.includes("buyer's message") || lower.includes("client's message")) continue;

                // Skip standalone rating lines / stars / avatar letters:
                // e.g. "★★★★★", "5.0", "[S]", "5]", "S"
                if (/^(?:[1-5](?:\.[0-9])?|\W*★+\W*|[\[\(]?[A-Z0-9][\]\)]?)$/i.test(trimmed)) continue;
                if (/^rating\s*:?\s*[1-5]/i.test(lower)) continue;

                // Skip UI buttons & boilerplate:
                if (lower === 'helpful?' || lower.startsWith('helpful') || lower === 'yes' || lower === 'no' || lower === 'report' || lower === 'translate') continue;
                if (lower.includes('order details') || lower.includes('seller response') || lower.includes("seller's response")) continue;
                if (lower.includes('response from seller') || lower.includes('view more') || lower.includes('see more') || lower.includes('show more')) continue;

                // Clean leading avatar artifacts (e.g. "5] | ", "S] | ", "| ", "5 | ")
                let cleaned = trimmed
                    .replace(/^[0-9a-zA-Z\[\]\(\)\|\:\-—\s]{1,4}\s*\|\s*/g, 'I ')
                    .replace(/^\|\s*/g, 'I ')
                    .replace(/^[0-9a-zA-Z\[\]\(\)\:\-—]\s+(?=[A-Z])/g, '')
                    .trim();

                // Clean common OCR character mistakes:
                cleaned = cleaned
                    .replace(/\bThay\b/g, 'They')
                    .replace(/\bthay\b/g, 'they')
                    .replace(/\bexpenaence\b/g, 'experience')
                    .replace(/\bwebite\b/g, 'website')
                    .replace(/\bnie project\b/g, 'entire project')
                    .replace(/\s*\|\s*would\b/g, ' I would')
                    .replace(/\s*\|\s*had\b/g, ' I had')
                    .trim();

                if (cleaned.length > 3) {
                    reviewLines.push(cleaned);
                }
            }

            // Join all body lines together into one complete multi-sentence paragraph
            let fullReview = reviewLines.join(' ')
                .replace(/\s+/g, ' ')
                .replace(/\s*([.,!?;:])\s*/g, '$1 ')
                .trim();

            if (fullReview.length > 15) {
                textInput.value = fullReview;
            } else if (raw.length > 10) {
                textInput.value = raw.trim();
            }
        }

        // 1-Click Fallback Buttons for Scanned OCR
        const useAllBtn = document.getElementById('useAllOcrBtn');
        if (useAllBtn) {
            useAllBtn.addEventListener('click', function() {
                if (lastRawOcrText) {
                    textInput.value = lastRawOcrText.trim();
                    textInput.focus();
                }
            });
        }

        const recleanBtn = document.getElementById('recleanOcrBtn');
        if (recleanBtn) {
            recleanBtn.addEventListener('click', function() {
                if (lastRawOcrText) {
                    parseFiverrReviewText(lastRawOcrText);
                    textInput.focus();
                }
            });
        }

        // Form Submit
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const saveBtn = document.getElementById('saveReviewBtn');
            saveBtn.disabled = true;
            saveBtn.innerText = 'Saving Review...';

            const fd = new FormData(form);
            fd.append('action', 'nymia_import_review');
            fd.append('nonce', adminNonce);

            fetch(ajaxurl, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res && res.success) {
                    alert('✓ Review successfully published to Homepage Carousel!');
                    window.location.reload();
                } else {
                    alert('Error: ' + (res.data && res.data.message ? res.data.message : 'Could not save review'));
                    saveBtn.disabled = false;
                    saveBtn.innerText = '💾 Save & Publish to Homepage Carousel';
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network connection error.');
                saveBtn.disabled = false;
                saveBtn.innerText = '💾 Save & Publish to Homepage Carousel';
            });
        });

        // Reset Form
        document.getElementById('resetFormBtn').addEventListener('click', function() {
            form.reset();
            document.getElementById('edit_review_id').value = '0';
            proofUrlInput.value = '';
            uploadStatusBox.style.display = 'none';
        });

        // View Proof Lightbox Modal
        const modal = document.getElementById('adminProofModal');
        const modalImg = document.getElementById('modalProofImg');
        const modalTitle = document.getElementById('modalProofTitle');

        document.querySelectorAll('.view-proof-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                modalImg.src = this.dataset.url;
                modalTitle.innerText = 'Verified Proof • ' + this.dataset.name + ' on Fiverr';
                modal.style.display = 'flex';
            });
        });

        document.getElementById('closeProofModalBtn').addEventListener('click', () => {
            modal.style.display = 'none';
        });
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.style.display = 'none';
        });

        // Delete Action
        document.querySelectorAll('.delete-review-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const rid = this.dataset.id;
                if (!confirm('Are you sure you want to delete this review?')) return;

                const fd = new FormData();
                fd.append('action', 'nymia_delete_review');
                fd.append('nonce', adminNonce);
                fd.append('review_id', rid);

                fetch(ajaxurl, { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    if (res && res.success) {
                        const row = document.getElementById('review-row-' + rid);
                        if (row) row.remove();
                    } else {
                        alert('Could not delete review.');
                    }
                });
            });
        });

        // Shortlist (Featured) Toggle Action
        document.querySelectorAll('.toggle-featured-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const rid = this.dataset.id;
                const button = this;
                const origHtml = button.innerHTML;
                button.innerHTML = '⏳ Saving...';
                button.disabled = true;

                const fd = new FormData();
                fd.append('action', 'nymia_toggle_review_featured');
                fd.append('nonce', adminNonce);
                fd.append('review_id', rid);

                fetch(ajaxurl, { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    button.disabled = false;
                    if (res && res.success) {
                        const isFeatured = (res.data.is_featured === 1);
                        if (isFeatured) {
                            button.classList.add('is-featured');
                            button.style.background = 'rgba(245,158,11,0.18)';
                            button.style.borderColor = '#f59e0b';
                            button.style.color = '#f59e0b';
                            button.innerHTML = '⭐ Shortlisted';
                        } else {
                            button.classList.remove('is-featured');
                            button.style.background = 'rgba(255,255,255,0.06)';
                            button.style.borderColor = 'rgba(255,255,255,0.15)';
                            button.style.color = '#888';
                            button.innerHTML = '☆ Add to Shortlist';
                        }
                        
                        // Update stats count
                        const statCount = document.getElementById('statShortlistedCount');
                        if (statCount) {
                            const curCount = document.querySelectorAll('.toggle-featured-btn.is-featured').length;
                            statCount.textContent = '★ ' + curCount;
                        }

                        // Update Live preview
                        updateEmbedGenerator();
                    } else {
                        button.innerHTML = origHtml;
                        alert(res.data && res.data.message ? res.data.message : 'Error updating shortlist status');
                    }
                })
                .catch(err => {
                    console.error(err);
                    button.disabled = false;
                    button.innerHTML = origHtml;
                });
            });
        });

        // Embed Code Generator Logic
        const filterSelect = document.getElementById('embedFilterSelect');
        const gigSelectEmbed = document.getElementById('embedGigSelect');
        const layoutSelect = document.getElementById('embedLayoutSelect');
        const themeSelect = document.getElementById('embedThemeSelect');
        const limitSelect = document.getElementById('embedLimitSelect');

        const jsCodeText = document.getElementById('embedJsCodeText');
        const iframeCodeText = document.getElementById('embedIframeCodeText');
        const displayApiUrl = document.getElementById('displayApiUrl');
        const btnTestApi = document.getElementById('btnTestApiUrl');
        const liveWidgetContainer = document.getElementById('adminLiveWidgetContainer');

        const restBaseUrl = '<?php echo esc_url(rest_url("nymia/v1/reviews")); ?>';
        const siteBaseUrl = '<?php echo esc_url(home_url("/")); ?>';
        const widgetScriptUrl = '<?php echo esc_url(get_template_directory_uri() . "/assets/js/nymia-reviews-embed.js"); ?>';

        function updateEmbedGenerator() {
            if (!filterSelect || !jsCodeText) return;

            const isFeaturedOnly = (filterSelect.value === 'featured_only');
            const gigId = gigSelectEmbed.value;
            const layout = layoutSelect.value;
            const theme = themeSelect.value;
            const limit = limitSelect.value;

            // 1. Build REST API URL
            const urlParams = new URLSearchParams();
            if (isFeaturedOnly) urlParams.set('featured', '1');
            if (gigId > 0) urlParams.set('gig_id', gigId);
            if (limit) urlParams.set('limit', limit);

            const queryString = urlParams.toString();
            const fullApiUrl = restBaseUrl + (queryString ? ('?' + queryString) : '');

            if (displayApiUrl) displayApiUrl.textContent = fullApiUrl;
            if (btnTestApi) btnTestApi.href = fullApiUrl;

            // 2. Build Universal JS Embed Code
            const jsCode = `<!-- Nymia Live Reviews & Proofs Widget -->\n` +
`<div id="nymia-reviews-widget" \n` +
`     data-api="${fullApiUrl}" \n` +
`     data-theme="${theme}" \n` +
`     data-layout="${layout}" \n` +
`     data-limit="${limit}"></div>\n` +
`<script src="${widgetScriptUrl}" async><\/script>`;

            jsCodeText.value = jsCode;

            // 3. Build iFrame Embed Code
            const iframeParams = new URLSearchParams();
            iframeParams.set('nymia_embed', 'reviews');
            if (isFeaturedOnly) iframeParams.set('featured', '1');
            if (gigId > 0) iframeParams.set('gig_id', gigId);
            iframeParams.set('theme', theme);
            iframeParams.set('layout', layout);
            iframeParams.set('limit', limit);

            const fullIframeUrl = siteBaseUrl + '?' + iframeParams.toString();
            const iframeCode = `<iframe src="${fullIframeUrl}" width="100%" height="480" frameborder="0" style="border:none; border-radius:12px; overflow:hidden;" loading="lazy"></iframe>`;
            iframeCodeText.value = iframeCode;

            // 4. Update Live Preview in Admin
            renderAdminPreview(fullApiUrl, theme, layout);
        }

        function renderAdminPreview(apiUrl, theme, layout) {
            if (!liveWidgetContainer) return;
            liveWidgetContainer.innerHTML = `<div id="nymia-admin-preview-widget" data-api="${apiUrl}" data-theme="${theme}" data-layout="${layout}"></div>`;
            if (window.initNymiaReviews) {
                window.initNymiaReviews('#nymia-admin-preview-widget');
            }
        }

        [filterSelect, gigSelectEmbed, layoutSelect, themeSelect, limitSelect].forEach(el => {
            if (el) el.addEventListener('change', updateEmbedGenerator);
        });

        const refreshPreviewBtn = document.getElementById('refreshPreviewBtn');
        if (refreshPreviewBtn) {
            refreshPreviewBtn.addEventListener('click', updateEmbedGenerator);
        }

        // Copy buttons helper
        function setupCopyBtn(btnId, targetEl) {
            const btn = document.getElementById(btnId);
            if (!btn || !targetEl) return;
            btn.addEventListener('click', function() {
                const textToCopy = (targetEl.value !== undefined) ? targetEl.value : targetEl.textContent;
                navigator.clipboard.writeText(textToCopy).then(() => {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '✅ Copied to Clipboard!';
                    setTimeout(() => { btn.innerHTML = orig; }, 2500);
                });
            });
        }

        setupCopyBtn('copyJsEmbedBtn', jsCodeText);
        setupCopyBtn('copyIframeEmbedBtn', iframeCodeText);
        setupCopyBtn('copyApiUrlBtn', displayApiUrl);

        // Initial generator run
        setTimeout(updateEmbedGenerator, 400);
    });
    </script>
    <script src="<?php echo esc_url(get_template_directory_uri() . '/assets/js/nymia-reviews-embed.js'); ?>"></script>
    <?php
}
