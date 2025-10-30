<?php
/**
 * Business Check-in Template
 * 
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

// Prevent redirect loops by checking if we're already on the correct page
if (!is_admin() && !wp_doing_ajax()) {
    // Remove any actions that might cause redirects
    remove_all_actions('template_redirect');
    remove_all_actions('wp_redirect');
}

// Enqueue business check-in styles
add_action('wp_enqueue_scripts', 'enqueue_business_checkin_styles');
function enqueue_business_checkin_styles() {
    wp_enqueue_style(
        'business-checkin-styles',
        get_template_directory_uri() . '/core/components/cohorts/assets/css/business-checkin.css',
        array(),
        filemtime(get_template_directory() . '/core/components/cohorts/assets/css/business-checkin.css')
    );
}

// Query for quizzes with the term 'Business'
$args = array(
    'post_type' => 'sfwd-quiz',
    'posts_per_page' => -1,
    'post_status' => 'publish',
    'no_found_rows' => true,
    'update_post_meta_cache' => false,
    'update_post_term_cache' => false,
    'tax_query' => array(
        'relation' => 'OR',
        array(
            'taxonomy' => 'pre_assessment_program',
            'field' => 'slug',
            'terms' => 'business'
        ),
        array(
            'taxonomy' => 'post_assessment_program',
            'field' => 'slug',
            'terms' => 'business'
        )
    )
);

$business_quizzes = new WP_Query($args);

/**
 * Check if quiz is disabled for regular users
 */
function is_quiz_disabled_for_users($quiz_id) {
    return get_post_meta($quiz_id, '_quiz_disabled_for_users', true) === '1';
}


/**
 * Get the next incomplete prerequisite for a quiz
 */
function get_next_prerequisite_step($quiz_id, $user_id) {
    if (!function_exists('learndash_get_quiz_prerequisites')) {
        return null;
    }
    
    $quiz_prerequisites = learndash_get_quiz_prerequisites($quiz_id);
    
    if (empty($quiz_prerequisites)) {
        return null;
    }
    
    // Check each prerequisite and return the first incomplete one
    foreach ($quiz_prerequisites as $prereq_id) {
        if (!learndash_is_item_complete($user_id, $prereq_id)) {
            return array(
                'id' => $prereq_id,
                'url' => get_permalink($prereq_id),
                'title' => get_the_title($prereq_id),
                'type' => get_post_type($prereq_id)
            );
        }
    }
    
    return null;
}

/**
 * Get user's current progress step in a course
 */
function get_user_current_step($quiz_id, $user_id) {
    if (!function_exists('learndash_get_course_id') || !function_exists('learndash_course_get_steps_by_type')) {
        return null;
    }
    
    // Get the course this quiz belongs to
    $course_id = learndash_get_course_id($quiz_id);
    
    if (!$course_id) {
        return null;
    }
    
    // Check if user is enrolled in the course
    if (!function_exists('learndash_user_get_enrolled_courses') || 
        !in_array($course_id, learndash_user_get_enrolled_courses($user_id))) {
        return array(
            'id' => $course_id,
            'url' => get_permalink($course_id),
            'title' => get_the_title($course_id),
            'type' => 'course',
            'message' => __('Enroll in course first', 'bzw-theme')
        );
    }
    
    // Get all course steps
    $course_steps = learndash_course_get_steps_by_type($course_id, 'sfwd-lessons');
    
    if (empty($course_steps)) {
        return null;
    }
    
    // Find the first incomplete lesson
    foreach ($course_steps as $step_id) {
        if (!learndash_is_item_complete($user_id, $step_id)) {
            return array(
                'id' => $step_id,
                'url' => get_permalink($step_id),
                'title' => get_the_title($step_id),
                'type' => 'lesson',
                'message' => __('Continue with next lesson', 'bzw-theme')
            );
        }
    }
    
    return null;
}
?>

<div class="bzw-bc-container">
    <!--<div class="bzw-bc-header">-->
    <!--    <h2 class="bzw-bc-main-title"><?php _e('Business Check-in', 'bzw-theme'); ?></h2>-->
    <!--    <p class="bzw-bc-subtitle"><?php _e('Assess your business knowledge with our curated quizzes', 'bzw-theme'); ?></p>-->
    <!--</div>-->

    <?php 
    $has_visible_quizzes = false;
    if ($business_quizzes->have_posts()) : 
        ?>
        <div class="bzw-bc-grid">
        <?php
        while ($business_quizzes->have_posts()) : $business_quizzes->the_post();
            $quiz_id = get_the_ID();
            $is_admin = current_user_can('manage_options');
            $is_disabled = is_quiz_disabled_for_users($quiz_id);
            
            // Hide quiz for non-admins if disabled
            if (!$is_admin && $is_disabled) {
                continue;
            }
            $has_visible_quizzes = true;
            ?>
            <div class="bzw-bc-card <?php echo $is_disabled ? 'bzw-quiz-disabled' : ''; ?>">
                <?php if ($is_admin) : ?>
                    <div class="bzw-admin-controls">
                        <div class="bzw-admin-toggle-wrapper">
                            <label class="bzw-toggle-label">
                                <input type="checkbox" 
                                       class="bzw-admin-toggle" 
                                       data-quiz-id="<?php echo $quiz_id; ?>"
                                       <?php checked(!$is_disabled); ?>>
                                <span class="bzw-toggle-slider"></span>
                            </label>
                            <span class="bzw-toggle-text">
                                <?php echo $is_disabled ? __('Disabled', 'bzw-theme') : __('Active', 'bzw-theme'); ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="bzw-bc-card-header">
                    <div class="bzw-bc-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 12l2 2 4-4"/>
                            <path d="M21 12c.552 0 1-.448 1-1V5c0-.552-.448-1-1-1H3c-.552 0-1 .448-1 1v6c0 .552.448 1 1 1h18z"/>
                            <path d="M3 12v6c0 .552.448 1 1 1h16c.552 0 1-.448 1-1v-6"/>
                        </svg>
                    </div>
                    <h3 class="bzw-bc-title"><?php the_title(); ?></h3>
                </div>
                
                <div class="bzw-bc-card-body">
                    <?php if ($is_disabled && $is_admin) : ?>
                        <div class="bzw-admin-notice">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                            </svg>
                            <span><?php _e('This quiz is currently disabled for users', 'bzw-theme'); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (has_excerpt()) : ?>
                        <p class="bzw-bc-excerpt"><?php echo wp_trim_words(get_the_excerpt(), 20); ?></p>
                    <?php else : ?>
                        <p class="bzw-bc-excerpt"><?php echo wp_trim_words(get_the_content(), 20); ?></p>
                    <?php endif; ?>
                    
                    <?php
                    // Check if user can access this quiz (LearnDash prerequisite check)
                    $can_access = true;
                    $access_message = '';
                    $next_step = null;
                    $user_id = get_current_user_id();

                    // Check if quiz is disabled (only affects non-admins)
                    if ($is_disabled && !$is_admin) {
                        $can_access = false;
                        $access_message = __('Quiz is currently unavailable', 'bzw-theme');
                    } else {
                        // Default: allow access unless there are incomplete prerequisites
                        $has_incomplete_prereq = false;
                        if (function_exists('learndash_get_quiz_prerequisites')) {
                            $quiz_prerequisites = learndash_get_quiz_prerequisites(get_the_ID());
                            if (!empty($quiz_prerequisites)) {
                                foreach ($quiz_prerequisites as $prereq_id) {
                                    if (!function_exists('learndash_is_item_complete') || !learndash_is_item_complete($user_id, $prereq_id)) {
                                        $has_incomplete_prereq = true;
                                        $can_access = false;
                                        $access_message = __('Complete prerequisites first', 'bzw-theme');
                                        $next_step = array(
                                            'id' => $prereq_id,
                                            'url' => get_permalink($prereq_id),
                                            'title' => get_the_title($prereq_id),
                                            'type' => get_post_type($prereq_id)
                                        );
                                        break;
                                    }
                                }
                            }
                        }

                        // If no incomplete prerequisites, allow access
                        if (!$has_incomplete_prereq) {
                            $can_access = true;
                            $access_message = '';
                            $next_step = null;
                        }
                    }
                    ?>
                    
                    <?php if (!$can_access && !$is_admin) : ?>
                        <div class="bzw-bc-prerequisites-notice">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <span><?php echo esc_html($access_message); ?></span>
                        </div>
                        
                        <?php if ($next_step) : ?>
                            <div class="bzw-bc-next-step-notice">
                                <h4><?php _e('Next Step:', 'bzw-theme'); ?></h4>
                                <p><?php echo esc_html($next_step['title']); ?></p>
                                <?php if (isset($next_step['message'])) : ?>
                                    <p class="bzw-bc-next-step-message"><?php echo esc_html($next_step['message']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <div class="bzw-bc-meta">
                        <span class="bzw-bc-date">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                <line x1="16" y1="2" x2="16" y2="6"/>
                                <line x1="8" y1="2" x2="8" y2="6"/>
                                <line x1="3" y1="10" x2="21" y2="10"/>
                            </svg>
                            <?php echo get_the_date('M j, Y'); ?>
                        </span>
                    </div>
                </div>
                
                <div class="bzw-bc-card-footer">
                    <?php if ($can_access || $is_admin) : ?>
                        <a href="<?php echo esc_url(get_permalink()); ?>" class="bzw-bc-view-btn">
                            <span><?php _e('Start Quiz', 'bzw-theme'); ?></span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"/>
                                <path d="M12 5l7 7-7 7"/>
                            </svg>
                        </a>
                        
                        <?php if ($is_admin || current_user_can('educator')) : ?>
                        <div class="bzw-admin-quiz-actions">
                            <a href="#" class="bzw-admin-view-quiz" data-quiz-id="<?php echo esc_attr(get_the_ID()); ?>" data-quiz-title="<?php echo esc_attr(get_the_title()); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <?php _e('View Results', 'bzw-theme'); ?>
                            </a>
                            <a href="#" class="bzw-admin-download-pdf" data-quiz-id="<?php echo esc_attr(get_the_ID()); ?>" data-quiz-title="<?php echo esc_attr(get_the_title()); ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                <?php _e('Download PDF', 'bzw-theme'); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    <?php else : ?>
                        <?php if ($next_step && $next_step['url']) : ?>
                            <a href="<?php echo esc_url($next_step['url']); ?>" class="bzw-bc-view-btn bzw-bc-continue">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14"/>
                                    <path d="M12 5l7 7-7 7"/>
                                </svg>
                                <span><?php _e('Continue Learning', 'bzw-theme'); ?></span>
                            </a>
                        <?php else : ?>
                            <button class="bzw-bc-view-btn bzw-bc-locked" disabled>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                    <circle cx="12" cy="16" r="1"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                                <span><?php _e('Locked', 'bzw-theme'); ?></span>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!$has_visible_quizzes) : ?>
        <div class="bzw-bc-no-quiz">
            <div class="bzw-bc-no-quiz-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M8 12h8"/>
                </svg>
            </div>
            <h3><?php _e('No Check-in Available', 'bzw-theme'); ?></h3>
            <p><?php _e('There are currently no check-ins available in your program. Please check back later or contact an administrator for more information.', 'bzw-theme'); ?></p>
        </div>
    <?php endif; ?>
    
    <?php wp_reset_postdata(); ?>
</div>