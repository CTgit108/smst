(function ($, Drupal) {
  "use strict";

  // Search popup functionality
  window.openSearchPopup = function () {
    $("#searchPopup").addClass("active");
    $("#searchInput").focus();
    $("body").addClass("search-popup-open");
  };

  window.closeSearchPopup = function () {
    $("#searchPopup").removeClass("active");
    $("body").removeClass("search-popup-open");
  };

  window.clearSearch = function () {
    $("#searchInput").val("").focus();
    $("#searchSuggestions").hide();
  };

  Drupal.behaviors.headerBlock = {
    attach: function (context, settings) {
      // Close search popup when clicking outside
      $(document).on("click", ".popup-overlay", function (e) {
        closeSearchPopup();
      });

      // Close search popup with Escape key
      $(document).on("keydown", function (e) {
        if (e.key === "Escape") {
          closeSearchPopup();
        }
      });

      // Enhanced search input handling
      $("#searchInput", context).on("input", function () {
        var searchTerm = $(this).val();
        if (searchTerm.length >= 2) {
          // Show suggestions (placeholder for future AJAX implementation)
          $("#searchSuggestions").show();
        } else {
          $("#searchSuggestions").hide();
        }
      });

      // Handle search form submission
      $("#searchForm", context).on("submit", function (e) {
        var searchTerm = $("#searchInput").val().trim();
        if (searchTerm) {
          // Close the popup before submitting
          closeSearchPopup();
          // Let the form submit naturally to /search/node with keys parameter
          return true;
        } else {
          e.preventDefault();
          $("#searchInput").focus();
          return false;
        }
      });

      // Handle inline search form on search results page
      $(".search-form-inline", context).on("submit", function (e) {
        var searchTerm = $(".search-input-inline").val().trim();
        if (!searchTerm) {
          e.preventDefault();
          $(".search-input-inline").focus();
        }
      });

      // Search input focus effects
      $(".search_input, .search-input-inline", context)
        .on("focus", function () {
          $(this)
            .closest(".search-input-wrapper, .search-input-group")
            .addClass("focused");
        })
        .on("blur", function () {
          $(this)
            .closest(".search-input-wrapper, .search-input-group")
            .removeClass("focused");
        });

      // Search suggestions interaction
      $(document).on("click", ".suggestion-item", function () {
        var suggestionText = $(this).find("span").text();
        $("#searchInput").val(suggestionText);
        $("#searchForm").submit();
      });

      // Mobile menu toggle (if needed)
      $(".nav-toggle", context).on("click", function () {
        $(".nav-menus-wrapper").toggleClass("mobile-open");
      });
    },
  };
})(jQuery, Drupal);
