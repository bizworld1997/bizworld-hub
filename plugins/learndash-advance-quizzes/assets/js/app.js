// // Easy Time instance
// var timer = new easytimer.Timer();

// // Load Dom Content
// window.addEventListener('DOMContentLoaded', function(){
// 	//webkitURL is deprecated but nevertheless
// 	URL = window.URL || window.webkitURL;

// 	var gumStream; 						//stream from getUserMedia()
// 	var recorder; 						//WebAudioRecorder object
// 	var input; 							//MediaStreamAudioSourceNode  we'll be recording
	
// 	// Shim for AudioContext when it's not avb. 
// 	var AudioContext = window.AudioContext || window.webkitAudioContext;
// 	var audioContext; //new audio context to help us record

// 	var recordButton 	= document.getElementById("ldavq_recordBtn");
// 	var stopButton 		= document.getElementById("ldavq_stopBtn");
// 	var downloadButton 	= document.getElementById("ldavq_downloadBtn");
// 	var pauseButton 	= document.getElementById("ldavq_pauseBtn");

// 	var duration;
// 	var question_id;

// 	question_id = recordButton.getAttribute('data-questionId');
// 	duration 	= recordButton.getAttribute('data-timer');
// 	question_id = stopButton.getAttribute('data-questionId');
// 	duration 	= stopButton.getAttribute('data-timer');
// 	question_id = pauseButton.getAttribute('data-questionId');
// 	duration 	= pauseButton.getAttribute('data-timer');

// 	var submitButton 	= document.getElementById("ldavq_submitBtn_"+question_id);

// 	var data = [];
// 	var blobAudio;

// 	var countdown;
// 	var counter;

// 	// duration = 1;

// 	// Not create event listners if DOM element is not present / missing
// 	if ( recordButton !== null  ) {
// 		recordButton.addEventListener("click", startRecording);
// 		stopButton.addEventListener("click", stopRecording);
// 		// submitButton.addEventListener("click", submitRecording);	
// 		pauseButton.addEventListener("click", pauseRecording);
// 	}

// 	// Update timer according to functions
// 	timer.addEventListener('secondsUpdated', function (e) {
// 		document.querySelector('.audio-items .values').innerHTML = timer.getTimeValues().toString();
// 	});

// 	timer.addEventListener('started', function (e) {
// 		document.querySelector('.audio-items .values').innerHTML = timer.getTimeValues().toString();
// 	});

// 	timer.addEventListener('reset', function (e) {
// 		document.querySelector('.audio-items .values').innerHTML = timer.getTimeValues().toString();
// 	});


// 	// Start recording
// 	function startRecording() {
// 	    var constraints = { audio: true, video:false }

// 	    // We're using the standard promise based getUserMedia() 
// 	    // https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia
// 		navigator.mediaDevices.getUserMedia(constraints).then(function(stream) {
// 			audioContext = new AudioContext();
			
// 			//assign to gumStream for later use
// 			gumStream = stream;

// 			//use the stream
// 			input = audioContext.createMediaStreamSource(stream);
			
// 			/* Create the Recorder object and configure to record mono sound (1 channel) Recording 2 channels will double the file size */
// 		    recorder = new Recorder(input, {
// 		        numChannels: 1
// 		    })

// 			document.getElementById('timer_num').style.display = 'block';
// 			document.getElementById('duration_text').style.display = 'block';
		    
// 		    // Start the recording process 
// 		    recorder.record()
			
// 			// Start timer
// 			timer.start();

// 			// Stop recording once duration is completed
// 			setTimeout(stopRecording, duration);
// 		}).catch(function(err) {
// 		  	//enable the record button if getUSerMedia() fails
// 	    	recordButton.disabled = false;
// 	    	stopButton.disabled = true;

// 		});

// 		//disable the record button
// 	    recordButton.disabled = true;
// 	    stopButton.disabled   = false;
// 	    pauseButton.disabled  = false;
// 	    submitButton.disabled = true;
// 		downloadButton.classList.add("disabled");
// 		document.getElementById('audio').style.display = 'none';

// 	}

// 	// Stop Recording function
// 	function stopRecording() {
// 		// stop microphone access
// 		gumStream.getAudioTracks()[0].stop();
// 		timer.stop();
// 		document.getElementById('audio').style.display = 'block';
// 		document.getElementById('timer_num').style.display = 'none';
// 		document.getElementById('duration_text').style.display = 'none';
// 		stopButton.disabled = true;
// 		pauseButton.disabled = true;
// 		pauseButton.innerHTML = '<span><i class="fas fa-pause"></i> Pause Recording</span>';
// 		submitButton.disabled = false;
// 		recordButton.disabled = false;
// 	    if ( ajax_app.download == true ) {
// 			downloadButton.classList.remove("disabled");
// 	    	downloadButton.style.display = 'block';
// 		}	
// 		recorder.exportWAV(createDownloadLink);
// 	}

// 	// Pause recording function
// 	function pauseRecording() {
// 		if ( recorder.recording ) {
// 			recorder.stop();
// 			timer.pause();
// 			pauseButton.innerHTML = '<span><i class="fas fa-play"></i> Resume Recording</span>';
// 		} else {
// 			recorder.record();
// 			timer.start();
// 			pauseButton.innerHTML = '<span><i class="fas fa-pause"></i> Pause Recording</span>';
// 		}
// 	}

// 	// Audio download link
// 	function createDownloadLink(blob) {
// 		blobAudio = blob;
// 		let url = URL.createObjectURL(blob);
// 		let audio = document.getElementById("audio");
// 		let source = document.getElementById("audio-source");

// 		source.src = url;
// 		audio.load(); //call this to just preload the audio without playing
// 		//audio.play(); //call this to play the song right away
// 		let tagA = document.getElementById('downloadLink_'+question_id);
// 		tagA.href = url;
// 		tagA.download = new Date().toISOString() + '.wav';
// 		document.getElementById('uploadAudioFile_'+question_id).value = url;
// 		var blobfile = document.getElementById('uploadAudioFileData_'+question_id);
// 		// const keysArr = JSON.parse(blobfile.dataset.blob);
// 		// keysArr.push(blobAudio);
// 		// set array to dataset again
// 		// blobfile.dataset.blob = JSON.stringify(blobAudio);
// 		ajax_app.uploadBlob = blobAudio;
// 	}

// 	// Submit recording and create audio submission 
// 	function submitRecording(){
// 		var form_ = document.getElementById('uploadfile_form');
// 		const formData = new FormData(form_);
	    
// 	    formData.set("uploadfiles[]", blobAudio, 'recording_audio.mp3');
// 	    formData.append("action", ajax_app.action);
// 	    formData.append("nonce", ajax_app.nonce);

// 	    jQuery.ajax({
// 	        type: 'post',
// 	        url: ajax_app.url,
// 	        data: formData,
// 	        enctype: 'multipart/form-data',
// 	        processData: false,
// 	        contentType: false,
// 	        success: function( result ){ 
// 				// location.reload()
// 				$('#uploadEssayFile_' + question_id).val(response.data.filelink);

// 				// disable the upload button. Only one file per quiz.
// 				// uploadEssaySubmit.attr('disabled', 'disabled');

// 				var $item = $('#uploadAudioFile_' + question_id).parents('.wpProQuiz_listItem');
// 				$e.trigger({ type: 'questionSolved', values: { item: $item, index: $item.index(), solved: true } });
// 			},
// 	        error: function( result ){ console.log( result ); }
// 	    });  
// 	}
// });
