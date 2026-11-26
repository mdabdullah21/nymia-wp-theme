/**
 * Nymia Marketplace Frontend Dashboard Scripts & Chart.js Visualizations
 */

jQuery(document).ready(function($) {
    'use strict';

    // -------------------------------------------------------------
    // 1. REALTIME DELIVERY COUNTDOWN TIMERS
    // -------------------------------------------------------------
    function updateCountdownClocks() {
        $('.nymia-countdown-timer').each(function() {
            var $timer = $(this);
            var deadline = parseInt($timer.data('deadline'), 10);
            var isPaused = $timer.data('paused') === true || $timer.data('paused') === 1;

            if (isPaused || isNaN(deadline) || deadline <= 0) {
                return;
            }

            var now = Math.floor(Date.now() / 1000);
            var diff = deadline - now;

            if (diff <= 0) {
                $timer.find('.nymia-digit-num').text('00');
                $timer.closest('.nymia-countdown-banner').css('background', '#7f1d1d');
                $timer.find('.nymia-countdown-status-text').text('DELIVERY OVERDUE').css('color', '#fca5a5');
                return;
            }

            var days = Math.floor(diff / (24 * 3600));
            var hours = Math.floor((diff % (24 * 3600)) / 3600);
            var mins = Math.floor((diff % 3600) / 60);
            var secs = Math.floor(diff % 60);

            $timer.find('.digit-days').text(days < 10 ? '0' + days : days);
            $timer.find('.digit-hours').text(hours < 10 ? '0' + hours : hours);
            $timer.find('.digit-mins').text(mins < 10 ? '0' + mins : mins);
            $timer.find('.digit-secs').text(secs < 10 ? '0' + secs : secs);
        });
    }

    if ($('.nymia-countdown-timer').length > 0) {
        updateCountdownClocks();
        setInterval(updateCountdownClocks, 1000);
    }

    // -------------------------------------------------------------
    // 2. MODAL CONTROLLERS (Intake & Revisions)
    // -------------------------------------------------------------
    $('[data-open-modal]').on('click', function(e) {
        e.preventDefault();
        var targetModalId = $(this).data('open-modal');
        $('#' + targetModalId).addClass('active');
    });

    $('[data-close-modal], .nymia-modal-backdrop').on('click', function(e) {
        if ($(e.target).hasClass('nymia-modal-backdrop') || $(this).data('close-modal')) {
            $('.nymia-modal-backdrop').removeClass('active');
        }
    });

    // -------------------------------------------------------------
    // 3. CLIENT PORTAL ACTION HANDLERS
    // -------------------------------------------------------------
    // Approve & Complete Deliverable
    $(document).on('click', '.btn-approve-delivery', function(e) {
        e.preventDefault();
        var orderId = $(this).data('order-id');
        if (!confirm('Are you sure you want to approve this delivery and complete the order? Escrow clearance will initiate.')) {
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text('Approving...');

        $.post(nymiaMarketplace.ajaxUrl, {
            action: 'nymia_approve_delivery',
            security: nymiaMarketplace.nonce,
            order_id: orderId
        }, function(res) {
            if (res.success) {
                location.reload();
            } else {
                alert(res.data ? res.data.message : 'Approval failed.');
                $btn.prop('disabled', false).text('Approve & Complete');
            }
        });
    });

    // 1-Click "Work Together Again" Rehire
    $(document).on('click', '.btn-rehire-rep', function(e) {
        e.preventDefault();
        var repId = $(this).data('rep-id');
        var gigId = $(this).data('gig-id');
        
        // Open chat thread directly with rep or redirect to checkout
        window.location.href = '/messages?rep_id=' + repId + '&rehire_gig=' + gigId;
    });

    // -------------------------------------------------------------
    // 4. CHART.JS EXECUTIVE DASHBOARD VISUALIZATIONS
    // -------------------------------------------------------------
    if (typeof Chart !== 'undefined') {
        // Revenue & Commission Line/Bar Chart
        var revCanvas = document.getElementById('nymiaRevenueChart');
        if (revCanvas) {
            new Chart(revCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                    datasets: [
                        {
                            label: 'Gross Platform Volume ($)',
                            data: [12400, 15800, 18900, 24500, 28200, 34000, 39500, 42000, 48500, 56000, 62400, 71500],
                            borderColor: '#0f172a',
                            backgroundColor: 'rgba(15, 23, 42, 0.05)',
                            tension: 0.3,
                            fill: true,
                            borderWidth: 2.5
                        },
                        {
                            label: 'Rep Commissions Cleared ($)',
                            data: [1860, 2370, 2835, 3675, 4230, 5100, 5925, 6300, 7275, 8400, 9360, 10725],
                            borderColor: '#10b981',
                            backgroundColor: 'transparent',
                            tension: 0.3,
                            borderWidth: 2,
                            borderDash: [5, 5]
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { family: '-apple-system, BlinkMacSystemFont, sans-serif', size: 12 } } }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { callback: function(val) { return '$' + val.toLocaleString(); } }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // Service Verticals Distribution Doughnut Chart
        var vertCanvas = document.getElementById('nymiaVerticalsChart');
        if (vertCanvas) {
            new Chart(vertCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Web Dev', 'UI/UX Design', 'Flutter App', 'WordPress', 'Shopify', 'SEO & Marketing'],
                    datasets: [{
                        data: [35, 22, 16, 12, 9, 6],
                        backgroundColor: ['#0f172a', '#2563eb', '#10b981', '#f59e0b', '#7c3aed', '#64748b'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } }
                    },
                    cutout: '72%'
                }
            });
        }
    }
});
