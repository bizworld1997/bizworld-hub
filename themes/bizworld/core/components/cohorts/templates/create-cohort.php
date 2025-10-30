<?php
/**
 * Create Cohort Template
 *
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

// Check if user has permission to create cohorts
if (!current_user_can('manage_options')) {
    wp_die(__('You do not have permission to create cohorts.', 'bzw-theme'));
}
?>

<div class="create-cohort-form">
    <h2><?php _e('Create New Cohort', 'bzw-theme'); ?></h2>
    
    <form id="create-cohort-form" method="post">
        <?php wp_nonce_field('bzw_create_cohort_nonce', 'bzw_create_cohort_nonce'); ?>
        
        <div class="form-field">
            <label for="cohort-name"><?php _e('Cohort Name', 'bzw-theme'); ?> *</label>
            <input type="text" id="cohort-name" name="cohort_name" required>
        </div>
        
        <div class="form-field">
            <label for="cohort-description"><?php _e('Description', 'bzw-theme'); ?></label>
            <textarea id="cohort-description" name="cohort_description" rows="4"></textarea>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="button button-primary"><?php _e('Create Cohort', 'bzw-theme'); ?></button>
        </div>
    </form>
</div>

<script>
// Define fallback for bzwCohorts in case it's not properly loaded
if (typeof bzwCohorts === 'undefined') {
    var bzwCohorts = {
        ajaxurl: '<?php echo esc_url(admin_url('admin-ajax.php')); ?>'
    };
}

jQuery(document).ready(function($) {
    $('#create-cohort-form').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitButton = $form.find('button[type="submit"]');
        
        // Disable submit button
        $submitButton.prop('disabled', true);
        
        // Collect form data
        var formData = {
            action: 'bzw_create_cohort',
            security: $('#bzw_create_cohort_nonce').val(),
            cohort_name: $('#cohort-name').val(),
            cohort_description: $('#cohort-description').val()
        };
        
        // Send AJAX request
        $.ajax({
            url: typeof bzwCohorts !== 'undefined' ? bzwCohorts.ajaxurl : '<?php echo esc_url(admin_url('admin-ajax.php')); ?>',
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $form.before('<div class="notice notice-success is-dismissible"><p>' + response.data + '</p></div>');
                    // Reset form
                    $form[0].reset();
                } else {
                    // Show error message
                    $form.before('<div class="notice notice-error is-dismissible"><p>' + response.data + '</p></div>');
                }
            },
            error: function() {
                // Show error message
                $form.before('<div class="notice notice-error is-dismissible"><p>An error occurred while creating the cohort.</p></div>');
            },
            complete: function() {
                // Re-enable submit button
                $submitButton.prop('disabled', false);
            }
        });
    });
});
</script> 