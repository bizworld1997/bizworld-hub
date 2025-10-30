
    <?php 

    /* Start Final Assessment Actions */
    global $wpdb;
    $assessment_name = get_the_title($assessment_id); 
    $classrooms = get_current_user_school_classrooms();
    $bzw_ajax_nonce = wp_create_nonce( "bzw_nonce" );
    $manage_assessment_classrooms_nonce = wp_create_nonce('manage_assessment_classrooms_nonce');
    $assessment_edit_nonce = wp_create_nonce('assessment_edit_nonce');
    $assessment_enable_nonce = wp_create_nonce('assessment_enable_nonce');
    ob_start();
    include BZW_THEME_PATH . 'template-parts/preloader.php';
    $preloader = ob_get_clean();
    ?>	
    <!-- Start View Assessment -->
    <a href="#bizworld-quiz-content-<?php echo esc_attr($assessment_id); ?>" 
        data-balloon-pos="up"
        class="assessment-action"
        data-balloon="<?php esc_attr_e('Preview This Assessment', 'bzw-theme'); ?>"
        id="see-final-quiz" target="_blank">
        <span class="bb-icon-l bb-icon-eye"></span>
    </a>
    <div id="bizworld-quiz-content-<?php echo esc_attr($assessment_id); ?>" class="bizworld-quiz-content mfp-with-anim mfp-hide white-popup">
        <header id="quiz-title"><?php echo esc_html(get_the_title($assessment_id)); ?></header>
        <div class="see-final-quiz-head">
            <div class="quiz-permalink"><?php _e('You can access the Quiz page from ', 'bzw-theme')?><a href="<?php esc_attr_e(get_permalink($assessment_id)) ?>" class="see-final-quiz" target="_blank"><?php _e('here', 'bzw-theme'); ?></a></div>
            <button 							
                data-balloon-pos="up"
                data-balloon="<?php esc_attr_e('Print Final Quiz content to a PDF file', 'bzw-theme'); ?>"
                data-final_quiz="<?php esc_attr_e($assessment_id); ?>"
                data-security="<?php esc_attr_e($bzw_ajax_nonce); ?>"
                class="print_pdf">
                <?php _e('PDF')?>
                <i class="bb-icon-l bb-icon-file-pdf"></i>
            </button>
        </div>
        <div class="popup-scroll">
        <?php  

        $assessment_id_questions = learndash_get_quiz_questions($assessment_id);

        foreach ($assessment_id_questions as $assessment_id_question) {
            $question_id = learndash_get_question_post_by_pro_id($assessment_id_question);

            // Get the post object for the question
            $question_post = get_post($question_id);

            // Check if the post object exists
            if ($question_post) {
                // Get the title and content of the question
                $question_title = esc_html($question_post->post_title);
                $question_content = apply_filters('the_content', $question_post->post_content);

                echo '<div class="question-container">';
                // Output or use the title and content as needed
                echo '<h2>' . $question_title . '</h2>';
                // echo '<div class="question_title">' . $question_content . '</div>';

                echo '<ul>';
            
                // Fetch question data from the database
                $question_data = $wpdb->get_row(
                    $wpdb->prepare(
                        "
                        SELECT *
                        FROM {$wpdb->prefix}learndash_pro_quiz_question
                        WHERE id = %d
                        ",
                        $assessment_id_question
                    ),
                    ARRAY_A
                );

                $question_answers = array();

                if (empty($question_data)) {
                    // Exit when no data is found
                    return;
                }
            
                $answer_data = maybe_unserialize($question_data['answer_data']);
            
                if (!empty($answer_data)) {
                    foreach ($answer_data as $answer_object) {
                        if (!$answer_object instanceof WpProQuiz_Model_AnswerTypes) {
                            continue;
                        }					
                        $question_answer = $answer_object->getAnswer();

                        if( $answer_object->isCorrect() ){ ?>
                        <li class="correct_answer">
                            <?php echo $question_answer;?>
                        </li>
                        <?php }
                        else{ ?>
                            <li>
                            <?php echo $question_answer; ?>
                            </li>
                        <?php 
                        }
                    }
                    
                }
                echo '</ul>';
                echo '</div>';

            }
        }
    
        ?>
        
        </div>
    </div>
    <!-- End View Assessment -->

    <!-- Start Print Assessment -->
    <div class="assessment-pdf-print">
        <button 
            data-balloon-pos="up" 
            data-balloon="<?php esc_attr_e('Print Assessment content to a PDF file', 'bzw-theme'); ?>" 
            data-final_quiz="<?php echo esc_attr($assessment_id); ?>" 
            data-security="<?php echo esc_attr($bzw_ajax_nonce); ?>" 
            class="print_pdf">
            <?php _e('PDF'); ?> 
            <i class="bb-icon-l bb-icon-file-pdf"></i>
        </button>
    </div>
    <!-- End Print Assessment -->

    <!-- Start Enable Assessment -->
    <?php if(is_post_assessment_quiz($assessment_id)) : 
        $enable_meta = get_post_meta($assessment_id, 'final_quiz_enable_' . $group_id, true);
         ?>
    <div class="toggle-btn <?php echo $enable_meta == 'yes' ? 'active' : ''; ?>"
        type="button" 
        id="update-assessment-status"
        data-bp-tooltip-pos="up"
        data-security="<?php echo esc_attr($assessment_enable_nonce); ?>"
        data-assessment-id="<?php echo esc_attr($assessment_id); ?>"
        data-group-id="<?php echo esc_attr($group_id); ?>"
        data-bp-tooltip="<?php echo $enable_meta == 'yes' ? esc_attr__('Disable this Assessment', 'bzw-theme') : esc_attr__('Enable this Assessment', 'bzw-theme'); ?>"
        data-meta-value="<?php echo $enable_meta == 'yes' ? 'yes' : 'no'; ?>"
        title="<?php echo $enable_meta == 'yes' ? esc_attr__('Disable', 'bzw-theme') : esc_attr__('Enable', 'bzw-theme'); ?>"
    >
        <input type="checkbox" class="cb-value" <?php echo $enable_meta == 'yes' ? 'checked' : ''; ?> />
        <span class="round-btn"></span>
    </div>
    <?php endif;  ?>
    <!-- End Enable Assessment -->

    
