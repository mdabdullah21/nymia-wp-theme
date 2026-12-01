/**
 * Nymia Universal Client Reviews & Proofs Embed Widget
 * ====================================================
 * Allows embedding live, authentic client reviews and verified screenshot proofs
 * on ANY external website (WordPress, Webflow, Shopify, React, Plain HTML).
 *
 * Usage on external site:
 * <div id="nymia-reviews-widget" 
 *      data-api="https://your-site.com/wp-json/nymia/v1/reviews?featured=1" 
 *      data-theme="dark" 
 *      data-layout="carousel"></div>
 * <script src="https://your-site.com/wp-content/themes/nymia-wp-theme/assets/js/nymia-reviews-embed.js" async></script>
 *
 * @version 1.0.0
 * @license MIT
 */
(function() {
    'use strict';

    if (window.NymiaReviewsWidgetLoaded) return;
    window.NymiaReviewsWidgetLoaded = true;

    // Helper: Escape HTML
    function escHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Injects global scoped styles once
    function injectStyles() {
        if (document.getElementById('nymia-reviews-widget-styles')) return;

        const css = `
            .nrw-container {
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                box-sizing: border-box;
                width: 100%;
                max-width: 100%;
                margin: 0 auto;
                position: relative;
                line-height: 1.5;
                -webkit-font-smoothing: antialiased;
            }
            .nrw-container * {
                box-sizing: border-box;
            }

            /* Theme: Dark */
            .nrw-theme-dark {
                --nrw-bg: #141418;
                --nrw-card-bg: #1b1b22;
                --nrw-card-border: rgba(255, 255, 255, 0.08);
                --nrw-card-hover: rgba(191, 76, 26, 0.4);
                --nrw-text-main: #f3f4f6;
                --nrw-text-muted: #9ca3af;
                --nrw-accent: #BF4C1A;
                --nrw-accent-glow: rgba(191, 76, 26, 0.15);
                --nrw-star: #f59e0b;
                --nrw-badge-bg: rgba(16, 185, 129, 0.12);
                --nrw-badge-text: #10b981;
                --nrw-badge-border: rgba(16, 185, 129, 0.3);
                --nrw-btn-bg: #262630;
                --nrw-btn-text: #e5e7eb;
            }

            /* Theme: Light */
            .nrw-theme-light {
                --nrw-bg: #f9fafb;
                --nrw-card-bg: #ffffff;
                --nrw-card-border: rgba(0, 0, 0, 0.08);
                --nrw-card-hover: rgba(191, 76, 26, 0.3);
                --nrw-text-main: #111827;
                --nrw-text-muted: #6b7280;
                --nrw-accent: #BF4C1A;
                --nrw-accent-glow: rgba(191, 76, 26, 0.1);
                --nrw-star: #d97706;
                --nrw-badge-bg: rgba(16, 185, 129, 0.1);
                --nrw-badge-text: #059669;
                --nrw-badge-border: rgba(16, 185, 129, 0.25);
                --nrw-btn-bg: #f3f4f6;
                --nrw-btn-text: #374151;
            }

            .nrw-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                margin-bottom: 22px;
                flex-wrap: wrap;
                gap: 16px;
            }
            .nrw-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                background: var(--nrw-accent-glow);
                border: 1px solid var(--nrw-accent);
                color: var(--nrw-accent);
                padding: 4px 12px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 6px;
            }
            .nrw-title {
                font-size: 24px;
                font-weight: 800;
                color: var(--nrw-text-main);
                margin: 0;
            }
            .nrw-meta-stats {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 14px;
                color: var(--nrw-text-muted);
            }
            .nrw-avg-badge {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                background: rgba(245, 158, 11, 0.12);
                border: 1px solid rgba(245, 158, 11, 0.3);
                color: var(--nrw-star);
                padding: 3px 10px;
                border-radius: 6px;
                font-weight: 700;
                font-size: 13px;
            }

            .nrw-nav-btns {
                display: flex;
                gap: 8px;
            }
            .nrw-nav-btn {
                background: var(--nrw-btn-bg);
                border: 1px solid var(--nrw-card-border);
                color: var(--nrw-text-main);
                width: 38px;
                height: 38px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s ease;
                font-size: 16px;
                outline: none;
            }
            .nrw-nav-btn:hover {
                background: var(--nrw-accent);
                color: #fff;
                border-color: var(--nrw-accent);
                transform: scale(1.05);
            }

            /* Carousel Layout */
            .nrw-track {
                display: flex;
                gap: 18px;
                overflow-x: auto;
                overflow-y: hidden;
                scroll-behavior: smooth;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                padding: 8px 4px 20px 4px;
            }
            .nrw-track::-webkit-scrollbar {
                display: none;
            }

            /* Grid Layout */
            .nrw-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 20px;
                padding: 8px 4px 20px 4px;
            }

            .nrw-card {
                flex: 0 0 320px;
                min-width: 290px;
                max-width: 360px;
                background: var(--nrw-card-bg);
                border: 1px solid var(--nrw-card-border);
                border-radius: 14px;
                padding: 22px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
                transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
            }
            .nrw-grid .nrw-card {
                flex: auto;
                max-width: 100%;
            }
            .nrw-card:hover {
                transform: translateY(-4px);
                border-color: var(--nrw-card-hover);
                box-shadow: 0 14px 30px rgba(0, 0, 0, 0.25);
            }

            .nrw-card-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 14px;
            }
            .nrw-author-info {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .nrw-avatar {
                width: 44px;
                height: 44px;
                border-radius: 50%;
                object-fit: cover;
                background: #333;
                border: 2px solid var(--nrw-card-border);
            }
            .nrw-name {
                font-weight: 700;
                font-size: 15px;
                color: var(--nrw-text-main);
                margin: 0 0 2px 0;
            }
            .nrw-country {
                font-size: 12px;
                color: var(--nrw-text-muted);
            }
            .nrw-platform-tag {
                background: var(--nrw-badge-bg);
                color: var(--nrw-badge-text);
                border: 1px solid var(--nrw-badge-border);
                font-size: 11px;
                font-weight: 700;
                padding: 3px 8px;
                border-radius: 6px;
                white-space: nowrap;
            }

            .nrw-stars-row {
                display: flex;
                align-items: center;
                gap: 6px;
                margin-bottom: 12px;
            }
            .nrw-stars {
                color: var(--nrw-star);
                font-size: 15px;
                letter-spacing: 1px;
            }
            .nrw-score {
                font-weight: 800;
                font-size: 13px;
                color: var(--nrw-text-main);
            }
            .nrw-service-tag {
                font-size: 11px;
                color: #38bdf8;
                font-weight: 600;
                margin-left: auto;
                max-width: 130px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .nrw-body-text {
                font-size: 13.5px;
                color: var(--nrw-text-muted);
                line-height: 1.6;
                margin-bottom: 16px;
                flex-grow: 1;
                word-break: break-word;
            }
            .nrw-more-btn {
                background: none;
                border: none;
                color: var(--nrw-accent);
                font-weight: 600;
                font-size: 12px;
                cursor: pointer;
                padding: 0;
                margin-left: 4px;
            }

            .nrw-card-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding-top: 14px;
                border-top: 1px solid var(--nrw-card-border);
                font-size: 12px;
                gap: 8px;
            }
            .nrw-date {
                color: var(--nrw-text-muted);
                display: flex;
                align-items: center;
                gap: 4px;
            }
            .nrw-proof-btn {
                background: var(--nrw-badge-bg);
                border: 1px solid var(--nrw-badge-border);
                color: var(--nrw-badge-text);
                padding: 5px 10px;
                border-radius: 6px;
                cursor: pointer;
                font-size: 11px;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                text-decoration: none;
                transition: all 0.2s ease;
            }
            .nrw-proof-btn:hover {
                background: var(--nrw-badge-text);
                color: #fff;
            }

            /* Lightbox Modal */
            .nrw-modal-backdrop {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0, 0, 0, 0.88);
                z-index: 99999999;
                align-items: center;
                justify-content: center;
                padding: 20px;
                backdrop-filter: blur(6px);
            }
            .nrw-modal-card {
                background: #18181f;
                border: 1px solid rgba(255, 255, 255, 0.15);
                border-radius: 14px;
                max-width: 900px;
                width: 100%;
                max-height: 90vh;
                display: flex;
                flex-direction: column;
                overflow: hidden;
                box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8);
            }
            .nrw-modal-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 16px 20px;
                background: #121217;
                border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            }
            .nrw-modal-title {
                color: #fff;
                font-size: 16px;
                font-weight: 700;
                margin: 0;
            }
            .nrw-modal-close {
                background: transparent;
                border: none;
                color: #aaa;
                font-size: 22px;
                cursor: pointer;
                line-height: 1;
                padding: 4px;
            }
            .nrw-modal-close:hover {
                color: #fff;
            }
            .nrw-modal-body {
                padding: 20px;
                overflow-y: auto;
                text-align: center;
            }
            .nrw-modal-img {
                max-width: 100%;
                max-height: 75vh;
                border-radius: 8px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            }

            /* Responsive */
            @media (max-width: 640px) {
                .nrw-card {
                    flex: 0 0 280px;
                    padding: 18px;
                }
                .nrw-title {
                    font-size: 20px;
                }
            }
        `;

        const styleTag = document.createElement('style');
        styleTag.id = 'nymia-reviews-widget-styles';
        styleTag.textContent = css;
        document.head.appendChild(styleTag);
    }

    // Creates the singleton Lightbox Modal
    let globalModal = null;
    function getLightboxModal() {
        if (globalModal) return globalModal;

        const backdrop = document.createElement('div');
        backdrop.className = 'nrw-modal-backdrop';
        backdrop.innerHTML = `
            <div class="nrw-modal-card">
                <div class="nrw-modal-header">
                    <h3 class="nrw-modal-title" id="nrwModalTitle">Verified Screenshot Proof</h3>
                    <button type="button" class="nrw-modal-close" aria-label="Close">✕</button>
                </div>
                <div class="nrw-modal-body">
                    <img id="nrwModalImg" class="nrw-modal-img" src="" alt="Proof Screenshot" />
                </div>
            </div>
        `;

        document.body.appendChild(backdrop);

        const closeBtn = backdrop.querySelector('.nrw-modal-close');
        function closeModal() {
            backdrop.style.display = 'none';
            document.body.style.overflow = '';
        }

        closeBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && backdrop.style.display === 'flex') {
                closeModal();
            }
        });

        globalModal = {
            show: function(imgUrl, clientName) {
                const img = backdrop.querySelector('#nrwModalImg');
                const title = backdrop.querySelector('#nrwModalTitle');
                img.src = imgUrl;
                title.textContent = clientName ? `Verified Proof • ${clientName}` : 'Verified Client Proof';
                backdrop.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        };

        return globalModal;
    }

    // Render Widget Instance
    function initWidget(container) {
        if (container.dataset.nrwInitialized) return;
        container.dataset.nrwInitialized = 'true';

        injectStyles();
        const modal = getLightboxModal();

        const apiUrl = container.getAttribute('data-api') || container.getAttribute('data-source');
        if (!apiUrl) {
            container.innerHTML = '<div style="color:red; font-size:12px;">Aanur Reviews Error: Missing data-api URL attribute.</div>';
            return;
        }

        const theme = container.getAttribute('data-theme') || 'dark';
        const layout = container.getAttribute('data-layout') || 'carousel';
        const customTitle = container.getAttribute('data-title') || 'What Global Clients Say';

        container.className = `nrw-container nrw-theme-${theme} ${container.className || ''}`;
        container.innerHTML = `
            <div style="padding:30px; text-align:center; color:#888; font-size:14px;">
                ⏳ Loading authentic client feedback...
            </div>
        `;

        fetch(apiUrl)
            .then(res => {
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                return res.json();
            })
            .then(data => {
                if (!data || !data.reviews || data.reviews.length === 0) {
                    container.innerHTML = `
                        <div style="padding:20px; text-align:center; color:#888; font-size:14px;">
                            No reviews available at the moment.
                        </div>
                    `;
                    return;
                }

                renderReviewsUI(container, data, theme, layout, customTitle, modal);
            })
            .catch(err => {
                console.warn('Aanur Reviews Embed error:', err);
                container.innerHTML = `
                    <div style="padding:20px; text-align:center; color:#aaa; font-size:13px; border:1px dashed rgba(255,255,255,0.1); border-radius:10px;">
                        ⚠️ Unable to load live reviews. Please verify the API URL.
                    </div>
                `;
            });
    }

    function renderReviewsUI(container, data, theme, layout, customTitle, modal) {
        const reviews = data.reviews || [];
        const avg = data.average_rating ? Number(data.average_rating).toFixed(1) : '5.0';
        const total = data.total_reviews || reviews.length;
        const isCarousel = (layout !== 'grid');
        const trackId = 'nrw-track-' + Math.random().toString(36).substr(2, 9);

        let cardsHtml = '';
        reviews.forEach(r => {
            const clientName = escHtml(r.client_name || 'Verified Client');
            const country = escHtml(r.client_country || '');
            const platform = escHtml(r.platform || 'Fiverr');
            const reviewText = escHtml(r.review_text || '');
            const dateStr = escHtml(r.review_date || '');
            const gigTitle = escHtml(r.gig_title || '');
            const proofUrl = r.proof_screenshot_url || '';
            const ratingNum = Number(r.rating || 5.0).toFixed(1);
            const avatar = r.client_avatar || `https://api.dicebear.com/7.x/avataaars/svg?seed=${encodeURIComponent(clientName)}`;

            const isLong = reviewText.length > 180;
            const shortText = isLong ? reviewText.substr(0, 175) + '...' : reviewText;

            cardsHtml += `
                <div class="nrw-card">
                    <div>
                        <div class="nrw-card-header">
                            <div class="nrw-author-info">
                                <img src="${avatar}" alt="${clientName}" class="nrw-avatar" onerror="this.onerror=null; this.src='https://api.dicebear.com/7.x/avataaars/svg?seed=user';">
                                <div>
                                    <div class="nrw-name">${clientName}</div>
                                    ${country ? `<div class="nrw-country">${country}</div>` : ''}
                                </div>
                            </div>
                            <span class="nrw-platform-tag">🟢 ${platform} Verified</span>
                        </div>

                        <div class="nrw-stars-row">
                            <span class="nrw-stars">★★★★★</span>
                            <span class="nrw-score">${ratingNum}</span>
                            ${gigTitle ? `<span class="nrw-service-tag" title="${gigTitle}">💼 ${gigTitle}</span>` : ''}
                        </div>

                        <div class="nrw-body-text">
                            <span class="nrw-text-content">"${shortText}"</span>
                            ${isLong ? `<button type="button" class="nrw-more-btn" data-full="${reviewText}" data-short="${shortText}">Read more</button>` : ''}
                        </div>
                    </div>

                    <div class="nrw-card-footer">
                        <span class="nrw-date">📅 ${dateStr}</span>
                        ${proofUrl ? `
                            <button type="button" class="nrw-proof-btn" data-proof="${proofUrl}" data-name="${clientName}">
                                🖼️ View Proof
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        });

        container.innerHTML = `
            <div class="nrw-header">
                <div>
                    <div class="nrw-pill">★ 100% Verified Client Feedback</div>
                    <h3 class="nrw-title">${escHtml(customTitle)}</h3>
                    <div class="nrw-meta-stats" style="margin-top:6px;">
                        <span class="nrw-avg-badge">★ ${avg} / 5.0</span>
                        <span>• Based on authentic project deliverables</span>
                    </div>
                </div>
                ${isCarousel ? `
                    <div class="nrw-nav-btns">
                        <button type="button" class="nrw-nav-btn nrw-prev" aria-label="Previous">←</button>
                        <button type="button" class="nrw-nav-btn nrw-next" aria-label="Next">→</button>
                    </div>
                ` : ''}
            </div>

            <div id="${trackId}" class="${isCarousel ? 'nrw-track' : 'nrw-grid'}">
                ${cardsHtml}
            </div>
        `;

        // Bind Read More
        container.querySelectorAll('.nrw-more-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const textSpan = this.previousElementSibling;
                if (this.textContent === 'Read more') {
                    textSpan.textContent = `"${this.getAttribute('data-full')}"`;
                    this.textContent = 'Show less';
                } else {
                    textSpan.textContent = `"${this.getAttribute('data-short')}"`;
                    this.textContent = 'Read more';
                }
            });
        });

        // Bind Proof Modals
        container.querySelectorAll('.nrw-proof-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const url = this.getAttribute('data-proof');
                const name = this.getAttribute('data-name');
                if (url) modal.show(url, name);
            });
        });

        // Bind Carousel Navigation
        if (isCarousel) {
            const track = document.getElementById(trackId);
            const prevBtn = container.querySelector('.nrw-prev');
            const nextBtn = container.querySelector('.nrw-next');

            if (prevBtn && nextBtn && track) {
                const scrollStep = 340;
                prevBtn.addEventListener('click', () => {
                    track.scrollBy({ left: -scrollStep, behavior: 'smooth' });
                });
                nextBtn.addEventListener('click', () => {
                    track.scrollBy({ left: scrollStep, behavior: 'smooth' });
                });
            }
        }
    }

    // Auto-discover widgets on DOM ready
    function autoInit() {
        const targets = document.querySelectorAll('#nymia-reviews-widget, .nymia-reviews-widget, [data-nymia-reviews]');
        targets.forEach(initWidget);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoInit);
    } else {
        autoInit();
    }

    // Expose programmatic initiator
    window.initNymiaReviews = function(selector) {
        const elements = typeof selector === 'string' ? document.querySelectorAll(selector) : [selector];
        elements.forEach(initWidget);
    };

})();
