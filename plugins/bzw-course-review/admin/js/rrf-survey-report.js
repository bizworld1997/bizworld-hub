
(function($) {

    /**
     * SurveyReport class
     * 
     * All method to submit user survey response
     */

    var SurveyReport = function() {
        $(document)
            .on('click', '.rrf_after_filter_details_question_prev_button', { surveyReport: this }, this.goToPreviousQuestionReport)
            .on('click', '.rrf_after_filter_details_question_next_button', { surveyReport: this }, this.goToNextQuestionReport)
            .on('click', '.rrf_get_report_button', { surveyReport: this }, this.getReports);
    };

    /**
     * Render chart
     * @param {int} question_number 
     */

    SurveyReport.prototype.renderChartData = function( question_number = 0 ) {
        var courser_id = $('.rrf_survey_course_filter').val();
        var from_date = $('.rrf_survey_date_from_filter').val();
        var to_date = $('.rrf_survey_date_to_filter').val();

        if(courser_id == '' || courser_id == null) {
            $('.rrf_after_filter_details').hide();
            $('.question_handling_section').hide();
            alert(filter_survey_report_ajax.course_select_alert);
            return;
        }
        
        /**
         * Filter to get data from custom table
         */
        var data ={
            'action': filter_survey_report_ajax.action,
            'course_id': parseInt(courser_id),
            'from_date': from_date,
            'to_date': to_date,
            'security': filter_survey_report_ajax.security
        };
        
        $.post(filter_survey_report_ajax.ajax_url, data, function(response) {
            $('.rrf_after_filter_details').show();
            $('.user_based_report').css('display', 'flex');
            $('.question_handling_section').css('display', 'flex');
            $('.rrf_after_filter_details_course_name').text(response.data.course_name);
            $('.rrf_after_filter_details_survey_name').text(response.data.survey_name);
            var question = response.data.question_data[question_number];
            $('.rrf_after_filter_details_question_details').text(question.question_name);
            $('.rrf_after_filter_details_question_details').attr('data-total-question', response.data.question_data.length);
            /**
             * Chart options initiating
             */
            var options = {
                title: {
                    text: ""
                },
                data: [{
                        type: "pie",
                        startAngle: 45,
                        showInLegend: "true",
                        legendText: "{label}",
                        indexLabel: "{label} ({y})",
                        yValueFormatString:"#,##0.#"%"",
                        dataPoints: []
                }]
            };
            var question_bank = {};
            response.data.question_data.forEach(function(option){
                question_bank[option.question_id] = option.question_name;
            })
            question.question_option.forEach(option => {
                options.data[0].dataPoints.push({label: option, y: 0});
            });
            var user_responses = response.data.user_response_data;
            var count = response.data.scount;
            if (user_responses == null) {
                return;
            }
            /**
             * Calculating the number users attempted question and what was the answer
             */
            user_responses.forEach(user_response => {
                if(user_response.user_response.hasOwnProperty(question.question_id)) {
                    options.data[0].dataPoints.forEach(function(dataPoint){
                        if(dataPoint.label == user_response.user_response[question.question_id]) {
                            dataPoint.y = dataPoint.y + 1; 
                        }
                    });
                }                
            });

            $("#rrf_actual_pie_chart").CanvasJSChart(options);
            var tableData = "<table class='rrf_report_table'><tr><th>" + filter_survey_report_ajax.options_i18n + "</th><th>" + filter_survey_report_ajax.no_of_users_i18n + "</th></tr>";
            options.data[0].dataPoints.forEach(function(dataOpt){
                tableData = tableData + '<tr><td>'+dataOpt.label+'</td><td>'+dataOpt.y+'</td></tr>';
            });
            var tableDataDetailed = "<table class='rrf_detail_report_table'><tr>" + 
                "<th>" + filter_survey_report_ajax.username_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.full_name_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.email_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.role_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.school_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.classes_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.year_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.date_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.question_i18n + "</th>" +
                "<th>" + filter_survey_report_ajax.user_response_i18n + "</th></tr>";

           /*  console.log(question_bank);
            console.log(user_responses);
            console.log(count);
            console.log(response.data.question_data); 
            console.log(response.data.download_link);
            console.log(user_responses);
            console.log(response.data.date_time);*/

            user_responses.forEach(function (dataOpt) {
                var question_text = '';
                for (var key in dataOpt.user_response) {
                    question_text = (typeof question_bank[key] === 'undefined') ? '<i>(Deleted/Removed)</i>' : question_bank[key];
                    tableDataDetailed = tableDataDetailed + '<tr>' +
                        '<td>' + dataOpt.username + '</td>' +
                        '<td>' + dataOpt.full_name + '</td>' +
                        '<td>' + dataOpt.email + '</td>' +
                        '<td>' + dataOpt.role + '</td>' +
                        '<td>' + dataOpt.school + '</td>' +
                        '<td>' + dataOpt.classe + '</td>' +
                        '<td>' + dataOpt.year + '</td>' +
                        '<td>' + dataOpt.date_time + '</td>' +
                        '<td>' + question_text + '</td>' +
                        '<td>' + dataOpt.user_response[key] + '</td></tr>';
                }
            });

            tableDataDetailed = tableDataDetailed + "</table>";

            if (response.data.download_link && response.data.file_path && response.data.filename) {
                // Create a button element
                var downloadButton = document.createElement('a');
                downloadButton.href = response.data.download_link;
        
                // Create the button text
                var buttonText = document.createTextNode('Download Excel File');
        
                // Append the text to the button
                downloadButton.appendChild(buttonText);
        
                // Append the button to the user_based_report dev
                $('.user_based_report.detailed').append(downloadButton);
        
                // Add a wp primary class to the button
                downloadButton.classList.add('button-primary', 'rrf_download_excel_button');

                $(document).on('click', '.rrf_download_excel_button', function (e) {

                    // Set a timeout to delete the file after a specified time (e.g., 10 seconds)
                    setTimeout(function () {
                        // Make an AJAX request to delete the file on the server
                        $.ajax({
                            url: filter_survey_report_ajax.ajax_url,
                            data: {
                                action: 'delete_survey_report_excel_file',
                                filename: response.data.filename, // Use the extracted filename
                                file_path: response.data.file_path, // Pass the file path
                            },
                            type: 'post',
                            success: function (deleteResult, deleteTextstatus) {
                                //console.log(deleteResult);
                                $('.rrf_download_excel_button').fadeOut(2000);
                                //console.log('File deleted from the server.');
                            },
                            error: function (deleteResult) {
                                //console.log(deleteResult);
                                //console.log('Failed to delete the file from the server.');
                            },
                        });
                    }, 5000); 
                })

                
            }

            
            $('.rrf_actual_user_based_report').html(tableData);
            $('.rrf_detailed_report').html(tableDataDetailed);
            
        });
    };



    /**
     * Get report for previous question button. Getting data from attibutes and render the chartData
     * @param  {object} e Windows Event Object
     */

    SurveyReport.prototype.goToPreviousQuestionReport = function( e ) {
        e.preventDefault();
        var preNumber = parseInt($('.rrf_after_filter_details_question_prev_button').attr('data-pre-number'));
        var totalQuestion = parseInt($('.rrf_after_filter_details_question_details').attr('data-total-question'));
        var nextNumber = parseInt($('.rrf_after_filter_details_question_next_button').attr('data-next-number'));
        var currentNumber = parseInt($('.rrf_after_filter_details_question_details').attr('data-current-question-number'));
        if (preNumber == 1) {
            $('.rrf_after_filter_details_question_prev_button').attr('disabled', 'disabled');
        }
        if(preNumber > 0) {
            e.data.surveyReport.renderChartData(preNumber-1);
            $('.rrf_after_filter_details_question_next_button').removeAttr('disabled');
            $('.rrf_after_filter_details_question_next_button').attr('data-next-number', (nextNumber - 1));
            $('.rrf_after_filter_details_question_prev_button').attr('data-pre-number', (preNumber - 1));
            $('.rrf_after_filter_details_question_details').attr('data-current-question-number', (currentNumber - 1));        
        }
    };

    /**
     * Get report for next question button. Getting data from attibutes and render the chartData
     * @param  {object} e Windows Event Object
     */

    SurveyReport.prototype.goToNextQuestionReport = function( e ) {
        e.preventDefault();
        var preNumber = parseInt($('.rrf_after_filter_details_question_prev_button').attr('data-pre-number'));
        var totalQuestion = parseInt($('.rrf_after_filter_details_question_details').attr('data-total-question'));
        var nextNumber = parseInt($('.rrf_after_filter_details_question_next_button').attr('data-next-number'));
        var currentNumber = parseInt($('.rrf_after_filter_details_question_details').attr('data-current-question-number'));
        if (nextNumber == totalQuestion) {
            $('.rrf_after_filter_details_question_next_button').attr('disabled', 'disabled');
        }
        if(nextNumber <= totalQuestion) {
            e.data.surveyReport.renderChartData(nextNumber-1);
            $('.rrf_after_filter_details_question_prev_button').removeAttr('disabled');
            $('.rrf_after_filter_details_question_next_button').attr('data-next-number', (nextNumber + 1));
            $('.rrf_after_filter_details_question_prev_button').attr('data-pre-number', (preNumber + 1));
            $('.rrf_after_filter_details_question_details').attr('data-current-question-number', (currentNumber + 1));
        }
    };

    /**
     * Get reports
     * @param  {object} e Windows Event Object
     */
    SurveyReport.prototype.getReports = function( e ) {
        e.preventDefault();
        e.data.surveyReport.renderChartData();
    };

    $( document ).ready(
		function() {
			var surveyReport = new SurveyReport();
		}
	);
})(jQuery)
;
