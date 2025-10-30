<?php 

/* function course_assessment_screen_content() {
    ?>

   <div class="assessment-section">
      <?php 
      global $wpdb;

      $latest_timestamp = 0;
      $classroom_id = '';
      $user_id = get_current_user_id();
      $user_groups  = learndash_get_users_group_ids($user_id);

      foreach ($user_groups as $group_id) {
         $meta_key = 'learndash_group_' . $group_id . '_enrolled_at';
         $enrolled_at = get_user_meta($user_id, $meta_key, true);

         // Check if the current enrollment timestamp is greater than the latest timestamp
         if ($enrolled_at > $latest_timestamp) {
               $latest_timestamp = $enrolled_at;
               $classroom_id = $group_id;
         }
      }

      $assessments = get_classroom_assessments($classroom_id);

      if(!empty($assessments)){
         foreach($assessments as $assessment){
               $final_quiz_enable = get_post_meta($assessment, 'final_quiz_enable_' . $classroom_id, true);
               if($final_quiz_enable == 'yes' ){
                  $assessmentQuestions = learndash_get_quiz_questions($assessment);
                  $questions_count = count($assessmentQuestions);
                  $user_quiz_has_completed = learndash_user_quiz_has_completed($user_id, $assessment, $course_id );
                  $quiz_has_completed = '';
                  if($user_quiz_has_completed){
                     $quiz_has_completed = 'completed';
                  }
                  ?>                   
                  <a href="<?php esc_attr_e(get_permalink($assessment)) ?>" class="see-final-quiz" target="_blank">
                     <div class="quiz-meta-box <?php esc_attr_e($quiz_has_completed) ?>">
                        <div class="assessment-title"><?php echo esc_html(get_the_title($assessment)); ?></div>
                        <div class="assessment-questions">
                           <?php _e(sprintf('Total questions :  <strong>%s</strong>', $questions_count), 'bzw-theme');  ?>
                        </div>
                     </div>  
                  </a>  
                  <?php 
               }
         }
      }else{ ?>
         <div class="quiz-card">
            <b><?php _e('No Assessment Were founds', 'bzw-theme') ?></b><br>
         </div>
            <?php
      }
      ?>
 
</div>   
   <?php
} */


function course_assessment_screen_content() {
   ?>
   <div class="assessment-section">
       <?php
       $user_id = get_current_user_id();
       $classroom_id = get_student_classroom_for_year($user_id );

       // Get pre and post assessments
       $pre_assessments = get_pre_assessments($classroom_id);
       $post_assessments = get_post_assessments($classroom_id);

       // Function to render assessment block
       function render_assessment_block($assessments, $type) {
           if (!empty($assessments)) {
               ?>
               <div class="<?php echo esc_attr($type); ?>-assessment-container assessment_container">
                   <h3 class="assessment-title"><?php echo ucfirst($type) . ' '; ?><?php _e('Assessment', 'bzw-theme'); ?></h3>
                   <?php
                   foreach ($assessments as $assessment) {
                       $assessment_id = $assessment['id'];
                       $user_quiz_has_completed = learndash_user_quiz_has_completed(get_current_user_id(), $assessment_id);
                       $completed_class = $user_quiz_has_completed ? 'completed' : '';
                       ?>
                       <a href="<?php echo esc_url(get_permalink($assessment_id)); ?>" class="see-final-quiz" target="_blank">
                           <div class="quiz-meta-box <?php echo esc_attr($completed_class); ?>">
                               <div class="assessment-title"><?php echo esc_html($assessment['title']); ?></div>
                               <div class="assessment-questions">
                                   <?php printf(__('Total questions: <strong>%s</strong>', 'bzw-theme'), $assessment['total_questions']); ?>
                               </div>
                               <div class="assessment-program">
                                   <?php printf(__('Program: <strong>%s</strong>', 'bzw-theme'), $assessment['program']); ?>
                               </div>
                               <div class="assessment-grade">
                                   <?php printf(__('Grade: <strong>%s</strong>', 'bzw-theme'), $assessment['grade']); ?>
                               </div>
                           </div>
                       </a>
                       <?php
                   }
                   ?>
               </div>
               <?php
           }
       }

       // Render pre and post assessments
       render_assessment_block($pre_assessments, 'pre');
       render_assessment_block($post_assessments, 'post');

       // Display message if no assessments found
       if (empty($pre_assessments) && empty($post_assessments)) {
           ?>
           <div class="quiz-card">
               <b><?php _e('No Assessments Were Found', 'bzw-theme'); ?></b>
           </div>
           <?php
       }
       ?>
   </div>
   <?php
}