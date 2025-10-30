# Activity Validation System

A modular WordPress/BuddyPress system for validating cohort member posts before they appear publicly.

## Overview

This system intercepts activity posts from cohort members and holds them for admin approval. It provides a clean, modular architecture with proper error handling, security measures, and user experience enhancements.

## Architecture

The system is split into focused, single-responsibility modules:

### Core Files

- **`activity-validation-init.php`** - Main system initializer and orchestrator
- **`class-activity-validator.php`** - Core validation logic and main entry point
- **`class-activity-db-handler.php`** - Database operations and data management
- **`class-activity-notification-handler.php`** - Notifications and email handling
- **`class-activity-admin-handler.php`** - WordPress admin interface
- **`class-activity-posts-validation.php`** - Legacy compatibility layer

## Features

### ✅ Core Functionality
- **Smart Validation**: Only validates posts in cohort groups from non-admin members
- **Secure Storage**: Sanitized data storage with proper escaping
- **Admin Review**: Clean interface for approving/rejecting posts
- **User Notifications**: BuddyPress notifications + email alerts
- **Draft Clearing**: Automatic form clearing after submission

### ✅ Security & Performance
- **Nonce Verification**: All AJAX requests properly secured
- **Permission Checks**: Role-based access control
- **Error Handling**: Comprehensive try-catch blocks with logging
- **Database Optimization**: Proper indexing and cleanup routines
- **XSS Protection**: Input sanitization and output escaping

### ✅ User Experience
- **Loading States**: Visual feedback during submission
- **Success Messages**: Clear communication to users
- **Form Management**: Smart draft clearing and form reset
- **Modal Views**: Full content preview in admin
- **Responsive Design**: Mobile-friendly admin interface

## Installation & Setup

1. **Automatic Setup**: The system initializes automatically when loaded
2. **Database**: Tables are created automatically on first load
3. **Permissions**: Requires BuddyPress and `manage_options` capability for admin functions

## Usage

### For Cohort Members
1. Create posts normally in cohort groups
2. Posts are automatically held for review
3. Receive notifications when approved/rejected
4. Can resubmit revised posts if needed

### For Administrators
1. Access **Admin → BuddyBoss → Pending Activities** (or Settings → Pending Activities)
2. Review pending posts with full content preview
3. Approve or reject with optional feedback
4. Monitor via admin bar notification badge

## Configuration

### Group Setup
Groups are considered "cohorts" if:
- Group meta `group_type` is set to `'cohort'`, OR
- Group name contains the word "cohort" (case-insensitive)

### User Exemptions
These users bypass validation:
- Group administrators
- Group moderators  
- Users with `manage_options` capability

### Email Notifications
Email notifications can be controlled via options:
- `admin_notification` - Notify admins of new pending posts
- `approval_notification` - Notify users when posts approved
- `rejection_notification` - Notify users when posts rejected

## Database Schema

### Table: `wp_bb_pending_activities`
```sql
CREATE TABLE wp_bb_pending_activities (
    id int(11) NOT NULL AUTO_INCREMENT,
    user_id int(11) NOT NULL,
    group_id int(11) NOT NULL,
    content longtext NOT NULL,
    activity_type varchar(50) DEFAULT 'activity_update',
    activity_data longtext NOT NULL,
    status varchar(20) DEFAULT 'pending',
    created_at datetime NOT NULL,
    reviewed_by int(11) NULL,
    reviewed_at datetime NULL,
    rejection_reason text NULL,
    PRIMARY KEY (id),
    KEY user_id (user_id),
    KEY group_id (group_id),
    KEY status (status),
    KEY created_at (created_at)
);
```

## API Reference

### Main Classes

#### `BB_Activity_Validation_System`
```php
// Get singleton instance
$system = BB_Activity_Validation_System::get_instance();

// Get validator component
$validator = $system->get_validator();

// Get admin handler
$admin = $system->get_admin_handler();
```

#### `BB_Activity_DB_Handler`
```php
$db = new BB_Activity_DB_Handler();

// Store pending activity
$id = $db->store_pending_activity($activity_object);

// Get pending activities for admin
$activities = $db->get_pending_activities($admin_user_id);

// Update activity status
$db->update_activity_status($activity_id, 'approve', $reason);
```

#### `BB_Activity_Notification_Handler`
```php
$notifications = new BB_Activity_Notification_Handler();

// Notify admins of pending activity
$notifications->notify_admins($group_id, $user_id);

// Notify user of approval
$notifications->notify_user_approved($user_id, $activity_id, $group_id);
```

## Maintenance

### Automatic Cleanup
- Old processed activities are cleaned up weekly via cron
- Retention period: 30 days (configurable)
- Cron hook: `bb_activity_cleanup`

### Error Logging
All errors are logged to WordPress error log with prefix:
- `BB Activity Validator Error:` - General errors
- `BB Activity DB Error:` - Database errors  
- `BB Activity Notification Error:` - Notification errors

## Troubleshooting

### Common Issues

**"Error processing request"**
- Check WordPress error logs for specific error messages
- Verify BuddyPress is active and properly configured
- Ensure user has proper permissions (`manage_options`)

**Posts not being held for validation**
- Verify group is marked as cohort type
- Check user is not admin/moderator of the group
- Confirm user is a group member

**Admin page not showing**
- Verify user has `manage_options` capability
- Check if BuddyBoss platform menu exists
- Look under Settings → Pending Activities as fallback

### Debug Mode
Enable WordPress debug logging to see detailed error information:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Backward Compatibility

The system maintains compatibility with the previous single-file implementation:
- Original class names still work
- Legacy function calls are redirected
- Existing hooks and filters remain functional

## Security Considerations

- All user inputs are sanitized and validated
- AJAX requests use nonce verification
- Database queries use prepared statements
- Output is properly escaped
- Permissions are checked on every operation

## Performance Optimizations

- Database queries are optimized with proper indexing
- Large datasets are paginated (100 items max)
- Cleanup routines prevent table bloat
- Efficient caching of user permissions
- Minimal JavaScript footprint

## Future Enhancements

Potential improvements for future versions:
- Bulk approve/reject actions
- Advanced filtering and search
- Custom approval workflows
- Integration with other moderation tools
- Detailed analytics and reporting
