<?php

// Inline CSS
echo '
<style>
.ld-heading-with-icon {
    display: flex;
    align-items: center;
    gap: 2px;
    line-height: 1;
    font-weight: bold !important;
    letter-spacing: normal !important;
}
.custom-icon {
    width: 30px;
    height: 30px;
    display: inline-block;
    transform: translate(0, -4%);
}

.program-learn-wrapper {
    display: flex;
    flex-wrap: wrap;
    gap: 30px;
    margin-top: 30px;
}
.program-content {
    flex: 2 1 60%;
}
.learning-objectives {
    flex: 1 1 35%;
    background: #f4f4f4;
    border-radius: 12px;
    padding: 20px;
}
.learning-objectives h2 {
    font-size: 20px;
    margin-bottom: 10px;
}
.learning-objectives h4 {
    color: orange;
    font-size: 16px;
    margin-bottom: 15px;
}
.learning-objectives ul {
    list-style: none;
    padding: 0;
}
.learning-objectives li {
    margin-bottom: 10px;
    position: relative;
    padding-left: 25px;
}
.learning-objectives li::before {
    content: "\2713";
    position: absolute;
    left: 0;
    color: orange;
    font-weight: bold;
}
</style>';

// ... all your PHP logic remains unchanged until the section below

if ( $has_course_content && $show_course_content ) :
?>

<div class="program-learn-wrapper">
  <!-- Program Content -->
  <div class="program-content">
    <div class="ld-item-list ld-lesson-list">
      <div class="ld-section-heading">
        <h2 class="ld-heading-with-icon">
          <span class="custom-icon" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none">
              <circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="2"/>
              <circle cx="12" cy="12" r="3" fill="currentColor"/>
            </svg>
          </span>
          <?php _e('Program Content', 'bzw-theme'); ?>
        </h2>
      </div>

      <?php learndash_get_template_part(
        'course/listing.php',
        array(
          'course_id' => $course_id,
          'user_id' => $user_id,
          'lessons' => $lessons,
          'lesson_topics' => @$lesson_topics,
          'quizzes' => $quizzes,
          'has_access' => $has_access,
          'course_pager_results' => $course_pager_results,
          'lesson_progression_enabled' => $lesson_progression_enabled,
        ),
        true
      ); ?>
    </div>
  </div>

  <!-- What You'll Learn -->
  <div class="learning-objectives">
    <h2><?php _e("What You'll Learn", "bzw-theme"); ?></h2>
    <h4><?php _e("Get Ready To", "bzw-theme"); ?></h4>
    <ul>
      <li>Discover the difference between products and services</li>
      <li>Learn how to spot problems and fix them</li>
      <li>Turn hobbies into a business idea</li>
    </ul>
  </div>
</div>

<?php endif; ?>

<?php
// Continue the rest of your template unchanged...
?>
