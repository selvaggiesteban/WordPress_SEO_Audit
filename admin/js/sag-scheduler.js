/**
 * SEO Article Generator - Scheduler (Autopilot) JS
 */
(function ($) {
  "use strict";

  // Save schedule
  $(document).on("click", "#sag-save-schedule-btn", function () {
    var $btn = $(this);
    $btn
      .prop("disabled", true)
      .html('<span class="sag-spinner"></span> ' + sagData.strings.saving);

    // Collect schedule data
    var schedule = {};
    $("#sag-schedule-table tbody tr").each(function () {
      var day = $(this).data("day");
      var active = $(this).find(".sag-day-active").is(":checked");
      if (active) {
        schedule[day] = [
          {
            hour: parseInt($(this).find(".sag-hour-select").val()),
            keyword: $(this).find(".sag-day-keyword").val().trim(),
          },
        ];
      }
    });

    // Collect defaults
    var keywords = $("#sag-ap-keywords")
      .val()
      .trim()
      .split("\n")
      .filter(function (k) {
        return k.trim();
      });
    var defaults = {
      language: $("#sag-ap-language").val(),
      article_type: $("#sag-ap-type").val(),
      tone: $("#sag-ap-tone").val(),
      audience: $("#sag-ap-audience").val(),
      post_status: $("#sag-ap-status").val(),
      post_category: $("#sag-ap-category").val(),
      content_focus: $("#sag-ap-content-focus").val().trim(),
      generate_images: $("#sag-ap-gen-images").is(":checked"),
      num_images: parseInt($("#sag-ap-num-images").val()),
      generate_featured: $("#sag-ap-gen-featured").is(":checked"),
      internal_links: parseInt($("#sag-ap-internal-links").val()),
      external_links: parseInt($("#sag-ap-external-links").val()),
      keywords: keywords,
    };

    var enabled = $("#sag-autopilot-enabled").is(":checked");

    SAG.ajax(
      "sag_save_schedule",
      {
        schedule: JSON.stringify(schedule),
        defaults: JSON.stringify(defaults),
        enabled: enabled ? 1 : 0,
      },
      function (res) {
        $btn
          .prop("disabled", false)
          .html(
            '<span class="dashicons dashicons-saved"></span> ' +
              "Save Schedule",
          );
        if (res.success || (res.data && res.data.success)) {
          SAG.notify(
            res.data ? res.data.message : sagData.strings.saved,
            "success",
          );
        } else {
          SAG.notify(res.data ? res.data.error : "Save failed", "error");
        }
      },
    );
  });

  // Toggle day enable/disable visual
  $(document).on("change", ".sag-day-active", function () {
    var $row = $(this).closest("tr");
    if ($(this).is(":checked")) {
      $row
        .find(".sag-hour-select, .sag-day-keyword")
        .prop("disabled", false)
        .css("opacity", 1);
    } else {
      $row
        .find(".sag-hour-select, .sag-day-keyword")
        .prop("disabled", true)
        .css("opacity", 0.4);
    }
  });

  // Initialize disabled state
  $(".sag-day-active").each(function () {
    $(this).trigger("change");
  });
})(jQuery);
