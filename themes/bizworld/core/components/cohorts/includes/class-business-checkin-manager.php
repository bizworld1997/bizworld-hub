<?php
/**
 * Quiz Manager Class
 * Handles quiz-related functionality including AJAX operations
 *
 * @package BizWorld
 */

if (!defined('ABSPATH')) {
    exit;
}

// Use TCPDF from LearnDash LMS plugin (which is already installed)
require_once WP_PLUGIN_DIR . '/sfwd-lms/includes/lib/tcpdf/tcpdf.php';

class BZW_Quiz_Manager {
    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Get instance of this class
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Add AJAX handlers
        add_action('wp_ajax_toggle_quiz_status', array($this, 'handle_quiz_status_toggle'));
        add_action('wp_ajax_get_quiz_results', array($this, 'handle_get_quiz_results'));
        add_action('wp_ajax_generate_quiz_pdf', array($this, 'handle_generate_quiz_pdf'));
        
        // Add access control hooks
        add_filter('learndash_quiz_access_redirect', array($this, 'check_disabled_quiz_access'), 10, 3);
        add_action('wp', array($this, 'block_disabled_quiz_processing'), 5);
        add_filter('buddyboss_learndash_content', array($this, 'block_disabled_quiz_content'), 9999, 2);
        add_filter('the_content', array($this, 'block_disabled_quiz_content_general'), 9999);
        add_action('wp_ajax_nopriv_learndash_quiz_ajax', array($this, 'block_disabled_quiz_ajax'), 1);
        add_action('wp_ajax_learndash_quiz_ajax', array($this, 'block_disabled_quiz_ajax'), 1);
    }

    /**
     * Check disabled quiz access via LearnDash redirect
     */
    public function check_disabled_quiz_access($access_redirect, $quiz_id, $user_id) {
        if (current_user_can('manage_options')) {
            return $access_redirect;
        }
        
        if (get_post_meta($quiz_id, '_quiz_disabled_for_users', true) === '1') {
            $course_id = function_exists('learndash_get_course_id') ? learndash_get_course_id($quiz_id) : null;
            $redirect_url = $course_id ? get_permalink($course_id) : home_url();
            
            return array(
                'redirect' => true,
                'message' => __('This quiz is temporarily unavailable. We\'ll have it back up and running soon!', 'bzw-theme'),
                'url' => $redirect_url
            );
        }
        
        return $access_redirect;
    }

    /**
     * Block quiz processing and submissions
     */
    public function block_disabled_quiz_processing() {
        if (!is_admin() && !current_user_can('manage_options')) {
            if (isset($_POST['quiz_id']) || isset($_GET['quiz_id'])) {
                $quiz_id = isset($_POST['quiz_id']) ? intval($_POST['quiz_id']) : intval($_GET['quiz_id']);
                if (get_post_meta($quiz_id, '_quiz_disabled_for_users', true) === '1') {
                    wp_die(__('This quiz is currently unavailable.', 'bzw-theme'), __('Quiz Unavailable', 'bzw-theme'), array('response' => 403));
                }
            }
        }
    }

    /**
     * Block quiz content and show message (for BuddyBoss LearnDash)
     */
    public function block_disabled_quiz_content($content, $post) {
        if ($post->post_type === 'sfwd-quiz' && !is_admin() && !current_user_can('manage_options')) {
            if (get_post_meta($post->ID, '_quiz_disabled_for_users', true) === '1') {
                return $this->get_unavailable_quiz_content($post->ID);
            }
        }
        return $content;
    }

    /**
     * Block quiz content and show message (general content filter)
     */
    public function block_disabled_quiz_content_general($content) {
        if (is_singular('sfwd-quiz') && !is_admin() && !current_user_can('manage_options')) {
            $quiz_id = get_the_ID();
            if ($quiz_id && get_post_meta($quiz_id, '_quiz_disabled_for_users', true) === '1') {
                return $this->get_unavailable_quiz_content($quiz_id);
            }
        }
        return $content;
    }

    /**
     * Get unavailable quiz content HTML
     */
    private function get_unavailable_quiz_content($quiz_id) {
        // Remove all quiz functionality
        remove_all_actions('learndash_quiz_before');
        remove_all_actions('learndash_quiz_after');
        remove_all_filters('learndash_quiz_content');
        
        ob_start();
        ?>
        <div class="learndash-wrapper">
            <div class="learndash-course-content">
                <div class="bzw-quiz-unavailable">
                    <div class="bzw-quiz-unavailable-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M8 12h8"/>
                        </svg>
                    </div>
                    <h2><?php _e('Quiz Temporarily Unavailable', 'bzw-theme'); ?></h2>
                    <p><?php _e('This quiz is currently being updated. While we get it ready, feel free to explore other sections of your course or review previous lessons. We\'ll have it back up shortly!', 'bzw-theme'); ?></p>
                    <?php
                    $course_id = function_exists('learndash_get_course_id') ? learndash_get_course_id($quiz_id) : null;
                    if ($course_id) {
                        ?>
                        <div class="bzw-quiz-unavailable-actions">
                            <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="bzw-btn bzw-btn-primary">
                                <?php _e('Return to Course', 'bzw-theme'); ?>
                            </a>
                        </div>
                        <?php
                    }
                    ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Block AJAX quiz requests
     */
    public function block_disabled_quiz_ajax() {
        if (!current_user_can('manage_options') && isset($_POST['quiz_id'])) {
            $quiz_id = intval($_POST['quiz_id']);
            if (get_post_meta($quiz_id, '_quiz_disabled_for_users', true) === '1') {
                wp_send_json_error(array(
                    'message' => __('This quiz is temporarily unavailable. Please check back soon!', 'bzw-theme')
                ));
            }
        }
    }

    /**
     * Handle quiz status toggle AJAX request
     */
    public function handle_quiz_status_toggle() {
        // Verify nonce and check permissions (admin or business coach)
        if (!wp_verify_nonce($_POST['nonce'], 'quiz_toggle_nonce') || 
            (!current_user_can('manage_options') && !$this->is_business_coach())) {
            wp_send_json_error(array('message' => 'Unauthorized'));
            return;
        }
        
        $quiz_id = intval($_POST['quiz_id']);
        $status = sanitize_text_field($_POST['status']);
        
        // Update quiz status meta
        $result = update_post_meta($quiz_id, '_quiz_disabled_for_users', $status === 'disabled' ? '1' : '0');
        
        if ($result) {
            wp_send_json_success(array(
                'status' => $status,
                'message' => sprintf('Quiz status updated to: %s', $status)
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to update quiz status'));
        }
    }
    
    /**
     * Check if current user is a business coach
     */
    private function is_business_coach() {
        $user_id = get_current_user_id();
        
        // Check for custom role
        if (user_can($user_id, 'business_coach')) {
            return true;
        }
        
        // Check for user meta that might indicate business coach
        $user_type = get_user_meta($user_id, 'user_type', true);
        if ($user_type === 'business_coach') {
            return true;
        }
        
        // Check BuddyPress profile type if available
        if (function_exists('bp_get_member_type') && bp_get_member_type($user_id) === 'business-coach') {
            return true;
        }
        
        // Additional check for educators/mentors who might also be business coaches
        if (user_can($user_id, 'educator') || user_can($user_id, 'mentor')) {
            $is_business_coach = get_user_meta($user_id, 'is_business_coach', true);
            if ($is_business_coach === 'yes' || $is_business_coach === '1') {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Handle get quiz results AJAX request
     */
    public function handle_get_quiz_results() {
        // Verify nonce and permissions (admin, educator, or business coach role)
        if (!wp_verify_nonce($_POST['nonce'], 'bzw_business_admin_nonce') || 
            (!current_user_can('manage_options') && !current_user_can('educator') && !$this->is_business_coach())) {
            wp_send_json_error(array('message' => 'Unauthorized'));
            return;
        }
        
        $quiz_id = intval($_POST['quiz_id']);
        
        // Check if quiz exists
        $quiz = get_post($quiz_id);
        if (!$quiz || $quiz->post_type !== 'sfwd-quiz') {
            wp_send_json_error(array('message' => 'Quiz not found'));
            return;
        }
        
        // Get quiz content (questions and answers)
        $content = $this->get_quiz_content_for_display($quiz_id);
        
        wp_send_json_success(array(
            'content' => $content
        ));
    }
    
    /**
     * Handle generate quiz PDF AJAX request
     */
    public function handle_generate_quiz_pdf() {
        // Verify nonce and permissions (admin, educator, or business coach role)
        if (!wp_verify_nonce($_POST['nonce'], 'bzw_business_admin_nonce') || 
            (!current_user_can('manage_options') && !current_user_can('educator') && !$this->is_business_coach())) {
            wp_send_json_error(array('message' => 'Unauthorized'));
            return;
        }
        
        $quiz_id = intval($_POST['quiz_id']);
        
        // Check if quiz exists
        $quiz = get_post($quiz_id);
        if (!$quiz || $quiz->post_type !== 'sfwd-quiz') {
            wp_send_json_error(array('message' => 'Quiz not found'));
            return;
        }
        
        // Generate PDF with quiz content
        $pdf_data = $this->generate_quiz_pdf($quiz_id);
        
        if ($pdf_data) {
            wp_send_json_success(array(
                'pdf_data' => $pdf_data,
                'filename' => sanitize_file_name(get_the_title($quiz_id) . '-content-' . date('Y-m-d-His') . '.pdf')
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to generate PDF'));
        }
    }
    
    /**
     * Get quiz content for display - shows questions and answers
     */
    private function get_quiz_content_for_display($quiz_id) {
        $quiz_title = get_the_title($quiz_id);
        $output = '';
        
        // Get the quiz questions using the ProQuiz library if available
        if (class_exists('WpProQuiz_Model_QuizMapper') && class_exists('WpProQuiz_Model_QuestionMapper')) {
            $question_mapper = new WpProQuiz_Model_QuestionMapper();
            
            // Get the LearnDash quiz ID
            $quiz_pro_id = get_post_meta($quiz_id, 'quiz_pro_id', true);
            if (empty($quiz_pro_id)) {
                return '<div class="bzw-quiz-error">Quiz data not found.</div>';
            }
            
            // Get all questions for this quiz
            $questions = $question_mapper->fetchAll($quiz_pro_id);
            
            if (empty($questions)) {
                return '<div class="bzw-quiz-error">No questions found for this quiz.</div>';
            }
            
            $output .= '<div class="bzw-quiz-results-container">';
            $output .= '<div class="bzw-quiz-content">';
            $output .= '<h2>' . esc_html($quiz_title) . '</h2>';
            $output .= '<div class="bzw-quiz-description">' . get_the_content(null, false, $quiz_id) . '</div>';
            
            $output .= '<div class="bzw-quiz-questions">';
            
            foreach ($questions as $index => $question) {
                $question_title = $question->getTitle();
                $question_text = $question->getQuestion();
                $answers = $question->getAnswerData();
                
                $output .= '<div class="bzw-quiz-question">';
                $output .= '<h3>Question ' . ($index + 1) . ': ' . wp_kses_post($question_title) . '</h3>';
                // $output .= '<div class="bzw-quiz-question-text">' . wp_kses_post($question_text) . '</div>';
                
                if (!empty($answers)) {
                    $output .= '<div class="bzw-quiz-answers">';
                    $output .= '<h4>Answer Options:</h4>';
                    $output .= '<ul>';
                    
                    foreach ($answers as $answer) {
                        $is_correct = $answer->isCorrect();
                        $answer_text = $answer->getAnswer();
                        $answer_class = $is_correct ? 'bzw-answer-correct' : 'bzw-answer-incorrect';
                        $answer_icon = $is_correct ? '✓' : '•';
                        
                        $output .= '<li class="' . $answer_class . '">';
                        $output .= '<span class="bzw-answer-indicator">' . $answer_icon . '</span> ';
                        $output .= wp_kses_post($answer_text);
                        $output .= '</li>';
                    }
                    
                    $output .= '</ul>';
                    $output .= '</div>';
                }
                
                $output .= '</div>';
            }
            
            $output .= '</div>'; // .bzw-quiz-questions
            $output .= '</div>'; // .bzw-quiz-content
            $output .= '</div>'; // .bzw-quiz-results-container
            
        } else {
            // Fallback if WpProQuiz classes are not available
            $output .= '<div class="bzw-quiz-results-container">';
            $output .= '<div class="bzw-quiz-content">';
            $output .= '<h2>' . esc_html($quiz_title) . '</h2>';
            $output .= '<div class="bzw-quiz-description">' . get_the_content(null, false, $quiz_id) . '</div>';
            $output .= '<p>Detailed quiz content cannot be displayed. ProQuiz library is not available.</p>';
            $output .= '</div>';
            $output .= '</div>';
        }
        
        return $output;
    }
    
    /**
     * Generate PDF with quiz content
     */
    private function generate_quiz_pdf($quiz_id) {
        // Get quiz content HTML
        $html_content = $this->get_quiz_content_for_pdf($quiz_id);
        
        // Try TCPDF with error handling
        try {
            if (class_exists('TCPDF')) {
                // We're no longer using a directory path since we're not saving the file
                return $this->generate_tcpdf($quiz_id, $html_content, null);
            }
        } catch (Exception $e) {
            error_log('TCPDF Error: ' . $e->getMessage());
            // Continue to fallback
        }
        
        // Fallback: Create HTML as base64 data URI
        $quiz_title = get_the_title($quiz_id);
        
        $full_html = '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>' . esc_html($quiz_title) . '</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 40px;
                    line-height: 1.6;
                    color: #333;
                    background-color: #fff;
                }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
                h1 { 
                    color: #0e0f53; 
                    font-size: 24pt;
                    text-align: center;
                    margin-bottom: 20px;
                    padding-bottom: 10px;
                    border-bottom: 2px solid #0e0f53;
                }
                .quiz-description {
                    margin-bottom: 30px;
                    padding: 15px;
                    border-radius: 8px;
                    font-style: italic;
                    color: #505050;
                }
                .question {
                    margin-bottom: 25px;
                    padding: 15px;
                    border-radius: 8px;
                    page-break-inside: avoid;
                }
                .question h3 {
                    color: #0e0f53;
                    font-size: 14pt;
                    margin-top: 0;
                    margin-bottom: 10px;
                    padding-bottom: 5px;
                    border-bottom: 1px solid #ddd;
                }
                .question-text {
                    margin-bottom: 15px;
                    font-size: 11pt;
                    line-height: 1.5;
                }
                .answer-options {
                    margin-top: 15px;
                    margin-bottom: 10px;
                    font-weight: bold;
                    color: #555;
                }
                .answer-correct {
                    border-left: 4px solid #4CAF50;
                    padding: 10px;
                    margin-bottom: 8px;
                    border-radius: 4px;
                }
                .answer-incorrect {
                    padding: 10px;
                    margin-bottom: 8px;
                    border-radius: 4px;
                }
                .correct-icon {
                    color: #4CAF50;
                    font-weight: bold;
                    margin-right: 8px;
                }
                .incorrect-icon {
                    color: #757575;
                    font-weight: bold;
                    margin-right: 8px;
                }
                .footer {
                    text-align: center;
                    color: #666;
                    font-size: 9pt;
                    margin-top: 30px;
                    border-top: 1px solid #ddd;
                    padding-top: 10px;
                }
                .no-print {
                    text-align: center;
                    margin: 20px 0;
                    padding: 15px;
                    border-radius: 4px;
                    border: 1px solid #90caf9;
                }
            </style>
        </head>
        <body>
            <div class="no-print">
                <p><strong>Save as PDF Instructions:</strong> Use your browser\'s print function (Ctrl+P / Cmd+P) and select "Save as PDF" to download this as a PDF file.</p>
            </div>
            ' . $html_content . '
        </body>
        </html>';
        
        // Return as data URI
        return 'data:text/html;base64,' . base64_encode($full_html);
    }
    
    /**
     * Generate PDF using TCPDF
     */
    private function generate_tcpdf($quiz_id, $html_content, $pdf_dir) {
        $quiz_title = get_the_title($quiz_id);
        
        // Initialize PDF with error handling
        try {
            // Initialize PDF
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            // Set document information
            $pdf->SetCreator(get_bloginfo('name'));
            $pdf->SetTitle($quiz_title . ' - Quiz Content');
            $pdf->SetAuthor(wp_get_current_user()->display_name);
            $pdf->SetSubject('Quiz Content');
            
            // Remove default header/footer
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            
            // Set default monospaced font
            $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
            
            // Set margins
            $pdf->SetMargins(20, 20, 20);
            $pdf->SetAutoPageBreak(true, 25);
            
            // Set image scale factor
            $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
            
            // Set font
            $pdf->SetFont('helvetica', '', 11);
            
            // Add a page
            $pdf->AddPage();
            
            // Write HTML content
            $pdf->writeHTML($html_content, true, false, true, false, '');
            
            // Generate a unique identifier for this PDF
            $filename = sanitize_file_name($quiz_title . '-content-' . date('Y-m-d-His') . '.pdf');
            
            // Instead of saving to a file, return a base64 encoded version of the PDF
            $pdf_content = $pdf->Output('', 'S'); // 'S' returns the PDF as a string
            
            // Return base64 encoded PDF with data URI scheme
            return 'data:application/pdf;base64,' . base64_encode($pdf_content);
        } catch (Exception $e) {
            error_log('TCPDF Generation Error: ' . $e->getMessage());
            // Return false to trigger fallback
            return false;
        }
    }
    
    /**
     * Get quiz content formatted for PDF
     */
    private function get_quiz_content_for_pdf($quiz_id) {
        $quiz_title = get_the_title($quiz_id);
        
        // Add CSS styling for the PDF
        $css = '
        <style>
            h1 {
                color: #0e0f53;
                font-size: 24pt;
                text-align: center;
                margin-bottom: 20px;
                padding-bottom: 10px;
            }
            .quiz-description {
                margin-bottom: 30px;
                padding: 15px;
                border-radius: 8px;
                font-style: italic;
                color: #505050;
            }
            .question {
                margin-bottom: 25px;
                padding: 15px;
                border-radius: 8px;
                page-break-inside: avoid;
            }
            .question h3 {
                color: #0e0f53;
                font-size: 14pt;
                margin-top: 0;
                margin-bottom: 10px;
                padding-bottom: 5px;
                border-bottom: 1px solid #ddd;
            }
            .question-text {
                margin-bottom: 15px;
                font-size: 11pt;
                line-height: 1.5;
            }
            .answer-options {
                margin-top: 15px;
                margin-bottom: 10px;
                font-weight: bold;
                color: #555;
            }
            .answer-correct {
                background-color: green;
                color: white;
                border-left: 4px solid #4CAF50;
                padding: 10px;
                margin-bottom: 8px;
                border-radius: 4px;
            }
            .answer-incorrect {
                padding: 10px;
                margin-bottom: 8px;
                border-radius: 4px;
            }
            .correct-icon {
                color: #4CAF50;
                font-weight: bold;
                margin-right: 8px;
            }
            .incorrect-icon {
                color: #757575;
                font-weight: bold;
                margin-right: 8px;
            }
            .footer {
                text-align: center;
                color: #666;
                font-size: 9pt;
                margin-top: 30px;
                border-top: 1px solid #ddd;
                padding-top: 10px;
            }
        </style>';
        
        $output = $css . '<h1>' . esc_html($quiz_title) . '</h1>';
        
        // Add quiz description
        $quiz_content = get_post_field('post_content', $quiz_id);
        if (!empty($quiz_content)) {
            $output .= '<div class="quiz-description">' . wp_kses_post($quiz_content) . '</div>';
        }
        
        // Get questions if ProQuiz is available
        if (class_exists('WpProQuiz_Model_QuestionMapper')) {
            $question_mapper = new WpProQuiz_Model_QuestionMapper();
            $quiz_pro_id = get_post_meta($quiz_id, 'quiz_pro_id', true);
            
            if (!empty($quiz_pro_id)) {
                $questions = $question_mapper->fetchAll($quiz_pro_id);
                
                foreach ($questions as $index => $question) {
                    $question_title = $question->getTitle();
                    $question_text = $question->getQuestion();
                    $answers = $question->getAnswerData();
                    
                    $output .= '<div class="question">';
                    $output .= '<h3>Question ' . ($index + 1) . ': ' . wp_kses_post($question_title) . '</h3>';
                    // $output .= '<div class="question-text">' . wp_kses_post($question_text) . '</div>';
                    
                    if (!empty($answers)) {
                        // $output .= '<h4 class="answer-options">Answer Options:</h4>';
                        
                    foreach ($answers as $answer) {
                        $is_correct = $answer->isCorrect();
                        $answer_text = $answer->getAnswer();
                        $class = $is_correct ? 'answer-correct' : 'answer-incorrect';
                        $icon_class = $is_correct ? 'correct-icon' : 'incorrect-icon';
                        $icon = $is_correct ? '[CORRECT]' : '[WRONG]';
                        
                        $output .= '<div class="' . $class . '">';
                        $output .= wp_kses_post($answer_text);
                        $output .= '</div>';
                    }

                    }
                    
                    $output .= '</div>';
                }
                
                // Add footer with date
                $output .= '<div class="footer">';
                $output .= 'Generated on ' . date('F j, Y') . ' • ' . get_bloginfo('name');
                $output .= '</div>';
            }
        } else {
            $output .= '<p>Quiz questions cannot be displayed. ProQuiz library is not available.</p>';
        }
        
        return $output;
    }
}

// Initialize the class
BZW_Quiz_Manager::get_instance();