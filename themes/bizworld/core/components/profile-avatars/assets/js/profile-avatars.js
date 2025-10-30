document.addEventListener('DOMContentLoaded', function() {
    // Initialize avatar modal functionality
    initAvatarModal();
    
    function initAvatarModal() {
        const openModalBtn = document.getElementById('bb-open-avatar-modal');
        const closeModalBtn = document.getElementById('bb-close-avatar-modal');
        const cancelBtn = document.getElementById('bb-cancel-avatar-selection');
        const saveButton = document.getElementById('bb-save-avatar-selection');
        const modal = document.getElementById('bb-avatar-modal');
        const modalOverlay = document.querySelector('.bb-avatar-modal-overlay');
        const messageDiv = document.getElementById('bb-avatar-message');
        const avatarOptions = document.querySelectorAll('.bb-avatar-option');

        // Open modal
        if (openModalBtn) {
            openModalBtn.addEventListener('click', function() {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });
        }

        // Close modal functions
        function closeModal() {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            // Clear any messages
            if (messageDiv) {
                messageDiv.style.display = 'none';
            }
        }

        // Close modal event listeners
        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', closeModal);
        }
        
        if (cancelBtn) {
            cancelBtn.addEventListener('click', closeModal);
        }
        
        if (modalOverlay) {
            modalOverlay.addEventListener('click', closeModal);
        }

        // ESC key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modal.style.display === 'flex') {
                closeModal();
            }
        });

        // Add click handlers to avatar options
        avatarOptions.forEach(function(option) {
            option.addEventListener('click', function() {
                // Remove selected class from all options
                avatarOptions.forEach(opt => opt.classList.remove('selected'));
                // Add selected class to clicked option
                this.classList.add('selected');
                // Clear any previous messages
                if (messageDiv) {
                    messageDiv.style.display = 'none';
                }
            });
        });

        // Handle save button click
        if (saveButton) {
            saveButton.addEventListener('click', function() {
                handleAvatarSave(saveButton, messageDiv, closeModal);
            });
        }
    }

    function handleAvatarSave(saveButton, messageDiv, closeModalCallback) {
        const selectedOption = document.querySelector('.bb-avatar-option.selected');
        
        if (!selectedOption) {
            showMessage('Please select an avatar first.', 'error', messageDiv);
            return;
        }

        const selectedAvatar = selectedOption.getAttribute('data-avatar-key');
        
        // Update button state
        const originalText = saveButton.textContent;
        saveButton.textContent = 'Saving...';
        saveButton.disabled = true;

        // Prepare form data
        const formData = new FormData();
        formData.append('action', 'bb_save_avatar_selection');
        formData.append('selected_avatar', selectedAvatar);
        formData.append('user_id', bbAvatarSelector.user_id);
        formData.append('nonce', bbAvatarSelector.nonce);

        // Send AJAX request
        fetch(bbAvatarSelector.ajax_url, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('Avatar updated successfully!', 'success', messageDiv);
                setTimeout(() => {
                    // Close modal and reload page
                    if (modal) {
                        modal.style.display = 'none';
                        document.body.style.overflow = '';
                    }
                    window.location.reload();
                }, 1500);
                window.location.reload();
            } else {
                showMessage('Failed to update avatar. Please try again!', 'error', messageDiv);
            }
        })
        .catch(error => {
            showMessage('Something went wrong. Please try again.', 'error', messageDiv);
            console.error('Avatar save error:', error);
        })
        .finally(() => {
            // Reset button state
            saveButton.textContent = 'Save Selection';
            saveButton.disabled = false;
        });
    }

    function showMessage(message, type, messageDiv) {
        if (!messageDiv) return;
        
        messageDiv.textContent = message;
        messageDiv.className = 'bb-avatar-message ' + type;
        messageDiv.style.display = 'block';
        
        // Auto-hide success messages
        if (type === 'success') {
            setTimeout(() => {
                messageDiv.style.display = 'none';
            }, 3000);
        }
    }
});