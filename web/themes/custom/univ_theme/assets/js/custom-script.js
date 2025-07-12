// counter
$(document).ready(function () {
  $(".counter").each(function () {
    var $this = $(this),
      countTo = $this.attr("data-count");

    $({ countNum: 0 }).animate(
      {
        countNum: countTo,
      },
      {
        duration: 2000,
        easing: "swing",
        step: function () {
          $this.text(Math.floor(this.countNum) + "+");
        },
        complete: function () {
          $this.text(countTo + "+");
        },
      }
    );
  });
});

// scoller li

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

setInterval(nextCustomSlide, 3000); // Change slide every 3 seconds

if ($(".itemScoller").length !== 0) {
  $(".itemScoller").bootstrapNews({
    newsPerPage: 7,
    autoplay: true,
    pauseOnHover: true,
    navigation: false,
    direction: "up",
    newsTickerInterval: 3000, // speed
    onToDo: function () {},
  });
}

// back to top button

// Show button after scrolling 100px
window.onscroll = function () {
  const btn = document.getElementById("backToTop");
  if (
    document.body.scrollTop > 100 ||
    document.documentElement.scrollTop > 100
  ) {
    btn.style.display = "block";
  } else {
    btn.style.display = "none";
  }
};

// Scroll to top smoothly

function openSearchPopup() {
  document.getElementById("searchPopup").classList.add("active");
}

function closeSearchPopup() {
  document.getElementById("searchPopup").classList.remove("active");
}

//////Latest News/////

$(document).ready(function () {
  $(".news_box").owlCarousel({
    loop: true,
    margin: 20,
    autoplay: true,
    autoplayTimeout: 3000,
    autoplayHoverPause: true,
    dots: false, // <<< Disable bullets
    responsive: {
      0: {
        items: 1,
      },
      576: {
        items: 2,
      },
      768: {
        items: 3,
      },
      992: {
        items: 3,
      },
      1200: {
        items: 4,
      },
    },
  });
});

$(document).ready(function () {
  $(".event_box").owlCarousel({
    loop: true,
    margin: 20,
    autoplay: true,
    autoplayTimeout: 3000, // 3 seconds
    autoplayHoverPause: true,
    dots: false,
    responsive: {
      0: {
        items: 1,
      },
      576: {
        items: 2,
      },
      768: {
        items: 3,
      },
      992: {
        items: 3,
      },
      1024: {
        items: 4,
      },
    },
  });
});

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
