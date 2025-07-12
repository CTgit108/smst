(function ($, Drupal) {
  "use strict";

  // Search popup functionality
  window.openSearchPopup = function () {
    $("#searchPopup").addClass("active");
    $(".search_input").focus();
  };

  window.closeSearchPopup = function () {
    $("#searchPopup").removeClass("active");
  };

  Drupal.behaviors.headerBlock = {
    attach: function (context, settings) {
      // Close search popup when clicking outside
      $(document).on("click", ".search-popup", function (e) {
        if (e.target === this) {
          closeSearchPopup();
        }
      });

      // Close search popup with Escape key
      $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
          closeSearchPopup();
        }
      });

      // Handle search form submission
      $(".search_input", context).on("keypress", function (e) {
        if (e.which === 13) {
          // Enter key
          var searchTerm = $(this).val();
          if (searchTerm.trim()) {
            // Redirect to search page (adjust URL as needed)
            window.location.href =
              "/search?query=" + encodeURIComponent(searchTerm);
          }
        }
      });

      // Handle search button click
      $(".know_more", context).on("click", function (e) {
        e.preventDefault();
        var searchTerm = $(".search_input").val();
        if (searchTerm.trim()) {
          // Redirect to search page (adjust URL as needed)
          window.location.href =
            "/search?query=" + encodeURIComponent(searchTerm);
        }
      });

      // Mobile menu toggle (if needed)
      $(".nav-toggle", context).on("click", function () {
        $(".nav-menus-wrapper").toggleClass("mobile-open");
      });
    },
  };
})(jQuery, Drupal);
