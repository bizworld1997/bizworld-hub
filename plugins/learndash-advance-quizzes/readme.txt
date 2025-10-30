=== LearnDash Advanced Quizzes ===
Contributors: WooNinjas
Tags: learndash, advanced, quizzes, negative marking, points deduction, jumble, swipe, formula, question timer
Requires at least: 5.1
Tested up to: 5.7
Stable tag: 1.17.8
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Add new question types Swipe/Jumble/Formula, and variety of exciting features to your LearnDash quizzes, such as negative marking, question timer, save/resume quiz state and more.

== Description ==

Add new question types Swipe/Jumble/Formula, and variety of exciting features to your LearnDash quizzes, such as negative marking, question timer, save/resume quiz state and more.

= Prerequisites: =

* WordPress
* LearnDash

= Features: =

* New question types Jumble/Formula/Swipe
* Negative marking or points deduction for submitting incorrect answers
* Allow students to Save/Resume quizzes
* Set time limit for each quiz question
* Option to set max number of times student can save/resume quiz
* Option to set quiz availability to restrict user's to take quiz only on specified date range

== Installation ==

Before installation please make sure you have latest LearnDash plugin installed.

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress

== Frequently Asked Questions ==

= Is it necessary to have LearnDash plugin activated to use this add-on?

Yes, you must have LearnDash plugin enabled to use this add-on

== Change Logs ==

## 1.17.7

- Update: UI updated for Jumble Question

## 1.17.6

- Fix: Resolved warnings on settings and quiz page

## 1.17.5

- Fix: Fixed issue of Drag and Drop question type height issue

## 1.17.4

- Fix: Fixed issue of Mobile responsive design of questions

## 1.17.3

- Fix: Fixed issue of Statistics not recording

## 1.17.2

- Fix: Fixed issue of Quiz not completing with large number of questions

## 1.17.1

- Update: Updated the label for quiz global time limit
- Fix:    Fix license deactivating on translating the plugin name

## 1.17.0

- New: Global individual question time limit for a quiz

## 1.16.7

- Fix: Added missing string in translation

## 1.16.6

- Fix: Email points issue on quiz submit

## 1.16.5

- Fix: audio question type gave access to group leader
- Update: UI of LD ADV quizzes
- Fix: audio backend issues.
- New: added system information tab
- New: added debug log tab

## 1.16.4

- Fixed the license request time issue that can affect website speed.

## 1.16.3

- Fix: Audio grading and points issue.
- Fix: The audio assignments buttons are removed from the result page.
- Fix: The audio assignments buttons download issue.
- Fix: The audio assignments buttons Global positive points issue.
- Fix: The Questions Statistics view issue.
- Fix: The Calculated questions negative points issue.

= 1.16.2 =
- Fix: Made compatible with learndash 4.5.0.2.

= 1.16.1 =
- Fix: Fixed the negative point issue.
- Fix: Fixed the user quiz statistics.
- Fix: Fixed some error notices.

= 1.16.0 =
* New: Added global positive points in quizzes.
* New: Added new audio question types to record audio answers for a question.
* Fix: Fixed the translation issue on the quiz page.
* Fix: Fixed some error notifications.

= 1.15.1 =
* Fix: Fixed the admin side statistics of Drag and Fill questions.
* Fix: Fixed the admin side statistics of Swipe questions.

= 1.15.0 =
* New: Added a new Drag and Fill question type.
* New: Added option to add the first item as an empty option in jumbled question so that end-user must select the answers from the dropdown.
* New: Added the decimal point support in the negative points.
* New: Multiple correct options can be selected in a dropdown.
* New: Added a field where users can add calculation work of a question.
* New: Added global negative marks for each quiz.
* Fix: Fixed the TinyMCE editor data removal on page refresh.
* Fix: Compatibility of the calculated questions with user statistics and Tin Canny reports.
* Fix: Fixed the retry count issue on the retake quiz.

= 1.14.0 =
* New: Added no duplication values option on calculated questions
* New: Added the decimal point support in the negative points
* New: Added more translation strings and added french and Spanish translation files.
* Fix: Fixed the percentage issue on the profile page
* Fix: Fixed the quiz result duplication issue.
* Fix: Removed the “Incorrect” from the overview table.
* Fix: The result should only show Correct & Incorrect.
* Fix: The Learndash default “Time Limit” setting has been fixed.
* Fix: Embedded video on the swipe question issue has been fixed.
* Fix: Fixed the feedback messages.
* Fix: Fixed the Time limit issue when Question Display is set to "All questions at once (or paginated)"
* Fix: Fixed the points in the assessment questions type.
* Fix: Code tweaks and typo updates.

= 1.13.6 =
* Fix: Fixed the license issues.

= 1.13.5 =
* Fix: Fixed a warning message in calculated question type.
* Fix: Fixed the embed code issue with vimeo on the question text.
* Fix: Improvements in the addon license.

= 1.13.4 =
* Fix: Fixed the code clash between the Learndash Quiz Time Limit and Question Time Limit.

= 1.13.3 =
* Fix: Removed the warning sign from the quiz builder.
* Fix: Added the classes on the quiz results i.e. ld-quiz-result-failed, ld-quiz-result and ld-quiz-result-passed.
* Fix: Fixed few notices while saving the advance quiz question types.
* Fix: Fixed 'learndash_quiz_question_free_answers_to_lowercase' action hooks issue.
* New: Added the decimal points on the min and max variable fields of the calculated formula questions.

= 1.13.2 =
* Fix: Quiz builder is compatible with latest LearnDash
* Fix: Removed a deprecated function from the "fill in the blank" question type

= 1.13.1 =
* Fix: Decimal points functionality for calculated Formula questions
* Fix: Calculated Formula Correct/Incorrect feedback messages
* Fix: Javascript code is updated for the Jumbled, Swipe and Calculated Formula question types
* Fix: Javascript error while saving the Fill in the blank questions
* Fix: Display zero points awarded on result page for Not Graded/Full Points essay questions

= 1.13.0 =
* New: Added option to enable/disable negative marking for unanswered questions
* New: Added ld_aq_has_ld_advanced_quiz filter hook to bypass condition to include LD Advanced Quizzes frontend JS
* New: Add option to disable Resume button on finished quizzes
* Fix: Compatibility issues with the latest versions or LearnDash and WordPress

= 1.12.1 =
* Fix: Essay upload causing JS error on LearnDash v3.3.0.3
* Fix: License activation issue

= 1.12.0 =
* New: Swipe control feature
* New: "Quiz Availability" options in quiz settings
* Fix: Chosen options not appearing in statistics for Jumble question type
* Fix: Quiz not working when included through short-code having advanced quiz questions
* Fix: Invalid points calculation "Different points for each answer" option is enabled
* Fix: Last variable options are appearing for each Jumble question variable in statistics
* Fix: Quiz Next button stopped working when included through short-code
* Fix: Question overview table UI issues
* Fix: Save quiz state on changing questions from the Question Overview table
* Fix: Conflicts with LearnDash Retake Quiz addon
* Fix: Swipe answers was not appearing in quiz statistics
* Fix: Swipe answers was not appearing on results page (View Questions)
* Fix: Issues with Swipe question points calculation when different points option activated

= 1.11.0 =
* Fix: Quiz statistics does not getting saved when quiz finished with negative points
* Improvement: Added filter to change "Save/Resume/Next/Save & Next" button texts
* Improvement: Resume on same question where user left after save
* Fix: Jumble Sentence Question points calculation
* Fix: Negative marking for all question types
* Fix: General fixes
* Fix: Swipe question restart button stopped working when question pagination is enabled
* Fix: Added language translation for buttons and texts used on LearnDash Advanced Quizzes front-end

= 1.9 =
* New: Added Option to disable timer for specific quizzes
* Fix: Revamped answer saving module
* Fix: Displayed jumbled, swipe, and calculated answers in statistics
* Fix: Fixed timer issue on plugin installation
* Fix: Fixed LD quiz leaderboard issue
* Fix: Total points were not calculating correctly when on navigating questions

= 1.8 =
* New: Added option to award points for each each answer in jumbled questions
* New: Displayed jumbled question points on questions listing page (back-end question post type page)
* Fix: Fixed quiz timer conflict

= 1.7 =
* Fix: Fixed "You must answer this question" issue on resume

= 1.6 =
* Fix: Fixed correct answer displaying issue with jumbled question type
* Fix: Reformat HTML handling with jumbled question type

= 1.5 =
* New: Added support of square root, cos, sin, tan, abs, exp, log, round, ceil, floor, fmod functions in calculated formula question.
* New: Added option set decimal number support for `calculated formula question type
* New: Added option to restart swiping question on resume
* New: Added option to display save & next button on quiz page
* Fix: Fixed the percentage calculation issues
* Fix: Fixed different points for each answer field saving issues
* Fix: Displayed correct answer on reviewing questions for swipe, jumbled, and calculated question type

= 1.4 =
* Fix: Fixed expired link issue on saving the forms

= 1.3 =
* Fix: Removed the unnecessary js enqueue code
* Fix: Made add-on compatible with LearnDash version 3.1.1
* Fix: Fixed menu plugin option saving issue with french translation
* Fix: UI Tweaks

= 1.2 =
* Fix: Made the add-on compatible with the latest version of the LearnDash
* Fix: Fixed the points scoring issue with Jumbled, Swipe, and Calculated Formula type questions

= 1.1 =
* New: Replaced jumbled question textarea with wp editor
* Fix: Hide the resume quiz button if user doesn't have saved data for the quiz
* Fix: Removed the Resume button if user has already resumed the quiz
* Fix: Moved the save & resume buttons to the top of the quiz
* Fix: Redirected user to the quiz start page on saving the answers
* Fix: Made the saved answers compatible with the LearnDash question grid
* Fix: Made the button style compatible with LearnDash layout
* Fix: Made the add-on compatible with LearnDash quiz random option
* Fix: Made the add-on compatible with LearnDash quiz "Display result after each submitted answer" option
* Fix: Fix question type switching issue with Jumbled, Swiping, and Calculated formula type questions

= 1.0 =
* Initial