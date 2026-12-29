/**
 * SEO Article Generator - Main Admin JS
 */
(function ($) {
  "use strict";

  window.SAG = {
    /**
     * Show a notification
     */
    notify: function (message, type) {
      type = type || "info";
      var $alert = $(
        '<div class="sag-alert sag-alert-' +
          type +
          '">' +
          '<span class="dashicons dashicons-' +
          (type === "error"
            ? "warning"
            : type === "success"
              ? "yes-alt"
              : "info") +
          '"></span>' +
          "<span>" +
          message +
          "</span>" +
          "</div>",
      );
      $alert.hide().prependTo(".sag-wrap").slideDown(200);
      setTimeout(function () {
        $alert.slideUp(200, function () {
          $(this).remove();
        });
      }, 5000);
    },

    /**
     * AJAX helper
     */
    ajax: function (action, data, callback) {
      data = data || {};
      data.action = action;
      data.nonce = sagData.nonce;

      $.ajax({
        url: sagData.ajaxUrl,
        type: "POST",
        data: data,
        success: function (response) {
          if (callback) callback(response);
        },
        error: function (xhr) {
          SAG.notify(sagData.strings.error + ": " + xhr.statusText, "error");
        },
      });
    },
  };

  // Settings page: Activate license
  $(document).on("click", "#sag-activate-btn", function () {
    var key = $("#sag-license-input").val().trim();
    if (!key) {
      SAG.notify(sagData.strings.enterLicenseKey, "error");
      return;
    }

    var $btn = $(this);
    $btn.prop("disabled", true).html('<span class="sag-spinner"></span>');

    SAG.ajax("sag_activate_license", { license_key: key }, function (res) {
      $btn.prop("disabled", false).text(sagData.strings.saved);
      if (res.success) {
        SAG.notify(
          res.data ? res.data.message : sagData.strings.licenseActivated,
          "success",
        );
        setTimeout(function () {
          location.reload();
        }, 1500);
      } else {
        SAG.notify(
          res.data ? res.data.error : sagData.strings.activationFailed,
          "error",
        );
        $btn.text(sagData.strings.activate);
      }
    });
  });

  // Settings page: Register free
  $(document).on("click", "#sag-register-free-btn", function () {
    var email = $("#sag-free-email").val().trim();
    if (!email || email.indexOf("@") === -1) {
      SAG.notify(sagData.strings.enterValidEmail, "error");
      return;
    }

    var $btn = $(this);
    $btn.prop("disabled", true).html('<span class="sag-spinner"></span>');

    SAG.ajax("sag_register_free", { email: email }, function (res) {
      $btn.prop("disabled", false);
      if (res.success || (res.data && res.data.success)) {
        SAG.notify(sagData.strings.freeTrialActivated, "success");
        setTimeout(function () {
          location.reload();
        }, 1500);
      } else {
        SAG.notify(
          res.data ? res.data.error : sagData.strings.registrationFailed,
          "error",
        );
        $btn.text(sagData.strings.getFreeTrial);
      }
    });
  });
})(jQuery);
