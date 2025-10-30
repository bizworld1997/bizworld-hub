document.addEventListener("DOMContentLoaded", function () {
    console.log("Adding MC indicators to lessons...");
    
    // First, we need to find the group ID from a Mark Complete button on the page
    let groupId = 0;
    const completeButton = document.querySelector('.mark-complete-classroom-button, .unmark-complete-classroom-button');
    
    if (completeButton) {
        groupId = completeButton.getAttribute('data-group-id');
        console.log("Found group ID from button:", groupId);
    } else {
        // Try to get from URL as fallback
        const urlParams = new URLSearchParams(window.location.search);
        groupId = urlParams.get('group_id');
        console.log("Found group ID from URL:", groupId);
    }
    
    if (!groupId || !MCData.courseId) {
        console.log("Missing group ID or course ID, can't check completion status");
        return;
    }
    
    // Now make an AJAX call to get completed lessons for this group and course
    jQuery.ajax({
        url: '/wp-admin/admin-ajax.php',
        type: 'POST',
        data: {
            action: 'get_completed_lessons',
            course_id: MCData.courseId,
            group_id: groupId
        },
        success: function(response) {
            console.log("Completed lessons:", response.data);
            
            if (response.success && response.data) {
                // Add MC indicator to each completed lesson
                const lessonItems = document.querySelectorAll(".bb-lesson-title");
                
                lessonItems.forEach((lesson) => {
                    const lessonLink = lesson.closest("a");
                    if (!lessonLink) return;
                    
                    const lessonUrl = lessonLink.getAttribute("href");
                    const lessonIdMatch = lessonUrl.match(/lessons\/([^\/\?]+)/);
                    
                    if (lessonIdMatch && lessonIdMatch[1]) {
                        const lessonSlug = lessonIdMatch[1];
                        
                        // Check if this lesson is in the completed lessons array
                        if (response.data.some(item => lessonUrl.includes(item.slug))) {
                            console.log("Adding MC to lesson:", lessonSlug);
                            
                            // Create container for proper positioning if not exists
                            let container = lessonLink.querySelector('.bb-lesson-title-wrap');
                            if (!container) {
                                container = document.createElement("div");
                                container.className = "bb-lesson-title-wrap";
                                container.style.position = "relative";
                                container.style.display = "flex";
                                container.style.alignItems = "center";
                                container.appendChild(lesson);
                                lessonLink.insertBefore(container, lessonLink.firstChild);
                            }

                            // Add the checkmark indicator before the lesson title
                            const mcIndicator = document.createElement("span");
                            mcIndicator.className = "classroom-complete-indicator";
                            mcIndicator.title = "Marked as Complete for Classroom";
                            mcIndicator.innerHTML = '<i class="bb-icon-check"></i>';
                            mcIndicator.style.position = "absolute";
                            mcIndicator.style.left = "-25px";
                            mcIndicator.style.display = "flex";
                            mcIndicator.style.alignItems = "center";
                            mcIndicator.style.justifyContent = "center";
                            mcIndicator.style.backgroundColor = "#00a2e8";
                            mcIndicator.style.color = "#ffffff";
                            mcIndicator.style.width = "18px";
                            mcIndicator.style.height = "18px";
                            mcIndicator.style.borderRadius = "50%";
                            mcIndicator.style.fontSize = "12px";
                            container.insertBefore(mcIndicator, lesson);
                        }
                    }
                });
            }
        },
        error: function(error) {
            console.error("Error fetching completed lessons:", error);
        }
    });
});
