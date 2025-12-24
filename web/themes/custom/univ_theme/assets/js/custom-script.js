// counter - Modern JavaScript with Intersection Observer
(function (Drupal, drupalSettings) {
  "use strict";

  function animateCounter(element) {
    const countTo = parseInt(element.getAttribute("data-count"));
    const duration = 2000; // 2 seconds
    const start = performance.now();

    function updateCount(currentTime) {
      const elapsed = currentTime - start;
      const progress = Math.min(elapsed / duration, 1);

      // Easing function (similar to jQuery's swing)
      const easeOut = 1 - Math.pow(1 - progress, 2);
      const currentCount = Math.floor(easeOut * countTo);

      element.textContent = currentCount + "+";

      if (progress < 1) {
        requestAnimationFrame(updateCount);
      } else {
        element.textContent = countTo + "+";
      }
    }

    requestAnimationFrame(updateCount);
  }

  // Use Intersection Observer for better performance
  function initCounters() {
    const counters = document.querySelectorAll(".counter");

    if (counters.length === 0) return;

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (
            entry.isIntersecting &&
            !entry.target.classList.contains("animated")
          ) {
            entry.target.classList.add("animated");
            animateCounter(entry.target);
            observer.unobserve(entry.target);
          }
        });
      },
      {
        threshold: 0.5,
      }
    );

    counters.forEach((counter) => {
      observer.observe(counter);
    });
  }

  // Drupal behaviors pattern
  Drupal.behaviors.statsCounter = {
    attach: function (context, settings) {
      initCounters();
    },
  };
})(Drupal, drupalSettings);

// Research areas - only left side images slide
let currentCustomSlide = 0;
const customSlides = document.querySelectorAll(".custom-slide");

function showCustomSlide(index) {
  customSlides.forEach((slide, i) => {
    slide.classList.remove("custom-active");
    if (i === index) slide.classList.add("custom-active");
  });
}

function nextCustomSlide() {
  currentCustomSlide = (currentCustomSlide + 1) % customSlides.length;
  showCustomSlide(currentCustomSlide);
}

// Auto-slide only the research area images every 3 seconds
if (customSlides.length > 0) {
  setInterval(nextCustomSlide, 3000);
}

// Research areas list - static display (no auto-scrolling)
// List items remain visible, only "Know More" button for navigation

// back to top button

// Show button after scrolling 100px
window.onscroll = function () {
  const btn = document.getElementById("backToTop");
  if (btn && (
    document.body.scrollTop > 100 ||
    document.documentElement.scrollTop > 100
  )) {
    btn.style.display = "block";
  } else if (btn) {
    btn.style.display = "none";
  }
};

// Scroll to top smoothly
document.addEventListener("DOMContentLoaded", function() {
  const backToTopBtn = document.getElementById("backToTop");
  if (backToTopBtn) {
    backToTopBtn.addEventListener("click", function() {
      window.scrollTo({
        top: 0,
        behavior: "smooth"
      });
    });
  }
});

function openSearchPopup() {
  document.getElementById("searchPopup").classList.add("active");
}

function closeSearchPopup() {
  document.getElementById("searchPopup").classList.remove("active");
}

// Carousel functionality removed as requested

// show more show less
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".readmore").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const item = btn.closest(".items");
      item.classList.toggle("expanded");
      btn.textContent = item.classList.contains("expanded")
        ? "Show Less"
        : "Read More";
    });
  });
});
// show more show less
