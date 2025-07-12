(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.headerBlockAdmin = {
    attach: function (context, settings) {
      // Add admin styling class
      $(".block-complete-header-block", context).addClass("header-block-admin");

      // Prevent multiple clicks on add/remove buttons
      $('input[value*="Add"], input[value*="Remove"]', context)
        .once("ajax-click-protection")
        .on("click", function () {
          var $button = $(this);
          if ($button.hasClass("ajax-processing")) {
            return false;
          }
          $button.addClass("ajax-processing").prop("disabled", true);

          // Re-enable button after AJAX completes
          setTimeout(function () {
            $button.removeClass("ajax-processing").prop("disabled", false);
          }, 2000);
        });

      // Auto-update icon field when platform/type changes
      $('select[name*="[platform]"], select[name*="[type]"]', context).on(
        "change",
        function () {
          var $select = $(this);
          var $row = $select.closest("tr");
          var $iconField = $row.find('input[name*="[icon]"]');

          // Get the selected option's data-icon attribute if available
          var selectedOption = $select.find("option:selected");
          if (selectedOption.length && $iconField.length) {
            // This will be handled by AJAX, but we can add client-side feedback
            $iconField.addClass("updating");
            setTimeout(function () {
              $iconField.removeClass("updating");
            }, 1000);
          }
        }
      );

      // Expand social media and contact sections by default
      $(".fieldset-legend", context).each(function () {
        var $legend = $(this);
        var text = $legend.text().trim();
        if (text === "Social Media Links" || text === "Contact Information") {
          var $fieldset = $legend.closest(".fieldset");
          $fieldset.removeClass("collapsed");
          $fieldset.find(".fieldset-wrapper").show();
        }
      });
    },
  };
})(jQuery, Drupal);
