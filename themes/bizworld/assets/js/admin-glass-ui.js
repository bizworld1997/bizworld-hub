/**
 * Admin Glass UI JavaScript
 * Handles navigation, dropdown interactions, and component loading
 */

document.addEventListener('DOMContentLoaded', function() {
    const glassUI = {
        init: function() {
            this.setupTabNavigation();
            this.setupDropdownHandling();
            this.loadDefaultSelection();
            this.enhanceToggleButton();
            this.setupCohortStudentGlassUI();
        },

        setupTabNavigation: function() {
            const tabs = document.querySelectorAll('.glass-nav-tab');
            const dropdowns = document.querySelectorAll('.glass-dropdown');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (this.classList.contains('disabled')) {
                        return;
                    }
                    
                    // Remove active class from all tabs
                    tabs.forEach(t => t.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Hide all dropdowns
                    dropdowns.forEach(dropdown => {
                        dropdown.classList.remove('active');
                        dropdown.style.display = 'none';
                    });
                    
                    // Show corresponding dropdown
                    const targetDropdown = this.getAttribute('data-dropdown');
                    const dropdown = document.getElementById(targetDropdown);
                    if (dropdown) {
                        dropdown.classList.add('active');
                        dropdown.style.display = 'block';
                        
                        // Get dropdown select element
                        const select = dropdown.querySelector('.glass-select');
                        if (select) {
                            // Try to restore last selected item for this tab type
                            const tabType = this.getAttribute('data-type');
                            const lastSelected = glassUI.getLastSelected(tabType);
                            let selectedOption = null;
                            
                            if (lastSelected) {
                                // Try to find the previously selected option
                                selectedOption = select.querySelector(`option[value="${lastSelected}"]`);
                            }
                            
                            // If no last selected or option doesn't exist, select first non-default option
                            if (!selectedOption && select.options.length > 1) {
                                selectedOption = select.options[1]; // First option after "Select..."
                            }
                            
                            if (selectedOption) {
                                select.value = selectedOption.value;
                                
                                // Trigger the change event to load components
                                const changeEvent = new Event('change', { bubbles: true });
                                select.dispatchEvent(changeEvent);
                            } else {
                                // Reset to default if no options available
                                select.selectedIndex = 0;
                            }
                        }
                    } else {
                        // Show components container and loading indicator if no dropdown
                        glassUI.showComponentsContainer();
                        glassUI.showLoadingIndicator();
                    }
                });
            });
        },

        setupDropdownHandling: function() {
            const selects = document.querySelectorAll('.glass-select');
            
            selects.forEach(select => {
                select.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];
                    
                    if (selectedOption.value) {
                        // Get group data
                        const groupId = selectedOption.value;
                        const groupName = selectedOption.getAttribute('data-name');
                        const groupUrl = selectedOption.getAttribute('data-url');
                        const groupType = selectedOption.getAttribute('data-type');
                        
                        // Save the selected item for this tab type
                        glassUI.saveLastSelected(groupType, groupId);
                        
                        // Load components for selected group
                        glassUI.loadComponents(groupId, groupName, groupType);
                        
                        // Show components container
                        glassUI.showComponentsContainer();
                    } else {
                        // Hide components container if no selection
                        glassUI.hideComponentsContainer();
                    }
                });
            });
        },

        loadComponents: function(groupId, groupName, groupType) {
            const componentsContainer = document.getElementById('selected-components');
            if (!componentsContainer) return;
            
            // Show loading indicator with specific message for component loading
            componentsContainer.innerHTML = `
                <div class="loading-indicator" style="display: flex; align-items: center; justify-content: center; padding: 40px; color: white;">
                    <div class="spinner" style="width: 20px; height: 20px; border: 2px solid rgba(255,255,255,0.3); border-top: 2px solid white; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 12px;"></div>
                    <span>Loading components...</span>
                </div>
                <style>
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                </style>
            `;
            
            // Add 500ms delay before loading components
            setTimeout(() => {
                // Get components data from the appropriate script tag
                const scriptTag = document.querySelector(`.dropdown-components-data[data-type="${groupType}"]`);
                if (!scriptTag) {
                    componentsContainer.innerHTML = `<p style="color: white; text-align: center; padding: 20px;">No data found for ${groupName}</p>`;
                    return;
                }
                
                try {
                    const componentsData = JSON.parse(scriptTag.textContent);
                    const groupComponents = componentsData[groupId];
                    
                    if (groupComponents) {
                        componentsContainer.innerHTML = this.renderComponents(groupComponents, groupName);
                    } else {
                        componentsContainer.innerHTML = `<p style="color: white; text-align: center; padding: 20px;">No components found for ${groupName}</p>`;
                    }
                } catch (error) {
                    console.error('Error loading components:', error);
                    componentsContainer.innerHTML = `<p style="color: white; text-align: center; padding: 20px;">Error loading components</p>`;
                }
            }, 500); // 500ms delay
        },

        renderComponents: function(components, groupName) {
            if (!components || Object.keys(components).length === 0) {
                return `<p style="color: white; text-align: center; padding: 20px;">No components available</p>`;
            }

            // Check if it's a simple array of components or grouped components
            if (Array.isArray(components)) {
                return this.renderSimpleComponents(components);
            } else if (components[0] && components[0].label) {
                // It's an array-like structure with label/url objects
                return this.renderSimpleComponents(components);
            } else {
                // It's grouped components
                return this.renderGroupedComponents(components);
            }
        },

        renderSimpleComponents: function(components) {
            let html = '<div class="components-list">';
            
            components.forEach(component => {
                if (component.label && component.url) {
                    html += `<a href="${this.escapeHtml(component.url)}" class="component-link">${this.escapeHtml(component.label)}</a>`;
                }
            });
            
            html += '</div>';
            return html;
        },

        renderGroupedComponents: function(components) {
            let html = '<div class="components-grouped">';
            
            Object.keys(components).forEach(groupKey => {
                // Skip internal keys
                if (groupKey.startsWith('_')) return;
                
                const groupComponents = components[groupKey];
                if (Array.isArray(groupComponents) && groupComponents.length > 0) {
                    html += '<div class="category-section">';
                    html += `<h3 class="category-header">${this.escapeHtml(groupKey)}</h3>`;
                    html += '<div class="category-content">';
                    
                    groupComponents.forEach(component => {
                        if (component.label && component.url) {
                            html += `<a href="${this.escapeHtml(component.url)}" class="component-link">${this.escapeHtml(component.label)}</a>`;
                        }
                    });
                    
                    html += '</div></div>';
                }
            });
            
            html += '</div>';
            return html;
        },

        showComponentsContainer: function() {
            const container = document.querySelector('.admin-components-container');
            if (container) {
                container.style.display = 'block';
            }
        },

        hideComponentsContainer: function() {
            const container = document.querySelector('.admin-components-container');
            if (container) {
                container.style.display = 'none';
            }
        },

        loadDefaultSelection: function() {
            const defaultScript = document.getElementById('glass-default-selection');
            if (!defaultScript) return;
            
            try {
                const defaultData = JSON.parse(defaultScript.textContent);
                const defaultType = defaultData.default;
                
                if (defaultType) {
                    // Find and activate the default tab
                    const defaultTab = document.querySelector(`.glass-nav-tab[data-type="${defaultType}"]`);
                    if (defaultTab && !defaultTab.classList.contains('disabled')) {
                        defaultTab.click();
                    }
                }
            } catch (error) {
                console.error('Error loading default selection:', error);
            }
        },

        escapeHtml: function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        showLoadingIndicator: function() {
            const componentsContainer = document.getElementById('selected-components');
            if (!componentsContainer) return;
            
            // Show loading indicator
            componentsContainer.innerHTML = `
                <div class="loading-indicator" style="display: flex; align-items: center; justify-content: center; padding: 40px; color: white;">
                    <div class="spinner" style="width: 20px; height: 20px; border: 2px solid rgba(255,255,255,0.3); border-top: 2px solid white; border-radius: 50%; animation: spin 1s linear infinite; margin-right: 12px;"></div>
                    <span>Loading...</span>
                </div>
                <style>
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                </style>
            `;
            
            // Hide the loading indicator after 500ms if no selection is made
            setTimeout(() => {
                // Check if there's still a loading indicator (no selection was made)
                const currentLoading = componentsContainer.querySelector('.loading-indicator');
                if (currentLoading && currentLoading.querySelector('span').textContent === 'Loading...') {
                    componentsContainer.innerHTML = `
                        <div style="display: flex; align-items: center; justify-content: center; padding: 40px; color: rgba(255,255,255,0.7);">
                            <span>Select an option from the dropdown above</span>
                        </div>
                    `;
                }
            }, 500);
        },

        saveLastSelected: function(tabType, groupId) {
            try {
                const key = `glass_ui_last_selected_${tabType}`;
                localStorage.setItem(key, groupId);
            } catch (error) {
                console.warn('Failed to save last selected item to localStorage:', error);
            }
        },

        getLastSelected: function(tabType) {
            try {
                const key = `glass_ui_last_selected_${tabType}`;
                return localStorage.getItem(key);
            } catch (error) {
                console.warn('Failed to get last selected item from localStorage:', error);
                return null;
            }
        },

        // Enhanced toggle button functionality
        enhanceToggleButton: function() {
            const toggleButton = document.querySelector('.bb-toggle-panel');
            if (!toggleButton) return;
            
            // Enhanced toggle button HTML with icon
            toggleButton.innerHTML = `
                <span class="toggle-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M3 6h18v2H3V6m0 5h18v2H3v-2m0 5h18v2H3v-2z"/>
                    </svg>
                </span>
            `;
            
            // Add enhanced click handler
            toggleButton.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                
                const body = document.body;
                const panel = document.querySelector('.bb-buddypanel.custom-buddypanel');
                
                if (body.classList.contains('buddypanel-open')) {
                    // Close panel
                    body.classList.remove('buddypanel-open');
                    if (panel) panel.classList.remove('open');
                    toggleButton.title = 'Open Panel';
                    
                    // Save state
                    localStorage.setItem('bzwPanelState', 'closed');
                } else {
                    // Open panel
                    body.classList.add('buddypanel-open');
                    if (panel) panel.classList.add('open');
                    toggleButton.title = 'Close Panel';
                    
                    // Save state
                    localStorage.setItem('bzwPanelState', 'open');
                }
            });
            
            // Restore panel state from localStorage
            const savedState = localStorage.getItem('bzwPanelState');
            if (savedState === 'open') {
                document.body.classList.add('buddypanel-open');
                const panel = document.querySelector('.bb-buddypanel.custom-buddypanel');
                if (panel) panel.classList.add('open');
                toggleButton.title = 'Close Panel';
            } else {
                toggleButton.title = 'Open Panel';
            }
        },

        /**
         * Enhanced Cohort Student Glass UI Functionality
         */
        setupCohortStudentGlassUI: function() {
            const businessBtn = document.querySelector('.glass-nav-option.business-option');
            const cohortBtn = document.querySelector('.glass-nav-option.cohort-option');
            const componentsDisplay = document.getElementById('role-selected-components');
            
            if (!businessBtn || !cohortBtn || !componentsDisplay) {
                return; // Not a cohort student interface
            }
            
            // Get components data
            const componentsScript = document.getElementById('cohort-student-components-data');
            if (!componentsScript) {
                console.warn('Cohort student components data not found');
                return;
            }
            
            let componentsData;
            try {
                componentsData = JSON.parse(componentsScript.textContent);
            } catch (error) {
                console.error('Error parsing cohort student components data:', error);
                return;
            }
            
            // Enhanced button click handlers with glass effects
            // businessBtn.addEventListener('click', function(e) {
            //     e.preventDefault();
                
            //     // Add glass activation animation
            //     this.style.animation = 'glassActivate 0.5s ease-in-out';
                
            //     // Update active states
            //     cohortBtn.classList.remove('active');
            //     this.classList.add('active');
                
            //     // Load business components with smooth transition
            //     glassUI.loadCohortComponents('business', componentsData, componentsDisplay);
                
            //     // Remove animation after completion
            //     setTimeout(() => {
            //         this.style.animation = '';
            //     }, 500);
            // });
            
            // cohortBtn.addEventListener('click', function(e) {
            //     e.preventDefault();
                
            //     // Add glass activation animation
            //     this.style.animation = 'glassActivate 0.5s ease-in-out';
                
            //     // Update active states
            //     businessBtn.classList.remove('active');
            //     this.classList.add('active');
                
            //     // Load cohort components with smooth transition
            //     glassUI.loadCohortComponents('cohort', componentsData, componentsDisplay);
                
            //     // Remove animation after completion
            //     setTimeout(() => {
            //         this.style.animation = '';
            //     }, 500);
            // });
            
            // Initialize with cohort view (default)
            setTimeout(() => {
                glassUI.loadCohortComponents('cohort', componentsData, componentsDisplay);
            }, 100);
        },

        loadCohortComponents: function(type, componentsData, display) {
            // Add loading state with glass effect
            display.style.opacity = '0.5';
            display.innerHTML = `
                <div class="glass-loading-indicator">
                    <div class="glass-spinner"></div>
                    <span>Loading ${type === 'business' ? 'business' : 'cohort'} resources...</span>
                </div>
            `;
            
            // Simulate loading with transition
            setTimeout(() => {
                let targetComponents = [];
                
                if (type === 'business') {
                    // Find business components (first non-cohort group)
                    for (const key in componentsData) {
                        if (key !== 'My Cohort' && !key.startsWith('_') && Array.isArray(componentsData[key])) {
                            targetComponents = componentsData[key];
                            break;
                        }
                    }
                } else if (type === 'cohort' && componentsData['My Cohort']) {
                    targetComponents = componentsData['My Cohort'];
                }
                
                // Render components with enhanced styling
                if (targetComponents.length > 0) {
                    let html = '<div class="admin-components-list glass-components-list">';
                    targetComponents.forEach((component, index) => {
                        html += `
                            <a href="${this.escapeHtml(component.url)}" 
                               class="admin-component-link glass-component-link" 
                               style="animation-delay: ${index * 0.1}s">
                                <span class="component-label">${this.escapeHtml(component.label)}</span>
                            </a>
                        `;
                    });
                    html += '</div>';
                    display.innerHTML = html;
                } else {
                    display.innerHTML = `
                        <div class="no-components-message">
                            <span class="icon">📋</span>
                            <p>No ${type === 'business' ? 'business' : 'cohort'} resources available</p>
                        </div>
                    `;
                }
                
                // Restore opacity with smooth transition
                display.style.opacity = '1';
                
                // Add entrance animation to components
                const links = display.querySelectorAll('.glass-component-link');
                links.forEach((link, index) => {
                    link.style.opacity = '0';
                    link.style.transform = 'translateY(10px)';
                    setTimeout(() => {
                        link.style.transition = 'all 0.3s ease';
                        link.style.opacity = '1';
                        link.style.transform = 'translateY(0)';
                    }, index * 100);
                });
                
            }, 300); // Reduced loading time for better UX
        },

        /**
         * Enhanced Glass UI Loading Indicators
         */
        showGlassLoadingIndicator: function(container, message = 'Loading...') {
            container.innerHTML = `
                <div class="glass-loading-container">
                    <div class="glass-loading-backdrop"></div>
                    <div class="glass-loading-content">
                        <div class="glass-spinner-large"></div>
                        <p class="glass-loading-text">${message}</p>
                    </div>
                </div>
                <style>
                    .glass-loading-container {
                        position: relative;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        min-height: 120px;
                        border-radius: 20px;
                        overflow: hidden;
                    }
                    .glass-loading-backdrop {
                        position: absolute;
                        inset: 0;
                        background: rgba(255, 255, 255, 0.1);
                        backdrop-filter: blur(10px);
                    }
                    .glass-loading-content {
                        position: relative;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        gap: 15px;
                        z-index: 1;
                    }
                    .glass-spinner-large {
                        width: 40px;
                        height: 40px;
                        border: 3px solid rgba(255, 255, 255, 0.3);
                        border-top: 3px solid #ff4444;
                        border-radius: 50%;
                        animation: spin 1s linear infinite;
                    }
                    .glass-loading-text {
                        color: white;
                        font-size: 14px;
                        font-weight: 500;
                        margin: 0;
                        text-align: center;
                    }
                    .glass-spinner {
                        width: 20px;
                        height: 20px;
                        border: 2px solid rgba(255, 255, 255, 0.3);
                        border-top: 2px solid white;
                        border-radius: 50%;
                        animation: spin 1s linear infinite;
                        display: inline-block;
                        margin-right: 10px;
                    }
                    .glass-loading-indicator {
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        padding: 30px;
                        color: white;
                        font-size: 14px;
                        background: rgba(255, 255, 255, 0.05);
                        border-radius: 15px;
                        backdrop-filter: blur(5px);
                    }
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                </style>
            `;
        },

        /**
         * Enhanced Component Rendering with Glass Effects
         */
        renderGlassComponents: function(components, title = '') {
            if (!components || Object.keys(components).length === 0) {
                return `
                    <div class="glass-empty-state">
                        <div class="empty-icon">📋</div>
                        <p>No components available${title ? ' for ' + title : ''}</p>
                    </div>
                `;
            }

            // Enhanced rendering with glass styling
            if (Array.isArray(components)) {
                return this.renderGlassSimpleComponents(components);
            } else if (components[0] && components[0].label) {
                return this.renderGlassSimpleComponents(components);
            } else {
                return this.renderGlassGroupedComponents(components);
            }
        },

        renderGlassSimpleComponents: function(components) {
            let html = '<div class="admin-components-list glass-components-enhanced">';
            
            components.forEach((component, index) => {
                if (component.label && component.url) {
                    html += `
                        <a href="${this.escapeHtml(component.url)}" 
                           class="admin-component-link glass-component-enhanced"
                           style="animation-delay: ${index * 0.05}s">
                            <span class="component-text">${this.escapeHtml(component.label)}</span>
                            <span class="component-arrow">›</span>
                        </a>
                    `;
                }
            });
            
            html += '</div>';
            return html;
        },

        renderGlassGroupedComponents: function(components) {
            let html = '<div class="glass-components-grouped">';
            
            Object.keys(components).forEach((groupKey, groupIndex) => {
                if (groupKey.startsWith('_')) return;
                
                const groupComponents = components[groupKey];
                if (Array.isArray(groupComponents) && groupComponents.length > 0) {
                    html += `<div class="glass-category-section" style="animation-delay: ${groupIndex * 0.1}s">`;
                    html += `<h3 class="glass-category-header">${this.escapeHtml(groupKey)}</h3>`;
                    html += '<div class="glass-category-content">';
                    
                    groupComponents.forEach((component, index) => {
                        if (component.label && component.url) {
                            html += `
                                <a href="${this.escapeHtml(component.url)}" 
                                   class="admin-component-link glass-component-grouped"
                                   style="animation-delay: ${(groupIndex * 0.1) + (index * 0.05)}s">
                                    <span class="component-text">${this.escapeHtml(component.label)}</span>
                                </a>
                            `;
                        }
                    });
                    
                    html += '</div></div>';
                }
            });
            
            html += '</div>';
            return html;
        },

        // ...existing code...
    };

    // Initialize the Glass UI
    glassUI.init();
    
    // Make it globally available for debugging
    window.glassUI = glassUI;
});
