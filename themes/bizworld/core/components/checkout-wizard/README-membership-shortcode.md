# BizWorld Membership Table Shortcode

This shortcode displays a user's memberships in schools and classrooms as an interactive table.

## Usage

Add this shortcode to any WordPress page or post:

```
[bzw_membership_table]
```

## Options

The shortcode accepts the following parameters:

- **user_id** - (Optional) The ID of the user to show memberships for. Default: current user
- **show_expired** - (Optional) Whether to show expired memberships. Values: 'yes' or 'no'. Default: 'yes'

## Examples

**Show memberships for current user, including expired:**
```
[bzw_membership_table]
```

**Show memberships for current user, excluding expired:**
```
[bzw_membership_table show_expired="no"]
```

**Show memberships for a specific user (admin only):**
```
[bzw_membership_table user_id="123"]
```

## Features

The membership table includes:

- School and classroom information
- Subscription status (Active, Expiring Soon, Expired)
- Expiration dates
- Days remaining until expiration
- Direct links to school and classroom pages

## Styling

The shortcode includes default styling to match the BizWorld theme. You can override the styles by adding custom CSS to your theme.

## Security

- Non-logged-in users will see a login message
- Users can only see their own memberships unless they have admin privileges
- Admin users can view any user's memberships by specifying the user_id parameter
