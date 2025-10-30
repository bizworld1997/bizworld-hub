/**
 * Minimal JavaScript for menu interactions
 * Only handles UI state changes, no AJAX calls
 */

class SimpleBuddyPanel {
    constructor() {
        this.init();
    }
    
    init() {
        this.handleAccordions();
        this.handleActiveStates();
        this.handleCollectionSelector();
        this.handleGlassRadio();
        this.handleStudentNavigation();
        this.saveUserPreferences();
        this.handlePanelToggle();
    }
    
    handleCollectionSelector() {
        const selector = document.querySelector('.collection-select');
        if (!selector) return;
        
        const componentsData = JSON.parse(document.getElementById('menu-components-data')?.textContent || '{}');
        const componentsContainer = document.getElementById('collection-components');
        
        selector.addEventListener('change', (e) => {
            const groupId = e.target.value;
            if (!groupId || !componentsData[groupId]) {
                componentsContainer.style.display = 'none';
                return;
            }
            
            const components = componentsData[groupId];
            componentsContainer.innerHTML = this.renderComponents(components);
            componentsContainer.style.display = 'block';
            
            // Save preference
            localStorage.setItem('bzwSelectedCollection', groupId);
        });
        
        // Restore previous selection
        const savedSelection = localStorage.getItem('bzwSelectedCollection');
        if (savedSelection && selector.querySelector(`option[value="${savedSelection}"]`)) {
            selector.value = savedSelection;
            selector.dispatchEvent(new Event('change'));
        }
    }
    
    renderComponents(components) {
        if (Array.isArray(components) && components[0]?.label) {
            // Simple list
            return '<div class="components-list">' +
                components.map(c => `<a href="${c.url}" class="component-link">${c.label}</a>`).join('') +
                '</div>';
        } else {
            // Grouped components
            let html = '<div class="components-grouped">';
            for (const [groupName, groupComponents] of Object.entries(components)) {
                html += `<div class="category-section">
                    <h3 class="category-header">${groupName}</h3>
                    <div class="category-content">`;
                groupComponents.forEach(c => {
                    html += `<a href="${c.url}" class="component-link">${c.label}</a>`;
                });
                html += '</div></div>';
            }
            html += '</div>';
            return html;
        }
    }
    
    handleAccordions() {
        document.querySelectorAll('.category-header').forEach(header => {
            header.addEventListener('click', (e) => {
                const container = e.target.closest('.category-section');
                const content = container.querySelector('.category-content');
                
                // Toggle current
                const isExpanded = container.classList.contains('expanded');
                
                // Close all others
                document.querySelectorAll('.category-section.expanded').forEach(section => {
                    section.classList.remove('expanded');
                });
                
                // Open current if it wasn't expanded
                if (!isExpanded) {
                    container.classList.add('expanded');
                }
            });
        });
    }
    
    handleActiveStates() {
        const currentPath = window.location.pathname;
        document.querySelectorAll('.component-link').forEach(link => {
            const linkPath = new URL(link.href).pathname;
            if (linkPath === currentPath) {
                link.classList.add('active');
                // Expand parent if in accordion
                const parent = link.closest('.category-section');
                if (parent) parent.classList.add('expanded');
            }
        });
    }
    
    saveUserPreferences() {
        // Save expanded states to localStorage
        document.addEventListener('click', (e) => {
            if (e.target.closest('.category-header')) {
                const expandedSections = Array.from(document.querySelectorAll('.category-section.expanded'))
                    .map(section => section.dataset.category);
                localStorage.setItem('expandedSections', JSON.stringify(expandedSections));
            }
        });
        
        // Restore on load
        const saved = localStorage.getItem('expandedSections');
        if (saved) {
            JSON.parse(saved).forEach(category => {
                const section = document.querySelector(`[data-category="${category}"]`);
                if (section) section.classList.add('expanded');
            });
        }
    }
    
    handlePanelToggle() {
        // Add toggle button if it doesn't exist
        // if (!document.querySelector('.bb-toggle-panel')) {
        //     const toggleButton = document.createElement('button');
        //     toggleButton.className = 'bb-toggle-panel';
        //     toggleButton.innerHTML = '☰';
        //     toggleButton.title = 'Toggle Panel';
        //     document.body.appendChild(toggleButton);
            
        //     toggleButton.addEventListener('click', () => {
        //         const panel = document.querySelector('.bb-buddypanel.custom-buddypanel');
        //         if (panel) {
        //             panel.classList.toggle('open');
        //         }
        //     });
        // }
        
        // Auto-open the panel if user preference
        const autoOpen = localStorage.getItem('bzwPanelAutoOpen') !== 'false';
        if (autoOpen) {
            const panel = document.querySelector('.bb-buddypanel.custom-buddypanel');
            if (panel) {
                panel.classList.add('open');
            }
        }
    }
    
    handleGlassRadio() {
        // Handle glass radio buttons for admin UI
        const glassRadios = document.querySelectorAll('.glass-radio-group input[type="radio"]');
        const dropdowns = document.querySelectorAll('.glass-dropdown');
        
        glassRadios.forEach(radio => {
            radio.addEventListener('change', (e) => {
                if (radio.disabled) return;
                
                const dropdownId = radio.dataset.dropdown;
                const targetDropdown = document.getElementById(dropdownId);
                
                if (!targetDropdown) return;
                
                // Close all other dropdowns
                dropdowns.forEach(dropdown => {
                    if (dropdown !== targetDropdown) {
                        dropdown.style.display = 'none';
                        // Reset select and components
                        const select = dropdown.querySelector('.group-select');
                        const container = dropdown.querySelector('.selected-group-container');
                        if (select) select.value = '';
                        if (container) container.style.display = 'none';
                    }
                });
                
                // Show the selected dropdown
                targetDropdown.style.display = 'block';
                
                // Save preference
                localStorage.setItem('bzwActiveGlassRadio', radio.dataset.type);
            });
        });
        
        // Handle dropdown select changes
        document.querySelectorAll('.group-select').forEach(select => {
            select.addEventListener('change', (e) => {
                const selectedOption = e.target.options[e.target.selectedIndex];
                const groupId = selectedOption.value;
                const groupName = selectedOption.dataset.name;
                const groupUrl = selectedOption.dataset.url;
                
                const dropdown = e.target.closest('.glass-dropdown');
                const loadingIndicator = dropdown.querySelector('.loading-indicator');
                const selectedContainer = dropdown.querySelector('.selected-group-container');
                const componentsContainer = dropdown.querySelector('.selected-group-components');
                const groupNameElement = dropdown.querySelector('.selected-group-name');
                const visitLink = dropdown.querySelector('.visit-group-link');
                
                if (!groupId) {
                    selectedContainer.style.display = 'none';
                    return;
                }
                
                // Show loading
                loadingIndicator.style.display = 'flex';
                selectedContainer.style.display = 'none';
                dropdown.classList.add('loading');
                
                // Simulate loading delay (500ms as requested)
                setTimeout(() => {
                    // Get components data
                    const componentsDataScript = dropdown.querySelector('.dropdown-components-data');
                    let allComponents = {};
                    
                    if (componentsDataScript) {
                        try {
                            allComponents = JSON.parse(componentsDataScript.textContent);
                        } catch (e) {
                            console.error('Error parsing components data:', e);
                        }
                    }
                    
                    const components = allComponents[groupId] || [];
                    
                    // Update group info
                    // groupNameElement.textContent = groupName;
                    // visitLink.href = groupUrl;
                    
                    // Render components
                    componentsContainer.innerHTML = this.renderComponents(components);
                    
                    // Hide loading and show content
                    loadingIndicator.style.display = 'none';
                    selectedContainer.style.display = 'block';
                    dropdown.classList.remove('loading');
                    
                    // Save selection
                    localStorage.setItem('bzwSelectedGroup_' + dropdown.id.replace('-dropdown', ''), groupId);
                }, 500);
            });
        });
        
        // Restore previous selections and show default
        const activeRadio = localStorage.getItem('bzwActiveGlassRadio');
        const defaultSelectionScript = document.getElementById('glass-default-selection');
        let defaultSelection = '';
        
        if (defaultSelectionScript) {
            try {
                const defaultData = JSON.parse(defaultSelectionScript.textContent);
                defaultSelection = defaultData.default;
            } catch (e) {
                console.error('Error parsing default selection:', e);
            }
        }
        
        if (activeRadio) {
            const radioElement = document.querySelector(`input[data-type="${activeRadio}"]`);
            if (radioElement && !radioElement.disabled) {
                radioElement.checked = true;
                radioElement.dispatchEvent(new Event('change'));
            }
        } else if (defaultSelection) {
            // Show default selection if no previous preference
            const defaultRadio = document.querySelector(`input[data-type="${defaultSelection}"]`);
            if (defaultRadio && !defaultRadio.disabled) {
                defaultRadio.checked = true;
                defaultRadio.dispatchEvent(new Event('change'));
            }
        }
        
        // Restore dropdown selections
        dropdowns.forEach(dropdown => {
            const type = dropdown.id.replace('-dropdown', '');
            const savedGroupId = localStorage.getItem('bzwSelectedGroup_' + type);
            if (savedGroupId) {
                const select = dropdown.querySelector('.group-select');
                if (select && select.querySelector(`option[value="${savedGroupId}"]`)) {
                    select.value = savedGroupId;
                    select.dispatchEvent(new Event('change'));
                }
            }
        });
    }
    
    handleStudentNavigation() {
        // Handle navigation for cohort students
        const navItems = document.querySelectorAll('.nav-item');
        
        navItems.forEach(item => {
            item.addEventListener('click', (e) => {
                // Remove active from all
                navItems.forEach(nav => nav.classList.remove('active'));
                
                // Add active to clicked
                item.classList.add('active');
                
                // Handle business/cohort switching logic here
                const isBusiness = item.classList.contains('business-nav');
                
                if (isBusiness) {
                    this.showBusinessContent();
                } else {
                    this.showCohortContent();
                }
                
                // Save preference
                localStorage.setItem('bzwStudentView', isBusiness ? 'business' : 'cohort');
            });
        });
        
        // Restore student view preference
        const savedView = localStorage.getItem('bzwStudentView');
        if (savedView) {
            const targetNav = document.querySelector(savedView === 'business' ? '.business-nav' : '.cohort-nav');
            if (targetNav) {
                targetNav.click();
            }
        }
    }
    
    showBusinessContent() {
        // Logic to show business-specific content for cohort students
        const components = document.querySelector('.single-group-components');
        const businessNav = document.querySelector('.business-nav');
        
        if (components && businessNav) {
            // Get the business name from the nav element
            const businessName = businessNav.dataset.businessName || 'My Business';
            
            // Get the components data and show only business components
            const componentsData = this.getCohortStudentComponents();
            if (componentsData && componentsData[businessName]) {
                const businessHTML = this.renderComponents(componentsData[businessName]);
                components.innerHTML = businessHTML;
            }
            
            // Update the title to show the business name
            const title = document.querySelector('.cohort-title');
            if (title) {
                title.textContent = businessName;
            }
        }
    }
    
    showCohortContent() {
        // Logic to show cohort-specific content
        const components = document.querySelector('.single-group-components');
        if (components) {
            // Get the components data and show only cohort components
            const componentsData = this.getCohortStudentComponents();
            if (componentsData && componentsData["My Cohort"]) {
                const cohortHTML = this.renderComponents(componentsData["My Cohort"]);
                components.innerHTML = cohortHTML;
            }
            
            // Restore original cohort title
            const title = document.querySelector('.cohort-title');
            const originalTitle = this.getOriginalCohortTitle();
            if (title && originalTitle) {
                title.textContent = originalTitle;
            }
        }
    }
    
    getOriginalCohortTitle() {
        // Get the original cohort title from the data attribute
        const title = document.querySelector('.cohort-title');
        if (title && title.dataset.originalTitle) {
            return title.dataset.originalTitle;
        }
        
        return 'My Cohort';
    }
    
    getCohortStudentComponents() {
        // Look for components data in hidden script tag or data attributes
        const componentsScript = document.getElementById('cohort-student-components-data');
        if (componentsScript) {
            try {
                const data = JSON.parse(componentsScript.textContent);
                // Remove any internal data keys that start with underscore
                const cleanData = {};
                for (const [key, value] of Object.entries(data)) {
                    if (!key.startsWith('_')) {
                        cleanData[key] = value;
                    }
                }
                return cleanData;
            } catch (e) {
                console.error('Error parsing cohort student components:', e);
            }
        }
        
        // Fallback: try to extract from existing rendered components
        const existingComponents = document.querySelector('.single-group-components');
        if (existingComponents) {
            // Try to detect if we have grouped components already rendered
            const groupedSections = existingComponents.querySelectorAll('.category-section');
            if (groupedSections.length > 0) {
                const data = {};
                groupedSections.forEach(section => {
                    const header = section.querySelector('.category-header');
                    const links = section.querySelectorAll('.component-link');
                    if (header && links.length > 0) {
                        const sectionName = header.textContent.trim();
                        data[sectionName] = Array.from(links).map(link => ({
                            label: link.textContent.trim(),
                            url: link.href
                        }));
                    }
                });
                return data;
            }
        }
        
        return null;
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    new SimpleBuddyPanel();
});
