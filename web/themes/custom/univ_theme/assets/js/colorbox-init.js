/**
 * Colorbox initialization for gallery images
 */

(function (Drupal, $) {
  'use strict';

  // Colorbox expects $.isFunction in newer jQuery versions.
  if (typeof $.isFunction !== 'function') {
    $.isFunction = function (obj) {
      return typeof obj === 'function';
    };
  }

  /**
   * Initialize Colorbox for gallery images
   */
  Drupal.behaviors.colorboxInit = {
    attach: function (context, settings) {
      // Check if colorbox is available
      if (typeof $.colorbox === 'undefined') {
        console.log('Colorbox jQuery plugin not available');
        return;
      }

      console.log('Initializing Colorbox...');

      // Target all image links in gallery view
      $('.view-gallery a', context).each(function() {
        var $link = $(this);
        var href = $link.attr('href');
        
        // Check if it's an image link and not already processed
        if (href && (href.match(/\.(jpg|jpeg|png|gif)(\?.*)?$/i)) && !$link.hasClass('colorbox-processed')) {
          console.log('Processing image link:', href);
          
          $link.addClass('colorbox-processed').colorbox({
            rel: 'gallery-group',
            maxWidth: '95%',
            maxHeight: '95%',
            current: '{current} of {total}',
            previous: '← Previous',
            next: 'Next →',
            close: '× Close',
            opacity: 0.85,
            transition: 'elastic',
            speed: 300,
            scalePhotos: true,
            scrolling: false,
            onOpen: function() {
              console.log('Colorbox opening...');
            },
            onComplete: function() {
              console.log('Colorbox loaded image');
            }
          });

          // Prevent default link behavior
          $link.on('click.colorbox-prevent', function(e) {
            e.preventDefault();
            $(this).colorbox();
          });
        }
      });

      // Also try to find images that might be nested differently
      $('.view-gallery img', context).each(function() {
        var $img = $(this);
        var $parentLink = $img.closest('a');
        
        if ($parentLink.length && !$parentLink.hasClass('colorbox-processed')) {
          var href = $parentLink.attr('href');
          if (href && href.match(/\.(jpg|jpeg|png|gif)(\?.*)?$/i)) {
            console.log('Processing nested image link:', href);
            
            $parentLink.addClass('colorbox-processed').colorbox({
              rel: 'gallery-nested',
              maxWidth: '95%',
              maxHeight: '95%',
              current: '{current} of {total}',
              previous: '← Previous',
              next: 'Next →',
              close: '× Close',
              opacity: 0.85,
              transition: 'elastic',
              speed: 300,
              scalePhotos: true,
              scrolling: false
            });

            $parentLink.on('click.colorbox-prevent', function(e) {
              e.preventDefault();
              $(this).colorbox();
            });
          }
        }
      });
    }
  };

})(Drupal, jQuery);
