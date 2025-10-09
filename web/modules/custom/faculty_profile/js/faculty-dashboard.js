/**
 * @file
 * Faculty Dashboard JavaScript behaviors.
 */

(function ($, Drupal) {
  "use strict";

  /**
   * Faculty dashboard behaviors.
   */
  Drupal.behaviors.facultyDashboard = {
    attach: function (context, settings) {
      // Add confirmation for profile deletion
      $('.faculty-profile-actions a[href*="delete"]', context)
        .once("faculty-delete-confirm")
        .on("click", function (e) {
          if (
            !confirm(
              Drupal.t(
                "Are you sure you want to delete your faculty profile? This action cannot be undone."
              )
            )
          ) {
            e.preventDefault();
          }
        });

      // Add auto-save warning for long forms
      $("form.node-faculty-form", context)
        .once("faculty-auto-save")
        .each(function () {
          let form = $(this);
          let changed = false;

          form.find("input, textarea, select").on("change", function () {
            changed = true;
          });

          $(window).on("beforeunload", function () {
            if (changed) {
              return Drupal.t(
                "You have unsaved changes. Are you sure you want to leave?"
              );
            }
          });

          form.on("submit", function () {
            changed = false;
          });
        });
    },
  };
})(jQuery, Drupal);
