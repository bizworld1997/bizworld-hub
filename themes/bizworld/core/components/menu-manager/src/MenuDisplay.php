<?php

/**
 * Handles all menu display/UI logic for BuddyPanel
 */
class MenuDisplay {

    public function render_menu_html($menu_data) {
        ob_start();
        ?>
        <ul class="custom-sidebar">
            <?php if ($menu_data['ui_mode']['is_admin']): ?>
                <?php $this->render_admin_circles_ui($menu_data); ?>
                <?php $this->render_footer_elements($menu_data); ?>
            <?php else: ?>
                <?php $this->render_unified_admin_style_ui($menu_data); ?>
                <?php $this->render_footer_elements($menu_data); ?>
            <?php endif; ?>
        </ul>
        <?php
        return ob_get_clean();
    }
    
    private function render_admin_circles_ui($menu_data) {
        $collections = $menu_data['collections'];
        $is_organizational_admin = $menu_data['ui_mode']['is_organizational_admin'] ?? false;
        
        // Determine which should be checked by default (first available)
        // We will only use this as a fallback; JavaScript will handle saved preference
        $default_checked = '';
        if (!empty($collections['schools'])) {
            $default_checked = 'schools';
        } elseif (!$is_organizational_admin && !empty($collections['programs'])) {
            $default_checked = 'programs';
        } elseif (!$is_organizational_admin && !empty($collections['cohorts'])) {
            $default_checked = 'cohorts';
        }
        ?>
        <li class="admin-glass-container">
            <!-- Glass Navigation Tabs -->
            <div class="glass-nav-tabs">
                <button type="button" class="glass-nav-tab <?php echo empty($collections['schools']) ? 'disabled' : ''; ?>" 
                        data-type="schools" data-dropdown="schools-dropdown" 
                        <?php echo empty($collections['schools']) ? 'disabled' : ''; ?>>
                    <span class="tab-label"><?php _e('Schools', 'bzw-theme'); ?></span>
                </button>
                <?php if (!$is_organizational_admin): ?>
                    <button type="button" class="glass-nav-tab <?php echo empty($collections['programs']) ? 'disabled' : ''; ?>" 
                            data-type="programs" data-dropdown="programs-dropdown"
                            <?php echo empty($collections['programs']) ? 'disabled' : ''; ?>>
                        <span class="tab-label"><?php _e('Programs', 'bzw-theme'); ?></span>
                    </button>
                    <button type="button" class="glass-nav-tab <?php echo empty($collections['cohorts']) ? 'disabled' : ''; ?>" 
                            data-type="cohorts" data-dropdown="cohorts-dropdown"
                            <?php echo empty($collections['cohorts']) ? 'disabled' : ''; ?>>
                        <span class="tab-label"><?php _e('Cohorts', 'bzw-theme'); ?></span>
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- Glass Dropdown Container -->
            <div class="glass-dropdown-container">
                <?php $this->render_glass_dropdown_select('schools', $collections['schools'] ?? [], $menu_data['components'], $default_checked === 'schools'); ?>
                <?php if (!$is_organizational_admin): ?>
                    <?php $this->render_glass_dropdown_select('programs', $collections['programs'] ?? [], $menu_data['components'], $default_checked === 'programs'); ?>
                    <?php $this->render_glass_dropdown_select('cohorts', $collections['cohorts'] ?? [], $menu_data['components'], $default_checked === 'cohorts'); ?>
                <?php endif; ?>
            </div>
            
            <!-- Pass default selection to JavaScript -->
            <script type="application/json" id="glass-default-selection">
                {"default": "<?php echo esc_js($default_checked); ?>"}
            </script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Add debug logging
                function debugLog(message, data) {
                    console.log("%c BuddyPanel Debug:", "background: #f0f0f0; color: #333; padding: 3px 5px; border-radius: 3px; font-weight: bold;", message, data || '');
                }
                
                // Check if we should hide the schools dropdown based on localStorage
setTimeout(() => {
                    var storedTab = localStorage.getItem('adminMenuTab');
                if (storedTab && storedTab !== 'schools') {
                    debugLog("Hiding schools dropdown because active tab is:", storedTab);
                    var schoolsDropdown = document.getElementById('schools-dropdown');
                    if (schoolsDropdown) {
                        schoolsDropdown.style.display = 'none';
                        var schoolsTab = document.querySelector('.glass-nav-tab[data-type="schools"]');
                        if (schoolsTab) {
                            schoolsTab.classList.remove('active');
                        }
                    }
                }
}, 350);
                
                // Immediately clear all active tabs and dropdowns to prevent flashing
                document.querySelectorAll('.glass-nav-tab').forEach(function(btn) {
                    btn.classList.remove('active');
                    debugLog("Removed active class from tab", btn.getAttribute('data-type'));
                });
                document.querySelectorAll('.glass-dropdown').forEach(function(drop) {
                    drop.style.display = 'none';
                    drop.classList.remove('active');
                });
                
                // Get saved tab or use default
                var lastTab = localStorage.getItem('adminMenuTab');
                debugLog("Last tab from localStorage:", lastTab);
                var defaultTab = document.getElementById('glass-default-selection');
                var defaultSelection = defaultTab ? JSON.parse(defaultTab.textContent).default : '';
                debugLog("Default selection from JSON:", defaultSelection);
                
                // Try to use lastTab from localStorage first
                var targetTab = lastTab;
                var tabBtn = null;
                
                if (targetTab) {
                    tabBtn = document.querySelector('.glass-nav-tab[data-type="' + targetTab + '"]');
                    debugLog("Found tab button for lastTab:", tabBtn ? true : false);
                    
                    // If tab exists but is disabled, fall back to default
                    if (tabBtn && tabBtn.classList.contains('disabled')) {
                        debugLog("Tab is disabled, falling back", targetTab);
                        tabBtn = null;
                    }
                }
                
                // If no valid lastTab, fall back to default
                if (!tabBtn) {
                    debugLog("No valid last tab, falling back to default", defaultSelection);
                    targetTab = defaultSelection;
                    tabBtn = document.querySelector('.glass-nav-tab[data-type="' + targetTab + '"]');
                    debugLog("Found tab for default selection:", tabBtn ? true : false);
                    
                    // If default is disabled, find first enabled tab
                    if (!tabBtn || tabBtn.classList.contains('disabled')) {
                        debugLog("Default tab is invalid or disabled, trying to find first enabled tab");
                        var enabledTabs = Array.from(document.querySelectorAll('.glass-nav-tab:not(.disabled)'));
                        debugLog("Found enabled tabs:", enabledTabs.length);
                        if (enabledTabs.length > 0) {
                            tabBtn = enabledTabs[0];
                            targetTab = tabBtn.getAttribute('data-type');
                            debugLog("Selected first enabled tab:", targetTab);
                        }
                    }
                }
                
                // Now we have a valid tab or null if none available
                if (tabBtn) {
                    // Check if the button has any classes
                    debugLog("Selected tab button classes:", tabBtn.className);
                    
                    // Save this tab in localStorage
                    localStorage.setItem('adminMenuTab', targetTab);
                    debugLog("Saved target tab to localStorage:", targetTab);
                    
                    // Add a timeout to ensure the active class is applied after any other scripts run
                    setTimeout(function() {
                        // Activate the tab - IMPORTANT
                        tabBtn.classList.add('active');
                        debugLog("Added active class to tab with timeout:", targetTab);
                        
                        // Show the corresponding dropdown
                        var drop = document.getElementById(targetTab + '-dropdown');
                        if (drop) {
                            drop.style.display = 'block';
                            drop.classList.add('active');
                            
                            // Also restore the dropdown selection if available
                            var dropdownSelect = document.getElementById(targetTab + '_select');
                            if (dropdownSelect) {
                                var lastDropdownSelection = localStorage.getItem('adminMenuDropdown_' + targetTab);
                                if (lastDropdownSelection) {
                                    dropdownSelect.value = lastDropdownSelection;
                                    
                                    // Load and display components for the selected item
                                    loadComponentsForSelection(targetTab, lastDropdownSelection);
                                } else {
                                    // No saved selection, try to select the first option
                                    if (dropdownSelect.options.length > 0) {
                                        dropdownSelect.selectedIndex = 0;
                                        var firstOptionValue = dropdownSelect.options[0].value;
                                        if (firstOptionValue) {
                                            loadComponentsForSelection(targetTab, firstOptionValue);
                                        }
                                    }
                                }
                            }
                        }
                    }, 1000);  // 1 second delay to ensure other scripts have run
                }
                
                // Function to load components for a selected tab and item
                function loadComponentsForSelection(tabType, itemId) {
                    debugLog("Loading components for", tabType + " - " + itemId);
                    var componentsContainer = document.getElementById('selected-components');
                    if (!componentsContainer) return;
                    
                    // Find the components data for this tab
                    var dataElement = document.querySelector('.dropdown-components-data[data-type="' + tabType + '"]');
                    if (!dataElement) return;
                    
                    try {
                        var componentsData = JSON.parse(dataElement.textContent);
                        if (componentsData && componentsData[itemId]) {
                            var components = componentsData[itemId];
                            var html = '<div class="components-list admin-components-list">';
                            
                            // Check if it's an array of components or needs to be flattened
                            if (Array.isArray(components)) {
                                components.forEach(function(component) {
                                    html += '<a href="' + component.url + '" class="component-link admin-component-link">' + component.label + '</a>';
                                });
                            } else {
                                // It might be grouped components, flatten them
                                Object.keys(components).forEach(function(key) {
                                    var group = components[key];
                                    if (Array.isArray(group)) {
                                        group.forEach(function(component) {
                                            html += '<a href="' + component.url + '" class="component-link admin-component-link">' + component.label + '</a>';
                                        });
                                    }
                                });
                            }
                            
                            html += '</div>';
                            componentsContainer.innerHTML = html;
                            componentsContainer.style.display = 'block';
                        } else {
                            componentsContainer.innerHTML = '<p>No components available for this selection.</p>';
                        }
                    } catch (e) {
                        console.error("Error parsing components data:", e);
                        componentsContainer.innerHTML = '<p>Error loading components.</p>';
                    }
                }
                
                // Tab click handler
                document.querySelectorAll('.glass-nav-tab').forEach(function(btn) {
setTimeout(() => {
                        btn.addEventListener('click', function() {
                        if (btn.classList.contains('disabled')) return;
                        var type = btn.getAttribute('data-type');
                        localStorage.setItem('adminMenuTab', type);
                        document.querySelectorAll('.glass-nav-tab').forEach(function(b) { b.classList.remove('active'); });
                        btn.classList.add('active');
                        document.querySelectorAll('.glass-dropdown').forEach(function(drop) {
                            drop.style.display = 'none';
                            drop.classList.remove('active');
                        });
                        var drop = document.getElementById(type + '-dropdown');
                        if (drop) {
                            drop.style.display = 'block';
                            drop.classList.add('active');
                            
                            // Also load components for this tab
                            var dropdownSelect = document.getElementById(type + '_select');
                            if (dropdownSelect && dropdownSelect.value) {
                                loadComponentsForSelection(type, dropdownSelect.value);
                            } else if (dropdownSelect && dropdownSelect.options.length > 0) {
                                // Select the first option if nothing is selected
                                dropdownSelect.selectedIndex = 0;
                                if (dropdownSelect.value) {
                                    loadComponentsForSelection(type, dropdownSelect.value);
                                }
                            }
                        }
                    });
}, 2500);
                });
            });
            </script>
        </li>
        
        <!-- User Profile Section (separate from glass container) -->
        <?php $this->render_user_profile($menu_data); ?>
        
        <!-- Components Container (separate and positioned at bottom) -->
        <li class="admin-components-container" style="display: block;">
            <div id="selected-components" class="components-display">
                <!-- Components will be loaded here via JavaScript -->
            </div>
        </li>
        <?php
    }
    
    private function render_glass_dropdown_select($type, $groups, $components, $is_active = false) {
        if (empty($groups)) return;
        ?>
        <div id="<?php echo esc_attr($type); ?>-dropdown" class="glass-dropdown" style="display: none;">
            <div class="glass-dropdown-inner">
                <select name="<?php echo esc_attr($type); ?>_select" id="<?php echo esc_attr($type); ?>_select" class="glass-select">
                    <option value=""><?php printf(__('Select %s', 'bzw-theme'), rtrim(ucfirst($type), 's')); ?></option>
                    <?php foreach ($groups as $group): ?>
                        <option value="<?php echo esc_attr($group['id']); ?>" 
                                data-name="<?php echo esc_attr($group['name']); ?>"
                                data-url="<?php echo esc_attr($group['url']); ?>"
                                data-type="<?php echo esc_attr($type); ?>">
                            <?php echo esc_html($group['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="glass-dropdown-arrow"></div>
            </div>
            
            <!-- Hidden data for JavaScript -->
            <script type="application/json" class="dropdown-components-data" data-type="<?php echo esc_attr($type); ?>">
                <?php echo json_encode($components); ?>
            </script>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var select = document.getElementById('<?php echo esc_attr($type); ?>_select');
                var type = '<?php echo esc_attr($type); ?>';
                // Restore last selected dropdown for this tab
                var lastTab = localStorage.getItem('adminMenuTab');
                if (lastTab === type) {
                    var lastDropdown = localStorage.getItem('adminMenuDropdown_' + type);
                    if (lastDropdown && select) {
                        select.value = lastDropdown;
                    }
                }
                // Save on change
                if (select) {
                    select.addEventListener('change', function() {
                        var selectedValue = select.value;
                        localStorage.setItem('adminMenuDropdown_' + type, selectedValue);
                        
                        // Load components for the selected value
                        if (selectedValue) {
                            loadComponentsForSelection(type, selectedValue);
                        } else {
                            // Clear components if nothing selected
                            var componentsContainer = document.getElementById('selected-components');
                            if (componentsContainer) {
                                componentsContainer.innerHTML = '<p>Please select an item to view components.</p>';
                            }
                        }
                    });
                }
            });
            </script>
        </div>
        <?php
    }

    private function render_single_group_ui($menu_data) {
        $group = $menu_data['ui_mode']['primary_group'];
        $components = $menu_data['components'][$group['id']] ?? [];
        $access_level = $menu_data['user_access'];
        ?>
        <li class="single-group-container">
            <?php if ($access_level === 'cohort_student'): ?>
                <!-- Special handling for cohort students -->
                <?php 
                // Get business name from components
                $business_name = 'My Business'; // Default fallback
                if (isset($components['_business_name'])) {
                    $business_name = $components['_business_name'];
                } else if (is_array($components)) {
                    // Try to find business name from component keys
                    foreach ($components as $key => $value) {
                        if (is_string($key) && $key !== 'My Cohort' && !str_starts_with($key, '_')) {
                            $business_name = $key;
                            break;
                        }
                    }
                }
                ?>
                <div class="cohort-student-header">
                    <h2 class="cohort-title" data-original-title="<?php echo esc_attr($group['name']); ?>"><?php echo esc_html($group['name']); ?></h2>
                    <div class="student-navigation">
                        <div class="nav-item business-nav" data-business-name="<?php echo esc_attr($business_name); ?>">
                            <span class="nav-label">My Business</span>
                        </div>
                        <div class="nav-item cohort-nav active">
                            <span class="nav-label"><?php _e('My Cohort', 'bzw-theme'); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- User Profile for cohort students positioned after navigation -->
                <?php $this->render_user_profile($menu_data); ?>
                
                <!-- Store components data for JavaScript -->
                <script type="application/json" id="cohort-student-components-data">
                    <?php echo json_encode($components); ?>
                </script>
                
            <?php else: ?>
                <!-- For all other non-admin roles -->
                <h2 class="single-group-title"><?php echo esc_html($group['name']); ?></h2>
                
                <!-- User Profile positioned between title and components for non-admin, non-cohort-student roles -->
                <?php $this->render_user_profile($menu_data); ?>
                
            <?php endif; ?>
            
            <div class="single-group-components">
                <?php 
                if ($access_level === 'cohort_student' && is_array($components) && isset($components["My Cohort"])) {
                    // For cohort students, start by showing "My Cohort" components
                    $this->render_components($components["My Cohort"]);
                } else {
                    // Regular component rendering
                    $this->render_components($components);
                }
                ?>
            </div>
        </li>
        <?php
    }
    
    private function render_multi_group_ui($menu_data) {
        $collections = $menu_data['collections'];
        ?>
        <li class="multi-group-container">
            <div class="dropdown-section">
                <select class="collection-select" data-component-target="collection-components">
                    <option value=""><?php _e('Select Collection', 'bzw-theme'); ?></option>
                    <?php foreach ($collections as $type => $groups): ?>
                        <?php if (!empty($groups)): ?>
                            <optgroup label="<?php echo esc_attr(ucfirst($type)); ?>">
                                <?php foreach ($groups as $group): ?>
                                    <option value="<?php echo esc_attr($group['id']); ?>" data-type="<?php echo esc_attr($type); ?>">
                                        <?php echo esc_html($group['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div id="collection-components" class="components-container" style="display:none;">
                <!-- Components loaded via JavaScript -->
            </div>
        </li>
        
        <!-- Hidden data for JavaScript -->
        <script type="application/json" id="menu-components-data">
            <?php echo json_encode($menu_data['components']); ?>
        </script>
        <?php
    }
    
    private function render_components($components) {
        if (empty($components)) return;
        
        if (is_array($components) && isset($components[0]['label'])) {
            // Simple list
            echo '<div class="components-list">';
            foreach ($components as $component) {
                printf(
                    '<a href="%s" class="component-link">%s</a>',
                    esc_url($component['url']),
                    esc_html($component['label'])
                );
            }
            echo '</div>';
        } else {
            // Grouped components
            echo '<div class="components-grouped">';
            foreach ($components as $group_name => $group_components) {
                echo '<div class="category-section">';
                printf('<h3 class="category-header">%s</h3>', esc_html($group_name));
                echo '<div class="category-content">';
                foreach ($group_components as $component) {
                    printf(
                        '<a href="%s" class="component-link">%s</a>',
                        esc_url($component['url']),
                        esc_html($component['label'])
                    );
                }
                echo '</div></div>';
            }
            echo '</div>';
        }
    }
    
    private function render_user_profile($menu_data) {
        $current_user = wp_get_current_user();
        $avatar_url = get_avatar_url($current_user->ID, ['size' => 100]);
        $access_level = $menu_data['user_access'];
        ?>
        <li class="user-profile-section">
            <div class="user-avatar">
                <img src="<?php echo esc_url($avatar_url); ?>" 
                     alt="<?php echo esc_attr($current_user->display_name); ?>"
                     class="avatar-image">
                <span class="online-indicator"></span>
            </div>
            <div class="user-info">
                <span class="greeting"><?php _e('hello,', 'bzw-theme'); ?></span>
                <span class="user-first-name"><?php echo esc_html($current_user->first_name); ?></span>
                <span class="user-last-name"><?php echo esc_html(strtoupper($current_user->last_name)); ?></span>
                <span class="wave-emoji">👋</span>
            </div>
        </li>
        <?php
    }
    
    private function render_footer_elements($menu_data) {
        $access_level = $menu_data['user_access'];
        ?>
        <li class="menu-footer">
            <div class="status-indicators">
                <span class="status-dot red"></span>
                <span class="status-dot yellow"></span>
                <span class="status-dot blue"></span>
            </div>
            
            <?php if ($access_level !== 'mentor' && $access_level !== 'cohort_student'): ?>
                <div class="logout-section">
                    <a href="<?php echo wp_logout_url(); ?>" class="logout-link" style="display: inline-block; padding: 8px 12px; background-color: #f44336; color: white; border-radius: 4px; text-decoration: none; font-weight: 500; transition: background-color 0.3s ease;">
                        <span style="margin-right: 5px;">⏻</span><?php _e('Logout', 'bzw-theme'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </li>
        <?php
    }
    
    private function render_unified_admin_style_ui($menu_data) {
        $collections = $menu_data['collections'];
        $access_level = $menu_data['user_access'];
        ?>
        <li class="admin-glass-container unified-admin-style">
            <?php if ($access_level === 'cohort_student'): ?>
                <?php $this->render_cohort_student_glass_ui($menu_data); ?>
            <?php elseif ($access_level === 'organizational_admin'): ?>
                <?php $this->render_organizational_admin_glass_ui($menu_data); ?>
            <?php elseif ($access_level === 'single_classroom_educator' || $access_level === 'special_educator'): ?>
                <?php $this->render_single_classroom_educator_glass_ui($menu_data); ?>
            <?php else: ?>
                <?php $this->render_standard_role_glass_ui($menu_data); ?>
            <?php endif; ?>
        </li>
        <!-- User Profile Section (same style as admin) -->
        <?php $this->render_user_profile($menu_data); ?>
        <!-- Components Container (positioned like admin components) -->
        <li class="admin-components-container role-components-container">
            <div id="role-selected-components" class="components-display admin-components-display">
                <?php $this->render_role_specific_components($menu_data); ?>
            </div>
        </li>
        <?php
    }
    
    private function render_cohort_student_glass_ui($menu_data) {
        $collections = $menu_data['collections'];
        $cohorts = $collections['cohorts'] ?? [];
        $primary_group = $menu_data['ui_mode']['primary_group'];
        
        if (!empty($cohorts)) {
            $cohort = $cohorts[0]; // Get first cohort
            $components = $menu_data['components'][$cohort['id']] ?? [];
            
            // Get business name and URL from components
            $business_name = 'My Business';
            $business_url = '#';
            $business_id = null;
            
            if (isset($components['_business_name'])) {
                $business_name = $components['_business_name'];
            }
            if (isset($components['_business_id'])) {
                $business_id = $components['_business_id'];
            }
            
            // Find the business URL from components
            if (is_array($components)) {
                foreach ($components as $key => $value) {
                    if (is_string($key) && $key !== 'My Cohort' && !str_starts_with($key, '_')) {
                        $business_name = $key;
                        // Get the first URL from business components array
                        if (is_array($value) && !empty($value) && isset($value[0]['url'])) {
                            // Extract base URL from first component (remove the specific page path)
                            $first_url = $value[0]['url'];
                            // Get the business group base URL by removing the last segment
                            $business_url = preg_replace('#/[^/]+/$#', '/', $first_url);
                        }
                        break;
                    }
                }
            }
            
            // Get cohort URL
            $cohort_url = $cohort['url'] ?? '#';
            ?>
            <!-- Glass Header with Cohort Title -->
            <div class="glass-header-section cohort-student-header">
                <h2 class="glass-title cohort-title"><?php echo esc_html($cohort['name']); ?></h2>
                <div class="cohort-student-navigation glass-nav-style">
                    <button type="button" class="glass-nav-option business-option" data-target="business" onclick="window.location.href='<?php echo esc_js($business_url); ?>'">
                        <span class="nav-label">My Business</span>
                    </button>
                    <button type="button" class="glass-nav-option cohort-option active" data-target="cohort" onclick="window.location.href='<?php echo esc_js($cohort_url); ?>'">
                        <span class="nav-label"><?php _e('My Cohort', 'bzw-theme'); ?></span>
                    </button>
                </div>
            </div>
            
            <!-- Store components data for JavaScript -->
            <script type="application/json" id="cohort-student-components-data">
                <?php echo json_encode($components); ?>
            </script>
            
            <script type="text/javascript">
                document.addEventListener('DOMContentLoaded', function() {
                    const businessBtn = document.querySelector('.business-option');
                    const cohortBtn = document.querySelector('.cohort-option');
                    const componentsDisplay = document.getElementById('role-selected-components');
                    const componentsData = <?php echo json_encode($components); ?>;
                    
                    function showComponents(type) {
                        let html = '';
                        let targetComponents = [];
                        
                        if (type === 'business' && componentsData[Object.keys(componentsData)[0]]) {
                            // Show business components (first group)
                            const firstKey = Object.keys(componentsData)[0];
                            if (firstKey !== 'My Cohort' && !firstKey.startsWith('_')) {
                                targetComponents = componentsData[firstKey] || [];
                            }
                        } else if (type === 'cohort' && componentsData['My Cohort']) {
                            targetComponents = componentsData['My Cohort'];
                        }
                        
                        if (targetComponents.length > 0) {
                            html = '<div class="components-list admin-components-list">';
                            targetComponents.forEach(function(component) {
                                html += '<a href="' + component.url + '" class="component-link admin-component-link">' + component.label + '</a>';
                            });
                            html += '</div>';
                        }
                        
                        componentsDisplay.innerHTML = html;
                    }
                    
                    if (false) {
                        businessBtn.addEventListener('click', function() {
                            cohortBtn.classList.remove('active');
                            this.classList.add('active');
                            showComponents('business');
                        });
                        
                        cohortBtn.addEventListener('click', function() {
                            businessBtn.classList.remove('active');
                            this.classList.add('active');
                            showComponents('cohort');
                        });
                        
                        // Initialize with cohort view
                        showComponents('cohort');
                    }
                });
            </script>
            <?php
        }
    }
    
    private function render_organizational_admin_glass_ui($menu_data) {
        $collections = $menu_data['collections'];
        $schools = $collections['schools'] ?? [];
        ?>
        <!-- Glass Header Section -->
        <div class="glass-header-section organizational-admin-header">
            <?php if (count($schools) > 1): ?>
                <h2 class="glass-title"><?php _e('My Schools', 'bzw-theme'); ?></h2>
                <div class="glass-dropdown-section">
                    <select class="glass-select admin-select" id="org-admin-schools-select">
                        <option value=""><?php _e('Select School', 'bzw-theme'); ?></option>
                        <?php foreach ($schools as $school): ?>
                            <option value="<?php echo esc_attr($school['id']); ?>">
                                <?php echo esc_html($school['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="glass-dropdown-arrow"></div>
                </div>
                
                <script type="text/javascript">
                    document.addEventListener('DOMContentLoaded', function() {
                        const schoolSelect = document.getElementById('org-admin-schools-select');
                        const componentsDisplay = document.getElementById('role-selected-components');
                        const componentsData = <?php echo json_encode($menu_data['components']); ?>;
                        
                        if (schoolSelect && componentsDisplay) {
                            schoolSelect.addEventListener('change', function() {
                                const selectedSchool = this.value;
                                let html = '';
                                
                                if (selectedSchool && componentsData[selectedSchool]) {
                                    const components = componentsData[selectedSchool];
                                    html = '<div class="components-list admin-components-list">';
                                    components.forEach(function(component) {
                                        html += '<a href="' + component.url + '" class="component-link admin-component-link">' + component.label + '</a>';
                                    });
                                    html += '</div>';
                                }
                                
                                componentsDisplay.innerHTML = html;
                            });
                        }
                    });
                </script>
            <?php elseif (count($schools) === 1): ?>
                <h2 class="glass-title single-school"><?php echo esc_html($schools[0]['name']); ?></h2>
            <?php else: ?>
                <h2 class="glass-title no-schools"><?php _e('No Schools Available', 'bzw-theme'); ?></h2>
            <?php endif; ?>
        </div>
        <?php
    }
    
private function render_single_classroom_educator_glass_ui($menu_data) {
    require_once dirname(__FILE__) . '/MenuData.php';
    $menuData = new MenuData();
    global $wpdb;
    $user_classrooms = $menuData->get_user_collections()['classrooms'];
    $classrooms_by_program = array();
    foreach ($user_classrooms as $classroom) {
        $group_obj = function_exists('groups_get_group') ? groups_get_group($classroom['id']) : null;
        if ($group_obj && !empty($group_obj->parent_id)) {
            $parent_program = function_exists('groups_get_group') ? groups_get_group($group_obj->parent_id) : null;
            $program_slug = ($parent_program && !empty($parent_program->slug)) ? $parent_program->slug : $group_obj->parent_id;
            $classrooms_by_program[$program_slug][] = [
                'id' => $classroom['id'],
                'name' => $classroom['name'],
                'url' => $classroom['url']
            ];
        }
    }
    
    // Get programs list
    if (current_user_can('manage_options')) {
$programs = $wpdb->get_results( $wpdb->prepare("
    SELECT g.id, g.name, g.slug
    FROM {$wpdb->prefix}bp_groups g
    INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm
        ON g.id = gm.group_id
    WHERE gm.meta_key = %s AND gm.meta_value = %s
    ORDER BY g.name ASC
", 'collection_type', 'program') );

    } else {
        $programs = $wpdb->get_results("SELECT g.id, g.name, g.slug FROM {$wpdb->prefix}bp_groups g 
            INNER JOIN {$wpdb->prefix}bp_groups_groupmeta gm ON g.id = gm.group_id 
            WHERE gm.meta_key = 'collection_type' AND gm.meta_value = 'program'");
    }
    
    // Detect current program from URL
    $current_url_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $current_program_slug = null;
    if (preg_match('#/collections/([^/]+)/?#', $current_url_path, $matches)) {
        $current_program_slug = $matches[1];
    }
    ?>
    <div class="glass-header-section single-classroom-educator-header">
        <label for="" class="" style="color: white; margin: 20px 0px;">Select Your Program</label>
        <div class="custom-dropdown-wrapper">
            <button class="educator-programs-dropdown-toggle" style="width: 100%" type="button">
                <?php _e('Select Program', 'bzw-theme'); ?>
                <span class="custom-dropdown-arrow">▼</span>
            </button>
            <ul class="custom-dropdown-list" style="display: none;">
                <?php foreach ($programs as $program): ?>
                    <?php $classroom_count = isset($classrooms_by_program[$program->slug]) ? count($classrooms_by_program[$program->slug]) : 0; ?>
                    <li class="custom-dropdown-item" 
                        data-id="<?php echo esc_attr($program->id); ?>" 
                        data-classroom-count="<?php echo $classroom_count; ?>" 
                        data-slug="<?php echo esc_attr($program->slug); ?>">
                        <span class="program-name"><?php echo esc_html($program->name); ?></span>
                        <span class="classroom-count-badge <?php echo $classroom_count ? 'has-classrooms' : 'no-classrooms'; ?>">
                            <?php echo $classroom_count; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div id="classroom-title-section" style="margin-top:10px; font-weight:600; font-size:18px; display:none;">
            <div class="classroom-title-content">
                <span id="classroom-title-text" style="display: none !important"></span>
                <button id="add-classroom-btn" class="add-classroom-button" style="display:none;" title="Add New Classroom">
                    <span class="plus-icon">+</span>
                </button>
            </div>
        </div>
        <div id="classroom-select-section" style="margin-top:20px; display:none;"></div>
        <div id="no-classrooms-message" style="margin-top:20px; color:#f5222d; display:none;"></div>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
        const classroomsByProgram = <?php echo json_encode($classrooms_by_program); ?>;
        const classroomComponents = <?php echo json_encode($menuData->get_user_components()); ?>;
        const currentProgramSlugFromURL = <?php echo json_encode($current_program_slug); ?>;
        
        let currentProgramData = {
            id: null,
            name: null,
            slug: null,
            classroomCount: 0
        };
        
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.querySelector('.educator-programs-dropdown-toggle');
            const list = document.querySelector('.custom-dropdown-list');
            const classroomSelectSection = document.getElementById('classroom-select-section');
            const componentsDisplay = document.getElementById('role-selected-components');
            const noClassroomsMessage = document.getElementById('no-classrooms-message');
            const classroomTitleSection = document.getElementById('classroom-title-section');
            const addClassroomBtn = document.getElementById('add-classroom-btn');
            const classroomTitleText = document.getElementById('classroom-title-text');
            let loadingTimeout;
            
            // Find the program to auto-select
            let programToSelect = null;
            
            // If we're on a program page, select that program from dropdown
            if (currentProgramSlugFromURL) {
                document.querySelectorAll('.custom-dropdown-item').forEach(function(item) {
                    if (item.getAttribute('data-slug') === currentProgramSlugFromURL) {
                        programToSelect = item;
                    }
                });
            }
            
            // If no program from URL, find first item with classrooms
            if (!programToSelect) {
                document.querySelectorAll('.custom-dropdown-item').forEach(function(item) {
                    const count = parseInt(item.getAttribute('data-classroom-count'));
                    if (!programToSelect && count > 0) {
                        programToSelect = item;
                    }
                });
            }
            
            // Auto-select the determined program
            if (programToSelect) {
                setTimeout(function() {
                    selectProgram(programToSelect, false); // false = don't navigate
                }, 100);
            }
            
            // Toggle dropdown
            toggle.addEventListener('click', function() {
                list.style.display = (list.style.display === 'none' || list.style.display === '') ? 'block' : 'none';
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!toggle.contains(e.target) && !list.contains(e.target)) {
                    list.style.display = 'none';
                }
            });
            
            // Add classroom button handler
            addClassroomBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                showAddClassroomDialog();
            });
            
            // Dropdown item click handler
            document.querySelectorAll('.custom-dropdown-item').forEach(function(item) {
                item.addEventListener('click', function() {
                    const clickedSlug = this.getAttribute('data-slug');
                    const classroomCount = parseInt(this.getAttribute('data-classroom-count'));
                    
                    // Check if user has classrooms in this program
                    const hasClassrooms = classroomCount > 0;
                    
                    // Only navigate if:
                    // 1. Clicking a different program than current URL
                    // 2. User has at least one classroom in the program
                    const shouldNavigate = (clickedSlug !== currentProgramSlugFromURL) && hasClassrooms;
                    
                    selectProgram(this, shouldNavigate);
                    list.style.display = 'none';
                });
            });
            
            // Main function to select and display a program
            function selectProgram(itemElement, shouldNavigate) {
                const programId = itemElement.getAttribute('data-id');
                const programName = itemElement.querySelector('.program-name').textContent;
                const programSlug = itemElement.getAttribute('data-slug');
                const classroomCount = parseInt(itemElement.getAttribute('data-classroom-count'));
                
                console.log('Selecting program:', programName, 'shouldNavigate:', shouldNavigate);
                
                // Update current program data
                currentProgramData = {
                    id: programId,
                    name: programName,
                    slug: programSlug,
                    classroomCount: classroomCount
                };
                
                // Update dropdown display
                toggle.innerHTML = programName + ' <span class="custom-dropdown-arrow">▼</span>';
                
                // Navigate to program page if needed
                if (shouldNavigate) {
                    const programUrl = '<?php echo home_url(); ?>/collections/' + programSlug + '/';
                    console.log('Navigating to:', programUrl);
                    window.location.href = programUrl;
                    return; // Exit, page will reload
                }
                
                // Otherwise, update the display without navigation
                updateProgramDisplay(programSlug, classroomCount);
            }
            
            function updateProgramDisplay(programSlug, classroomCount) {
                // Clear previous content
                classroomSelectSection.innerHTML = '';
                componentsDisplay.innerHTML = '';
                noClassroomsMessage.style.display = 'none';
                classroomTitleSection.style.display = 'none';
                classroomTitleText.innerHTML = '';
                addClassroomBtn.style.display = 'none';
                
                // Show loading spinner
                componentsDisplay.innerHTML = '<div style="text-align:center;padding:30px 0;"><span class="spinner" style="display:inline-block;"></span></div>';
                
                loadingTimeout = setTimeout(function() {
                    componentsDisplay.innerHTML = '';
                    
                    if (classroomCount === 0) {
                        showPurchaseDialog();
                        noClassroomsMessage.style.display = 'block';
                    } else {
                        const classrooms = classroomsByProgram[programSlug];
                        
                        if (classrooms && classrooms.length > 0) {
                            classroomTitleSection.style.display = 'block';
                            classroomTitleText.innerHTML = classrooms[0].name;
                            addClassroomBtn.style.display = 'inline-block';
                            renderProgramComponents(programSlug);
                        }
                    }
                }, 500);
            }
            
            function renderProgramComponents(programSlug) {
                const classrooms = classroomsByProgram[programSlug] || [];
                let html = '';
                
                if (classrooms.length > 0) {
                    // Get only the first classroom's components
                    const firstClassroom = classrooms[0];
                    const components = classroomComponents[firstClassroom.id] || [];
                    
                    html += '<div class="components-list admin-components-list">';
                    
                    // Render components directly without classroom headers
                    components.forEach(function(component) {
                        html += '<a href="' + component.url + '" class="component-link admin-component-link">' + component.label + '</a>';
                    });
                    
                    html += '</div>';
                } else {
                    html += '<div class="no-components-message">No components available for this program.</div>';
                }
                
                componentsDisplay.innerHTML = html;
            }
            
            function showPurchaseDialog() {
                Swal.fire({
                    icon: 'info',
                    title: 'No Classrooms Available',
                    html: `
                        <div style="text-align: center; margin-bottom: 20px;">
                            <p>You don't have any classrooms for <strong>${currentProgramData.name}</strong> program yet.</p>
                            <p>Would you like to purchase access to this program?</p>
                        </div>
                    `,
                    confirmButtonText: 'Purchase',
                    confirmButtonColor: '#3085d6',
                    showCancelButton: true,
                    cancelButtonText: 'Cancel',
                    cancelButtonColor: '#aaa',
                    customClass: {
                        popup: 'swal-purchase-dialog'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.location.href = '<?php echo home_url(); ?>/checkout-wizard-2/?program=' + encodeURIComponent(currentProgramData.slug);
                    }
                });
            }
            
            function showAddClassroomDialog() {
                Swal.fire({
                    icon: 'info',
                    title: 'Add New Classroom',
                    html: `
                        <div style="text-align: center; margin-bottom: 20px;">
                            <p>Add a new classroom with <strong>${currentProgramData.name}</strong> program.</p>
                            <p>Would you like to purchase access to add more classrooms?</p>
                        </div>
                    `,
                    confirmButtonText: 'Purchase',
                    confirmButtonColor: '#3085d6',
                    showCancelButton: true,
                    cancelButtonText: 'Cancel',
                    cancelButtonColor: '#aaa',
                    customClass: {
                        popup: 'swal-add-classroom-dialog'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.location.href = '<?php echo home_url(); ?>/checkout-wizard/?program=' + encodeURIComponent(currentProgramData.slug);
                    }
                });
            }
        });
        </script>
        <style>
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            .spinner { border: 4px solid #eee; border-top: 4px solid #52c41a; border-radius: 50%; width: 32px; height: 32px; animation: spin 0.8s linear infinite; }
            .custom-dropdown-wrapper { position: relative; display: inline-block; width: 100%; }
            .educator-programs-dropdown-toggle {
                width: 100%;
                padding: 10px 16px;
                font-size: 16px;
                cursor: pointer;
                text-align: left;
                position: relative;
            }
            .custom-dropdown-arrow {
                float: right;
                font-size: 14px;
                margin-left: 8px;
            }
            div#classroom-title-section {
                color: white;
                text-align: center;
                padding-block: 6px;
                border-bottom: 2px solid white;
            }
            .classroom-title-content {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
            }
            .classroom-header {
                background-color: rgba(255, 255, 255, 0.1);
                color: white;
                padding: 8px 15px;
                margin: 10px 0 5px;
                font-weight: 600;
                border-radius: 4px;
                border-left: 3px solid #52c41a;
            }
            .add-classroom-button {
                background: rgba(255, 255, 255, 0.2);
                border: 2px solid white;
                border-radius: 50%;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.3s ease;
                color: white;
                font-size: 16px;
                font-weight: bold;
                padding: 0;
            }
            .add-classroom-button:hover {
                background: rgba(255, 255, 255, 0.3);
                transform: scale(1.1);
            }
            .plus-icon {
                line-height: 1;
            }
            .custom-dropdown-list {
                position: absolute;
                left: 0;
                right: 0;
                background: #fff;
                border: 1px solid #ccc;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                margin-top: 2px;
                z-index: 100;
                max-height: 220px;
                overflow-y: auto;
                list-style: none;
                padding: 0;
            }
            .custom-dropdown-item {
                padding: 10px 16px;
                cursor: pointer;
                transition: background 0.2s;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .custom-dropdown-item:hover {
                background: #e6f7ff;
            }
            .classroom-count-badge {
                background: #eee;
                color: #333;
                padding: 2px 10px;
                font-size: 13px;
                margin-left: 10px;
                min-width: 28px;
                text-align: center;
                font-weight: 600;
            }
            .classroom-count-badge.has-classrooms {
                background: #52c41a;
                color: #fff;
            }
            .classroom-count-badge.no-classrooms {
                background: #f5222d;
                color: #fff;
            }
            .no-components-message {
                color: #f5222d;
                font-style: italic;
                padding: 10px;
            }
        </style>
    </div>
    <?php
}

        private function render_standard_role_glass_ui($menu_data) {
            $collections = $menu_data['collections'];
            $access_level = $menu_data['user_access'];
            $primary_group = $menu_data['ui_mode']['primary_group'];
            
            // Determine what to show based on role and collections
            $display_title = '';
            $collection_type = '';
            
            if (!empty($collections['schools'])) {
                $display_title = $collections['schools'][0]['name'];
                $collection_type = 'school';
            } elseif (!empty($collections['cohorts'])) {
                $display_title = $collections['cohorts'][0]['name'];
                $collection_type = 'cohort';
            } elseif (!empty($collections['programs'])) {
                $display_title = $collections['programs'][0]['name'];
                $collection_type = 'program';
            } elseif (!empty($collections['businesses'])) {
                $display_title = $collections['businesses'][0]['name'];
                $collection_type = 'business';
            } elseif (!empty($collections['classrooms'])) {
                $display_title = $collections['classrooms'][0]['name'];
                $collection_type = 'classroom';
            }
            
            if ($display_title) {
                ?>
                <!-- Glass Header Section -->
                <div class="glass-header-section standard-role-header">
                    <h2 class="glass-title <?php echo esc_attr($collection_type); ?>-title">
                        <?php echo esc_html($display_title); ?>
                    </h2>
                    <div class="role-indicator">
                        <span style="color:white;" class="role-badge <?php echo esc_attr($access_level); ?>">
                            <?php echo esc_html(ucfirst(str_replace('_', ' ', $access_level))); ?>
                        </span>
                    </div>
                </div>
                <?php
            } else {
                ?>
                <!-- Glass Header Section - No Collections -->
                <div class="glass-header-section no-collections">
                    <h2 class="glass-title"><?php _e('No Collections Available', 'bzw-theme'); ?></h2>
                </div>
                <?php
            }
        }
        
        private function render_role_specific_components($menu_data) {
            $access_level = $menu_data['user_access'];
            $primary_group = $menu_data['ui_mode']['primary_group'];
            
            // For cohort students, components are handled by JavaScript
            if ($access_level === 'cohort_student') {
                return;
            }
            
            // For organizational admins with single school, show components immediately
            if ($access_level === 'organizational_admin') {
                $schools = $menu_data['collections']['schools'] ?? [];
                if (count($schools) === 1) {
                    $components = $menu_data['components'][$schools[0]['id']] ?? [];
                    $this->render_admin_style_components($components);
                }
                return;
            }
            
            // For other roles, show their primary group components
            if ($primary_group && isset($menu_data['components'][$primary_group['id']])) {
                $components = $menu_data['components'][$primary_group['id']];
                $this->render_admin_style_components($components);
            }
        }
        
        private function render_admin_style_components($components) {
            if (empty($components)) return;
            
            echo '<div class="components-list admin-components-list">';
            if (is_array($components) && isset($components[0]['label'])) {
                // Simple list format
                foreach ($components as $component) {
                    printf(
                        '<a href="%s" class="component-link admin-component-link">%s</a>',
                        esc_url($component['url']),
                        esc_html($component['label'])
                    );
                }
            }
            echo '</div>';
        }
    }

new MenuDisplay();
