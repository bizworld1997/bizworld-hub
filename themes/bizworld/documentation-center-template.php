<?php
/**
 * Template Name: Documentation Center
 * Description: Simple documentation center showing role-specific courses
 */

get_header();

// Get current user information
$user_id = get_current_user_id();
$user_roles = get_userdata($user_id)->roles;
$profile_type = bp_get_member_type($user_id);

// Check if user is logged in
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

// Get role-specific documentation courses
$available_courses = array();

if ($profile_type === 'organizational-administrator' || in_array('administrator', $user_roles)) {
    $course = get_post(80470);
    if ($course && $course->post_status === 'publish') {
        $available_courses[] = $course;
    }
}

if ($profile_type === 'educator' || in_array('educator', $user_roles)) {
    $course = get_post(80654);
    if ($course && $course->post_status === 'publish') {
        $available_courses[] = $course;
    }
}
?>

<style>
    /* CSS Variables for consistent theming (same as documentation lesson) */
    :root {
        --doc-primary-color: #4299e1;
        --doc-primary-hover: #3182ce;
        --doc-success-color: #48bb78;
        --doc-text-primary: #1a202c;
        --doc-text-secondary: #718096;
        --doc-text-body: #2d3748;
        --doc-bg-primary: #ffffff;
        --doc-bg-secondary: #fafafa;
        --doc-bg-page: #f5f5f5;
        --doc-border-color: #e5e5e5;
        --doc-border-light: #cbd5e0;
        --doc-shadow-card: 0 10px 40px rgba(0, 0, 0, 0.1);
        --doc-shadow-media: 0 4px 20px rgba(0, 0, 0, 0.1);
        --doc-radius-card: 24px;
        --doc-radius-button: 20px;
        --doc-radius-media: 12px;
        --doc-spacing-xs: 8px;
        --doc-spacing-sm: 16px;
        --doc-spacing-md: 20px;
        --doc-spacing-lg: 30px;
        --doc-spacing-xl: 40px;
        --doc-spacing-2xl: 50px;
    }

    /* Reset and base styles */
    .doc-center-container {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    
    /* Main container with same background as documentation lessons */
    .doc-center-container {
        min-height: 100vh;
        background-image: url('/wp-content/uploads/v3.png');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background-attachment: fixed;
        position: relative;
        overflow: hidden;
        padding: var(--doc-spacing-xl) var(--doc-spacing-md);
        margin: -20px -20px 0 -20px !important;
        width: calc(100% + 40px) !important;
    }

    /* Optional overlay for better content readability */
    .doc-center-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(245, 245, 245, 0.1);
        z-index: 1;
        pointer-events: none;
    }
    
    /* Main content card */
    .center-content-card {
        position: relative;
        z-index: 10;
        max-width: 1000px;
        margin: 0 auto;
        background: var(--doc-bg-primary);
        border-radius: var(--doc-radius-card);
        box-shadow: var(--doc-shadow-card);
        padding: var(--doc-spacing-2xl) var(--doc-spacing-xl);
    }
    
    /* Progress dots at top (same as lesson view) */
    .doc-progress-dots-new {
        display: flex;
        gap: var(--doc-spacing-xs);
        margin-bottom: var(--doc-spacing-lg);
    }

    .doc-progress-dots-new .dot {
        width: 14px;
        height: 14px;
        border-radius: 50%;
    }

    .doc-progress-dots-new .dot:nth-child(1) { background: #ff1111; }
    .doc-progress-dots-new .dot:nth-child(2) { background: #ff9911; }
    .doc-progress-dots-new .dot:nth-child(3) { background: #0093d1; }
    
    /* Page Title */
    .center-title {
        font-size: 32px;
        font-weight: 700;
        color: var(--doc-text-primary);
        margin-bottom: var(--doc-spacing-sm);
        text-align: center;
    }
    
    .center-subtitle {
        font-size: 16px;
        color: var(--doc-text-secondary);
        text-align: center;
        margin-bottom: var(--doc-spacing-xl);
    }
    
    /* Courses Grid */
    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: var(--doc-spacing-xl);
        margin-bottom: var(--doc-spacing-xl);
    }
    
    /* Course Box */
    .course-box {
        background: var(--doc-bg-primary);
        border-radius: var(--doc-radius-card);
        padding: var(--doc-spacing-xl);
        box-shadow: var(--doc-shadow-card);
        transition: all 0.3s ease;
        text-decoration: none;
        color: inherit;
        display: block;
        position: relative;
        overflow: hidden;
        border: 2px solid transparent;
    }
    
    .course-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        border-color: var(--doc-primary-color);
        text-decoration: none;
        color: inherit;
    }
    
    /* Completed course indicator */
    .course-box.completed {
        border-color: var(--doc-success-color);
        background: linear-gradient(135deg, var(--doc-bg-primary) 0%, #f0fff4 100%);
    }
    
    /* Course Title */
    .course-title {
        font-size: 24px;
        font-weight: 600;
        color: var(--doc-text-primary);
        margin-bottom: var(--doc-spacing-md);
        line-height: 1.4;
    }
    
    /* Course Description */
    .course-description {
        font-size: 16px;
        color: var(--doc-text-body);
        line-height: 1.6;
        margin-bottom: var(--doc-spacing-lg);
    }
    
    /* Course Progress */
    .course-progress {
        margin-bottom: var(--doc-spacing-md);
    }
    
    .progress-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 14px;
        color: var(--doc-text-secondary);
        margin-bottom: var(--doc-spacing-xs);
    }
    
    .progress-bar {
        width: 100%;
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: var(--doc-spacing-md);
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--doc-primary-color), var(--doc-success-color));
        transition: width 0.3s ease;
    }
    
    /* Course Status */
    .course-status {
        font-size: 14px;
        font-weight: 600;
        color: var(--doc-text-secondary);
        display: flex;
        align-items: center;
        gap: var(--doc-spacing-xs);
    }
    
    .course-box.completed .course-status {
        color: var(--doc-success-color);
    }
    
    /* Status icon */
    .status-icon {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #e2e8f0;
        border: 3px solid #e2e8f0;
        display: inline-block;
        position: relative;
    }
    
    .course-box.completed .status-icon {
        background: var(--doc-success-color);
        border-color: var(--doc-success-color);
    }
    
    .course-box.completed .status-icon::after {
        content: '✓';
        color: white;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 10px;
        font-weight: bold;
    }
    
    /* Back button */
    .back-button {
        display: inline-block;
        background: var(--doc-text-primary);
        color: var(--doc-bg-primary) !important;
        padding: 12px 32px;
        border-radius: var(--doc-radius-button);
        font-size: 16px;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.3s ease;
        border: 2px solid var(--doc-text-primary);
        margin: 0 auto;
        display: block;
        text-align: center;
        max-width: 200px;
    }
    
    .back-button:hover {
        background: #2d3748;
        border-color: #2d3748;
        text-decoration: none !important;
        color: var(--doc-bg-primary) !important;
    }
    
    /* Empty state styling */
    .empty-state {
        text-align: center;
        padding: var(--doc-spacing-2xl);
    }
    
    .empty-state h3 {
        font-size: 24px;
        color: var(--doc-text-primary);
        margin-bottom: var(--doc-spacing-md);
    }
    
    .empty-state p {
        font-size: 16px;
        color: var(--doc-text-secondary);
        line-height: 1.6;
        margin-bottom: var(--doc-spacing-lg);
    }
    
    /* Mobile responsive */
    @media (max-width: 1024px) {
        .doc-center-container {
            padding: var(--doc-spacing-lg) var(--doc-spacing-md);
        }
        
        .center-content-card {
            padding: var(--doc-spacing-xl) var(--doc-spacing-lg);
        }
    }
    
    @media (max-width: 768px) {
        .doc-center-container {
            padding: var(--doc-spacing-md) 10px;
        }
        
        .center-title {
            font-size: 24px;
            margin-bottom: var(--doc-spacing-md);
        }
        
        .courses-grid {
            grid-template-columns: 1fr;
            gap: var(--doc-spacing-lg);
        }
        
        .course-box {
            padding: var(--doc-spacing-lg);
        }
    }
</style>

<div class="doc-center-container">
    <div class="center-content-card">
        <!-- Progress dots at top -->
        <div class="doc-progress-dots-new">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>
        
        <h1 class="center-title">Documentation Center</h1>
        <p class="center-subtitle">Access your role-specific documentation and learning materials</p>
        
        <?php if (empty($available_courses)): ?>
            <div class="empty-state">
                <h3>No Documentation Available</h3>
                <p>No documentation courses are available for your current role. Please contact your administrator if you believe this is an error.</p>
            </div>
        <?php else: ?>
            <div class="courses-grid">
                <?php foreach ($available_courses as $course): 
                    $course_id = $course->ID;
                    $course_url = home_url('/documentation-course-page/?course_id=' . $course_id);
                    
                    // Get course progress
                    $progress = learndash_course_progress($course_id, $user_id);
                    $completed = isset($progress['completed']) ? $progress['completed'] : 0;
                    $total = isset($progress['total']) ? $progress['total'] : 0;
                    $percentage = $total > 0 ? round(($completed / $total) * 100) : 0;
                    $is_completed = learndash_course_completed($user_id, $course_id);
                    
                    $course_excerpt = get_the_excerpt($course_id);
                    ?>
                    
                    <a href="<?php echo esc_url($course_url); ?>" class="course-box <?php echo $is_completed ? 'completed' : ''; ?>">
                        <h3 class="course-title"><?php echo esc_html($course->post_title); ?></h3>
                        
                        <?php if ($course_excerpt): ?>
                            <p class="course-description"><?php echo esc_html(wp_trim_words($course_excerpt, 25)); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($total > 0): ?>
                            <div class="course-progress">
                                <div class="progress-info">
                                    <span><?php echo $completed; ?>/<?php echo $total; ?> lessons completed</span>
                                    <span><?php echo $percentage; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="course-status">
                            <span class="status-icon"></span>
                            <span><?php echo $is_completed ? 'Completed' : ($completed > 0 ? 'In Progress' : 'Start Course'); ?></span>
                        </div>
                    </a>
                    
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <a href="<?php echo home_url('/'); ?>" class="back-button">
            Back to Dashboard
        </a>
    </div>
</div>

<?php get_footer(); ?>
