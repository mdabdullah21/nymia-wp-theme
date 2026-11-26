<?php
/**
 * Template Name: Create
 * Description: Create new content - Go Live, Audio, Ebook, or Text
 */

// Enqueue ebook styles and scripts
function nymia_enqueue_ebook_assets() {
    wp_enqueue_style('nymia-ebook-style', get_template_directory_uri() . '/create-ebook/css/ebook.css', array(), '1.0');
    wp_enqueue_script('nymia-ebook-script', get_template_directory_uri() . '/create-ebook/js/ebook.js', array('jquery'), '1.0', true);
    
    // Localize ebook script with ebookNonce
    wp_localize_script('nymia-ebook-script', 'ebookNonce', wp_create_nonce('nymia_upload_ebook'));
}
add_action('wp_enqueue_scripts', 'nymia_enqueue_ebook_assets');

get_header();

$text_posts = function_exists('nymia_get_recent_social_posts') ? nymia_get_recent_social_posts(8) : array();
$current_user_id = get_current_user_id();
$live_schedules = function_exists('nymia_get_creator_stream_schedules') ? nymia_get_creator_stream_schedules($current_user_id) : array();
$schedule_now = current_time('timestamp');
$next_schedule = null;
if (!empty($live_schedules)) {
    $sorted_schedules = $live_schedules;
    usort($sorted_schedules, function ($a, $b) {
        return ($a['start_timestamp'] ?? 0) <=> ($b['start_timestamp'] ?? 0);
    });
    foreach ($sorted_schedules as $schedule_item) {
        if (!empty($schedule_item['start_timestamp']) && $schedule_item['start_timestamp'] >= $schedule_now) {
            $next_schedule = $schedule_item;
            break;
        }
    }
}
$schedule_config = array(
    'ajaxUrl'      => admin_url('admin-ajax.php'),
    'createNonce'  => wp_create_nonce('nymia_schedule_live_stream'),
    'deleteNonce'  => wp_create_nonce('nymia_delete_stream_schedule'),
    'schedules'    => $live_schedules,
    'serverNow'    => $schedule_now,
);
if ($next_schedule) {
    $schedule_config['nextSchedule'] = $next_schedule;
}
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>  
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-create-container">
            <div class="nymia-create-main">
                <!-- Content Type Tabs -->
                <div class="nymia-create-tabs">
                    <button type="button" class="nymia-create-tab active" data-tab="live">
                        <?php esc_html_e('Go Live', 'nymia'); ?>
                    </button>
                    <button type="button" class="nymia-create-tab" data-tab="audio">
                        <?php esc_html_e('Audio', 'nymia'); ?>
                    </button>
                    <button type="button" class="nymia-create-tab" data-tab="ebook">
                        <?php esc_html_e('Ebook', 'nymia'); ?>
                    </button>
                    <button type="button" class="nymia-create-tab" data-tab="text">
                        <?php esc_html_e('Text', 'nymia'); ?>
                    </button>
                </div>

                <!-- Go Live Content -->
                <div class="nymia-create-content active" id="content-live">
                    <div class="nymia-create-header">
                        <h1><?php esc_html_e('Live Audio Streaming', 'nymia'); ?></h1>
                        <p class="nymia-create-subtitle"><?php esc_html_e('Start your live audio session and connect with your followers', 'nymia'); ?></p>
                    </div>

                    <!-- Stream Control -->
                    <div class="nymia-stream-control">
                        <h2><?php esc_html_e('Stream Control', 'nymia'); ?></h2>
                        
                        <form id="streamSetupForm" class="nymia-stream-form">
                            <div class="nymia-form-group">
                                <label for="stream_title"><?php esc_html_e('Stream Title', 'nymia'); ?></label>
                                <input type="text" id="stream_title" name="stream_title" placeholder="<?php esc_attr_e('Enter Stream Title', 'nymia'); ?>" required />
                            </div>

                            <div class="nymia-stream-options">
                                <div class="nymia-paid-access">
                                    <label class="nymia-toggle-wrapper">
                                        <input type="checkbox" id="paid_access" name="paid_access" />
                                        <span class="nymia-toggle-slider"></span>
                                    </label>
                                    <span class="nymia-toggle-label"><?php esc_html_e('Paid Access', 'nymia'); ?></span>
                                    <div class="nymia-price-input">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="16"></line>
                                            <line x1="8" y1="12" x2="16" y2="12"></line>
                                        </svg>
                                        <input type="number" id="stream_price" name="stream_price" value="0.00" step="0.01" min="0" disabled />
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; gap: 10px; align-items: center;">
                                <button type="submit" id="nymiaGoLiveBtn" class="nymia-btn-continue">
                                    <?php esc_html_e('Go Live', 'nymia'); ?>
                                </button>
                            </div>
                        </form>
                    </div>

                    <?php
                    $countdown_style = empty($next_schedule) ? 'style="display:none;"' : '';
                    $next_schedule_title = $next_schedule['title'] ?? '';
                    $next_schedule_time = $next_schedule && !empty($next_schedule['start_timestamp'])
                        ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $next_schedule['start_timestamp'])
                        : '';
                    $schedule_min_attr = date_i18n('Y-m-d\TH:i', $schedule_now + 900);
                    ?>
                    <div class="nymia-schedule-next-card" id="nymiaScheduleCountdownCard" <?php echo $countdown_style; ?>>
                        <div>
                            <p class="nymia-schedule-label"><?php esc_html_e('Next Scheduled Stream', 'nymia'); ?></p>
                            <h3 class="nymia-schedule-countdown-title" id="nymiaScheduleCountdownTitle">
                                <?php echo esc_html($next_schedule_title); ?>
                            </h3>
                            <p class="nymia-schedule-date" id="nymiaScheduleCountdownDate">
                                <?php echo esc_html($next_schedule_time); ?>
                            </p>
                            <p class="nymia-schedule-countdown-hint" id="nymiaScheduleCountdownHint">
                                <?php esc_html_e('Your stream will start automatically when the countdown reaches zero.', 'nymia'); ?>
                            </p>
                        </div>
                        <div class="nymia-schedule-countdown" id="nymiaScheduleCountdown">--:--:--</div>
                    </div>

                    <div class="nymia-schedule-manager">
                        <div class="nymia-schedule-card">
                            <h3><?php esc_html_e('Schedule your stream', 'nymia'); ?></h3>
                            <p class="nymia-schedule-helper">
                                <?php esc_html_e('Pick a future time to automatically start a live session. We will trigger the Go Live button for you when the timer finishes.', 'nymia'); ?>
                            </p>
                            <form id="nymiaScheduleStreamForm" class="nymia-stream-form">
                                <div class="nymia-schedule-form-grid">
                                    <div class="nymia-form-group">
                                        <label for="nymia-schedule-title"><?php esc_html_e('Stream Title', 'nymia'); ?></label>
                                        <input type="text" id="nymia-schedule-title" name="title" placeholder="<?php esc_attr_e('Morning Motivation Session', 'nymia'); ?>" required />
                                    </div>
                                    <div class="nymia-form-group">
                                        <label for="nymia-schedule-start"><?php esc_html_e('Start Time', 'nymia'); ?></label>
                                        <input type="datetime-local" id="nymia-schedule-start" name="start_time" min="<?php echo esc_attr($schedule_min_attr); ?>" required />
                                    </div>
                                    <div class="nymia-form-group">
                                        <label for="nymia-schedule-duration"><?php esc_html_e('Planned Duration (minutes)', 'nymia'); ?></label>
                                        <input type="number" id="nymia-schedule-duration" name="duration" min="10" max="480" value="60" />
                                    </div>
                                </div>
                                <div class="nymia-schedule-inline" style="margin-top: 18px;">
                                    <button type="submit" class="nymia-btn-continue" style="flex: none; padding: 12px 24px;">
                                        <?php esc_html_e('Add Schedule', 'nymia'); ?>
                                    </button>
                                    <div id="nymiaScheduleMessage" class="nymia-schedule-message" role="status" aria-live="polite"></div>
                                </div>
                            </form>
                        </div>

                        <div class="nymia-schedule-card">
                            <h3><?php esc_html_e('Upcoming schedules', 'nymia'); ?></h3>
                            <p class="nymia-schedule-helper">
                                <?php esc_html_e('You can start early or remove a schedule at any time.', 'nymia'); ?>
                            </p>
                            <div class="nymia-schedule-list" id="nymiaScheduleList">
                                <?php if (!empty($live_schedules)) : ?>
                                    <?php foreach ($live_schedules as $schedule) :
                                        if (empty($schedule['start_timestamp'])) {
                                            continue;
                                        }
                                        $formatted_date = date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $schedule['start_timestamp']);
                                        $duration_label = sprintf(
                                            _n('%d minute planned', '%d minutes planned', max(1, intval($schedule['duration'] ?? 60)), 'nymia'),
                                            max(1, intval($schedule['duration'] ?? 60))
                                        );
                                    ?>
                                        <div class="nymia-schedule-row" data-schedule-id="<?php echo esc_attr($schedule['id']); ?>" data-schedule-start="<?php echo esc_attr($schedule['start_timestamp']); ?>">
                                            <div>
                                                <h4><?php echo esc_html($schedule['title']); ?></h4>
                                                <p><?php echo esc_html($formatted_date . ' • ' . $duration_label); ?></p>
                                            </div>
                                            <div class="nymia-schedule-actions">
                                                <button type="button" class="nymia-schedule-btn primary" data-schedule-start-btn="<?php echo esc_attr($schedule['id']); ?>">
                                                    <?php esc_html_e('Start now', 'nymia'); ?>
                                                </button>
                                                <button type="button" class="nymia-schedule-btn danger" data-schedule-delete="<?php echo esc_attr($schedule['id']); ?>">
                                                    <?php esc_html_e('Delete', 'nymia'); ?>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <div class="nymia-schedule-empty" data-schedule-empty>
                                        <?php esc_html_e('No scheduled sessions yet. Add your first schedule to automate your next live event.', 'nymia'); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Discover Live Streams -->
                    <div class="nymia-discover-streams">
                        <h2><?php esc_html_e('Discover Live Streams', 'nymia'); ?></h2>
                        
                        <div class="nymia-live-streams-grid">
                            <?php
                            // Dummy live streams data
                            $live_streams = array(
                                array(
                                    'title' => 'Morning Motivation Session',
                                    'author' => 'Sarah Johnson',
                                    'viewers' => 123,
                                    'tips' => 50,
                                ),
                                array(
                                    'title' => 'Morning Motivation Session',
                                    'author' => 'Sarah Johnson',
                                    'viewers' => 123,
                                    'tips' => 50,
                                ),
                                array(
                                    'title' => 'Morning Motivation Session',
                                    'author' => 'Sarah Johnson',
                                    'viewers' => 123,
                                    'tips' => 50,
                                ),
                            );

                            foreach ($live_streams as $stream) :
                            ?>
                                <div class="nymia-live-stream-card">
                                    <div class="nymia-live-badge">
                                        <span class="nymia-live-dot"></span>
                                        <?php esc_html_e('Live', 'nymia'); ?>
                                    </div>
                                    <?php if (is_user_logged_in() && in_array('subscriber', (array) wp_get_current_user()->roles)) : ?>
                                    <button type="button" class="nymia-join-btn" data-stream-ref="<?php echo esc_attr($stream['title']); ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path>
                                        </svg>
                                        <?php esc_html_e('Join', 'nymia'); ?>
                                    </button>
                                    <?php else: ?>
                                    <button type="button" class="nymia-join-btn" disabled title="<?php esc_attr_e('Only subscribers can join live streams', 'nymia'); ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"></path>
                                        </svg>
                                        <?php esc_html_e('Join', 'nymia'); ?>
                                    </button>
                                    <?php endif; ?>
                                    
                                    <div class="nymia-stream-info">
                                        <h3><?php echo esc_html($stream['title']); ?></h3>
                                        <p class="nymia-stream-author"><?php echo esc_html('by ' . $stream['author']); ?></p>
                                        
                                        <div class="nymia-stream-stats">
                                            <span class="nymia-stat-item">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="9" cy="7" r="4"></circle>
                                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                                </svg>
                                                <?php echo esc_html($stream['viewers']); ?>
                                            </span>
                                            <span class="nymia-stat-item">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <line x1="12" y1="8" x2="12" y2="16"></line>
                                                    <line x1="8" y1="12" x2="16" y2="12"></line>
                                                </svg>
                                                <?php echo esc_html($stream['tips']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Audio Content -->
                <div class="nymia-create-content" id="content-audio">
                    <div class="nymia-create-header">
                        <h1><?php esc_html_e('Upload Audio Post', 'nymia'); ?></h1>
                        <p class="nymia-create-subtitle"><?php esc_html_e('Share your audio with your audience.', 'nymia'); ?></p>
                    </div>

                    <!-- Audio Control -->
                    <div class="nymia-stream-control">
                        <h2><?php esc_html_e('Audio Control', 'nymia'); ?></h2>
                        
                        <form id="audioUploadForm" class="nymia-stream-form">
                            <div class="nymia-form-group">
                                <label for="audio_title"><?php esc_html_e('Audio Title', 'nymia'); ?></label>
                                <input type="text" id="audio_title" name="audio_title" placeholder="<?php esc_attr_e('Enter Audio Title', 'nymia'); ?>" required />
                            </div>

                            <div class="nymia-form-group">
                                <label for="audio_category"><?php esc_html_e('Category', 'nymia'); ?></label>
                                <select id="audio_category" name="audio_category" class="nymia-select">
                                    <option value=""><?php esc_html_e('Select Category', 'nymia'); ?></option>
                                    <?php 
                                    // Get dynamic categories from admin settings
                                    $audio_categories = function_exists('nymia_get_audio_categories') ? nymia_get_audio_categories() : array();
                                    foreach ($audio_categories as $category): 
                                    ?>
                                        <option value="<?php echo esc_attr($category); ?>"><?php echo esc_html($category); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="nymia-form-group">
                                <label for="audio_language"><?php esc_html_e('Language', 'nymia'); ?></label>
                                <select id="audio_language" name="audio_language" class="nymia-select">
                                    <option value=""><?php esc_html_e('Select Language', 'nymia'); ?></option>
                                    <option value="English"><?php esc_html_e('English', 'nymia'); ?></option>
                                    <option value="Spanish"><?php esc_html_e('Spanish', 'nymia'); ?></option>
                                    <option value="French"><?php esc_html_e('French', 'nymia'); ?></option>
                                    <option value="German"><?php esc_html_e('German', 'nymia'); ?></option>
                                    <option value="Italian"><?php esc_html_e('Italian', 'nymia'); ?></option>
                                    <option value="Portuguese"><?php esc_html_e('Portuguese', 'nymia'); ?></option>
                                    <option value="Chinese"><?php esc_html_e('Chinese', 'nymia'); ?></option>
                                    <option value="Japanese"><?php esc_html_e('Japanese', 'nymia'); ?></option>
                                    <option value="Korean"><?php esc_html_e('Korean', 'nymia'); ?></option>
                                    <option value="Arabic"><?php esc_html_e('Arabic', 'nymia'); ?></option>
                                    <option value="Hindi"><?php esc_html_e('Hindi', 'nymia'); ?></option>
                                    <option value="Russian"><?php esc_html_e('Russian', 'nymia'); ?></option>
                                    <option value="Dutch"><?php esc_html_e('Dutch', 'nymia'); ?></option>
                                    <option value="Polish"><?php esc_html_e('Polish', 'nymia'); ?></option>
                                    <option value="Turkish"><?php esc_html_e('Turkish', 'nymia'); ?></option>
                                </select>
                            </div>

                            <!-- Audio Cover Image Upload -->
                            <div class="nymia-form-group">
                                <label><?php esc_html_e('Cover Image', 'nymia'); ?> <span style="color: #BF4C1A;">(<?php esc_html_e('Optional', 'nymia'); ?>)</span></label>
                                <div class="audio-cover-upload">
                                    <input type="file" id="audio_cover_image" name="audio_cover_image" accept="image/*" hidden />
                                    <button type="button" id="audioCoverImageBtn" class="audio-cover-upload-btn">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                        <span><?php esc_html_e('Upload Cover Image', 'nymia'); ?></span>
                                    </button>
                                    
                                    <div id="audioCoverImagePreview" class="audio-cover-preview" style="display: none;">
                                        <button type="button" id="audioCoverImageRemove" class="audio-cover-remove" title="<?php esc_attr_e('Remove cover image', 'nymia'); ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                                <line x1="6" y1="6" x2="18" y2="18"></line>
                                            </svg>
                                        </button>
                                        <img id="audioCoverImageImg" src="" alt="<?php esc_attr_e('Cover image preview', 'nymia'); ?>" />
                                    </div>
                                </div>
                            </div>

                            <div class="nymia-stream-options">
                                <div class="nymia-paid-access">
                                    <label class="nymia-toggle-wrapper">
                                        <input type="checkbox" id="audio_paid_access" name="audio_paid_access" />
                                        <span class="nymia-toggle-slider"></span>
                                    </label>
                                    <span class="nymia-toggle-label"><?php esc_html_e('Paid Access', 'nymia'); ?></span>
                                    <div class="nymia-price-input">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="16"></line>
                                            <line x1="8" y1="12" x2="16" y2="12"></line>
                                        </svg>
                                        <input type="number" id="audio_price" name="audio_price" value="0.00" step="0.01" min="0" disabled />
                                    </div>
                                </div>
                            </div>

                            <!-- Audio Upload Mode Tabs -->
                            <div class="nymia-upload-mode-tabs">
                                <button type="button" class="nymia-upload-mode-btn active" data-mode="upload">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                    </svg>
                                    <span><?php esc_html_e('Upload File', 'nymia'); ?></span>
                                </button>
                                <button type="button" class="nymia-upload-mode-btn" data-mode="record">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <span><?php esc_html_e('Record Audio', 'nymia'); ?></span>
                                </button>
                            </div>
                            
                            <!-- File Upload Area -->
                            <div class="nymia-upload-area active" id="audioUploadArea">
                                <input type="file" id="audioFileInput" name="audio_file" accept="audio/*" hidden />
                                <div class="nymia-upload-content">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="17 8 12 3 7 8"></polyline>
                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                    </svg>
                                    <p class="nymia-upload-text"><?php esc_html_e('Drop file here or click to browse', 'nymia'); ?></p>
                                    <p class="nymia-upload-formats"><?php esc_html_e('Supported formats: MP3, WAV, OGG, M4A, and more', 'nymia'); ?></p>
                                </div>
                                <div class="nymia-upload-progress" style="display: none;">
                                    <div class="nymia-progress-bar">
                                        <div class="nymia-progress-fill"></div>
                                    </div>
                                    <span class="nymia-progress-text">0%</span>
                                </div>
                            </div>
                            
                            <!-- Audio Recording Area -->
                            <div class="nymia-recording-area" id="audioRecordingArea" style="display: none;">
                                <div class="nymia-recording-controls">
                                    <button type="button" class="nymia-btn-record" id="recordBtn">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span><?php esc_html_e('Start Recording', 'nymia'); ?></span>
                                    </button>
                                    
                                    <button type="button" class="nymia-btn-stop" id="stopBtn" style="display: none;">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <rect x="6" y="6" width="12" height="12"></rect>
                                        </svg>
                                        <span><?php esc_html_e('Stop Recording', 'nymia'); ?></span>
                                    </button>
                                    
                                    <button type="button" class="nymia-btn-pause" id="pauseBtn" style="display: none;">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <rect x="6" y="4" width="4" height="16"></rect>
                                            <rect x="14" y="4" width="4" height="16"></rect>
                                        </svg>
                                        <span><?php esc_html_e('Pause', 'nymia'); ?></span>
                                    </button>
                                </div>
                                
                                <div class="nymia-recording-status">
                                    <div class="nymia-recording-indicator" id="recordingIndicator" style="display: none;">
                                        <span class="nymia-recording-dot"></span>
                                        <span><?php esc_html_e('Recording...', 'nymia'); ?></span>
                                    </div>
                                    <div class="nymia-recording-timer" id="recordingTimer">00:00</div>
                                </div>
                                
                                <div class="nymia-recording-visualizer">
                                    <canvas id="audioVisualizer" width="400" height="100"></canvas>
                                </div>
                                
                                <div class="nymia-recording-preview" id="recordingPreview" style="display: none;">
                                    <audio id="recordedAudio" controls></audio>
                                    <button type="button" class="nymia-btn-re-record"><?php esc_html_e('Record Again', 'nymia'); ?></button>
                                </div>
                            </div>

                            <button type="submit" class="nymia-btn-continue">
                                <?php esc_html_e('Post', 'nymia'); ?>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Ebook Content -->
                <div class="nymia-create-content" id="content-ebook">
                    <div class="nymia-create-header">
                        <h1><?php esc_html_e('Upload Ebook', 'nymia'); ?></h1>
                        <p class="nymia-create-subtitle"><?php esc_html_e('Share your ebooks with your audience.', 'nymia'); ?></p>
                    </div>
                    
                    <!-- Success Message -->
                    <div id="ebook-success-message" class="nymia-success-message" style="display: none;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span>Ebook uploaded successfully!</span>
                    </div>

                    <!-- Ebook Upload Control -->
                    <div class="nymia-stream-control">
                        <h2><?php esc_html_e('Ebook Upload', 'nymia'); ?></h2>
                        
                        <form id="ebookUploadForm" class="nymia-stream-form">
                            <div class="nymia-form-group">
                                <label for="ebook_title"><?php esc_html_e('Ebook Title', 'nymia'); ?></label>
                                <input type="text" id="ebook_title" name="ebook_title" placeholder="<?php esc_attr_e('Enter Ebook Title', 'nymia'); ?>" required />
                            </div>

                            <div class="nymia-form-group">
                                <label for="ebook_description"><?php esc_html_e('Description (Optional)', 'nymia'); ?></label>
                                <textarea id="ebook_description" name="ebook_description" rows="3" placeholder="<?php esc_attr_e('Enter ebook description', 'nymia'); ?>"></textarea>
                            </div>

                            <div class="nymia-form-group">
                                <label for="ebook_category"><?php esc_html_e('Category', 'nymia'); ?></label>
                                <select id="ebook_category" name="ebook_category" class="nymia-select" required>
                                    <option value=""><?php esc_html_e('Select Category', 'nymia'); ?></option>
                                    <?php 
                                    // Get dynamic categories from admin settings (ebook specific)
                                    if (!function_exists('nymia_get_ebook_categories') && function_exists('nymia_get_audio_categories')) {
                                        $ebook_categories = nymia_get_audio_categories();
                                    } else {
                                        $ebook_categories = function_exists('nymia_get_ebook_categories') ? nymia_get_ebook_categories() : array();
                                    }
                                    
                                    foreach ($ebook_categories as $category): 
                                    ?>
                                        <option value="<?php echo esc_attr($category); ?>"><?php echo esc_html($category); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="nymia-form-group">
                                <label for="ebook_language"><?php esc_html_e('Language', 'nymia'); ?></label>
                                <select id="ebook_language" name="ebook_language" class="nymia-select" required>
                                    <option value=""><?php esc_html_e('Select Language', 'nymia'); ?></option>
                                    <?php
                                    if (function_exists('nymia_get_ebook_languages')) {
                                        $ebook_languages = nymia_get_ebook_languages();
                                    } else {
                                        $ebook_languages = array('English', 'Spanish', 'French', 'German', 'Portuguese');
                                    }
                                    
                                    foreach ($ebook_languages as $language):
                                    ?>
                                        <option value="<?php echo esc_attr($language); ?>"><?php echo esc_html($language); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="nymia-stream-options">
                                <div class="nymia-paid-access">
                                    <label class="nymia-toggle-wrapper">
                                        <input type="checkbox" id="ebook_paid_access" name="ebook_paid_access" />
                                        <span class="nymia-toggle-slider"></span>
                                    </label>
                                    <span class="nymia-toggle-label"><?php esc_html_e('Paid Access', 'nymia'); ?></span>
                                    <div class="nymia-price-input">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="8" x2="12" y2="16"></line>
                                            <line x1="8" y1="12" x2="16" y2="12"></line>
                                        </svg>
                                        <input type="number" id="ebook_price" name="ebook_price" value="0.00" step="0.01" min="0" disabled />
                                    </div>
                                </div>
                            </div>

                            <!-- Ebook File Upload Area -->
                            <div class="nymia-form-group">
                                <label><?php esc_html_e('Ebook File', 'nymia'); ?></label>
                                <div id="ebookUploadArea" class="nymia-upload-area">
                                    <input type="file" id="ebookFileInput" name="ebook_file" accept=".pdf,.epub,.mobi,.txt" hidden />
                                    <div class="nymia-upload-content">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                            <polyline points="17 8 12 3 7 8"></polyline>
                                            <line x1="12" y1="3" x2="12" y2="15"></line>
                                        </svg>
                                        <p class="nymia-upload-text"><?php esc_html_e('Drop ebook file here or click to browse', 'nymia'); ?></p>
                                        <p class="nymia-upload-formats"><?php esc_html_e('Supported formats: PDF, EPUB, MOBI, TXT', 'nymia'); ?></p>
                                    </div>
                                    <div class="ebook-upload-progress" style="display: none;">
                                        <div class="ebook-progress-bar">
                                            <div class="ebook-progress-fill"></div>
                                        </div>
                                        <span class="ebook-progress-text">0%</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Ebook Thumbnail Upload -->
                            <div class="nymia-form-group">
                                <label><?php esc_html_e('Thumbnail Image', 'nymia'); ?> <span style="color: #BF4C1A;">*</span></label>
                                <div class="ebook-thumbnail-upload">
                                    <input type="file" id="ebook_thumbnail" name="ebook_thumbnail" accept="image/*" hidden />
                                    <button type="button" id="ebookThumbnailBtn" class="ebook-thumbnail-upload-btn">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                        <span><?php esc_html_e('Upload Thumbnail', 'nymia'); ?></span>
                                    </button>
                                    
                                    <div id="ebookThumbnailPreview" class="ebook-thumbnail-preview">
                                        <button type="button" id="ebookThumbnailRemove" class="ebook-thumbnail-remove" title="Remove thumbnail">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="18" y1="6" x2="6" y2="18"></line>
                                                <line x1="6" y1="6" x2="18" y2="18"></line>
                                            </svg>
                                        </button>
                                        <img id="ebookThumbnailImg" src="" alt="Thumbnail preview" />
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="nymia-btn-continue">
                                <?php esc_html_e('Upload Ebook', 'nymia'); ?>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Text Content -->
                <div class="nymia-create-content" id="content-text">
                    <div class="nymia-create-header">
                        <h1><?php esc_html_e('Create Post', 'nymia'); ?></h1>
                        <p class="nymia-create-subtitle"><?php esc_html_e('Share your thoughts with your community', 'nymia'); ?></p>
                    </div>
                    <div class="nymia-text-post-card">
                        <?php if (is_user_logged_in()):
                            $current_user = wp_get_current_user();
                            $current_avatar = get_template_directory_uri() . '/assets/images/profile.png';
                            if ($current_user && $current_user->ID) {
                                $custom_avatar = get_user_meta($current_user->ID, 'custom_avatar', true);
                                $current_avatar = $custom_avatar ?: get_avatar_url($current_user->ID, array('size' => 96));
                            }
                        ?>
                        <form id="nymiaTextPostForm" enctype="multipart/form-data">
                            <?php wp_nonce_field('nymia_text_post', 'nymia_text_post_nonce'); ?>
                            <div class="nymia-text-post-user">
                                <img src="<?php echo esc_url($current_avatar); ?>" alt="<?php echo esc_attr($current_user->display_name ?: $current_user->user_login); ?>">
                                <div>
                                    <h4><?php echo esc_html($current_user->display_name ?: $current_user->user_login); ?></h4>
                                    <p><?php esc_html_e('Share something with your followers', 'nymia'); ?></p>
                                </div>
                            </div>
                            <div class="nymia-form-group">
                                <label for="nymiaTextPostTitle"><?php esc_html_e('Post Title', 'nymia'); ?></label>
                                <input type="text" id="nymiaTextPostTitle" name="title" placeholder="<?php esc_attr_e('Enter a catchy title', 'nymia'); ?>" required />
                            </div>
                            <div class="nymia-form-group">
                                <label for="nymiaTextPostMessage"><?php esc_html_e('Description', 'nymia'); ?></label>
                                <textarea id="nymiaTextPostMessage" name="description" rows="4" maxlength="2000" placeholder="<?php esc_attr_e('Share your thoughts...', 'nymia'); ?>" required></textarea>
                                <span id="nymiaTextPostCharCount">0/2000</span>
                            </div>
                            <div class="nymia-form-group">
                                <label><?php esc_html_e('Image (optional)', 'nymia'); ?></label>
                                <div class="nymia-text-image-upload">
                                    <input type="file" id="nymiaTextPostImage" name="image" accept="image/*" hidden />
                                    <button type="button" id="nymiaTextPostImageBtn" class="nymia-btn-outline"><?php esc_html_e('Upload Image', 'nymia'); ?></button>
                                    <div class="nymia-text-image-preview" id="nymiaTextPostImagePreview" style="display:none;">
                                        <img src="" alt="<?php esc_attr_e('Preview', 'nymia'); ?>">
                                        <button type="button" id="nymiaTextPostImageRemove" aria-label="<?php esc_attr_e('Remove image', 'nymia'); ?>">×</button>
                                    </div>
                                </div>
                            </div>
                            <div class="nymia-text-post-actions">
                                <button type="submit" class="nymia-btn-gradient" id="nymiaTextPostSubmit">
                                    <?php esc_html_e('Share Post', 'nymia'); ?>
                                </button>
                            </div>
                        </form>
                        <?php else: ?>
                            <p class="nymia-text-post-login">
                                <?php esc_html_e('Please log in to share updates with the community.', 'nymia'); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar - Dynamic Content -->
            <aside class="nymia-create-sidebar">
                <!-- Stream History (for Go Live tab) -->
                <div class="nymia-sidebar-content live-chat-content active">
                    <div class="nymia-live-chat-header">
                        <h3><?php esc_html_e('Stream History', 'nymia'); ?></h3>
                    </div>
                    
                    <!-- Stream History -->
                    <div class="nymia-stream-history">
                        <div class="nymia-stream-history-list" id="nymiaStreamHistoryList">
                            <div class="nymia-history-empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <p><?php esc_html_e('No streams yet', 'nymia'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Audio Posts (for Audio tab) -->
                <div class="nymia-sidebar-content audio-posts-content">
                    <div class="nymia-sidebar-header">
                        <h3><?php esc_html_e('Recent Audio Posts', 'nymia'); ?></h3>
                    </div>
                    
                    <div class="nymia-recent-audio-list">
                        <?php
                        // Get user's uploaded audio posts
                        $user_audio_posts = nymia_get_user_audio_posts();
                        
                        // If no user uploads, show demo data
                        if (empty($user_audio_posts)) {
                            $recent_audio = array(
                                array(
                                    'title' => 'Morning Motivation Session',
                                    'author' => 'Sarah Johnson',
                                    'duration' => '12:34',
                                    'category' => 'Lifestyle',
                                    'views' => 123,
                                    'rating' => 4.5,
                                    'url' => '',
                                    'paid_access' => 'no',
                                    'price' => 0,
                                ),
                                array(
                                    'title' => 'Fitness Routine Guide',
                                    'author' => 'Mike Davis',
                                    'duration' => '15:20',
                                    'category' => 'Sports',
                                    'views' => 89,
                                    'rating' => 4.2,
                                    'url' => '',
                                    'paid_access' => 'no',
                                    'price' => 0,
                                ),
                                array(
                                    'title' => 'Meditation for Beginners',
                                    'author' => 'Emma Wilson',
                                    'duration' => '20:45',
                                    'category' => 'Lifestyle',
                                    'views' => 156,
                                    'rating' => 4.8,
                                    'url' => '',
                                    'paid_access' => 'no',
                                    'price' => 0,
                                ),
                            );
                        } else {
                            $recent_audio = $user_audio_posts;
                        }

                        foreach ($recent_audio as $audio) :
                        ?>
                            <div class="nymia-audio-post-card-compact" data-audio-url="<?php echo esc_attr($audio['url']); ?>" data-paid="<?php echo esc_attr(isset($audio['paid_access']) ? $audio['paid_access'] : 'no'); ?>" data-price="<?php echo esc_attr(isset($audio['price']) ? $audio['price'] : 0); ?>" data-creator-id="<?php echo esc_attr(get_current_user_id()); ?>" data-title="<?php echo esc_attr($audio['title']); ?>">
                                <div class="nymia-compact-audio-cover">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M9 18V5l12-2v13"></path>
                                        <circle cx="6" cy="18" r="3"></circle>
                                        <circle cx="18" cy="16" r="3"></circle>
                                    </svg>
                                    <button class="nymia-compact-play-btn">
                                        <svg viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M8 5v14l11-7z"/>
                                        </svg>
                                    </button>
                                </div>
                                
                                <div class="nymia-compact-audio-info">
                                    <h4 class="nymia-compact-title"><?php echo esc_html($audio['title']); ?></h4>
                                    <p class="nymia-compact-author"><?php echo esc_html($audio['author']); ?></p>
                                    
                                    <div class="nymia-compact-meta">
                                        <span class="nymia-compact-duration">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                <polyline points="12 6 12 12 16 14"></polyline>
                                            </svg>
                                            <?php echo esc_html($audio['duration']); ?>
                                        </span>
                                        <span class="nymia-compact-category"><?php echo esc_html($audio['category']); ?></span>
                                    </div>
                                    
                                    <div class="nymia-compact-stats">
                                        <div class="nymia-compact-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <svg class="nymia-star <?php echo $i <= floor($audio['rating']) ? 'filled' : ''; ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                                </svg>
                                            <?php endfor; ?>
                                            <span class="nymia-rating-num"><?php echo $audio['rating']; ?></span>
                                        </div>
                                        <div class="nymia-compact-views">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>
                                            </svg>
                                            <?php echo esc_html($audio['views']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="nymia-view-all-btn">
                        <?php esc_html_e('View All', 'nymia'); ?>
                    </button>
                </div>

                <!-- Ebook Posts (for Ebook tab) -->
                <div class="nymia-sidebar-content ebook-posts-content">
                    <div class="nymia-sidebar-header">
                        <h3><?php esc_html_e('Recent Ebooks', 'nymia'); ?></h3>
                    </div>
                    
                    <div class="nymia-recent-ebook-list">
                        <?php
                        // Get user's ebook posts
                        $user_ebook_posts = nymia_get_user_ebook_posts();
                        
                        if (empty($user_ebook_posts)) {
                        ?>
                            <div class="ebook-post-card-compact">
                                <div class="ebook-cover">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                    </svg>
                                </div>
                                <div class="ebook-title">No ebooks yet</div>
                                <div class="ebook-meta">Upload your first ebook to get started</div>
                            </div>
                        <?php
                        } else {
                            foreach ($user_ebook_posts as $ebook):
                        ?>
                            <div class="ebook-post-card-compact">
                                <?php if (!empty($ebook['thumbnail'])): ?>
                                    <img src="<?php echo esc_url($ebook['thumbnail']); ?>" alt="<?php echo esc_attr($ebook['title']); ?>" style="width: 60px; height: 80px; object-fit: cover; border-radius: 6px; margin-bottom: 12px;" />
                                <?php else: ?>
                                    <div class="ebook-cover">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                        </svg>
                                    </div>
                                <?php endif; ?>
                                <div class="ebook-title"><?php echo esc_html($ebook['title']); ?></div>
                                <div class="ebook-meta"><?php echo esc_html($ebook['format']); ?> • <?php echo esc_html($ebook['size']); ?></div>
                                <div class="ebook-stats">
                                    <span><?php echo esc_html($ebook['views']); ?> views</span>
                                    <span>•</span>
                                    <span><?php echo esc_html($ebook['downloads']); ?> downloads</span>
                                </div>
                            </div>
                        <?php
                            endforeach;
                        }
                        ?>
                    </div>
                </div>

                <!-- Text Posts (for Text tab) -->
                <div class="nymia-sidebar-content text-posts-content">
                    <div class="nymia-sidebar-header">
                        <h3><?php esc_html_e('Recent Posts', 'nymia'); ?></h3>
                    </div>
                    <div class="nymia-sidebar-text-list" id="nymiaTextSidebarList">
                        <?php if (!empty($text_posts)): ?>
                            <?php foreach ($text_posts as $post): 
                                $single_post_page = get_page_by_path('single-post');
                                $post_link = $single_post_page ? get_permalink($single_post_page) : home_url('/single-post/');
                                $post_link = add_query_arg('post_id', $post['id'], $post_link);
                            ?>
                                <a href="<?php echo esc_url($post_link); ?>" class="nymia-sidebar-text-item" data-post-id="<?php echo esc_attr($post['id']); ?>">
                                    <div class="nymia-sidebar-text-head">
                                        <img src="<?php echo esc_url($post['avatar']); ?>" alt="<?php echo esc_attr($post['author_name']); ?>">
                                        <div>
                                            <h4><?php echo esc_html($post['author_name']); ?></h4>
                                            <p><?php echo esc_html($post['time_ago']); ?></p>
                                        </div>
                                    </div>
                                    <h5 class="nymia-sidebar-text-title"><?php echo esc_html($post['title']); ?></h5>
                                    <p class="nymia-sidebar-text-body"><?php echo esc_html($post['excerpt']); ?></p>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="nymia-chat-empty">
                                <div class="nymia-chat-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                </div>
                                <p><?php esc_html_e('Your recent posts will appear here', 'nymia'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

<style>
.nymia-text-post-card {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.05);
    border-radius: 18px;
    padding: 20px;
    margin-bottom: 24px;
}
.nymia-text-post-user {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 12px;
}
.nymia-text-post-user img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
}
.nymia-text-post-card input[type="text"],
.nymia-text-post-card textarea {
    width: 100%;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.08);
    background: rgba(255,255,255,0.03);
    color: #fff;
    padding: 12px;
    margin-top: 6px;
}
.nymia-text-post-card textarea {
    min-height: 140px;
    resize: vertical;
}
.nymia-text-post-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 16px;
}
.nymia-text-post-feed {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.nymia-text-post-item {
    border-radius: 16px;
    border: 1px solid rgba(255,255,255,0.05);
    padding: 18px;
    background: rgba(255,255,255,0.015);
}
.nymia-text-post-head {
    display: flex;
    gap: 12px;
    margin-bottom: 10px;
}
.nymia-text-post-head img {
    width: 44px;
    height: 44px;
    border-radius: 50%;
}
.nymia-text-post-title {
    margin: 0 0 8px;
}
.nymia-text-post-image img {
    width: 100%;
    border-radius: 12px;
    margin-bottom: 12px;
}
.nymia-text-post-body {
    color: rgba(255,255,255,0.9);
    line-height: 1.6;
}
.nymia-text-post-empty,
.nymia-text-post-login {
    text-align: center;
    padding: 20px;
    border-radius: 12px;
    border: 1px dashed rgba(255,255,255,0.08);
    color: rgba(255,255,255,0.6);
}
.nymia-text-image-upload {
    position: relative;
}
.nymia-text-image-preview {
    margin-top: 12px;
    position: relative;
}
.nymia-text-image-preview img {
    width: 100%;
    border-radius: 12px;
}
.nymia-text-image-preview button {
    position: absolute;
    top: 6px;
    right: 6px;
    background: rgba(0,0,0,0.5);
    border: none;
    color: #fff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
}
.nymia-sidebar-text-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.nymia-sidebar-text-item {
    display: block;
    padding: 14px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.08);
    background: rgba(255,255,255,0.02);
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
    margin-bottom: 12px;
}
.nymia-sidebar-text-item:hover {
    background: rgba(255,255,255,0.05);
    border-color: rgba(255,255,255,0.12);
    transform: translateY(-2px);
}
.nymia-sidebar-text-head {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.nymia-sidebar-text-head img {
    width: 32px;
    height: 32px;
    border-radius: 50%;
}
.nymia-sidebar-text-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: #fff;
    margin: 8px 0 6px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.nymia-sidebar-text-body {
    margin: 0;
    color: rgba(255,255,255,0.7);
    font-size: 0.875rem;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.nymia-schedule-next-card {
    margin-top: 24px;
    padding: 20px;
    border-radius: 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    background: linear-gradient(135deg, rgba(199, 84, 26, 0.15), rgba(199, 84, 26, 0.05));
    border: 1px solid rgba(199, 84, 26, 0.25);
}

.nymia-schedule-label {
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.08em;
    margin: 0 0 6px;
    color: rgba(255,255,255,0.8);
}

.nymia-schedule-countdown-title {
    margin: 0;
    font-size: 1.2rem;
    color: #fff;
}

.nymia-schedule-date {
    margin: 4px 0 0;
    color: rgba(255,255,255,0.8);
}

.nymia-schedule-countdown {
    font-size: 2.2rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: 0.08em;
    min-width: 160px;
    text-align: center;
}

.nymia-schedule-countdown-hint {
    margin: 6px 0 0;
    font-size: 0.85rem;
    color: rgba(255,255,255,0.75);
}

.nymia-schedule-manager {
    margin-top: 24px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
}

.nymia-schedule-card {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 16px;
    padding: 20px;
}

.nymia-schedule-card h3 {
    margin-top: 0;
    margin-bottom: 8px;
    color: #fff;
}

.nymia-schedule-helper {
    margin: 0 0 16px;
    color: rgba(255,255,255,0.7);
    font-size: 0.95rem;
}

.nymia-schedule-form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
}

.nymia-schedule-inline {
    display: flex;
    gap: 12px;
}

.nymia-schedule-inline .nymia-form-group {
    flex: 1;
}

.nymia-schedule-message {
    margin-top: 12px;
    font-size: 0.9rem;
    min-height: 18px;
}

.nymia-schedule-message.is-success {
    color: #23c68f;
}

.nymia-schedule-message.is-error {
    color: #ff6b6b;
}

.nymia-schedule-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.nymia-schedule-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 12px;
    border: 1px solid rgba(255,255,255,0.08);
    background: rgba(255,255,255,0.01);
}

.nymia-schedule-row h4 {
    margin: 0 0 4px;
    font-size: 1rem;
    color: #fff;
}

.nymia-schedule-row p {
    margin: 0;
    color: rgba(255,255,255,0.7);
    font-size: 0.9rem;
}

.nymia-schedule-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

.nymia-schedule-btn {
    padding: 8px 14px;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,0.15);
    background: transparent;
    color: #fff;
    font-size: 0.85rem;
    cursor: pointer;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.nymia-schedule-btn.primary {
    border-color: #C7541A;
    background: rgba(199, 84, 26, 0.2);
}

.nymia-schedule-btn.danger {
    border-color: rgba(255,107,107,0.5);
    color: #ff6b6b;
}

.nymia-schedule-btn:hover {
    background: rgba(255,255,255,0.08);
}

.nymia-schedule-empty {
    padding: 24px;
    text-align: center;
    color: rgba(255,255,255,0.6);
    border: 1px dashed rgba(255,255,255,0.1);
    border-radius: 12px;
}

@media (max-width: 640px) {
    .nymia-schedule-row {
        flex-direction: column;
        align-items: flex-start;
    }
    .nymia-schedule-actions {
        width: 100%;
        justify-content: flex-start;
        flex-wrap: wrap;
    }
}
</style>

<script>
window.nymiaLiveScheduleConfig = <?php echo wp_json_encode($schedule_config); ?>;
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Define nymiaAjax if not already defined
    if (typeof nymiaAjax === 'undefined') {
        var nymiaAjax = {
            ajaxurl: '<?php echo admin_url('admin-ajax.php'); ?>',
            nonce: '<?php echo wp_create_nonce('nymia_audio_upload'); ?>',
            ebookNonce: '<?php echo wp_create_nonce('nymia_upload_ebook'); ?>',
            zegoNonce: '<?php echo wp_create_nonce('nymia_zego_action'); ?>'
        };
    }
    
    // Make ebookNonce available globally for ebook.js
    var ebookNonce = nymiaAjax.ebookNonce;
    
    // Load Stream History
    function loadStreamHistory() {
        const historyList = document.getElementById('nymiaStreamHistoryList');
        if (!historyList) return;
        
        const formData = new FormData();
        formData.append('action', 'nymia_zego_get_user_history');
        formData.append('nonce', nymiaAjax.zegoNonce);
        
        fetch(nymiaAjax.ajaxurl, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data && data.success && data.data && data.data.streams && data.data.streams.length > 0) {
                historyList.innerHTML = '';
                data.data.streams.forEach(stream => {
                    const historyItem = document.createElement('div');
                    historyItem.className = 'nymia-history-item';
                    historyItem.dataset.roomId = stream.roomId;
                    const date = new Date(stream.created * 1000);
                    const formattedDate = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                    const formattedTime = date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
                    historyItem.innerHTML = `
                        <div class="nymia-history-content">
                            <h5>${stream.title}</h5>
                            <div class="nymia-history-meta">
                                <span>${formattedDate} at ${formattedTime}</span>
                                ${stream.viewers > 0 ? `<span>• ${stream.viewers} viewers</span>` : ''}
                            </div>
                        </div>
                        <div class="nymia-history-actions">
                            <div class="nymia-history-status completed">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                            <button class="nymia-delete-stream-btn" data-room-id="${stream.roomId}" title="Delete Stream">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                            </button>
                        </div>
                    `;
                    historyList.appendChild(historyItem);
                    
                    // Add delete functionality
                    const deleteBtn = historyItem.querySelector('.nymia-delete-stream-btn');
                    if (deleteBtn) {
                        console.log('Adding delete button listener for room:', stream.roomId);
                        deleteBtn.addEventListener('click', function(e) {
                            console.log('Delete button clicked for room:', stream.roomId);
                            e.stopPropagation();
                            e.preventDefault();
                            deleteStream(stream.roomId, historyItem);
                        });
                    } else {
                        console.error('Delete button not found for stream:', stream.roomId);
                    }
                });
            } else {
                historyList.innerHTML = `
                    <div class="nymia-history-empty-state">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        <p>No streams yet</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading stream history:', error);
        });
    }
    
    // Delete Stream Function
    function deleteStream(roomId, historyItem) {
        console.log('Delete stream called with roomId:', roomId);
        
        if (!confirm('Are you sure you want to delete this stream?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'nymia_zego_delete_room');
        formData.append('nonce', nymiaAjax.zegoNonce);
        formData.append('roomId', roomId);
        
        console.log('Sending delete request for room:', roomId);
        
        fetch(nymiaAjax.ajaxurl, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Delete response received, status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Delete response data:', data);
            if (data && data.success) {
                // Remove the item from the list
                historyItem.style.opacity = '0';
                historyItem.style.transform = 'translateX(-20px)';
                setTimeout(() => {
                    historyItem.remove();
                    // Reload history to check if empty
                    loadStreamHistory();
                }, 200);
            } else {
                alert('Failed to delete stream: ' + (data.data && data.data.message ? data.data.message : 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error deleting stream:', error);
            alert('Failed to delete stream. Please try again.');
        });
    }
    
    // Load history on page load
    loadStreamHistory();
    
    // ========================================
    // TEXT POST COMPOSER (TITLE + DESCRIPTION + IMAGE)
    // ========================================
    (function(){
        const placeholderAvatar = "<?php echo esc_js(get_template_directory_uri() . '/assets/images/profile.png'); ?>";
        try {
            const formEl = document.getElementById('nymiaTextPostForm');
            const titleEl = document.getElementById('nymiaTextPostTitle');
            const descEl = document.getElementById('nymiaTextPostMessage');
            const charCountEl = document.getElementById('nymiaTextPostCharCount');
            const sidebarEl = document.getElementById('nymiaTextSidebarList');
            const imageInput = document.getElementById('nymiaTextPostImage');
            const imageBtn = document.getElementById('nymiaTextPostImageBtn');
            const imagePreview = document.getElementById('nymiaTextPostImagePreview');
            const imagePreviewImg = imagePreview ? imagePreview.querySelector('img') : null;
            const imageRemove = document.getElementById('nymiaTextPostImageRemove');

            function escapeHtml(str) {
                const value = (str || '').toString();
                return value.replace(/[&<>"']/g, function(char) {
                    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                    return map[char] || char;
                });
            }

            function renderSidebarCard(post) {
                const singlePostPage = '<?php 
                    $single_post_page = get_page_by_path('single-post');
                    echo $single_post_page ? esc_url(get_permalink($single_post_page)) : esc_url(home_url('/single-post/'));
                ?>';
                const postLink = singlePostPage + (singlePostPage.includes('?') ? '&' : '?') + 'post_id=' + post.id;
                return `
                    <a href="${escapeHtml(postLink)}" class="nymia-sidebar-text-item" data-post-id="${post.id}">
                        <div class="nymia-sidebar-text-head">
                            <img src="${escapeHtml(post.avatar || placeholderAvatar)}" alt="${escapeHtml(post.author_name || 'User')}">
                            <div>
                                <h4>${escapeHtml(post.author_name || 'User')}</h4>
                                <p>${escapeHtml(post.time_ago || '')}</p>
                            </div>
                        </div>
                        <h5 class="nymia-sidebar-text-title">${escapeHtml(post.title || '')}</h5>
                        <p class="nymia-sidebar-text-body">${escapeHtml(post.excerpt || '')}</p>
                    </a>
                `;
            }

            function prependToSidebar(post) {
                if (!sidebarEl) return;
                const empty = sidebarEl.querySelector('.nymia-chat-empty');
                if (empty) empty.remove();
                sidebarEl.insertAdjacentHTML('afterbegin', renderSidebarCard(post));
            }

            if (descEl && charCountEl) {
                descEl.addEventListener('input', function(){
                    charCountEl.textContent = this.value.length + '/2000';
                });
            }

            if (imageBtn && imageInput) {
                imageBtn.addEventListener('click', function(){
                    imageInput.click();
                });
            }
            if (imageInput && imagePreview && imagePreviewImg) {
                imageInput.addEventListener('change', function(){
                    if (this.files && this.files[0]) {
                        const file = this.files[0];
                        if (!file.type.startsWith('image/')) {
                            alert('<?php echo esc_js(__('Please select an image file.', 'nymia')); ?>');
                            this.value = '';
                            return;
                        }
                        const reader = new FileReader();
                        reader.onload = function(e){
                            imagePreviewImg.src = e.target.result;
                            imagePreview.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    }
                });
                if (imageRemove) {
                    imageRemove.addEventListener('click', function(){
                        imageInput.value = '';
                        imagePreview.style.display = 'none';
                        imagePreviewImg.src = '';
                    });
                }
            }

            if (formEl && titleEl && descEl) {
                formEl.addEventListener('submit', function(e){
                    e.preventDefault();
                    const title = titleEl.value.trim();
                    const description = descEl.value.trim();
                    if (!title) {
                        alert('<?php echo esc_js(__('Please enter a title.', 'nymia')); ?>');
                        return;
                    }
                    if (!description) {
                        alert('<?php echo esc_js(__('Please enter a description.', 'nymia')); ?>');
                        return;
                    }
                    const submitBtn = document.getElementById('nymiaTextPostSubmit');
                    const nonceField = formEl.querySelector('input[name="nymia_text_post_nonce"]');
                    const fd = new FormData();
                    fd.append('action', 'nymia_submit_text_post');
                    fd.append('title', title);
                    fd.append('description', description);
                    fd.append('nonce', nonceField ? nonceField.value : ((window.nymiaAjax && window.nymiaAjax.textPostNonce) || ''));
                    if (imageInput && imageInput.files.length) {
                        fd.append('image', imageInput.files[0]);
                    }

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = '<?php echo esc_js(__('Posting...', 'nymia')); ?>';
                    }

                    fetch((window.nymiaAjax && window.nymiaAjax.ajaxurl) || '/wp-admin/admin-ajax.php', {
                        method: 'POST',
                        body: fd
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (!data || !data.success || !data.data) {
                            throw new Error((data && data.data && data.data.message) ? data.data.message : '<?php echo esc_js(__('Unable to publish post.', 'nymia')); ?>');
                        }
                        titleEl.value = '';
                        descEl.value = '';
                        if (charCountEl) charCountEl.textContent = '0/2000';
                        if (imageInput) imageInput.value = '';
                        if (imagePreview) {
                            imagePreview.style.display = 'none';
                            if (imagePreviewImg) imagePreviewImg.src = '';
                        }
                        prependToSidebar(data.data);
                    })
                    .catch(error => {
                        alert(error.message || '<?php echo esc_js(__('Unable to publish post.', 'nymia')); ?>');
                    })
                    .finally(() => {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = '<?php echo esc_js(__('Share Post', 'nymia')); ?>';
                        }
                    });
                });
            }
        } catch (err) {
            console.error('Create text post init failed:', err);
        }
    })();
    
    
    // Tab switching
    const tabs = document.querySelectorAll('.nymia-create-tab');
    const contents = document.querySelectorAll('.nymia-create-content');
    const sidebarContents = document.querySelectorAll('.nymia-sidebar-content');
    const streamForm = document.getElementById('streamSetupForm');
    const goLiveBtn = document.getElementById('nymiaGoLiveBtn');
    
    // Function to switch tabs
    function switchTab(targetTab) {
        // Remove active class from all tabs and contents
        tabs.forEach(t => t.classList.remove('active'));
        contents.forEach(c => c.classList.remove('active'));
        sidebarContents.forEach(s => s.classList.remove('active'));
        
        // Add active class to target tab and corresponding content
        const tabBtn = document.querySelector('.nymia-create-tab[data-tab="' + targetTab + '"]');
        const tabContent = document.getElementById('content-' + targetTab);
        
        if (tabBtn) tabBtn.classList.add('active');
        if (tabContent) tabContent.classList.add('active');
        
        // Show corresponding sidebar content
        if (targetTab === 'live') {
            const sidebarContent = document.querySelector('.live-chat-content');
            if (sidebarContent) sidebarContent.classList.add('active');
        } else if (targetTab === 'audio') {
            const sidebarContent = document.querySelector('.audio-posts-content');
            if (sidebarContent) sidebarContent.classList.add('active');
        } else if (targetTab === 'ebook') {
            const sidebarContent = document.querySelector('.ebook-posts-content');
            if (sidebarContent) sidebarContent.classList.add('active');
        } else if (targetTab === 'text') {
            const sidebarContent = document.querySelector('.text-posts-content');
            if (sidebarContent) sidebarContent.classList.add('active');
        }
    }
    
    // Check for tab parameter in URL and switch to it
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam && ['live', 'audio', 'ebook', 'text'].includes(tabParam)) {
        switchTab(tabParam);
    }
    
    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            switchTab(targetTab);
        });
    });
    
    // Paid access toggle for live stream
    const paidAccessToggle = document.getElementById('paid_access');
    const priceInput = document.getElementById('stream_price');
    
    if (paidAccessToggle && priceInput) {
        paidAccessToggle.addEventListener('change', function() {
            priceInput.disabled = !this.checked;
            if (!this.checked) {
                priceInput.value = '0.00';
            }
        });
    }

    // Live stream scheduling system
    const scheduleConfig = window.nymiaLiveScheduleConfig || {};
    const scheduleForm = document.getElementById('nymiaScheduleStreamForm');
    const scheduleListEl = document.getElementById('nymiaScheduleList');
    const scheduleMessageEl = document.getElementById('nymiaScheduleMessage');
    const scheduleTitleInput = document.getElementById('nymia-schedule-title');
    const scheduleStartInput = document.getElementById('nymia-schedule-start');
    const scheduleDurationInput = document.getElementById('nymia-schedule-duration');
    const countdownCard = document.getElementById('nymiaScheduleCountdownCard');
    const countdownTitle = document.getElementById('nymiaScheduleCountdownTitle');
    const countdownDate = document.getElementById('nymiaScheduleCountdownDate');
    const countdownDisplay = document.getElementById('nymiaScheduleCountdown');
    const countdownHint = document.getElementById('nymiaScheduleCountdownHint');
    const scheduleAjaxUrl = scheduleConfig.ajaxUrl || (window.nymiaAjax && window.nymiaAjax.ajaxurl) || '/wp-admin/admin-ajax.php';
    const scheduleCreateNonce = scheduleConfig.createNonce || '';
    const scheduleDeleteNonce = scheduleConfig.deleteNonce || '';
    const streamTitleInput = document.getElementById('stream_title');
    let scheduleState = normalizeSchedules(scheduleConfig.schedules || []);
    let countdownIntervalId = null;
    let currentCountdownId = '';
    let scheduledStartInFlight = '';
    let autoStartDisabledId = '';
    const serverOffsetSeconds = (scheduleConfig.serverNow ? parseInt(scheduleConfig.serverNow, 10) : Math.floor(Date.now() / 1000)) - Math.floor(Date.now() / 1000);

    function getServerNow() {
        return Math.floor(Date.now() / 1000) + serverOffsetSeconds;
    }

    function normalizeSchedules(list) {
        if (!Array.isArray(list)) {
            return [];
        }
        return list
            .map(function(item) {
                return {
                    id: String(item.id || ''),
                    title: String(item.title || ''),
                    start_timestamp: parseInt(item.start_timestamp, 10) || 0,
                    duration: parseInt(item.duration, 10) || 60,
                    created: parseInt(item.created, 10) || 0
                };
            })
            .filter(function(item) { return !!item.id; });
    }

    function prunePastSchedules() {
        const cutoff = getServerNow() - 300;
        scheduleState = scheduleState.filter(function(item) {
            return item.start_timestamp >= cutoff;
        });
    }

    function formatScheduleDate(timestamp) {
        if (!timestamp) {
            return '';
        }
        const date = new Date(timestamp * 1000);
        return date.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
    }

    function renderScheduleList() {
        if (!scheduleListEl) {
            return;
        }
        if (!scheduleState.length) {
            scheduleListEl.innerHTML = '<div class="nymia-schedule-empty" data-schedule-empty>' +
                '<?php echo esc_js(__('No scheduled sessions yet. Add your first schedule to automate your next live event.', 'nymia')); ?>' +
                '</div>';
            return;
        }
        const rows = scheduleState
            .slice()
            .sort(function(a, b) { return a.start_timestamp - b.start_timestamp; })
            .map(function(schedule) {
                const durationLabel = schedule.duration === 1
                    ? '<?php echo esc_js(__('1 minute planned', 'nymia')); ?>'
                    : schedule.duration + ' <?php echo esc_js(__('minutes planned', 'nymia')); ?>';
                return `
                    <div class="nymia-schedule-row" data-schedule-id="${schedule.id}" data-schedule-start="${schedule.start_timestamp}">
                        <div>
                            <h4>${escapeHtml(schedule.title || '')}</h4>
                            <p>${formatScheduleDate(schedule.start_timestamp)} • ${durationLabel}</p>
                        </div>
                        <div class="nymia-schedule-actions">
                            <button type="button" class="nymia-schedule-btn primary" data-schedule-start-btn="${schedule.id}">
                                <?php echo esc_js(__('Start now', 'nymia')); ?>
                            </button>
                            <button type="button" class="nymia-schedule-btn danger" data-schedule-delete="${schedule.id}">
                                <?php echo esc_js(__('Delete', 'nymia')); ?>
                            </button>
                        </div>
                    </div>
                `;
            })
            .join('');
        scheduleListEl.innerHTML = rows;
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(char) {
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return map[char] || char;
        });
    }

    function setScheduleMessage(message, type) {
        if (!scheduleMessageEl) {
            return;
        }
        scheduleMessageEl.textContent = message || '';
        scheduleMessageEl.classList.remove('is-success', 'is-error');
        if (type === 'success') {
            scheduleMessageEl.classList.add('is-success');
        } else if (type === 'error') {
            scheduleMessageEl.classList.add('is-error');
        }
    }

    function getNextSchedule() {
        if (!scheduleState.length) {
            return null;
        }
        const now = getServerNow();
        const upcoming = scheduleState
            .slice()
            .filter(function(schedule) { return schedule.start_timestamp >= now - 5; })
            .sort(function(a, b) { return a.start_timestamp - b.start_timestamp; });
        return upcoming.length ? upcoming[0] : null;
    }

    function updateCountdownDisplay() {
        if (!countdownDisplay) {
            return;
        }
        const next = getNextSchedule();
        if (!next) {
            currentCountdownId = '';
            if (countdownCard) countdownCard.style.display = 'none';
            countdownDisplay.textContent = '--:--:--';
            if (countdownTitle) countdownTitle.textContent = '';
            if (countdownDate) countdownDate.textContent = '';
            return;
        }
        if (countdownCard) countdownCard.style.display = '';
        const now = getServerNow();
        const diff = Math.max(0, next.start_timestamp - now);
        const hours = Math.floor(diff / 3600).toString().padStart(2, '0');
        const minutes = Math.floor((diff % 3600) / 60).toString().padStart(2, '0');
        const seconds = Math.floor(diff % 60).toString().padStart(2, '0');
        countdownDisplay.textContent = `${hours}:${minutes}:${seconds}`;
        if (countdownTitle) countdownTitle.textContent = next.title || '<?php echo esc_js(__('Scheduled Stream', 'nymia')); ?>';
        if (countdownDate) countdownDate.textContent = formatScheduleDate(next.start_timestamp);
        currentCountdownId = next.id;

        if (diff === 0 && scheduledStartInFlight !== next.id) {
            startScheduledStream(next, true);
        }
    }

    function refreshCountdown() {
        if (countdownIntervalId) {
            clearInterval(countdownIntervalId);
        }
        updateCountdownDisplay();
        countdownIntervalId = setInterval(updateCountdownDisplay, 1000);
    }

    function startScheduledStream(schedule, triggeredAutomatically) {
        if (!schedule || !streamForm || !goLiveBtn) {
            return;
        }
        if (triggeredAutomatically && autoStartDisabledId && autoStartDisabledId === schedule.id) {
            return;
        }
        if (scheduledStartInFlight && scheduledStartInFlight === schedule.id) {
            return;
        }
        scheduledStartInFlight = schedule.id;
        if (streamTitleInput && schedule.title) {
            streamTitleInput.value = schedule.title;
        }
        if (countdownHint && triggeredAutomatically) {
            countdownHint.textContent = '<?php echo esc_js(__('Starting stream automatically…', 'nymia')); ?>';
        }
        streamForm.dataset.scheduleId = schedule.id;
        streamForm.dispatchEvent(new Event('submit'));
    }

    function handleScheduleFormSubmit(event) {
        event.preventDefault();
        if (!scheduleForm) {
            return;
        }
        const formData = new FormData(scheduleForm);
        formData.append('action', 'nymia_schedule_live_stream');
        formData.append('nonce', scheduleCreateNonce);
        setScheduleMessage('<?php echo esc_js(__('Saving schedule…', 'nymia')); ?>');
        fetch(scheduleAjaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (!data || !data.success) {
                throw new Error((data && data.data && data.data.message) || (data && data.message) || '<?php echo esc_js(__('Unable to save schedule.', 'nymia')); ?>');
            }
            scheduleState = normalizeSchedules((data.data && data.data.schedules) || []);
            prunePastSchedules();
            renderScheduleList();
            refreshCountdown();
            setScheduleMessage((data.data && data.data.message) || '<?php echo esc_js(__('Stream scheduled successfully.', 'nymia')); ?>', 'success');
            scheduleForm.reset();
            if (scheduleStartInput) {
                scheduleStartInput.value = '';
            }
        })
        .catch(function(error) {
            setScheduleMessage(error.message || '<?php echo esc_js(__('Unable to save schedule.', 'nymia')); ?>', 'error');
        });
    }

    function deleteSchedule(scheduleId) {
        if (!scheduleId) {
            return;
        }
        const fd = new FormData();
        fd.append('action', 'nymia_delete_stream_schedule');
        fd.append('nonce', scheduleDeleteNonce);
        fd.append('schedule_id', scheduleId);
        return fetch(scheduleAjaxUrl, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (!data || !data.success) {
                throw new Error((data && data.data && data.data.message) || (data && data.message) || '<?php echo esc_js(__('Unable to delete schedule.', 'nymia')); ?>');
            }
            scheduleState = normalizeSchedules((data.data && data.data.schedules) || []);
            prunePastSchedules();
            renderScheduleList();
            refreshCountdown();
            return true;
        });
    }

    function markScheduleConsumed(scheduleId) {
        if (!scheduleId) {
            return;
        }
        scheduleState = scheduleState.filter(function(item) { return item.id !== scheduleId; });
        renderScheduleList();
        refreshCountdown();
        scheduledStartInFlight = '';
        if (autoStartDisabledId === scheduleId) {
            autoStartDisabledId = '';
        }
        if (countdownHint) {
            countdownHint.textContent = '<?php echo esc_js(__('Your stream will start automatically when the countdown reaches zero.', 'nymia')); ?>';
        }
        deleteSchedule(scheduleId).catch(function() {
            // Ignore background delete errors; user will not see duplicates
        });
    }

    // expose for go live handler
    window.nymiaMarkScheduleConsumed = markScheduleConsumed;

    if (scheduleForm) {
        scheduleForm.addEventListener('submit', handleScheduleFormSubmit);
    }

    if (scheduleListEl) {
        scheduleListEl.addEventListener('click', function(event) {
            const startBtn = event.target.closest('[data-schedule-start-btn]');
            const deleteBtn = event.target.closest('[data-schedule-delete]');
            if (startBtn && startBtn.dataset.scheduleStartBtn) {
                const schedule = scheduleState.find(function(item) { return item.id === startBtn.dataset.scheduleStartBtn; });
                if (schedule) {
                    startScheduledStream(schedule, false);
                }
            }
            if (deleteBtn && deleteBtn.dataset.scheduleDelete) {
                if (confirm('<?php echo esc_js(__('Delete this scheduled stream?', 'nymia')); ?>')) {
                    deleteSchedule(deleteBtn.dataset.scheduleDelete).catch(function(error) {
                        alert(error.message || '<?php echo esc_js(__('Unable to delete schedule.', 'nymia')); ?>');
                    });
                }
            }
        });
    }

    prunePastSchedules();
    renderScheduleList();
    refreshCountdown();
    
    // Paid access toggle for audio upload
    const audioPaidAccessToggle = document.getElementById('audio_paid_access');
    const audioPriceInput = document.getElementById('audio_price');
    
    if (audioPaidAccessToggle && audioPriceInput) {
        audioPaidAccessToggle.addEventListener('change', function() {
            audioPriceInput.disabled = !this.checked;
            if (!this.checked) {
                audioPriceInput.value = '0.00';
            }
        });
    }
    
    
    // Upload mode switching
    const uploadModeBtns = document.querySelectorAll('.nymia-upload-mode-btn');
    const uploadArea = document.getElementById('audioUploadArea');
    const recordingArea = document.getElementById('audioRecordingArea');
    
    uploadModeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const mode = this.getAttribute('data-mode');
            
            // Remove active class from all mode buttons
            uploadModeBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Show/hide appropriate areas
            if (mode === 'upload') {
                uploadArea.style.display = 'block';
                recordingArea.style.display = 'none';
            } else if (mode === 'record') {
                uploadArea.style.display = 'none';
                recordingArea.style.display = 'block';
            }
        });
    });
    
    // File upload functionality
    const fileInput = document.getElementById('audioFileInput');
    const progressBar = document.querySelector('.nymia-upload-progress');
    const progressFill = document.querySelector('.nymia-progress-fill');
    const progressText = document.querySelector('.nymia-progress-text');
    
    // Drag and drop functionality
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('nymia-drag-over');
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.classList.remove('nymia-drag-over');
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('nymia-drag-over');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFileSelect(files[0]);
        }
    });
    
    // Click to upload
    uploadArea.addEventListener('click', function() {
        fileInput.click();
    });
    
    fileInput.addEventListener('change', function() {
        if (this.files.length > 0) {
            handleFileSelect(this.files[0]);
        }
    });
    
    function handleFileSelect(file) {
        // Validate file type
        if (!file.type.startsWith('audio/')) {
            alert('Please select an audio file.');
            return;
        }
        
        // Simulate upload progress
        progressBar.style.display = 'block';
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 10;
            if (progress >= 100) {
                progress = 100;
                clearInterval(interval);
                progressBar.style.display = 'none';
                alert('File uploaded successfully!');
            }
            progressFill.style.width = progress + '%';
            progressText.textContent = Math.round(progress) + '%';
        }, 200);
    }
    
    // Audio recording functionality
    let mediaRecorder;
    let audioChunks = [];
    let recordingTimer;
    let recordingStartTime;
    let isRecording = false;
    let isPaused = false;
    let recordedAudioFile = null; // Store recorded audio file
    
    const recordBtn = document.getElementById('recordBtn');
    const stopBtn = document.getElementById('stopBtn');
    const pauseBtn = document.getElementById('pauseBtn');
    const recordingIndicator = document.getElementById('recordingIndicator');
    const recordingTimerDisplay = document.getElementById('recordingTimer');
    const recordedAudio = document.getElementById('recordedAudio');
    const recordingPreview = document.getElementById('recordingPreview');
    const reRecordBtn = document.querySelector('.nymia-btn-re-record');
    
    if (recordBtn) {
        recordBtn.addEventListener('click', startRecording);
    }
    
    if (stopBtn) {
        stopBtn.addEventListener('click', stopRecording);
    }
    
    if (pauseBtn) {
        pauseBtn.addEventListener('click', togglePause);
    }
    
    if (reRecordBtn) {
        reRecordBtn.addEventListener('click', function() {
            recordingPreview.style.display = 'none';
            recordBtn.style.display = 'inline-flex';
            stopBtn.style.display = 'none';
            pauseBtn.style.display = 'none';
            recordedAudio.src = '';
            audioChunks = [];
            recordedAudioFile = null; // Clear recorded file
            
            // Clear file input
            const fileInput = document.getElementById('audioFileInput');
            if (fileInput) {
                fileInput.value = '';
            }
        });
    }
    
    async function startRecording() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream);
            
            mediaRecorder.ondataavailable = function(event) {
                audioChunks.push(event.data);
            };
            
            mediaRecorder.onstop = function() {
                const audioBlob = new Blob(audioChunks, { type: 'audio/wav' });
                const audioURL = URL.createObjectURL(audioBlob);
                recordedAudio.src = audioURL;
                recordingPreview.style.display = 'block';
                
                // Store recorded audio file for submission
                recordedAudioFile = new File([audioBlob], 'recorded-audio.wav', { type: 'audio/wav' });
                
                // Set the recorded file to the hidden input
                const fileInput = document.getElementById('audioFileInput');
                if (fileInput) {
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(recordedAudioFile);
                    fileInput.files = dataTransfer.files;
                }
            };
            
            mediaRecorder.start();
            isRecording = true;
            recordingStartTime = Date.now();
            
            // Update UI
            recordBtn.style.display = 'none';
            stopBtn.style.display = 'inline-flex';
            pauseBtn.style.display = 'inline-flex';
            recordingIndicator.style.display = 'flex';
            
            // Start timer
            recordingTimer = setInterval(updateTimer, 1000);
            
        } catch (error) {
            console.error('Error accessing microphone:', error);
            alert('Error accessing microphone. Please check your permissions.');
        }
    }
    
    function stopRecording() {
        if (mediaRecorder && isRecording) {
            mediaRecorder.stop();
            mediaRecorder.stream.getTracks().forEach(track => track.stop());
            
            isRecording = false;
            isPaused = false;
            
            // Update UI
            stopBtn.style.display = 'none';
            pauseBtn.style.display = 'none';
            recordingIndicator.style.display = 'none';
            
            clearInterval(recordingTimer);
        }
    }
    
    function togglePause() {
        if (isPaused) {
            mediaRecorder.resume();
            isPaused = false;
            pauseBtn.innerHTML = `
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <rect x="6" y="4" width="4" height="16"></rect>
                    <rect x="14" y="4" width="4" height="16"></rect>
                </svg>
                <span>Pause</span>
            `;
            recordingTimer = setInterval(updateTimer, 1000);
        } else {
            mediaRecorder.pause();
            isPaused = true;
            pauseBtn.innerHTML = `
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                </svg>
                <span>Resume</span>
            `;
            clearInterval(recordingTimer);
        }
    }
    
    function updateTimer() {
        const elapsed = Date.now() - recordingStartTime;
        const minutes = Math.floor(elapsed / 60000);
        const seconds = Math.floor((elapsed % 60000) / 1000);
        recordingTimerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    }
    
    // Audio visualizer
    const canvas = document.getElementById('audioVisualizer');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        
        function drawVisualizer() {
            if (isRecording) {
                // Simple visualizer animation
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.fillStyle = '#ff6b6b';
                
                for (let i = 0; i < 20; i++) {
                    const height = Math.random() * canvas.height;
                    const x = i * (canvas.width / 20);
                    const barWidth = canvas.width / 20 - 2;
                    ctx.fillRect(x, canvas.height - height, barWidth, height);
                }
                
                requestAnimationFrame(drawVisualizer);
            }
        }
        
        // Start visualizer when recording starts
        const originalStartRecording = startRecording;
        startRecording = function() {
            originalStartRecording();
            drawVisualizer();
        };
    }
    
    // Stream setup form (streaming disabled)
    if (streamForm && goLiveBtn) {
        streamForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(streamForm);
            const streamTitle = formData.get('stream_title');
            const pendingScheduleId = streamForm.dataset.scheduleId || '';
            goLiveBtn.disabled = true;
            goLiveBtn.textContent = 'Starting...';
            const fd = new FormData();
            fd.append('action', 'nymia_zego_create_room');
            fd.append('nonce', (window.nymiaAjax && window.nymiaAjax.zegoNonce) || '');
            fd.append('title', streamTitle);
            fetch((window.nymiaAjax && window.nymiaAjax.ajaxurl) || '/wp-admin/admin-ajax.php', { method:'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (!data || !data.success) throw new Error((data && data.data && data.data.message) || 'Failed');
                    const appID = data.data.appId;
                    const roomID = data.data.roomId;
                    const userID = data.data.userId;
                    const token = data.data.token;
                    const env = data.data.env || 'production';
                    const serverSecret = data.data.serverSecret || '';
                    if (!window.ZegoUIKitPrebuilt) {
                        alert('ZEGO SDK not loaded.');
                        goLiveBtn.textContent = 'Go Live';
                        goLiveBtn.disabled = false;
                        return;
                    }
                    const creatorName = '<?php $cu = wp_get_current_user(); echo esc_js($cu && $cu->ID ? ($cu->display_name ?: $cu->user_login) : 'Host'); ?>';
                    const creatorAvatar = '<?php 
                        $cu = wp_get_current_user(); 
                        if ($cu && $cu->ID) {
                            $custom_avatar = get_user_meta($cu->ID, 'custom_avatar', true);
                            if ($custom_avatar) {
                                echo esc_js($custom_avatar);
                            } else {
                                echo esc_js(get_avatar_url($cu->ID, array('size' => 150)));
                            }
                        } else {
                            echo esc_js(get_template_directory_uri() . '/assets/images/profile.png');
                        }
                    ?>';
                    const kitToken = (env === 'test' && serverSecret)
                        ? window.ZegoUIKitPrebuilt.generateKitTokenForTest(appID, serverSecret, roomID, userID, creatorName)
                        : window.ZegoUIKitPrebuilt.generateKitTokenForProduction(appID, token, roomID, userID, creatorName);
                    const zp = window.ZegoUIKitPrebuilt.create(kitToken);
                    const mount = document.createElement('div');
                    mount.id = 'zego-live-container';
                    mount.style.width = '100%';
                    mount.style.height = '600px';
                    mount.style.maxWidth = '100%';
                    mount.style.overflow = 'hidden';
                    
                    // Set responsive height based on viewport with better calculation
                    function setZegoHeight() {
                        const width = window.innerWidth;
                        const isLandscape = window.innerWidth > window.innerHeight;
                        
                        if (width <= 480) {
                            mount.style.height = '250px';
                        } else if (width <= 768) {
                            if (isLandscape) {
                                mount.style.height = '200px';
                            } else {
                                mount.style.height = '300px';
                            }
                        } else if (width <= 1024) {
                            mount.style.height = '500px';
                        } else {
                            mount.style.height = '600px';
                        }
                        
                        // Force update on Zego container if it exists
                        const zegoContainer = document.getElementById('zego-live-container');
                        if (zegoContainer) {
                            zegoContainer.style.width = '100%';
                            zegoContainer.style.maxWidth = '100%';
                            // Force Zego elements to be responsive
                            setTimeout(function() {
                                const zegoElements = zegoContainer.querySelectorAll('[class*="zego"], [id*="zego"], video, canvas, iframe');
                                zegoElements.forEach(function(el) {
                                    el.style.maxWidth = '100%';
                                    if (el.tagName === 'VIDEO' || el.tagName === 'CANVAS' || el.tagName === 'IFRAME') {
                                        el.style.width = '100%';
                                        el.style.height = 'auto';
                                        el.style.objectFit = 'contain';
                                    }
                                });
                            }, 100);
                        }
                    }
                    setZegoHeight();
                    
                    // Throttled resize handler
                    let resizeTimeout;
                    window.addEventListener('resize', function() {
                        clearTimeout(resizeTimeout);
                        resizeTimeout = setTimeout(setZegoHeight, 150);
                    });
                    
                    window.addEventListener('orientationchange', function() {
                        setTimeout(setZegoHeight, 200);
                    });
                    
                    document.querySelector('.nymia-stream-control').appendChild(mount);
                    
                    // Monitor DOM changes and force responsive styles + inject profile images
                    const observer = new MutationObserver(function(mutations) {
                        const zegoContainer = document.getElementById('zego-live-container');
                        if (zegoContainer) {
                            // Force all video elements to be responsive
                            const videos = zegoContainer.querySelectorAll('video');
                            videos.forEach(function(video) {
                                video.style.maxWidth = '100%';
                                video.style.width = '100%';
                                video.style.height = 'auto';
                                video.style.objectFit = 'contain';
                            });
                            
                            // Force all containers to respect width
                            const containers = zegoContainer.querySelectorAll('[class*="container"], [class*="wrapper"], [class*="layout"]');
                            containers.forEach(function(container) {
                                container.style.maxWidth = '100%';
                            });
                                  
                            // Inject user profile images for user list and chat
                            const userElements = zegoContainer.querySelectorAll('[class*="user"], [class*="User"], [class*="name"], [class*="Name"]');
                            userElements.forEach(function(element) {
                                // Look for img tags or elements that might contain user info
                                const imgs = element.querySelectorAll('img');
                                if (imgs.length > 0) {
                                    imgs.forEach(function(img) {
                                        if (!img.src || img.src.includes('data:image') || img.src.includes('placeholder') || img.src === '') {
                                            img.src = creatorAvatar;
                                            img.alt = creatorName;
                                        }
                                    });
                                }
                            });
                            
                            // Find Zego avatar elements and update them
                            const zegoAvatars = zegoContainer.querySelectorAll('[class*="avatar"], [class*="Avatar"]');
                            zegoAvatars.forEach(function(avatar) {
                                const imgs = avatar.querySelectorAll('img');
                                imgs.forEach(function(img) {
                                    if (!img.src || img.src.includes('default') || img.src === '') {
                                        img.src = creatorAvatar;
                                        img.style.objectFit = 'cover';
                                        img.style.borderRadius = '50%';
                                    }
                                });
                            });
                        }
                    });
                    
                    // Start observing
                    observer.observe(mount, {
                        childList: true,
                        subtree: true
                    });
                    
                    zp.joinRoom({
                        container: mount,
                        scenario: { mode: window.ZegoUIKitPrebuilt.LiveStreaming, config: { role: 'Host' } },
                        showScreenSharingButton: true,
                        turnOnCameraWhenJoining: false,
                        turnOnMicrophoneWhenJoining: true,
                        showPreJoinView: false,
                        showTextChat: true,
                        showUserList: true,
                        showLeavingView: true,
                        sharedLinks: [{ name: 'Join from Dashboard', url: window.location.origin + '/?roomId=' + roomID }],
                        onLeaveRoom: function() {
                            observer.disconnect();
                            mount.remove();
                            goLiveBtn.textContent = 'Go Live';
                            // Reload the page via AJAX
                            window.location.reload();
                        }
                    });
                    goLiveBtn.textContent = 'Live Running';
                    if (pendingScheduleId && typeof window.nymiaMarkScheduleConsumed === 'function') {
                        window.nymiaMarkScheduleConsumed(pendingScheduleId);
                        streamForm.dataset.scheduleId = '';
                    }
                    
                    // Reload stream history after successful stream creation
                    setTimeout(loadStreamHistory, 1000);
                })
                .catch(err => {
                    console.error(err);
                    alert('Failed to start: ' + err.message);
                    if (pendingScheduleId) {
                        autoStartDisabledId = pendingScheduleId;
                        if (countdownHint) {
                            countdownHint.textContent = '<?php echo esc_js(__('Automatic start failed. Please use "Start now" to retry.', 'nymia')); ?>';
                        }
                    }
                    goLiveBtn.textContent = 'Go Live';
                })
                .finally(() => {
                    scheduledStartInFlight = '';
                    goLiveBtn.disabled = false;
                    streamForm.dataset.scheduleId = '';
                });
        });
    }
    
    // Audio Cover Image Upload Functionality
    const audioCoverInput = document.getElementById('audio_cover_image');
    const audioCoverBtn = document.getElementById('audioCoverImageBtn');
    const audioCoverPreview = document.getElementById('audioCoverImagePreview');
    const audioCoverImg = document.getElementById('audioCoverImageImg');
    const audioCoverRemove = document.getElementById('audioCoverImageRemove');
    
    if (audioCoverBtn && audioCoverInput) {
        // Click button to trigger file input
        audioCoverBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            audioCoverInput.click();
        });
        
        // File input change - handle preview
        audioCoverInput.addEventListener('change', function(e) {
            if (this.files && this.files.length > 0) {
                const file = this.files[0];
                
                // Validate image type
                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file.');
                    this.value = '';
                    return;
                }
                
                // Validate file size (max 5MB)
                const maxSize = 5 * 1024 * 1024;
                if (file.size > maxSize) {
                    alert('Cover image size exceeds maximum limit of 5MB.');
                    this.value = '';
                    return;
                }
                
                // Show preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (audioCoverImg) {
                        audioCoverImg.src = e.target.result;
                    }
                    if (audioCoverPreview) {
                        audioCoverPreview.style.display = 'block';
                    }
                    if (audioCoverBtn) {
                        audioCoverBtn.style.display = 'none';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Remove cover image
        if (audioCoverRemove) {
            audioCoverRemove.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (audioCoverInput) {
                    audioCoverInput.value = '';
                }
                if (audioCoverPreview) {
                    audioCoverPreview.style.display = 'none';
                }
                if (audioCoverBtn) {
                    audioCoverBtn.style.display = 'flex';
                }
                if (audioCoverImg) {
                    audioCoverImg.src = '';
                }
            });
        }
    }
    
    // Audio upload form
    const audioForm = document.getElementById('audioUploadForm');
    if (audioForm) {
        audioForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(audioForm);
            const audioTitle = formData.get('audio_title');
            let file = formData.get('audio_file');
            
            // Check if audio is uploaded or recorded
            if (!file || !file.name) {
                // Check if we have a recorded audio file
                if (recordedAudioFile) {
                    file = recordedAudioFile;
                } else {
                    alert('Please upload or record an audio file before submitting.');
                    return;
                }
            }
            
            if (!audioTitle.trim()) {
                alert('Please enter an audio title.');
                return;
            }
            
            // Show loading state
            const submitBtn = audioForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Uploading...';
            
            // Show progress bar
            const progressBar = document.querySelector('.nymia-upload-progress');
            const progressFill = document.querySelector('.nymia-progress-fill');
            const progressText = document.querySelector('.nymia-progress-text');
            const uploadContent = document.querySelector('.nymia-upload-content');
            
            if (progressBar && uploadContent) {
                uploadContent.style.display = 'none';
                progressBar.style.display = 'flex';
                progressFill.style.width = '0%';
                progressText.textContent = '0%';
            }
            
            // Prepare FormData for AJAX
            const uploadFormData = new FormData();
            uploadFormData.append('action', 'nymia_upload_audio');
            uploadFormData.append('nonce', nymiaAjax.nonce);
            uploadFormData.append('audio_title', audioTitle);
            uploadFormData.append('audio_file', file, file.name);
            uploadFormData.append('audio_paid_access', formData.get('audio_paid_access') ? 'yes' : 'no');
            uploadFormData.append('audio_price', formData.get('audio_price') || '0.00');
            uploadFormData.append('audio_category', formData.get('audio_category') || '');
            uploadFormData.append('audio_language', formData.get('audio_language') || '');
            
            // Add cover image if selected
            const coverImageFile = audioCoverInput ? audioCoverInput.files[0] : null;
            if (coverImageFile) {
                uploadFormData.append('audio_cover_image', coverImageFile);
            }
            
            // Create XMLHttpRequest for upload progress
            const xhr = new XMLHttpRequest();
            
            // Upload progress
            xhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    const percentComplete = (e.loaded / e.total) * 100;
                    if (progressFill) {
                        progressFill.style.width = percentComplete + '%';
                    }
                    if (progressText) {
                        progressText.textContent = Math.round(percentComplete) + '%';
                    }
                }
            });
            
            // Handle response
            xhr.addEventListener('load', function() {
                if (xhr.status === 200) {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (data.success) {
                            alert('Audio uploaded successfully!');
                            
                            // Reload page to show new upload
                            window.location.reload();
                        } else {
                            alert('Upload failed: ' + (data.data.message || 'Unknown error'));
                            submitBtn.disabled = false;
                            submitBtn.textContent = originalBtnText;
                            if (progressBar && uploadContent) {
                                progressBar.style.display = 'none';
                                uploadContent.style.display = 'flex';
                            }
                            // Reset recording state
                            recordedAudioFile = null;
                        }
                    } catch (e) {
                        console.error('Response parse error:', e);
                        alert('Upload failed. Please try again.');
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalBtnText;
                        if (progressBar && uploadContent) {
                            progressBar.style.display = 'none';
                            uploadContent.style.display = 'flex';
                        }
                        // Reset recording state
                        recordedAudioFile = null;
                    }
                } else {
                    alert('Upload failed. Server error.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalBtnText;
                    if (progressBar && uploadContent) {
                        progressBar.style.display = 'none';
                        uploadContent.style.display = 'flex';
                    }
                    // Reset recording state
                    recordedAudioFile = null;
                }
            });
            
            xhr.addEventListener('error', function() {
                console.error('Upload error');
                alert('Upload failed. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = originalBtnText;
                if (progressBar && uploadContent) {
                    progressBar.style.display = 'none';
                    uploadContent.style.display = 'flex';
                }
                // Reset recording state
                recordedAudioFile = null;
            });
            
            // Send request
            xhr.open('POST', nymiaAjax.ajaxurl);
            xhr.send(uploadFormData);
        });
    }
    
    // Join stream buttons (subscribers only enforcement server-side too)
    const joinButtons = document.querySelectorAll('.nymia-join-btn:not([disabled])');
    joinButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const ref = this.getAttribute('data-stream-ref') || '';
            const form = new FormData();
            form.append('action', 'nymia_join_live_stream');
            form.append('nonce', (window.nymiaAjax && window.nymiaAjax.streamNonce) || '');
            form.append('stream_ref', ref);
            fetch((window.nymiaAjax && window.nymiaAjax.ajaxurl) || '/wp-admin/admin-ajax.php', { method: 'POST', body: form })
                .then(r => r.json())
                .then(data => {
                    if (data && data.success) {
                        alert('Joined live stream!');
                    } else {
                        alert((data && data.data && data.data.message) || 'Unable to join stream');
                    }
                })
                .catch(() => alert('Network error. Please try again.'));
        });
    });
    
    // Global audio player
    let currentAudio = null;
    let currentlyPlayingBtn = null;
    
    // Play audio buttons
    const playButtons = document.querySelectorAll('.nymia-play-btn');
    playButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            alert('Playing audio...');
        });
    });
    
    // Compact play buttons - Play audio functionality
    const ajaxData = window.nymiaAjax || {};
    const createPageCurrentUserId = ajaxData.currentUserId ? parseInt(ajaxData.currentUserId, 10) : 0;
    const createPagePrivilegedRoles = Array.isArray(ajaxData.paidAudioPrivilegedRoles) ? ajaxData.paidAudioPrivilegedRoles : [];

    function canPlayPaidAudioFromCard(card) {
        if (!card) {
            return true;
        }

        const requiresPayment = card.dataset.paid === 'yes';
        const priceValue = parseFloat(card.dataset.price || '0');

        if (!requiresPayment || !(priceValue > 0)) {
            return true;
        }

        const cardCreatorId = parseInt(card.dataset.creatorId || '0', 10);
        const currentRoles = Array.isArray(ajaxData.currentUserRoles) ? ajaxData.currentUserRoles : [];

        if (createPageCurrentUserId && cardCreatorId && createPageCurrentUserId === cardCreatorId) {
            return true;
        }

        if (currentRoles.length && createPagePrivilegedRoles.length && currentRoles.some(role => createPagePrivilegedRoles.includes(role))) {
            return true;
        }

        alert('<?php echo esc_js(__('This track is premium content. Please purchase to listen.', 'nymia')); ?>');
        return false;
    }

    document.addEventListener('click', function(e) {
        const playBtn = e.target.closest('.nymia-compact-play-btn');
        if (!playBtn) return;
        
        const audioCard = playBtn.closest('.nymia-audio-post-card-compact');
        if (!audioCard) return;

        if (!canPlayPaidAudioFromCard(audioCard)) {
            return;
        }
        
        // Check if there's an associated audio file
        const cardData = audioCard.dataset.audioUrl;
        
        if (cardData) {
            // Check if this is the currently playing audio
            if (currentlyPlayingBtn === playBtn && currentAudio && !currentAudio.paused) {
                // Pause current audio
                currentAudio.pause();
                playBtn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                `;
                return;
            }
            
            // Stop current audio if playing different audio
            if (currentAudio && currentlyPlayingBtn !== playBtn) {
                currentAudio.pause();
                
                // Reset previous button icon
                if (currentlyPlayingBtn) {
                    currentlyPlayingBtn.innerHTML = `
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                    `;
                }
            }
            
            // Resume paused audio or create new audio
            if (currentAudio && currentlyPlayingBtn === playBtn && currentAudio.paused) {
                currentAudio.play();
            } else {
                // Create and play new audio
                currentAudio = new Audio(cardData);
                currentAudio.play();
            }
            
            // Update button to show pause icon
            playBtn.innerHTML = `
                <svg viewBox="0 0 24 24" fill="currentColor">
                    <rect x="6" y="4" width="4" height="16"></rect>
                    <rect x="14" y="4" width="4" height="16"></rect>
                </svg>
            `;
            
            currentlyPlayingBtn = playBtn;
            
            // When audio ends, reset button
            currentAudio.addEventListener('ended', function() {
                playBtn.innerHTML = `
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                `;
                currentAudio = null;
                currentlyPlayingBtn = null;
            });
        } else {
            // For demo purposes, show alert
            alert('Audio playback will be available when audio files are properly uploaded to the server.');
        }
    });
    
    // View All button
    const viewAllBtn = document.querySelector('.nymia-view-all-btn');
    if (viewAllBtn) {
        viewAllBtn.addEventListener('click', function() {
            alert('Viewing all audio posts...');
        });
    }
});
</script>

<?php get_footer(); ?>

