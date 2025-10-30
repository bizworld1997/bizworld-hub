<?php
/**
 * Single Library Item Template
 * 
 * @package BizWorld
 */

get_header();

$user_id = get_current_user_id();
$post_id = get_the_ID();

// Check if user can view this item
$can_view = bizworld_library_user_can_view($post_id, $user_id);

// If user can't view, show locked message
if (!$can_view && !current_user_can('manage_options')) {
    ?>
    <div class="course-grid-container">
        <div class="grid-content-card" style="text-align: center; padding: 60px 40px;">
            <div style="font-size: 72px; margin-bottom: 20px;">🔒</div>
            <h1 style="font-size: 32px; margin-bottom: 20px; color: #1a202c;">Content Locked</h1>
            <p style="font-size: 18px; color: #718096; margin-bottom: 30px;">
                You don't have access to this library item. Please contact your administrator for access.
            </p>
            <a href="<?php echo home_url('/documentation-course-page'); ?>" class="back-button" style="display: inline-block; position: static;">
                Back to Library
            </a>
        </div>
    </div>
    <?php
    get_footer();
    exit;
}

// Get taxonomy terms
$topics = get_the_terms($post_id, 'library_topic');
$content_types = get_the_terms($post_id, 'content_type');

?>

<style>
    /* Same CSS variables as grid page */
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

    .library-item-container {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        max-width: 1200px;
        margin: 0 auto;
        padding: var(--doc-spacing-xl) var(--doc-spacing-md);
    }

    .library-item-card {
        background: var(--doc-bg-primary);
        border-radius: var(--doc-radius-card);
        box-shadow: var(--doc-shadow-card);
        padding: var(--doc-spacing-2xl) var(--doc-spacing-xl);
        position: relative;
    }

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

    .library-item-header {
        margin-bottom: var(--doc-spacing-xl);
    }

    .library-item-title {
        font-size: 36px;
        font-weight: 700;
        color: var(--doc-text-primary);
        margin-bottom: var(--doc-spacing-md);
        line-height: 1.3;
    }

    .library-item-meta {
        display: flex;
        gap: var(--doc-spacing-md);
        flex-wrap: wrap;
        margin-bottom: var(--doc-spacing-lg);
    }

    .meta-badge {
        display: inline-flex;
        align-items: center;
        gap: var(--doc-spacing-xs);
        background: var(--doc-bg-secondary);
        padding: 8px 16px;
        border-radius: var(--doc-radius-button);
        font-size: 14px;
        font-weight: 600;
        color: var(--doc-text-primary);
    }

    .library-item-thumbnail {
        width: 100%;
        max-height: 500px;
        object-fit: cover;
        border-radius: var(--doc-radius-media);
        margin-bottom: var(--doc-spacing-xl);
    }

    .library-item-content {
        font-size: 18px;
        line-height: 1.8;
        color: var(--doc-text-body);
    }

    .library-item-content p {
        margin-bottom: var(--doc-spacing-md);
    }

    .library-item-content h2,
    .library-item-content h3 {
        color: var(--doc-text-primary);
        font-weight: 700;
        margin-top: var(--doc-spacing-lg);
        margin-bottom: var(--doc-spacing-md);
    }

    .library-item-content h2 {
        font-size: 28px;
    }

    .library-item-content h3 {
        font-size: 24px;
    }

    .back-button {
        position: absolute;
        top: var(--doc-spacing-lg);
        right: var(--doc-spacing-lg);
        background: var(--doc-text-primary);
        color: var(--doc-bg-primary) !important;
        padding: 10px 24px;
        border-radius: var(--doc-radius-button);
        font-size: 14px;
        font-weight: 600;
        text-decoration: none !important;
        transition: all 0.3s ease;
        border: 2px solid var(--doc-text-primary);
        display: inline-block;
        z-index: 100;
    }

    .back-button:hover {
        background: #2d3748;
        border-color: #2d3748;
        text-decoration: none !important;
        color: var(--doc-bg-primary) !important;
    }

    @media (max-width: 768px) {
        .library-item-container {
            padding: var(--doc-spacing-md) 10px;
        }

        .library-item-card {
            padding: var(--doc-spacing-lg) var(--doc-spacing-md);
        }

        .back-button {
            position: static;
            margin-bottom: var(--doc-spacing-md);
        }

        .library-item-title {
            font-size: 28px;
        }

        .library-item-content {
            font-size: 16px;
        }
    }
</style>

<div class="library-item-container">
    <div class="library-item-card">
        <!-- Progress dots -->
        <div class="doc-progress-dots-new">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>

        <!-- Back button -->
        <a href="<?php echo home_url('/documentation-course-page'); ?>" class="back-button">
            ← Back to Library
        </a>

        <!-- Header -->
        <div class="library-item-header">
            <h1 class="library-item-title"><?php the_title(); ?></h1>

            <div class="library-item-meta">
                <?php if ($topics && !is_wp_error($topics)): ?>
                    <?php foreach ($topics as $topic): ?>
                        <span class="meta-badge">📚 <?php echo esc_html($topic->name); ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($content_types && !is_wp_error($content_types)): ?>
                    <?php foreach ($content_types as $content_type): ?>
                        <span class="meta-badge">📄 <?php echo esc_html($content_type->name); ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Featured Image -->
        <?php if (has_post_thumbnail()): ?>
            <img src="<?php echo get_the_post_thumbnail_url(get_the_ID(), 'large'); ?>" 
                 alt="<?php the_title(); ?>" 
                 class="library-item-thumbnail">
        <?php endif; ?>

        <!-- Content -->
        <div class="library-item-content">
            <?php the_content(); ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
