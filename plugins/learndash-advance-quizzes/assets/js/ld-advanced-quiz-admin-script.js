(function ($) {
    'use strict';
    $(document).ready(function () {
        
        if ( jQuery( 'body.wp-admin.edit-php.post-type-sfwd-audios form#posts-filter' ).length ) {
            
            if ( jQuery( 'form#posts-filter button.audio_approve_single' ).length ) {
                jQuery( 'form#posts-filter button.audio_approve_single' ).on( 'click', function( e ) {
                    e.preventDefault();
                    
                    var audio_id = jQuery( this ).attr( 'id' ).replace( 'audio_approve_', '' );
                    
                    //console.log('audio_id:'+audio_id)
                    if ( ( typeof audio_id !== 'undefined' ) && ( audio_id != '' ) ) {
                        if ( jQuery( 'form#posts-filter input#cb-select-' + audio_id ).length ) {
                            jQuery( 'form#posts-filter input#cb-select-' + audio_id ).prop( 'checked', true );
                        }
                        if ( jQuery( 'form#posts-filter select#bulk-action-selector-top' ).length ) {
                            jQuery( 'form#posts-filter select#bulk-action-selector-top' ).val( 'approve_audio' );
                        }
                        jQuery( 'form#posts-filter input#doaction' ).trigger( 'click' );
                    }
                } );
            }
    
            // Hook into the points input 'change' event and set a data attribute so we know which fields changed.
            if ( jQuery( 'form#posts-filter input.learndash-award-points' ).length ) {
                jQuery( 'form#posts-filter input.learndash-award-points' ).on( 'change', function( e ) {
                    jQuery( e.currentTarget ).attr( 'data-learndash-input-changed', '1' );
                } );
            }
    
            // On the "Filter" click we disable all points input fields to prevent loading the GET variables.
            jQuery( 'form#posts-filter input#post-query-submit' ).on( 'submit', function( e ) {
                jQuery( 'form#posts-filter input.learndash-award-points' ).attr( 'disabled', true );
            } );
    
            jQuery( 'form#posts-filter input#doaction, form#posts-filter input#doaction2' ).on( 'submit', function( e ) {
                // On submit disabled all points input fields.
                jQuery( 'form#posts-filter input.learndash-award-points' ).attr( 'disabled', true );
    
                // Then just enable the fields changed.
                jQuery( 'form#posts-filter input.learndash-award-points[data-learndash-input-changed="1"]' ).attr( 'disabled', false );
            } );
        }
        
        function load_corret_ddl($this) {
            var correct_ddl = $($this).parent().parent().find('#ld_advanced_correct_answer');

            var str = $($this).val();
            var results = str.split("\n");

            correct_ddl.empty();
            $.each(results, function (index, element) {
                if (element != '')
                    correct_ddl.append('<option value="' + element + '">' + element + '</option>');
            });
        }

        function ld_adv_remove_tinymce(id) {
            if (id != '')
                tinymce.remove('#' + id);
        }

        function add_sub_item($this) {

            var index = $($this).data('index');
            var parent_div = $($this).parent().parent().parent().find('.ld_advanced_tablebody');

            var html_lists = '';
            html_lists += '<div class="rTableRow">';

            html_lists += '<div class="rTableCell" style="width: 50%;">';
            html_lists += '<input type="text" value="" size="11" name="ld_advanced_calc_variable_text[' + index + '][]" id="ld_advanced_calc_variable_text" />';
            html_lists += '</div>';

            html_lists += '<div class="rTableCell" style="width: 20%;">';
            html_lists += '<input type="number" min="0" step="' + LDAdvancedQuizVars.variable_decimal_points_limit + '" value="0" size="6" name="ld_advanced_calc_min_val[' + index + '][]" class="ld_advanced_calc_min_val" id="ld_advanced_calc_min_val" />';
            html_lists += '</div>';

            html_lists += '<div class="rTableCell" style="width: 20%;">';
            html_lists += '<input type="number" min="0" step="' + LDAdvancedQuizVars.variable_decimal_points_limit + '" value="0" size="6" name="ld_advanced_calc_max_val[' + index + '][]" class="ld_advanced_calc_max_val" id="ld_advanced_calc_max_val" />';
            html_lists += '</div>';
            html_lists += '<div class="rTableCell" style="width: 10%;text-align:center;"><a href="javascript:;" class="ld_adv_calc_btn_delete"><i class="fas fa-trash"></i></a></div>';
            html_lists += '</div>';

            $($this).parent().parent().parent().find('.ld_advanced_tablebody').append(html_lists);

            $('.ld_adv_calc_btn_delete').on('click', function () {
                $(this).parent().parent().remove();
            });
        }

        $('#wpProQuiz_answerPointsActivated input[type=checkbox]').on('change', function () {
            var pts_activated = $(this).prop('checked');
            if (pts_activated == true) {
                $('.wpProQuiz_do_not_award_points_for_each_usage').css('display', 'block');
            } else {
                $('.wpProQuiz_do_not_award_points_for_each_usage').css('display', 'none');
            }
        });

        $('#learndash_question_type input[name=answerType]').on('click', function () {
            var answerType = $(this).val();
            switch (answerType) {
                case "kwf_blockly":
                    $('.kwf_blockly').css('display', 'block');
                    $('#learndash_question_answers').css('display', 'none'); //hide answer (should be filled by default)
                    $('.laq_jumble_dnd_sentence').css('display', 'none');                   
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "kwf_h5p":
                    $('.kwf_h5p').css('display', 'block');
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "kwf_python":
                    $('.kwf_python').css('display', 'block');
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    break;
                case "laq_jumbled_sentence":
                    $('.laq_jumbled_sentence').css('display', 'block');
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "laq_jumble_dnd_sentence":
                    $('.laq_jumbled_sentence').css('display', 'none');
                    $('.laq_jumble_dnd_sentence').css('display', 'block');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "laq_swipe_questions":
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_jumbled_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'block');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "laq_calculated_formula":
                    $('.laq_calculated_formula').css('display', 'block');
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_jumbled_sentence').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'block');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                case "laq_audio_questions":
                    $('.laq_audio_questions').css('display', 'block');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_jumbled_sentence').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
                default:
                    $('.laq_jumble_dnd_sentence').css('display', 'none');
                    $('.laq_swipe_questions').css('display', 'none');
                    $('.laq_jumbled_sentence').css('display', 'none');
                    $('.laq_calculated_formula').css('display', 'none');
                    $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    $('.laq_audio_questions').css('display', 'none');
                    $('.kwf_blockly').css('display', 'none');
                    $('.kwf_h5p').css('display', 'none');
                    $('.kwf_python').css('display', 'none');
                    break;
            }
        });

        var LAQ_Admin = {
            init: function () {
                if (LDAdvancedQuizVars.post_type == 'sfwd-question') {
                    this.load_jumbled_question();
                    this.laq_jumble_dnd_question();
                    this.load_swipe_question();
                    this.load_calculated_formulas_question();
                    this.load_audio_question();
                    this.load_blockly_question();

                    $('form[name="post"]').on('submit', function () {
                        var answerType = $(this).find('input[name=answerType]:checked').val();

                        if (answerType == 'laq_jumbled_sentence') {
                            $(this).find('.ld_advanced_jumbled_question_message').html('');

                            if (
                                $(this).find('.ld_jumbled_advanced_shortcode').length == 0 ||
                                $(this).find('.ld_advanced_jumbled_question_dropdown').length == 0 ||
                                $(this).find('.ld_advanced_jumbled_correct_answer').length == 0
                            ) {
                                $(this).find('.ld_advanced_jumbled_question_message').css('color', 'red').html('Enter atleast one jumbled question before save.');
                                return false;
                            }
                            var is_empty = false;
                            var content = tinymce.get('ld_advanced_jumbled_question').getContent();
                            var is_shortcode_not_used = true;

                            $(this).find('.ld_jumbled_advanced_shortcode').each(function (index) {
                                if ($(this).val() == '') {
                                    $(this).css('border', '1px solid #f00');
                                    is_empty = true;

                                } else {
                                    $(this).css('border', '1px solid #8C8F94');
                                    if (content.indexOf("[" + $(this).val().trim() + "]") > 0) {
                                        is_shortcode_not_used = false;
                                    }
                                }
                            });
                            $(this).find('.ld_advanced_jumbled_question_dropdown').each(function (index) {
                                if ($(this).val() == '') {
                                    is_empty = true;
                                    $(this).css('border', '1px solid #f00');
                                } else {
                                    $(this).css('border', '1px solid #8C8F94');
                                }
                            });
                            $(this).find('.ld_advanced_jumbled_correct_answer').each(function (index) {
                                if ($(this).val() == '') {
                                    $(this).css('border', '1px solid #f00');
                                    is_empty = true;
                                } else {
                                    $(this).css('border', '1px solid #8C8F94');
                                }
                            });
                            if (is_empty) {
                                $(this).find('.ld_advanced_jumbled_question_message').css('color', 'red').html('Please, fill question fields before hitting the save/update button.');
                                return false;
                            }
                            else {
                                if (is_shortcode_not_used) {
                                    $(this).find('.ld_advanced_jumbled_question_message').css('color', 'red').html('Please, use the jumbled question shortcode in question atleast once before hitting the save/update button.');
                                    return false;
                                }
                                return true;
                            }
                        } else if (answerType == 'laq_jumble_dnd_sentence') {
                            $(this).find('.ld_advanced_dnd_question_message').html('');

                            if (
                                $(this).find('.ld_dnd_advanced_shortcode').length == 0 ||
                                $(this).find('.ld_advanced_jumbled_question_dropdown').length == 0
                            ) {
                                $(this).find('.ld_advanced_dnd_question_message').css('color', 'red').html('Enter atleast one drag and fill question before save.');
                                return false;
                            }
                            var is_empty = false;
                            var content = tinymce.get('ld_advanced_dnd_jumbled_question').getContent();
                            var is_shortcode_not_used = true;

                            $(this).find('.ld_dnd_advanced_shortcode').each(function (index) {
                                if ($(this).val() == '') {
                                    $(this).css('border', '1px solid #f00');
                                    is_empty = true;
                                } else {
                                    $(this).css('border', '1px solid #8C8F94');
                                    if (content.indexOf("[" + $(this).val().trim() + "]") > 0) {
                                        is_shortcode_not_used = false;
                                    }
                                }
                            });
                            $(this).find('.ld_advanced_jumbled_question_dropdown').each(function (index) {
                                if ($(this).val() == '') {
                                    is_empty = true;
                                    $(this).css('border', '1px solid #f00');
                                } else {
                                    $(this).css('border', '1px solid #8C8F94');
                                }
                            });

                            if (is_empty) {
                                $(this).find('.ld_advanced_dnd_question_message').css('color', 'red').html('Please, fill the drag and fill question fields before hitting the save/update button.');
                                return false;
                            }
                            else {
                                if (is_shortcode_not_used) {
                                    $(this).find('.ld_advanced_dnd_question_message').css('color', 'red').html('Please, use the drag and fill question shortcode in question atleast once before hitting the save/update button.');
                                    return false;
                                }
                                return true;
                            }
                        }

                    });
                    $('#ld_adv_btn_add_new_variable').on('click', function () {
                        var html_body = '<div class="rTableRow">';
                        html_body += '<div class="rTableCell" style="width: 45%;"><input type="text" placeholder="Shortcode" value="" class="ld_jumbled_advanced_shortcode" size="15" name="ld_advanced_shortcode[]" id="ld_advanced_shortcode" />';

                        var visible = 'none';
                        if ($('input[name=answerPointsActivated]').prop('checked'))
                            visible = 'block';

                        var correct_ddls = $('.ld_advanced_jumbled_correct_answer').length;

                        html_body += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>' + LDAdvancedQuizVars.points_label + '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_jumbled_points[]" value="0"></label></div>';
                        html_body += '</div>';
                        html_body += '<div class="rTableCell" style="width: 45%;"><textarea placeholder="Values" class="ld_advanced_jumbled_question_dropdown" id="ld_advanced_jumbled_question_dropdown" name="ld_advanced_jumbled_question_dropdown[]" cols="20" rows="4"></textarea></div>';
                        html_body += '<div class="rTableCell" style="width: 10%; text-align:center"><a href="javascript:;" class="ld_adv_btn_delete"><i class="fas fa-trash"></i></a></div>';
                        html_body += '<div class="rTableCell" style="width: 100%;"><label>';
                        html_body += LDAdvancedQuizVars.correct_label + ' : <select class="ld_advanced_jumbled_correct_answer" multiple="multiple" size="2" id="ld_advanced_correct_answer" name="ld_advanced_correct_answer[' + correct_ddls + '][]">';
                        html_body += '</select></label>';
                        html_body += '<div style="display:' + visible + ';" class="wpProQuiz_do_not_award_points_for_each_usage wpProQuiz_points"><label><input type="checkbox" class="wpProQuiz_do_not_award_points_for_each_usage" name="ld_advanced_jumbled_pts_for_each_usage[]" value="yes">' + LDAdvancedQuizVars.do_not_award_points_for_each_usage + "</label></div>";
                        html_body += '</div>';
                        html_body += '</div>';
                        $('.rTable .ld_advanced_tablebody').append(html_body);
                        $('.ld_adv_btn_delete').on('click', function () {
                            $(this).parent().parent().remove();
                        });

                        $('.ld_advanced_jumbled_question_dropdown').on('change', function () {
                            load_corret_ddl(this);
                        });

                        $('.ld_adv_btn_add_calc_variable').on('click', function () {
                            add_sub_item(this);
                        });

                    });

                    $('#ld_adv_btn_dnd_add_new_variable').on('click', function () {
                        var html_body = '<div class="rTableRow">';
                        html_body += '<div class="rTableCell" style="width: 45%;"><input type="text" class="ld_dnd_advanced_shortcode" placeholder="Shortcode" value="" size="15" name="ld_advanced_shortcode[]" id="ld_advanced_shortcode" />';
                        html_body += '</div>';  
                        html_body += '<div class="rTableCell" style="width: 45%;"><input class="ld_advanced_jumbled_question_dropdown" placeholder="Value" id="ld_advanced_jumbled_question_dropdown" name="ld_advanced_jumbled_question_dropdown[]"/></div>';
                        html_body += '<div class="rTableCell" style="width: 10%; text-align:center"><a href="javascript:;" class="ld_adv_btn_delete"><i class="fas fa-trash"></i></a></div>';
                        html_body += '<div class="rTableCell" style="width: 100%; min-height: 0px; padding: 0px;">';
                       
                        var visible = 'none';
                        if ($('input[name=answerPointsActivated]').prop('checked'))
                            visible = 'block';

                        html_body += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>' + LDAdvancedQuizVars.points_label + '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_jumbled_points[]" value="0"></label></div>';
                        html_body += '<div style="display:' + visible + ';" class="wpProQuiz_do_not_award_points_for_each_usage wpProQuiz_points"><label><input type="checkbox" class="wpProQuiz_do_not_award_points_for_each_usage" name="ld_advanced_jumbled_pts_for_each_usage[]" value="yes">' + LDAdvancedQuizVars.do_not_award_points_for_each_usage + "</label></div>";

                        
                       
                        html_body += '</div>';
                        html_body += '</div>';
                        $('.rTable .ld_advanced_dnd_tablebody').append(html_body);

                        $('.ld_adv_btn_delete').on('click', function () {
                            $(this).parent().parent().remove();
                        });

                        $('.ld_adv_btn_add_calc_variable').on('click', function () {
                            add_sub_item(this);
                        });

                    });

                    $('.ld_adv_btn_add_calc_variable').on('click', function () {
                        add_sub_item(this);
                    });
                    $('#ld_advanced_variable_decimal_points_limit').on('input', function () {
                        var points_limit = $(this).val();

                        var step = $(this).val();
                        var step_str = '1';
                        if (step) {
                            if (parseInt(step) > 0) {
                                step_str = '0.' + step_str.padStart(parseInt(step), '0');
                            }
                        }
                        $('.ld_advanced_calc_min_val').attr('step', step_str);
                        $('.ld_advanced_calc_max_val').attr('step', step_str);

                        $('.ld_advanced_calc_min_val').each(function () {
                            var min_val = parseFloat($(this).val()).toFixed(points_limit);
                            $(this).val(min_val);
                        });
                        $('.ld_advanced_calc_max_val').each(function () {
                            var max_val = parseFloat($(this).val()).toFixed(points_limit);
                            $(this).val(max_val);
                        });
                    });

                    $('.ld_advanced_calc_min_val').on('change', function () {

                        var min_field_val = $(this).val();
                        var max_field_val = $(this).parents('.rTableRow').find('.ld_advanced_calc_max_val').val();
                        if (parseFloat(min_field_val) > parseFloat(max_field_val)) {
                            $(this).parents('.rTableRow').find('.ld_advanced_calc_max_val').val(min_field_val);
                        }
                    });
                    $('.ld_advanced_calc_max_val').on('change', function () {
                        var max_field_val = $(this).val();
                        var min_field_val = $(this).parents('.rTableRow').find('.ld_advanced_calc_min_val').val();

                        if (parseFloat(min_field_val) > parseFloat(max_field_val)) {
                            $(this).parents('.rTableRow').find('.ld_advanced_calc_min_val').val(max_field_val);
                        }
                    });
                    $('.ld_adv_btn_add_calculated_formulas_question').on('click', function () {

                        var index = $('.laq_calculated_formula_li').length;
                        var question_id = "ld_advanced_calculated_question_" + ($('.ld_advanced_calculated_question_textarea').length + 1);
                        var html_body = '';
                        html_body += '<li class="laq_calculated_formula_li" style="border-bottom:1px dotted #ccc; padding-bottom: 5px; background-color: whiteSmoke;" id="TEST">';
                        html_body += '<table width="100%" border="0" style="width: 100%;border: 1px solid #9E9E9E;border-collapse: collapse; margin-bottom: 20px;">';
                        html_body += '<tr>';
                        html_body += '<td width="50%" style="border-right: 1px solid #9E9E9E; padding: 5px; vertical-align: top;" valign="top">';

                        html_body += '<div><label>' + LDAdvancedQuizVars.question_label + '</label>';
                        html_body += '<textarea id="' + question_id + '" class="ld_advanced_question_textarea ld_advanced_calculated_question_textarea" name="ld_advanced_calculated_question[' + index + ']" cols="50" rows="4"></textarea>';
                        html_body += '</div>';

                        var visible = 'none';
                        if ($('input[name=answerPointsActivated]').prop('checked'))
                            visible = 'block';

                        html_body += '<div style="display:' + visible + ';     margin-top: 10px;" class="wpProQuiz_answerPoints"><label>';
                        html_body += 'Points    <input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_calculated_points[]" value="0"> ';
                        html_body += '</label></div>';

                        html_body += '</td>';
                        html_body += '<td style=" padding: 5px; vertical-align: top; " width="50%">';
                        html_body += '<div style="border: 1px solid #d5d3d3;padding-top: 5px; margin: 5px 5px 0 0;background: #fff;" width="50%">';
                        html_body += '<div style="padding: 5px 10px 10px;"><label>' + LDAdvancedQuizVars.formula_label + '</label>';
                        html_body += '<textarea id="ld_advanced_calculated_formula" name="ld_advanced_calculated_formula[' + index + ']" cols="50" rows="2"></textarea>';
                        html_body += '</div>';

                        html_body += '<div class="rTableRow">';
                        html_body += '<div class="rTableHead" style="width: 50%;">' + LDAdvancedQuizVars.variable_label + '</div>';
                        html_body += '<div class="rTableHead" style="width: 20%;">' + LDAdvancedQuizVars.min_label + '</div>';
                        html_body += '<div class="rTableHead" style="width: 20%;">' + LDAdvancedQuizVars.max_label + '</div>';
                        html_body += '<div class="rTableHead" style="width: 10%;"></div>';
                        html_body += '</div>';
                        html_body += '<div class="ld_advanced_tablebody">';

                        html_body += '</div>';
                        html_body += '<div class="rTableRow">';
                        html_body += '<div class="rTableCell" style="width: 100%; background: #fff;"><input data-index="' + index + '" type="button" class="ld_adv_btn_add_calc_variable" id="ld_adv_btn_add_calc_variable" value="' + LDAdvancedQuizVars.ad_variable_label + '" name="ld_adv_btn_add_calc_variable" /></div>';
                        html_body += '</div>';
                        html_body += '</div>';
                        html_body += '</div>';
                        html_body += '</td>';
                        html_body += '</tr></table>';

                        html_body += '<input type="button" data-id="' + question_id + '" name="submit" class="button-primary laq_calcu_formula_delete" value="' + LDAdvancedQuizVars.del_answer_label + '">';
                        html_body += '<div class="inpt-indenticl"><input width="30" type="checkbox" ' + LDAdvancedQuizVars.ld_advanced_question_variable_no_duplicate + ' data-id="' + question_id + '" name="ld_advanced_question_variable_no_duplicate" class="ld_advanced_question_variable_no_duplicate" value="yes">' + LDAdvancedQuizVars.no_duplicate_answer_values_label + '</div>';
                        html_body += '</li>';

                        $('.laq_calculated_formula .answerList').append(html_body);

                        $('.laq_calcu_formula_delete').on('click', function () {

                            ld_adv_remove_tinymce($(this).data('id'));
                            $(this).parent().remove();
                        });

                        $('.ld_adv_btn_add_calc_variable').on('click', function () {
                            add_sub_item(this);
                        });

                        wp.editor.initialize(
                            question_id,
                            {
                                mediaButtons: true,
                                tinymce: {
                                    wpautop: false,
                                    plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                                    toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                                },
                                quicktags: true
                            }
                        );
                    });

                    $('.ld_adv_btn_addSwipeAnswer').on('click', function () {

                        var html_body = '';
                        html_body = '<li style="border-bottom:1px dotted #ccc; padding-bottom: 5px; background-color: whiteSmoke;" id="TEST">';
                        html_body += '<table class="cs-tble-swipe" width="100%" border="0" style="width: 100%;border-collapse: collapse; margin-bottom: 0px;">';
                        html_body += '<thead>';
                        html_body += '<tr>';
                        html_body += '<th style=" border-right: 1px solid #9E9E9E; padding: 5px; ">' + LDAdvancedQuizVars.options_label + '</th>';
                        html_body += '<th style=" border-right: 1px solid #9E9E9E; padding: 5px; ">' + LDAdvancedQuizVars.yes_no_swipe_label + '</th>';
                        html_body += '</tr>';
                        html_body += '</thead>';
                        html_body += '<tr>';
                        html_body += '<td width="30%" style="padding: 5px; vertical-align: top;" valign="top">';
                        html_body += '<div class="swpe-mn-flex">';
                        html_body += '<div><label>' + LDAdvancedQuizVars.correct_label + ':<select name="ld_advanced_swipe_correct[]" id="ld_advanced_swipe_correct">';
                        html_body += '<option value="0">No</option>';
                        html_body += '<option value="1">Yes</option>';
                        html_body += '</select></label>';

                        var visible = 'none';
                        if ($('input[name=answerPointsActivated]').prop('checked'))
                            visible = 'block';

                        html_body += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>';
                        html_body += 'Points </label><input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_swipe_points[]" value="0">';
                        html_body += '</div></div>';

                        var question_id = "ld_advanced_swipe_question_" + ($('.ld_advanced_swipe_question_textarea').length + 1);
                        html_body += '<input type="button" data-id="' + question_id + '" name="submit" class="button-primary laq_swipe_deleteAnswer" value="' + LDAdvancedQuizVars.del_answer_label + '">';
                        //html_body += '<input type="checkbox" data-id="' + question_id + '" ' + LDAdvancedQuizVars.ld_advanced_question_variable_no_duplicate + ' name="ld_advanced_question_variable_no_duplicate" class="ld_advanced_question_variable_no_duplicate" value="yes">&nbsp;' + LDAdvancedQuizVars.no_duplicate_answer_values_label;
                        html_body += '</div>';
                        html_body += '</td>';
                        html_body += '<td style="padding: 5px; vertical-align: top;" width="70%">';
                        html_body += '<textarea id="' + question_id + '" class="ld_advanced_question_textarea ld_advanced_swipe_question_textarea" name="ld_advanced_swipe_question[]" cols="50" rows="6"></textarea>';
                        html_body += '</td>';
                        html_body += '</tr></table>';

                       
                        html_body += '</li>';

                        $('.laq_swipe_questions .answerList').append(html_body);
                        $('.laq_swipe_deleteAnswer').on('click', function () {
                            ld_adv_remove_tinymce($(this).data('id'));
                            $(this).parent().remove();
                        });

                        wp.editor.initialize(
                            question_id,
                            {
                                mediaButtons: true,
                                tinymce: {
                                    wpautop: false,
                                    plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                                    toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                                },
                                quicktags: true
                            }
                        );
                    });

                    $('.laq_swipe_deleteAnswer').on('click', function () {
                        ld_adv_remove_tinymce($(this).data('id'));
                        $(this).parent().remove();
                    });

                    $('.laq_calcu_formula_delete').on('click', function () {
                        $(this).parent().remove();
                    });
                    $('.ld_adv_btn_delete').on('click', function () {
                        $(this).parent().parent().remove();
                    });
                    $('.ld_adv_calc_btn_delete').on('click', function () {
                        $(this).parent().parent().remove();
                    });

                    if (LDAdvancedQuizVars.answer_type != "laq_calculated_formula") {
                        $('#ld-advanced-calculated-question-meta-box').css('display', 'none');
                    } else {
                        $('#ld-advanced-calculated-question-meta-box').css('display', 'block');
                    }   
                }
                setTimeout(function () {
                    $('#learndash_question_type input[name=answerType]:checked').trigger('click');
                }, 500);
                
            },
             //blockly
            load_blockly_question: function () {
                
                var html_body = '';
                html_body = '<div class="kwf_blockly" style="display:none;">';
                html_body += '<table width="100%" border="0">';
                html_body += '<tr><td colspan="2"><div class="ld_advanced_jumbled_question_message"></div></td></tr>';
                html_body += '<tr>';
                html_body += '<td valign="top" style="display: flex;gap: 25px;">';
                html_body += '<input type="text" id="blockly_path" name="blockly_path" value="" style="width: 100%;">';
                html_body += '<button name="blockly_path" data-post-id="" id="save_blockly_path" class="button button-primary button-large" data-security="" value="Save">Save</button>';
                html_body += '</td>';
                html_body += '</tr>';
                html_body += '</table>';
                html_body += '</div>';
                //$('#learndash_question_answers .answer_felder').append(html_body);
                
            },
            load_swipe_question: function () {

                var html_body = '';
                html_body += '<div class="laq_swipe_questions" style="display:none;border-bottom:1px dotted #ccc; padding-bottom: 5px; background-color: whiteSmoke;" >';
                html_body += '<ul class="answerList ui-sortable">';
                var fields_ids = Array();
                $.ajax({
                    type: "post",
                    dataType: "json",
                    url: LDAdvancedQuizVars.ajax_url,
                    data: { action: "ld_advanced_quiz_admin_quest_types", tvp: 'laq_swipe_questions', 'post_id': LDAdvancedQuizVars.post_id, 'post_type': LDAdvancedQuizVars.post_type },
                    success: function (response) {
                        if (response.length > 0) {
                            var html_body = '';

                            for (var i = 0; i < response.length; i++) {
                                var item = response[i];
                                var correct = item.correct;
                                var points = item.points;
                                var question = item.question;

                                html_body += '<li style="border-bottom:1px dotted #ccc; padding-bottom: 5px; background-color: whiteSmoke;" id="TEST">';
                                html_body += '<table width="100%" border="0" style="width: 100%;border: 1px solid #9E9E9E;border-collapse: collapse; margin-bottom: 20px;">';
                                html_body += '<thead>';
                                html_body += '<tr>';
                                html_body += '<th style=" border-right: 1px solid #9E9E9E; padding: 5px; ">' + LDAdvancedQuizVars.options_label + '</th>';
                                html_body += '<th style=" border-right: 1px solid #9E9E9E; padding: 5px; ">' + LDAdvancedQuizVars.yes_no_swipe_label + '</th>';
                                html_body += '</tr>';
                                html_body += '</thead>';
                                html_body += '<tr>';
                                html_body += '<td width="30%" style="border-right: 1px solid #9E9E9E; padding: 5px; vertical-align: top;" valign="top">';

                                html_body += '<div><label>' + LDAdvancedQuizVars.correct_label + ':<select name="ld_advanced_swipe_correct[]" id="ld_advanced_swipe_correct">';
                                html_body += '<option value="0" ' + (correct == "0" ? "selected" : '') + '>No</option>';
                                html_body += '<option value="1" ' + (correct == "1" ? "selected" : '') + '>Yes</option>';
                                html_body += '</select></label></div>';

                                var visible = 'none';
                                if (LDAdvancedQuizVars.answer_points_activated == "1")
                                    visible = 'block';

                                html_body += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>';
                                html_body += '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_swipe_points[]" value="' + points + '"> ' + LDAdvancedQuizVars.points_label;
                                html_body += '</label></div>';

                                html_body += '</td>';
                                html_body += '<td style="border-right: 1px solid #9E9E9E; padding: 5px; vertical-align: top;" width="70%">';

                                var question_id = "ld_advanced_calculated_question_" + (i + 1);
                                fields_ids[fields_ids.length] = question_id;
                                html_body += '<textarea id="' + question_id + '" class="ld_advanced_question_textarea ld_advanced_calculated_question_textarea" name="ld_advanced_swipe_question[]" style="width:100%" cols="70" rows="6">' + question + '</textarea>';
                                html_body += '</td>';
                                html_body += '</tr></table>';

                                html_body += '<div style="margin-bottom:5px;">' + LDAdvancedQuizVars.image_size_note + '</div>';

                                html_body += '<input type="button" data-id="' + question_id + '"  name="submit" class="button-primary laq_swipe_deleteAnswer" value="' + LDAdvancedQuizVars.del_answer_label + '">&nbsp;&nbsp;&nbsp;';
                                //                               html_body += '<input type="checkbox" data-id="' + question_id + '" ' + LDAdvancedQuizVars.ld_advanced_question_variable_no_duplicate + ' name="ld_advanced_question_variable_no_duplicate" class="ld_advanced_question_variable_no_duplicate" value="yes">&nbsp;' + LDAdvancedQuizVars.no_duplicate_answer_values_label;
                                html_body += '</li>';
                            }

                            $('.laq_swipe_questions .answerList').html(html_body);
                            $('li input[value=laq_swipe_questions]').trigger('click');
                            $('.laq_swipe_deleteAnswer').on('click', function () {
                                ld_adv_remove_tinymce($(this).data('id'));
                                $(this).parent().remove();
                            });
                        }

                        for (var i = 0; i < fields_ids.length; i++) {
                            wp.editor.initialize(
                                fields_ids[i],
                                {
                                    mediaButtons: true,
                                    tinymce: {
                                        wpautop: false,
                                        plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                                        toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                                    },
                                    quicktags: true
                                }
                            );
                        }
                    }
                });

                html_body += '</ul><input type="button" class="button-primary ld_adv_btn_addSwipeAnswer" data-default-value="0" value="' + LDAdvancedQuizVars.add_new_answer_label + '">';
                html_body += '</div>';
                $('#learndash_question_answers .answer_felder').append(html_body);

            },
            laq_jumble_dnd_question: function () {
                var html_body = '';
                html_body = '<div class="laq_jumble_dnd_sentence" style="display:none;">';
                html_body += '<table width="100%" border="0">';
                html_body += '<tr><td colspan="2"><div class="ld_advanced_dnd_question_message"></div></td></tr>';
                html_body += '<tr>';
                html_body += '<td width="50%" valign="top">';
                html_body += '<textarea id="ld_advanced_dnd_jumbled_question" class="ld_advanced_dnd_jumbled_question" name="ld_advanced_dnd_jumbled_question" cols="50" rows="6"></textarea>';
                html_body += '</td>';
                html_body += '<td width="50%" valign="top">';
                html_body += '<div class="rTable">';
                html_body += '<div class="rTableRow">';
                html_body += '<div class="rTableHead" style="width: 45%;">' + LDAdvancedQuizVars.short_code_label + '</div>';
                html_body += '<div class="rTableHead" style="width: 45%;">' + LDAdvancedQuizVars.ddl_values_label + '</div>';
                html_body += '<div class="rTableHead" style="width: 10%;"></div>';
                html_body += '</div>';
                html_body += '<div class="ld_advanced_dnd_tablebody">';

                $.ajax({
                    type: "post",
                    dataType: "json",
                    url: LDAdvancedQuizVars.ajax_url,
                    data: { action: "ld_advanced_quiz_admin_quest_types", tvp: 'laq_jumble_dnd_sentence', 'post_id': LDAdvancedQuizVars.post_id, 'post_type': LDAdvancedQuizVars.post_type },
                    success: function (response) {
                        if (response.options.length > 0) {
                            var html_lists = '';

                            for (var i = 0; i < response.options.length; i++) {
                                var item = response.options[i];
                                html_lists += '<div class="rTableRow">';
                                html_lists += '<div class="rTableCell" style="width: 45%;">';
                                html_lists += '<input type="text" class="ld_dnd_advanced_shortcode" value="' + item.code + '" size="11" name="ld_advanced_shortcode[]" id="ld_advanced_shortcode" />';

                                var visible = 'none';
                                if (LDAdvancedQuizVars.answer_points_activated == "1")
                                    visible = 'block';

                                html_lists += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>' + LDAdvancedQuizVars.points_label + '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_jumbled_points[]" value="' + item.points + '"></label></div>';
                                // html_lists += LDAdvancedQuizVars.correct_label + ' : <select id="ld_advanced_correct_answer" name="ld_advanced_correct_answer[]">';
                                html_lists += '</div>';
                                html_lists += '<div class="rTableCell" style="width: 45%;"><input class="ld_advanced_jumbled_question_dropdown" id="ld_advanced_jumbled_question_dropdown" name="ld_advanced_jumbled_question_dropdown[]" value="' + item.vals + '"/></div>';
                                html_lists += '<div class="rTableCell" style="width: 10%;"><a href="javascript:;" class="ld_adv_btn_delete"><i class="fas fa-trash"></i></a></div>';
                                html_lists += '<div class="rTableCell" style="width: 100%;">';
                                html_lists += '<div style="display:' + visible + ';" class="wpProQuiz_do_not_award_points_for_each_usage"><label><input type="checkbox" class="wpProQuiz_do_not_award_points_for_each_usage" name="ld_advanced_jumbled_pts_for_each_usage_' + i + '" value="yes" ' + (item.pts_for_each_usage == 'yes' ? 'checked' : '') + '>' + LDAdvancedQuizVars.do_not_award_points_for_each_usage + "</label></div>";
                                html_lists += '</div>';
                                html_lists += '</div>';
                            }

                            $('.ld_advanced_dnd_tablebody').html(html_lists);

                            $('li input[value=laq_jumble_dnd_sentence]').trigger('click');

                            $('.ld_adv_btn_delete').on('click', function () {
                                $(this).parent().parent().remove();
                            });

                            setTimeout(function () {
                                tinymce.get('ld_advanced_dnd_jumbled_question').setContent(response.question);
                            }, 3000);
                        }
                    }
                });

                html_body += '</div>';
                html_body += '<div class="rTableRow" style="padding: 0px; background: transparent;">';
                html_body += '<div class="rTableCell" style="width: 100%;"><input type="button" id="ld_adv_btn_dnd_add_new_variable" value="' + LDAdvancedQuizVars.add_new_var_label + '" name="ld_adv_btn_dnd_add_new_variable" /></div>';
                html_body += '</div>';
                html_body += '</div>';
                html_body += '</td>';
                html_body += '</tr>';
                html_body += '</table>';
                html_body += '</div>';
                $('#learndash_question_answers .answer_felder').append(html_body);

                wp.editor.initialize(
                    'ld_advanced_dnd_jumbled_question',
                    {
                        mediaButtons: true,
                        tinymce: {
                            wpautop: false,
                            plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                            toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                        },
                        quicktags: true
                    }
                );
            },
            load_jumbled_question: function () {
                var html_body = '';
                html_body = '<div class="laq_jumbled_sentence" style="display:none;">';
                html_body += '<table width="100%" border="0">';
                html_body += '<tr><td colspan="2"><div class="ld_advanced_jumbled_question_message"></div></td></tr>';
                html_body += '<tr>';
                html_body += '<td width="50%" valign="top">';
                html_body += '<textarea id="ld_advanced_jumbled_question" class="ld_advanced_jumbled_question" name="ld_advanced_jumbled_question" cols="50" rows="6"></textarea>';
                html_body += '</td>';
                html_body += '<td width="50%" valign="top">';
                html_body += '<div class="rTable">';
                html_body += '<div class="rTableRow">';
                html_body += '<div class="rTableHead" style="width: 45%;">' + LDAdvancedQuizVars.short_code_label + '</div>';
                html_body += '<div class="rTableHead" style="width: 45%;">' + LDAdvancedQuizVars.ddl_values_label + '</div>';
                html_body += '<div class="rTableHead" style="width: 10%;"></div>';
                html_body += '</div>';
                html_body += '<div class="ld_advanced_tablebody">';

                $.ajax({
                    type: "post",
                    dataType: "json",
                    url: LDAdvancedQuizVars.ajax_url,
                    data: { action: "ld_advanced_quiz_admin_quest_types", tvp: 'laq_jumbled_sentence', 'post_id': LDAdvancedQuizVars.post_id, 'post_type': LDAdvancedQuizVars.post_type },
                    success: function (response) {
                        if (response.options.length > 0) {
                            var html_lists = '';

                            for (var i = 0; i < response.options.length; i++) {
                                var item = response.options[i];
                                html_lists += '<div class="rTableRow">';
                                html_lists += '<div class="rTableCell" style="width: 45%;">';
                                html_lists += '<input class="ld_jumbled_advanced_shortcode" type="text" value="' + item.code + '" size="11" name="ld_advanced_shortcode[]" id="ld_advanced_shortcode" />';

                                var visible = 'none';
                                if (LDAdvancedQuizVars.answer_points_activated == "1")
                                    visible = 'block';

                                html_lists += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>' + LDAdvancedQuizVars.points_label + '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_jumbled_points[]" value="' + item.points + '"></label></div>';
                               
                                

                                var correct_array = item.correct.trim().split('|');

                                var results = item.vals;
                                var ar_opts = '';
                                $.each(results, function (index, element) {
                                    ar_opts += (ar_opts != '' ? '\n' : '') + element.trim();
                                   
                                });

                                
                               
                                html_lists += '</div>';
                                html_lists += '<div class="rTableCell" style="width: 45%;"><textarea class="ld_advanced_jumbled_question_dropdown" id="ld_advanced_jumbled_question_dropdown" cols="20" rows="4" name="ld_advanced_jumbled_question_dropdown[]">' + ar_opts + '</textarea></div>';
                                html_lists += '<div class="rTableCell" style="width: 10%;"><a href="javascript:;" class="ld_adv_btn_delete"><i class="fas fa-trash"></i></a></div>';
                                html_lists += '<div class="rTableCell" style="width: 100%;">';
                                

                                html_lists += '<div class="aa"><label>' + LDAdvancedQuizVars.correct_label + ' :</label> <select multiple="multiple" class="ld_advanced_jumbled_correct_answer" size="2" id="ld_advanced_correct_answer" name="ld_advanced_correct_answer[' + i + '][]">';

                                var correct_array = item.correct.trim().split('|');

                                var results = item.vals;
                                var ar_opts = '';
                                $.each(results, function (index, element) {
                                    ar_opts += (ar_opts != '' ? '\n' : '') + element.trim();
                                    html_lists += '<option value="' + element.trim() + '" ' + ($.inArray(element.trim(), correct_array) >= 0 ? 'selected' : '') + '>' + element.trim() + '</option>';
                                });

                                html_lists += '</select></div>';


                                html_lists += '<div style="display:' + visible + ';" class="wpProQuiz_do_not_award_points_for_each_usage"><label><input type="checkbox" class="wpProQuiz_do_not_award_points_for_each_usage" name="ld_advanced_jumbled_pts_for_each_usage_' + i + '" value="yes" ' + (item.pts_for_each_usage == 'yes' ? 'checked' : '') + '>' + LDAdvancedQuizVars.do_not_award_points_for_each_usage + "</label></div>";
                                html_lists += '</div>';
                                html_lists += '</div>';
                            }

                            $('.ld_advanced_tablebody').html(html_lists);

                            $('.ld_advanced_jumbled_question_dropdown').on('change', function () {
                                load_corret_ddl(this);
                            });
                            $('li input[value=laq_jumbled_sentence]').trigger('click');

                            $('.ld_adv_btn_delete').on('click', function () {
                                $(this).parent().parent().remove();
                            });

                            setTimeout(function () {
                                tinymce.get('ld_advanced_jumbled_question').setContent(response.question);
                            }, 3000);
                        }
                    }
                });

                html_body += '</div>';
                html_body += '<div class="rTableRow" style="padding: 0px; background: transparent;">';
                html_body += '<div class="rTableCell" style="width: 100%;"><input type="button" id="ld_adv_btn_add_new_variable" value="' + LDAdvancedQuizVars.add_new_var_label + '" name="ld_adv_btn_add_new_variable" />';
                html_body += '</div>';
                html_body += '<div class="rTableCell" style="width: 100%;padding: 10px 10px 0; box-sizing: border-box;">';
                html_body += ' <input type="checkbox" ' + LDAdvancedQuizVars.question_blank_option_value + ' data-id="' + LDAdvancedQuizVars.post_id + '" name="ld_advanced_question_blank_option_value" class="ld_advanced_question_blank_option_value" value="yes">' + LDAdvancedQuizVars.blank_option_value + '</div></div>';
                html_body += '</div>';
                html_body += '</td>';
                html_body += '</tr>';
                html_body += '</table>';
                html_body += '</div>';
                $('#learndash_question_answers .answer_felder').append(html_body);

                wp.editor.initialize(
                    'ld_advanced_jumbled_question',
                    {
                        mediaButtons: true,
                        tinymce: {
                            wpautop: false,
                            plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                            toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                        },
                        quicktags: true
                    }
                );
            },
            load_calculated_formulas_question: function () {

                var html_body = '';
                html_body = '<div class="laq_calculated_formula" style="display:none;">';
                html_body += '<ul class="answerList ui-sortable">';
                var fields_ids = Array();
                $.ajax({
                    type: "post",
                    dataType: "json",
                    url: LDAdvancedQuizVars.ajax_url,
                    data: { action: "ld_advanced_quiz_admin_quest_types", tvp: 'laq_calculated_formula', 'post_id': LDAdvancedQuizVars.post_id, 'post_type': LDAdvancedQuizVars.post_type },
                    success: function (response) {
                        if (response.length > 0) {

                            var html_lists = '';

                            for (var i = 0; i < response.length; i++) {
                                var item = response[i];
                                var question_id = "ld_advanced_calculated_question_" + (i + 1);
                                var question = item.question;
                                var formula = item.formula;
                                var points = item.points;
                                var text = item.text;
                                var min = item.min;
                                var max = item.max;

                                fields_ids[fields_ids.length] = question_id;

                                html_body = '<li class="laq_calculated_formula_li" style="border-bottom:1px dotted #ccc; padding-bottom: 5px; background-color: whiteSmoke;" id="TEST">';
                                html_body += '<table width="100%" border="0" style="width: 100%;border: 1px solid #9E9E9E;border-collapse: collapse; margin-bottom: 20px;">';
                                html_body += '<tr>';
                                html_body += '<td width="50%" style="border-right: 1px solid #9E9E9E; padding: 5px; vertical-align: top;" valign="top">';

                                html_body += '<div><label>' + LDAdvancedQuizVars.question_label + '</label>';
                                html_body += '<textarea id="' + question_id + '" class="ld_advanced_question_textarea ld_advanced_calculated_question_textarea" name="ld_advanced_calculated_question[]" cols="50" rows="4">' + question + '</textarea>';
                                html_body += '</div>';

                                var visible = 'none';
                                if (LDAdvancedQuizVars.answer_points_activated == "1")
                                    visible = 'block';

                                html_body += '<div style="display:' + visible + ';" class="wpProQuiz_answerPoints"><label>';
                                html_body += '<input type="number" min="0" class="small-text wpProQuiz_points" name="ld_advanced_calculated_points[]" value="' + points + '"> Points';
                                html_body += '</label></div>';

                                html_body += '</td>';
                                html_body += '<td style=" padding: 5px; vertical-align: top; ">';

                                html_body += '<div style="padding: 5px 10px 10px;"><label>' + LDAdvancedQuizVars.formula_label + '</label>';
                                html_body += '<textarea id="ld_advanced_calculated_formula" name="ld_advanced_calculated_formula[]" cols="50" rows="3">' + formula + '</textarea>';
                                html_body += '</div>';

                                html_body += '<div class="rTableRow">';
                                html_body += '<div class="rTableHead" style="width: 30%;">' + LDAdvancedQuizVars.variable_label + '</div>';
                                html_body += '<div class="rTableHead" style="width: 30%;">' + LDAdvancedQuizVars.min_label + '</div>';
                                html_body += '<div class="rTableHead" style="width: 30%;">' + LDAdvancedQuizVars.max_label + '</div>';
                                html_body += '<div class="rTableHead" style="width: 10%;"></div>';
                                html_body += '</div>';
                                html_body += '<div class="ld_advanced_tablebody">';
                                if (text) {
                                    if (text.length > 0) {
                                        for (var j = 0; j < text.length; j++) {
                                            html_body += '<div class="rTableRow">';

                                            html_body += '<div class="rTableCell" style="width: 30%;">';
                                            html_body += '<input type="text" value="' + text[j] + '" size="11" name="ld_advanced_calc_variable_text[' + i + '][]" id="ld_advanced_calc_variable_text" />';
                                            html_body += '</div>';

                                            html_body += '<div class="rTableCell" style="width: 30%;">';
                                            html_body += '<input type="number" min="0" step="' + LDAdvancedQuizVars.variable_decimal_points_limit + '" value="' + min[j] + '" size="8" name="ld_advanced_calc_min_val[' + i + '][]" class="ld_advanced_calc_min_val" id="ld_advanced_calc_min_val" />';
                                            html_body += '</div>';

                                            html_body += '<div class="rTableCell" style="width: 30%;">';
                                            html_body += '<input type="number" min="0" step="' + LDAdvancedQuizVars.variable_decimal_points_limit + '" value="' + max[j] + '" size="8" name="ld_advanced_calc_max_val[' + i + '][]" class="ld_advanced_calc_max_val" id="ld_advanced_calc_max_val" />';
                                            html_body += '</div>';
                                            html_body += '<div class="rTableCell" style="width: 10%;text-align:center;"><a href="javascript:;" class="ld_adv_calc_btn_delete"><i class="fas fa-trash"></i></a></div>';
                                            html_body += '</div>';
                                        }
                                    }
                                }

                                html_body += '</div>';
                                html_body += '<div class="rTableRow">';
                                html_body += '<div class="rTableCell" style="width: 100%;"><input type="button" data-index="' + i + '" id="ld_adv_btn_add_calc_variable" value="' + LDAdvancedQuizVars.ad_variable_label + '" class="ld_adv_btn_add_calc_variable" name="ld_adv_btn_add_calc_variable" /></div>';
                                html_body += '</div>';
                                html_body += '</div>';

                                html_body += '</td>';
                                html_body += '</tr></table>';

                                html_body += '<input type="button" data-id="' + question_id + '"  name="submit" class="button-primary laq_calcu_formula_delete" value="' + LDAdvancedQuizVars.del_answer_label + '">&nbsp;&nbsp;&nbsp;';
                                html_body += '<input type="checkbox" data-id="' + question_id + '" ' + LDAdvancedQuizVars.ld_advanced_question_variable_no_duplicate + ' name="ld_advanced_question_variable_no_duplicate" class="ld_advanced_question_variable_no_duplicate" value="yes">&nbsp;' + LDAdvancedQuizVars.no_duplicate_answer_values_label;
                                $('.laq_calculated_formula .answerList').append(html_body);
                            }
                            $('li input[value=laq_calculated_formula]').trigger('click');

                            $('.ld_adv_calc_btn_delete').on('click', function () {
                                $(this).parent().parent().remove();
                            });

                            $('.laq_calcu_formula_delete').on('click', function () {
                                ld_adv_remove_tinymce($(this).data('id'));
                                $(this).parent().remove();
                            });

                            $('.ld_adv_btn_add_calc_variable').on('click', function () {
                                add_sub_item(this);
                            });

                            for (var i = 0; i < fields_ids.length; i++) {
                                wp.editor.initialize(
                                    fields_ids[i],
                                    {
                                        mediaButtons: true,
                                        tinymce: {
                                            wpautop: false,
                                            plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                                            toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker'
                                        },
                                        quicktags: true
                                    }
                                );
                            }
                        }
                    }
                });

                html_body += '</ul><input type="button" class="button-primary ld_adv_btn_add_calculated_formulas_question" data-default-value="0" value="' + LDAdvancedQuizVars.add_new_answer_label + '">';
                html_body += '</div>';
                $('#learndash_question_answers .answer_felder').append(html_body);
            },
            load_audio_question: function () {
                
                var html_body = '';
                var display = 'none';
                if( $('#learndash_question_type input[name=answerType]').val() == 'laq_audio_questions' ) {
                    display = 'block';
                }

                html_body = '<div class="laq_audio_questions cs-btn-audio-qs" style="display:'+display+'">';
                $.ajax({
                    type: "post",
                    dataType: "json",
                    url: LDAdvancedQuizVars.ajax_url,
                    data: { action: "ld_advanced_quiz_admin_quest_types", tvp: 'laq_audio_questions', 'post_id': LDAdvancedQuizVars.post_id, 'post_type': LDAdvancedQuizVars.post_type },
                    success: function (response) {
                        
                        if(response.length > 0){
                            var item        = response[0];
                            var question_id = "ld_advanced_audio_questions_1";
                            var is_download = (item.is_download == "on") ? 'checked' : '';
                            var timer       = item.timer;
                            var getGradingProgression = item.getGradingProgression;
                            
                            html_body += '<table width="100%">';
                            html_body += '<tr>';
                            html_body += '<td><label> Audio Download</label></td>';
                            html_body += ' <td>';
                            html_body += '<label for="ld_advanced_audio_download_question"><input type="checkbox" id="ld_advanced_audio_download_question" name="ld_advanced_audio_download_question" '+ is_download +' /></label>';
                            html_body += '<p class="description" style="font-weight: normal;">Enabling this option will allow users to Download their recorded audio.</p></td>';
                            
                            html_body += '</tr><tr>';
                            html_body += '<td><label> Audio Recording Duration</label></td>';
                            html_body += ' <td>';
                            html_body += ' <label for="ld_advanced_audio_recorder_duration"><input type="number" id="ld_advanced_audio_recorder_duration" min="1" value="'+ timer +'" name="ld_advanced_audio_recorder_duration" /> minutes</label>';
                            html_body += '<p class="description" style="font-weight: normal;"> By default, Audio Recording duration is 1 minute but you can change it as per your requirement.</p>';
                            html_body += '</tr><tr>';
                            html_body += '<td><label> Graded/Not graded</label></td>';
                            html_body += ' <td>';
                            html_body += ' <label for="ld_advanced_audio_grading_progression"></label>';
                            html_body += '<select name="ld_advanced_audio_grading_progression" id="ld_advanced_audio_grading_progressionn"><option value="not-graded-none" '+ (( getGradingProgression == 'not-graded-none' ) ? "selected" : ' ') +' >Not Graded, No Points Awarded </option><option value="not-graded-full" '+ (( getGradingProgression == 'not-graded-full' ) ? "selected" : ' ' )+'>Not Graded, Full Points Awarded</option><option value="graded-full" '+ (( getGradingProgression == 'graded-full') ? "selected" : ' ') +'>Graded, Full Points Awarded</option></select>';
                            html_body += '<p class="description" style="font-weight: normal;">Select the trigger for graded and non-graded.</p>';
                            html_body += '</td></tr> </table>';
                        }else{
                            html_body += '<table width="100%">';
                            html_body += '<tr>';
                            html_body += '<td><label> Audio Download</label></td>';
                            html_body += ' <td>';
                            
                            html_body += '<label for="ld_advanced_audio_download_question"><input type="checkbox" id="ld_advanced_audio_download_question" name="ld_advanced_audio_download_question" /></label>';
                            html_body += '<p class="description" style="font-weight: normal;">Enabling this option will allow users to Download their recorded audio.</p></td>';
                            
                            html_body += '</tr><tr>';
                            html_body += '<td valign="top"> <label>Audio Recording Duration</label></td>';
                            html_body += ' <td>';
                            html_body += ' <label for="ld_advanced_audio_recorder_duration"><input type="number" id="ld_advanced_audio_recorder_duration" min="1" value="1" name="ld_advanced_audio_recorder_duration" /> minutes</label>';
                            html_body += '<p class="description" style="font-weight: normal;"> By default, Audio Recording duration is 1 minute but you can change it as per your requirement.</p>';
                            html_body += '</tr><tr>';
                            html_body += '<td valign="top"><label> Graded/Not graded</label></td>';
                            html_body += ' <td>';
                            html_body += ' <label for="ld_advanced_audio_grading_progression"></label>';
                            html_body += '<select name="ld_advanced_audio_grading_progression" id="ld_advanced_audio_grading_progression"><option value="not-graded-none">Not Graded, No Points Awarded </option><option value="not-graded-full">Not Graded, Full Points Awarded</option><option value="graded-full" >Graded, Full Points Awarded</option></select>';
                            html_body += '<p class="description" style="font-weight: normal;">Select the trigger for graded and non-graded.</p>';
                            html_body += '</td></tr> </table>';
                        }
                        html_body += '</div>';
                        $('#learndash_question_answers .answer_felder').append(html_body);
                        $('#learndash_question_type input[name=answerType]:checked').trigger('click');
                    }
                });
                
            }
           
        };

        LAQ_Admin.init();

        if (LDAdvancedQuizVars.question_type != '') {
            //$('#learndash_question_type').find('#learndash-question-type-' + LDAdvancedQuizVars.question_type).prop("checked", true);
            $('#learndash_question_type').find('#learndash-question-type-' + LDAdvancedQuizVars.question_type).trigger('click');
        }
    });


    $( document ).ready(function() {
        $(".qst-mrk-tbl svg, .qst-mrk-tbl i").click(function(){
            $(this).parent().siblings('td').children('p').fadeToggle();
    
        });
    });


})(jQuery);


