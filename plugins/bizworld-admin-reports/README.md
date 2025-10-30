# BizWorld Admin Reports

A WordPress plugin that provides a reporting dashboard for school groups and profile types.

## Features

- School group reporting with sortable columns
- Profile type statistics per school
- Interactive charts for data visualization
- Clean, responsive design
- Tab-based interface for different report types

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- BuddyBoss Platform
- LearnDash LMS (optional)

## Installation

1. Upload the `bizworld-admin-reports` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Use the shortcode `[biz_admin_reports]` on any page to display the reporting dashboard

## Usage

### Shortcode

```
[biz_admin_reports]
```

### Optional Parameters

```
[biz_admin_reports report_type="schools"]
```

## Development

This plugin uses PSR-4 autoloading and modern PHP practices. To set up the development environment:

1. Run `composer install` in the plugin directory
2. Make sure you have the required dependencies installed

## License

GPL v2 or later
