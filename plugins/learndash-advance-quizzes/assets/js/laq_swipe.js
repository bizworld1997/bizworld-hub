(function( $ ) {
  $.laq_slide = function( items, $e, pluginvar, config ) {
    var posX1 = 0,
        posX2 = 0,
        posInitial,
        posFinal,
        threshold = 100,
        slides = items.getElementsByClassName('card_parent'),
        slidesLength = slides.length,
        index = 0,
        current_slide_index = 0;
    
    if( slides.length > 0 )  
      slides[0].style.display = 'block';
    // Mouse and Touch events
    items.onmousedown = dragStart;
    
    // Touch events
    $('.ld_aq_swipe_button_restart').on( 'click', function( ){
      var idx = $(this).data('idx');
      $parent_element = $('#laq_advanced_swipe_questions_slides'+idx).parent().parent();

      var cards = $parent_element.find(".laq_advanced_swipe_questions_slides_backup .card_parent");
      if( cards.length > 0 ) {
        cards.each(function( index ) {
          var node_id = $(this).data('id');
          var card_check = $parent_element.find('.swipe-wrap .card_parent[data-id="'+node_id+'"]').length;
          if( card_check == 0 ) {
            $parent_element.find(".swipe-wrap").prepend($(this));
          }

          current_slide_index = current_slide_index == 0 ? 0 : current_slide_index - 1;
          $parent_element.find('#laq_advanced_swipe_selection'+current_slide_index).val(0);
          $parent_element.find('#laq_advanced_swipe_attempted'+current_slide_index).val('no');

        });
        var real_cards = $parent_element.find(".swipe-wrap .card_parent");
        real_cards.css('display', 'none');
        real_cards.eq(0).css('display', 'block');

        $parent_element.find('.laq_advanced_swipe_questions_slides').show();
        // current_slide_index = 0;
        let slides_total_count = $parent_element.find('#laq_slides_total_count').html();
        // $('#laq_slides_count').html(slides_total_count);
        // $parent_element.find('#laq_slides_total_count').html(slides_total_count);
        // let new_parent = $parent_element.find('.swipe-wrap');
        // let tcount = new_parent.find('.card_parent').length;
        $parent_element.find('#laq_slides_count').html(slides_total_count);

      }
      current_slide_index = 0;
    });
    
    items.addEventListener('touchstart', dragStart);
    items.addEventListener('touchend', dragEnd);
    items.addEventListener('touchmove', dragAction);
    
    // Transition events
    items.addEventListener('transitionend', checkIndex);

    $('.ld_aq_swipe_button_incorrect').on( 'click', function( ){
      let idx = $(this).data('idx');
      laq_swipe_buttons(-1, idx);
    });

    $('.ld_aq_swipe_button_correct').on( 'click', function( ){
      let idx = $(this).data('idx');
      laq_swipe_buttons(1, idx);
    });

    function laq_swipe_buttons( dir = -1, swipe_question_count = -1 ) {

      if( slides.length > 0 ) {
        // $parent_element = $(items).parent().parent();
        $parent_element = $('#laq_advanced_swipe_questions_slides'+swipe_question_count).parent().parent();
        var node_id = $parent_element.find('.card_parent').eq(0).data('id');
        var card_check = $parent_element.find('.laq_advanced_swipe_questions_slides_backup .card_parent[data-id="'+node_id+'"]').length;
        if( card_check == 0 ) {
          // $parent_element.find(".swipe-wrap").prepend($(this));
          $parent_element.find(".laq_advanced_swipe_questions_slides_backup").prepend('<div class="card_parent" data-id="'+$parent_element.find('.card_parent').eq(0).data('id')+'">' + $parent_element.find('.card_parent').eq(0).html()+'</div>');
        }
        let swipe_class = dir == 1 ? 'swipe-right' : 'swipe-left';
        $parent_element.find('.card_parent').eq(0).addClass(swipe_class).delay(500).fadeOut(1, function() {
          $parent_element.find('.card_parent').eq(0).remove();
          $parent_element.find('.card_parent').eq(0).css('display', 'block');
          
          if( dir == 1 ) {
            $parent_element.find('#laq_advanced_swipe_selection'+current_slide_index).val(1);
          } else {
            $parent_element.find('#laq_advanced_swipe_selection'+current_slide_index).val(0);
          }
          $parent_element.find('#laq_advanced_swipe_attempted'+current_slide_index).val('yes');

          var $p = $parent_element.parents('.wpProQuiz_listItem');
          $e.trigger({type: 'questionSolved', values: {item: $p, index: $p.index(), solved: true}});
          
          var new_parent = $parent_element.find('.swipe-wrap');
          var tcount = new_parent.find('.card_parent').length;
          $('#laq_slides_count').html(tcount);
          $parent_element.find('#laq_slides_count').html(tcount);
          // let slides_total_count = $parent_element.find('#laq_slides_total_count').html();
          // $parent_element.find('#laq_slides_count').html(slides_total_count);
          
          if( tcount < 1 ) {
            if( config.mode != 2 ) {
              pluginvar.nextQuestion();
              current_slide_index = 0;
            } else {
              pluginvar.checkQuestion();
            }
          }
          
          if( slides.length > 0 )
            slides[0].style.display = 'block';
          if( slides.length == 0 ) {
            $parent_element.find('.laq_advanced_swipe_questions_slides').css('display', 'none');
          }
          
          items.style = "";
          current_slide_index++;
        });
      }
    }
    
    function dragStart (e) {
      e = e || window.event;
      e.preventDefault();
      posInitial = items.offsetLeft;
      
      if (e.type == 'touchstart') {
        posX1 = e.touches[0].clientX;
      } else {
        posX1 = e.clientX;
        document.onmouseup = dragEnd;
        document.onmousemove = dragAction;
      }
    }

    function dragAction (e) {
      e = e || window.event;
      
      if (e.type == 'touchmove') {
        posX2 = posX1 - e.touches[0].clientX;
        posX1 = e.touches[0].clientX;
      } else {
        posX2 = posX1 - e.clientX;
        posX1 = e.clientX;
      }
      
      items.style.left = (items.offsetLeft - posX2) + "px";
    }
    
    function dragEnd (e) {
      posFinal = items.offsetLeft;
      if (posFinal - posInitial < -threshold) {
        shiftSlide(-1, 'drag', '');
      } else if (posFinal - posInitial > threshold) {
        shiftSlide(1, 'drag', '');
      } else {
        items.style.left = (posInitial) + "px";
      }
      if( slides.length == 0 ) {
        $(items).parent().parent().parent().find('.laq_advanced_swipe_questions_slides').css('display', 'none');
      }
      document.onmouseup = null;
      document.onmousemove = null;
    }
    
    function shiftSlide(dir, action, type) {
      
      if( slides.length > 0 ) {
        items.classList.add('shifting');
        if (!action) { posInitial = items.offsetLeft; }
        $parent_element = $(items).parent().parent();

        $parent_element.find(".laq_advanced_swipe_questions_slides_backup").prepend('<div class="card_parent" data-id="'+$parent_element.find('.card_parent').eq(0).data('id')+'">' + $parent_element.find('.card_parent').eq(0).html()+'</div>');
        var current_swipe_index = $(items).data('id');
        $parent_element.find('.card_parent').eq(0).remove();
        if( dir == 1 ) {
          $parent_element.find('#laq_advanced_swipe_selection'+current_slide_index).val(1);
        } else {
          $parent_element.find('#laq_advanced_swipe_selection'+current_slide_index).val(0);
        }
        $parent_element.find('#laq_advanced_swipe_attempted'+current_slide_index).val('yes');

        var $p = $parent_element.parents('.wpProQuiz_listItem');
        $e.trigger({type: 'questionSolved', values: {item: $p, index: $p.index(), solved: true}});
        
        var new_parent = $parent_element.find('.swipe-wrap');
        var tcount = new_parent.find('.card_parent').length;
        $('#laq_slides_count').html(tcount);
        $parent_element.find('#laq_slides_count').html(tcount);
        // if( $('#laq_slides_count').length > 0 ) {
        //   $('#laq_slides_count').html(tcount);
        // }
        
        if( tcount < 1 ) {
          if( config.mode!=2 ) {
            if( type=='' )
              pluginvar.nextQuestion( );
          } else {
            pluginvar.checkQuestion();
          }
        }
        
        if( slides.length > 0 )
          slides[0].style.display = 'block';
        if( slides.length == 0 ) {
          $parent_element.find('.laq_advanced_swipe_questions_slides').css('display', 'none');
        }
        
        items.style = "";
        current_slide_index++;
      }
    }
    
    function checkIndex (){
      items.classList.remove('shifting');

      if (index == -1) {

        items.style.left = -(slidesLength * slideSize) + "px";
        index = slidesLength - 1;
      }

      if (index == slidesLength) {
        //items.style.left = -(1 * slideSize) + "px";
        index = 0;
      }
      if( slides.length == 0 ) {
        $(items).parent().parent().parent().find('.laq_advanced_swipe_questions_slides').css('display', 'none');
      }
    }
    return {
      shiftSlide: function(dir, action, type) {
        shiftSlide(dir, action, type);
      },
      slides: items.getElementsByClassName('card_parent'),
      slidesLength: slides.length,
    }
  }
})( jQuery );