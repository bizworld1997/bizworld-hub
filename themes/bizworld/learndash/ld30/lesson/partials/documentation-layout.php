<?php
/**
 * Documentation Course Layout Template
 * 
 * This template is used for documentation-type courses in LearnDash
 * It provides a cleaner layout focused on documentation with custom navigation
 * 
 * @package LearnDash\Templates\LD30
 */

if (!defined('ABSPATH')) {
    exit;
}

// Security check - make sure we have the necessary data
if (empty($doc_data) || empty($post) || empty($course_id) || empty($user_id)) {
    return;
}
?>

<div class="doc-new-container">
    <div class="doc-header">
        <div class="doc-header-info">
            <h1 class="doc-title"><?php echo get_the_title(); ?></h1>
            <?php if (!empty($course)): ?>
                <div class="doc-course-name">
                    <?php echo get_the_title($course_id); ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Progress bar -->
        <div class="doc-progress">
            <div class="doc-progress-bar">
                <div class="doc-progress-indicator" style="width: <?php echo esc_attr($doc_data['progress_percentage']); ?>%"></div>
            </div>
            <div class="doc-progress-text">
                <?php echo sprintf(
                    esc_html__('%d of %d lessons completed (%d%%)', 'buddyboss-theme'),
                    $doc_data['completed_lessons'],
                    $doc_data['total_lessons'],
                    round($doc_data['progress_percentage'])
                ); ?>
            </div>
        </div>
    </div>
    
    <div class="doc-content-wrapper">
        <div class="doc-content">
            <?php 
            // Display content of the lesson
            echo apply_filters('the_content', $post->post_content);
            
            // Mark complete button if not already completed
            if (!learndash_is_lesson_complete($user_id, $post->ID)): 
                $mark_complete_form = learndash_mark_complete($post->ID, false, true);
                if (!empty($mark_complete_form)):
            ?>
                <div class="doc-mark-complete">
                    <?php echo $mark_complete_form; ?>
                </div>
            <?php 
                endif;
            endif;
            ?>
        </div>
        
        <div class="doc-navigation">
            <?php if ($doc_data['prev_lesson']): ?>
                <div class="doc-prev">
                    <a href="<?php echo get_permalink($doc_data['prev_lesson']->ID); ?>" class="doc-nav-button prev-button">
                        <span class="nav-icon">←</span>
                        <span class="nav-text"><?php echo esc_html__('Previous', 'buddyboss-theme'); ?></span>
                        <span class="nav-title"><?php echo $doc_data['prev_lesson']->post_title; ?></span>
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($doc_data['next_lesson']): ?>
                <?php 
                // Check if current lesson is completed or if progression is disabled
                $can_proceed = learndash_is_lesson_complete($user_id, $post->ID);
                // Check for course settings and get progression setting safely
                $disable_progression = false;
                if (isset($course_settings) && is_array($course_settings)) {
                    $disable_progression = isset($course_settings['course_disable_lesson_progression']) && 
                                          $course_settings['course_disable_lesson_progression'] === 'on';
                } else {
                    // Fallback: directly get the course setting if $course_settings is not available
                    $disable_progression = (learndash_get_setting($course_id, 'course_disable_lesson_progression') === 'on');
                }
                
                if ($can_proceed || $disable_progression):
                    // Standard link to next lesson
                ?>
                    <div class="doc-next">
                        <a href="<?php echo get_permalink($doc_data['next_lesson']->ID); ?>" class="doc-nav-button next-button">
                            <span class="nav-text"><?php echo esc_html__('Next', 'buddyboss-theme'); ?></span>
                            <span class="nav-icon">→</span>
                            <span class="nav-title"><?php echo $doc_data['next_lesson']->post_title; ?></span>
                        </a>
                    </div>
                <?php else: 
                    // Create a mark complete and continue link if lesson not complete
                    $nonce = wp_create_nonce('mark_complete_' . $post->ID);
                    $next_url = add_query_arg(
                        array(
                            'mark_complete' => $post->ID,
                            'nonce' => $nonce,
                            'redirect_to' => $doc_data['next_lesson']->ID
                        ),
                        get_permalink($post->ID)
                    );
                    
                    // Debug info - remove in production
                    // echo "<!-- Debug: Next URL: " . esc_url($next_url) . " -->";
                ?>
                    <div class="doc-next">
                        <a href="<?php echo esc_url($next_url); ?>" class="doc-nav-button next-button mark-complete-next">
                            <span class="nav-text"><?php echo esc_html__('Mark Complete & Continue', 'buddyboss-theme'); ?></span>
                            <span class="nav-icon">→</span>
                            <span class="nav-title"><?php echo $doc_data['next_lesson']->post_title; ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Documentation layout styles */
.doc-new-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.doc-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.doc-title {
    margin-bottom: 10px;
    font-size: 28px;
    font-weight: 600;
}

.doc-course-name {
    color: #666;
    font-size: 16px;
    margin-bottom: 15px;
}

.doc-progress {
    margin-top: 20px;
}

.doc-progress-bar {
    height: 10px;
    background: #f0f0f0;
    border-radius: 5px;
    overflow: hidden;
}

.doc-progress-indicator {
    height: 100%;
    background: #2196f3;
    border-radius: 5px;
    transition: width 0.3s ease;
}

.doc-progress-text {
    margin-top: 8px;
    font-size: 14px;
    color: #666;
    text-align: right;
}

.doc-content-wrapper {
    display: flex;
    flex-direction: column;
}

.doc-content {
    margin-bottom: 40px;
    line-height: 1.6;
}

.doc-navigation {
    display: flex;
    justify-content: space-between;
    margin-top: 40px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.doc-nav-button {
    display: inline-flex;
    align-items: center;
    padding: 12px 20px;
    background: #f5f5f5;
    border-radius: 4px;
    text-decoration: none;
    color: #333;
    transition: all 0.2s ease;
}

.doc-nav-button:hover {
    background: #e0e0e0;
    color: #222;
    text-decoration: none;
}

.doc-nav-button.next-button {
    background: #2196f3;
    color: white;
}

.doc-nav-button.next-button:hover {
    background: #1976d2;
}

.doc-nav-button.mark-complete-next {
    background: #4caf50;
    color: white;
}

.doc-nav-button.mark-complete-next:hover {
    background: #388e3c;
}

.nav-text {
    margin: 0 10px;
    font-weight: 500;
}

.nav-title {
    font-size: 14px;
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.doc-mark-complete {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.doc-mark-complete button,
.doc-mark-complete input[type="submit"] {
    background: #4caf50;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: background 0.2s ease;
}

.doc-mark-complete button:hover,
.doc-mark-complete input[type="submit"]:hover {
    background: #388e3c;
}

/* Responsive adjustments */
@media screen and (max-width: 768px) {
    .doc-new-container {
        padding: 20px 15px;
    }
    
    .doc-navigation {
        flex-direction: column;
        gap: 15px;
    }
    
    .doc-prev, .doc-next {
        width: 100%;
    }
    
    .doc-nav-button {
        width: 100%;
        justify-content: center;
    }
    
    .nav-title {
        display: none;
    }
}
</style>
