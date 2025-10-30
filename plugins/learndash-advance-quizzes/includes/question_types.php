<?php

/**
 * Abort if this file is accessed directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Learndash_Advanced_Question_Types {
	
	/**
     *  Constructor
     */
	public function __construct() {
        
        add_action ( 'init', [ $this, 'new_question_types' ] );
        add_action ( 'wp_ajax_ld_advanced_quiz_admin_quest_types', [ $this, 'quiz_admin_quest_types_html' ] );

        add_action( 'save_post', [$this,'ld_advanced_save_question_meta'],999,1 );
        
    }
    
    function ld_advanced_save_question_meta( $post_id ) {
        global $wpdb;
        
        $post_tvp = get_post_type( $post_id );
        if( trim( $post_tvp ) == 'sfwd-question' ) {

	        $answerType = null;
	        if(isset($_POST['answerType'])) {
		        $answerType = sanitize_text_field( $_POST['answerType'] );
	        }
            $question_pro_id     = (int) get_post_meta( $post_id, 'question_pro_id', true );
            
            $answer_points_activated = $wpdb->get_var( "select answer_points_activated from ".LDLMS_DB::get_table_name( 'quiz_question' )." where id='".$question_pro_id."'" );
            
            switch( $answerType ) {
                case "kwf_blockly" :
                    // set answer to success
                   /*  $answer_data = new WpProQuiz_Model_AnswerTypes();
                    $answer_data->setAnswer('success');
                    $updated_answer_data = maybe_serialize($answer_data);
                    $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set answer_data = '".$updated_answer_data."'  where id='".$question_pro_id."'" ); */

                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', '' );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', [] );
                    update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_options', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_question', array() );
                    update_post_meta( $post_id, '_ld_advanced_swipe_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                    if( $answer_points_activated == "1" ) {
                        $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."'  where id='".$question_pro_id."'" );
                    }
                    break;
                case "kwf_h5p" :
                    // set answer to success
                   /*  $answer_data = new WpProQuiz_Model_AnswerTypes();
                    $answer_data->setAnswer('success');
                    $updated_answer_data = maybe_serialize($answer_data);
                    $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set answer_data = '".$updated_answer_data."'  where id='".$question_pro_id."'" ); */

                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', '' );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', [] );
                    update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_options', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_question', array() );
                    update_post_meta( $post_id, '_ld_advanced_swipe_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                    if( $answer_points_activated == "1" ) {
                        $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."'  where id='".$question_pro_id."'" );
                    }
                    break;
                case "laq_swipe_questions":
                    $ld_advanced_swipe_question   = '';
                    if( isset( $_POST['ld_advanced_swipe_question'] ) ) {
                        $ld_advanced_swipe_question   = $_POST['ld_advanced_swipe_question'];
                    }

                    $ld_advanced_swipe_points   = '';
                    if( isset( $_POST['ld_advanced_swipe_points'] ) ) {
                        $ld_advanced_swipe_points   = $_POST['ld_advanced_swipe_points'];
                    }

                    $ld_advanced_swipe_correct   = '';
                    if( isset( $_POST['ld_advanced_swipe_correct'] ) ) {
                        $ld_advanced_swipe_correct   = $_POST['ld_advanced_swipe_correct'];
                    }

                    $laq_advanced_swipe_attempted   = '';
                    if( isset( $_POST['laq_advanced_swipe_attempted'] ) ) {
                        $laq_advanced_swipe_attempted   = $_POST['laq_advanced_swipe_attempted'];
                    }
                    
                    $data_array = array();
                    $total_pts = 0;
                    if( is_array( $ld_advanced_swipe_question ) && count( $ld_advanced_swipe_question ) > 0 ) {
                        foreach( $ld_advanced_swipe_question as $index=>$scode ) {
                            
                            $points = $ld_advanced_swipe_points[ $index ];
                            $correct = $ld_advanced_swipe_correct[ $index ];
                            $attempted = '';
                            if( isset( $laq_advanced_swipe_attempted[ $index ] ) ) {
                                $attempted = $laq_advanced_swipe_attempted[ $index ];
                            }
                            
                            $total_pts += $points;
                            $data_array[] = [ 'question' => $scode, 'points' => $points, 'correct'=>$correct, 'attempted'=>$attempted ];

                        }
                    }
                    
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', '' );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', [] );
                    update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_options', array() );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_question', array() );
                    update_post_meta( $post_id, '_ld_advanced_swipe_questions', $data_array );
                    update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                    if( $answer_points_activated == "1" ) {
                        $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."'  where id='".$question_pro_id."'" );
                    }
                    break;
                case "laq_jumble_dnd_sentence":
                    $ld_advanced_jumbled_question   = $_POST['ld_advanced_dnd_jumbled_question'];
                    $ld_advanced_shortcode          = $_POST['ld_advanced_shortcode'];
                    $ld_advanced_jumbled_dropdown   = $_POST['ld_advanced_jumbled_question_dropdown'];
                    $ld_advanced_jumbled_points     = $_POST['ld_advanced_jumbled_points'];
                    $ld_advanced_pts_for_each_usage = $_POST['ld_advanced_jumbled_pts_for_each_usage'];
                    $total_pts = 0;
                    $data_array = array();
                    if( is_array( $ld_advanced_shortcode ) && count( $ld_advanced_shortcode ) > 0 ) {
                        foreach( $ld_advanced_shortcode as $index=>$scode ) {
                            $pts_for_each_usage = 'no';
                            $points = $ld_advanced_jumbled_points[ $index ];
                            if( isset( $_POST['ld_advanced_jumbled_pts_for_each_usage_'.$index] ) ) {
                                if( $answer_points_activated == "1" ) {
                                    $used_dropdowns_of_a_type = substr_count( $ld_advanced_jumbled_question, '['.$scode.']' );
                                    if( intval($used_dropdowns_of_a_type) > 0 )
                                        $total_pts += $points;
                                }
                                $pts_for_each_usage = 'yes';
                            } else {
                                $used_dropdowns_of_a_type = substr_count( $ld_advanced_jumbled_question, '['.$scode.']' );
                                if( $answer_points_activated == "1" ) {
                                    $total_pts += ( $points * $used_dropdowns_of_a_type );
                                }
                            }
                            
                            
                            $data_array[] = [ 'code' => sanitize_text_field( $scode ), 'vals' => $ld_advanced_jumbled_dropdown[$index], 'points' => $points, 'pts_for_each_usage'=>$pts_for_each_usage ];
                        }
                    }
                    
                    update_post_meta( $post_id, '_ld_advanced_jumbled_question', '' );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_options', [] );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', $ld_advanced_jumbled_question );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', $data_array );
                    update_post_meta( $post_id, '_ld_advanced_swipe_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                    if( $answer_points_activated == "1" ) {
                        $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."'  where id='".$question_pro_id."'" );
                    }
                    
                    break;
                case "laq_jumbled_sentence":
                    $ld_advanced_jumbled_question   = $_POST['ld_advanced_jumbled_question'];
                    $ld_advanced_shortcode          = $_POST['ld_advanced_shortcode'];
                    $ld_advanced_jumbled_dropdown   = $_POST['ld_advanced_jumbled_question_dropdown'];
                    $ld_advanced_jumbled_points     = $_POST['ld_advanced_jumbled_points'];
                    $ld_advanced_correct_answer     = isset($_POST['ld_advanced_correct_answer'])?$_POST['ld_advanced_correct_answer']:'';
                    $ld_advanced_pts_for_each_usage = isset($_POST['ld_advanced_jumbled_pts_for_each_usage'])?$_POST['ld_advanced_jumbled_pts_for_each_usage']:'';
                    $question_blank_option_value    = isset($_POST['ld_advanced_question_blank_option_value'])?$_POST['ld_advanced_question_blank_option_value']:'';
                    $total_pts = 0;
                    $data_array = array();
                    if( is_array( $ld_advanced_shortcode ) && count( $ld_advanced_shortcode ) > 0 ) {
                        foreach( $ld_advanced_shortcode as $index=>$scode ) {
                            $pts_for_each_usage = 'no';
                            $points = $ld_advanced_jumbled_points[ $index ];
                            if( isset( $_POST['ld_advanced_jumbled_pts_for_each_usage_'.$index] ) ) {
                                if( $answer_points_activated == "1" ) {
                                    $used_dropdowns_of_a_type = substr_count( $ld_advanced_jumbled_question, '['.$scode.']' );
                                    if( intval($used_dropdowns_of_a_type) > 0 )
                                        $total_pts += $points;
                                }
                                $pts_for_each_usage = 'yes';
                            } else {
                                $used_dropdowns_of_a_type = substr_count( $ld_advanced_jumbled_question, '['.$scode.']' );
                                if( $answer_points_activated == "1" ) {
                                    $total_pts += ( $points * $used_dropdowns_of_a_type );
                                }
                            }
                            
                            //$ld_advanced_jumbled_dropdown[$index] = str_replace("\r", '', $ld_advanced_jumbled_dropdown[$index]);
                            $items = explode("\n", $ld_advanced_jumbled_dropdown[$index]);
                            
                            $correct = '';
                            if(!empty( $ld_advanced_correct_answer ) ) {
                                if( is_array( $ld_advanced_correct_answer ) && is_array( $ld_advanced_correct_answer[ $index ] ) )
                                    $correct = implode( '|', $ld_advanced_correct_answer[ $index ]);
                                else {
                                    $correct = [$ld_advanced_correct_answer];
                                }
                            } else if(count($items) > 0){
                                $correct = $items[0];
                            }
                            
                            
                            $data_array[] = [ 'code' => sanitize_text_field( $scode ), 'vals' => $items, 'points' => $points, 'correct'=>$correct, 'pts_for_each_usage'=>$pts_for_each_usage ];
                        }
                    }
                    
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', '' );
                    update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', [] );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_question', $ld_advanced_jumbled_question );
                    update_post_meta( $post_id, '_ld_advanced_jumbled_options', $data_array );
                    update_post_meta( $post_id, '_ld_advanced_swipe_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', array() );
                    update_post_meta( $post_id, '_ld_advanced_question_blank_option_value', $question_blank_option_value );
                    update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                    
                    if( $answer_points_activated == "1" ) {
                        $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."'  where id='".$question_pro_id."'" );
                    }
                    
                    break;
                case "laq_calculated_formula":
                    if( isset( $_POST['ld_advanced_calculated_question'] ) && !empty( $_POST['ld_advanced_calculated_question'] ) ) {
                        $ld_advanced_calculated_question            = $_POST['ld_advanced_calculated_question'];
                        $ld_advanced_calculated_formula             = $_POST['ld_advanced_calculated_formula'];
                        $ld_advanced_calc_variable_text             = $_POST['ld_advanced_calc_variable_text'];
                        $ld_advanced_calc_min_val                   = $_POST['ld_advanced_calc_min_val'];
                        $ld_advanced_calc_max_val                   = $_POST['ld_advanced_calc_max_val'];
                        $ld_advanced_calculated_points              = $_POST['ld_advanced_calculated_points'];
                        $ld_advanced_question_variable_no_duplicate = $_POST['ld_advanced_question_variable_no_duplicate'];
                        
                        $data_array = array();
                        $error_msg = [];
                        $total_pts = 0;
                        if( is_array( $ld_advanced_calculated_question ) && count( $ld_advanced_calculated_question ) > 0 ) {
                            foreach( $ld_advanced_calculated_question as $index=>$quest ) {
                                $formula = $ld_advanced_calculated_formula[ $index ];
                                $text = $ld_advanced_calc_variable_text[ $index ];
                                $min = $ld_advanced_calc_min_val[ $index ];
                                $max = $ld_advanced_calc_max_val[ $index ];
                                $points = $ld_advanced_calculated_points[ $index ];
                                $formula2 = $formula; 
                                try {
                                    foreach( $text as $idx => $t ) {
                                        $variable 	= $text[$idx];
                                        $min_val	= $min[$idx];
                                        $max_val	= $max[$idx];
                                        $curr_val 	= 0;
                                        if( intval( $min_val ) > 0 && intval( $max_val ) > 0 ) {
                                            $curr_val 	= ld_adv_float_rand( $min_val, $max_val );
                                        } elseif( intval( $min_val ) > 0 ) {
                                            $curr_val 	= $min_val;
                                        } elseif( intval( $max_val ) > 0 ) {
                                            $curr_val 	= $max_val;
                                        }
                                        $formula2 	= str_replace( '['.$variable.']', $curr_val, $formula2 );
                                    }
                                    //if(!empty( $formula2 )) 
                                    {
                                        $evaluator = new \Matex\Evaluator();
                                        $correct_ans = $evaluator->execute( $formula2 );
                                    }
                                    
                                } catch(Exception $e) {
                                    $error_msg[] = $e->getMessage(); 
                                }
                                $total_pts += $points;
                                $data_array[] = [ 'question' => $quest, 'formula' => sanitize_text_field( $formula ), 'text' => $text, 'min'=>$min, 'max'=>$max, 'points'=>$points ];
                            }
                        }
                        
                        update_post_meta( $post_id, '_ld_advanced_question_variable_no_duplicate', $ld_advanced_question_variable_no_duplicate );
                        update_option( 'ld_adv_cal_error_msg', $error_msg );

                        update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', '' );
                        update_post_meta( $post_id, '_ld_advanced_dnd_jumbled_options', [] );
                        update_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', $data_array );
                        update_post_meta( $post_id, '_ld_advanced_jumbled_options', array() );
                        update_post_meta( $post_id, '_ld_advanced_jumbled_question', array() );
                        update_post_meta( $post_id, '_ld_advanced_swipe_questions', array() );
                        update_post_meta( $post_id, '_ld_advanced_audio_questions', array() );
                        if( $answer_points_activated == "1" ) {
                            $wpdb->query( "update ".LDLMS_DB::get_table_name( 'quiz_question' )." set points = '".$total_pts."' where id='".$question_pro_id."'" );
                        }
                    }
                    break;

                default: 
                    
                    break;
            }
        }

    }
    function quiz_admin_quest_types_html() {
        
        $tvp        = $_POST['tvp'];
        $post_id    = $_POST['post_id'];
        $post_type  = $_POST['post_type'];
        $results = array();
        switch( $tvp ) {
            /*case 'kwf_blockly':
                $results = get_post_meta( $post_id, '_blockly_path', true );
                break;
             case 'kwf_h5p':
                $results = get_post_meta( $post_id, '_ld_advanced_audio_questions', true );
                break;
            case 'kwf_python':
                $results = get_post_meta( $post_id, '_ld_advanced_audio_questions', true );
                break; */
            case "laq_jumbled_sentence":
                $question = get_post_meta( $post_id, '_ld_advanced_jumbled_question', true );
                $options = get_post_meta( $post_id, '_ld_advanced_jumbled_options', true );
                
                $results = ['question' => $question, 'options' => $options];
                break;
            case "laq_jumble_dnd_sentence":
                $question = get_post_meta( $post_id, '_ld_advanced_dnd_jumbled_question', true );
                $options = get_post_meta(  $post_id, '_ld_advanced_dnd_jumbled_options', true );

                $results = ['question' => $question, 'options' => $options];
                break;
            case 'laq_swipe_questions':
                $results = get_post_meta( $post_id, '_ld_advanced_swipe_questions', true );
                break;
            case 'laq_calculated_formula':
                $results = get_post_meta( $post_id, '_ld_advanced_calculated_formula_questions', true );
                break;
            case 'laq_audio_questions':
                $results = get_post_meta( $post_id, '_ld_advanced_audio_questions', true );
                break;
        }
        wp_send_json( $results );
        exit;
    }

    function new_question_types() {
        global $learndash_question_types;
        $kwf_question_types = array(
            'kwf_blockly' => esc_html__( 'Blockly', 'learndash-advanced-quizzes' ),
            'kwf_h5p' => esc_html__( 'H5P', 'learndash-advanced-quizzes' ),
            'kwf_python' => esc_html__( 'Python', 'learndash-advanced-quizzes' )
        );
        $learndash_question_types = array_merge(array_slice($learndash_question_types, 0, 0), $kwf_question_types, array_slice($learndash_question_types, 0));
        $learndash_question_types['laq_jumbled_sentence'] = __( 'Jumbled Sentence', 'learndash-advanced-quizzes' );
        $learndash_question_types['laq_jumble_dnd_sentence'] = __( 'Drag & Fill', 'learndash-advanced-quizzes' ); 
        $learndash_question_types['laq_swipe_questions'] = __( 'Swipe Questions', 'learndash-advanced-quizzes' );
        $learndash_question_types['laq_calculated_formula'] = __( 'Calculated Formula', 'learndash-advanced-quizzes' );
	    $learndash_question_types['laq_audio_questions'] = __( 'Audio Questions', 'learndash-advanced-quizzes' );
    }
}
new Learndash_Advanced_Question_Types();