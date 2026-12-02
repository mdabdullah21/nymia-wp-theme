/**
 * Nymia Marketplace - 3-Column Safety Chat & Realtime Transport Layer
 *
 * Implements:
 * - 50-second keep-alive heartbeat ping
 * - Realtime polling transport with automatic backoff & message deduplication
 * - First-message unauthenticated onboarding gate
 * - Quick replies & Custom offer handling
 */

(function($) {
    'use strict';

    const NymiaChat = {
        activeThreadId: null,
        lastMessageId: 0,
        seenMessageIds: new Set(),
        pollTimer: null,
        heartbeatTimer: null,
        isPolling: false,
        pollIntervalMs: 3000,
        idleIntervalMs: 15000,
        lastInteractionTs: Date.now(),
        activePartnerId: 0,
        offlineQueue: [],
        isOnline: navigator.onLine,

        init: function() {
            this.cacheDom();
            this.bindEvents();
            this.startHeartbeat();

            // Check if thread or partner is passed in URL query params
            const urlParams = new URLSearchParams(window.location.search);
            const targetThread = urlParams.get('thread_id');
            const targetPartner = urlParams.get('partner_id') || urlParams.get('user_id');
            if (targetThread) {
                this.activeThreadId = parseInt(targetThread, 10);
            }
            if (targetPartner) {
                this.activePartnerId = parseInt(targetPartner, 10);
            }

            // Load initial threads if user is authenticated
            if (this.isUserLoggedIn()) {
                this.loadThreads('all');
                if (!this.activeThreadId && !this.activePartnerId) {
                    this.renderEmptyState();
                }
            } else {
                this.renderGuestWelcome();
            }
        },

        isUserLoggedIn: function() {
            return window.nymiaMarketplace && parseInt(window.nymiaMarketplace.userId, 10) > 0;
        },

        cacheDom: function() {
            this.$workspace       = $('#nmChatWorkspace');
            this.$threadsList     = $('#nmThreadsList');
            this.$messagesFeed    = $('#nmMessagesFeed');
            this.$composerText    = $('#nmComposerText');
            this.$btnSend         = $('#nmBtnSend');
            this.$btnAttach       = $('#nmBtnAttach');
            this.$fileInput       = $('#nmFileInput');
            this.$attachmentsTray = $('#nmComposerAttachmentsTray');
            this.$dropzoneOverlay = $('#nmComposerDropzoneOverlay');
            this.$centerCol       = $('#nmCenterColumn');
            this.pendingAttachments = [];
            this.$filterTabs      = $('.nm-filter-tab');
            this.$searchInput     = $('#nmThreadsSearch');
            this.$partnerName     = $('#nmParticipantName');
            this.$partnerAvatar   = $('#nmParticipantAvatar');
            this.$partnerLocalTime= $('#nmParticipantLocalTime');
            this.$rightContext    = $('#nmRightContext');
            this.$onboardingModal = $('#nmOnboardingModal');
            this.$onboardingForm  = $('#nmOnboardingForm');
            this.$customOfferModal= $('#nmCustomOfferModal');
            this.$customOfferForm = $('#nmCustomOfferForm');
        },

        bindEvents: function() {
            const self = this;

            // Thread selection click
            $(document).on('click', '.nm-thread-card', function() {
                const threadId = $(this).data('thread-id');
                const partnerId = $(this).data('partner-id');
                $('.nm-thread-card').removeClass('active');
                $(this).addClass('active');
                self.switchThread(threadId, partnerId);
            });

            // Mobile back button to threads list
            $(document).on('click', '#nmBtnBackToThreads', function(e) {
                e.preventDefault();
                self.renderEmptyState();
            });

            // Responsive resize handler
            $(window).on('resize', function() {
                if (window.innerWidth > 768) {
                    $('.nm-threads-column').show();
                    $('.nm-chat-column').show().css('display', 'flex');
                    $('#nmBtnBackToThreads').hide();
                } else {
                    if (self.activeThreadId) {
                        $('.nm-threads-column').hide();
                        $('.nm-chat-column').addClass('is-active').show().css('display', 'flex');
                        $('#nmBtnBackToThreads').show();
                    } else {
                        $('.nm-threads-column').show();
                        $('.nm-chat-column').removeClass('is-active').hide();
                        $('#nmBtnBackToThreads').hide();
                    }
                }
            });

            // Connection state monitoring & auto-reconnection
            window.addEventListener('online', function() {
                self.isOnline = true;
                $('#nmConnectionBanner').fadeOut();
                self.processOfflineQueue();
            });

            window.addEventListener('offline', function() {
                self.isOnline = false;
                if (!$('#nmConnectionBanner').length) {
                    self.$workspace.prepend('<div id="nmConnectionBanner" style="background:#e65100; color:#fff; text-align:center; padding:7px 12px; font-size:12px; font-weight:700; z-index:9999; border-radius:0 0 8px 8px;">⚠️ Network disconnected. Messages will be queued and sent automatically upon reconnection.</div>');
                } else {
                    $('#nmConnectionBanner').fadeIn();
                }
            });

            // Filter tabs
            this.$filterTabs.on('click', function() {
                self.$filterTabs.removeClass('active');
                $(this).addClass('active');
                const filter = $(this).data('filter');
                self.loadThreads(filter);
            });

            // Search threads
            let searchTimeout;
            this.$searchInput.on('input', function() {
                clearTimeout(searchTimeout);
                const query = $(this).val();
                searchTimeout = setTimeout(function() {
                    self.loadThreads('all', query);
                }, 300);
            });

            // Message Composer Submit
            this.$btnSend.on('click', function(e) {
                e.preventDefault();
                self.handleSendMessage();
            });

            this.$composerText.on('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    self.handleSendMessage();
                }
            });

            // Attachment button click
            this.$btnAttach.on('click', function(e) {
                e.preventDefault();
                if (!self.isUserLoggedIn()) {
                    self.openOnboardingModal();
                    return;
                }
                self.$fileInput.trigger('click');
            });

            // Attachment input selection
            this.$fileInput.on('change', function() {
                const files = this.files;
                if (files && files.length > 0) {
                    for (let i = 0; i < files.length; i++) {
                        self.uploadFile(files[i]);
                    }
                }
                $(this).val('');
            });

            // Clipboard Paste (Ctrl+V) for Screenshots / Images
            this.$composerText.on('paste', function(e) {
                const clipboardData = (e.originalEvent || e).clipboardData;
                if (!clipboardData || !clipboardData.items) return;

                let hasImage = false;
                for (let i = 0; i < clipboardData.items.length; i++) {
                    const item = clipboardData.items[i];
                    if (item.type && item.type.indexOf('image') !== -1) {
                        const file = item.getAsFile();
                        if (file) {
                            hasImage = true;
                            if (!self.isUserLoggedIn()) {
                                self.openOnboardingModal();
                                return;
                            }
                            self.uploadFile(file);
                        }
                    }
                }
                if (hasImage) {
                    e.preventDefault();
                }
            });

            // Drag & Drop onto chat workspace
            let dragCounter = 0;
            this.$centerCol.on('dragenter', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dragCounter++;
                self.$dropzoneOverlay.show();
            });

            this.$centerCol.on('dragleave', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dragCounter--;
                if (dragCounter <= 0) {
                    dragCounter = 0;
                    self.$dropzoneOverlay.hide();
                }
            });

            this.$centerCol.on('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
            });

            this.$centerCol.on('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                dragCounter = 0;
                self.$dropzoneOverlay.hide();

                if (!self.isUserLoggedIn()) {
                    self.openOnboardingModal();
                    return;
                }

                const dt = (e.originalEvent || e).dataTransfer;
                const files = dt ? dt.files : null;
                if (files && files.length > 0) {
                    for (let i = 0; i < files.length; i++) {
                        self.uploadFile(files[i]);
                    }
                }
            });

            // Remove pending attachment
            $(document).on('click', '.nm-pending-att-remove', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const tempId = $(this).data('att-id');
                self.removePendingAttachment(tempId);
            });

            // Quick Replies click
            $(document).on('click', '.nm-quick-reply-pill', function() {
                const text = $(this).text();
                self.$composerText.val(text).focus();
            });

            // First-Message Interception for Unauthenticated Visitors
            this.$composerText.on('focus', function() {
                if (!self.isUserLoggedIn()) {
                    self.openOnboardingModal();
                }
            });

            // Onboarding Form Submit
            this.$onboardingForm.on('submit', function(e) {
                e.preventDefault();
                self.submitOnboardingGate();
            });

            // Custom Offer Trigger Modal
            $('#nmBtnCreateOffer').on('click', function() {
                self.$customOfferModal.addClass('is-open');
            });

            $('#nmCloseOfferModal').on('click', function() {
                self.$customOfferModal.removeClass('is-open');
            });

            $('#nmOfferGig').on('change', function() {
                const optTitle = $(this).find('option:selected').data('title');
                if (optTitle && !$('#nmOfferTitle').val()) {
                    $('#nmOfferTitle').val(optTitle);
                }
            });

            this.$customOfferForm.on('submit', function(e) {
                e.preventDefault();
                self.submitCustomOffer();
            });

            // Accept Custom Offer Click (Client side)
            $(document).on('click', '.nm-btn-accept-offer', function() {
                const offerId = $(this).data('offer-id');
                self.acceptCustomOffer(offerId);
            });

            // Withdraw Custom Offer Click (Rep / Admin side)
            $(document).on('click', '.nm-btn-withdraw-offer', function() {
                const offerId = $(this).data('offer-id');
                self.withdrawCustomOffer(offerId);
            });

            // Toggle Star Thread
            $('#nmBtnStarThread').on('click', function() {
                self.toggleStarThread();
            });

            // Track user interaction for dynamic polling rate
            $(document).on('mousemove keydown scroll click', function() {
                self.lastInteractionTs = Date.now();
            });
        },

        /* -------------------------------------------------------------------------
         * 50-Second Heartbeat & Activity Keepalive
         * ------------------------------------------------------------------------- */
        startHeartbeat: function() {
            const self = this;
            const intervalSec = (window.nymiaMarketplace && window.nymiaMarketplace.heartbeatSeconds) || 50;

            this.heartbeatTimer = setInterval(function() {
                if (!document.hidden && self.isUserLoggedIn()) {
                    $.ajax({
                        url: window.nymiaMarketplace.ajaxUrl,
                        type: 'GET',
                        data: {
                            action: 'nymia_chat_poll_updates',
                            nonce: window.nymiaMarketplace.nonce,
                            thread_id: self.activeThreadId || 0,
                            last_id: self.lastMessageId || 0,
                            heartbeat: 1
                        }
                    });
                }
            }, intervalSec * 1000);
        },

        /* -------------------------------------------------------------------------
         * Thread Operations
         * ------------------------------------------------------------------------- */
        loadThreads: function(filter = 'all', search = '') {
            const self = this;
            this.$threadsList.html('<li style="padding:24px; text-align:center; color:#6b7280;">Loading conversations...</li>');

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'GET',
                data: {
                    action: 'nymia_chat_get_threads',
                    nonce: window.nymiaMarketplace.nonce,
                    filter: filter,
                    search: search
                },
                success: function(res) {
                    if (res.success && res.data.threads) {
                        self.renderThreads(res.data.threads);
                    } else {
                        self.$threadsList.html('<li style="padding:24px; text-align:center; color:#6b7280;">No conversations found.</li>');
                    }
                }
            });
        },

        renderThreads: function(threads) {
            const self = this;
            if (!threads.length) {
                this.$threadsList.html('<li style="padding:24px; text-align:center; color:#6b7280;">No conversations yet.</li>');
                this.renderEmptyState();
                return;
            }

            let html = '';
            threads.forEach(function(t) {
                const isActive = (self.activeThreadId && self.activeThreadId === t.thread_id);
                const onlineClass = t.is_online ? '' : 'is-offline';
                const badge = t.unread_count > 0 ? `<span class="nm-thread-badge">${t.unread_count}</span>` : '';

                html += `
                    <li class="nm-thread-card ${isActive ? 'active' : ''}" data-thread-id="${t.thread_id}" data-partner-id="${t.partner_id}">
                        <div class="nm-thread-avatar-wrap">
                            <img src="${t.avatar_url}" alt="${t.partner_name}">
                            <span class="nm-online-indicator ${onlineClass}"></span>
                        </div>
                        <div class="nm-thread-meta">
                            <div class="nm-thread-top">
                                <span class="nm-thread-name">${t.partner_name}</span>
                                <span class="nm-thread-time">${t.last_time}</span>
                            </div>
                            <div class="nm-thread-bottom">
                                <span class="nm-thread-snippet">${t.last_preview || 'No messages'}</span>
                                ${badge}
                            </div>
                        </div>
                    </li>
                `;
            });

            this.$threadsList.html(html);

            // If a specific thread was requested via URL, open it; otherwise keep list overview
            if (this.activeThreadId) {
                const matchingThread = threads.find(t => t.thread_id === self.activeThreadId);
                this.switchThread(self.activeThreadId, matchingThread ? matchingThread.partner_id : self.activePartnerId);
            } else if (this.activePartnerId) {
                const matchingThread = threads.find(t => t.partner_id === self.activePartnerId);
                if (matchingThread) {
                    this.switchThread(matchingThread.thread_id, matchingThread.partner_id);
                } else {
                    this.renderEmptyState();
                }
            } else {
                this.renderEmptyState();
            }
        },

        renderEmptyState: function() {
            this.activeThreadId = null;
            this.activePartnerId = 0;
            this.stopPolling();
            $('.nm-thread-card').removeClass('active');
            this.$partnerName.text('Select a conversation');
            this.$partnerLocalTime.text('');
            this.$partnerAvatar.attr('src', (window.nymiaMarketplace && window.nymiaMarketplace.defaultAvatar) || (window.location.origin + '/wp-content/themes/nymia-wp-theme/assets/images/profile.png'));
            this.$messagesFeed.html(`
                <div class="nm-empty-chat-state" style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; min-height:360px; text-align:center; padding:40px 20px; color:#9ca3af;">
                    <div style="width:72px; height:72px; border-radius:50%; background:rgba(255,255,255,0.05); display:flex; align-items:center; justify-content:center; margin-bottom:16px;">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--nm-accent-primary, #ff5722);">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <h3 style="font-size:1.25rem; font-weight:700; color:#ffffff; margin:0 0 8px 0;">Conversations Overview</h3>
                    <p style="font-size:0.92rem; max-width:400px; margin:0 0 16px 0; line-height:1.5; color:#9ca3af;">Select a client or conversation from the list on the left to read messages, reply, and view details.</p>
                </div>
            `);
            this.$composerText.prop('disabled', true).attr('placeholder', 'Select a conversation from the left to start typing...');
            this.$btnSend.prop('disabled', true);
            this.$btnAttach.prop('disabled', true);
            $('#nmChatComposer').css('opacity', '0.45');
            $('.nm-quick-replies-bar').hide();
            this.$rightContext.html(`
                <div style="text-align:center; padding:40px 15px; color:#6b7280; font-size:0.88rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-bottom:10px; opacity:0.5;">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <p style="margin:0;">Select a conversation to inspect client details and metrics.</p>
                </div>
            `);

            // Mobile view state: show list, hide chat
            if (window.innerWidth <= 768) {
                $('.nm-threads-column').show();
                $('.nm-chat-column').removeClass('is-active').hide();
                $('#nmBtnBackToThreads').hide();
            }
        },

        switchThread: function(threadId, partnerId = 0) {
            this.activeThreadId = threadId;
            if (partnerId) {
                this.activePartnerId = parseInt(partnerId, 10);
            } else {
                const $card = $(`.nm-thread-card[data-thread-id="${threadId}"]`);
                this.activePartnerId = parseInt($card.data('partner-id'), 10) || 0;
            }
            this.lastMessageId = 0;
            this.seenMessageIds.clear();
            this.stopPolling();

            // Enable composer
            this.$composerText.prop('disabled', false).attr('placeholder', 'Type a message... (Press Enter to send, paste image with Ctrl+V)');
            this.$btnSend.prop('disabled', false);
            this.$btnAttach.prop('disabled', false);
            $('#nmChatComposer').css('opacity', '1');
            $('.nm-quick-replies-bar').show();

            // Mobile view state: hide list, show chat
            if (window.innerWidth <= 768) {
                $('.nm-threads-column').hide();
                $('.nm-chat-column').addClass('is-active').show().css('display', 'flex');
                $('#nmBtnBackToThreads').show();
            }

            this.$messagesFeed.html('<div style="text-align:center; padding:40px; color:#6b7280;">Loading discussion...</div>');
            this.fetchMessages(true);
            this.startPolling();
        },

        /* -------------------------------------------------------------------------
         * Messages Fetching & Rendering
         * ------------------------------------------------------------------------- */
        fetchMessages: function(isFirstLoad = false) {
            const self = this;
            if (!this.activeThreadId) return;

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'GET',
                data: {
                    action: 'nymia_chat_get_messages',
                    nonce: window.nymiaMarketplace.nonce,
                    thread_id: self.activeThreadId
                },
                success: function(res) {
                    if (res.success && res.data) {
                        self.renderMessages(res.data.messages, isFirstLoad);
                        if (res.data.context) {
                            self.renderRightContext(res.data.context);
                        }
                    }
                }
            });
        },

        renderMessages: function(messages, isFirstLoad = false) {
            const self = this;
            let html = '';

            messages.forEach(function(m) {
                if (self.seenMessageIds.has(m.id)) return;
                self.seenMessageIds.add(m.id);
                if (m.id > self.lastMessageId) {
                    self.lastMessageId = m.id;
                }

                const rowClass = m.is_mine ? 'is-mine' : 'is-partner';
                let customOfferHtml = '';
                if (m.custom_offer) {
                    const co = m.custom_offer;
                    const isPending = (co.status === 'pending');
                    const isSender = m.is_mine; // true on Admin / Sales Rep side who created the offer

                    let actionHtml = '';
                    if (isPending) {
                        if (isSender) {
                            // Admin & Sales Rep Dashboard: Only show "Withdraw Offer"
                            actionHtml = `
                                <div class="nm-offer-actions">
                                    <button type="button" class="nm-btn-withdraw nm-btn-withdraw-offer" data-offer-id="${co.id}">Withdraw Offer</button>
                                </div>
                            `;
                        } else {
                            // Customer side: Only show "Accept Offer"
                            actionHtml = `
                                <div class="nm-offer-actions">
                                    <button type="button" class="nm-btn-accept nm-btn-accept-offer" data-offer-id="${co.id}">Accept Offer</button>
                                </div>
                            `;
                        }
                    } else {
                        const checkoutUrl = `${(window.nymiaMarketplace && window.nymiaMarketplace.checkoutUrl) ? window.nymiaMarketplace.checkoutUrl : '/checkout/'}?type=marketplace_offer&id=${co.id}`;
                        let payBtn = '';
                        if (co.status === 'accepted' && !isSender) {
                            payBtn = `
                                <div style="margin-top:10px;">
                                    <a href="${checkoutUrl}" class="nm-btn-pay-now" style="display:inline-block; width:100%; text-align:center; padding:10px 16px; background:linear-gradient(135deg,#BF4C1A,#9F2B1A); color:#fff; border-radius:8px; font-weight:700; text-decoration:none; font-size:0.92rem; box-shadow:0 4px 12px rgba(191,76,26,0.35);">
                                        💳 Proceed to Checkout & Pay ($${co.amount.toFixed(2)})
                                    </a>
                                </div>
                            `;
                        }
                        actionHtml = `
                            <div class="nm-offer-status-badge is-${co.status}">Status: ${co.status.toUpperCase()}</div>
                            ${payBtn}
                        `;
                    }

                    let gigBadgeHtml = '';
                    if (co.gig_id) {
                        gigBadgeHtml = `<div style="font-size:0.75rem; color:#ff7a00; font-weight:700; text-transform:uppercase; margin-bottom:4px; letter-spacing:0.5px;">📦 Service Gig #${co.gig_id}</div>`;
                    }

                    customOfferHtml = `
                        <div class="nm-custom-offer-card">
                            ${gigBadgeHtml}
                            <div class="nm-offer-header">
                                <h4 class="nm-offer-title">${co.title}</h4>
                                <span class="nm-offer-price">$${co.amount.toFixed(2)}</span>
                            </div>
                            <p style="font-size:0.86rem; color:#d1d5db; margin:0 0 10px 0;">${co.scope}</p>
                            <div class="nm-offer-meta-grid">
                                <div>⏳ Turnaround: <strong>${co.days} Days</strong></div>
                                <div>🔄 Revisions: <strong>${co.revisions} Rounds</strong></div>
                            </div>
                            ${actionHtml}
                        </div>
                    `;
                }

                let safetyWarningHtml = '';
                if (m.is_safety_flagged) {
                    safetyWarningHtml = `
                        <div class="nm-safety-flag-box">
                            ⚠️ <strong>Safety Warning:</strong> Off-platform payment requests violate Aanur Escrow policy. Keep transactions on-platform.
                        </div>
                    `;
                }

                let attachmentsHtml = '';
                if (m.attachments && m.attachments.length > 0) {
                    let imagesHtml = '';
                    let filesHtml = '';

                    m.attachments.forEach(function(att) {
                        const isImg = att.is_image || (att.type && att.type.startsWith('image/')) || (att.url && att.url.match(/\.(jpg|jpeg|png|gif|webp|svg)($|\?)/i));
                        if (isImg) {
                            imagesHtml += `
                                <a href="${att.url}" target="_blank" rel="noopener noreferrer" class="nm-msg-img-link" title="${att.name || 'View Image'}">
                                    <img src="${att.url}" alt="${att.name || 'Image'}" class="nm-msg-img" loading="lazy">
                                </a>
                            `;
                        } else {
                            const sizeStr = self.formatFileSize(att.size);
                            filesHtml += `
                                <a href="${att.url}" target="_blank" download="${att.name || 'attachment'}" class="nm-msg-file-card" title="Download ${att.name || 'file'}">
                                    <div class="nm-file-icon">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                    </div>
                                    <div class="nm-file-details">
                                        <span class="nm-file-name">${att.name || 'Attachment'}</span>
                                        ${sizeStr ? `<span class="nm-file-size">${sizeStr}</span>` : ''}
                                    </div>
                                    <div class="nm-file-download-btn">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="7 10 12 15 17 10"></polyline>
                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                        </svg>
                                    </div>
                                </a>
                            `;
                        }
                    });

                    attachmentsHtml = `
                        <div class="nm-message-attachments-container">
                            ${imagesHtml ? `<div class="nm-msg-images-grid">${imagesHtml}</div>` : ''}
                            ${filesHtml ? `<div class="nm-msg-files-list">${filesHtml}</div>` : ''}
                        </div>
                    `;
                }

                let deliveryTicksHtml = '';
                if (m.is_mine) {
                    const st = m.delivery_status || 'sent';
                    if (st === 'seen') {
                        deliveryTicksHtml = `<span class="nm-msg-tick tick-seen" title="Seen" style="color:#00E5FF; font-weight:700; margin-left:4px; font-size:12px;">✓✓</span>`;
                    } else if (st === 'delivered') {
                        deliveryTicksHtml = `<span class="nm-msg-tick tick-delivered" title="Delivered" style="color:rgba(255,255,255,0.7); font-weight:600; margin-left:4px; font-size:12px;">✓✓</span>`;
                    } else {
                        deliveryTicksHtml = `<span class="nm-msg-tick tick-sent" title="Sent" style="color:rgba(255,255,255,0.4); margin-left:4px; font-size:12px;">✓</span>`;
                    }
                }

                html += `
                    <div class="nm-message-row ${rowClass}" data-msg-id="${m.id}">
                        <div class="nm-message-bubble">
                            ${m.message_body ? `<div>${m.message_body}</div>` : ''}
                            ${attachmentsHtml}
                            ${customOfferHtml}
                            ${safetyWarningHtml}
                        </div>
                        <span class="nm-message-time">${m.time_formatted}${deliveryTicksHtml}</span>
                    </div>
                `;
            });

            if (isFirstLoad) {
                this.$messagesFeed.html(html);
                this.scrollToBottom(false);
            } else if (html.length > 0) {
                this.$messagesFeed.append(html);
                this.scrollToBottom(true);
            }
        },

        scrollToBottom: function(smooth = false) {
            const el = this.$messagesFeed[0];
            if (!el) return;

            setTimeout(function() {
                if (smooth && typeof el.scrollTo === 'function') {
                    el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' });
                } else {
                    el.scrollTop = el.scrollHeight;
                }
            }, 50);
        },

        /* -------------------------------------------------------------------------
         * Send Message & File Attachments
         * ------------------------------------------------------------------------- */
        uploadFile: function(file) {
            const self = this;
            if (!this.activeThreadId) {
                alert('Please select or open a conversation before attaching files.');
                return;
            }

            const tempId = 'att_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
            const isImage = file.type && file.type.indexOf('image') === 0;
            const sizeStr = self.formatFileSize(file.size);

            let previewHtml = '';
            if (isImage) {
                const objectUrl = URL.createObjectURL(file);
                previewHtml = `<img src="${objectUrl}" class="nm-pending-att-thumb" alt="Preview">`;
            } else {
                previewHtml = `
                    <div class="nm-pending-att-file-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                    </div>
                `;
            }

            const chipHtml = `
                <div class="nm-pending-att-chip nm-pending-att-uploading" id="${tempId}" data-temp-id="${tempId}">
                    ${previewHtml}
                    <div class="nm-pending-att-meta">
                        <span class="nm-pending-att-name" title="${file.name}">${file.name}</span>
                        <span class="nm-pending-att-size">${sizeStr} &bull; Uploading...</span>
                    </div>
                    <div class="nm-spinner"></div>
                </div>
            `;

            self.$attachmentsTray.show().append(chipHtml);

            const formData = new FormData();
            formData.append('action', 'nymia_chat_upload_file');
            formData.append('nonce', window.nymiaMarketplace.nonce);
            formData.append('file', file);

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    const $chip = $(`#${tempId}`);
                    if (res.success && res.data && res.data.attachment) {
                        const att = res.data.attachment;
                        att.tempId = tempId;
                        self.pendingAttachments.push(att);

                        $chip.removeClass('nm-pending-att-uploading');
                        $chip.find('.nm-pending-att-size').text(sizeStr);
                        $chip.find('.nm-spinner').replaceWith(`
                            <button type="button" class="nm-pending-att-remove" data-att-id="${tempId}" title="Remove attachment">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </button>
                        `);
                    } else {
                        $chip.remove();
                        if (self.pendingAttachments.length === 0) {
                            self.$attachmentsTray.hide();
                        }
                        alert(res.data && res.data.message ? res.data.message : 'File upload failed.');
                    }
                },
                error: function() {
                    $(`#${tempId}`).remove();
                    if (self.pendingAttachments.length === 0) {
                        self.$attachmentsTray.hide();
                    }
                    alert('Network error while uploading file.');
                }
            });
        },

        removePendingAttachment: function(tempId) {
            this.pendingAttachments = this.pendingAttachments.filter(a => a.tempId !== tempId);
            $(`#${tempId}`).remove();
            if (this.pendingAttachments.length === 0) {
                this.$attachmentsTray.hide();
            }
        },

        clearPendingAttachments: function() {
            this.pendingAttachments = [];
            this.$attachmentsTray.empty().hide();
        },

        formatFileSize: function(bytes) {
            if (!bytes || bytes === 0) return '';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        },

        handleSendMessage: function() {
            const self = this;
            if (!this.isUserLoggedIn()) {
                this.openOnboardingModal();
                return;
            }

            const body = $.trim(this.$composerText.val());
            const attachments = this.pendingAttachments || [];
            if ((!body && attachments.length === 0) || !this.activeThreadId) return;

            // Check if any attachments are still uploading
            if (this.$attachmentsTray.find('.nm-pending-att-uploading').length > 0) {
                alert('Please wait for file upload to finish before sending.');
                return;
            }

            this.$composerText.val('').focus();
            const sendingAttachments = [...attachments];
            this.clearPendingAttachments();

            // Offline Resilience: Queue message if network is offline
            if (!navigator.onLine) {
                this.offlineQueue.push({
                    thread_id: self.activeThreadId,
                    body: body,
                    attachments: sendingAttachments
                });
                // Render optimistic pending bubble
                const tempMsg = {
                    id: Date.now(),
                    is_mine: true,
                    message_body: body,
                    attachments: sendingAttachments,
                    time_formatted: 'Queued (offline)',
                    delivery_status: 'sent'
                };
                self.renderMessages([tempMsg], false);
                return;
            }

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nymia_chat_send_message',
                    nonce: window.nymiaMarketplace.nonce,
                    thread_id: self.activeThreadId,
                    message_body: body,
                    attachments: sendingAttachments
                },
                success: function(res) {
                    if (res.success && res.data.message_data) {
                        self.renderMessages([res.data.message_data], false);
                    } else {
                        alert(res.data && res.data.message ? res.data.message : 'Message failed to send.');
                    }
                },
                error: function() {
                    // Queue for automatic retry if network dropped during request
                    self.offlineQueue.push({
                        thread_id: self.activeThreadId,
                        body: body,
                        attachments: sendingAttachments
                    });
                }
            });
        },

        processOfflineQueue: function() {
            const self = this;
            if (!this.offlineQueue.length || !navigator.onLine) return;

            const queue = [...this.offlineQueue];
            this.offlineQueue = [];

            queue.forEach(function(item) {
                $.ajax({
                    url: window.nymiaMarketplace.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'nymia_chat_send_message',
                        nonce: window.nymiaMarketplace.nonce,
                        thread_id: item.thread_id,
                        message_body: item.body,
                        attachments: item.attachments
                    },
                    success: function(res) {
                        if (res.success && res.data.message_data) {
                            self.renderMessages([res.data.message_data], false);
                        }
                    }
                });
            });
        },

        /* -------------------------------------------------------------------------
         * Realtime Polling Loop
         * ------------------------------------------------------------------------- */
        startPolling: function() {
            const self = this;
            this.stopPolling();

            this.pollTimer = setInterval(function() {
                if (document.hidden || !self.activeThreadId || self.isPolling) return;

                // Adjust polling rate: fast when active (3s), relaxed when idle (15s)
                const isIdle = (Date.now() - self.lastInteractionTs) > 45000;
                if (isIdle && (Date.now() % 15000 > 3000)) {
                    return; // skip cycles when idle
                }

                self.isPolling = true;
                $.ajax({
                    url: window.nymiaMarketplace.ajaxUrl,
                    type: 'GET',
                    data: {
                        action: 'nymia_chat_poll_updates',
                        nonce: window.nymiaMarketplace.nonce,
                        thread_id: self.activeThreadId,
                        last_id: self.lastMessageId
                    },
                    success: function(res) {
                        if (res.success && res.data) {
                            if (res.data.new_messages && res.data.new_messages.length > 0) {
                                self.renderMessages(res.data.new_messages, false);
                            }

                            // Dynamic Read Receipt status tick updates
                            if (res.data.status_updates && res.data.status_updates.length > 0) {
                                res.data.status_updates.forEach(function(su) {
                                    const $row = self.$messagesFeed.find(`.nm-message-row[data-msg-id="${su.id}"]`);
                                    if ($row.length) {
                                        const st = su.delivery_status || (su.is_read ? 'seen' : 'delivered');
                                        const $tick = $row.find('.nm-msg-tick');
                                        if (st === 'seen') {
                                            $tick.attr('class', 'nm-msg-tick tick-seen').attr('title', 'Seen').css('color', '#00E5FF').text('✓✓');
                                        } else if (st === 'delivered') {
                                            $tick.attr('class', 'nm-msg-tick tick-delivered').attr('title', 'Delivered').css('color', 'rgba(255,255,255,0.7)').text('✓✓');
                                        }
                                    }
                                });
                            }
                        }
                    },
                    complete: function() {
                        self.isPolling = false;
                    }
                });
            }, this.pollIntervalMs);
        },

        stopPolling: function() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        /* -------------------------------------------------------------------------
         * Right Context Sidebar Rendering
         * ------------------------------------------------------------------------- */
        renderRightContext: function(c) {
            if (!c || !c.name) return;

            this.$partnerName.text(c.name);
            this.$partnerAvatar.attr('src', c.avatar_url);
            if (c.local_time) {
                this.$partnerLocalTime.text('Local time: ' + c.local_time);
            }

            let html = `
                <div class="nm-context-profile">
                    <img src="${c.avatar_url}" class="nm-context-avatar" alt="${c.name}">
                    <h3 class="nm-context-name">${c.name}</h3>
                    <span class="nm-context-badge">✓ ${c.role === 'client' ? 'Verified Client' : 'Official Sales Rep'}</span>
                </div>
            `;

            if (c.role === 'client') {
                html += `
                    <div class="nm-context-metrics-grid">
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Country</div>
                            <div class="nm-metric-value">${c.country}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Member Since</div>
                            <div class="nm-metric-value">${c.member_since}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Completed Orders</div>
                            <div class="nm-metric-value">${c.completed_orders}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Avg Order Price</div>
                            <div class="nm-metric-value">${c.avg_order_price}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Repeat Rate</div>
                            <div class="nm-metric-value">${c.repeat_order_rate}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Avg Rating Given</div>
                            <div class="nm-metric-value">${c.avg_rating_given}</div>
                        </div>
                    </div>
                `;
            } else {
                html += `
                    <div class="nm-context-metrics-grid">
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Response Rate</div>
                            <div class="nm-metric-value" style="color:#10b981;">${c.rolling_response_rate}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Avg Response Time</div>
                            <div class="nm-metric-value">${c.avg_response_time}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Success Rating</div>
                            <div class="nm-metric-value">${c.rating}</div>
                        </div>
                        <div class="nm-metric-card">
                            <div class="nm-metric-label">Order Completion</div>
                            <div class="nm-metric-value">${c.order_completion_rate}</div>
                        </div>
                    </div>
                `;
            }

            this.$rightContext.html(html);
        },

        /* -------------------------------------------------------------------------
         * First-Message Pre-Chat Onboarding Gate
         * ------------------------------------------------------------------------- */
        openOnboardingModal: function() {
            this.$onboardingModal.addClass('is-open');
        },

        submitOnboardingGate: function() {
            const self = this;
            const fullName = $('#nmGateFullName').val();
            const email    = $('#nmGateEmail').val();
            const phone    = $('#nmGateWhatsApp').val();
            const message  = $('#nmGateInitialMsg').val();

            if (!fullName || !email || !phone || !message) {
                alert('Please fill in your name, email, WhatsApp, and message.');
                return;
            }

            $('#nmGateSubmitBtn').text('Connecting...').prop('disabled', true);

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nymia_chat_onboarding_gate',
                    nonce: window.nymiaMarketplace.nonce,
                    full_name: fullName,
                    email: email,
                    whatsapp: phone,
                    initial_message: message
                },
                success: function(res) {
                    if (res.success && res.data) {
                        window.nymiaMarketplace.userId = res.data.user_id;
                        window.nymiaMarketplace.nonce = res.data.new_nonce;
                        self.$onboardingModal.removeClass('is-open');
                        self.loadThreads('all');
                    } else {
                        alert(res.data && res.data.message ? res.data.message : 'Onboarding failed.');
                        $('#nmGateSubmitBtn').text('Start Chatting').prop('disabled', false);
                    }
                }
            });
        },

        /* -------------------------------------------------------------------------
         * Custom Offers
         * ------------------------------------------------------------------------- */
        submitCustomOffer: function() {
            const self = this;
            const gigId = parseInt($('#nmOfferGig').val(), 10) || 0;
            const title = $('#nmOfferTitle').val().trim();
            const scope = $('#nmOfferScope').val().trim();
            const amount = parseFloat($('#nmOfferAmount').val());

            if (!gigId) {
                alert('Please select an associated Gig / Service for this offer.');
                $('#nmOfferGig').focus();
                return;
            }

            if (!title || !scope || isNaN(amount) || amount <= 0) {
                alert('Please enter a valid title, scope of work, and amount.');
                return;
            }

            const data = {
                action: 'nymia_create_custom_offer',
                nonce: window.nymiaMarketplace.nonce,
                thread_id: self.activeThreadId,
                client_id: self.getPartnerIdFromActiveThread(),
                gig_id: gigId,
                title: title,
                scope_description: scope,
                amount: amount,
                turnaround_days: parseInt($('#nmOfferDays').val(), 10) || 3,
                revisions: parseInt($('#nmOfferRevisions').val(), 10) || 2
            };

            const $submitBtn = self.$customOfferForm.find('button[type="submit"]');
            $submitBtn.prop('disabled', true).text('Sending Offer...');

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: data,
                success: function(res) {
                    if (res.success) {
                        self.$customOfferModal.removeClass('is-open');
                        if (self.$customOfferForm.length && self.$customOfferForm[0].reset) {
                            self.$customOfferForm[0].reset();
                        }
                        self.seenMessageIds.clear();
                        self.fetchMessages(true);
                        self.loadThreads(self.$filterTabs.filter('.active').data('filter') || 'all');
                    } else {
                        alert(res.data && res.data.message ? res.data.message : 'Failed to create offer.');
                    }
                },
                error: function() {
                    alert('Server communication error while creating custom offer.');
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).text('Send Custom Offer in Chat');
                }
            });
        },

        acceptCustomOffer: function(offerId) {
            const self = this;
            if (!confirm('Would you like to accept this offer and proceed to payment checkout?')) return;

            const $btn = $(`.nm-btn-accept-offer[data-offer-id="${offerId}"]`);
            $btn.prop('disabled', true).text('Processing...');

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nymia_accept_custom_offer',
                    nonce: window.nymiaMarketplace.nonce,
                    offer_id: offerId
                },
                success: function(res) {
                    if (res.success) {
                        if (res.data && res.data.redirect_url) {
                            window.location.href = res.data.redirect_url;
                        } else {
                            alert(res.data.message);
                            self.seenMessageIds.clear();
                            self.fetchMessages(true);
                            self.loadThreads(self.$filterTabs.filter('.active').data('filter') || 'all');
                        }
                    } else {
                        alert(res.data && res.data.message ? res.data.message : 'Error accepting offer.');
                        $btn.prop('disabled', false).text('Accept Offer');
                    }
                },
                error: function() {
                    alert('Server error while accepting custom offer.');
                    $btn.prop('disabled', false).text('Accept Offer');
                }
            });
        },

        withdrawCustomOffer: function(offerId) {
            const self = this;
            if (!confirm('Are you sure you want to withdraw this custom offer? The client will no longer be able to accept it.')) return;

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nymia_withdraw_custom_offer',
                    nonce: window.nymiaMarketplace.nonce,
                    offer_id: offerId
                },
                success: function(res) {
                    if (res.success) {
                        alert(res.data.message);
                        self.seenMessageIds.clear();
                        self.fetchMessages(true);
                        self.loadThreads(self.$filterTabs.filter('.active').data('filter') || 'all');
                    } else {
                        alert(res.data && res.data.message ? res.data.message : 'Error withdrawing offer.');
                    }
                },
                error: function() {
                    alert('Server error while withdrawing custom offer.');
                }
            });
        },

        getPartnerIdFromActiveThread: function() {
            if (this.activePartnerId) {
                return parseInt(this.activePartnerId, 10);
            }
            const $activeCard = $('.nm-thread-card.active');
            return parseInt($activeCard.data('partner-id'), 10) || 0;
        },

        toggleStarThread: function() {
            const self = this;
            if (!this.activeThreadId) return;

            $.ajax({
                url: window.nymiaMarketplace.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'nymia_chat_star_thread',
                    nonce: window.nymiaMarketplace.nonce,
                    thread_id: self.activeThreadId,
                    is_starred: $('#nmBtnStarThread').hasClass('is-starred') ? 0 : 1
                },
                success: function(res) {
                    if (res.success) {
                        $('#nmBtnStarThread').toggleClass('is-starred', res.data.is_starred);
                    }
                }
            });
        },

        renderGuestWelcome: function() {
            this.$messagesFeed.html(`
                <div style="text-align:center; padding:60px 20px; max-width:480px; margin:auto;">
                    <div style="font-size:3rem; margin-bottom:12px;">💬</div>
                    <h2 style="color:#fff; font-size:1.4rem; margin-bottom:8px;">Live Support & Specialist Workspace</h2>
                    <p style="color:#9ca3af; font-size:0.95rem; line-height:1.5;">Connect directly with an authorized Country Sales Rep for website development, app builds, design, or custom scopes.</p>
                    <button type="button" class="nm-btn-send" id="nmGuestTriggerBtn" style="margin:20px auto 0 auto;">Start a Project Discussion</button>
                </div>
            `);

            const self = this;
            $('#nmGuestTriggerBtn').on('click', function() {
                self.openOnboardingModal();
            });
        }
    };

    $(document).ready(function() {
        if ($('#nmChatWorkspace').length) {
            NymiaChat.init();
        }
    });

})(jQuery);
