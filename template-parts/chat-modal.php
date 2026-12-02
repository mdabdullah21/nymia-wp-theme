<?php
/**
 * ========================================
 * NYMIA THEME - CHAT MODAL
 * ========================================
 * Chat interface for messaging between users
 * 
 * @package Nymia
 * @version 1.0
 */
?>

<!-- Floating Messenger Button -->
<div class="nymia-floating-messenger">
    <div class="nymia-floating-messenger-following" id="nymia-floating-recent" aria-live="polite" aria-label="<?php esc_attr_e('Recent chats', 'nymia'); ?>"></div>
    <div class="nymia-floating-notice" id="nymia-floating-notice" aria-live="assertive" aria-hidden="true"></div>
    <button type="button" class="nymia-floating-messenger-btn" id="nymia-floating-messenger-toggle">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
        <span class="nymia-messenger-badge" id="nymia-messenger-badge" style="display: none;">0</span>
    </button>
</div>

<!-- Conversations Drawer -->
<div id="nymia-conversations-drawer" class="nymia-conversations-drawer" style="display: none;">
    <div class="nymia-conversations-header">
        <h3>Messages</h3>
        <button type="button" class="nymia-conversations-close" id="nymia-conversations-close">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>
    <div class="nymia-conversations-list" id="nymia-conversations-list">
        <div class="nymia-conversations-empty">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <p>No conversations yet</p>
        </div>
    </div>
</div>

<!-- Chat Modal -->
<div id="nymia-chat-modal" class="nymia-chat-modal" style="display: none;">
    <div class="nymia-chat-container">
        <!-- Chat Header -->
        <div class="nymia-chat-header">
            <button type="button" class="nymia-chat-back" id="nymia-chat-back">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="15 18 9 12 15 6"></polyline>
                </svg>
            </button>
            <div class="nymia-chat-header-info">
                <img id="nymia-chat-avatar" src="" alt="" class="nymia-chat-header-avatar" />
                <div class="nymia-chat-header-text">
                    <h3 id="nymia-chat-name"></h3>
                    <span id="nymia-chat-status" class="nymia-chat-status offline">
                        <span class="nymia-chat-online-indicator-small"></span>
                        <span class="nymia-chat-status-text"><?php esc_html_e('Offline', 'nymia'); ?></span>
                    </span>
                </div>
            </div>
            <button type="button" class="nymia-chat-call" id="nymia-chat-call" title="<?php esc_attr_e('Start audio call', 'nymia'); ?>" aria-label="<?php esc_attr_e('Start audio call', 'nymia'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.33 1.78.62 2.63a2 2 0 0 1-.45 2.11L8 9.73a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.85.29 1.73.5 2.63.62A2 2 0 0 1 22 16.92z"></path>
                </svg>
            </button>
            <button type="button" class="nymia-chat-close" id="nymia-chat-close">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        
        <!-- Chat Messages -->
        <div class="nymia-chat-messages" id="nymia-chat-messages">
            <div class="nymia-chat-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <p>Start a conversation</p>
            </div>
        </div>

        <div class="nymia-chat-call-panel" id="nymia-chat-call-panel" hidden>
            <div class="nymia-chat-call-status" id="nymia-chat-call-status" role="status"></div>
            <div class="nymia-chat-call-actions">
                <button type="button" class="nymia-chat-call-action nymia-chat-call-accept" id="nymia-chat-call-accept" hidden><?php esc_html_e('Accept', 'nymia'); ?></button>
                <button type="button" class="nymia-chat-call-action nymia-chat-call-reject" id="nymia-chat-call-reject" hidden><?php esc_html_e('Decline', 'nymia'); ?></button>
                <button type="button" class="nymia-chat-call-action nymia-chat-call-end" id="nymia-chat-call-end" hidden><?php esc_html_e('End call', 'nymia'); ?></button>
            </div>
            <audio id="nymia-chat-call-audio" autoplay></audio>
        </div>
        
        <!-- Chat Input -->
        <div class="nymia-chat-input-wrapper">
            <textarea 
                id="nymia-chat-input" 
                class="nymia-chat-input" 
                placeholder="Type a message..." 
                rows="1"
                maxlength="500"></textarea>
            <button type="button" class="nymia-chat-send" id="nymia-chat-send">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </button>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    let currentRecipientId = null;
    let messageInterval = null;
    let conversationsInterval = null;
    const chatNonce = '<?php echo wp_create_nonce("nymia_chat_action"); ?>';
    const labelOnline = '<?php echo esc_js(__('Online', 'nymia')); ?>';
    const labelOffline = '<?php echo esc_js(__('Offline', 'nymia')); ?>';
    const labelLastSeen = '<?php echo esc_js(__('Last seen', 'nymia')); ?>';
    const labelAgo = '<?php echo esc_js(__('ago', 'nymia')); ?>';
    const labelCalling = '<?php echo esc_js(__('Calling...', 'nymia')); ?>';
    const labelIncomingCall = '<?php echo esc_js(__('Incoming audio call', 'nymia')); ?>';
    const labelConnected = '<?php echo esc_js(__('Audio call connected', 'nymia')); ?>';
    const labelCallEnded = '<?php echo esc_js(__('Call ended', 'nymia')); ?>';
    const labelMicrophoneError = '<?php echo esc_js(__('Microphone access is required for audio calls.', 'nymia')); ?>';
    const $chatStatus = $('#nymia-chat-status');
    const $callPanel = $('#nymia-chat-call-panel');
    const $callStatus = $('#nymia-chat-call-status');
    const $callAccept = $('#nymia-chat-call-accept');
    const $callReject = $('#nymia-chat-call-reject');
    const $callEnd = $('#nymia-chat-call-end');
    let peerConnection = null;
    let localStream = null;
    let pendingOffer = null;
    let activeCallUserId = null;
    let callState = 'idle';
    let callPollInterval = null;
    const processedCallSignals = {};
    const pendingIceCandidates = [];
    const rtcConfiguration = {
        iceServers: [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' },
            { urls: 'stun:stun2.l.google.com:19302' },
            { urls: 'stun:stun.cloudflare.com:3478' }
        ],
        iceCandidatePoolSize: 10
    };

    function formatMessageContent(rawText) {
        if (!rawText) return '';
        const escaped = $('<div>').text(rawText).html();
        const urlPattern = /(https?:\/\/[^\s<]+[^<.,:;"')\]\s]|www\.[^\s<]+[^<.,:;"')\]\s])/gi;
        const linked = escaped.replace(urlPattern, function(match) {
            let href = match;
            if (!href.startsWith('http://') && !href.startsWith('https://')) {
                href = 'https://' + href;
            }
            return `<a href="${href}" target="_blank" rel="noopener noreferrer" style="color: #38bdf8; text-decoration: underline; word-break: break-all;">${match}</a>`;
        });
        return linked.replace(/\n/g, '<br>');
    }

    function setChatStatus(isOnline, lastActiveHuman) {
        const $indicator = $chatStatus.find('.nymia-chat-online-indicator-small');
        const $text = $chatStatus.find('.nymia-chat-status-text');
        $chatStatus.removeClass('online offline');

        if (isOnline) {
            $chatStatus.addClass('online');
            $text.text(labelOnline);
        } else {
            $chatStatus.addClass('offline');
            if (lastActiveHuman) {
                $text.text(`${labelLastSeen} ${lastActiveHuman} ${labelAgo}`);
            } else {
                $text.text(labelOffline);
            }
        }
    }

    function showCallPanel(status, actions) {
        $callPanel.prop('hidden', false);
        $callStatus.text(status);
        $callAccept.prop('hidden', !actions.accept);
        $callReject.prop('hidden', !actions.reject);
        $callEnd.prop('hidden', !actions.end);
    }

    function hideCallPanel() {
        $callPanel.prop('hidden', true);
        $callAccept.prop('hidden', true);
        $callReject.prop('hidden', true);
        $callEnd.prop('hidden', true);
        $callStatus.text('');
    }

    function sendCallSignal(type, payload) {
        if (!activeCallUserId) return;

        const formData = new FormData();
        formData.append('action', 'nymia_chat_call_signal');
        formData.append('nonce', chatNonce);
        formData.append('recipient_id', activeCallUserId);
        formData.append('signal_type', type);
        formData.append('signal', payload ? JSON.stringify(payload) : '');

        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        });
    }

    function closePeerConnection() {
        if (peerConnection) {
            peerConnection.onicecandidate = null;
            peerConnection.ontrack = null;
            peerConnection.onconnectionstatechange = null;
            peerConnection.oniceconnectionstatechange = null;
            try {
                peerConnection.close();
            } catch (e) {}
            peerConnection = null;
        }
        if (localStream) {
            localStream.getTracks().forEach(track => track.stop());
            localStream = null;
        }
        const audioEl = document.getElementById('nymia-chat-call-audio');
        if (audioEl) {
            audioEl.srcObject = null;
        }
        pendingOffer = null;
        pendingIceCandidates.length = 0;
        callState = 'idle';
        activeCallUserId = null;
    }

    function endAudioCall(notifyUser, statusMessage) {
        if (notifyUser && activeCallUserId) {
            sendCallSignal('hangup');
        }
        closePeerConnection();
        if (statusMessage) {
            showCallPanel(statusMessage, { accept: false, reject: false, end: false });
            setTimeout(hideCallPanel, 1800);
        } else {
            hideCallPanel();
        }
    }

    function markCallConnected() {
        if (callState === 'connected') return;
        callState = 'connected';
        showCallPanel(labelConnected, { accept: false, reject: false, end: true });
    }

    function createPeerConnection() {
        peerConnection = new RTCPeerConnection(rtcConfiguration);
        peerConnection.onicecandidate = function(event) {
            if (event.candidate) {
                sendCallSignal('ice', event.candidate.toJSON ? event.candidate.toJSON() : event.candidate);
            }
        };
        peerConnection.ontrack = function(event) {
            const audioEl = document.getElementById('nymia-chat-call-audio');
            if (audioEl) {
                const stream = (event.streams && event.streams[0]) ? event.streams[0] : new MediaStream([event.track]);
                audioEl.srcObject = stream;
                audioEl.play().catch(err => console.log('Autoplay error:', err));
            }
            markCallConnected();
        };
        peerConnection.onconnectionstatechange = function() {
            if (!peerConnection) return;
            if (peerConnection.connectionState === 'connected') {
                markCallConnected();
            }
            if (['failed', 'disconnected', 'closed'].includes(peerConnection.connectionState)) {
                endAudioCall(false, labelCallEnded);
            }
        };
        peerConnection.oniceconnectionstatechange = function() {
            if (!peerConnection) return;
            if (peerConnection.iceConnectionState === 'connected' || peerConnection.iceConnectionState === 'completed') {
                markCallConnected();
            } else if (['failed', 'closed'].includes(peerConnection.iceConnectionState)) {
                endAudioCall(false, labelCallEnded);
            }
        };
        if (localStream) {
            localStream.getTracks().forEach(track => peerConnection.addTrack(track, localStream));
        }
    }

    async function prepareLocalAudio() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            throw new Error(labelMicrophoneError);
        }
        localStream = await navigator.mediaDevices.getUserMedia({
            audio: {
                echoCancellation: true,
                noiseSuppression: true,
                autoGainControl: true
            },
            video: false
        });
    }

    async function startAudioCall() {
        if (!currentRecipientId || callState !== 'idle') return;
        activeCallUserId = currentRecipientId;
        callState = 'outgoing';
        showCallPanel(labelCalling, { accept: false, reject: false, end: true });
        try {
            await prepareLocalAudio();
            createPeerConnection();
            const offer = await peerConnection.createOffer();
            await peerConnection.setLocalDescription(offer);
            sendCallSignal('offer', offer);
        } catch (error) {
            endAudioCall(false);
            alert(error.message || labelMicrophoneError);
        }
    }

    async function acceptAudioCall() {
        if (!pendingOffer || !activeCallUserId) return;
        callState = 'answering';
        showCallPanel('Connecting...', { accept: false, reject: false, end: true });
        try {
            await prepareLocalAudio();
            createPeerConnection();
            await peerConnection.setRemoteDescription(new RTCSessionDescription(pendingOffer));
            pendingOffer = null;
            for (const candidate of pendingIceCandidates.splice(0)) {
                try {
                    await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
                } catch (e) {}
            }
            const answer = await peerConnection.createAnswer();
            await peerConnection.setLocalDescription(answer);
            sendCallSignal('answer', answer);
        } catch (error) {
            console.error('Accept audio call error:', error);
            endAudioCall(true, labelCallEnded);
        }
    }

    function rejectAudioCall() {
        sendCallSignal('reject');
        endAudioCall(false, labelCallEnded);
    }

    let callPollInFlight = false;
    function pollCallSignals() {
        if (document.hidden || callPollInFlight) return;
        if (callState === 'idle' && !$('#nymia-chat-modal').is(':visible')) {
            try {
                const lastCallTs = parseInt(localStorage.getItem('aanur_call_poll_ts') || '0', 10);
                if (Date.now() - lastCallTs < 25000) return;
                localStorage.setItem('aanur_call_poll_ts', String(Date.now()));
            } catch (e) {}
        }
        callPollInFlight = true;
        const formData = new FormData();
        formData.append('action', 'nymia_poll_chat_call_signals');
        formData.append('nonce', chatNonce);
        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (!response.success || !response.data || !response.data.signals) return;
                const typePriority = { 'offer': 1, 'answer': 2, 'ice': 3, 'reject': 4, 'hangup': 5, 'cancel': 6 };
                const signals = response.data.signals.slice().sort((a, b) => (typePriority[a.type] || 99) - (typePriority[b.type] || 99));
                signals.forEach(handleCallSignal);
            },
            complete: function() {
                callPollInFlight = false;
            }
        });
    }

    function scheduleCallPoll() {
        if (callPollInterval) clearTimeout(callPollInterval);
        const delay = (callState !== 'idle') ? 1500 : ($('#nymia-chat-modal').is(':visible') ? 5000 : 45000);
        callPollInterval = setTimeout(function() {
            pollCallSignals();
            scheduleCallPoll();
        }, delay);
    }

    async function handleCallSignal(event) {
        if (!event.id || processedCallSignals[event.id]) return;
        processedCallSignals[event.id] = true;

        if (event.type === 'offer') {
            if (callState !== 'idle') return;
            activeCallUserId = parseInt(event.sender_id, 10);
            currentRecipientId = activeCallUserId;
            $('#nymia-chat-name').text(event.sender_name || 'User');
            $('#nymia-chat-avatar').attr('src', event.sender_avatar || '');
            $('#nymia-chat-modal').fadeIn(300);
            pendingOffer = event.signal;
            callState = 'incoming';
            showCallPanel(labelIncomingCall, { accept: true, reject: true, end: false });
            return;
        }

        if (parseInt(event.sender_id, 10) !== activeCallUserId) return;
        if (event.type === 'answer' && peerConnection) {
            showCallPanel('Connecting...', { accept: false, reject: false, end: true });
            try {
                await peerConnection.setRemoteDescription(new RTCSessionDescription(event.signal));
                for (const candidate of pendingIceCandidates.splice(0)) {
                    await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
                }
            } catch (e) {
                console.warn('Set remote description error:', e);
            }
            return;
        }
        if (event.type === 'ice') {
            try {
                const candidate = new RTCIceCandidate(event.signal);
                if (peerConnection && peerConnection.remoteDescription) {
                    await peerConnection.addIceCandidate(candidate);
                } else {
                    pendingIceCandidates.push(candidate);
                }
            } catch (e) {
                console.warn('Add ice candidate error:', e);
            }
            return;
        }
        if (['hangup', 'reject', 'cancel'].includes(event.type)) {
            endAudioCall(false, labelCallEnded);
        }
    }

    $('#nymia-chat-call').on('click', startAudioCall);
    $callAccept.on('click', acceptAudioCall);
    $callReject.on('click', rejectAudioCall);
    $callEnd.on('click', function() {
        endAudioCall(true, labelCallEnded);
    });
    if (window.RTCPeerConnection) {
        scheduleCallPoll();
    }

    function fetchChatStatus(userId) {
        if (!userId) return;

        const formData = new FormData();
        formData.append('action', 'nymia_get_user_status');
        formData.append('nonce', chatNonce);
        formData.append('user_id', userId);

        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data) {
                    setChatStatus(response.data.is_online, response.data.last_active_human);
                }
            }
        });
    }

    function pingChatActivity() {
        if (document.hidden) return;
        try {
            const lastPing = parseInt(localStorage.getItem('aanur_chat_ping_ts') || '0', 10);
            if (Date.now() - lastPing < 45000) return;
            localStorage.setItem('aanur_chat_ping_ts', String(Date.now()));
        } catch (e) {}

        const formData = new FormData();
        formData.append('action', 'nymia_chat_ping');
        formData.append('nonce', chatNonce);

        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        });
    }

    pingChatActivity();
    setInterval(pingChatActivity, 60000);
    
    // Open chat with user
    window.openChat = function(userId, userName, userAvatar, isOnline = null, lastActiveHuman = '') {
        $('#nymia-conversations-drawer').fadeOut(300);
        currentRecipientId = userId;
        $('#nymia-chat-name').text(userName);
        $('#nymia-chat-avatar').attr('src', userAvatar);
        $('#nymia-chat-modal').fadeIn(300);
        if (isOnline === true || isOnline === false) {
            setChatStatus(isOnline, lastActiveHuman);
        } else {
            setChatStatus(false, '');
        }
        fetchChatStatus(userId);
        loadMessages();
        
        // Start auto-refresh while chat modal is open
        if (messageInterval) clearInterval(messageInterval);
        messageInterval = setInterval(loadMessages, 3000);
        if (window.RTCPeerConnection) {
            scheduleCallPoll();
        }
        
        // Focus input
        setTimeout(() => $('#nymia-chat-input').focus(), 400);
    };
    
    // Close chat
    function closeChat() {
        if (callState !== 'idle') {
            endAudioCall(true);
        }
        $('#nymia-chat-modal').fadeOut(300);
        if (messageInterval) {
            clearInterval(messageInterval);
            messageInterval = null;
        }
        currentRecipientId = null;
    }
    
    $('#nymia-chat-close').on('click', closeChat);
    $('#nymia-chat-back').on('click', function() {
        closeChat();
        showConversations();
    });
    
    // Click outside to close
    $('#nymia-chat-modal').on('click', function(e) {
        if ($(e.target).is('#nymia-chat-modal')) {
            closeChat();
            showConversations();
        }
    });
    
    // Floating messenger toggle
    $('#nymia-floating-messenger-toggle').on('click', function() {
        if ($('#nymia-chat-modal').is(':visible')) {
            closeChat();
        }
        showConversations();
    });
    
    // Close conversations drawer
    $('#nymia-conversations-close').on('click', function() {
        $('#nymia-conversations-drawer').fadeOut(300);
        if (conversationsInterval) clearInterval(conversationsInterval);
        conversationsInterval = setInterval(function() {
            if (!document.hidden) loadConversations(false);
        }, 60000);
    });
    
    // Show conversations drawer
    function showConversations() {
        $('#nymia-conversations-drawer').fadeIn(300);
        loadConversations(true);
        
        // Refresh faster only while drawer is open and tab is visible
        if (conversationsInterval) clearInterval(conversationsInterval);
        conversationsInterval = setInterval(function() {
            if (!document.hidden) loadConversations(true);
        }, 10000);
    }
    
    // Load conversations
    function loadConversations(force) {
        if (document.hidden && !force) return;
        if (!force) {
            try {
                const lastConvTs = parseInt(localStorage.getItem('aanur_conv_poll_ts') || '0', 10);
                if (Date.now() - lastConvTs < 45000) return;
                localStorage.setItem('aanur_conv_poll_ts', String(Date.now()));
            } catch (e) {}
        }
        const formData = new FormData();
        formData.append('action', 'nymia_get_chat_conversations');
        formData.append('nonce', chatNonce);
        
        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data.conversations) {
                    renderConversations(response.data.conversations);
                }
                if (response.success && response.data.notifications) {
                    renderFloatingNotifications(response.data.notifications);
                }
            }
        });
    }
    
    // Render conversations
    function renderConversations(conversations) {
        const container = $('#nymia-conversations-list');
        const recentContainer = $('#nymia-floating-recent');
        
        if (!conversations || conversations.length === 0) {
            container.html(`
                <div class="nymia-conversations-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <p>No conversations yet</p>
                </div>
            `);
            $('#nymia-messenger-badge').hide();
            if (recentContainer.length) {
                recentContainer.html('');
            }
            return;
        }
        
        let totalUnread = 0;
        let html = '';
        let recentHtml = '';
        conversations.forEach(conv => {
            totalUnread += conv.unread_count;
            const time = new Date(conv.last_message_time);
            const timeStr = time.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
            const lastActiveHuman = conv.last_active_human || '';
            const isOnline = !!conv.is_online;
            const indicatorClass = isOnline ? 'is-online' : 'is-offline';
            const indicatorTitle = isOnline ? labelOnline : (lastActiveHuman ? `${labelLastSeen} ${lastActiveHuman} ${labelAgo}` : labelOffline);
            const lastActiveEsc = lastActiveHuman.replace(/'/g, "\\'");
            const indicatorTitleAttr = indicatorTitle.replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            const userNameEsc = conv.user_name.replace(/'/g, "\\'");
            
            html += `
                <div class="nymia-conversation-item" onclick="openChat(${conv.user_id}, '${userNameEsc}', '${conv.user_avatar}', ${isOnline ? 'true' : 'false'}, '${lastActiveEsc}');">
                    <div class="nymia-conversation-avatar-wrapper">
                        <img src="${conv.user_avatar}" alt="${conv.user_name}" class="nymia-conversation-avatar" />
                        <span class="nymia-conversation-online-indicator ${indicatorClass}" title="${indicatorTitleAttr}"></span>
                    </div>
                    <div class="nymia-conversation-info">
                        <div class="nymia-conversation-header">
                            <span class="nymia-conversation-name">${conv.user_name}</span>
                            <span class="nymia-conversation-time">${timeStr}</span>
                        </div>
                        <p class="nymia-conversation-preview">${conv.last_message}</p>
                    </div>
                    ${conv.unread_count > 0 ? `<span class="nymia-conversation-unread">${conv.unread_count}</span>` : ''}
                </div>
            `;
        });
        
        container.html(html);
        
        if (recentContainer.length) {
            const maxRecent = 4;
            recentHtml = conversations.slice(0, maxRecent).map(conv => {
                const lastActiveHuman = conv.last_active_human || '';
                const isOnline = !!conv.is_online;
                const userNameEsc = conv.user_name.replace(/'/g, "\\'");
                const lastActiveEsc = lastActiveHuman.replace(/'/g, "\\'");
                const preview = (conv.last_message || '').replace(/'/g, "\\'");
                const statusLabel = isOnline ? labelOnline : (lastActiveHuman ? `${labelLastSeen} ${lastActiveHuman} ${labelAgo}` : labelOffline);
                const statusLabelAttr = statusLabel.replace(/"/g, '&quot;').replace(/'/g, '&#039;');
                const unreadBadge = conv.unread_count > 0 ? `<span class="nymia-floating-recent-unread">${conv.unread_count > 9 ? '9+' : conv.unread_count}</span>` : '';
                return `
                    <button type="button" class="nymia-floating-recent-item" title="${statusLabelAttr}" onclick="openChat(${conv.user_id}, '${userNameEsc}', '${conv.user_avatar}', ${isOnline ? 'true' : 'false'}, '${lastActiveEsc}');">
                        <span class="nymia-floating-recent-avatar">
                            <img src="${conv.user_avatar}" alt="${conv.user_name}" />
                            <span class="nymia-floating-recent-status ${isOnline ? 'is-online' : 'is-offline'}"></span>
                            ${unreadBadge}
                        </span>
                        <span class="nymia-floating-recent-name">
                            <strong>${conv.user_name}</strong>
                            <em>${preview}</em>
                        </span>
                    </button>
                `;
            }).join('');
            recentContainer.html(recentHtml);
        }
        
        // Update badge
        if (totalUnread > 0) {
            $('#nymia-messenger-badge').text(totalUnread > 99 ? '99+' : totalUnread).show();
        } else {
            $('#nymia-messenger-badge').hide();
        }
    }
    
    // Render notification previews
    function renderFloatingNotifications(notifications) {
        const noticeContainer = $('#nymia-floating-notice');
        if (!noticeContainer.length) {
            return;
        }

        if (!notifications || !notifications.length) {
            noticeContainer.removeClass('is-visible').attr('aria-hidden', 'true').html('');
            return;
        }

        const maxNotices = 3;
        const content = notifications.slice(0, maxNotices).map(function (item) {
            const sender = item.user_name || '<?php echo esc_js(__('Unknown user', 'nymia')); ?>';
            const preview = item.preview || '';
            const unread = item.unread_count || 0;
            const safeSender = $('<div>').text(sender).html();
            const safePreview = $('<div>').text(preview).html();
            const unreadBadge = unread > 0 ? `<span class="nymia-floating-notice-badge">${unread > 9 ? '9+' : unread}</span>` : '';

            return `
                <button type="button" class="nymia-floating-notice-item" onclick="openChat(${item.user_id}, '${safeSender.replace(/'/g, "\\'")}', '${item.user_avatar}', ${item.is_online ? 'true' : 'false'}, '${(item.last_active_human || '').replace(/'/g, "\\'")}');">
                    <span class="nymia-floating-notice-avatar">
                        <img src="${item.user_avatar}" alt="${safeSender}">
                        <span class="nymia-floating-notice-status ${item.is_online ? 'is-online' : 'is-offline'}"></span>
                    </span>
                    <span class="nymia-floating-notice-body">
                        <strong>${safeSender}</strong>
                        <em>${safePreview}</em>
                    </span>
                    ${unreadBadge}
                </button>
            `;
        }).join('');

        noticeContainer.html(content).addClass('is-visible').attr('aria-hidden', 'false');

        clearTimeout(noticeContainer.data('dismissTimeout'));
        const timeout = setTimeout(function () {
            noticeContainer.removeClass('is-visible').attr('aria-hidden', 'true');
        }, 5000);
        noticeContainer.data('dismissTimeout', timeout);
    }
    
    // Load conversations on page load (and slow 60s background refresh while visible)
    if (!document.hidden) loadConversations(false);
    if (conversationsInterval) clearInterval(conversationsInterval);
    conversationsInterval = setInterval(function() {
        if (!document.hidden) loadConversations(false);
    }, 60000);
    
    // Send message
    function sendMessage() {
        const message = $('#nymia-chat-input').val().trim();
        if (!message || !currentRecipientId) return;
        
        const formData = new FormData();
        formData.append('action', 'nymia_send_chat_message');
        formData.append('nonce', chatNonce);
        formData.append('recipient_id', currentRecipientId);
        formData.append('message', message);
        
        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#nymia-chat-input').val('');
                    loadMessages();
                } else {
                    alert(response.data.message || 'Failed to send message');
                }
            },
            error: function() {
                alert('Error sending message');
            }
        });
    }
    
    // Send button click
    $('#nymia-chat-send').on('click', sendMessage);
    
    // Enter key to send
    $('#nymia-chat-input').on('keypress', function(e) {
        if (e.which === 13 && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
    
    // Auto-resize textarea
    $('#nymia-chat-input').on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    // Load messages
    function loadMessages() {
        if (!currentRecipientId || document.hidden) return;
        
        const formData = new FormData();
        formData.append('action', 'nymia_get_chat_messages');
        formData.append('nonce', chatNonce);
        formData.append('other_user_id', currentRecipientId);
        
        $.ajax({
            url: nymiaAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success && response.data.messages) {
                    renderMessages(response.data.messages);
                    fetchChatStatus(currentRecipientId);
                }
            }
        });
    }
    
    // Render messages
    function renderMessages(messages) {
        const container = $('#nymia-chat-messages');
        const currentUserId = <?php echo get_current_user_id(); ?>;
        
        if (!messages || messages.length === 0) {
            container.html(`
                <div class="nymia-chat-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <p>Start a conversation</p>
                </div>
            `);
            return;
        }
        
        let html = '';
        messages.forEach(msg => {
            const isOwn = msg.sender_id == currentUserId;
            const time = new Date(msg.time);
            const timeStr = time.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
            
            html += `
                <div class="nymia-chat-message ${isOwn ? 'nymia-chat-message-own' : ''}">
                    ${!isOwn ? `<img src="${msg.sender_avatar}" alt="${$('<div>').text(msg.sender_name || 'User').html()}" class="nymia-chat-message-avatar" />` : ''}
                    <div class="nymia-chat-message-content">
                        <div class="nymia-chat-message-bubble">
                            <p>${formatMessageContent(msg.message || '')}</p>
                            <span class="nymia-chat-message-time">${timeStr}</span>
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
        container.scrollTop(container[0].scrollHeight);
    }
});
</script>

