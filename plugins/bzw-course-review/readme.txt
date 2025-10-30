=== LearnDash Rating, Review and Feedback ===
Current Version: 2.2.0
Author:  WisdmLabs
Author URI: https://wisdmlabs.com/
Plugin URI: https://wisdmlabs.com/learndash-ratings-reviews-feedback/
Tags: LearnDash Add-on, LearnDash Rating Review and Feedback
Requires at least: 4.8.0
Tested up to: 5.9.2
License: GNU General Public License v2 or later

Tested with LearnDash version: 4.0.2

== Description ==

The LearnDash Review, Rating, and Feedback extension adds a complete, in-house review and rating functionality to your LearnDash website. It eliminates the need to install a separate, external review and rating plugin for WordPress. Users can add comprehensive reviews and send feedback for the courses they have enrolled in, through a quick and easy star-based rating system.

== Installation Guide ==
1. Upon purchasing the LearnDash Rating, Review, and Feedback Extension plugin, an email will be sent to the registered email id, with the download link for the plugin and a purchase receipt id. Download the plugin using the download link.
2. Go to Plugin-> Add New menu in your dashboard and click on the ‘Upload’ tab. Choose the ‘bzw-course-review.zip’ file to be uploaded and click on ‘Install Now’.
3. After the plugin has been installed successfully, click on the Activate Plugin link or activate the LearnDash Rating, Review, and Feedback plugin from your Plugins page.
4. A 'LearnDash RR & F License' sub-menu will be created under Plugins menu in your dashboard. Click on this menu and enter your purchased product's license key. Click on Activate License. If the license is valid, an 'Active' status message will be displayed, else 'Inactive' will be displayed.
5. Upon entering a valid license key, and activating the license, two new menus will be added, called 'Course Reviews' and 'Course Feedback'.

Note : Please do not use plain permalink setting.

== User Guide ==
How do I rate and review the course?
To rate and review the course, go to the main Courses Page. Here you will find a 'Write a Course Review' button which will take you to the rating and review page, where you can rate the course and give a review about it (Note: Make sure rating and review setting is enabled for that course).

How can an administrator view course rating and reviews?
An administrator can view course reviews from the Dashboard -> Course Reviews. This page displays the ratings and reviews of all courses. Course-wise ratings and reviews can also be viewed here.

How can a User view course rating and reviews?
Users can view all the ratings and reviews of the course by clicking on 'See all reviews' link from the main Course Page.

How can an Administrator set up Feedback for Courses?
The Administrator can activate Feedback for all courses from the 'Feedback Settings' tab under 'Course Feedback'. Feedback for individual courses can be activated from the Course Edit Pages.

Can I edit the email template for Feedback notification?
Yes. The email template is completely customizable with relevant shortcodes available in the Feedback Settings tab.

== Features ==
1. A user can give rating and review on the course.
2. A user can view all ratings and reviews of the course.
3. A user can provide feedback on course completion.
4. Admin can approve reviews from the dashboard by publishing that review.
5. Admin can view all reviews from the dashboard (Filter provided for course-wise view)
6. Admin can enable/disable rating and review on any course.
7. Admin can set a condition to allow the user to rate and review on any course.
8. Admin can enable/disable feedback on any course or can set globally.
9. Admin can enable/disable feedback notification, which will be sent to the author of the course.
10. Admin can create and customize an email template for feedback notification.

== Changelog ==

= 2.2.0 =
* Feature: Provided a global setting where the administrator can freely toggle the reviews module for each of the courses.
* Feature: Provided a setting where the user can customize the color of the stars.
* Feature: Provided a setting to control when the ratings for a particular course gets displayed. For e.g., only show ratings after a minimum of 10 people rate a course.
* Feature: Added a shortcode 'rrf_show_ratings' which displays only the stars for a course. This shortcode has course_id as a required attribute and also supports size as an attribute.
* Feature: Provided a setting where the admin can control whether to allow media uploads for reviews.
* Feature: Added a feature to export all reviews on the website in a CSV format.

= 2.1.1 =
* Tweak: Added a filter to change login url in reviews section. 
* Fix: Added double space in Primary Key for table creation.
* Fix: Added fix where the_content was being emptied in an errant condition.
* Fix: Removed flush_rewrite_rules on each init call.
* Fix: Fixed Course Survey dropdown not showing selected value issue.
* Fix: Fixed modal class conflict with BuddyBoss theme when using Analytics code issue.
* Fix: Changed default dropdown value for reviews and star rating display in course edit to on completion.
* Fix: Fixed survey button shown after deletion.
* Fix: Added CSS patch for ratings alignment.
* Fix: Fixed Reminder email spamming issue.
* Fix: Added fix for prompt email not sending in certain conditions.
* Fix: Added fixes to remove PHP Notices.

= 2.1.0 =
* Feature: Ability to upload images and videos for reviews.
* Feature: Ability to upload images for feedback.
* Feature: Introducing Course Surveys where you will be able to ask pointed questions regarding student experiences.
* Feature: Added a feature which automatically triggers the submit review modal after course completion.
* Feature: Added a global setting to enable reviews for all courses.(Note: Course specific setting takes precedence over global setting).
* Feature: Added a new shortcode to show all course reviews on a single page.
* Feature: Added feature to send reminder emails to students to post reviews.
* Fix: Fixed JS error on feedback submission.

= 2.0.1 =
* Feature: Added Support for RTL.
* Fix: Translation Fixes.
* Fix: Course Ratings not showing for some courses with title containing quotes.
* Fix: Course Review section not showing for some courses.

= 2.0.0 =
* Compatibility with WordPress 5.3.2.
* Compatibility with LearnDash 3.1.x.
* Revamped and enhanced UI and UX.
* Added shortcode to display reviews section.
* Added setting to set review location before content, after content or at a custom location using shortcode.
* Ability to edit and delete reviews.
* Revamped reviews section.
* Switched to WordPress-Core coding standards from PSR2.

= 1.2.0 =
* LearnDash 3.0.x Compatibility.
* General Improvements and bug fixes.

= 1.1.2 =
* Improved licensing code.

= 1.0.0 =
* Plugin Released.


== FAQ ==

For how long is a license valid?
Every license is valid for a year from the date of purchase. During this year you will receive free support. After the license expires you can renew the license for a discounted price.

What will happen if my license expires?
If your license expires, you will still be able to use the plugin, but you will not receive any support or updates. To continue receiving support for the plugin, you will need to purchase a new license key.

Is the license valid for more than one site?
Every purchased license is valid for one site. For multiple sites, you will have to purchase additional license keys.

Help! I lost my license key!
In case you have misplaced your purchased product license key, kindly go back and retrieve your purchase receipt id from your mailbox. Use this receipt id to make a support request to retrieve your license key.

How do I contact you for support?
You can direct your support request to us, using the Support form on our website.

Do you have a refund policy?
Yes. we offer refunds requested within 30 days of purchase. However, the refund will be granted only if the plugin does not work on your site and has integration issues, which we are unable to fix, even after support requests have been made.

Kindly refer to https://wisdmlabs.com/learndash-ratings-reviews-feedback/ for additional details.

