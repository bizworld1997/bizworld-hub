var gumStream; 						//stream from getUserMedia()
var recorder; 						//WebAudioRecorder object
var input; 							//MediaStreamAudioSourceNode  we'll be recording
var blobAudio;

(function ($) {
    /**
     * @memberOf $
     */
    $.wpProQuizFront = function (element, options) {

        const site_url = window.location.protocol + "//" + window.location.hostname + (window.location.port ? ":" + window.location.port : "");
        var $e = $(element);
        var config = options;
        var result_settings = {};
        var ld_blockly_response_data = [];
        var ld_h5p_response_data = [];
        var plugin = this;
        var results = new Object();
        var catResults = new Object();
        var startTime = 0;
        var currentQuestion = null;
        var quizSolved = [];
        var is_quiz_resume_in_process = "no";
        var question_resumed = [];
        var is_resume_save_event_attached = false;
        var lastButtonValue = '';
        var inViewQuestions = false;
        var currentPage = 1;
        var timespent = 0;
        var sending_timer = null;

        var cookie_name = '';
        var cookieSendTimer = false;
        var cookie_value = '';
        var cookieExpireDate = 0;
        var cookieSending = false;
        var quiz_resume_data = {};

        var bitOptions = {
            randomAnswer: 0,
            randomQuestion: 0,
            disabledAnswerMark: 0,
            checkBeforeStart: 0,
            preview: 0,
            cors: 0,
            isAddAutomatic: 0,
            quizSummeryHide: 0,
            skipButton: 0,
            reviewQustion: 0,
            autoStart: 0,
            forcingQuestionSolve: 0,
            hideQuestionPositionOverview: 0,
            formActivated: 0,
            maxShowQuestion: 0,
            sortCategories: 0
        };

        var quizStatus = {
            isQuizStart: 0,
            isLocked: 0,
            loadLock: 0,
            isPrerequisite: 0,
            isUserStartLocked: 0
        };

/*         // Initialize H5P variables
        var h5pCorrectCount = 0;
        var h5pIncorrectCount = 0;
        var h5pSuccess = false;

        document.addEventListener('readystatechange', function() {
            if (document.readyState === 'complete') {
                // Check if H5P is defined and has the necessary properties
                if (typeof H5P !== 'undefined' && H5P.externalDispatcher) {
                    // Listen for xAPI events
                    H5P.externalDispatcher.on('xAPI', function(event) {
                        const xAPI = event.data.statement;
        
                        // Get the visible H5P questions
                        const question = document.querySelector("li.wpProQuiz_listItem[data-type='kwf_h5p']:not([style='display: none;'])");
                        const h5pcheck = question.querySelector('input[name="check"]');
                        const stateInput = question.querySelector('input.h5p_game_state');
                        const correctInput = question.querySelector('input.correct_count');
                        const incorrectInput = question.querySelector('input.incorrect_count');
        
                        // Check if the verb is 'answered'
                        const verbIsAnswered = xAPI.verb.id === 'http://adlnet.gov/expapi/verbs/answered';
        
                        // Update correct and incorrect count based on the xAPI result
                        if (verbIsAnswered) {
                            console.log(xAPI.result);
                            if (xAPI.result.success) {
                                h5pCorrectCount++;
                                h5pSuccess = true;
                                if (config.mode == 2) {
                                    setTimeout(() => {
                                        h5pcheck.click();
                                    }, 1000);
                                    plugin.methode.checkQuestion();
                                    plugin.methode.nextQuestion();
                                }
                            } else {
                                h5pIncorrectCount++;
                                h5pSuccess = false;
                            }
                        }
        
                        // Update the values of the hidden inputs
                        stateInput.value = h5pSuccess;
                        correctInput.value = h5pCorrectCount;
                        incorrectInput.value = h5pIncorrectCount;
                    });
                } else {
                    console.warn('H5P or H5P.externalDispatcher is not available');
                }
            }
        }); */


        function decrypt(message, key) {
            var result = "";
            for (var i = 0; i < message.length; i++) {
              var charCode = message.charCodeAt(i);
              charCode = (charCode - key + 65536) % 65536;
              result += String.fromCharCode(charCode);
            }
            return result;
          }

        var globalNames = {
            check: 'input[name="check"]',
            next: 'input[name="next"]',
            tip: 'input[name="tip"]',
            questionList: '.wpProQuiz_questionList',
            skip: 'input[name="skip"]',
            singlePageLeft: 'input[name="wpProQuiz_pageLeft"]',
            singlePageRight: 'input[name="wpProQuiz_pageRight"]',
            save: 'input[name="save"]', //Added by webxity
            resume: 'input[name="resume"]' //Added by webxity
        };

        var globalElements = {
            back: $e.find('input[name="back"]'),
            next: $e.find(globalNames.next),
            quiz: $e.find('.wpProQuiz_quiz'),
            questionList: $e.find('.wpProQuiz_list'),
            results: $e.find('.wpProQuiz_results'),
            sending: $e.find('.wpProQuiz_sending'),
            quizStartPage: $e.find('.wpProQuiz_text'),
            timelimit: $e.find('.wpProQuiz_time_limit'),
            toplistShowInButton: $e.find('.wpProQuiz_toplistShowInButton'),
            listItems: $(),
            speak: $e.find('.speak_question'),
            save: $(".ld_advance_quiz_save"), //Added by webxity
            resume: $(".ld_advance_quiz_resume"), //Added by webxity
            save_as_next: $("#ld_advanced_save_as_next").val() //Added by webxity
        };

        var toplistData = {
            token: '',
            isUser: 0
        };

        var formPosConst = {
            START: 0,
            END: 1
        };

        var viewedQuestions = [];
        var checkedQuestions = [];
        var resumedQuestions = [];
        var saveQuizTrigger = 'button'; //Added by Webxity to save state trigger source

        //Added by Webxity - Start
        var retake_quiz_enabled = LDAdvancedQuizVars.retake_quiz_enabled;
        var quiz_question_timer_enabled = LDAdvancedQuizVars.quiz_disable_question_time_limit === "0";
        var is_negative_marking_enabled = LDAdvancedQuizVars.is_negative_marking_enabled;
        var lastViewedQuestion = 0;
        //Added by Webxity - End

        /**
         * @memberOf timelimit
         */
        if (LDAdvancedQuizVars.time_limit_enabled == 'on') {
            /**
         * @memberOf timelimit
         */
            var timelimit = {
                counter: config.timelimit,
                intervalId: 0,
                instance: {},
                // set cookie for different users and different quizzes
                timer_cookie: 'ldadv-time-limit-' + config.user_id + '-' + config.quizId,

                stop: function () {
                    if (this.counter) {
                        $.removeCookie(this.timer_cookie);
                        window.clearInterval(this.intervalId);
                        globalElements.timelimit.hide();
                    }
                },
                start: function () {
                    if (!this.counter) {
                        return;
                    }
                    this.timer_cookie
                    $.cookie.raw = true;

                    var full = this.counter * 1000;
                    var tick = jQuery.cookie(this.timer_cookie);
                    var limit = 0;

                    if (tick) {
                        limit = tick;
                    } else {
                        limit = this.counter;
                    }
                    
                    const resume_data = learndash_prepare_quiz_resume_data(config);
                    if (resume_data !== false) {
                        if (resume_data[this.timer_cookie]) {
                            limit = resume_data[this.timer_cookie];
                        }
                    }
                    

                    var x = limit * 1000;

                    var $timeText = globalElements.timelimit.find('span').text(plugin.methode.parseTime(limit));
                    var $timeDiv = globalElements.timelimit.find('.wpProQuiz_progress');

                    globalElements.timelimit.show();

                    var beforeTime = +new Date();

                    this.intervalId = window.setInterval(function () {
                        var diff = (+new Date() - beforeTime);
                        var remainingTime = x - diff;

                        if (diff >= 500) {
                            tick = remainingTime / 1000;
                            $timeText.text(plugin.methode.parseTime(Math.ceil(tick)));
                            $.cookie(this.timer_cookie, tick);
                        }

                        $timeDiv.css('width', (remainingTime / full * 100) + '%');

                        if (remainingTime <= 0) {
                            this.stop();
                            plugin.methode.finishQuiz(true);
                        }
                    }.bind(this), 16);

                    if (config.quiz_resume_enabled === '1' && !cookieSendTimer) {
                        plugin.methode.startCookieSendTimer();
                    }
                }
            };
        } else {
            var timelimit = (function () {
                var _counter = config.timelimit;
                var _intervalId = 0;
                var instance = {};

                // set cookie for different users and different quizzes
                var timer_cookie = "ldadv-time-limit-" + config.user_id + "-" + config.quizId;

                instance.stop = function () {
                    if (_counter) {
                        $.removeCookie(timer_cookie);
                        window.clearInterval(_intervalId);
                        globalElements.timelimit.hide();
                        _intervalId = 0;
                    }
                };
                instance.getInterval = function () {
                    return _intervalId;
                };
                //section by webxity
                instance.pause = function () {
                    if (_counter) {
                        //$.removeCookie(timer_cookie);
                        window.clearInterval(_intervalId);
                        globalElements.timelimit.hide();
                        _intervalId = 0;
                    }
                };
                //End section by webxity;
                instance.start = function () {

                    //section by webxity
                    var differnt_limit = $("#ld_advanced_question_time_limit").val();

                    if (differnt_limit == 'yes' && quiz_question_timer_enabled) {
                        _counter = config.timelimit;
                    }
                    if (_counter == 0) {
                        _counter.NaN;
                    }
                    //End section by webxity;

                    if (!_counter) return;

                    $.cookie.raw = true;

                    var full = _counter * 1000;
                    var tick = $.cookie(timer_cookie);
                    var limit = tick ? tick : _counter;
                    var x = limit * 1000;

                    var $timeText = globalElements.timelimit
                        .find("span")
                        .text(plugin.methode.parseTime(limit));
                    var $timeDiv = globalElements.timelimit.find(".wpProQuiz_progress");

                    globalElements.timelimit.show();

                    var beforeTime = +new Date();

                    _intervalId = window.setInterval(function () {
                        var diff = +new Date() - beforeTime;
                        var remainingTime = x - diff;

                        if (diff >= 500) {
                            tick = remainingTime / 1000;
                            $timeText.text(plugin.methode.parseTime(Math.ceil(tick)));
                            $.cookie(timer_cookie, tick);
                        }

                        $timeDiv.css("width", (remainingTime / full) * 100 + "%");

                        if (remainingTime <= 0) {
                            instance.stop();

                            //Section by webxity
                            var differnt_limit = $("#ld_advanced_question_time_limit").val();
                            if (differnt_limit == "yes" && quiz_question_timer_enabled) plugin.methode.nextQuestion();
                            else {
                                plugin.methode.finishQuiz(true);
                            }

                            $(".wp_pro_quiz_message")
                                .html("")
                                .css("display", "none");
                            //End Section by webxity
                        }
                    }, 16);
                };

                return instance;
            })();


        }
        var current_index = 0;
        //var mySwipe = null;
        var mySwipe = [];
        var not_started_yet = true;
        function myswipefunction() {
            mySwipe = [];
            var swipe_elements = document.getElementsByClassName(
                "laq_advanced_swipe_questions_slides"
            );
            for (var i = 0; i < swipe_elements.length; i++) {
                var swipe_element = swipe_elements[i];
                var currid = mySwipe.length;
                mySwipe[currid] = $.laq_slide(
                    swipe_element,
                    $e,
                    plugin.methode,
                    config
                );
            }
        }

/*         function speakQuestion() {
            // Create a SpeechSynthesisUtterance
            const utterance = new SpeechSynthesisUtterance("Don't forget to Subscribe");
          
            // Select a voice
            const voices = speechSynthesis.getVoices();
            utterance.voice = voices[5]; // Choose a specific voice
            console.log(speechSynthesis);
            // Speak the text
            speechSynthesis.speak(utterance);
          } */
        
        /* function speakQuestion(text) {
            // Create a SpeechSynthesisUtterance with the dynamic text
            const utterance = new SpeechSynthesisUtterance(text);
            
            // Get the language from the <html> tag
            const lang = document.documentElement.lang || 'en-US'; // Default to 'en-US' if lang attribute is missing
            
            // Function to set the voice and speak the text
            function setVoice() {
                const voices = speechSynthesis.getVoices();
                const selectedVoice = voices.find(voice => voice.lang === lang);
            
                if (selectedVoice) {
                    utterance.voice = selectedVoice;
                    utterance.rate = 0.8; // Speed
                } else {
                console.warn('No matching voice found for the language:', lang);
                }
            
                // Speak the text
                speechSynthesis.speak(utterance);
            }
            
            // Ensure voices are loaded before setting the voice
            if (speechSynthesis.getVoices().length === 0) {
                speechSynthesis.addEventListener('voiceschanged', setVoice);
            } else {
                setVoice();
            }
        } */

        function speakQuestion(text, callback) {
            const utterance = new SpeechSynthesisUtterance(text);
          
            // Get the language from the <html> tag
            const lang = document.documentElement.lang || 'en-US';
            
            // Function to set the voice once voices are loaded
            function setVoice() {
              const voices = speechSynthesis.getVoices();
              const selectedVoice = voices.find(voice => voice.lang === lang);
              
              if (selectedVoice) {
                  utterance.voice = selectedVoice;
                  utterance.rate = 0.8; // Speed
              } else {
                console.warn('No matching voice found for the language:', lang);
              }
          
              // Speak the text
              speechSynthesis.speak(utterance);
          
              // Trigger callback after speaking is done
              utterance.onend = function() {
                if (typeof callback === 'function') {
                  callback();
                }
              };
            }
          
            if (speechSynthesis.getVoices().length === 0) {
              speechSynthesis.addEventListener('voiceschanged', setVoice);
            } else {
              setVoice();
            }
        }
          
          function speakAnswers() {
            // Get all answers inside the wpProQuiz_questionList
            const answers = $('.wpProQuiz_questionList .wpProQuiz_questionListItem label').map(function() {
              // Extract the text from the label and remove special characters like ')'
              return $(this).text().replace(/[^\w\sÀ-ÿ]/g, ''); // Keep words, spaces, and accented characters
            }).get();
          
            // Create an utterance for each answer
            answers.forEach(function(answer, index) {
              const utterance = new SpeechSynthesisUtterance(`${index + 1}. ${answer}`);
              
              const voices = speechSynthesis.getVoices();
              const lang = document.documentElement.lang || 'en-US';
              const selectedVoice = voices.find(voice => voice.lang === lang);
              
              if (selectedVoice) {
                utterance.voice = selectedVoice;
              }
          
              // Speak the answer
              speechSynthesis.speak(utterance);
            });
          }

        /**
         * @memberOf reviewBox
         */
		const reviewBox = new (function () {
			let $contain = [],
				$cursor = [],
				$list = [],
				$items = [];
			let x = 0,
				offset = 0,
				diff = 0,
				top = 0,
				max = 0;
			const itemsStatus = [];

			this.init = function () {
				$contain = $e.find('.wpProQuiz_reviewQuestion');
				$cursor = $contain.find('div');
				$list = $contain.find('ol');
				$items = $list.children();

				if (config.mode != 2) {
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-correct'
					).hide();
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-incorrect'
					).hide();
				}

				this.reset();

				const resume_data = learndash_prepare_quiz_resume_data(config);
				if (config.ld_script_debug == true) {
					console.log('resume_data[%o]', resume_data);
				}

				if (typeof resume_data.reviewBox !== 'undefined') {
					jQuery(resume_data.reviewBox).each(function (idx, item) {
						if (typeof item === 'object') {
							const item_tmp = item;
							item = {};
							if (typeof item_tmp.solved !== 'undefined') {
								item.solved = true;
							}

							if (typeof item_tmp.correct !== 'undefined') {
								item.correct = true;
							}

							if (typeof item_tmp.incorrect !== 'undefined') {
								item.incorrect = true;
							}

							if (typeof item_tmp.skip !== 'undefined') {
								item.skip = true;
							}

							if (typeof item_tmp.review !== 'undefined') {
								item.review = true;
							}
						}
						itemsStatus[idx] = item;
                        setColor(idx);
                        //console.log(item);
                        
                    });
                    //console.log(resume_data.reviewBox);
				}

				$cursor.on('mousedown', function (e) {
					e.preventDefault();
					e.stopPropagation();

					offset = e.pageY - $cursor.offset().top + top;

					$(document).on('mouseup.scrollEvent', endScroll);
					$(document).on('mousemove.scrollEvent', moveScroll);
				});

				$items.on('click', function (e) {
					plugin.methode.showQuestion($(this).index());
				});

				$e.on('questionSolved', function (e) {
					itemsStatus[e.values.index].solved = e.values.solved;
                    setColor(e.values.index);
					updateItemsStatus();
				});

				$e.on('questionSolvedCorrect', function (e) {
					itemsStatus[e.values.index].correct = true;
					setColor(e.values.index);
					updateItemsStatus();
				});

				$e.on('questionSolvedIncorrect', function (e) {
					itemsStatus[e.values.index].incorrect = true;
					setColor(e.values.index);
					updateItemsStatus();
				});

				$e.on('changeQuestion', function (e) {
					// On Matrix sort questions we need to set the sort capture UL to full height.
					if (e.values.item[0] != 'undefined') {
						const questionItem = e.values.item[0];
						plugin.methode.setupMatrixSortHeights();
					}
                    //console.log('changed');
					$items.removeClass('wpProQuiz_reviewQuestionTarget');
					//$items.removeClass('wpProQuiz_reviewQuestionSolved');
					//$items.removeClass('wpProQuiz_reviewQuestionReview');

					$items
						.eq(e.values.index)
						.addClass('wpProQuiz_reviewQuestionTarget');
					//updateItemsStatus();

					scroll(e.values.index);
				});

				$e.on('skipQuestion', function (e) {
					itemsStatus[e.values.index].skip =
						!itemsStatus[e.values.index].skip;
					setColor(e.values.index);
					updateItemsStatus();
				});

				$e.on('reviewQuestion', function (e) {
					itemsStatus[e.values.index].review =
						!itemsStatus[e.values.index].review;
					setColor(e.values.index);
					updateItemsStatus();
                });
                
                /* if ('speechSynthesis' in window) {
                    // Speech Synthesis is supported
                    globalElements.speak.on('click', function (e) {
                      speakQuestion($(this).closest('.wpProQuiz_question').find('.wpProQuiz_question_text p').text());
                    });
                  } else {
                    // Handle unsupported case
                  } */
                
            if ('speechSynthesis' in window) {
                globalElements.speak.on('click', function (e) {
                    const questionText = $(this).closest('.wpProQuiz_question').find('.wpProQuiz_question_text p').text();
                    speakQuestion(questionText, function() {
                    // After speaking the question, speak the answers after a timeout (e.g., 2 seconds)
                    setTimeout(speakAnswers, 2000);
                    });
                });
                } else {
                // Handle unsupported case
                }

				/*
				$contain.on('mousewheel DOMMouseScroll', function(e) {
					e.preventDefault();

					var ev = e.originalEvent;
					var w = ev.wheelDelta ? -ev.wheelDelta / 120 : ev.detail / 3;
					var plus = 20 * w;

					var x = top - $list.offset().top  + plus;

					if(x > max)
						x = max;

					if(x < 0)
						x = 0;

					var o = x / diff;

					$list.attr('style', 'margin-top: ' + (-x) + 'px !important');
					$cursor.css({top: o});

					return false;
				});
				*/

                // Initialize H5P variables
                var h5pCorrectCount = 0;
                var h5pIncorrectCount = 0;
                var h5pSuccess = false;

                // Check if H5P is defined and has the necessary properties
                if (typeof H5P !== 'undefined' && H5P.externalDispatcher) {
                    // Listen for xAPI events
                    H5P.externalDispatcher.on('xAPI', function(event) {
                        const xAPI = event.data.statement;
        
                        // Get the visible H5P questions
                        const question = document.querySelector("li.wpProQuiz_listItem[data-type='kwf_h5p']:not([style='display: none;'])");
                        const h5pcheck = question.querySelector('input[name="check"]');
                        const stateInput = question.querySelector('input.h5p_game_state');
                        const correctInput = question.querySelector('input.correct_count');
                        const incorrectInput = question.querySelector('input.incorrect_count');
        
                        // Check if the verb is 'answered'
                        const verbIsAnswered = xAPI.verb.id === 'http://adlnet.gov/expapi/verbs/answered';
        
                        // Update correct and incorrect count based on the xAPI result
                        if (verbIsAnswered) {
                            //console.log(xAPI.result);
                            if (xAPI.result.success) {
                                h5pCorrectCount++;
                                h5pSuccess = true;
                                setTimeout(() => {
                                    plugin.methode.nextQuestion();
                                }, 2000);
                                setTimeout(() => {
                                    plugin.methode.checkQuestion();
                                }, 1000);
                            } else {
                                h5pIncorrectCount++;
                                h5pSuccess = false;
                            }
                        }
        
                        // Update the values of the hidden inputs
                        stateInput.value = h5pSuccess;
                        correctInput.value = h5pCorrectCount;
                        incorrectInput.value = h5pIncorrectCount;
                    });
                    console.warn('H5P is available');
                } else {
                    console.warn('H5P or H5P.externalDispatcher is not available');
                }

			};

			this.show = function (save) {
				if (bitOptions.reviewQustion) {
					$contain.parent().show();
				}

				$e.find('.wpProQuiz_reviewDiv .wpProQuiz_button2').show();

				if (save) {
					return;
				}

				$list.attr('style', 'margin-top: 0px !important');
				$cursor.css({ top: 0 });

				const h = $list.outerHeight();
				const c = $contain.height();
				x = c - $cursor.height();
				offset = 0;
				max = h - c;
				diff = max / x;

				//this.reset();

				if (h > 100) {
					$cursor.show();
				}

				top = $cursor.offset().top;
			};

			this.hide = function () {
				$contain.parent().hide();
			};

			this.toggle = function () {
				if (bitOptions.reviewQustion) {
					// The toggle is called after the quiz submit. So we want to hide the 'review' and 'answered' legend items.
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-current'
					).hide();
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-review'
					).hide();
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-answered'
					).hide();

					// And show the 'correct' and 'incorrect' indicators.
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-correct'
					).show();
					$(
						'.wpProQuiz_reviewLegend li.learndash-quiz-review-legend-item-incorrect'
					).show();

					$contain.parent().toggle();
					$items.removeClass('wpProQuiz_reviewQuestionTarget');
					$e.find('.wpProQuiz_reviewDiv .wpProQuiz_button2').hide();

					$list.attr('style', 'margin-top: 0px !important');
					$cursor.css({ top: 0 });

					const h = $list.outerHeight();
					const c = $contain.height();
					x = c - $cursor.height();
					offset = 0;
					max = h - c;
					diff = max / x;

					if (h > 100) {
						$cursor.show();
					}

					top = $cursor.offset().top;
				}
			};

			this.reset = function () {
				for (let i = 0, c = $items.length; i < c; i++) {
					itemsStatus[i] = {};
				}
                //console.log($items);
				$items.removeClass('wpProQuiz_reviewQuestionTarget').css('background-color', '');
				$items.removeClass('wpProQuiz_reviewQuestionTarget');
				$items.removeClass('wpProQuiz_reviewQuestionSolved');
				$items.removeClass('wpProQuiz_reviewQuestionReview');
			};

			function scroll(index) {
				/*
				var $item = $items.eq(index);
				var iTop = $item.offset().top;
				var cTop = $contain.offset().top;
				var calc = iTop - cTop;

				if((calc - 4) < 0 || (calc + 32) > 100) {
					var x = cTop - $items.eq(0).offset().top - (cTop - $list.offset().top)  + $item.position().top;

					if(x > max)
						x = max;

					var o = x / diff;

					$list.attr('style', 'margin-top: ' + (-x) + 'px !important');
					$cursor.css({top: o});
				}
				*/
			}

			function setColor(index) {
				const itemStatus = itemsStatus[index];

				$items
					.eq(index)
					.removeClass(
						'wpProQuiz_reviewQuestionSolved wpProQuiz_reviewQuestionReview wpProQuiz_reviewQuestionSkip'
					);

				if (0 === Object.keys(itemStatus).length) {
					return;
				}

                let css_class = '';

				if (itemStatus.correct) {
					css_class = 'wpProQuiz_reviewQuestionSolvedCorrect';
				} else if (itemStatus.incorrect) {
                    css_class = 'wpProQuiz_reviewQuestionSolvedIncorrect';
                    
                }
                else if (itemStatus.skip === true) {
					css_class = 'wpProQuiz_reviewQuestionSkip';
                }
                else if (
					itemStatus.solved === true ||
                    itemStatus.solved === false                       
                ) {             
					css_class = 'wpProQuiz_reviewQuestionSolved';
				} else if (itemStatus.review) {
					css_class = 'wpProQuiz_reviewQuestionReview';
				} else if (itemStatus.skip) {
					css_class = 'wpProQuiz_reviewQuestionSkip';
                }

				if (css_class != '') {
					$items.eq(index).addClass(css_class);
				}
			}

			function moveScroll(e) {
				e.preventDefault();

				let o = e.pageY - offset;

				if (o < 0) {
					o = 0;
				}

				if (o > x) {
					o = x;
				}

				const v = diff * o;

				$list.attr('style', 'margin-top: ' + -v + 'px !important');

				$cursor.css({ top: o });
			}

			function endScroll(e) {
				e.preventDefault();

				$(document).unbind('.scrollEvent');
			}

			function updateItemsStatus() {
				plugin.methode.saveMetaDataToCookie({ reviewBox: itemsStatus });
			}
		})();

        function QuestionTimer() {
            var questionStartTime = 0;
            var currentQuestionId = -1;

            var quizStartTimer = 0;
            var isQuizStart = false;

            this.questionStart = function (questionId) {
                if (currentQuestionId != -1)
                    this.questionStop();
                //Section by webxity
                if (LDAdvancedQuizVars.time_limit_enabled != 'on') {
                    $e.find(".wpProQuiz_questionList").each(function () {
                        var $this = $(this);
                        var question_Id = $this.data("question_id");
                        if (question_Id == questionId) {
                            var tmLimit = $(this)
                                .parent(".wpProQuiz_question")
                                .siblings(".ld_advanced_time_limit")
                                .val();
                            config.timelimit = parseInt(tmLimit);
                        }
                    });

                    var differnt_limit = $("#ld_advanced_question_time_limit").val();
                    if (differnt_limit == "yes" && quiz_question_timer_enabled) {
                        timelimit.start();
                    }
                    //End Section by webxity
                }
                currentQuestionId = questionId;
                questionStartTime = +new Date();
            };

            this.questionStop = function () {
                if (currentQuestionId == -1) return;

                if (LDAdvancedQuizVars.time_limit_enabled != 'on') {
                    //Section by webxity
                    var differnt_limit = $("#ld_advanced_question_time_limit").val();
                    if (differnt_limit == "yes" && quiz_question_timer_enabled) {
                        timelimit.stop();
                    }
                    //End Section by webxity
                }
                results[currentQuestionId].time += Math.round(
                    (new Date() - questionStartTime) / 1000
                );

                currentQuestionId = -1;
            };

			this.startQuiz = function () {
				if (isQuizStart) {
					this.stopQuiz();
				}

				quizStartTimer = +new Date();

				// Use server start time when quiz is resumed.
				if (
					config.quiz_resume_enabled === '1' &&
					typeof config.quiz_resume_quiz_started === 'string'
				) {
					if ('0' !== config.quiz_resume_quiz_started) {
						quizStartTimer = parseInt(
							config.quiz_resume_quiz_started,
							10
						);
					}
				}

				isQuizStart = true;
			};
			this.getQuizStart = function () {
				if (!isQuizStart) {
					return;
				}
				return quizStartTimer;
			};
			this.stopQuiz = function () {
				if (!isQuizStart) {
					return;
				}

				quizEndTimer = +new Date();
				results.comp.quizTime += Math.round(
					(quizEndTimer - quizStartTimer) / 1000
				);

				results.comp.quizEndTimestamp = quizEndTimer;
				results.comp.quizStartTimestamp = quizStartTimer;

				isQuizStart = false;
			};

            this.init = function () { };
        }

        var questionTimer = new QuestionTimer();

        var readResponses = function (name, data, $question, $questionList, lockResponse) {
            //if (config.ld_script_debug == true) {
            //	console.log('readResponses: name[%o], data[%o], $question[%o], $questionList[%o], lockResponse[%o]', name, data, $question, $questionList, lockResponse);
            //}

            if (lockResponse == undefined) {
                lockResponse = true;
            }
            var response = {};
            var func = {
                singleMulti: function () {
                    var input = $questionList.find('.wpProQuiz_questionInput');
                    if (lockResponse == true) {
                        $questionList.find('.wpProQuiz_questionInput').attr('disabled', 'disabled');
                    }
                    //$questionList.children().each(function(i) {
                    // Changed in v2.3 from the above. children() was pickup up some other random HTML elements within the UL like <p></p>.
                    // Now we are targetting specifically the .wpProQuiz_questionListItem HTML elements.
                    jQuery('.wpProQuiz_questionListItem', $questionList).each(function (i) {
                        var $item = $(this);
                        var index = $item.attr('data-pos');
                        if (typeof index !== 'undefined') {
                            response[index] = input.eq(i).is(':checked');
                        }
                    });
                },

                sort_answer: function () {
                    var $items = $questionList.children('li.wpProQuiz_questionListItem');
                    var idx = 0;
                    $items.each(function (item_idx, item) {
                        var data_pos = jQuery(item).data('pos');
                        if (typeof data_pos !== 'undefined') {
                            response[idx] = data_pos;
                            idx++;
                        }
                    });

                    if (lockResponse == true) {
                        $questionList.sortable("destroy");
                    }
                },

                matrix_sort_answer: function () {
                    var $items = $questionList.children();
                    var matrix = new Array();
                    statistcAnswerData = { 0: -1 };

                    $items.each(function () {
                        var $this = $(this);
                        var id = $this.attr("data-pos");
                        var $stringUl = $this.find(".wpProQuiz_maxtrixSortCriterion");
                        var $stringItem = $stringUl.children();

                        if ($stringItem.length)
                            statistcAnswerData[$stringItem.attr("data-pos")] = id;

                        response = statistcAnswerData;
                    });
                    if (lockResponse == true) {
                        $question
                            .find(
                                ".wpProQuiz_sortStringList, .wpProQuiz_maxtrixSortCriterion"
                            )
                            .sortable("destroy");
                    }
                },

                free_answer: function () {
                    var $li = $questionList.children();
                    var value = $li.find(".wpProQuiz_questionInput").val();
                    if (lockResponse == true) {
                        $li.find(".wpProQuiz_questionInput").attr("disabled", "disabled");
                    }
                    response = value;
                },

                cloze_answer: function () {
                    response = {};
                    $questionList.find(".wpProQuiz_cloze").each(function (i, v) {
                        var $this = $(this);
                        var cloze = $this.children();
                        var input = cloze.eq(0);
                        var span = cloze.eq(1);
                        var inputText = plugin.methode.cleanupCurlyQuotes(input.val());
                        response[i] = inputText;
                        if (lockResponse == true) {
                            input.attr("disabled", "disabled");
                        }
                    });
                },

                assessment_answer: function () {
                    correct = true;
                    var $input = $questionList.find('.wpProQuiz_questionInput');
                    if (lockResponse == true) {
                        $questionList.find('.wpProQuiz_questionInput').attr('disabled', 'disabled');
                    }
                    var val = 0;

                    $input.filter(":checked").each(function () {
                        val += parseInt($(this).val());
                    });

                    response = val;
                },

                essay: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");
                    if (lockResponse == true) {
                        $questionList
                            .find(".wpProQuiz_questionEssay")
                            .attr("disabled", "disabled");
                    }

                    var essayText = $questionList.find(".wpProQuiz_questionEssay").val();
                    var essayFiles = $questionList
                        .find("#uploadEssayFile_" + question_id)
                        .val();

                    if (typeof essayText != "undefined") {
                        response = essayText;
                    }

                    if (typeof essayFiles != "undefined") {
                        response = essayFiles;
                    }
                },
                laq_jumbled_sentence: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");
                    var jumbled = [];
                    var is_added_already = [];

                    $question.find(".question_options").each(function (i) {
                        var $item = $(this);
                        var data_id = $item.attr('id');

                        if ($item.data('pts_for_each_usage') == 'no') {
                            jumbled[jumbled.length] = {
                                id: $item.attr("id"),
                                name: $item.attr("name"),
                                pts_each_usage: $item.data('pts_for_each_usage'),
                                option: $item.val(),
                                correct: $question
                                    .find(".correct_options")
                                    .eq(i)
                                    .val(),
                                pts: $question
                                    .find(".correct_points")
                                    .eq(i)
                                    .val()
                            };
                        } else {
                            if (!in_array(is_added_already, $item.attr('id'))) {
                                is_added_already[data_id] = $item.attr('id');
                                jumbled[jumbled.length] = {
                                    id: $item.attr("id"),
                                    name: $item.attr("name"),
                                    pts_each_usage: $item.data('pts_for_each_usage'),
                                    option: $item.val(),
                                    correct: $question
                                        .find(".correct_options")
                                        .eq(i)
                                        .val(),
                                    pts: $question
                                        .find(".correct_points")
                                        .eq(i)
                                        .val()
                                };
                            }
                        }
                    });
                    response = jumbled;

                    if (lockResponse == true) {
                        $questionList
                            .find(".laq_jumbled_sentence_dropdown")
                            .attr("disabled", "disabled");
                    }
                },
                laq_jumble_dnd_sentence: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");
                    var jumbled = [];
                    var is_added_already = [];

                    $question.find(".ldavq-jumbled-dnd-dropzone").each(function (i) {
                        var $item = $(this);
                        var data_id = $item.data('id');

                        var ld_adv_correct = $question.find('#correct_options' + data_id).val();
                        var ld_adv_pts = $question.find('#correct_points' + data_id).val();

                        if ($item.data('pts_for_each_usage') == 'no') {
                            jumbled[jumbled.length] = {
                                id: $item.attr("id"),
                                name: $item.attr("name"),
                                pts_each_usage: $item.data('pts_for_each_usage'),
                                option: $item.val(),
                                correct: ld_adv_correct,
                                pts: ld_adv_pts
                            };
                        } else {
                            if (!in_array(is_added_already, $item.attr('id'))) {
                                is_added_already[data_id] = $item.attr('id');
                                jumbled[jumbled.length] = {
                                    id: $item.attr("id"),
                                    name: $item.attr("name"),
                                    pts_each_usage: $item.data('pts_for_each_usage'),
                                    option: $item.val(),
                                    correct: ld_adv_correct,
                                    pts: ld_adv_pts
                                };
                            }
                        }
                    });

                    response = jumbled;

                    if (lockResponse == true) {
                        $questionList
                            .find(".ldavq-jumbled-dnd-dropzone")
                            .attr("disabled", "disabled");
                    }
                },
                laq_swipe_questions: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");
                    var swipes = [];
                    $question.find(".laq_advanced_swipe_selection").each(function (i) {
                        var $item = $(this);
                        swipes[swipes.length] = {
                            id: $item.attr("id"),
                            name: $item.attr("name"),
                            pts_each_usage: $item.data('pts_for_each_usage'),
                            selection: $item.val(),
                            attempted: $question
                                .find(".laq_advanced_swipe_attempted")
                                .eq(i)
                                .val(),
                            correct: $question
                                .find(".laq_advanced_swipe_correct")
                                .eq(i)
                                .val(),
                            pts: $question
                                .find(".laq_advanced_swipe_points")
                                .eq(i)
                                .val()
                        };
                    });
                    response = swipes;
                },
                laq_calculated_formula: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");

                    var calculations = [];

                    $question
                        .find(".laq_advanced_calculated_selection")
                        .each(function (i) {
                            var $item = $(this);
                            var data_id = $item.attr('id');
                            calculations[calculations.length] = {
                                id: data_id,
                                selection: $item.val(),
                                correct: $question
                                    .find(".laq_advanced_calculated_correct")
                                    .eq(i)
                                    .val(),
                                variables: $question.find('.card_calculation').eq(i).data('formula_values'),
                                work: $question
                                    .find(".ld-advanced-calculated-work")
                                    .eq(i)
                                    .val(),
                                pts: $question
                                    .find(".laq_advanced_calculated_points")
                                    .eq(i)
                                    .val()
                            };
                        });

                    response = calculations;
                },
                laq_audio_questions: function () {
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");
                    if (lockResponse == true) {
                        $questionList
                            .find(".wpProQuiz_questionEssay")
                            .attr("disabled", "disabled");
                    }
                                   
                    var audioFiles = $("#uploadAudioFile_" + question_id).val();
                   
                    if (typeof audioFiles != "undefined") {
                        response = audioFiles;
                    }
                },
                kwf_blockly: function () {               
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");

                    var blocklys = [];
                    var today = new Date();
                    var key = today.getDate();

                    $question.each(function (i) {
                        var $item = $(this).find(".blockly_game_container");
                            blocklys[blocklys.length] = {
                                id: question_id,
                                correct: decrypt($item
                                    .find(".blockly_game_state")
                                    .eq(i)
                                    .val(), key),
                                correct_count: $item
                                    .find(".correct_count")
                                    .eq(i)
                                    .val(),
                                incorrect_count: $item
                                    .find(".incorrect_count")
                                    .eq(i)
                                    .val(),
                                answer_result: $item
                                    .find(".answer_result")
                                    .eq(i)
                                    .val(),
                            };
                        });
                    response = blocklys;
                },
                kwf_h5p: function () {
                  
                    var question_id = $question
                        .find("ul.wpProQuiz_questionList")
                        .data("question_id");

                    var h5ps = [];
                    
                    $question.each(function (i) {
                        var $item = $(this).find(".kwf_h5p_container");                       
                        h5ps[h5ps.length] = {
                            id: question_id,
                            correct: $item
                                .find(".h5p_game_state")
                                .eq(i)
                                .val(),
                            correct_count: $item
                                .find(".correct_count")
                                .eq(i)
                                .val(),
                            incorrect_count: $item
                                .find(".incorrect_count")
                                .eq(i)
                                .val(),
                            pts: $item
                                .find(".q_points")
                                .eq(i)
                                .val()
                        };
                    });

                    //console.log('h5ps : ', h5ps);

                    response = h5ps;
                },                
            };
            func[name]();

            return { response: response };
        };

        function in_array(arr, obj) {
            for (var i = 0; i < arr.length; i++) {
                if (arr[i] == obj) return true;
            }
        }

        // Called from the Cookie handler logic. If the Quiz is loaded and a cookie is present the values of the cookie are used
        // to set the Quiz elements here. Once the value is set we call the trigger 'questionSolved' to update the question overview panel.
        function setResponse(
            question_data,
            question_value,
            question,
            $questionList,
            lockQuestion
        ) {
            var lockQuestion = lockQuestion || false;           
            if (question_data.type == "single" || question_data.type == "multiple") {
                $questionList.children().each(function (i) {
                    var $item = $(this);
                    var index = $item.attr("data-pos");               
                    if (question_value[index] != undefined) {
                        var index_value = question_value[index];
                        if (index_value == true) {
                            $(".wpProQuiz_questionInput", $item).prop("checked", "checked");
                            if (lockQuestion) {
								question
									.find('.wpProQuiz_questionInput')
									.attr('disabled', 'disabled');
								question
									.find('.wpProQuiz_questionInput')
									.css('pointer-events', 'none');

								navigationElementslockQuestion(question);
							}
                            $e.trigger({
                                type: "questionSolved",
                                values: {
                                    item: question,
                                    index: question.index(),
                                    solved: true
                                }
                            });
                        }
                    }
                });
            } else if (question_data.type == "free_answer") {
                question_value = learndash_decodeHTML(question_value);

				$questionList.children().each(function (i) {
					const $item = $(this);
					$('.wpProQuiz_questionInput', this).val(question_value);
					if (lockQuestion) {
						$('.wpProQuiz_questionInput', this).attr(
							'disabled',
							'disabled'
						);
						$('.wpProQuiz_questionInput', this).css(
							'pointer-events',
							'none'
						);

						navigationElementslockQuestion(question);
					}
				});
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "sort_answer") {
                jQuery.each(question_value, function (pos, key) {
                    var this_li = $('li.wpProQuiz_questionListItem[data-pos="' + key + '"]', $questionList);
                    var this_li_inner = $('div.wpProQuiz_sortable', this_li);
                    var this_li_inner_value = $(this_li_inner).text();

                    jQuery($questionList).append(this_li);
                    if (lockQuestion) {
						jQuery($questionList).sortable();
						jQuery($questionList).sortable('disable');
						navigationElementslockQuestion(question);
					}

                });
                $e.trigger({ type: 'questionSolved', values: { item: question, index: question.index(), solved: true } });
            } else if (question_data.type == "matrix_sort_answer") {
                jQuery.each(question_value, function (pos, key) {
                    var question_response_item = $(
                        '.wpProQuiz_matrixSortString .wpProQuiz_sortStringList li[data-pos="' +
                        pos +
                        '"]',
                        question
                    );
                    var question_destination_outer_li = $(
                        'li.wpProQuiz_questionListItem[data-pos="' +
                        key +
                        '"] ul.wpProQuiz_maxtrixSortCriterion',
                        $questionList
                    );

                    jQuery(question_response_item).appendTo(
                        question_destination_outer_li
                    );
                    if (lockQuestion) {
						jQuery(question_destination_outer_li).sortable();
						jQuery(question_destination_outer_li).sortable(
							'disable'
						);
						navigationElementslockQuestion(question);
					}
                });
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "cloze_answer") {
                // Get the input fields within the questionList parent
                jQuery(
					'span.wpProQuiz_cloze input[type="text"]',
					$questionList
				).each(function (index) {
					if (typeof question_value[index] !== 'undefined') {
						$(this).val(
							learndash_decodeHTML(question_value[index])
						);
						if (lockQuestion) {
							$(this).attr('disabled', 'disabled');
							navigationElementslockQuestion(question);
						}
					}
				});
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "assessment_answer") {
                $('input.wpProQuiz_questionInput[value="' + question_value + '"]', $questionList).attr('checked', 'checked');
                if (lockQuestion) {
                    $('input.wpProQuiz_questionInput[value="' + question_value + '"]', $questionList).attr('disabled', 'disabled');
                    navigationElementslockQuestion(question);
                }
                $e.trigger({ type: 'questionSolved', values: { item: question, index: question.index(), solved: true } });
            } else if (question_data.type == "essay") {
                // The 'essay' value is generic. We need to figure out if this is an upload or inline essay.
                if ($questionList.find("#uploadEssayFile_" + question_data.id).length) {
                    var question_input = $questionList.find(
                        "#uploadEssayFile_" + question_data.id
                    );
                    $(question_input).val(question_value);
                    $("<p>" + basename(question_value) + "</p>").insertAfter(
                        question_input
                    );
                    $e.trigger({
                        type: "questionSolved",
                        values: { item: question, index: question.index(), solved: true }
                    });
                } else if ($questionList.find(".wpProQuiz_questionEssay").length) {
                    $questionList.find(".wpProQuiz_questionEssay").html(question_value);
                    $e.trigger({
                        type: "questionSolved",
                        values: { item: question, index: question.index(), solved: true }
                    });
                }
            }
            else if (question_data.type == "kwf_blockly") {
                // Create a new object for each blockly question response
                let savedData = question_value[0] || {}; // Assuming question_value is an array
                console.log(' Blockly' , question_data);
                
                // Trigger an event indicating the question is solved
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            
                // Create a new response object for the current question
                var current_blockly_response_data = {
                    id: savedData.id,
                    correct: savedData.correct || '',
                    correct_count: savedData.correct_count || '',
                    incorrect_count: savedData.incorrect_count || '',
                    answerResult: savedData.answer_result || ''
                };
            
                // Use the question ID as the key to store the response object
                ld_blockly_response_data[savedData.id] = current_blockly_response_data;

                //TODO Set results
                var question_id = question_data.id;

                //console.log(ld_blockly_response_data);
                //console.log(results);
                //console.log(question_id);            
            }
            
            else if (question_data.type == "kwf_h5p") {
                // Create a new object for each h5p question response
                let savedData = question_value[0] || {}; // Assuming question_value is an array
                //console.log(' H5P savedData : ' , savedData);
                // Trigger an event indicating the question is solved
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            
                // Create a new response object for the current question
                var current_h5p_response_data = {
                    id: savedData.id,
                    correct: savedData.correct || '',
                    correct_count: savedData.correct_count || '',
                    incorrect_count: savedData.incorrect_count || ''
                };
            
                // Use the question ID as the key to store the response object
                ld_h5p_response_data[savedData.id] = current_h5p_response_data;

                //TODO Set results
                var question_id = question_data.id;
                //console.log(ld_h5p_response_data);
                
                
            }
            else if (question_data.type == "kwf_python") {
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            }
            else if (question_data.type == "laq_jumbled_sentence") {
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "laq_jumble_dnd_sentence") {
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "laq_swipe_questions") {
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "laq_calculated_formula") {
                $e.trigger({
                    type: "questionSolved",
                    values: { item: question, index: question.index(), solved: true }
                });
            } else if (question_data.type == "laq_audio_questions") {             
                if ($questionList.find("#uploadAudioFile_" + question_data.id).length) {
                    var question_input = $questionList.find(
                        "#uploadAudioFile_" + question_data.id
                    );
                    
                    $(question_input).val(question_value);
                    $("<p>" + basename(question_value) + "</p>").insertAfter(
                        question_input
                    );
                    $e.trigger({
                        type: "questionSolved",
                        values: { item: question, index: question.index(), solved: true }
                    });
                }
                //End Added by Webxity
            } else {
                //console.log('unsupported type[%o]', question_data.type);
                //console.log('setResponse: question_data[%o] question_value[%o] question[%o], $questionList[%o]', question_data, question_value, question, $questionList);
            }
        }

        /**
		 * Manage navigation elements after 'checked' question answers have been set from the cookie.
		 *
		 * @param {Object} question Dom Object
		 */
		function navigationElementslockQuestion(question) {
			question.find(globalNames.check).hide();
			question.find(globalNames.tip).hide();
			question.find(globalNames.skip).hide();
			question.find(globalNames.next).show();
			question.find(globalNames.next).attr('data-question-lock', true);
		}

        function basename(path) {
            if (path != undefined) {
                return path.split("/").reverse()[0];
            }
            return "";
        }
        /**
         *  @memberOf formClass
         */
        var formClass = new (function () {
            var funcs = {
                isEmpty: function (str) {
                    str = $.trim(str);
                    return !str || 0 === str.length;
                }

                //					testValidate: function(str, type) {
                //						switch (type) {
                //						case 0: //None
                //							return true;
                //						case 1: //Text
                //							return !funcs.isEmpty(str);
                //						case 2: //Number
                //							return !isNaN(str);
                //						case 3: //E-Mail
                //							return new RegExp(/^[a-z0-9!#$%&'*+\/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+\/=?^_`{|}~-]+)*@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/)
                //                                          .test($.trim(str));
                //						}
                //					}
            };

            var typeConst = {
                TEXT: 0,
                TEXTAREA: 1,
                NUMBER: 2,
                CHECKBOX: 3,
                EMAIL: 4,
                YES_NO: 5,
                DATE: 6,
                SELECT: 7,
                RADIO: 8
            };

            this.checkForm = function () {
                var check = true;

                $e.find(
                    ".wpProQuiz_forms input, .wpProQuiz_forms textarea, .wpProQuiz_forms .wpProQuiz_formFields, .wpProQuiz_forms select"
                ).each(function () {
                    var $this = $(this);
                    var isRequired = $this.data("required") == 1;
                    var type = $this.data("type");
                    var test = true;
                    var value = $.trim($this.val());

                    switch (type) {
                        case typeConst.TEXT:
                        case typeConst.TEXTAREA:
                        case typeConst.SELECT:
                            if (isRequired) test = !funcs.isEmpty(value);

                            break;
                        case typeConst.NUMBER:
                            if (isRequired || !funcs.isEmpty(value))
                                test = !funcs.isEmpty(value) && !isNaN(value);

                            break;
                        case typeConst.EMAIL:
                            if (isRequired || !funcs.isEmpty(value)) {
                                //test = !funcs.isEmpty(value) && new RegExp(/^[a-z0-9!#$%&'*+\/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+\/=?^_`{|}~-]+)*@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/)
                                //		.test(value);

                                // Use the same RegEx as the HTML5 email field. Per https://emailregex.com
                                test =
                                    !funcs.isEmpty(value) &&
                                    new RegExp(
                                        /^[a-zA-Z0-9.!#$%&’*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$/
                                    ).test(value);
                            }

                            break;
                        case typeConst.CHECKBOX:
                            if (isRequired) test = $this.is(":checked");

                            break;
                        case typeConst.YES_NO:
                        case typeConst.RADIO:
                            if (isRequired)
                                test =
                                    $this.find('input[type="radio"]:checked').val() !== undefined;
                            break;
                        case typeConst.DATE:
                            var num = 0,
                                co = 0;

                            $this.find("select").each(function () {
                                num++;
                                co += funcs.isEmpty($(this).val()) ? 0 : 1;
                            });

                            if (isRequired || co > 0) test = num == co;

                            break;
                    }

                    if (test) {
                        $this.siblings(".wpProQuiz_invalidate").hide();
                    } else {
                        check = false;
                        $this.siblings(".wpProQuiz_invalidate").show();
                    }
                });

                //				$('.wpProQuiz_forms input, .wpProQuiz_forms textarea').each(function() {
                //					var $this = $(this);
                //					var isRequired = $this.data('required') == 1;
                //					var validate = $this.data('validate') & 0xFF;
                //					var test = false;
                //					var $infos = $this.parents('div:eq(0)').find('.wpProQuiz_invalidate');
                //
                //					if(isRequired) {
                //						if($this.attr('type') == 'checkbox') {
                //							if($this.is(':checked'))
                //								test = true;
                //
                //						} else {
                //							if(!funcs.isEmpty($this.val()))
                //								test = true;
                //						}
                //
                //						if(!test) {
                //							check = false;
                //							$infos.eq(0).show();
                //						} else {
                //							$infos.eq(0).hide();
                //						}
                //					}
                //
                //					if(!funcs.testValidate($this.val(), validate)) {
                //						check = false;
                //						$infos.eq(1).show();
                //					} else {
                //						$infos.eq(1).hide();
                //					}
                //
                //				});

                //				if(!check)
                //					alert(WpProQuizGlobal.fieldsNotFilled);
                //
                return check;
            };

            this.getFormData = function () {
                var data = {};

                $e.find(
                    ".wpProQuiz_forms input, .wpProQuiz_forms textarea, .wpProQuiz_forms .wpProQuiz_formFields, .wpProQuiz_forms select"
                ).each(function () {
                    var $this = $(this);
                    var id = $this.data("form_id");
                    var type = $this.data("type");

                    switch (type) {
                        case typeConst.TEXT:
                        case typeConst.TEXTAREA:
                        case typeConst.SELECT:
                        case typeConst.NUMBER:
                        case typeConst.EMAIL:
                            data[id] = $this.val();
                            break;
                        case typeConst.CHECKBOX:
                            data[id] = $this.is(":checked") ? 1 : 0;
                            break;
                        case typeConst.YES_NO:
                        case typeConst.RADIO:
                            data[id] = $this.find('input[type="radio"]:checked').val();
                            break;
                        case typeConst.DATE:
                            data[id] = {
                                day: $this
                                    .find('select[name="wpProQuiz_field_' + id + '_day"]')
                                    .val(),
                                month: $this
                                    .find('select[name="wpProQuiz_field_' + id + '_month"]')
                                    .val(),
                                year: $this
                                    .find('select[name="wpProQuiz_field_' + id + '_year"]')
                                    .val()
                            };
                            break;
                    }
                });

                return data;
            };

            this.saveFormDataToCookie = function () {
                const formData = {};
				const that = this;
				$e.find(
					'.wpProQuiz_forms input, .wpProQuiz_forms textarea, .wpProQuiz_forms .wpProQuiz_formFields, .wpProQuiz_forms select'
				).each(function () {
					const $this = $(this);
					const id = $this.data('form_id');
					// Don't save duplicated form fields.
					if (typeof id === 'undefined') {
						return;
					}
					const type = $this.data('type');

					formData.id = id;
					switch (type) {
						case that.typeConst.TEXT:
						case that.typeConst.TEXTAREA:
						case that.typeConst.SELECT:
						case that.typeConst.NUMBER:
						case that.typeConst.EMAIL:
							formData.value = $this.val();
							formData.type = type;
							break;
						case that.typeConst.CHECKBOX:
							formData.value = $this.is(':checked') ? 1 : 0;
							formData.type = type;
							break;
						case that.typeConst.YES_NO:
						case that.typeConst.RADIO:
							formData.value = $this
								.find('input[type="radio"]:checked')
								.val();
							formData.type = type;
							break;
						case that.typeConst.DATE:
							formData.value = {
								day: $this
									.find(
										'select[name="wpProQuiz_field_' +
											id +
											'_day"]'
									)
									.val(),
								month: $this
									.find(
										'select[name="wpProQuiz_field_' +
											id +
											'_month"]'
									)
									.val(),
								year: $this
									.find(
										'select[name="wpProQuiz_field_' +
											id +
											'_year"]'
									)
									.val(),
							};
							formData.type = type;
							break;
					}

					plugin.methode.CookieSaveResponse(
						'formData' + formData.id,
						formData.id,
						formData.type,
						formData.value
					);
				});
            };
            this.setFormDataFromServer = function () {
				if (config.quiz_resume_enabled !== '1') {
					return;
				}

				if (config.quiz_resume_data == undefined) {
					return;
				}

				const resume_data = learndash_prepare_quiz_resume_data(config);
				if (resume_data === false) {
					return;
				}

				const that = this;
				$e.find(
					'.wpProQuiz_forms input, .wpProQuiz_forms textarea, .wpProQuiz_forms .wpProQuiz_formFields, .wpProQuiz_forms select'
				).each(function () {
					const $this = $(this);
					const id = $this.data('form_id');
					const type = $this.data('type');
					const formId = 'formData' + id;
					if (resume_data[formId]) {
						if (resume_data[formId].type === type) {
							switch (type) {
								case that.typeConst.TEXT:
								case that.typeConst.TEXTAREA:
								case that.typeConst.SELECT:
								case that.typeConst.NUMBER:
								case that.typeConst.EMAIL:
									var form_value = resume_data[formId].value;
									form_value =
										learndash_decodeHTML(form_value);
									$this.val(form_value);
									break;
								case that.typeConst.CHECKBOX:
									if (resume_data[formId].value) {
										$this.attr('checked', true);
									}

									break;
								case that.typeConst.YES_NO:
								case that.typeConst.RADIO:
									if (resume_data[formId].value) {
										$this
											.find(
												'input[type="radio"][value="' +
													resume_data[formId].value +
													'"]'
											)
											.attr('checked', true);
									}

									break;
								case that.typeConst.DATE:
									$this
										.find(
											'select[name="wpProQuiz_field_' +
												id +
												'_day"]'
										)
										.val(resume_data[formId].value.day);
									$this
										.find(
											'select[name="wpProQuiz_field_' +
												id +
												'_month"]'
										)
										.val(resume_data[formId].value.month);
									$this
										.find(
											'select[name="wpProQuiz_field_' +
												id +
												'_year"]'
										)
										.val(resume_data[formId].value.year);

									break;
							}
						}
					}
				});
			};
        })();

        var fetchAllAnswerData = function (resultData) {
            $e.find(".wpProQuiz_questionList").each(function () {
                var $this = $(this);
                var questionId = $this.data("question_id");
                var type = $this.data("type");
                var data = {};

                if (type == "single" || type == "multiple") {
                    $this.find(".wpProQuiz_questionListItem").each(function () {
                        data[$(this).attr("data-pos")] = +$(this)
                            .find(".wpProQuiz_questionInput")
                            .is(":checked");
                    });
                } else if (type == "free_answer") {
                    data[0] = $this.find(".wpProQuiz_questionInput").val();
                } else if (type == "sort_answer") {
                    return true;
                    //					$this.find('.wpProQuiz_questionListItem').each(function() {
                    //						data[$(this).index()] = $(this).attr('data-pos');
                    //					});
                } else if (type == "matrix_sort_answer") {
                    return true;
                    //					$this.find('.wpProQuiz_questionListItem').each(function() {
                    //						data[$(this).attr('data-pos')] = $(this).find('.wpProQuiz_answerCorrect').length;
                    //					});
                } else if (type == "cloze_answer") {
                    var i = 0;
                    $this.find(".wpProQuiz_cloze input").each(function () {
                        data[i++] = $(this).val();
                    });
                } else if (type == "assessment_answer") {
                    data[0] = '';

                    $this.find('.wpProQuiz_questionInput:checked').each(function () {
                        data[$(this).data('index')] = $(this).val();
                    });
                } else if (type == "essay") {
                    return;
                }
                else if (type == "kwf_blockly") {
                    var i = 0;
                    var ld_blockly_data = {};
                    var $gstate = $this.find('.blockly_game_state');                 
                    var today = new Date();
                    var key = today.getDate();
                    var gresult = decrypt($gstate.val(), key);
                    var correctCount = $this.find('.correct_count').val();
                    var incorrectCount = $this.find('.incorrect_count').val();
                    var answerResult = $this.find('.answer_result').val();
                    var q_points = parseInt($this.find('.q_points').val());
                
                    // Check if ld_blockly_response_data has saved data for this questionId
                    var savedResponse = ld_blockly_response_data[questionId] || {};
                
                    // If saved data exists, use it; otherwise, use the current values
                    ld_blockly_data.id = savedResponse.id || questionId;
                    ld_blockly_data.correct = savedResponse.correct || gresult;
                    ld_blockly_data.correct_count = savedResponse.correct_count || correctCount;
                    ld_blockly_data.incorrect_count = savedResponse.incorrect_count || incorrectCount;
                    ld_blockly_data.answerResult = savedResponse.answerResult || answerResult;
                
                   
                    //console.log('Final ld_blockly_data:', ld_blockly_data);
                    //console.log(' resultData : ' , resultData);
                    //console.log(' questionId : ', questionId);
                    // Assume resultData is the object containing all question data

                    // And questionId is the current question ID (e.g., 7170, 7171, etc.)

                    if (resultData.hasOwnProperty(questionId)) {
                        // Access the object corresponding to the current questionId
                        var questionData = resultData[questionId];

                        // Log the current data for debugging
                        //console.log('Original questionData:', questionData);
                        if (ld_blockly_data.correct == 'success') {
                            questionData.correct = 1;
                            questionData.points = q_points;
                        } else {
                            questionData.correct = 0;
                            questionData.points = 0; 
                        }

                        results.comp.points = 0;
                        results.comp.correctQuestions = 0;
                        config.globalPoints = 0;
                        $.each(results, function (question_id, result) {
                            if (question_id != "comp") {
                                results.comp.points =
                                    results.comp.points + parseInt(result.points);
                                if (result.correct == 1 || result.correct == "1") {
                                    results.comp.correctQuestions += 1;
                                }

                                config.globalPoints =
                                    config.globalPoints + parseInt(result.possiblePoints);
                            }
                        });

                        console.log(results.comp);

                        $e.find(".wpProQuiz_correct_answer").text(
                            results.comp.correctQuestions
                        );

                        
                        $pointFields = $e.find(".wpProQuiz_points span");
                        $gradedPointsFields = $e.find(".wpProQuiz_graded_points span");
                        results.comp.result =
                            Math.round((results.comp.points / config.globalPoints) * 100 * 100) /
                            100;

                        $pointFields.eq(0).text(results.comp.points);
                        $pointFields.eq(1).text(config.globalPoints);
                        $pointFields.eq(2).text(results.comp.result + "%");

                        // Log the updated data for debugging
                       //console.log('Updated questionData:', questionData);
                    } else {
                        //console.log('Question ID not found in resultData:', questionId);
                    }
          
                    // Add the ld_blockly_data to the data array
                    data[i++] = ld_blockly_data;
                }
                
                else if (type == "kwf_h5p") {
                        var i = 0;
                        var parent_ele = $(this);
                        var ld_h5p_data = {};
                    
                    // Loop through each question item
                    //parent_ele.find(".kwf_h5p_container").each(function (index) {

                        var $gstate = $this.find('.h5p_game_state').val();
                        var correctCount = $this.find('.correct_count').val();
                        var incorrectCount = $this.find('.incorrect_count').val();
                        var gresult = $gstate;
                        var q_points = parseInt($this.find('.q_points').val());

                        // Check if ld_h5p_response_data has saved data for this questionId
                        var savedResponse = ld_h5p_response_data[questionId] || {};

                         // If saved data exists, use it; otherwise, use the current values
                        ld_h5p_data.id = savedResponse.id || questionId;
                        ld_h5p_data.correct = savedResponse.correct || gresult;
                        ld_h5p_data.correct_count = savedResponse.correct_count || correctCount;
                        ld_h5p_data.incorrect_count = savedResponse.incorrect_count || incorrectCount;

                        // Update ld_h5p_data with values for this question
                        //ld_h5p_data.id = questionId;
                        //ld_h5p_data.correct = $gstate; // Update with the value, not the jQuery object
                        //ld_h5p_data.correct_count = correctCount;
                        //ld_h5p_data.incorrect_count = incorrectCount;

                        if (resultData.hasOwnProperty(questionId)) {
                            // Access the object corresponding to the current questionId
                            var questionData = resultData[questionId];
    
                            // Log the current data for debugging
                            //console.log('Original questionData:', questionData);
                            if (ld_h5p_data.correct == 'true') {
                                questionData.correct = 1;
                                questionData.points = q_points;
                            } else {
                                questionData.correct = 0;
                                questionData.points = 0; 
                            }
    
                            results.comp.points = 0;
                            results.comp.correctQuestions = 0;
                            config.globalPoints = 0;
                            $.each(results, function (question_id, result) {
                                if (question_id != "comp") {
                                    results.comp.points =
                                        results.comp.points + parseInt(result.points);
                                    if (result.correct == 1 || result.correct == "1") {
                                        results.comp.correctQuestions += 1;
                                    }
    
                                    config.globalPoints =
                                        config.globalPoints + parseInt(result.possiblePoints);
                                }
                            });
    
                            $e.find(".wpProQuiz_correct_answer").text(
                                results.comp.correctQuestions
                            );
    
                            
                            $pointFields = $e.find(".wpProQuiz_points span");
                            $gradedPointsFields = $e.find(".wpProQuiz_graded_points span");
                            results.comp.result =
                                Math.round((results.comp.points / config.globalPoints) * 100 * 100) /
                                100;
    
                            $pointFields.eq(0).text(results.comp.points);
                            $pointFields.eq(1).text(config.globalPoints);
                            $pointFields.eq(2).text(results.comp.result + "%");
    
                            // Log the updated data for debugging
                           //console.log('Updated questionData:', questionData);
                        } else {
                            //console.log('Question ID not found in resultData:', questionId);
                        }



                        data[i++] = ld_h5p_data;
                    //});

                }
                else if (type == "kwf_python") {
                    return;
                } else if (type == "laq_audio_questions") {
                    return;
                } else if (type == "laq_jumbled_sentence") {
                    var i = 0;
                    $(this).find('.laq_jumbled_sentence_dropdown').each(function () {

                        var option_index = $(this).data('id');

                        var ld_adv_q_temp_data = {};

                        ld_adv_q_temp_data.id = $(this).attr('id');
                        ld_adv_q_temp_data.name = $(this).attr('name');
                        ld_adv_q_temp_data.pts_each_usage = $(this).data('pts_for_each_usage');
                        ld_adv_q_temp_data.option = $(this).val();
                        ld_adv_q_temp_data.correct = $(this).siblings('#correct_options' + option_index).val();
                        ld_adv_q_temp_data.pts = $(this).siblings('#correct_options' + option_index).next('#correct_points').val();

                        data[i++] = ld_adv_q_temp_data;
                    });
                } else if (type == "laq_jumble_dnd_sentence") {
                    var i = 0;
                    $(this).find('.ldavq-jumbled-dnd-dropzone').each(function () {

                        var option_index = $(this).data('id');

                        var ld_adv_q_temp_data = {};
                        ld_adv_q_temp_data.id = $(this).attr('id');
                        ld_adv_q_temp_data.name = $(this).attr('name');
                        ld_adv_q_temp_data.pts_each_usage = $(this).data('pts_for_each_usage');
                        ld_adv_q_temp_data.option = $(this).val();
                        ld_adv_q_temp_data.correct = $('#laq_jumble_dnd_sentence_' + option_index).find('#correct_options' + option_index).val();
                        ld_adv_q_temp_data.pts = $('#laq_jumble_dnd_sentence_' + option_index).find('#correct_points' + option_index).val();

                        data[i++] = ld_adv_q_temp_data;
                    });
                } else if (type == "laq_swipe_questions") {

                    var parent_ele = $(this);

                    parent_ele.find('.ld_aq_swipe_main_wrap input.laq_advanced_swipe_selection').each(function (index) {
                        data[index] = {};
                        data[index].selection = $(this).val();
                        data[index].attempted = parent_ele.find('.ld_aq_swipe_main_wrap > input.laq_advanced_swipe_attempted:eq("' + index + '")').val();
                        data[index].correct = parent_ele.find('.ld_aq_swipe_main_wrap > input.laq_advanced_swipe_correct:eq("' + index + '")').val();
                        data[index].pts = parent_ele.find('.ld_aq_swipe_main_wrap > input.laq_advanced_swipe_points:eq("' + index + '")').val();
                    });
                } else if (type == "laq_calculated_formula") {

                    var parent_ele = $(this);

                    parent_ele.find('.card_calculation').each(function (index) {
                        data[index] = {};
                        data[index].id = index;
                        data[index].id = $(this).find('input.laq_advanced_calculated_selection').val();
                        data[index].selection = $(this).find('input.laq_advanced_calculated_selection').val();
                        data[index].correct = $(this).find('input.laq_advanced_calculated_correct').val();
                        data[index].pts = $(this).find('input.laq_advanced_calculated_points').val();
                        data[index].variables = $(this).data('formula_values');
                        data[index].work = $(this).parents('#laq_advanced_calculated_questions_main').find('.ld-advanced-calculated-work').val();
                    });
                }

                resultData[questionId]["data"] = data;
            });
        };

        plugin.methode = {
            /**
             * @memberOf plugin.methode
             */

            parseBitOptions: function () {
                if (config.bo) {
                    bitOptions.randomAnswer = config.bo & (1 << 0);
                    bitOptions.randomQuestion = config.bo & (1 << 1);
                    bitOptions.disabledAnswerMark = config.bo & (1 << 2);
                    bitOptions.checkBeforeStart = config.bo & (1 << 3);
                    bitOptions.preview = config.bo & (1 << 4);
                    bitOptions.isAddAutomatic = config.bo & (1 << 6);
                    bitOptions.reviewQustion = config.bo & (1 << 7);
                    bitOptions.quizSummeryHide = config.bo & (1 << 8);
                    bitOptions.skipButton = config.bo & (1 << 9);
                    bitOptions.autoStart = config.bo & (1 << 10);
                    bitOptions.forcingQuestionSolve = config.bo & (1 << 11);
                    bitOptions.hideQuestionPositionOverview = config.bo & (1 << 12);
                    bitOptions.formActivated = config.bo & (1 << 13);
                    bitOptions.maxShowQuestion = config.bo & (1 << 14);
                    bitOptions.sortCategories = config.bo & (1 << 15);

                    var cors = config.bo & (1 << 5);

                    if (cors && jQuery.support != undefined && jQuery.support.cors != undefined && jQuery.support.cors == false) {
                        bitOptions.cors = cors;
                    }
                }
            },

            setClozeStyle: function () {
                $e.find('.wpProQuiz_cloze input').each(function () {
                    var $this = $(this);
                    var word = '';
                    var wordLen = $this.data('wordlen');

                    for (var i = 0; i < wordLen; i++) {
                        word += 'w';
                    }

                    var clone = $(document.createElement('span'))
                        .css('visibility', 'hidden')
                        .text(word)
                        .appendTo($('body'));

                    var width = clone.width();

                    clone.remove();

                    $this.width(width + 5);
                });
            },

            parseTime: function (sec) {
                var seconds = parseInt(sec % 60);
                var minutes = parseInt((sec / 60) % 60);
                var hours = parseInt((sec / 3600) % 24);

                seconds = (seconds > 9 ? '' : '0') + seconds;
                minutes = (minutes > 9 ? '' : '0') + minutes;
                hours = (hours > 9 ? '' : '0') + hours;

                return hours + ':' + minutes + ':' + seconds;
            },

            cleanupCurlyQuotes: function (str) {
                str = str.replace(/\u2018/, "'");
                str = str.replace(/\u2019/, "'");

                str = str.replace(/\u201C/, '"');
                str = str.replace(/\u201D/, '"');

                //return $.trim(str).toLowerCase();

                // Changes in v2.5 to NOT set cloze answers to lowercase
                return $.trim(str);
            },

            resetMatrix: function (selector) {
                selector.each(function () {
                    var $this = $(this);
                    var $list = $this.find(".wpProQuiz_sortStringList");

                    $this.find(".wpProQuiz_sortStringItem").each(function () {
                        $list.append($(this));
                    });
                });
            },

            marker: function (e, correct) {
                if (!bitOptions.disabledAnswerMark) {
                    if (correct === true) {
                        e.addClass('wpProQuiz_answerCorrect');
                    } else if (correct === false) {
                        e.addClass('wpProQuiz_answerIncorrect');
                    } else {
                        e.addClass(correct);
                    }
                }
            },

            startQuiz: function (loadData) {
                if (config.ld_script_debug == true) {
                	console.log('in startQuiz');
                }

                if (quizStatus.loadLock) {
                    quizStatus.isQuizStart = 1;
                    return;
                }

                quizStatus.isQuizStart = 0;

                if (quizStatus.isLocked) {
                    globalElements.quizStartPage.hide();
                    $e.find('.wpProQuiz_lock').show();

                    return;
                }

                if (quizStatus.isPrerequisite) {
                    globalElements.quizStartPage.hide();
                    $e.find('.wpProQuiz_prerequisite').show();

                    return;
                }

                if (quizStatus.isUserStartLocked) {
                    globalElements.quizStartPage.hide();
                    $e.find('.wpProQuiz_startOnlyRegisteredUser').show();

                    return;
                }

                if (bitOptions.maxShowQuestion && !loadData) {
                    if (config.formPos == formPosConst.START) {
                        if (!formClass.checkForm()) {
                            return;
                        }
                    }

                    globalElements.quizStartPage.hide();
                    $e.find('.wpProQuiz_loadQuiz').show();

                    plugin.methode.loadQuizDataAjax(true);

                    return;
                }

                if (bitOptions.formActivated && config.formPos == formPosConst.START) {
                    if (!formClass.checkForm()) {
                        return;
                    }
                }

                plugin.methode.loadQuizData();
                quiz_resume_data = learndash_prepare_quiz_resume_data(config);

				if (quiz_resume_data === false) {
					quiz_resume_data = {};
                }
                
                questionTimer.startQuiz();

                if (
					bitOptions.randomQuestion &&
					jQuery.isEmptyObject(quiz_resume_data) &&
					!quiz_resume_data.randomQuestions
				) {
					plugin.methode.random(
						globalElements.questionList,
						'question'
					);
				}

                if (bitOptions.randomQuestion) {
                    plugin.methode.random(globalElements.questionList);
                }

                if (bitOptions.randomAnswer) {
                    plugin.methode.random($e.find(globalNames.questionList));
                }

                if (bitOptions.sortCategories) {
                    plugin.methode.sortCategories();
                }

                // randomize the matrix sort question items
                plugin.methode.random($e.find(".wpProQuiz_sortStringList"));

                // randomize the sort question answers
                plugin.methode.random(
                    $e.find('.wpProQuiz_questionList[data-type="sort_answer"]')
                );

                $e.find(".wpProQuiz_listItem").each(function (i, v) {
                    var $this = $(this);
                    $this.find(".wpProQuiz_question_page span:eq(0)").text(i + 1);
                    $this.find("> h5 span").text(i + 1);

                    $this.find('.wpProQuiz_questionListItem').each(function (i, v) {
                        $(this).find('> span:not(.wpProQuiz_cloze)').text(i + 1 + '. ');
                    });
                });

                globalElements.next = $e.find(globalNames.next);

                switch (config.mode) {
                    case 3:
                        $e.find('input[name="checkSingle"]').show();
                        break;
                    case 2:
                        $e.find(globalNames.check).show();

                        //Hide check for all kwf question types
                        const listItems = $e.find('li[data-type="kwf_blockly"], li[data-type="kwf_h5p"], li[data-type="kwf_python"]');
                        listItems.each(function() {
                            $(this).find(globalNames.check).hide();
                        });

                        if (!bitOptions.skipButton && bitOptions.reviewQustion)
                            $e.find(globalNames.skip).show();

                        break;
                    case 1:
                        $e.find('input[name="back"]')
                            .slice(1)
                            .show();
                    case 0:
                        globalElements.next.show();
                        // Hide Next button for blockly
                        const blocklyItems = $e.find('li[data-type="kwf_blockly"]');
                        blocklyItems.each(function() {
                            $(this).find(globalNames.next).hide();                      
                        });

                        break;
                }

                if (bitOptions.hideQuestionPositionOverview || config.mode == 3)
                    $e.find(".wpProQuiz_question_page").hide();

                //Change last name
                var $lastButton = globalElements.next.last();
                lastButtonValue = $lastButton.val();
                $lastButton.val(config.lbn);

                var $listItem = globalElements.questionList.children();

                globalElements.listItems = $e.find(".wpProQuiz_list > li");
                //TODO Back here to display the question
                if (config.mode == 3 && 'number' !== typeof quiz_resume_data.lastQuestion) {
                    plugin.methode.showSinglePage(0);
                } else {
                    currentQuestion = $listItem.eq(0).show();
                    if (LDAdvancedQuizVars.time_limit_enabled != 'on') {
                        var questionId = currentQuestion
                            .find(globalNames.questionList)
                            .data("question_id");
                        questionTimer.questionStart(questionId);
                    }
                }
                
                
				if ('number' !== typeof quiz_resume_data.lastQuestion) {
					quiz_resume_data.lastQuestion = 0;
                }
                
                // Original
				/* 
				if ( config.mode !== 3 ) {
					currentQuestion = $listItem.eq( 0 ).show();
					var questionId = currentQuestion.find( globalNames.questionList ).data( 'question_id' );
					questionTimer.questionStart( questionId );
				}
				 */

                if (config.mode !== 3) {
					if (config.ld_script_debug == true) {
						console.log(
							'line 1359: quiz_resume_data.lastQuestion[%o]',
							quiz_resume_data.lastQuestion
						);
					}

					if (quiz_resume_data.lastQuestion > 0) {
						$listItem.each(function (q_idx, q_item) {
							const q_id = $(q_item)
								.find('.wpProQuiz_questionList')
								.data('question_id');

							if (config.ld_script_debug == true) {
								console.log(
									'q_id[%o] quiz_resume_data.lastQuestion[%o]',
									q_id,
									quiz_resume_data.lastQuestion
								);
							}

							if (q_id === quiz_resume_data.lastQuestion) {
								currentQuestion = $listItem.eq(q_idx);
								if (config.ld_script_debug == true) {
									console.log(
										'currentQuestion[%o]',
										currentQuestion
									);
									console.log('$listItem[%o]', $listItem);
								}

								//$listItem.eq(q_idx).show();
								return false;
							}
						});
					} else {
						if (config.ld_script_debug == true) {
							console.log(
								'line 1382: ELSE: quiz_resume_data.lastQuestion zero'
							);
							console.log('$listItem[%o]', $listItem);
						}
						currentQuestion = $listItem.eq(0);

						if (config.ld_script_debug == true) {
							console.log('currentQuestion[%o]', currentQuestion);
						}

						$listItem.eq(0).show();
					}
				} else {
					if (config.ld_script_debug == true) {
						console.log('line 1390: ELSE: condif.mode = 3');
					}
					currentQuestion = $listItem.eq(0);
				}
				if (config.ld_script_debug == true) {
					console.log('after currentQuestion[%o]', currentQuestion);
				}

                $e.find(".wpProQuiz_sortable")
                    .parents("ul")
                    .sortable({
                        scroll: true,
						scrollSensitivity: 10 || config.scrollSensitivity,
						scrollSpeed: 10 || config.scrollSpeed,
                        update: function (event, ui) {
                            var $p = $(this).parents(".wpProQuiz_listItem");
                            $e.trigger({
                                type: "questionSolved",
                                values: { item: $p, index: $p.index(), solved: true }
                            });
                        }
                    })
                    .disableSelection();

                $e.find(".wpProQuiz_sortStringList, .wpProQuiz_maxtrixSortCriterion")
                    .sortable({
                        connectWith:
                            ".wpProQuiz_maxtrixSortCriterion:not(:has(li)), .wpProQuiz_sortStringList",
                        placeholder: "wpProQuiz_placehold",
                        scroll: true,
						scrollSensitivity: 10 || config.scrollSensitivity,
						scrollSpeed: 10 || config.scrollSpeed,
                        update: function (event, ui) {
                            var $p = $(this).parents(".wpProQuiz_listItem");

                            $e.trigger({
                                type: "questionSolved",
                                values: { item: $p, index: $p.index(), solved: true }
                            });
                        }
                    })
                    .disableSelection();

                quizSolved = [];

                if (LDAdvancedQuizVars.time_limit_enabled != 'on') {
                    //section by webxity;
                    var differnt_limit = $("#ld_advanced_question_time_limit").val();

                    if (differnt_limit != "yes") {
                        timelimit.start();
                    } else if (!quiz_question_timer_enabled) {
                        timelimit.start();
                    }
                    //End section by webxity;
                } else {
                    timelimit.start();
                }
                startTime = +new Date();

                results = { comp: { points: 0, correctQuestions: 0, quizTime: 0 } };

                $e.find(".wpProQuiz_questionList").each(function () {
                    var questionId = $(this).data("question_id");

                    results[questionId] = { time: 0 };
                });

                catResults = {};

                $.each(options.catPoints, function (i, v) {
                    catResults[i] = 0;
                });

                globalElements.quizStartPage.hide();
                $e.find(".wpProQuiz_loadQuiz").hide();
                globalElements.quiz.show();
                reviewBox.show();

              // Init our Cookies
				if (config.timelimitcookie !== 0) {
					cookie_name = 'ld_' + config.quizId + '_quiz_responses';
					plugin.methode.CookieInit();
				}

				if (config.quiz_resume_enabled === '1') {
					cookie_name =
						'ld_save_' + config.quizId + '_quiz_responses';
					plugin.methode.CookieInit();
				}

				//$('li.wpProQuiz_listItem', globalElements.questionList).each( function (idx, questionItem) {
				plugin.methode.setupMatrixSortHeights();
				//});

				if (config.ld_script_debug == true) {
					console.log(
						'currentQuestion.index [%o] currentQuestion[%o]',
						currentQuestion.index(),
						currentQuestion
					);
				}

                if (config.mode != 3) {
                    $e.trigger({
                        type: "changeQuestion",
                        values: { item: currentQuestion, index: currentQuestion.index() }
                    });
                }
                plugin.methode.mark_drag_fill_nav_link();
                plugin.methode.load_save_resume();
                $(".laq_advanced_swipe_attempted").val("no");
                myswipefunction();
            },

            viewUserQuizStatistics: function (button) {
                //console.log('in viewUserQuizStatistics');

                var refId = jQuery(button).data("ref_id");
                //console.log('refId[%o]', refId);
                var quizId = jQuery(button).data("quiz_id");
                //console.log('quizId[%o]', quizId);

                var post_data = {
                    action: "wp_pro_quiz_admin_ajax",
                    func: "statisticLoadUser",
                    data: {
                        quizId: quizId,
                        userId: 0,
                        refId: refId,
                        avg: 0
                    }
                };

                jQuery("#wpProQuiz_user_overlay, #wpProQuiz_loadUserData").show();
                var content = jQuery("#wpProQuiz_user_content").hide();

                jQuery.ajax({
                    type: "POST",
                    url: WpProQuizGlobal.ajaxurl,
                    dataType: "json",
                    cache: false,
                    data: post_data,
                    error: function (jqXHR, textStatus, errorThrown) { },
                    success: function (reply_data) {
                        if (typeof reply_data.html !== "undefined") {
                            content.html(reply_data.html);
                            jQuery("#wpProQuiz_user_content").show();

                            jQuery("#wpProQuiz_loadUserData").hide();

                            content.find(".statistic_data").click(function () {
                                jQuery(this)
                                    .parents("tr")
                                    .next()
                                    .toggle("fast");

                                return false;
                            });
                        }
                    }
                });

                jQuery("#wpProQuiz_overlay_close").click(function () {
                    jQuery("#wpProQuiz_user_overlay").hide();
                });
            },

            /* showSingleQuestion: function (question) {
                var page = question ? Math.ceil(question / config.qpp) : 1;

                this.showSinglePage(page);

                //				plugin.methode.scrollTo($element, 1);
            }, */

            showSingleQuestion(question) {
				//console.log('in showSingleQuestion question[%o]', question);

				const page = question ? Math.ceil(question / config.qpp) : 1;

				if (
					config.mode === 3 &&
					'number' !== typeof quiz_resume_data.lastQuestion
				) {
					this.showSinglePage(page);
				} else {
					this.singlePageNavigationQuizResume(question);
				}
			},

            showSinglePage: function (page) {
                $listItem = globalElements.questionList.children().hide();

                if (!config.qpp) {
                    $listItem.show();

                    return;
                }

                page = page ? +page : 1;

                var maxPage = Math.ceil($e.find('.wpProQuiz_list > li').length / config.qpp);

                if (page > maxPage) {
                    return;
                }

                var pl = $e.find(globalNames.singlePageLeft).hide();
                var pr = $e.find(globalNames.singlePageRight).hide();
                var cs = $e.find('input[name="checkSingle"]').hide();

                if (page > 1) {
                    pl.val(pl.data('text').replace(/%d/, page - 1)).show();
                }

                if (page == maxPage) {
                    cs.show();
                } else {
                    pr.val(pr.data('text').replace(/%d/, page + 1)).show();
                }

                currentPage = page;

                var start = config.qpp * (page - 1);

                $listItem.slice(start, start + config.qpp).show();
                //plugin.methode.scrollTo( globalElements.quizStartPage );

				/**
				 * LEARNDASH-6591 On Quiz Start the scroll to the top of the page
				 * because the quiz element is hidden. So within the scrollTo()
				 * function the element position can't determined.
				 *
				 * Also changed the scroll element to the outer quiz wrapper.
				 */
				if (globalElements.self !== undefined) {
					if (globalElements.self.is(':hidden')) {
						globalElements.self.show();
					}
					plugin.methode.scrollTo(globalElements.self);
				}
            },

            nextQuestion: function () {

                //plugin.methode.CookieProcessQuestionResponse(currentQuestion);

                if (
					config.timelimitcookie !== 0 ||
					config.quiz_resume_enabled === '1'
				) {
					if (
						currentQuestion
							.find(globalNames.next)
							.data('question-lock') === true
					) {
						plugin.methode.CookieProcessQuestionResponse(
							currentQuestion,
							true
						);
					} else {
						plugin.methode.CookieProcessQuestionResponse(
							currentQuestion
						);
					}
				}

                if (config.quiz_resume_enabled === '1') {
                    // Ensure currentQuestion exists and has question-meta data
                    if (currentQuestion.length && typeof jQuery(currentQuestion[0]).data('question-meta') !== 'undefined') {
                        // current Question (before pressing Next)
                        plugin.methode.saveMetaDataToCookie({
                            lastQuestion: jQuery(currentQuestion[0]).data('question-meta').question_pro_id,
                        });
                
                        // next Question
                        const nextQuestion = jQuery(currentQuestion.next()[0]);
                        // Check if nextQuestion exists and has question-meta data
                        if (nextQuestion.length && typeof nextQuestion.data('question-meta') !== 'undefined') {
                            plugin.methode.saveMetaDataToCookie({
                                nextQuestion: nextQuestion.data('question-meta').question_pro_id,
                            });
                        }
                    }
                }
                
                
                jQuery(".mejs-pause").trigger("click");
                this.showQuestionObject(currentQuestion.next());
                plugin.methode.mark_drag_fill_nav_link();
                plugin.methode.load_save_resume();

                if (globalElements.save_as_next == "yes") {
                    plugin.methode.saveQuestionClicked();
                }

                this.reloadBlockly(currentQuestion);
                // Reset H5P variables
                h5pCorrectCount = 0;
                h5pIncorrectCount = 0;
                h5pSuccess = false;
                // Force window resize to trigger reflow
                setTimeout(function () {
                    window.dispatchEvent(new Event('resize'));
                }, 100); // Adjust the timeout as needed
            },

            prevQuestion: function () {
                this.showQuestionObject(currentQuestion.prev());
                plugin.methode.mark_drag_fill_nav_link();
                plugin.methode.load_save_resume();
                this.reloadBlockly(currentQuestion);
                // Force window resize to trigger reflow
                setTimeout(function() {
                    window.dispatchEvent(new Event('resize'));
                }, 100); // Adjust the timeout as needed
            },

            reloadBlockly: function ($element) {            
                var $iframe = $element.find('#blockly_game');
                var $iframeContainer = $element.find('.blockly_game_container');
                

                if ($iframe.length > 0) {
                    // Make the iframe and container invisible
                    $iframe.css('visibility', 'hidden');
                    $iframeContainer.css('visibility', 'hidden');
            
                    // Reload the iframe content
                    $iframe[0].contentWindow.location.reload(true);
            
                    // Add an event listener for the iframe load event
                    $iframe.on("load", function () {
                        // Make the iframe and container visible again
                        $iframe.css('visibility', 'visible');
                        $iframeContainer.css('visibility', 'visible');
                    });
                }
            },

            showQuestion: function (index) {
                var $element = globalElements.listItems.eq(index);
                if (config.mode == 3 || inViewQuestions) {
					if (config.qpp) {
						plugin.methode.showSingleQuestion(index + 1);
					}
					plugin.methode.scrollTo($element, 1);
					questionTimer.startQuiz();
					return;
				}
                this.reloadBlockly($element);
                // Force window resize to trigger reflow
                setTimeout(function () {
                    window.dispatchEvent(new Event('resize'));
                }, 100); // Adjust the timeout as needed
                this.showQuestionObject($element);
            },

            showQuestionObject: function (obj) {
				if (config.ld_script_debug == true) {
					//console.trace();
					console.log('showQuestionObject: obj[%o]', obj);
				}

				// We hide the current question IF it is set.
				if (
					typeof currentQuestion !== 'undefined' &&
					currentQuestion.length > 0
				) {
					globalElements.questionList.children().each(function () {
						if (
							$(this).data('question-meta').question_pro_id !==
							currentQuestion.data('question-meta')
								.question_pro_id
						) {
							$(this).hide();
						}
					});
				}

				if (
					!obj.length &&
					bitOptions.forcingQuestionSolve &&
					bitOptions.quizSummeryHide &&
					bitOptions.reviewQustion
				) {
					// First get all the questions...
					list = globalElements.questionList.children();

					if (list != null) {
						list.each(function () {
							const $this = $(this);
							const $questionList = $this.find(
								globalNames.questionList
							);
							const question_id =
								$questionList.data('question_id');
							const data =
								config.json[$questionList.data('question_id')];

							// Within the following logic. If the question type is 'sort_answer' there is a chance
							// the sortable answers will be displayed in the correct order. In that case the user will click
							// the next button.
							// The trigger to set the question was answered is normally a function of the sort/drag action
							// by the user. So we need to set the question answered flag in the case the Quiz summary is enabled.
							//if (data.type == 'sort_answer') {
							//	$e.trigger({type: 'questionSolved', values: {item: $this, index: $this.index(), solved: true}});
							//}
						});
					}

					for (
						let i = 0, c = $e.find('.wpProQuiz_listItem').length;
						i < c;
						i++
					) {
						if (!quizSolved[i]) {
							alert(WpProQuizGlobal.questionsNotSolved);
							return false;
						}
					}
				}

				//globalElements.questionList.children().hide();
				currentQuestion.hide();

				currentQuestion = obj.show();

				plugin.methode.scrollTo(globalElements.quiz);

				$e.trigger({
					type: 'changeQuestion',
					values: {
						item: currentQuestion,
						index: currentQuestion.index(),
					},
				});

				if (!currentQuestion.length) {
					plugin.methode.showQuizSummary();
				} else {
					const questionId = currentQuestion
						.find(globalNames.questionList)
						.data('question_id');
					questionTimer.questionStart(questionId);
				}
            },

            skipQuestion: function () {
                $e.trigger({
                    type: "skipQuestion",
                    values: { item: currentQuestion, index: currentQuestion.index() }
                });

                plugin.methode.nextQuestion();
            },
            reviewQuestion: function () {
                $e.trigger({
                    type: "reviewQuestion",
                    values: { item: currentQuestion, index: currentQuestion.index() }
                });
            },

            uploadFile: function (event) {
                var question_id = event.currentTarget.id.replace('uploadEssaySubmit_', '');
                var file = $('#uploadEssay_' + question_id)[0].files[0];

                if (typeof file !== 'undefined') {
                    var nonce = $('#_uploadEssay_nonce_' + question_id).val();
                    var uploadEssaySubmit = $('#uploadEssaySubmit_' + question_id);

                    var uploadEssayMessage = $('#uploadEssayMessage_' + question_id);
                    uploadEssayMessage.removeClass('uploadEssayMessage_fail');
                    uploadEssayMessage.removeClass('uploadEssayMessage_success');
                    uploadEssayMessage.html(config.essayUploading);

                    var data = new FormData();
                    data.append('action', 'learndash_upload_essay');
                    data.append('nonce', nonce);
                    data.append('question_id', question_id);
                    data.append('course_id', config.course_id);
                    data.append('essayUpload', file);

                    $.ajax({
                        method: 'POST',
                        type: 'POST',
                        url: WpProQuizGlobal.ajaxurl,
                        data: data,
                        cache: false,
                        contentType: false,
                        processData: false,
                        success: function (response) {
                            // Update the response message. Then later apply the class for the color.
                            if (typeof response.data.message !== 'undefined') {
                                uploadEssayMessage.html(response.data.message);
                            }

                            if (response.success == true && typeof response.data.filelink !== 'undefined') {
                                uploadEssayMessage.addClass('uploadEssayMessage_success');
                                $('#uploadEssayFile_' + question_id).val(response.data.filelink);

                                // disable the upload button. Only one file per quiz.
                                uploadEssaySubmit.attr('disabled', 'disabled');

                                var $item = $('#uploadEssayFile_' + question_id).parents('.wpProQuiz_listItem');
                                $e.trigger({ type: 'questionSolved', values: { item: $item, index: $item.index(), solved: true } });
                            } else {
                                uploadEssayMessage.addClass('uploadEssayMessage_fail');
                                uploadEssaySubmit.removeAttr('disabled');
                            }
                        },
                    });
                }
                event.preventDefault();
            },

            uploadAudio: function (event) {
                
                var question_id = event.currentTarget.id.replace('ldavq_submitBtn_', '');
                // var question = question.split('_');
                // var question_id = question[1];
                var nonce = $('#_uploadAudio_nonce_' + question_id).val();
                var uploadEssayMessage = $('#uploadAudioMessage_' + question_id);
                uploadEssayMessage.removeClass('uploadEssayMessage_fail');
                uploadEssayMessage.removeClass('uploadEssayMessage_success');
                uploadEssayMessage.html(config.essayUploading);

                var form_ = document.getElementById('uploadfile_form');
                var data = new FormData(form_);
                
                data.set("uploadfiles[]", blobAudio, 'recording_audio.mp3');
                data.append('action', 'learndash_upload_audio');
                data.append('ldavq-audio-player', blobAudio);
                data.append('nonce', nonce);
                data.append('question_id', question_id);
                data.append('course_id', config.course_id);
                
                $.ajax({
                    method: 'POST',
                    type: 'POST',
                    url: ajax_app.url,
                    data: data,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function (response) {
                        
                        if (response.success == true && typeof response.data.filelink !== 'undefined') {
                            uploadEssayMessage.addClass('uploadEssayMessage_success').html(response.data.message);
                            $('#uploadAudioFile_' + question_id).val(response.data.filelink).data('file', response.data);
                            var $item = $('#uploadAudioFile_' + question_id).parents('.wpProQuiz_listItem');
                            $e.trigger({ type: 'questionSolved', values: { item: $item, index: $item.index(), solved: true } });
                        } else {
                            uploadEssayMessage.addClass('uploadEssayMessage_fail').html(response.data.message);
                        }
                    },
                    error: function (error) {
                        console.error(error);
                    }
                });
                event.preventDefault();
            },

            showQuizSummary: function () {
                questionTimer.questionStop();
                questionTimer.stopQuiz();
                cookieSending = true;

                if (bitOptions.quizSummeryHide || !bitOptions.reviewQustion) {
                    if (bitOptions.formActivated && config.formPos == formPosConst.END) {
                        reviewBox.hide();
                        globalElements.quiz.hide();
                        plugin.methode.scrollTo($e.find(".wpProQuiz_infopage").show());
                    } else {
                        plugin.methode.finishQuiz();
                    }

                    return;
                }

                var quizSummary = $e.find(".wpProQuiz_checkPage");


                $e.find('.wpProQuiz_checkPage .wpProQuiz_reviewSummary').append($e.find('.wpProQuiz_reviewDiv .wpProQuiz_reviewQuestion').clone());

                $e.find('.wpProQuiz_checkPage .wpProQuiz_reviewSummary').append($e.find('.wpProQuiz_reviewDiv .wpProQuiz_reviewLegend').clone());

                $e.find('.wpProQuiz_checkPage .wpProQuiz_reviewSummary .wpProQuiz_reviewQuestion li').removeClass('wpProQuiz_reviewQuestionTarget');

                $e.find('.wpProQuiz_checkPage .wpProQuiz_reviewSummary .wpProQuiz_reviewQuestion li').on('click', function (event) {
                    $e.find('.wpProQuiz_checkPage .wpProQuiz_reviewSummary').html('');

                    quizSummary.hide();
                    globalElements.quiz.show();
                    reviewBox.show(true);

                    var index = $(this).index();
                    plugin.methode.showQuestion(index);                 
                });

                var cSolved = 0;

                for (var i = 0, c = quizSolved.length; i < c; i++) {
                    if (quizSolved[i]) {
                        cSolved++;
                    }
                }

                quizSummary.find('span:eq(0)').text(cSolved);

                reviewBox.hide();
                globalElements.quiz.hide();

                quizSummary.show();

                plugin.methode.scrollTo(quizSummary);
            },

            finishQuiz: function (timeover) {
                // LEARNDASH-4412 : Disable final buttons on submit.
                globalElements.next.last().attr('disabled', 'disabled');
                $e.find('input[name="checkSingle"]').attr('disabled', 'disabled');

                questionTimer.questionStop();
                questionTimer.stopQuiz();
                timelimit.stop();
                cookieSending = true;

                var time = (+new Date() - startTime) / 1000;
                time =
                    config.timelimit && time > config.timelimit ? config.timelimit : time;
                timespent = time;
                $e.find(".wpProQuiz_quiz_time span").text(
                    plugin.methode.parseTime(time)
                );

                if (timeover) {
                    globalElements.results.find(".wpProQuiz_time_limit_expired").show();
                }

                plugin.methode.checkQuestion(
                    globalElements.questionList.children(),
                    true
                );
            },

            finishQuizEnd: function () {              
                if (config.mode == "2") {                
                    results.comp.points = 0;
                    results.comp.correctQuestions = 0;
                    config.globalPoints = 0;
                    $.each(results, function (question_id, result) {
                        if (question_id != "comp") {
                            results.comp.points =
                                results.comp.points + parseInt(result.points);
                            if (result.correct == 1 || result.correct == "1") {
                                results.comp.correctQuestions += 1;
                            }

                            config.globalPoints =
                                config.globalPoints + parseInt(result.possiblePoints);
                        }
                    });
                }

                $e.find(".wpProQuiz_correct_answer").text(
                    results.comp.correctQuestions
                );

                results.comp.result =
                    Math.round((results.comp.points / config.globalPoints) * 100 * 100) /
                    100;

                var hasNotGradedQuestion = false;
                $.each(results, function () {
                    if (
                        typeof this.graded_status !== "undefined" &&
                        this.graded_status == "not_graded"
                    ) {
                        hasNotGradedQuestion = true;
                    }
                });

                if (typeof certificate_details !== 'undefined' && certificate_details.certificateLink != undefined && certificate_details.certificateLink != '') {
                    var certificateContainer = $e.find('.wpProQuiz_certificate');
                    if (results.comp.result >= certificate_details.certificate_threshold * 100) {
                        //if (true == hasNotGradedQuestion && typeof certificate_pending !== 'undefined') {
                        //	certificateContainer.append('<br />'+certificate_pending );
                        //}
                        certificateContainer.show();
                    } else if (true == hasNotGradedQuestion && typeof certificate_pending !== 'undefined') {
                        certificateContainer.html(certificate_pending);
                        certificateContainer.show();
                    }
                }

                var quiz_continue_link = $e.find('.quiz_continue_link');

                var show_quiz_continue_buttom_on_fail = false;
                if (jQuery(quiz_continue_link).hasClass('show_quiz_continue_buttom_on_fail')) {
                    show_quiz_continue_buttom_on_fail = true;
                }

                if ((typeof options.passingpercentage !== 'undefined') && (parseFloat(options.passingpercentage) >= 0.0)) {
                    if ((results.comp.result >= options.passingpercentage) || (show_quiz_continue_buttom_on_fail)) {
                        $e.addClass('ld-quiz-result').addClass('ld-quiz-result-passed');
                        $e.removeClass('ld-quiz-result-failed');

                        $e.trigger({ type: 'learndash-quiz-finished', values: { status: 'passed', item: $e, results: results } });
                        $e.trigger({ type: 'learndash-quiz-finished-passed', values: { status: 'passed', item: $e, results: results } });

                        //For now, Just append the HTML to the page
                        if (typeof continue_details !== 'undefined') {
                            $e.find('.quiz_continue_link').html(continue_details);
                            $e.find('.quiz_continue_link').show();
                        }
                    } else {
                        $e.removeClass('ld-quiz-result-passed');
                        $e.addClass('ld-quiz-result').addClass('ld-quiz-result-failed');

                        $e.trigger({ type: 'learndash-quiz-finished', values: { status: 'failed', item: $e, results: results } });
                        $e.trigger({ type: 'learndash-quiz-finished-failed', values: { status: 'failed', item: $e, results: results } });

                        $e.find('.quiz_continue_link').hide();
                    }
                } else if (typeof continue_details !== 'undefined') {
                    $e.find('.quiz_continue_link').html(continue_details);
                    $e.find('.quiz_continue_link').show();
                }

                $pointFields = $e.find(".wpProQuiz_points span");
                $gradedPointsFields = $e.find(".wpProQuiz_graded_points span");

                $pointFields.eq(0).text(results.comp.points);
                $pointFields.eq(1).text(config.globalPoints);
                $pointFields.eq(2).text(results.comp.result + "%");

                $gradedQuestionCount = 0;
                $gradedQuestionPoints = 0;

                $.each(results, function (question_id, result) {
                    if ($.isNumeric(question_id) && result.graded_id) {
                        var possible = result.possiblePoints - result.points;
                        if (possible > 0) {
                            $gradedQuestionPoints += possible;
                            $gradedQuestionCount++;
                        }
                    }
                });

                if ($gradedQuestionCount > 0) {
                    $(".wpProQuiz_points").hide();
                    $(".wpProQuiz_graded_points").show();
                    $gradedPointsFields.eq(0).text(results.comp.points);
                    $gradedPointsFields.eq(1).text(config.globalPoints);
                    $gradedPointsFields.eq(2).text(results.comp.result + "%");
                    $gradedPointsFields.eq(3).text($gradedQuestionCount);
                    $gradedPointsFields.eq(4).text($gradedQuestionPoints);
                }

                $e.find(".wpProQuiz_resultsList > li")
                    .eq(plugin.methode.findResultIndex(results.comp.result))
                    .show();

                plugin.methode.setAverageResult(results.comp.result, false);

                this.setCategoryOverview();

                plugin.methode.sendCompletedQuiz();

                if (bitOptions.isAddAutomatic && toplistData.isUser) {
                    plugin.methode.addToplist();
                }

                reviewBox.hide();

                $e.find(".wpProQuiz_checkPage, .wpProQuiz_infopage").hide();
                globalElements.quiz.hide();
            },

            sending: function (start, end, step_size) {
                globalElements.sending.show();
                var sending_progress_bar = globalElements.sending.find(
                    ".sending_progress_bar"
                );
                var i;
                if (typeof start == undefined || start == null) {
                    i =
                        parseInt(
                            (sending_progress_bar.width() * 100) /
                            sending_progress_bar.offsetParent().width()
                        ) + 156;
                } else i = start;

                if (end == undefined) var end = 80;

                if (step_size == undefined) step_size = 1;

                if (sending_timer != null && typeof sending_timer != undefined) {
                    clearInterval(sending_timer);
                }
                sending_timer = setInterval(function () {
                    var currentWidth = parseInt(sending_progress_bar.width() * 100 / sending_progress_bar.offsetParent().width());
                    if (currentWidth >= end) {
                        clearInterval(sending_timer);
                        if (currentWidth >= 100) {
                            setTimeout(plugin.methode.showResults(), 2000);
                        }
                    }
                    sending_progress_bar.css('width', i + '%');
                    i = i + step_size;
                }, 300);
            },

            showResults: function () {
                globalElements.sending.hide();
                globalElements.results.show();
                $('.audio-container').hide();
                setTimeout(function() {
                    window.dispatchEvent(new Event('resize'));
                }, 100); 
                plugin.methode.scrollTo(globalElements.results);
            },

            setCategoryOverview: function () {
                results.comp.cats = {};
                $e.find(".wpProQuiz_catOverview li").each(function () {
                    var $this = $(this);
                    var catId = $this.data("category_id");
                    if (config.catPoints[catId] === undefined) {
                        $this.hide();
                        return true;
                    }

                    var r =
                        Math.round(
                            (catResults[catId] / config.catPoints[catId]) * 100 * 100
                        ) / 100;

                    results.comp.cats[catId] = r;

                    $this.find(".wpProQuiz_catPercent").text(r + "%");

                    $this.show();
                });
            },

            questionSolved: function (e) {
                //if (config.ld_script_debug == true) {
                //	console.log('questionSolved: e.values[%o]', e.values);
                //}
                /* if (typeof e.values.item.data('question-meta') != 'undefined') {
                    var question_id = e.values.item.data('question-meta').question_pro_id;

                    viewedQuestions.push(question_id);
                }
                lastViewedQuestion = e.values.index;
                saveQuizTrigger = 'button'; */
                quizSolved[e.values.index] = e.values.solved;
            },
            sendCompletedQuiz: function () {
                if (bitOptions.preview) return;
                // Prevent sending cookie data during quiz submission.
				cookieSending = true;
                fetchAllAnswerData(results);
                var formData = formClass.getFormData();
                //$.each(results, function (question_id, result) {
                  //  if (results[question_id].data == null) {
                    //    results[question_id].data = [];
                    //}
                //});

                var quiz_resume_data =
					learndash_prepare_quiz_resume_data(config);
				if (config.ld_script_debug == true) {
					console.log(
						'line: 1936 quiz_resume_data[%o]',
						quiz_resume_data
					);
				}
				if (quiz_resume_data === false) {
					quiz_resume_data = {};
				}

                if ('undefined' !== typeof config.quiz_resume_data) {
                    let sanitized_data = config.quiz_resume_data.replace(/[\u0000-\u001F\u007F]/g, ''); // Removes control characters
					try {
						var quiz_resume_data = JSON.parse(
							sanitized_data
						);
					} catch (exception) {
						console.log('JSON.parse error [%o]', exception);
						var quiz_resume_data = {};
					}
					if (!jQuery.isEmptyObject(quiz_resume_data)) {
						for (var element in quiz_resume_data) {
							if (element.startsWith('tip')) {
								var id = quiz_resume_data[element].question_id;
								results[id].tip = 1;
							}
						}
                    }
				}

                // Cookie data
				if (
					'undefined' !== typeof cookie_value &&
					'' !== cookie_value
				) {
					for (var element in cookie_value) {
						if (element.startsWith('tip')) {
							var id = cookie_value[element].question_id;
							results[id].tip = 1;
						}
					}
				}
                
                jQuery.ajax({
                    type: 'POST',
                    url: WpProQuizGlobal.ajaxurl,
                    dataType: "json",
                    cache: false,
                    data: { 
                        action: "wp_pro_quiz_completed_quiz",
                        course_id: config.course_id,
                        lesson_id: config.lesson_id,
                        topic_id: config.topic_id,
                        quiz: config.quiz,
                        quizId: config.quizId,
                        results: JSON.stringify(results),
                        res2: JSON.stringify(results),
                        timespent: timespent,
                        forms: formData,
                        quiz_nonce: config.quiz_nonce
                    },
                    success: function (json) {
                        if (json != null) {
                            if (typeof config['quizId'] !== 'undefined') {
                                var quiz_pro_id = parseInt(config['quizId']);
                                if ((typeof json[quiz_pro_id] !== 'undefined') && (typeof json[quiz_pro_id]['quiz_result_settings'] !== 'undefined')) {
                                    result_settings = json[quiz_pro_id]['quiz_result_settings'];
                                    plugin.methode.afterSendUpdateIU(result_settings);
                                }
                            }
                        }
                        plugin.methode.sending(null, 100, 15); //Complete the remaining progress bar faster and show results

                        //code by webxity
                        // console.log('hello');console.log(json);
                        if (
                            typeof json.total_quiz_correct !== "undefined" &&
                            typeof json.total_quiz_questions !== "undefined"
                        ) {
                            $e.find(".wpProQuiz_correct_answer").text(
                                json.total_quiz_correct
                            );
                            $e.find(".wpProQuiz_correct_answer")
                                .next("span")
                                .text(json.total_quiz_questions);

                            $pointFields = $e.find(".wpProQuiz_points span");

                            $pointFields.eq(0).text(json.points);
                            $pointFields.eq(1).text(json.globalPoints);
                            $pointFields.eq(2).text(json.result + "%");
                        }

                        if (retake_quiz_enabled === '1') {
                            plugin.methode.setRetakeResult(results, timespent, formData);
                        }
                        //code by webxity end

                        // Clear Cookie on restart
                        plugin.methode.CookieDelete();
                    }
                });
            },

            setRetakeResult: function (results, timespent, formData) {
                jQuery.ajax({
                    type: 'POST',
                    url: WpProQuizGlobal.ajaxurl,
                    dataType: "json",
                    cache: false,
                    data: {
                        action: 'ld_rq_set_retake_result',
                        course_id: config.course_id,
                        lesson_id: config.lesson_id,
                        topic_id: config.topic_id,
                        quiz: config.quiz,
                        quizId: config.quizId,
                        results: JSON.stringify(results),
                        timespent: timespent,
                        forms: formData,
                        quiz_nonce: config.quiz_nonce,
                    },
                    success: function (json) {
                        if ((typeof json.total_quiz_correct !== 'undefined') && (typeof json.total_quiz_questions !== 'undefined')) {

                            $e.find('.wpProQuiz_correct_answer').text(json.total_quiz_correct);
                            $e.find('.wpProQuiz_correct_answer').next('span').text(json.total_quiz_questions);

                            $pointFields = $e.find('.wpProQuiz_points span');

                            $pointFields.eq(0).text(json.points);
                            $pointFields.eq(1).text(json.globalPoints);
                            $pointFields.eq(2).text(json.result + '%');
                        }
                    }
                });
            },

            afterSendUpdateIU: function (quiz_result_settings) {

                if (typeof quiz_result_settings["showAverageResult"] !== "undefined") {
                    if (!quiz_result_settings["showAverageResult"]) {
                        $e.find(".wpProQuiz_resultTable").remove();
                    }
                }

                if (typeof quiz_result_settings["showCategoryScore"] !== "undefined") {
                    if (!quiz_result_settings["showCategoryScore"]) {
                        $e.find(".wpProQuiz_catOverview").remove();
                    }
                }

                if (
                    typeof quiz_result_settings["showRestartQuizButton"] !== "undefined"
                ) {
                    if (!quiz_result_settings["showRestartQuizButton"]) {
                        $e.find('input[name="restartQuiz"]').remove();
                    }
                }

                if (typeof quiz_result_settings["showResultPoints"] !== "undefined") {
                    if (!quiz_result_settings["showResultPoints"]) {
                        $e.find(".wpProQuiz_points").remove();
                    }
                }

                if (typeof quiz_result_settings["showResultQuizTime"] !== "undefined") {
                    if (!quiz_result_settings["showResultQuizTime"]) {
                        $e.find(".wpProQuiz_quiz_time").remove();
                    }
                }

                if (
                    typeof quiz_result_settings["showViewQuestionButton"] !== "undefined"
                ) {
                    if (!quiz_result_settings["showViewQuestionButton"]) {
                        $e.find('input[name="reShowQuestion"]').remove();
                    }
                }

                if (typeof quiz_result_settings["showContinueButton"] !== "undefined") {
                    if (!quiz_result_settings["showContinueButton"]) {
                        $e.find(".quiz_continue_link").remove();
                    }
                }
            },
            findResultIndex: function (p) {
                var r = config.resultsGrade;
                var index = -1;
                var diff = 999999;

                for (var i = 0; i < r.length; i++) {
                    var v = r[i];

                    if (p >= v && p - v < diff) {
                        diff = p - v;
                        index = i;
                    }
                }

                return index;
            },

            showQustionList: function () {
                inViewQuestions = !inViewQuestions;
                globalElements.toplistShowInButton.hide();
                globalElements.quiz.toggle();
                $e.find('.wpProQuiz_QuestionButton').hide();
                globalElements.questionList.children().show();
                reviewBox.toggle();

                //Added by Webxity
                $e.find(".ld_advance_quiz_resume").hide();
                $e.find(".ld_advance_quiz_save").hide();
                $(".laq_advanced_swipe_questions_slides_wrapper").css(
                    "display",
                    "none"
                );
                $(".laq_total_slides_wrap").css("display", "none");
                $(".laq_swipe_buttons_wrap").css("display", "none");

                $(".swipe_question_note").css("display", "none");
                $(".laq_advanced_swipe_questions_slides_backup").css(
                    "display",
                    "block"
                );
                $(".laq_advanced_swipe_questions_slides_backup .card_parent").each(
                    function (index) {
                        var parent_node = $(this)
                            .parent()
                            .parent();
                        var idex = $(this).data("id");
                        idex = parseInt(idex) - 1;
                        var correct = parent_node
                            .find("#laq_advanced_swipe_correct" + idex)
                            .val();
                        var selection = parent_node
                            .find("#laq_advanced_swipe_selection" + idex)
                            .val();
                        var attempted = parent_node
                            .find("#laq_advanced_swipe_attempted" + idex)
                            .val();
                        if (attempted == "yes") {
                            if (correct == selection) {
                                $(this)
                                    .addClass("wpProQuiz_answerCorrect")
                                    .css("margin", "5px");
                            } else {
                                $(this)
                                    .addClass("wpProQuiz_answerIncorrect")
                                    .css("margin", "5px");
                            }
                        }
                    }
                );
                $(".card_calculation").each(function (index) {
                    var correct = $(this)
                        .find("#laq_advanced_calculated_correct")
                        .val();
                    var selection = $(this)
                        .find("#laq_advanced_calculated_selection")
                        .val();
                    if (correct == selection) {
                        $(this)
                            .addClass("wpProQuiz_answerCorrect")
                            .css("margin", "5px");
                    } else {
                        $(this)
                            .addClass("wpProQuiz_answerIncorrect")
                            .css("margin", "5px");
                    }
                });
                $(".laq_jumbled_sentence_question select").each(function (index) {
                    var parent_node = $(this).parents(".laq_jumbled_sentence_question");
                    var idx = $(this).data("id");
                    var correct = parent_node.find("#correct_options" + idx).val();

                    var selection = $(this).val().trim();
                    var correct_array = correct.trim().split('|');

                    if ($.inArray(selection, correct_array) >= 0) {
                        $(this).addClass("wpProQuiz_answerCorrect")
                            .css("margin", "5px");
                    } else {
                        $(this)
                            .addClass("wpProQuiz_answerIncorrect")
                            .css("margin", "5px");
                    }
                });
                $(".ldavq-jumbled-dnd-dropzone").each(function (index) {
                    var parent_node = $(this).parents(".laq_jumble_dnd_sentence_question");
                    var idx = $(this).data("id");
                    var correct = parent_node.find("#correct_options" + idx).val();
                    var selection = $(this).val();

                    if (correct == selection) {
                        $(this)
                            .addClass("wpProQuiz_answerCorrect")
                            .css("margin", "5px");
                    } else {
                        $(this)
                            .addClass("wpProQuiz_answerIncorrect")
                            .css("margin", "5px");
                    }
                });
                //End Added by Webxity

                $e.find(".wpProQuiz_question_page").hide();
            },

            random(group, type) {
				var type = type || false;
				let randomized;
				group.each(function () {
					const answer_type = $(this).data('type');
					let e;
					if (answer_type !== '' && answer_type !== 'sort_answer') {
						e = $(this)
							.children()
							.get()
							.sort(function () {
								return Math.round(Math.random()) - 0.5;
							});
					} else {
						e = $(this).children().get();
					}
					$(e).appendTo(e[0].parentNode);
					randomized = e;
				});
				if (config.quiz_resume_enabled === '1') {
					if (
						'undefined' !== typeof randomized &&
						type === 'question'
					) {
						plugin.methode.saveRandomQuestions(randomized);
					}
				}
			},
			saveRandomQuestions(questions) {
				const orderedQuestions = [];
				jQuery(questions).each(function (index, question) {
					const id =
						jQuery(question).data('question-meta').question_pro_id;
					orderedQuestions.push(id);
				});

				if (orderedQuestions.length > 0) {
					plugin.methode.saveMetaDataToCookie({
						randomQuestions: true,
						randomOrder: orderedQuestions,
					});
				}
			},

            sortCategories: function () {
                var e = $(".wpProQuiz_list")
                    .children()
                    .get()
                    .sort(function (a, b) {
                        var aQuestionId = $(a)
                            .find(".wpProQuiz_questionList")
                            .data("question_id");
                        var bQuestionId = $(b)
                            .find(".wpProQuiz_questionList")
                            .data("question_id");

                        return (
                            config.json[aQuestionId].catId - config.json[bQuestionId].catId
                        );
                    });

                if (e) {
                    if (e[0]) {
                        $(e).appendTo(e[0].parentNode);
                    }
                }
            },

            restartQuiz: function () {
                globalElements.results.hide();
                //globalElements.quizStartPage.show();
                globalElements.questionList.children().hide();
                globalElements.toplistShowInButton.hide();
                reviewBox.hide();

                $e.find('.wpProQuiz_questionInput, .wpProQuiz_cloze input').removeAttr('disabled').removeAttr('checked')
                    .css('background-color', '');

                // Reset all the question types to empty values. This really should be moved into a reset function to be called at other times like at Quiz Init.
                // $e.find('.wpProQuiz_cloze input').val('');
                $e.find('.wpProQuiz_questionListItem input[type="text"]').val('');

                $e.find('.wpProQuiz_answerCorrect, .wpProQuiz_answerIncorrect').removeClass('wpProQuiz_answerCorrect wpProQuiz_answerIncorrect');

                $e.find('.wpProQuiz_listItem').data('check', false);
                $e.find('textarea.wpProQuiz_questionEssay').val('');
                $e.find('input.uploadEssayFile').val('');
                $e.find('input.uploadAudioFile').val('');
                $e.find('input.wpProQuiz_upload_essay').val('');

                $e.find('.wpProQuiz_response').hide().children().hide();

                plugin.methode.resetMatrix($e.find('.wpProQuiz_listItem'));

                $e.find('.wpProQuiz_sortStringItem, .wpProQuiz_sortable').removeAttr('style');

                $e.find('.wpProQuiz_clozeCorrect, .wpProQuiz_QuestionButton, .wpProQuiz_resultsList > li').hide();

                $e.find('.wpProQuiz_question_page, input[name="tip"]').show();

                $e.find('.wpProQuiz_certificate').attr('style', 'display: none !important');

                globalElements.results.find('.wpProQuiz_time_limit_expired').hide();

                globalElements.next.last().val(lastButtonValue);

                inViewQuestions = false;

                // Clear Cookie on restart
                //plugin.methode.CookieDelete();

                //plugin.methode.load_save_resume();
                // LEARNDASH-3201 - Added reload to force check on Quiz Repeats / Run Once logic.
				window.location.reload(true);
            },
            showSpinner: function () {
                $e.find(".wpProQuiz_spinner").show();
            },
            hideSpinner: function () {
                $e.find(".wpProQuiz_spinner").hide();
            },
            checkQuestion: function (list, endCheck) {
                var finishQuiz = list == undefined ? false : true;
                var responses = {};
                var r = {};

                if (list == undefined && config.mode == 2 && is_quiz_resume_in_process == 'yes') {
                    return;
                }

                list = list == undefined ? currentQuestion : list;

                list.each(function () {
                    var $this = $(this);
                    var question_index = $this.index();
                    var $questionList = $this.find(globalNames.questionList);
                    var question_id = $questionList.data("question_id");
                    var data = config.json[$questionList.data("question_id")];
                    var name = data.type;
                    var resumedQuestion = resumedQuestions[question_id];

                    if (config.mode == 2 && is_quiz_resume_in_process == 'yes') {

                        if (!checkedQuestions.includes(question_id)) {
                            return true;
                        } else if (data.type == 'laq_swipe_questions') {
                            let is_attempted = false;

                            $.each(resumedQuestion.response, function (index, response) {
                                if (response.attempted == 'yes') {
                                    is_attempted = true;
                                    return;
                                }
                            });

                            if (!is_attempted) {
                                return true;
                            }
                        }
                        //TODO Check blockly Question
                        /* else if (data.type == 'kwf_blockly') {
                            let gstate = $this.find('.blockly_game_state');
                            var today = new Date();
                            var key = today.getDate();
                            console.log(gstate.val());
                            var gresult = decrypt(gstate.val(), key);
                            console.log(data)
                            console.log(gresult);
                            return true;                       
                        } */
                            
                        else if (data.type == 'kwf_h5p') {
                        }
                        else if (data.type == 'laq_calculated_formula') {
                            return true;
                        }
                    }

                    questionTimer.questionStop();

                    if ($this.data("check")) {
                        return true;
                    }

                    if (data.type == "single" || data.type == "multiple") {
                        name = "singleMulti";
                    }
                    //if (config.ld_script_debug == true) {
                    //	console.log('checkQuestion: calling readResponses');
                    //}

                    responses[question_id] = readResponses(
                        name,
                        data,
                        $this,
                        $questionList,
                        true
                    );
                    responses[question_id]["question_pro_id"] = data["id"];
                    responses[question_id]["question_post_id"] = data["question_post_id"];

                    plugin.methode.CookieSaveResponse(
                        question_id,
                        question_index,
                        data.type,
                        responses[question_id]
                    );
                });


                config.checkAnswers = {
                    list: list,
                    responses: responses,
                    endCheck: endCheck,
                    finishQuiz: finishQuiz
                };

                if (config.mode == 2 && is_quiz_resume_in_process == 'yes') {
                    finishQuiz = false;
                }

                if (finishQuiz) {
                    plugin.methode.sending(1, 80, 3);
                } else {
                    plugin.methode.showSpinner();
                }

                plugin.methode.ajax(
                    {
                        action: "ld_advance_adv_quiz_pro_ajax", //changed for advance addon
                        func: "checkAnswers",
                        data: {
                            quizId: config.quizId,
                            quiz: config.quiz,
                            course_id: config.course_id,
                            quiz_nonce: config.quiz_nonce,
                            responses: JSON.stringify(responses)
                        }
                    },
                    function (json) {
                        plugin.methode.hideSpinner();
                        var list = config.checkAnswers.list;

                        var responses = config.checkAnswers.responses;
                        var r = config.checkAnswers.r;
                        var endCheck = config.checkAnswers.endCheck;
                        var finishQuiz = config.checkAnswers.finishQuiz;

                        if (config.mode == 2 && is_quiz_resume_in_process == 'yes') {
                            finishQuiz = false;
                        }

                        list.each(function () {
                            var $this = $(this);
                            var $questionList = $this.find(globalNames.questionList);
                            var question_id = $questionList.data("question_id");
                            //var data = {id: question_id};

                            if (config.mode == 2) {
                                if (is_quiz_resume_in_process == 'yes') {
                                    if (!checkedQuestions.includes(question_id)) {
                                        return true;
                                    }
                                } else {
                                    if (!checkedQuestions.includes(question_id)) {
                                        checkedQuestions.push(question_id);
                                    }
                                }
                            }

                            if ($this.data("check")) {
                                return true;
                            }

                            if (typeof json[question_id] !== "undefined") {
                                var result = json[question_id];

                                data = config.json[$questionList.data("question_id")];

                                $this.find(".wpProQuiz_response").show();
                                $this.find(globalNames.check).hide();
                                $this.find(globalNames.skip).hide();
                                $this.find(globalNames.next).show();

                                results[data.id].points = result.p;
                                if (typeof result.p_nonce !== "undefined")
                                    results[data.id].p_nonce = result.p_nonce;
                                else results[data.id].p_nonce = "";

                                results[data.id].correct = Number(result.c);
                                results[data.id].data = result.s;
                                if (typeof result.a_nonce !== "undefined")
                                    results[data.id].a_nonce = result.a_nonce;
                                else results[data.id].a_nonce = "";
                                results[data.id].possiblePoints = result.e.possiblePoints;

                                // If the sort_answer or matrix_sort_answer question type is not 100% correct then the returned
                                // result.s object will be empty. So in order to pass the user's answers to the server for the
                                // sendCompletedQuiz AJAX call we need to grab the result.e.r object and store into results.
                                if (jQuery.isEmptyObject(results[data.id].data)) {
                                    if (
                                        result.e.type != undefined &&
                                        (result.e.type == "sort_answer" ||
                                            result.e.type == "matrix_sort_answer")
                                    ) {
                                        results[data.id].data = result.e.r;
                                    }
                                }

                                if (
                                    typeof result.e.graded_id !== "undefined" &&
                                    result.e.graded_id > 0
                                ) {
                                    results[data.id].graded_id = result.e.graded_id;
                                }

                                if (typeof result.e.graded_status !== "undefined") {
                                    results[data.id].graded_status = result.e.graded_status;
                                }

                                results.comp.points = parseFloat(
									parseFloat(results.comp.points + result.p).toFixed(2)
								);

                                $this.find(".wpProQuiz_response").show();
                                $this.find(globalNames.check).hide();
                                $this.find(globalNames.skip).hide();
                                $this.find(globalNames.next).show();
                                $this
									.find(globalNames.next)
									.attr('data-question-lock', true);

                                //results[data.id].points = result.p;
                                //results[data.id].correct = Number(result.c);
                                //results[data.id].data = result.s;

                                // If the sort_answer or matrix_sort_answer question type is not 100% correct then the returned
                                // result.s object will be empty. So in order to pass the user's answers to the server for the
                                // sendCompletedQuiz AJAX call we need to grab the result.e.r object and store into results.
                                if (jQuery.isEmptyObject(results[data.id].data)) {
                                    if (typeof result.e.type !== "undefined") {
                                        if (
                                            result.e.type == "sort_answer" ||
                                            result.e.type == "matrix_sort_answer"
                                        ) {
                                            if (typeof result.e.r !== "undefined") {
                                                results[data.id].data = result.e.r;
                                            }
                                        }

                                        if (result.e.type == 'essay') {
                                            if (typeof result.e.graded_id !== 'undefined') {
                                                results[data.id].data = { graded_id: result.e.graded_id };
                                            }
                                        }

                                        if (result.e.type == 'laq_audio_questions') {
                                            if (typeof result.e.graded_id !== 'undefined') {
                                                results[data.id].data = { graded_id: result.e.graded_id };
                                            }
                                        }


                                    }
                                }

                                catResults[data.catId] += result.p;

                                if (config.quiz_resume_enabled === '1') {
									plugin.methode.saveMetaDataToCookie(
										'checked' + question_id,
										result
									);
								}

                                //Marker
                                plugin.methode.markCorrectIncorrect(result, $this, $questionList);

                               //console.log(result);

                               if (result.c) {
                                if (
                                    typeof result.e.AnswerMessage !==
                                    'undefined'
                                ) {
                                    $this
                                        .find('.wpProQuiz_correct')
                                        .find('.wpProQuiz_AnswerMessage')
                                        .html(result.e.AnswerMessage);
                                    $this
                                        .find('.wpProQuiz_correct')
                                        .trigger(
                                            'learndash-quiz-answer-response-contentchanged'
                                        );
                                }

                                //if(!endCheck) {
                                //	$e.trigger({type: 'questionSolved', values: {item: $this, index: $this.index(), solved: true}});
                                //}
                                $e.trigger({
                                    type: 'questionSolvedCorrect',
                                    values: {
                                        item: $this,
                                        index: $this.index(),
                                        solved: true,
                                        result,
                                    },
                                });

                                $this.find('.wpProQuiz_correct').show();
                                results.comp.correctQuestions += 1;
                                } else {
                                    if (
                                        typeof result.e.AnswerMessage !==
                                        'undefined'
                                    ) {
                                        $this
                                            .find('.wpProQuiz_incorrect')
                                            .find('.wpProQuiz_AnswerMessage')
                                            .html(result.e.AnswerMessage);
                                        $this
                                            .find('.wpProQuiz_incorrect')
                                            .trigger(
                                                'learndash-quiz-answer-response-contentchanged'
                                            );
                                    }

                                    //if (!endCheck) {
                                    //	$e.trigger({ type: 'questionSolved', values: { item: $this, index: $this.index(), solved: true } });
                                    //}
                                    $e.trigger({
                                        type: 'questionSolvedIncorrect',
                                        values: {
                                            item: $this,
                                            index: $this.index(),
                                            solved: true,
                                            result,
                                        },
                                    });

                                    $this.find('.wpProQuiz_incorrect').show();
                                }

                                $this.find(".wpProQuiz_responsePoints").text(result.p);

                                $this.data("check", true);

                               /*  if (!endCheck)
                                    $e.trigger({
                                        type: "questionSolved",
                                        values: { item: $this, index: $this.index(), solved: true }
                                    }); */
                            }
                        });

                        //Added by abbas
                       /*  results["comp"].points = 0;
                        results["comp"].result = 0;
                        results["comp"].correctQuestions = 0; */
                        //config.globalPoints = json.globalPoints;possiblePoints
                        /* $possiblePoints = 0;
                        $.each(json, function (question_id, result) {

                            if (checkedQuestions.includes(question_id) && config.mode == 2 && is_quiz_resume_in_process == 'yes') {
                                return true;
                            }

                            if (results[question_id] == null) {
                                results[question_id] = {};
                            }
                            if (results["comp"] == null) {
                                results["comp"] = {};
                            }

                            results[question_id].points = result.p;
                            if (typeof result.p_nonce !== "undefined")
                                results[question_id].p_nonce = result.p_nonce;
                            else results[question_id].p_nonce = "";

                            results[question_id].correct = Number(result.c);
                            results[question_id].data = result.s;
                            if (typeof result.a_nonce !== "undefined")
                                results[question_id].a_nonce = result.a_nonce;
                            else results[question_id].a_nonce = "";
                            results[question_id].possiblePoints = result.e.possiblePoints;
                            $possiblePoints += result.e.possiblePoints;

                            if (jQuery.isEmptyObject(results[question_id].data)) {
                                if (
                                    result.e.type != undefined &&
                                    (result.e.type == "sort_answer" ||
                                        result.e.type == "matrix_sort_answer")
                                ) {
                                    results[question_id].data = result.e.r;
                                }
                            }

                            if (
                                typeof result.e.graded_id !== "undefined" &&
                                result.e.graded_id > 0
                            ) {
                                results[question_id].graded_id = result.e.graded_id;
                            }

                            if (typeof result.e.graded_status !== "undefined") {
                                results[question_id].graded_status = result.e.graded_status;
                            }

                            if (result.c || result.apa || is_negative_marking_enabled) {
                                results["comp"].points += result.p;
                            }

                            if (result.c && result.o == "no") {
                                results["comp"].correctQuestions += 1;
                            }

                            if (jQuery.isEmptyObject(results[question_id].data)) {
                                if (typeof result.e.type !== "undefined") {
                                    if (
                                        result.e.type == "sort_answer" ||
                                        result.e.type == "matrix_sort_answer"
                                    ) {
                                        if (typeof result.e.r !== "undefined") {
                                            results[question_id].data = result.e.r;
                                        }
                                    }

                                    if (result.e.type == "essay") {
                                        if (typeof result.e.graded_id !== "undefined") {
                                            results[question_id].data = {
                                                graded_id: result.e.graded_id
                                            };
                                        }
                                    }

                                    if (result.e.type == "laq_audio_questions") {
                                        if (typeof result.e.graded_id !== "undefined") {
                                            results[question_id].data = {
                                                graded_id: result.e.graded_id
                                            };
                                        }
                                    }

                                    if (result.e.type == "laq_swipe_questions") {
                                        if (typeof result.e.r !== "undefined") {
                                            // results[question_id] = {

                                            // }
                                        }
                                    }
                                }
                            }
                        });

                        if (config.mode != 2) {
                            config.globalPoints = $possiblePoints;
                        } */
                        //Added by abbas
                        // Set a default just in case.
                        //results.comp.p_nonce = '';

                        //if ( typeof json['comp'] !== 'undefined' ) {
                        //	if ( ( typeof json['comp']['p'] !== 'undefined' ) && ( typeof json['comp']['p_nonce'] !== 'undefined' ) ) {
                        //		results.comp.points = json['comp']['p'];
                        //		results.comp.p_nonce = json['comp']['p_nonce'];
                        //	}
                        //}

                        if (config.mode == 2 && is_quiz_resume_in_process == 'yes') {
                            is_quiz_resume_in_process = "no";
                        }

                        if (finishQuiz) plugin.methode.finishQuizEnd();

                    }
                );
            },

            markCorrectIncorrect: function (result, $question, $questionList) {
                if (typeof result.e.c == "undefined") return;

                switch (result.e.type) {
                    case "single":
                    case "multiple":
                        $questionList.children().each(function (i) {
                            var $item = $(this);
                            var index = $item.attr("data-pos");
                            //					var checked = input.eq(i).is(':checked');

                            if (result.e.c[index]) {
                                var checked = $("input.wpProQuiz_questionInput", $item).is(
                                    ":checked"
                                );
                                if (checked) {
                                    plugin.methode.marker($item, true);
                                } else {
                                    plugin.methode.marker(
                                        $item,
                                        "wpProQuiz_answerCorrectIncomplete"
                                    );
                                }
                            } else {
                                if (!result.c && result.e.r[index])
                                    plugin.methode.marker($item, false);
                            }
                        });
                        break;
                    case "free_answer":
                        var $li = $questionList.children();
                        if (result.c) plugin.methode.marker($li, true);
                        else plugin.methode.marker($li, false);
                        break;

                    case "cloze_answer":
                        $questionList.find(".wpProQuiz_cloze").each(function (i, v) {
                            var $this = $(this);
                            var cloze = $this.children();
                            var input = cloze.eq(0);
                            var span = cloze.eq(1);
                            var inputText = plugin.methode.cleanupCurlyQuotes(input.val());

                            if (result.s[i]) {
                                //input.css('background-color', '#B0DAB0');
                                input.addClass('wpProQuiz_answerCorrect');
                            } else {
                                input.addClass('wpProQuiz_answerIncorrect');
                                //input.css('background-color', '#FFBABA');

                                if (typeof result.e.c[i] != "undefined") {
                                    span.html("(" + result.e.c[i].join() + ")");
                                    span.show();
                                }
                            }
                            input.attr("disabled", "disabled");
                        });
                        break;
                    case 'sort_answer':
                        var $items = $questionList.children('li.wpProQuiz_questionListItem');

                        $items.each(function (i, v) {
                            var $this = $(this);

                            if (result.e.c[i] == $this.attr("data-pos")) {
                                plugin.methode.marker($this, true);
                            } else {
                                plugin.methode.marker($this, false);
                            }
                        });

                        $items.children().css({ "box-shadow": "0 0", cursor: "auto" });

                        //						$questionList.sortable("destroy");

                        var index = new Array();
                        jQuery.each(result.e.c, function (i, v) {
                            index[v] = i;
                        });
                        $items.sort(function (a, b) {
                            return index[$(a).attr("data-pos")] > index[$(b).attr("data-pos")]
                                ? 1
                                : -1;
                        });

                        $questionList.append($items);
                        break;
                    case "laq_jumbled_sentence":
                        $questionList
                            .find(".laq_jumbled_sentence_dropdown")
                            .each(function (index) {
                                var correct = $questionList
                                    .find(".laq_jumbled_sentence_correct")
                                    .eq(index)
                                    .val().trim();
                                var curr_val = $(this).val().trim();
                                var correct_array = correct.trim().split('|');

                                $questionList
                                    .find(".laq_jumbled_sentence_correct_ans")
                                    .eq(index)
                                    .html(
                                        "<span " +
                                        ($.inArray(curr_val.trim(), correct_array) >= 0 ? 'style="display: none;"' : "") +
                                        ' class="wpProQuiz_clozeCorrect" style="color:green">(' +
                                        correct +
                                        ")</span>"
                                    );
                                if ($.inArray(curr_val.trim(), correct_array) >= 0) {
                                    $(this).addClass("wpProQuiz_answerCorrect");
                                } else {
                                    $(this).addClass("wpProQuiz_answerIncorrect");
                                }
                            });

                        break;
                    case "laq_jumble_dnd_sentence":
                        $questionList
                            .find(".ldavq-jumbled-dnd-dropzone")
                            .each(function (index) {
                                var data_id = $(this).data('id');
                                var correct = $questionList.find("#correct_options" + data_id).val().trim();

                                var curr_val = $(this).val().trim();
                                $questionList
                                    .find("#laq_jumble_dnd_sentence_correct_ans" + data_id)
                                    .html(
                                        "<span " +
                                        (correct == curr_val ? 'style="display: none;"' : "") +
                                        ' class="wpProQuiz_clozeCorrect" style="color:green">(' +
                                        correct +
                                        ")</span>"
                                    );
                                if (correct == curr_val) {
                                    $(this).addClass("wpProQuiz_answerCorrect");
                                } else {
                                    $(this).addClass("wpProQuiz_answerIncorrect");
                                }
                            });

                        break;
                    case "kwf_blockly":
                    case "kwf_h5p":
                       
                        break;
                    case "laq_swipe_questions":
                        $questionList
                            .find(".laq_advanced_swipe_questions_slides_wrapper")
                            .css("display", "none");
                        $questionList.find(".swipe_question_note").css("display", "none");
                        $questionList
                            .find(".laq_advanced_swipe_questions_slides_backup")
                            .css("display", "block");
                        $questionList
                            .find(".laq_advanced_swipe_questions_slides_backup .card_parent")
                            .each(function (index) {

                                var parent_node = $(this).parent().parent();
                                var id = parseInt($(this).data("id")) - 1;

                                var correct = parent_node.find("#laq_advanced_swipe_correct" + id).val();
                                var selection = parent_node.find("#laq_advanced_swipe_selection" + id).val();
                                var attempted = parent_node.find("#laq_advanced_swipe_attempted" + id).val();

                                if (attempted == "yes") {
                                    if (correct == selection) {
                                        $(this)
                                            .addClass("wpProQuiz_answerCorrect")
                                            .css("margin", "5px");
                                    } else {
                                        $(this)
                                            .addClass("wpProQuiz_answerIncorrect")
                                            .css("margin", "5px");
                                    }
                                }
                            });

                        $('.laq_advanced_swipe_questions_slides_backup').parent().show();
                        $('.ld_aq_swipe_main_wrap > div.header').hide();
                        $('.ld_aq_swipe_controls').hide();                       
                        break;
                    case "laq_calculated_formula":
                        $questionList.find(".card_calculation").each(function (index) {
                            var correct = $(this)
                                .find("#laq_advanced_calculated_correct")
                                .val();
                            var selection = $(this)
                                .find("#laq_advanced_calculated_selection")
                                .val();

                            if (correct == selection) {
                                $(this)
                                    .find("#laq_advanced_calculated_selection")
                                    .addClass("wpProQuiz_answerCorrect");
                                $(this).parent().parent()
                                    .find(".ld-advance-calculated-right-col")
                                    .addClass("wpProQuiz_answerCorrect");

                            } else {
                                $(this)
                                    .find("#laq_advanced_calculated_selection")
                                    .addClass("wpProQuiz_answerIncorrect");
                                $(this).parent().parent()
                                    .find(".ld-advance-calculated-right-col")
                                    .addClass("wpProQuiz_answerIncorrect").attr('disabled', 'disabled');
                            }
                            $(this)
                                .find("#laq_advanced_calculated_selection")
                                .parent()
                                .append(
                                    '<span class="wpProQuiz_clozeCorrect" style="color:green">(' +
                                    correct +
                                    ")</span>"
                                );
                            $(this)
                                .find("#laq_advanced_calculated_selection").attr('disabled', 'disabled');
                            $(this).parent().parent().find(".ld-advanced-calculated-work").attr('disabled', 'disabled');
                        });
                        break;
                    case "matrix_sort_answer":
                        var $items = $questionList.children();
                        var matrix = new Array();
                        statistcAnswerData = { 0: -1 };

                        $items.each(function () {
                            var $this = $(this);
                            var id = $this.attr("data-pos");
                            var $stringUl = $this.find(".wpProQuiz_maxtrixSortCriterion");
                            var $stringItem = $stringUl.children();
                            var i = $stringItem.attr("data-pos");

                            if (
                                $stringItem.length &&
                                result.e.c[i] == $this.attr("data-pos")
                            ) {
                                plugin.methode.marker($this, true);
                            } else {
                                plugin.methode.marker($this, false);
                            }

                            matrix[i] = $stringUl;
                        });

                        plugin.methode.resetMatrix($question);

                        $question
                            .find(".wpProQuiz_sortStringItem")
                            .each(function () {
                                var x = matrix[$(this).attr("data-pos")];
                                if (x != undefined) x.append(this);
                            })
                            .css({ "box-shadow": "0 0", cursor: "auto" });

                        $question.find('.wpProQuiz_sortStringList, .wpProQuiz_maxtrixSortCriterion').sortable("destroy");
                        break;
                }
            },

            setCheckedStatusFromData: function (data, question, list) {
                var dataObjects = [quiz_resume_data, cookie_value];
                jQuery(dataObjects).each(function (index, dataObject) {
                    if (dataObject.hasOwnProperty('checked' + data.id)) {
                        for (var element in dataObject) {
                            if (element.startsWith('checked')) {
                                var elementId = element.replace('checked', '');
                                if (elementId == data.id) {
                                    questionResult = dataObject[element];
                                    plugin.methode.markCorrectIncorrect(questionResult, question, list);

                                    if (questionResult.c) {
                                        if (typeof questionResult.e.AnswerMessage !== 'undefined') {
                                            question.find('.wpProQuiz_correct').find('.wpProQuiz_AnswerMessage').html(questionResult.e.AnswerMessage);
                                            question.find('.wpProQuiz_correct').trigger('learndash-quiz-answer-response-contentchanged');
                                        }

                                        question.find('.wpProQuiz_response').show();
                                        question.find('.wpProQuiz_correct').show();
                                    } else {
                                        if (typeof questionResult.e.AnswerMessage !== 'undefined') {
                                            question.find('.wpProQuiz_incorrect').find('.wpProQuiz_AnswerMessage').html(questionResult.e.AnswerMessage);
                                            question.find('.wpProQuiz_incorrect').trigger('learndash-quiz-answer-response-contentchanged');
                                        }

                                        question.find('.wpProQuiz_response').show();
                                        question.find('.wpProQuiz_incorrect').show();
                                    }
                                    //console.log(questionResult.p);
                                    // question.find( '.wpProQuiz_responsePoints' ).text( questionResult.p );
                                }
                            }
                        }
                    }
                });
            },

            showTip: function () {
                var $this = $(this);
                var id = $this.siblings('.wpProQuiz_question').find(globalNames.questionList).data('question_id');

                $this.siblings('.wpProQuiz_tipp').toggle('fast');

                results[id].tip = 1;

                $(document).bind("mouseup.tipEvent", function (e) {
                    var $tip = $e.find(".wpProQuiz_tipp");
                    var $btn = $e.find('input[name="tip"]');

                    if (
                        !$tip.is(e.target) &&
                        $tip.has(e.target).length == 0 &&
                        !$btn.is(e.target)
                    ) {
                        $tip.hide("fast");
                        $(document).unbind(".tipEvent");
                    }
                });
            },

            showSolution: function () {
                var $this = $(this);
                var id = $this.siblings('.wpProQuiz_question').find(globalNames.questionList).data('question_id');

                $this.siblings('.wpProQuiz_solution').toggle('fast');

                results[id].tip = 1;

                $(document).bind("mouseup.solutionEvent", function (e) {
                    var $solution = $e.find(".wpProQuiz_solution");
                    var $btn = $e.find('input[name="solution"]');

                    if (
                        !$solution.is(e.target) &&
                        $solution.has(e.target).length == 0 &&
                        !$btn.is(e.target)
                    ) {
                        $solution.hide("fast");
                        $(document).unbind(".solutionEvent");
                    }
                });
            },

            ajax: function (data, success, dataType) {
                dataType = dataType || "json";

                if (bitOptions.cors) {
                    jQuery.support.cors = true;
                }

                if (data["quiz"] === undefined) {
                    data["quiz"] = config.quiz;
                }
                if (data["course_id"] === undefined) {
                    data["course_id"] = config.course_id;
                }
                if (data["quiz_nonce"] === undefined) {
                    data["quiz_nonce"] = config.quiz_nonce;
                }

                $.ajax({
                    method: "POST",
                    type: "POST",
                    url: WpProQuizGlobal.ajaxurl,
                    data: data,
                    success: success,
                    dataType: dataType
                });

                if (bitOptions.cors) {
                    jQuery.support.cors = false;
                }
            },

            checkQuizLock: function () {
                quizStatus.loadLock = 1;

                plugin.methode.ajax(
                    {
                        action: "wp_pro_quiz_check_lock",
                        quizId: config.quizId
                    },
                    function (json) {
                        if (json.lock != undefined) {
                            quizStatus.isLocked = json.lock.is;

                            /*
                            if (json.lock.pre) {
                                $e.find('input[name="restartQuiz"]').hide();
                            }
                            */
                        }

                        if (json.prerequisite != undefined) {
                            quizStatus.isPrerequisite = 1;
                            $e.find(".wpProQuiz_prerequisite span").text(json.prerequisite);
                        }

                        if (json.startUserLock != undefined) {
                            quizStatus.isUserStartLocked = json.startUserLock;
                        }

                        quizStatus.loadLock = 0;

                        if (quizStatus.isQuizStart) {
                            plugin.methode.startQuiz();
                        }
                    }
                );
            },

            loadQuizData: function () {
                plugin.methode.ajax(
                    {
                        action: "wp_pro_quiz_load_quiz_data",
                        quizId: config.quizId
                    },
                    function (json) {
                        if (json.toplist) {
                            plugin.methode.handleToplistData(json.toplist);
                        }

                        if (json.averageResult != undefined) {
                            plugin.methode.setAverageResult(json.averageResult, true);
                        }
                    }
                );
            },

            setAverageResult: function (p, g) {
                var v = $e.find(".wpProQuiz_resultValue:eq(" + (g ? 0 : 1) + ") > * ");

                v.eq(1).text(p + "%");
                v.eq(0).css("width", (240 * p) / 100 + "px");
            },

            handleToplistData: function (json) {
                var $tp = $e.find(".wpProQuiz_addToplist");
                var $addBox = $tp
                    .find(".wpProQuiz_addBox")
                    .show()
                    .children("div");

                if (json.canAdd) {
                    $tp.show();
                    $tp.find(".wpProQuiz_addToplistMessage").hide();
                    $tp.find(".wpProQuiz_toplistButton").show();

                    toplistData.token = json.token;
                    toplistData.isUser = 0;

                    if (json.userId) {
                        $addBox.hide();
                        toplistData.isUser = 1;

                        if (bitOptions.isAddAutomatic) {
                            $tp.hide();
                        }
                    } else {
                        $addBox.show();

                        var $captcha = $addBox.children().eq(1);

                        if (json.captcha) {
                            $captcha
                                .find('input[name="wpProQuiz_captchaPrefix"]')
                                .val(json.captcha.code);
                            $captcha
                                .find(".wpProQuiz_captchaImg")
                                .attr("src", json.captcha.img);
                            $captcha.find('input[name="wpProQuiz_captcha"]').val("");

                            $captcha.show();
                        } else {
                            $captcha.hide();
                        }
                    }
                } else {
                    $tp.hide();
                }
            },

            scrollTo: function (e, h) {
                var x = e.offset().top - 100;

                if (h || (window.pageYOffset || document.body.scrollTop) > x) {
                    $("html,body").animate({ scrollTop: x }, 300);
                }
            },

            addToplist: function () {
                if (bitOptions.preview) return;

                var $addToplistMessage = $e
                    .find(".wpProQuiz_addToplistMessage")
                    .text(WpProQuizGlobal.loadData)
                    .show();
                var $addBox = $e.find(".wpProQuiz_addBox").hide();

                plugin.methode.ajax(
                    {
                        action: "wp_pro_quiz_add_toplist",
                        quizId: config.quizId,
                        quiz: config.quiz,
                        quiz_nonce: config.quiz_nonce,
                        token: toplistData.token,
                        name: $addBox.find('input[name="wpProQuiz_toplistName"]').val(),
                        email: $addBox.find('input[name="wpProQuiz_toplistEmail"]').val(),
                        captcha: $addBox.find('input[name="wpProQuiz_captcha"]').val(),
                        prefix: $addBox.find('input[name="wpProQuiz_captchaPrefix"]').val(),
                        //points: 99, //results.comp.points, // LD v2.4.3 Calculated on server
                        results: results,
                        //p_nonce: results.comp.p_nonce, // LD v2.4.3 Calculated on server
                        //totalPoints:config.globalPoints, // LD v2.4.3 Calculated on server
                        timespent: timespent
                    },
                    function (json) {
                        $addToplistMessage.text(json.text);

                        if (json.clear) {
                            $addBox.hide();
                            plugin.methode.updateToplist();
                        } else {
                            $addBox.show();
                        }

                        if (json.captcha) {
                            $addBox
                                .find(".wpProQuiz_captchaImg")
                                .attr("src", json.captcha.img);
                            $addBox
                                .find('input[name="wpProQuiz_captchaPrefix"]')
                                .val(json.captcha.code);
                            $addBox.find('input[name="wpProQuiz_captcha"]').val("");
                        }
                    }
                );
            },

            updateToplist: function () {
                if (typeof wpProQuiz_fetchToplist == "function") {
                    wpProQuiz_fetchToplist();
                }
            },

            registerSolved: function () {
                // Free Input field
                $e.find('.wpProQuiz_questionInput[type="text"]').change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = false;

                    if ($this.val() != "") {
                        s = true;
                    }

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });
                // Blockly
                $e.find('.blockly_game_state').change(function (e) {
                    var $this = $(this);
                    var today = new Date();
                    var key = today.getDate();
                    var gresult = decrypt($this.val(), key);
                    //var $p = $this.parents(".wpProQuiz_listItem");
                    var $p = $this.parents("li.wpProQuiz_listItem[data-type='kwf_blockly']:not([style='display: none;'])");
                    var s = false;
                    var iframe = $p.find('iframe#blockly_game');

                    //if (gresult == "success") {
                        s = true;
                        if (iframe.length > 0) {
                            var iframeWindow = iframe[0].contentWindow;
                            var iframeDocument = iframeWindow.document;
                            /* setTimeout(() => {
                                var blocklybutton = iframeDocument.querySelector('.next-kwf-blockly');
                                if (config.mode == 2) {
                                    blocklybutton.textContent = 'Check';                                
                                }                              
                            }, 100);   */
                    
                            iframeDocument.body.addEventListener('click', function (event) {                        
                                if (event.target && event.target.classList.contains('next-kwf-blockly')) { 
                                    //if (config.mode == 0 || config.mode == 1) {
                                        //plugin.methode.nextQuestion();
                                    //} else if (config.mode == 2) { //view result after each submitted answer
                                       // plugin.methode.checkQuestion();
                                       // plugin.methode.nextQuestion();
                                    // }
                                    //TODO : once the popup is removed from blockly game files, we can activate the mode above
                                    //TODO : For Now we stick for result is known after each submitted answer
                                    plugin.methode.checkQuestion();
                                    plugin.methode.nextQuestion();
                                }
                            });
                        }
                    
                    //}

                    //TODO : Here we should define success for h5p

                    console.log(s);

                    //console.log($p) //  .wpProQuiz_listItem

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                // Free Input field
                $e.find(".ldavq-jumbled-dnd-dropzone").change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = false;

                    if ($this.val() != "") {
                        s = true;
                    }

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                $e.find(".laq_jumbled_sentence_dropdown").change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = false;

                    if ($this.val() != "") {
                        s = true;
                    }

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });
                // Free Input field
                $e.find(
                    '.laq_advanced_calculated_selection[type="text"], .laq_advanced_calculated_selection[type="number"]'
                ).change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = false;

                    if ($this.val() != "") {
                        s = true;
                    }

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                // Free Input field
                $e.find(".laq_advanced_swipe_attempted").change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = false;

                    if ($this.val() != "") {
                        s = true;
                    }

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                // Single Choice field
                $e.find(
                    '.wpProQuiz_questionList[data-type="single"] .wpProQuiz_questionInput, .wpProQuiz_questionList[data-type="assessment_answer"] .wpProQuiz_questionInput'
                ).change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = this.checked;

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                // Cloze field
                $e.find(".wpProQuiz_cloze input").change(function () {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var s = true;

                    $p.find(".wpProQuiz_cloze input").each(function () {
                        if ($(this).val() == "") {
                            s = false;
                            return false;
                        }
                    });

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: s }
                    });
                });

                // ?? field
                $e.find(
                    '.wpProQuiz_questionList[data-type="multiple"] .wpProQuiz_questionInput'
                ).change(function (e) {
                    var $this = $(this);
                    var $p = $this.parents(".wpProQuiz_listItem");
                    var c = 0;

                    $p.find(
                        '.wpProQuiz_questionList[data-type="multiple"] .wpProQuiz_questionInput'
                    ).each(function (e) {
                        if (this.checked) c++;
                    });

                    $e.trigger({
                        type: "questionSolved",
                        values: { item: $p, index: $p.index(), solved: c ? true : false }
                    });
                });

                // Essay textarea field. For Essay file uploads look into uploadFile() function
                $e.find('.wpProQuiz_questionList[data-type="essay"] textarea.wpProQuiz_questionEssay').on('change', function (e) {
                    var $this = $(this);
                    var $p = $this.parents('.wpProQuiz_listItem');
                    var s = false;

                    if ($this.val() != '') {
                        s = true;
                    }
                    $e.trigger({ type: 'questionSolved', values: { item: $p, index: $p.index(), solved: s } });
                });

                // Audio textarea field. For Audio file uploads look into uploadFile() function
                $e.find('.wpProQuiz_questionList[data-type="laq_audio_questions"]').on('change', function (e) {
                    var $this = $(this);
                    var $p = $this.parents('.wpProQuiz_listItem');
                    var s = false;

                    if ($this.val() != '') {
                        s = true;
                    }
                    $e.trigger({ type: 'questionSolved', values: { item: $p, index: $p.index(), solved: s } });
                });
            },

            loadQuizDataAjax: function (quizStart) {
                //console.log('config[%o]', config.quizId);

                plugin.methode.ajax(
                    {
                        action: "wp_pro_quiz_admin_ajax",
                        func: "quizLoadData",
                        data: {
                            quizId: config.quizId,
                            quiz: config.quiz,
                            quiz_nonce: config.quiz_nonce
                        }
                    },
                    function (json) {
                        config.globalPoints = json.globalPoints;
                        config.catPoints = json.catPoints;
                        config.json = json.json;

                        globalElements.quiz.remove();

                        $e.find(".wpProQuiz_quizAnker").after(json.content);

                        $(
                            "table.wpProQuiz_toplistTable caption span.wpProQuiz_max_points"
                        ).html(config.globalPoints);

                        //Reinit globalElements
                        globalElements = {
                            back: $e.find('input[name="back"]'),
                            next: $e.find(globalNames.next),
                            quiz: $e.find(".wpProQuiz_quiz"),
                            questionList: $e.find(".wpProQuiz_list"),
                            results: $e.find(".wpProQuiz_results"),
                            sending: $e.find(".wpProQuiz_sending"),
                            quizStartPage: $e.find(".wpProQuiz_text"),
                            timelimit: $e.find(".wpProQuiz_time_limit"),
                            toplistShowInButton: $e.find(".wpProQuiz_toplistShowInButton"),
                            listItems: $(),
                            save: $(".ld_advance_quiz_save"), //Added by webxity
                            resume: $(".ld_advance_quiz_resume"), //Added by webxity
                            save_as_next: $("#ld_advanced_save_as_next").val() //Added by webxity
                        };

                        plugin.methode.initQuiz();

                        if (quizStart) plugin.methode.startQuiz(true);

                        // load script to show player for ajax content
                        var data = json.content;
                        var audiotag = data.search("wp-audio-shortcode");
                        var videotag = data.search("wp-video-shortcode");
                        if (audiotag != "-1" || videotag != "-1") {
                            $.getScript(
                                json.site_url +
                                "/wp-includes/js/mediaelement/mediaelement-and-player.min.js"
                            );
                            $.getScript(
                                json.site_url +
                                "/wp-includes/js/mediaelement/wp-mediaelement.js"
                            );
                            $("<link/>", {
                                rel: "stylesheet",
                                type: "text/css",
                                href:
                                    json.site_url +
                                    "/wp-includes/js/mediaelement/mediaelementplayer.min.css"
                            }).appendTo("head");
                        }
                    }
                );
            },
            saveQuestionClicked: function () {
                var quizId = config.quizId;

                var quizPostId = config.quiz;
                if (globalElements.save_as_next != "yes") {

                    timelimit.pause();
                    var time = (+new Date() - startTime) / 1000;
                    time =
                        config.timelimit && time > config.timelimit
                            ? config.timelimit
                            : time;
                    timespent = time;
                    $e.find(".wpProQuiz_quiz_time span").text(
                        plugin.methode.parseTime(time)
                    );
                }

                var finishQuiz = list == undefined ? false : true;
                var responses = {};
                var r = {};
                var list = globalElements.questionList.children();
                var endCheck = true;
                var list = globalElements.questionList.children();
                list = list == undefined ? currentQuestion : list;

                list.each(function () {
                    var $this = $(this);
                    var question_index = $this.index();
                    var $questionList = $this.find(globalNames.questionList);
                    var question_id = $questionList.data("question_id");
                    var data = config.json[$questionList.data("question_id")];
                    var name = data.type;

                    if (data.type == "single" || data.type == "multiple") {
                        name = "singleMulti";
                    }

                    //if (config.ld_script_debug == true) {
                    //	console.log('checkQuestion: calling readResponses');
                    //}

                    responses[question_id] = readResponses(
                        name,
                        data,
                        $this,
                        $questionList,
                        false
                    );


                    responses[question_id]["question_pro_id"] = data["id"];
                    responses[question_id]["question_post_id"] = data["question_post_id"];

                    plugin.methode.CookieSaveResponse(
                        question_id,
                        question_index,
                        data.type,
                        responses[question_id]
                    );
                });
                plugin.methode.ajax(
                    {
                        action: "ld_advance_save_quiz_pro", //changed for advance addon
                        func: "checkAnswers",
                        data: {
                            quizId: config.quizId,
                            quiz: config.quiz,
                            course_id: config.course_id,
                            quiz_nonce: config.quiz_nonce,
                            responses: JSON.stringify(responses),
                            viewedQuestions: viewedQuestions,
                            lastViewedQuestion: lastViewedQuestion,
                            saveQuizTrigger: saveQuizTrigger,
                            checkedQuestions: checkedQuestions
                        }
                    },
                    function (json) {
                        plugin.methode.hideSpinner();
                        jQuery(".ld_advance_quiz_resume").show();

                        if (globalElements.save_as_next != "yes") {
                            $(".wp_pro_quiz_message")
                                .html("Quiz state is saved.")
                                .css("display", "block");
                            // location.reload();
                        }
                    }
                );
            },
            load_save_resume: function () {

                if (is_resume_save_event_attached == false) {
                    if (globalElements.save)
                        globalElements.save.click(plugin.methode.saveQuestionClicked); // added by webxity

                    if (globalElements.resume)
                        globalElements.resume.click(plugin.methode.resumeQuestionClicked); // added by webxity
                    is_resume_save_event_attached = true;
                }
            },
            mark_drag_fill_nav_link: function () {
                $('.ldavq-jumbled-dnd-dropzone').on('drop', function () {
                    if (currentQuestion) {
                        $e.trigger({ type: 'questionSolved', values: { item: currentQuestion, index: currentQuestion.index(), solved: true } });
                    }
                })
            },
            resumeQuestionClicked: function (e) {
                e.preventDefault();
                is_quiz_resume_in_process = "yes";
                var post_data = {
                    action: "ld_advance_resume_quiz",
                    quizId: config.quizId,
                    quizPostId: config.quiz
                };

                jQuery.ajax({
                    type: "POST",
                    url: WpProQuizGlobal.ajaxurl,
                    dataType: "json",
                    cache: false,
                    data: post_data,
                    error: function (jqXHR, textStatus, errorThrown) { },
                    success: function (reply_data) {
                        viewedQuestions = Object.values(reply_data.viewedQuestions).map(Number);
                        checkedQuestions = Object.values(reply_data.checkedQuestions).map(Number);
                        saveQuizTrigger = reply_data.saveQuizTrigger;

                        if (reply_data.type != "success") {
                            $(".wp_pro_quiz_message")
                                .html(reply_data.message)
                                .css("display", "block");
                        } else {
                            $(".wp_pro_quiz_message")
                                .html("")
                                .css("display", "none"); //added by webxity

                            resumedQuestions = reply_data.data.questions;
                            var list = globalElements.questionList.children();
                            var swipe_element_index = -1;

                            list.each(function () {
                                var $this = $(this);
                                var $questionList = $this.find(globalNames.questionList);
                                var question_id = $questionList.data("question_id");
                                var data = config.json[$questionList.data("question_id")];


                                if (!viewedQuestions.includes(question_id)) return;

                                var question = Array();
                                if (resumedQuestions) {
                                    if (resumedQuestions[question_id]) {
                                        if (resumedQuestions[question_id]["response"]) {
                                            question = resumedQuestions[question_id]["response"];
                                        }
                                    }
                                }
                                if (data.type == "laq_swipe_questions") {
                                    swipe_element_index++;
                                }

                                //if( question.length>0 )
                                {
                                    var main_index = list.index($this);

                                    switch (data.type) {
                                        case "single":

                                            jQuery(".wpProQuiz_questionListItem", $questionList).each(
                                                function (i) {
                                                    var $item = $(this);
                                                    var index = $item.attr("data-pos");

                                                    if (question[index] == true) {
                                                        $item
                                                            .find("input[type=radio]")
                                                            .prop("checked", true);
                                                        $e.trigger({
                                                            type: "questionSolved",
                                                            values: {
                                                                item: $this,
                                                                index: main_index,
                                                                solved: true
                                                            }
                                                        });
                                                    }
                                                }
                                            );

                                            break;
                                        case "multiple":

                                            jQuery(".wpProQuiz_questionListItem", $questionList).each(
                                                function (i) {
                                                    var $item = $(this);
                                                    var index = $item.attr("data-pos");

                                                    if (question[index] == true) {
                                                        $item
                                                            .find("input[type=checkbox]")
                                                            .prop("checked", true);
                                                        $e.trigger({
                                                            type: "questionSolved",
                                                            values: {
                                                                item: $this,
                                                                index: main_index,
                                                                solved: true
                                                            }
                                                        });
                                                    }
                                                }
                                            );
                                            break;
                                        case "free_answer":

                                            var $li = $questionList.children();
                                            var value = $li
                                                .find(".wpProQuiz_questionInput")
                                                .val(question);
                                            $li
                                                .find(".wpProQuiz_questionInput")
                                                .attr("disabled", false);
                                            if (question != "") {
                                                $e.trigger({
                                                    type: "questionSolved",
                                                    values: {
                                                        item: $this,
                                                        index: main_index,
                                                        solved: true
                                                    }
                                                });
                                            }
                                            break;
                                        case "cloze_answer":

                                            $questionList
                                                .find(".wpProQuiz_cloze")
                                                .each(function (i, v) {
                                                    var $this = $(this);
                                                    $this.find("input[type=text]").val(question[i]);
                                                    if (question[i] != "") {
                                                        $e.trigger({
                                                            type: "questionSolved",
                                                            values: {
                                                                item: $this,
                                                                index: main_index,
                                                                solved: true
                                                            }
                                                        });
                                                    }
                                                });
                                            break;

                                        case "sort_answer":

                                            var $items = $questionList.children();
                                            var sort_questions = "";
                                            for (var i = 0; i < question.length; i++) {
                                                var curr_id = question[i];

                                                $items.each(function (i, v) {
                                                    var $this = $(this);

                                                    var node_id = $this.attr("data-pos");
                                                    if (node_id == curr_id) {
                                                        $e.trigger({
                                                            type: "questionSolved",
                                                            values: {
                                                                item: $this,
                                                                index: main_index,
                                                                solved: true
                                                            }
                                                        });
                                                        sort_questions +=
                                                            '<li class="wpProQuiz_questionListItem" data-pos="' +
                                                            curr_id +
                                                            '">' +
                                                            $this.html() +
                                                            "</li>";
                                                    }
                                                });
                                            }
                                            if (sort_questions) $questionList.html(sort_questions);
                                            break;
                                        case "matrix_sort_answer":

                                            $sortable_items = $questionList
                                                .parent()
                                                .find(".wpProQuiz_sortStringList");
                                            for (var j = 0; j < question.length; j++) {
                                                var curr_id = question[j];
                                                jQuery(
                                                    ".wpProQuiz_questionListItem",
                                                    $questionList
                                                ).each(function (i) {
                                                    var $item = $(this);
                                                    var index = $item.attr("data-pos");
                                                    if (curr_id == index) {
                                                        $sortable_items.find("li").each(function () {
                                                            var $inner_item = $(this);
                                                            var inner_index = $inner_item.attr("data-pos");
                                                            if (inner_index == j) {
                                                                var element = $inner_item.detach();
                                                                $item
                                                                    .find(".wpProQuiz_maxtrixSortCriterion")
                                                                    .append(element);
                                                            }
                                                        });
                                                        $e.trigger({
                                                            type: "questionSolved",
                                                            values: {
                                                                item: $this,
                                                                index: main_index,
                                                                solved: true
                                                            }
                                                        });
                                                    }
                                                });
                                            }
                                            break;
                                        case "assessment_answer":
                                            jQuery(
                                                ".wpProQuiz_questionListItem input",
                                                $questionList
                                            ).each(function (i) {
                                                var $item = $(this);
                                                var index = $item.attr("data-pos");
                                                if (parseInt(question) == parseInt($item.val())) {
                                                    $item.prop("checked", true);
                                                    $e.trigger({
                                                        type: "questionSolved",
                                                        values: {
                                                            item: $this,
                                                            index: main_index,
                                                            solved: true
                                                        }
                                                    });
                                                }
                                            });
                                            break;
                                        case "essay":

                                            var $li = $questionList.children();
                                            $li.find("textarea").val(question);

                                            if (question != "") {

                                                //Essay Upload Start
                                                var uploadEssaySubmit = $("#uploadEssaySubmit_" + question_id);
                                                $("#uploadEssayFile_" + question_id).val(
                                                    question
                                                );

                                                uploadEssaySubmit.attr("disabled", "disabled");
                                                uploadEssaySubmit.val(config.essaySuccess);
                                                //Essay Upload End

                                                $e.trigger({
                                                    type: "questionSolved",
                                                    values: {
                                                        item: $this,
                                                        index: main_index,
                                                        solved: true
                                                    }
                                                });
                                            }
                                            break;
                                        case "laq_audio_questions":

                                            // let audio = top_parent.find(".ldavq-audio-player");
                                            // let source = top_parent.find(".audio-source");
                                            // var downloadButton  = top_parent.find('.ldavq_downloadLink');
                                            // source.src = url;
                                            // audio.load(); //call this to just preload the audio without playing

                                            var $li = $questionList.children();
                                            $li.find("textarea").val($li);
                                            if (question != "") {
                                                
                                                let audios = document.getElementsByClassName("ldavq-audio-player-"+question_id);
                                                if( audios.length > 0 ) {
                                                    let audio = audios[0];
                                                    audio.style.display = 'block';
                                                    let sources = document.getElementsByClassName("ldavq-audio-source-player-"+question_id);
                                                    if( sources.length > 0 ) {
                                                        let source = sources[0];
                                                        source.src = question;
                                                    }
                                                    audio.load();
                                                }

                                                //Essay Upload Start
                                                var uploadaudioSubmit = $("#ldavq_submitBtn_" + question_id);
                                                $("#uploadAudioFile_" + question_id).val(
                                                    question
                                                );

                                                // uploadaudioSubmit.attr("disabled", "disabled");
                                                uploadaudioSubmit.val(config.essaySuccess);
                                                //Essay Upload End
 
                                                $e.trigger({
                                                    type: "questionSolved",
                                                    values: {
                                                        item: $this,
                                                        index: main_index,
                                                        solved: true
                                                    }
                                                });
                                            }
                                            break;
                                        case "laq_jumbled_sentence":
                                            for (var i = 0; i < question.length; i++) {
                                                var record = question[i];
                                                jQuery(
                                                    "select[name=" + record.name + "]",
                                                    $questionList
                                                ).val(record.option);
                                                if (record.option != "") {
                                                    $e.trigger({
                                                        type: "questionSolved",
                                                        values: {
                                                            item: $this,
                                                            index: main_index,
                                                            solved: true
                                                        }
                                                    });
                                                }
                                            }
                                            break;
                                        case "laq_jumble_dnd_sentence":

                                            for (var i = 0; i < question.length; i++) {
                                                var record = question[i];

                                                $this.find('#' + record.id).val(record.option)

                                                if (record.option != "") {
                                                    $e.trigger({
                                                        type: "questionSolved",
                                                        values: {
                                                            item: $this,
                                                            index: main_index,
                                                            solved: true
                                                        }
                                                    });
                                                }
                                            }
                                            break;
                                        case "laq_swipe_questions":
                                            for (var i = 0; i < question.length; i++) {
                                                var record = question[i];
                                                if (record.attempted == "yes") {
                                                    $e.trigger({
                                                        type: "questionSolved",
                                                        values: {
                                                            item: $this,
                                                            index: main_index,
                                                            solved: true
                                                        }
                                                    });
                                                    if (parseInt(record.selection) == 0) {
                                                        mySwipe[swipe_element_index].shiftSlide(
                                                            -1,
                                                            "drag",
                                                            "outside"
                                                        );
                                                    } else {
                                                        mySwipe[swipe_element_index].shiftSlide(
                                                            1,
                                                            "drag",
                                                            "outside"
                                                        );
                                                    }
                                                }
                                                $this
                                                    .find("#laq_advanced_swipe_attempted" + i)
                                                    .val(record.attempted);
                                            }

                                            break;
                                        case "kwf_blockly":

                                            var $li = $questionList.children();
                                           
                                            var value = $li
                                                .find(".wpProQuiz_questionInput")
                                                .val(question);
                                            $li
                                                .find(".wpProQuiz_questionInput")
                                                .attr("disabled", false);
                                            if (question != "") {
                                                $e.trigger({
                                                    type: "questionSolved",
                                                    values: {
                                                        item: $this,
                                                        index: main_index,
                                                        solved: true
                                                    }
                                                });
                                            }
                                            break;
                                        case "kwf_h5p":
                                 
                                            var $li = $questionList.children();
                                           
                                            var value = $li
                                                .find(".wpProQuiz_questionInput")
                                                .val(question);
                                            $li
                                                .find(".wpProQuiz_questionInput")
                                                .attr("disabled", false);
                                            if (question != "") {
                                                $e.trigger({
                                                    type: "questionSolved",
                                                    values: {
                                                        item: $this,
                                                        index: main_index,
                                                        solved: true
                                                    }
                                                });
                                            }
                                            break;
                                        case "laq_calculated_formula":

                                            //if(config.mode==2) {
                                            break; //Keep this question type unsolved on resume, as it has a variable answer so user must attempt it after clicking quiz resume
                                            //}
                                            for (var i = 0; i < question.length; i++) {
                                                var record = question[i];
                                                $itm = jQuery(".card_calculation", $questionList).eq(i);
                                                $itm
                                                    .find(".laq_advanced_calculated_selection")
                                                    .val(record.selection);
                                                if (record.selection != "") {
                                                    $e.trigger({
                                                        type: "questionSolved",
                                                        values: {
                                                            item: $this,
                                                            index: main_index,
                                                            solved: true
                                                        }
                                                    });
                                                }
                                            }
                                            break;
                                    }
                                }
                            });

                            jQuery(".ld_advance_quiz_resume").hide();
                            if (config.mode == 2) {
                                plugin.methode.checkQuestion(list);
                            } else {
                                is_quiz_resume_in_process = "no";
                            }


                            // console.log($questionList.find("li:not('.wpProQuiz_reviewQuestionSolved')").html());
                            // console.log($questionList.find("li").html());
                            // //$questionList.find("li:not('.wpProQuiz_reviewQuestionSolved'):nth-child(1)").trigger('click');
                            // console.log($questionList.find("li:not('.wpProQuiz_reviewQuestionSolved')").html());
                        }

                        //Set lastViewed question index from the resume response data
                        lastViewedQuestion = parseInt(reply_data.lastViewedQuestion);
                        if (saveQuizTrigger !== 'questionsNavigation') {
                            if (lastViewedQuestion > 0 && globalElements.save_as_next == "yes") {
                                lastViewedQuestion = lastViewedQuestion - 1;
                            }
                            plugin.methode.showQuestion(lastViewedQuestion);
                        }

                        var $questionList = list.parents('.wpProQuiz_content').find('.wpProQuiz_reviewQuestion');
                        var $question = $questionList.find("li:not('.wpProQuiz_reviewQuestionSolved')");
                        plugin.methode.showQuestion(parseInt($question.html()) - 1);
                    }
                });

                if (LDAdvancedQuizVars.time_limit_enabled != 'on') {
                    if (timelimit.getInterval() == 0) {
                        timelimit.start();
                    }
                }
            },
            nextQuestionClicked: function () {
                if (currentQuestion.data('type').trim() == 'laq_jumbled_sentence') {
                    var empty_count = 0;
                    currentQuestion.find('.laq_jumbled_sentence_dropdown').each(function () {
                        var $this = $(this);
                        if ($(this).val().trim() == '') {
                            $(this).addClass('ldavq_jumbled_sentence_empty_error');
                            empty_count += 1;
                        } else {
                            $(this).removeClass('ldavq_jumbled_sentence_empty_error');
                        }

                    });

                    if (empty_count > 0)
                        return;
                }
                var $questionList = currentQuestion.find(globalNames.questionList);
                var data = config.json[$questionList.data("question_id")];
                // Within the following logic. If the question type is 'sort_answer' there is a chance
                // the sortable answers will be displayed in the correct order. In that case the user will click
                // the next button.
                // The trigger to set the question was answered is normally a function of the sort/drag action
                // by the user. So we need to set the question answered flag in the case the Quiz summary is enabled.
                if (data.type == "sort_answer") {
                    var question_index = currentQuestion.index();
                    if (typeof quizSolved[question_index] === "undefined") {
                        $e.trigger({
                            type: "questionSolved",
                            values: {
                                item: currentQuestion,
                                index: question_index,
                                solved: true
                            }
                        });
                    }
                }

                if (
                    bitOptions.forcingQuestionSolve &&
                    !quizSolved[currentQuestion.index()] &&
                    (bitOptions.quizSummeryHide || !bitOptions.reviewQustion)
                ) {
                    // Would really like to do something more stylized instead of a simple alert popup. yuk!
                    alert(WpProQuizGlobal.questionNotSolved);
                    return false;
                }

                plugin.methode.nextQuestion();

                $(".wp_pro_quiz_message")
                    .html("")
                    .css("display", "none"); //added by webxity
            },
            initQuiz: function () {
                //if (config.ld_script_debug == true) {
                //	console.log('in initQuiz');
                //}

                //plugin.methode.setClozeStyle();
                plugin.methode.registerSolved();

                globalElements.next.click(plugin.methode.nextQuestionClicked);

                plugin.methode.load_save_resume();
                plugin.methode.mark_drag_fill_nav_link();
                globalElements.back.click(function () {
                    plugin.methode.prevQuestion();
                });

                $e.find(globalNames.check).click(function () {
                    if (
                        bitOptions.forcingQuestionSolve &&
                        !quizSolved[currentQuestion.index()] &&
                        (bitOptions.quizSummeryHide || !bitOptions.reviewQustion)
                    ) {
                        alert(WpProQuizGlobal.questionNotSolved);
                        return false;
                    }

                    if (currentQuestion.data('type').trim() == 'laq_jumbled_sentence') {
                        var empty_count = 0;
                        currentQuestion.find('.laq_jumbled_sentence_dropdown').each(function () {
                            var $this = $(this);
                            if ($(this).val().trim() == '') {
                                $(this).addClass('ldavq_jumbled_sentence_empty_error');
                                empty_count += 1;
                            } else {
                                $(this).removeClass('ldavq_jumbled_sentence_empty_error');
                            }

                        });

                        if (empty_count > 0)
                            return;
                    }

                    plugin.methode.checkQuestion();
                });

                $e.find('input[name="checkSingle"]').click(function () {
                    // First get all the questions...
                    list = globalElements.questionList.children();
                    if (list != null) {
                        list.each(function () {
                            var $this = $(this);
                            var $questionList = $this.find(globalNames.questionList);
                            var question_id = $questionList.data("question_id");
                            var data = config.json[$questionList.data("question_id")];

                            // Within the following logic. If the question type is 'sort_answer' there is a chance
                            // the sortable answers will be displayed in the correct order. In that case the user will click
                            // the next button.
                            // The trigger to set the question was answered is normally a function of the sort/drag action
                            // by the user. So we need to set the question answered flag in the case the Quiz summary is enabled.
                           /*  if (data.type == "sort_answer") {
                                //var question_index = $this.index();
                                //if ( typeof quizSolved[question_index] === 'undefined') {
                                $e.trigger({
                                    type: "questionSolved",
                                    values: { item: $this, index: $this.index(), solved: true }
                                });
                                //}
                            } */
                        });
                    }

                    if (
                        bitOptions.forcingQuestionSolve &&
                        (bitOptions.quizSummeryHide || !bitOptions.reviewQustion)
                    ) {
                        for (
                            var i = 0, c = $e.find(".wpProQuiz_listItem").length;
                            i < c;
                            i++
                        ) {
                            if (!quizSolved[i]) {
                                alert(WpProQuizGlobal.questionsNotSolved);
                                return false;
                            }
                        }
                    }

                    plugin.methode.showQuizSummary();
                });

                $e.find('input[name="tip"]').click(plugin.methode.showTip);
                $e.find('input[name="solution"]').click(plugin.methode.showSolution);
                $e.find('input[name="skip"]').click(plugin.methode.skipQuestion);

                $e.find('input[name="wpProQuiz_pageLeft"]').click(function () {
                    plugin.methode.showSinglePage(currentPage - 1);
                    plugin.methode.setupMatrixSortHeights();
                });

                $e.find('input[name="wpProQuiz_pageRight"]').click(function () {


                    plugin.methode.showSinglePage(currentPage + 1);

                    plugin.methode.setupMatrixSortHeights();
                    //Add by webxity
                    if (globalElements.save_as_next == "yes") {
                        plugin.methode.saveQuestionClicked();
                    }
                    //Add by webxity end
                });

                $e.find('input[id^="uploadEssaySubmit"]').on('click', plugin.methode.uploadFile);
                // $e.find('.ldavq_submitBtn_audio').on('click', plugin.methode.uploadAudio);
                // console.log($e.find('.ldavq_submitBtn_audio'))
                $e.find('.ldavq_submitBtn_audio').each(function(index, element) {

                    $('.uploadAudioFile').val('');
                    $(this).on( "click", plugin.methode.uploadAudio );

                });

                // Added in LD v2.4 to allow external notification when quiz init happens.
                $e.trigger("learndash-quiz-init");
            },
            // Setup the Cookie specific to the Quiz ID.
            CookieInit: function () {
				// Comment out to force clear cookie on init.
				// jQuery.cookie(cookie_name, '');

				if (config.ld_script_debug == true) {
					console.log('in CookieInit');
				}

				cookie_value = jQuery.cookie(cookie_name);

				if (
					!cookie_value ||
					cookie_value == undefined ||
					cookie_value === '%7B%7D'
				) {
					cookie_value = {};
				} else {
					try {
						cookie_value = JSON.parse(cookie_value);
						//console.log("cookie_value[%o]", cookie_value );
					} catch (exception) {
						console.log('JSON.parse error [%o]', exception);
						cookie_value = {};
					}
				}

				if (config.ld_script_debug == true) {
					console.log('after parse: cookie_value[%o]', cookie_value);
				}

				// If we have form entries at the start, save them to cookie.
				if (
					bitOptions.formActivated &&
					config.formPos === formPosConst.START &&
					formClass.checkForm()
				) {
					formClass.saveFormDataToCookie();
				}

				plugin.methode.CookieSetResponses();
				plugin.methode.CookieResponseTimer();
			},
            CookieDelete: function () {
                //if (config.ld_script_debug == true) {
                //	console.log('CookieDelete: cookie_name[%o]', cookie_name);
                //}
                jQuery.cookie(cookie_name, "");
            },

            CookieProcessQuestionResponse: function (list, lockQuestion) {
				var lockQuestion = lockQuestion || false;
				if (list != null) {
					list.each(function () {
						const $this = $(this);

						const question_index = $this.index();
						const $questionList = $this.find(
							globalNames.questionList
						);
						const question_id = $questionList.data('question_id');
						const data =
							config.json[$questionList.data('question_id')];
						let name = data.type;
						if (data.type == 'single' || data.type == 'multiple') {
							name = 'singleMulti';
						}

						const question_response = readResponses(
							name,
							data,
							$this,
							$questionList,
							false
						);

						plugin.methode.saveMetaDataToCookie({
							lastQuestion: question_id,
						});
						plugin.methode.CookieSaveResponse(
							question_id,
							question_index,
							data.type,
							question_response,
							lockQuestion
						);
					});
				}
			},
            // Save the answer(response) to the cookie. This is called from 'checkQuestion' and cookie timer functions.
            CookieSaveResponse: function (
                question_id,
                question_index,
                question_type,
                question_response,
                lockQuestion
            ) {
                var lockQuestion = lockQuestion || false;
				// set the value
				if (question_id === 'formData' + question_index) {
					cookie_value[question_id] = {
						index: question_index,
						value: question_response,
						type: question_type,
					};
				} else {
					cookie_value[question_id] = {
						index: question_index,
						value: question_response.response,
						type: question_type,
						lockQuestion,
					};
				}

				// Calculate the cookie date to expire
				plugin.methode.calculateCookieExpiry();

				// store the values.
				jQuery.cookie(cookie_name, JSON.stringify(cookie_value), {
					expires: cookieExpireDate,
				});

				if (config.quiz_resume_enabled === '1' && !cookieSendTimer) {
					plugin.methode.startCookieSendTimer();
				}
            },

            calculateCookieExpiry() {
				cookieExpireDate = new Date();
				if (
					config.timelimitcookie &&
					!config.quiz_resume_cookie_expiration
				) {
					cookieExpireDate.setTime(
						cookieExpireDate.getTime() +
							config.timelimitcookie * 1000
					);
				}

				if (
					config.quiz_resume_cookie_expiration &&
					!config.timelimitcookie
				) {
					cookieExpireDate.setTime(
						cookieExpireDate.getTime() +
							config.quiz_resume_cookie_expiration * 1000
					);
				}
			},
			saveMetaDataToCookie(id, metadata) {
				var metadata = metadata || false;
				// Calculate the cookie date to expire.
				plugin.methode.calculateCookieExpiry();

				if (!cookie_value || cookie_value == undefined) {
					cookie_value = {};
				}

				if (typeof id === 'string' && typeof metadata === 'object') {
					cookie_value[id] = {};
					for (var element in metadata) {
						// @todo Test in IE11
						const obj = { [element]: metadata[element] };
						Object.assign(cookie_value[id], obj);
					}
				} else if (typeof id === 'string' && !metadata) {
					cookie_value[id] = true;
				} else if (typeof id === 'object') {
					for (var element in id) {
						cookie_value[element] = id[element];
					}
				}

				// store the values.
				jQuery.cookie(cookie_name, JSON.stringify(cookie_value), {
					expires: cookieExpireDate,
				});

				if (config.quiz_resume_enabled === '1' && !cookieSendTimer) {
					plugin.methode.startCookieSendTimer();
				}
			},
			// The cookie timer loops every 5 seconds to save the last response from the user.
			// This only effect Essay questions as there is some current logic where once
			// 'readResponses' is called the question is locked.
            CookieResponseTimer: function () {
                // Hook into the 'questionSolved' triggered event. This is much better than
                // a timer to grab the answer values. With the event trigger we only process the
                // single question when the user makes a change.
                $e.on('questionSolved', function (e) {
					//if (config.ld_script_debug == true) {
					//	console.log('CookieResponseTimer: e.values[%o]', e.values);
					//}
					if (
						config.timelimitcookie !== 0 ||
						config.quiz_resume_enabled === '1'
					) {
						plugin.methode.CookieProcessQuestionResponse(
							e.values.item
						);
					}
				});
            },
            // Load the Cookie (if present) and sets the values of the Quiz questions to the cookie saved value
			CookieSetResponses() {
				if (config.ld_script_debug == true) {
					console.log('In CookieSetResponses');
				}

				if (
					(cookie_value == undefined ||
						!Object.keys(cookie_value).length) &&
					!config.quiz_resume_id
				) {
					 console.log( 'returning' );
					return;
				}

				const list = globalElements.questionList.children();
				list.each(function () {
					const $this = $(this);

					const $questionList = $this.find(globalNames.questionList);
					const form_question_id = $questionList.data('question_id');

					// Handle server-side data
					if (quiz_resume_data[form_question_id] != undefined) {
						const quiz_resume_question_data =
							quiz_resume_data[form_question_id];
						var form_question_data =
							config.json[$questionList.data('question_id')];

						if (
							form_question_data.type ===
							quiz_resume_question_data.type
                        ) {
                            //console.log( 'Setting Response' );
                            //console.log( 'quiz_resume_question_data.value', quiz_resume_question_data.value );
							setResponse(
								form_question_data,
								quiz_resume_question_data.value,
								$this,
								$questionList,
								quiz_resume_question_data.lockQuestion
							);
						}
					}
					// Handle cookie data
					if (cookie_value[form_question_id] != undefined) {
						const cookie_question_data =
							cookie_value[form_question_id];

						var form_question_data =
                            config.json[$questionList.data('question_id')];
						if (
							form_question_data.type ===
							cookie_question_data.type
						) {
							setResponse(
								form_question_data,
								cookie_question_data.value,
								$this,
								$questionList,
								cookie_question_data.lockQuestion
							);
                        }
                    }                                      

					// Move to next unanswered question
					if (
						typeof quiz_resume_data !== 'undefined' &&
						typeof cookie_value !== 'undefined'
					) {
						if (config.ld_script_debug == true) {
							console.log(
								"CookieSet: cookie_value['nextQuestion'][%o]",
								cookie_value.nextQuestion
							);
							console.log(
								'CookieSet: quiz_resume_data[%o]',
								quiz_resume_data
							);
						}
						if (
							typeof cookie_value.nextQuestion !== 'undefined' &&
							cookie_value.nextQuestion
						) {
							//console.log('cookie_value[%o]', cookie_value);
							plugin.methode.moveToNextUnansweredQuestion(
								cookie_value
							);
						} else {
							//console.log('quiz_resume_data[%o]', quiz_resume_data);
							plugin.methode.moveToNextUnansweredQuestion(
								quiz_resume_data
							);
						}
					}
				});
			},
            startCookieSendTimer() {
				// Immediately send the first cookie entry to the server
				// to trigger the Continue Quiz logic when no server-side
				// data exists.
				if (
					!cookieSendTimer &&
					(undefined === quiz_resume_data ||
						quiz_resume_data.length === 0)
				) {
					plugin.methode.prepareSendCookieData();
				}
				// We only need to start the timer once per page load.
                cookieSendTimer = true;

				// Start the Timer
				setInterval(function () {
					if (!cookieSending) {
						plugin.methode.prepareSendCookieData();
					}
				}, 2 * 1000); // override config.quiz_resume_cookie_send_timer send every 2 seconds
			},
			prepareSendCookieData() {
				// Get Timelimit cookie data.
				if (config.timelimit) {
					plugin.methode.addTimelimitCookieData();
				}

				const cookieLength =
					plugin.methode.getObjectLength(cookie_value);
				if (cookieLength > 0) {
					const cookieKeys =
						plugin.methode.getObjectKeys(cookie_value);

					// Flag we are sending an ajax request.
					cookieSending = true;
					plugin.methode.sendCookieData(cookieKeys);
				}
			},
			getObjectLength(object) {
				return Object.keys(object).length;
			},
			getObjectKeys(object) {
				return Object.keys(object);
			},
			excludeKeysFromCount(object, exclude) {
				const allKeys = plugin.methode.getObjectKeys(object);
				let count = 0;
				allKeys.forEach(function (key) {
					if (!key.startsWith(exclude)) {
						count++;
					}
				});
				return count;
			},
			addTimelimitCookieData() {
				const quizTimelimitCookie = jQuery.cookie(
					timelimit.timer_cookie
				);
				if ('undefined' !== typeof quizTimelimitCookie) {
					plugin.methode.saveMetaDataToCookie({
						[timelimit.timer_cookie]:
							JSON.parse(quizTimelimitCookie),
					});
				}
			},
			moveToNextUnansweredQuestion(data) {
				if (config.ld_script_debug == true) {
					console.log('moveToNextUnansweredQuestion: data[%o]', data);
				}

				if (typeof data !== 'undefined') {
					let nextQuestion =
						typeof data.nextQuestion === 'number'
							? data.nextQuestion
							: 0;
					const lastQuestion =
						typeof data.lastQuestion === 'number'
							? data.lastQuestion
							: 0;

					if (config.ld_script_debug == true) {
						console.log(
							'moveToNextUnansweredQuestion: nextQuestion[%o]',
							nextQuestion
						);
						console.log(
							'moveToNextUnansweredQuestion: lastQuestion[%o]',
							lastQuestion
						);
						console.log(
							'moveToNextUnansweredQuestion: config.mode[%o]',
							config.mode
						);
					}

					if (config.mode === 3) {
						if (!config.qpp) {
							jQuery(globalElements.questionList)
								.children()
								.show();
							jQuery(globalElements.listItems).each(function (
								index,
								listItem
							) {
								if (
									$(listItem).data('question-meta')
										.question_pro_id === lastQuestion
								) {
									plugin.methode.scrollTo(
										globalElements.listItems.eq(index),
										1
									);
								}
							});
						} else {
							jQuery(globalElements.listItems).each(function (
								index,
								listItem
							) {
								if (
									$(listItem).data('question-meta')
										.question_pro_id === lastQuestion
								) {
									plugin.methode.singlePageNavigationQuizResume(
										index
									);
								}
							});
						}
					} else {
						if (config.mode == 1 && nextQuestion > 0) {
							nextQuestion = lastQuestion;
						} else if (nextQuestion == 0 && lastQuestion > 0) {
							nextQuestion = lastQuestion;
						}
						jQuery(globalElements.listItems).each(function (
							index,
							listItem
						) {
							if (
								$(listItem).data('question-meta')
									.question_pro_id === nextQuestion
							) {
								if (config.ld_script_debug == true) {
									console.log(
										'moveToNextUnansweredQuestion: match: listItem[%o]',
										listItem
									);
								}

								currentQuestion =
									globalElements.listItems.eq(index);

								const questionId = currentQuestion
									.find(globalNames.questionList)
									.data('question_id');

								questionTimer.questionStart(questionId);
								plugin.methode.showQuestionObject(
									currentQuestion
								);

								return false; // break out of the loop.
							}
							// if (config.ld_script_debug == true) {
							// 	console.log("moveToNextUnansweredQuestion: not match: listItem[%o]", listItem);
							// }
						});
					}
				}
			},
			// Variation of showSinglePage()
			singlePageNavigationQuizResume(index) {
				const answeredQuestions = config.qpp >= 1 ? index : index + 1;
				const maxPage = Math.ceil(
					$e.find('.wpProQuiz_list > li').length / config.qpp
				);
				const activePage = Math.ceil(answeredQuestions / config.qpp);

				if (activePage <= maxPage) {
					const $listItem = globalElements.questionList
						.children()
						.hide();
					const pl = $e.find(globalNames.singlePageLeft).hide();
					const pr = $e.find(globalNames.singlePageRight).hide();
					const cs = $e.find('input[name="checkSingle"]').hide();

					if (activePage > 1) {
						pl.val(
							pl.data('text').replace(/%d/, activePage - 1)
						).show();
					}

					if (activePage === maxPage) {
						cs.show();
					} else {
						pr.val(
							pr.data('text').replace(/%d/, activePage + 1)
						).show();
					}

					currentPage = activePage;

					const start = config.qpp * (activePage - 1);

					$listItem.slice(start, start + config.qpp).show();
					if (globalElements.listItems.length === index) {
						index = index - 1;
					}
					plugin.methode.scrollTo(
						globalElements.listItems.eq(index),
						0
					);
				}
			},
			sendCookieData(keys) {
				jQuery.ajax({
					type: 'POST',
					url: WpProQuizGlobal.ajaxurl,
					dataType: 'json',
					cache: false,
					data: {
						action: 'wp_pro_quiz_cookie_save_quiz',
						course_id: config.course_id,
						quiz: config.quiz,
						quizId: config.quizId,
						quiz_started: questionTimer.getQuizStart(),
						results: JSON.stringify(cookie_value),
						quiz_nonce: config.quiz_nonce,
					},
                    success(response) {
                        //console.log('results', JSON.stringify(cookie_value));
						if (response.success) {
							if (
								plugin.methode.compareObjectKeys(
									response.data,
									cookie_value
								)
							) {
								plugin.methode.deleteCookieKeys(keys);
                            }
							cookieSending = false;
						}
					},
					error(xhr) {
						console.log('xhr[%o]', xhr);
						const response = JSON.parse(xhr.responseText);
						console.log(response.data.message);
						cookieSending = false;
					},
				});
			},
			compareObjectKeys(a, b) {
				const keysObjectA = Object.keys(a).sort();
				const keysObjectB = Object.keys(b).sort();
				return (
					JSON.stringify(keysObjectA) === JSON.stringify(keysObjectB)
				);
			},
			deleteCookieKeys(keys) {
				// Remove saved keys from cookie object
				keys.forEach(function (key) {
					delete cookie_value[key];
				});

				// Write changed cookie object to cookie
				jQuery.cookie(cookie_name, JSON.stringify(cookie_value), {
					expires: cookieExpireDate,
				});
			},
            setupMatrixSortHeights: function () {
                /** Here we have to do all the questions because the current logic when using X questions
                 * per page doesn't allow that information.
                 */
                $("li.wpProQuiz_listItem", globalElements.questionList).each(function (
                    idx,
                    questionItem
                ) {
                    var question_type = $(questionItem).data("type");
                    if ("matrix_sort_answer" === question_type) {
                        // On the draggable items get the items max height and set the parent ul to that.
                        var sortitems_height = 0;
                        $("ul.wpProQuiz_sortStringList li", questionItem).each(function (
                            idx,
                            el
                        ) {
                            var el_height = $(el).outerHeight();
                            if (el_height > sortitems_height) {
                                sortitems_height = el_height;
                            }
                        });
                        if (sortitems_height > 0) {
                            $("ul.wpProQuiz_sortStringList", questionItem).css(
                                "min-height",
                                sortitems_height
                            );
                        }

                        $("ul.wpProQuiz_maxtrixSortCriterion", questionItem).each(function (
                            idx,
                            el
                        ) {
                            var parent_td = $(el).parent("td");
                            if (typeof parent_td !== "undefined") {
                                var parent_td_height = $(parent_td).height();
                                $(el).css("height", parent_td_height);
                                $(el).css("min-height", parent_td_height);
                            }
                        });
                    }
                });
            }
        };

        /**
         * @memberOf plugin
         */
        plugin.preInit = function () {
            plugin.methode.parseBitOptions();
            reviewBox.init();

            $e.find('input[name="startQuiz"]').click(function () {
                plugin.methode.startQuiz();
                return false;
            });

            //$e.find('input[name="viewUserQuizStatistics"]').click(function () {
            //   plugin.methode.viewUserQuizStatistics(this);
            //   return false;
            //});

            if (bitOptions.checkBeforeStart && !bitOptions.preview) {
                plugin.methode.checkQuizLock();
            }

            $e.find('input[name="reShowQuestion"]').click(function () {
                
                // Force window resize to trigger reflow
                setTimeout(function() {
                    window.dispatchEvent(new Event('resize'));
                }, 100); // Adjust the timeout as needed
                plugin.methode.showQustionList();
            });

            $e.find('input[name="restartQuiz"]').click(function () {
                plugin.methode.restartQuiz();
            });

            $e.find('input[name="review"]').click(plugin.methode.reviewQuestion);

            $e.find('input[name="wpProQuiz_toplistAdd"]').click(
                plugin.methode.addToplist
            );

            $e.find('input[name="quizSummary"]').click(
                plugin.methode.showQuizSummary
            );

            $e.find('input[name="endQuizSummary"]').click(function () {
                if (bitOptions.forcingQuestionSolve) {
                    // First get all the questions...
                    list = globalElements.questionList.children();
                    if (list != null) {
                        list.each(function () {
                            var $this = $(this);
                            var $questionList = $this.find(globalNames.questionList);
                            var question_id = $questionList.data("question_id");
                            var data = config.json[$questionList.data("question_id")];

                            // Within the following logic. If the question type is 'sort_answer' there is a chance
                            // the sortable answers will be displayed in the correct order. In that case the user will click
                            // the next button.
                            // The trigger to set the question was answered is normally a function of the sort/drag action
                            // by the user. So we need to set the question answered flag in the case the Quiz summary is enabled.
                            //if (data.type == 'sort_answer') {
							//	var question_index = $this.index();
							//	if ( typeof quizSolved[question_index] === 'undefined') {
							//		$e.trigger({type: 'questionSolved', values: {item: $this, index: question_index, solved: true}});
							//	}
							//}
                        });
                    }

                    for (
                        var i = 0, c = $e.find(".wpProQuiz_listItem").length;
                        i < c;
                        i++
                    ) {
                        if (!quizSolved[i]) {
                            alert(WpProQuizGlobal.questionsNotSolved);
                            return false;
                        }
                    }
                }

                if (
                    bitOptions.formActivated &&
                    config.formPos == formPosConst.END &&
                    !formClass.checkForm()
                )
                    return;

                plugin.methode.finishQuiz();
            });

            $e.find('input[name="endInfopage"]').click(function () {
                if (formClass.checkForm()) plugin.methode.finishQuiz();
            });

            $e.find('input[name="showToplist"]').click(function () {
                globalElements.quiz.hide();
                globalElements.toplistShowInButton.toggle();
            });

            $e.bind("questionSolved", plugin.methode.questionSolved);

            //console.log('line 2702: adding click event for essay upload button');
            //$e.find('input[id^="uploadEssaySubmit"]').click(plugin.methode.uploadFile);

            if (!bitOptions.maxShowQuestion) {
                plugin.methode.initQuiz();
            }

            if (bitOptions.autoStart) plugin.methode.startQuiz();

            // If the form is shown before the quiz, we need to check if we have saved data.
			if (
				bitOptions.formActivated &&
				config.formPos === formPosConst.START
			) {
				formClass.setFormDataFromServer();
			}
        };

        plugin.preInit();
    };

    $.fn.wpProQuizFront = function (options) {
        return this.each(function () {
            if (undefined == $(this).data("wpProQuizFront")) {
                $(this).data("wpProQuizFront", new $.wpProQuizFront(this, options));
            }
        });
    };
})(jQuery);

var learndash_prepare_quiz_resume_data = function (config) {
	if (typeof config.quiz_resume_enabled === 'undefined' || config.quiz_resume_enabled !== '1') {
		return false;
    }
    
	if (typeof config.quiz_resume_data === 'undefined') {
		return false;
	}

	let resume_data = {};
	if (config.ld_script_debug === true) {
		console.log('config.quiz_resume_data (raw)[%o]', config.quiz_resume_data);
	}

	// Sanitize config.quiz_resume_data by escaping problematic characters
	let sanitized_data = config.quiz_resume_data.replace(/[\u0000-\u001F\u007F]/g, ''); // Removes control characters

	try {
		resume_data = JSON.parse(sanitized_data);
		if (config.ld_script_debug === true) {
			console.log('resume_data (parsed)[%o]', resume_data);
		}
	} catch (exception) {
		console.log('JSON.parse error [%o]', exception);
	}

	return resume_data;
};


var learndash_decodeHTML = function (html) {
	html = html || '';

	if (html.length > 0 && typeof html === 'string') {
		const txt = document.createElement('textarea');
		txt.innerHTML = html;

		html = txt.value;
	}

	return html;
};


(function ($) {

    // Easy Time instance
    var timer = new easytimer.Timer();

    // Load Dom Content
    $(document).ready(function () {
    //window.addEventListener('DOMContentLoaded', function () {
        //webkitURL is deprecated but nevertheless
        URL = window.URL || window.webkitURL;

        // Shim for AudioContext when it's not avb. 
        var AudioContext = window.AudioContext || window.webkitAudioContext;
        var audioContext; //new audio context to help us record

        $('.ldavq_recordBtn').each(function(index, element) {
            $(this).on( "click", startRecording )
        });
        $('.ldavq_stopBtn').each(function(index, element) {
            $(this).on( "click", stopRecording );
        });
        $('.ldavq_pauseBtn').each(function(index, element) {
            $(this).on( "click", pauseRecording )
        });

        // recordButton.addEventListener("click", startRecording);
        // stopButton.addEventListener("click", stopRecording);
        // // submitButton.addEventListener("click", submitRecording);	
        // pauseButton.addEventListener("click", pauseRecording);

        // var recordButton = document.getElementById("ldavq_recordBtn");
        // var stopButton = document.getElementById("ldavq_stopBtn");
        // var downloadButton = document.getElementById("ldavq_downloadBtn");
        // var pauseButton = document.getElementById("ldavq_pauseBtn");

        var duration;
        var question_id;
        var top_parent;
        
        // question_id = recordButton.getAttribute('data-questionId');
        // duration = recordButton.getAttribute('data-timer');
        // question_id = stopButton.getAttribute('data-questionId');
        // duration = stopButton.getAttribute('data-timer');
        // question_id = pauseButton.getAttribute('data-questionId');
        // duration = pauseButton.getAttribute('data-timer');

        //var submitButton = document.getElementById("ldavq_submitBtn_" + question_id);

        var data = [];

        var countdown;
        var counter;

        // duration = 1;

        // Not create event listners if DOM element is not present / missing
        // if (recordButton !== null) {
        //     recordButton.addEventListener("click", startRecording);
        //     stopButton.addEventListener("click", stopRecording);
        //     // submitButton.addEventListener("click", submitRecording);	
        //     pauseButton.addEventListener("click", pauseRecording);
        // }

        $('.audio-items .values').each(function(index, element) {
            var value = $(this);
            timer.addEventListener('secondsUpdated', function (e) {
                document.querySelector('.ldavq-audio-items-'+question_id+' .values').innerHTML = timer.getTimeValues().toString();
            });
    
            timer.addEventListener('started', function (e) {
                document.querySelector('.ldavq-audio-items-'+question_id+' .values').innerHTML = timer.getTimeValues().toString();
            });
    
            timer.addEventListener('reset', function (e) {
                document.querySelector('.ldavq-audio-items-'+question_id+' .values').innerHTML = timer.getTimeValues().toString();
            });
        });
        // Update timer according to functions
        


        // Start recording
        function startRecording() {
            var recordButton    = $(this);
            question_id         = recordButton.data('questionid');
            top_parent          = $(this).parents('.audio-container');
            var pauseButton     = top_parent.find('.ldavq_pauseBtn');
            var stopButton      = top_parent.find('.ldavq_stopBtn');
            var submitButton    = top_parent.find('.ldavq_submitBtn_audio');
            var downloadButton  = top_parent.find('.ldavq_downloadLink'); 
            duration = recordButton.data('timer');
            

            var constraints = { audio: true, video: false }
            
            // We're using the standard promise based getUserMedia() 
            // https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia
            navigator.mediaDevices.getUserMedia(constraints).then(function (stream) {
                audioContext = new AudioContext();

                //assign to gumStream for later use
                gumStream = stream;

                //use the stream
                input = audioContext.createMediaStreamSource(stream);

                /* Create the Recorder object and configure to record mono sound (1 channel) Recording 2 channels will double the file size */
                recorder = new Recorder(input, {
                    numChannels: 1
                })

                top_parent.find('#timer_num').css('display', 'block');
                top_parent.find('#duration_text').css('display', 'block');
                
                // Start the recording process 
                recorder.record()

                // Start timer
                timer.start();

                // Stop recording once duration is completed
                setTimeout(stopRecording, duration);
            }).catch(function (err) {
                //enable the record button if getUSerMedia() fails
                recordButton.parent().parent().css('display', 'block');
                stopButton.parent().parent().css('display', 'none');
                pauseButton.parent().parent().css('display', 'none');

            });
            recordButton.parent().parent().css('display', 'none');
            stopButton.parent().parent().css('display', 'block');
            pauseButton.parent().parent().css('display', 'block');
            submitButton.parent().parent().css('display', 'none');
            downloadButton.parent().parent().parent().css('display', 'none');
            downloadButton.addClass("disabled");
            top_parent.find('#ldavq-audio-player').css('display', 'none');
        }

        // Stop Recording function
        function stopRecording() {

            var stopButton    = $(this);
            var top_parent      = $(this).parents('.audio-container');
            var pauseButton     = top_parent.find('.ldavq_pauseBtn');
            var recordButton    = top_parent.find('.ldavq_recordBtn');
            var submitButton    = top_parent.find('.ldavq_submitBtn_audio');
            var downloadButton  = top_parent.find('.ldavq_downloadLink'); 

            // stop microphone access
            gumStream.getAudioTracks()[0].stop();
            timer.stop();

            top_parent.find('#ldavq-audio-player').css('display', 'block');
            top_parent.find('#timer_num').css('display', 'none');
            top_parent.find('#duration_text').css('display', 'none');

            pauseButton.innerHTML = '<span><i class="fas fa-pause"></i> Pause Recording</span>';
            submitButton.parent().parent().css('display', 'block');
            //submitButton.disabled = false;
            // recordButton.disabled = false;
            if (ajax_app.download == true) {
                downloadButton.removeClass("disabled").css('display', 'block');
            }
            recorder.exportWAV(createDownloadLink);
            
            // recordButton.disabled = false;
            // stopButton.disabled = true;
            // pauseButton.disabled = true;
            downloadButton.removeClass("disabled");
            recordButton.parent().parent().css('display', 'block');
            stopButton.parent().parent().css('display', 'none');
            pauseButton.parent().parent().css('display', 'none');
            downloadButton.parent().parent().parent().css('display', 'block');
        }

        // Pause recording function
        function pauseRecording() {
            
            var pauseButton    = $(this);
            var top_parent      = $(this).parents('.audio-container');
            var stopButton      = top_parent.find('.ldavq_stopBtn');
            var recordButton    = top_parent.find('.ldavq_recordBtn');
            var submitButton    = top_parent.find('.ldavq_submitBtn_audio');
            var downloadButton  = top_parent.find('.ldavq_downloadLink'); 

            if (recorder.recording) {
                recorder.stop();
                timer.pause();
                // recordButton.disabled = true;
                // stopButton.disabled = false;
                recordButton.parent().parent().css('display', 'none');
                stopButton.parent().parent().css('display', 'block');
                pauseButton.parent().parent().css('display', 'block');

                pauseButton.innerHTML = '<span><i class="fas fa-play"></i> Resume Recording</span>';
            } else {
                recorder.record();
                timer.start();
                recordButton.parent().parent().css('display', 'none');
                stopButton.parent().parent().css('display', 'block');
                pauseButton.parent().parent().css('display', 'block');
                pauseButton.innerHTML = '<span><i class="fas fa-pause"></i> Pause Recording</span>';
            }
        }

        // Audio download link
        function createDownloadLink(blob) {
            blobAudio = blob;
            let url = URL.createObjectURL(blob);
            
            let audios = document.getElementsByClassName("ldavq-audio-player-"+question_id);
            if( audios.length > 0 ) {
                let audio = audios[0];
                audio.style.display = 'block';
                let sources = document.getElementsByClassName("ldavq-audio-source-player-"+question_id);
                if( sources.length > 0 ) {
                    let source = sources[0];
                    source.src = url;
                }
                audio.load();
            }
            //let source = document.getElementById("audio-source");
            var downloadButton  = top_parent.find('.ldavq_downloadLink');
            //source.src = url;
            //audio.load(); //call this to just preload the audio without playing
            //audio.play(); //call this to play the song right away
            let tagA = downloadButton;
            tagA.href = url;
            
            tagA.download = new Date().toISOString() + '.wav';
            
            downloadButton.attr('href', url );
            downloadButton.attr('target','_blank');
            document.getElementById('uploadAudioFile_' + question_id).value = url;
            var blobfile = document.getElementById('uploadAudioFileData_' + question_id);
            // const keysArr = JSON.parse(blobfile.dataset.blob);
            // keysArr.push(blobAudio);
            // set array to dataset again
            // blobfile.dataset.blob = JSON.stringify(blobAudio);
            ajax_app.uploadBlob = blobAudio;
        }

        // Submit recording and create audio submission 
        function submitRecording() {
            var form_ = document.getElementById('uploadfile_form');
            const formData = new FormData(form_);

            formData.set("uploadfiles[]", blobAudio, 'recording_audio.mp3');
            formData.append("action", ajax_app.action);
            formData.append("nonce", ajax_app.nonce);

            jQuery.ajax({
                type: 'post',
                url: ajax_app.url,
                data: formData,
                enctype: 'multipart/form-data',
                processData: false,
                contentType: false,
                success: function( result ){ 
                    // location.reload()
                    $('#uploadEssayFile_' + question_id).val(response.data.filelink);

                    // disable the upload button. Only one file per quiz.
                    // uploadEssaySubmit.attr('disabled', 'disabled');

                    var $item = $('#uploadAudioFile_' + question_id).parents('.wpProQuiz_listItem');
                    $e.trigger({ type: 'questionSolved', values: { item: $item, index: $item.index(), solved: true } });
                },
                error: function( result ){ console.log( result ); }
            });  
        }
    });
})(jQuery);