jQuery(document).ready(function ($) {
    
    // Function to check if user is an educator
    function isEducatorLoggedIn() {
        return false;
    }
    
    // Function to scroll to top for sidebar steps
    function scrollToTopForSidebar() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    }
    
    // Test if TourGuide library is loaded
    if (typeof TourGuideClient !== 'undefined') {
        
        // Create educator welcome tour with actual sidebar elements
        function createEducatorTour() {
            console.log('Creating educator tour with real sidebar elements...');
            
            return new TourGuideClient({
                steps: [
                    {
                        target: 'body',
                        title: 'Welcome to Your Educator Dashboard!',
                        content: 'Welcome to the Bizworld educator platform! Let\'s take a quick tour to get you familiar with all the tools available to you.',
                        placement: 'center'
                    },
                    {
                        target: 'ul.custom-sidebar',
                        title: 'Your Navigation Sidebar',
                        content: 'This is your main navigation sidebar. All the key sections of your educator dashboard are accessible from here.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: '.admin-components-container.role-components-container',
                        title: 'Admin Components Area',
                        content: 'This section contains all your main educator tools and navigation options.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'a[href="/dashboard/"]',
                        title: 'Dashboard Home',
                        content: 'Your main dashboard - get an overview of your activities, recent updates, and quick access to important information.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'a[href*="collections/school/"]:not([href*="educators"]):not([href*="students"])',
                        title: 'Classrooms Management',
                        content: 'Manage your classrooms here - create new classes, view existing ones, and organize your students into different groups.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'a[href*="educators"]',
                        title: 'Educators Section',
                        content: 'Connect with other educators, manage educator profiles, and collaborate with your teaching team.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'a[href*="students"]',
                        title: 'Students Management',
                        content: 'View and manage your students - track their progress, add new students, and monitor their activities.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'a[href*="documentation"]',
                        title: 'Documentation & Help',
                        content: 'Access helpful resources, course materials, and platform documentation whenever you need assistance.',
                        placement: 'right',
                        beforeShow: function() {
                            scrollToTopForSidebar();
                        }
                    },
                    {
                        target: 'body',
                        title: 'You\'re All Set!',
                        content: 'You\'ve completed the tour! You now know how to navigate your educator dashboard. Start exploring and managing your educational content!',
                        placement: 'center'
                    }
                ],
                nextLabel: 'Next →',
                prevLabel: '← Back',
                skipLabel: 'Skip Tour',
                doneLabel: 'Start Teaching!',
                showStepNumbers: true,
                showProgress: true,
                exitOnEsc: false,
                exitOnClickOutside: false,
                onStart: function() {
                    console.log('Educator sidebar tour started!');
                    // Scroll to top when tour starts
                    scrollToTopForSidebar();
                },
                onNext: function(stepIndex) {
                    console.log('Moving to step:', stepIndex + 1);
                },
                onComplete: function() {
                    console.log('Educator sidebar tour completed successfully!');
                },
                onExit: function() {
                    console.log('Educator tour was exited');
                },
                onSkip: function() {
                    console.log('Educator tour was skipped');
                }
            });
        }
        
        // Test tour function (for manual testing)
        window.start = function() {
            try {
                console.log('Starting enhanced tour...');
                const tour = createEducatorTour();
                tour.start();
                console.log('Enhanced tour started successfully');
            } catch (error) {
                console.error('Enhanced tour failed:', error);
            }
        };
        
        // Auto-start tour if educator is detected
        function checkAndStartEducatorTour() {
            if (isEducatorLoggedIn()) {
                console.log('Educator role detected! Starting welcome tour...');
                setTimeout(function() {
                    start();
                }, 2000);
            } else {
                console.log('No educator role detected. Tour will not auto-start.');
                console.log('Manual start available: type start() in console');
            }
        }
        
        // Start the check
        checkAndStartEducatorTour();
        
        console.log('Tour Guide ready!');
        console.log('Checking for educator role...');
        
    } else {
        console.error('TourGuide library not loaded');
        console.log('Available global objects:', Object.keys(window).filter(key => key.toLowerCase().includes('tour')));
        console.log('Available TourGuideClient:', typeof TourGuideClient);
    }
    
});