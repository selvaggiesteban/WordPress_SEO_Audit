/**
 * SEO Article Generator - Article Creation Form JS
 */
(function ($) {
  "use strict";

  // Predefined prompt click handler
  $(document).on("click", ".sag-prompt-btn", function (e) {
    e.preventDefault();
    var prompt = $(this).data("prompt");
    var $textarea = $("#sag-custom-prompt");
    var current = $textarea.val();
    if (current) {
      $textarea.val(current + "\n\n" + prompt);
    } else {
      $textarea.val(prompt);
    }
    $textarea.focus();
    SAG.notify(sagData.strings.promptAdded || "Prompt added!", "success");
  });

  // Toggle AI images vs upload (delegated)
  $(document).on("change", "#sag-generate-images", function () {
    if ($(this).is(":checked")) {
      $("#sag-ai-images-options").show();
      $("#sag-upload-images-area").hide();
    } else {
      $("#sag-ai-images-options").hide();
      $("#sag-upload-images-area").show();
    }
  });

  // Toggle featured image manual upload visibility based on AI generation toggle
  // Fix #5: Hide manual featured image upload when "Generate featured image with AI" is on
  $(document).on("change", "#sag-generate-featured", function () {
    if ($(this).is(":checked")) {
      $("#sag-featured-image-manual").hide();
      // Clear any previously selected manual featured image
      $("#sag-featured-image-id").val("");
      $("#sag-featured-preview").hide();
      $("#sag-featured-preview-img").attr("src", "");
    } else {
      $("#sag-featured-image-manual").show();
    }
  });

  // Initialize featured image visibility on page load
  $(document).ready(function () {
    if ($("#sag-generate-featured").is(":checked")) {
      $("#sag-featured-image-manual").hide();
    }
  });

  // Toggle scheduled publishing
  $(document).on("change", "#sag-schedule-toggle", function () {
    if ($(this).is(":checked")) {
      $("#sag-schedule-options").slideDown(200);
      // Default to tomorrow
      if (!$("#sag-schedule-date").val()) {
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        $("#sag-schedule-date").val(tomorrow.toISOString().split("T")[0]);
      }
    } else {
      $("#sag-schedule-options").slideUp(200);
    }
  });

  // Upload zone interaction (delegated to fix Issue 5)
  $(document).on("click", "#sag-upload-dropzone", function (e) {
    if (e.target.tagName !== "INPUT") {
      $("#sag-file-upload").trigger("click");
    }
  });

  $(document).on("dragover", "#sag-upload-dropzone", function (e) {
    e.preventDefault();
    $(this).addClass("dragover");
  });

  $(document).on("dragleave", "#sag-upload-dropzone", function (e) {
    e.preventDefault();
    $(this).removeClass("dragover");
  });

  $(document).on("drop", "#sag-upload-dropzone", function (e) {
    e.preventDefault();
    $(this).removeClass("dragover");
    var files = e.originalEvent.dataTransfer.files;
    handleFiles(files);
  });

  $(document).on("change", "#sag-file-upload", function () {
    handleFiles(this.files);
  });

  // Track uploaded files globally
  window.sagUploadedFiles = [];

  function handleFiles(files) {
    var $preview = $("#sag-uploaded-preview");
    for (var i = 0; i < files.length && i < 3; i++) {
      var file = files[i];
      if (!file.type.startsWith("image/")) continue;

      window.sagUploadedFiles.push(file);
      var fileIndex = window.sagUploadedFiles.length - 1;

      var reader = new FileReader();
      reader.onload = (function (idx) {
        return function (e) {
          // Fix #1: Use thumbnail container + Fix #3: Add alt text input
          var $img = $(
            '<div class="sag-upload-thumb" data-file-index="' +
              idx +
              '">' +
              '<img src="' +
              e.target.result +
              '">' +
              '<button type="button" class="sag-remove-upload">×</button>' +
              '<div class="sag-thumb-alt"><input type="text" class="sag-upload-alt" data-file-index="' +
              idx +
              '" placeholder="Alt text..." /></div>' +
              "</div>",
          );
          $preview.append($img);
          $preview.show();
        };
      })(fileIndex);
      reader.readAsDataURL(file);
    }
  }

  $(document).on("click", ".sag-remove-upload", function () {
    var $thumb = $(this).parent();
    var idx = $thumb.data("file-index");
    if (idx !== undefined) {
      window.sagUploadedFiles[idx] = null;
    }
    $thumb.remove();
  });

  // Featured Image — WordPress Media Library
  $(document).on("click", "#sag-upload-featured-btn", function (e) {
    e.preventDefault();
    var frame = wp.media({
      title: sagData.strings.chooseFeaturedImage || "Choose Featured Image",
      button: {
        text: sagData.strings.useFeaturedImage || "Use as featured image",
      },
      multiple: false,
      library: { type: "image" },
    });
    frame.on("select", function () {
      var attachment = frame.state().get("selection").first().toJSON();
      $("#sag-featured-image-id").val(attachment.id);
      $("#sag-featured-preview-img").attr(
        "src",
        attachment.sizes && attachment.sizes.thumbnail
          ? attachment.sizes.thumbnail.url
          : attachment.url,
      );
      $("#sag-featured-preview").show();
    });
    frame.open();
  });

  $(document).on("click", "#sag-remove-featured", function (e) {
    e.preventDefault();
    $("#sag-featured-image-id").val("");
    $("#sag-featured-preview").hide();
    $("#sag-featured-preview-img").attr("src", "");
  });

  // Form submission - Generate article
  $(document).on("submit", "#sag-article-form", function (e) {
    e.preventDefault();

    var focusKeyword = $("#sag-focus-keyword").val().trim();
    if (!focusKeyword) {
      SAG.notify(
        sagData.strings.noKeyword || "Focus keyword is required",
        "error",
      );
      return;
    }

    if (!confirm(sagData.strings.confirmGenerate || "Generate article?"))
      return;

    var $btn = $("#sag-generate-btn");
    var $progress = $("#sag-progress");
    var $result = $("#sag-result");

    // Disable button and show progress
    $btn
      .prop("disabled", true)
      .html(
        '<span class="sag-spinner"></span> ' +
          (sagData.strings.generating || "Generating..."),
      );
    $progress.addClass("active");
    $result.removeClass("active");

    // Animate progress bar
    var progressSteps = [
      {
        pct: 10,
        text:
          "🔍 " +
          (sagData.strings.progressResearch || "Researching keywords..."),
      },
      {
        pct: 25,
        text:
          "🔗 " +
          (sagData.strings.progressLinks || "Analyzing internal links..."),
      },
      {
        pct: 40,
        text: "✍️ " + (sagData.strings.progressWriting || "Writing article..."),
      },
      {
        pct: 55,
        text:
          "📊 " + (sagData.strings.progressSeo || "Generating SEO metadata..."),
      },
      {
        pct: 70,
        text: "🎨 " + (sagData.strings.progressImages || "Creating images..."),
      },
      {
        pct: 85,
        text:
          "🖼️ " +
          (sagData.strings.progressOptimize || "Optimizing images to WebP..."),
      },
      {
        pct: 95,
        text: "💾 " + (sagData.strings.progressSaving || "Saving post..."),
      },
    ];
    var stepIndex = 0;
    var progressInterval = setInterval(function () {
      if (stepIndex < progressSteps.length) {
        var step = progressSteps[stepIndex];
        $("#sag-progress-bar").css("width", step.pct + "%");
        $("#sag-progress-text").text(step.text);
        stepIndex++;
      }
    }, 8000);

    // Fix #2 & #3: Use FormData to send uploaded files with alt texts
    var formData = new FormData();
    formData.append("action", "sag_generate_article");
    formData.append("nonce", sagData.nonce);
    formData.append("language", $("#sag-language").val());
    formData.append("article_type", $("#sag-article-type").val());
    formData.append("tone", $("#sag-tone").val());
    formData.append("audience", $("#sag-audience").val());
    formData.append("target_words", $("#sag-target-words").val());
    formData.append("focus_keyword", focusKeyword);
    formData.append("secondary_keywords", $("#sag-secondary-keywords").val());
    formData.append("custom_prompt", $("#sag-custom-prompt").val());
    formData.append(
      "generate_images",
      $("#sag-generate-images").is(":checked") ? 1 : 0,
    );
    formData.append("num_images", $("#sag-num-images").val());
    formData.append(
      "generate_featured",
      $("#sag-generate-featured").is(":checked") ? 1 : 0,
    );
    formData.append("post_status", $("#sag-post-status").val());
    formData.append("post_category", $("#sag-category").val());
    formData.append("post_author", $("#sag-author").val());
    formData.append("post_format", $("#sag-post-format").val());
    formData.append("seo_plugin", $("#sag-seo-plugin").val());
    formData.append("internal_links", $("#sag-internal-links").val());
    formData.append("external_links", $("#sag-external-links").val());
    formData.append("featured_image_id", $("#sag-featured-image-id").val());

    // Scheduled publishing (Fix #4)
    if ($("#sag-schedule-toggle").is(":checked")) {
      var schedDate = $("#sag-schedule-date").val();
      var schedTime = $("#sag-schedule-time").val();
      if (schedDate) {
        formData.append("schedule_date", schedDate);
        formData.append("schedule_time", schedTime || "09:00");
      }
    }

    // Append manually uploaded images with their alt texts
    var uploadedCount = 0;
    if (window.sagUploadedFiles && !$("#sag-generate-images").is(":checked")) {
      for (var fi = 0; fi < window.sagUploadedFiles.length; fi++) {
        if (window.sagUploadedFiles[fi]) {
          formData.append("uploaded_images[]", window.sagUploadedFiles[fi]);
          // Get the alt text for this file
          var altText =
            $('.sag-upload-alt[data-file-index="' + fi + '"]').val() || "";
          formData.append("uploaded_images_alt[]", altText);
          uploadedCount++;
        }
      }
    }

    $.ajax({
      url: sagData.ajaxUrl,
      type: "POST",
      data: formData,
      processData: false, // Required for FormData
      contentType: false, // Required for FormData
      timeout: 300000, // 5 minutes
      success: function (response) {
        clearInterval(progressInterval);
        $("#sag-progress-bar").css("width", "100%");
        $("#sag-progress-text").text("✅ " + (sagData.strings.done || "Done!"));

        setTimeout(function () {
          $progress.removeClass("active");
          $btn
            .prop("disabled", false)
            .html(
              '<span class="dashicons dashicons-superhero"></span> ' +
                (sagData.strings.generateArticle || "Generate Article"),
            );

          if (response.success && response.data) {
            var data = response.data;
            $result.addClass("active");
            $("#sag-result-message").html(
              '<span class="dashicons dashicons-yes-alt"></span> ' +
                "<div><strong>" +
                data.message +
                "</strong>" +
                "<br><small>SEO: " +
                (data.seo_plugin || "none") +
                " | Elementor: " +
                (data.elementor ? "Yes" : "No") +
                "</small></div>",
            );
            $("#sag-result-edit").attr("href", data.edit_url);
            $("#sag-result-view").attr("href", data.view_url);
            SAG.notify(data.message, "success");
          } else {
            // Fix #4: Properly extract error message, avoid [object Object]
            var errorMsg = "Unknown error";
            if (response.data) {
              if (typeof response.data === "string") {
                errorMsg = response.data;
              } else if (response.data.message) {
                errorMsg = response.data.message;
              } else if (response.data.error) {
                errorMsg = response.data.error;
              } else {
                errorMsg = JSON.stringify(response.data);
              }
            }
            SAG.notify(errorMsg, "error");
          }
        }, 1000);
      },
      error: function (xhr) {
        clearInterval(progressInterval);
        $progress.removeClass("active");
        $btn
          .prop("disabled", false)
          .html(
            '<span class="dashicons dashicons-superhero"></span> ' +
              (sagData.strings.generateArticle || "Generate Article"),
          );
        var errMsg = sagData.strings.connectionError || "Connection error";
        try {
          var resp = JSON.parse(xhr.responseText);
          if (resp.data && resp.data.message) {
            errMsg = resp.data.message;
          } else if (resp.data && typeof resp.data === "string") {
            errMsg = resp.data;
          }
        } catch (e) {
          errMsg += ": " + xhr.statusText;
        }
        SAG.notify(errMsg, "error");
      },
    });
  });
})(jQuery);
