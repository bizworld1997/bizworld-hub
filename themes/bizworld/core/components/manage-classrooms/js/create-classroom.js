jQuery(document).ready(function ($) {
  var current_fs, next_fs, previous_fs;
  var animating;
  var school_id, school_name, classroomName, group_type;
  var EducatorIds = [];
  var educator_selection_confirmed = false;

  $("#classroom_program").select2({ width: "300px" });
  $("#classroom_program").one("select2:open", function () {
    $("input.select2-search__field").prop(
      "placeholder",
      MCL_data.choose_classroom_program
    );
  });
  $(".close-btn").click(function () {
    $(".toggle-classroom-educator")
      .removeClass("active")
      .find(".cb-value")
      .prop("checked", false);
    $("#multistepsform-classroom")[0].reset();
    $("fieldset").hide();
    $("#classroom_details_program")
      .show()
      .css({ display: "flex", left: "0%", opacity: 1, transform: "scale(1)" });
    $(
      "#educators_setup .educators-list, #educators_setup .educators-notice, #confirm-educator-selection"
    ).show();
    $("#educators_setup .notice").hide();
    $("#create-classroom").hide();
  });
  function validateFields(fieldset) {
    var isValid = true;
    fieldset.find("input, select").each(function () {
      if (!this.checkValidity()) {
        isValid = false;
        $(this).addClass("invalid");
        $(this)[0].reportValidity();
      } else {
        $(this).removeClass("invalid");
      }
    });
    return isValid;
  }

  $("fieldset#educators_setup")
    .find(".toggle-classroom-educator")
    .on("click", function () {
      var $this = $(this);
      $this.toggleClass("active");
      $this.closest("li.educator").toggleClass("selected");
      $("#confirm-educator-selection").fadeIn();
    });

  $("#confirm-educator-selection").on("click", function () {
    EducatorIds = [];
    $("li.educator.selected").each(function () {
      EducatorIds.push($(this).attr("id"));
    });

    if (EducatorIds.length === 0) {
      $(document).trigger("bb_trigger_toast_message", [
        "",
        "<div>" + MCL_data.no_educator_selected + "</div>",
        "error",
        null,
        true,
      ]);
    } else {
      educator_selection_confirmed = true;
      $.ajax({
        url: ajaxurl,
        data: {
          action: "generate_educator_hidden_fields",
          security: MCL_data.security,
          educator_ids: EducatorIds,
        },
        type: "post",
        dataType: "json",
        success: function (response) {
          if (response.success) {
            $(".purcahse-classroom-btn")
              .find('form.cart input[name="educator_ids"]')
              .val(response.data.educator_ids_string);
            $(document).trigger("bb_trigger_toast_message", [
              "",
              "<div>" + MCL_data.educator_selected + "</div>",
              "success",
              null,
              true,
            ]);
          } else {
            $(document).trigger("bb_trigger_toast_message", [
              "",
              "<div>" + response.data + "</div>",
              "error",
              null,
              true,
            ]);
          }
        },
        error: function (error) {
          console.error("AJAX Error:", error);
        },
      });
    }
  });
  $("#classroom_program").on("change", function () {
    var programName = $("#classroom_program option:selected").text();
    var programInput = $("#selected_program");
    var security = $("#classroom_program").data("security");
    var classroomName = $("#classroom_name").val();
    var school_id = $("#classroom_school").data("school_id");
    var group_type = $("#classroom_program").val();
    if (group_type !== "") {
      $.ajax({
        url: ajaxurl,
        data: {
          action: "generate_purchase_classroom_button",
          security: security,
          payload: "generate_purchase_classroom_button",
          classroom_program: group_type,
          classroom_name: classroomName,
          school_id: school_id,
        },
        type: "post",
        dataType: "json",
        success: function (response) {
          programInput.val(programName).attr("placeholder", programName);
          if (response.html) {
            $("fieldset#educators_setup .purcahse-classroom-btn").html(
              response.html
            );
          }
        },
        error: function (error) {
          console.error("AJAX Error:", error);
        },
      });
    }
  });

  $(".next").click(function () {
    if (animating) return false;
    current_fs = $(this).closest("fieldset");
    next_fs = current_fs.next();

    if (!validateFields(current_fs)) return false;

    if (current_fs.attr("id") === "classroom_details_program") {
      school_id = $("#classroom_school").data("school_id");
      school_name = $("#classroom_school").text();
      classroomName = $("#classroom_name").val();
    }

    animating = true;
    next_fs.show().css("display", "flex");
    current_fs.animate(
      { opacity: 0 },
      {
        step: function (now) {
          var scale = 1 - (1 - now) * 0.2;
          var left = now * 50 + "%";
          var opacity = 1 - now;
          current_fs.css({
            transform: "scale(" + scale + ")",
            position: "absolute",
          });
          next_fs.css({ left: left, opacity: opacity });
        },
        duration: 800,
        complete: function () {
          current_fs.hide();
          animating = false;
        },
        easing: "easeInOutBack",
      }
    );
  });

  $(".previous").click(function () {
    if (animating) return false;
    animating = true;
    current_fs = $(this).closest("fieldset");
    previous_fs = current_fs.prev();

    previous_fs.show().css("display", "flex");
    current_fs.animate(
      { opacity: 0 },
      {
        step: function (now) {
          var scale = 0.8 + (1 - now) * 0.2;
          var left = (1 - now) * 50 + "%";
          var opacity = 1 - now;
          current_fs.css({ left: left });
          previous_fs.css({
            transform: "scale(" + scale + ")",
            opacity: opacity,
          });
        },
        duration: 800,
        complete: function () {
          current_fs.hide();
          animating = false;
        },
        easing: "easeInOutBack",
      }
    );
  });

  $(".create-classroom").click(function () {
    const groupList = document.querySelector("#groups-dir-list");

    if (groupList) {
      console.log("#groups-dir-list is available");
      // Do something here, like load educators
    } else {
      console.log("#groups-dir-list is NOT available");
      // Maybe retry later or show a warning
    }
  });

  $("#submit-create-classroom").click(function (e) {
    e.preventDefault();
    if (!classroomName || !group_type) {
      $(document).trigger("bb_trigger_toast_message", [
        "",
        "<div>" + MCL_data.missing_classroom_data + "</div>",
        "error",
        null,
        true,
      ]);
      return;
    }

    if ($("li.educator").length > 0 && !educator_selection_confirmed) {
      $(document).trigger("bb_trigger_toast_message", [
        "",
        "<div>" + MCL_data.no_educator_selected + "</div>",
        "error",
        null,
        true,
      ]);
      return;
    }

    var security = $(this).data("security");
    var fieldset = $(this).closest("fieldset");

    $(".bzw-preloader").fadeIn();
    fieldset
      .find(".educators-list, .educators-notice, #confirm-educator-selection")
      .hide();
    fieldset.find(".fieldset-footer .button, .previous").hide();
    fieldset.find(".fs-title").text(MCL_data.creating_classroom_header);
    fieldset
      .find(".fs-subtitle")
      .text(MCL_data.classroom_being_created_message);

    $.ajax({
      url: ajaxurl,
      data: {
        action: "create_classroom",
        security: security,
        payload: "create_classroom_payload",
        school_id: school_id,
        school_name: school_name,
        classroomName: classroomName,
        program: group_type,
        EducatorIds: EducatorIds,
      },
      type: "post",
      dataType: "json",
      success: function (result) {
        $(".bzw-preloader").hide();
        var notice = fieldset
          .find(".notice")
          .addClass("success")
          .text(result.classroom_created_success_message);
        var link =
          '<a href="' +
          result.classroom_link +
          '" class="button new_classroom_link" target="_blank">' +
          result.classroom_name +
          '<span class="bb-icon-l bb-icon-external-link"></span></a>';
        notice.after(link).fadeIn();
        $("#create-new-classroom").fadeIn();
      },
      error: function (result) {
        $(".bzw-preloader").hide();
        var errorMsg = result.responseText || MCL_data.error_creating_classroom;
        fieldset
          .find(".fs-title, .fs-subtitle")
          .addClass("error")
          .text(errorMsg);
        fieldset
          .find(".notice")
          .addClass("error")
          .text(MCL_data.choose_different_classroom_name)
          .fadeIn();
        fieldset.find(".previous").fadeIn();
      },
    });
  });

  $("#create-new-classroom").click(function () {
    $("#multistepsform-classroom")[0].reset();
    $("fieldset").hide();
    $("#classroom_details_program")
      .show()
      .css({ display: "flex", left: "0%", opacity: 1, transform: "scale(1)" });
    $(
      "#educators_setup .educators-list, #educators_setup .educators-notice, #confirm-educator-selection"
    ).show();
    $("#educators_setup .notice").hide();
    $(this).hide();
  });
});
