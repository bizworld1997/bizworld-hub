<?php
/**
 * Template Name: Bizworld Library Grid
 * Description: A library view with articles and content in a grid layout with filters
 */

get_header();

// Get current user
$user_id = get_current_user_id();

// Get user's program groups
$user_programs = bizworld_library_get_user_programs($user_id);

// Get all programs for filter
$all_programs = bizworld_library_get_programs();
$programs_data = array();
foreach ($all_programs as $program) {
    $programs_data[] = array(
        'id' => $program->id,
        'name' => $program->name
    );
}

// Get selected program from URL
$selected_program = isset($_GET['program_id']) ? intval($_GET['program_id']) : 0;

// Build query args
$query_args = array();
if ($selected_program > 0) {
    // Filter by specific program - we'll filter this in PHP since meta_query with serialized arrays is unreliable
    $query_args['posts_per_page'] = -1;
}

// Get all library items
$all_library_items = bizworld_library_get_items($query_args);

// Filter by selected program if needed
$library_items = array();
if ($selected_program > 0) {
    foreach ($all_library_items as $item) {
        $item_programs = get_post_meta($item['id'], '_bizworld_library_programs', true);
        if (empty($item_programs)) {
            // No programs set = show to all
            $library_items[] = $item;
        } elseif (is_array($item_programs) && in_array($selected_program, $item_programs)) {
            // Item is assigned to this program
            $library_items[] = $item;
        }
    }
} else {
    $library_items = $all_library_items;
}

// Get all taxonomy terms for filters
$all_topics = get_terms(array(
    'taxonomy' => 'library_topic',
    'hide_empty' => true,
));

$all_content_types = get_terms(array(
    'taxonomy' => 'content_type',
    'hide_empty' => true,
));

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
        .course-grid-container {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        /* Container with same style as documentation layout */
        .course-grid-container {
            position: relative;
            max-width: 1400px;
            margin: 0 auto;
            padding: var(--doc-spacing-xl) var(--doc-spacing-md);
        }
        
        /* Main content card */
        .grid-content-card {
            background: var(--doc-bg-primary);
            border-radius: var(--doc-radius-card);
            box-shadow: var(--doc-shadow-card);
            padding: var(--doc-spacing-2xl) var(--doc-spacing-xl);
            position: relative;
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
        
        /* Course Filter Dropdown */
        .course-filter-container {
            margin-bottom: var(--doc-spacing-xl);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: var(--doc-spacing-md);
            flex-wrap: wrap;
        }
        
        .course-filter-label {
            font-size: 16px;
            font-weight: 600;
            color: var(--doc-text-primary);
        }
        
        .course-filter-select {
            border: 2px solid var(--doc-border-color);
            border-radius: var(--doc-radius-button);
            font-size: 16px;
            font-weight: 600;
            color: var(--doc-text-primary);
            background: var(--doc-bg-primary);
            cursor: pointer;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%231a202c' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 15px center;
            min-width: 200px;
        }
        
        .course-filter-select:hover {
            border-color: var(--doc-primary-color);
        }
        
        .course-filter-select:focus {
            outline: none;
            border-color: var(--doc-primary-color);
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
        }
        
        /* Search Input */
        .search-input {
            border: 2px solid var(--doc-border-color);
            border-radius: var(--doc-radius-button);
            font-size: 16px;
            font-weight: 600;
            color: var(--doc-text-primary);
            background: var(--doc-bg-primary);
            padding: 12px 20px 12px 45px;
            transition: all 0.3s ease;
            min-width: 250px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23718096' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='8'%3E%3C/circle%3E%3Cpath d='m21 21-4.35-4.35'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: 15px center;
        }
        
        .search-input:hover {
            border-color: var(--doc-primary-color);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--doc-primary-color);
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
        }
        
        .search-input::placeholder {
            color: var(--doc-text-secondary);
            font-weight: 400;
        }
        
        /* Loading Overlay - positioned in content area */
        .content-loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.95);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10;
            border-radius: var(--doc-radius-card);
        }
        
        .content-loading-overlay.active {
            display: flex;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--doc-border-color);
            border-top-color: var(--doc-primary-color);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        /* Course content wrapper */
        .course-content-wrapper {
            position: relative;
            min-height: 400px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Course Title */
        .course-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--doc-text-primary);
            margin-bottom: var(--doc-spacing-xl);
            text-align: center;
        }
        
        /* Lessons Grid */
        .lessons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: var(--doc-spacing-lg);
            margin-bottom: var(--doc-spacing-xl);
        }
        
        /* Lesson Box */
        .lesson-box {
            background: var(--doc-bg-primary);
            border-radius: var(--doc-radius-card);
            padding: var(--doc-spacing-lg);
            box-shadow: var(--doc-shadow-card);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
        }
        
        .lesson-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
            border-color: var(--doc-primary-color);
        }
        
        /* Locked lesson styling */
        .lesson-box.locked {
            opacity: 0.6;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            cursor: not-allowed;
            pointer-events: none;
        }
        
        .lesson-box.locked::after {
            content: '🔒';
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 24px;
        }
        
        /* Completed lesson indicator */
        .lesson-box.completed {
            border-color: var(--doc-success-color);
            background: linear-gradient(135deg, var(--doc-bg-primary) 0%, #f0fff4 100%);
        }
        
        /* Lesson Title */
        .lesson-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--doc-text-primary);
            margin-bottom: var(--doc-spacing-sm);
            line-height: 1.4;
        }
        
        /* Lesson Description */
        .lesson-description {
            font-size: 16px;
            color: var(--doc-text-body);
            line-height: 1.6;
            margin-bottom: var(--doc-spacing-md);
        }
        
        /* Program Tags */
        .program-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: var(--doc-spacing-sm);
        }
        
        .program-tag {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: transparent;
            color: var(--doc-text-secondary);
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
            border: 1px solid var(--doc-border-color);
            transition: all 0.2s ease;
        }
        
        .program-tag:hover {
            border-color: var(--doc-primary-color);
            color: var(--doc-primary-color);
            background: rgba(66, 153, 225, 0.05);
        }
        
        .program-tag.all-programs {
            color: var(--doc-success-color);
            border-color: rgba(72, 187, 120, 0.3);
        }
        
        .program-tag.all-programs:hover {
            border-color: var(--doc-success-color);
            background: rgba(72, 187, 120, 0.05);
        }
        
        /* Lesson Status */
        .lesson-status {
            font-size: 14px;
            font-weight: 600;
            color: var(--doc-text-secondary);
            display: flex;
            align-items: center;
            gap: var(--doc-spacing-xs);
        }
        
        .lesson-box.completed .lesson-status {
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
        
        .lesson-box.completed .status-icon {
            background: var(--doc-success-color);
            border-color: var(--doc-success-color);
        }
        
        .lesson-box.completed .status-icon::after {
            content: '✓';
            color: white;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 10px;
            font-weight: bold;
        }
        
        /* Back button (same style as documentation layout) */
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
            opacity: 1;
            z-index: 100;
        }
        
        .back-button:hover {
            background: #2d3748;
            border-color: #2d3748;
            text-decoration: none !important;
            color: var(--doc-bg-primary) !important;
            opacity: 1;
        }
        
        /* Mobile responsive */
        @media (max-width: 1024px) {
            .course-grid-container {
                padding: var(--doc-spacing-lg) var(--doc-spacing-md);
            }
            
            .grid-content-card {
                padding: var(--doc-spacing-lg) var(--doc-spacing-md);
            }
            
            .back-button {
                position: static;
                margin-bottom: var(--doc-spacing-md);
                display: inline-block;
            }
        }
        
        @media (max-width: 768px) {
            .course-grid-container {
                padding: var(--doc-spacing-md) 10px;
            }
            
            .course-title {
                font-size: 24px;
                margin-bottom: var(--doc-spacing-lg);
            }
            
            .course-filter-container {
                flex-direction: column;
                gap: var(--doc-spacing-sm);
            }
            
            .course-filter-select,
            .search-input {
                min-width: 100%;
                width: 100%;
            }
            
            .lessons-grid {
                grid-template-columns: 1fr;
                gap: var(--doc-spacing-md);
            }
            
            .lesson-box {
                padding: var(--doc-spacing-md);
            }
        }
    </style>

<div class="course-grid-container">
    <!-- Main content card -->
    <div class="grid-content-card">
        <!-- Progress dots at top -->
        <div class="doc-progress-dots-new">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>
        
        <!-- Course Filter Dropdown -->
        <div class="course-filter-container">
            <input type="text" 
                   id="searchInput" 
                   class="search-input" 
                   placeholder="Search library items...">
            
            <select id="programFilter" class="course-filter-select">
                <option value="">All Programs</option>
                <?php foreach ($programs_data as $program): ?>
                    <option value="<?php echo $program['id']; ?>" <?php selected($program['id'], $selected_program); ?>>
                        <?php echo esc_html($program['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select id="topicFilter" class="course-filter-select">
                <option value="">All Topics</option>
                <?php foreach ($all_topics as $topic): ?>
                    <option value="<?php echo esc_attr($topic->slug); ?>">
                        <?php echo esc_html($topic->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <select id="contentTypeFilter" class="course-filter-select">
                <option value="">All Content Types</option>
                <?php foreach ($all_content_types as $content_type): ?>
                    <option value="<?php echo esc_attr($content_type->slug); ?>">
                        <?php echo esc_html($content_type->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Course content wrapper with loading overlay -->
        <div class="course-content-wrapper">
            <!-- Loading Overlay -->
            <div class="content-loading-overlay" id="contentLoadingOverlay">
                <div class="loading-spinner"></div>
            </div>
            
            <div id="courseContent">
                <h1 class="course-title">Bizworld Library</h1>
                
                <div class="lessons-grid">
                    <?php 
                    foreach ($library_items as $item): 
                        $locked_class = !$item['can_view'] ? 'locked' : '';
                        $data_topics = json_encode($item['topics']);
                        $data_content_types = json_encode($item['content_types']);
                        $item_link = $item['can_view'] ? $item['permalink'] : '#';
                        
                        // Get program names for this item
                        $item_programs = get_post_meta($item['id'], '_bizworld_library_programs', true);
                        $program_names = array();
                        
                        if (empty($item_programs) || !is_array($item_programs)) {
                            $program_names[] = 'All Programs';
                        } else {
                            foreach ($programs_data as $program) {
                                if (in_array($program['id'], $item_programs)) {
                                    $program_names[] = $program['name'];
                                }
                            }
                        }
                        ?>
                        
                        <a href="<?php echo esc_url($item_link); ?>" 
                           class="lesson-box <?php echo $locked_class; ?>"
                           data-topics='<?php echo esc_attr($data_topics); ?>'
                           data-content-types='<?php echo esc_attr($data_content_types); ?>'
                           data-can-view="<?php echo $item['can_view'] ? '1' : '0'; ?>"
                           data-title="<?php echo esc_attr(strtolower($item['title'])); ?>"
                           data-description="<?php echo esc_attr(strtolower($item['excerpt'])); ?>">
                            
                            <?php if ($item['thumbnail']): ?>
                                <img src="<?php echo esc_url($item['thumbnail']); ?>" 
                                     alt="<?php echo esc_attr($item['title']); ?>" 
                                     style="width: 100%; height: 200px; object-fit: cover; border-radius: 12px; margin-bottom: 16px;">
                            <?php endif; ?>
                            
                            <h3 class="lesson-title"><?php echo esc_html($item['title']); ?></h3>
                            
                            <?php if ($item['excerpt']): ?>
                                <p class="lesson-description"><?php echo esc_html($item['excerpt']); ?></p>
                            <?php endif; ?>
                            
                            <!-- Program Tags -->
                            <div class="program-tags">
                                <?php foreach ($program_names as $program_name): ?>
                                    <span class="program-tag <?php echo $program_name === 'All Programs' ? 'all-programs' : ''; ?>">
                                        <?php echo esc_html($program_name); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="lesson-status">
                                <span class="status-icon"></span>
                                <span><?php echo $item['can_view'] ? 'Available' : 'Locked'; ?></span>
                            </div>
                        </a>
                        
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const programFilter = document.getElementById('programFilter');
    const topicFilter = document.getElementById('topicFilter');
    const contentTypeFilter = document.getElementById('contentTypeFilter');
    const contentLoadingOverlay = document.getElementById('contentLoadingOverlay');
    
    // Function to filter items based on selected criteria
    function filterItems() {
        const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
        const selectedTopic = topicFilter.value;
        const selectedContentType = contentTypeFilter.value;
        const itemBoxes = document.querySelectorAll('.lesson-box');
        
        let visibleCount = 0;
        
        itemBoxes.forEach(box => {
            const topics = JSON.parse(box.getAttribute('data-topics') || '[]');
            const contentTypes = JSON.parse(box.getAttribute('data-content-types') || '[]');
            const title = box.getAttribute('data-title') || '';
            const description = box.getAttribute('data-description') || '';
            
            let showItem = true;
            
            // Filter by search term
            if (searchTerm && !title.includes(searchTerm) && !description.includes(searchTerm)) {
                showItem = false;
            }
            
            // Filter by topic
            if (selectedTopic && !topics.includes(selectedTopic)) {
                showItem = false;
            }
            
            // Filter by content type
            if (selectedContentType && !contentTypes.includes(selectedContentType)) {
                showItem = false;
            }
            
            // Show/hide item
            box.style.display = showItem ? 'block' : 'none';
            if (showItem) visibleCount++;
        });
        
        // Show "no results" message if needed
        showNoResultsMessage(visibleCount);
    }
    
    // Function to show/hide no results message
    function showNoResultsMessage(count) {
        let noResultsDiv = document.getElementById('noResultsMessage');
        
        if (count === 0) {
            if (!noResultsDiv) {
                noResultsDiv = document.createElement('div');
                noResultsDiv.id = 'noResultsMessage';
                noResultsDiv.style.cssText = 'text-align: center; padding: 60px 20px; grid-column: 1 / -1;';
                noResultsDiv.innerHTML = `
                    <div style="font-size: 48px; margin-bottom: 16px;">🔍</div>
                    <h3 style="font-size: 24px; font-weight: 600; color: #1a202c; margin-bottom: 12px;">No items found</h3>
                    <p style="font-size: 16px; color: #718096;">Try adjusting your search or filters</p>
                `;
                document.querySelector('.lessons-grid').appendChild(noResultsDiv);
            }
        } else {
            if (noResultsDiv) {
                noResultsDiv.remove();
            }
        }
    }
    
    // Add event listeners for filters
    if (searchInput) {
        searchInput.addEventListener('input', filterItems);
    }
    
    if (topicFilter) {
        topicFilter.addEventListener('change', filterItems);
    }
    
    if (contentTypeFilter) {
        contentTypeFilter.addEventListener('change', filterItems);
    }
    
    // Program filter - reload page with program parameter
    if (programFilter) {
        programFilter.addEventListener('change', function() {
            const selectedProgram = this.value;
            
            // Show loading overlay
            if (contentLoadingOverlay) {
                contentLoadingOverlay.classList.add('active');
            }
            
            // Build new URL
            const currentUrl = new URL(window.location.href);
            if (selectedProgram) {
                currentUrl.searchParams.set('program_id', selectedProgram);
            } else {
                currentUrl.searchParams.delete('program_id');
            }
            
            // Redirect to new URL
            window.location.href = currentUrl.toString();
        });
    }
});
</script>

<?php get_footer(); ?>