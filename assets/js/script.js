// Testimonial 2-column slider functionality
let currentSlide2Col = 0
const totalSlides2Col = 3

function showSlide2Col(n) {
  const track = document.querySelector(".testimonial-track-2col")
  const dots = document.querySelectorAll(".dot-2col")

  if (n >= totalSlides2Col) currentSlide2Col = 0
  if (n < 0) currentSlide2Col = totalSlides2Col - 1

  track.style.transform = `translateX(-${currentSlide2Col * 100}%)`

  dots.forEach((dot) => dot.classList.remove("active"))
  if (dots[currentSlide2Col]) {
    dots[currentSlide2Col].classList.add("active")
  }
}

function nextTestimonial2Col() {
  currentSlide2Col++
  showSlide2Col(currentSlide2Col)
}

function prevTestimonial2Col() {
  currentSlide2Col--
  showSlide2Col(currentSlide2Col)
}

function currentTestimonial2Col(n) {
  currentSlide2Col = n - 1
  showSlide2Col(currentSlide2Col)
}

// Auto-slide testimonials every 4 seconds
setInterval(nextTestimonial2Col, 4000)

// Initialize testimonial slider
document.addEventListener("DOMContentLoaded", () => {
  showSlide2Col(0)
})

// Smooth scrolling for navigation links
document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
  anchor.addEventListener("click", function (e) {
    e.preventDefault()
    const target = document.querySelector(this.getAttribute("href"))
    if (target) {
      target.scrollIntoView({
        behavior: "smooth",
        block: "start",
      })
    }
  })
})

// Navbar background change on scroll
window.addEventListener("scroll", () => {
  const navbar = document.querySelector(".navbar")
  if (window.scrollY > 50) {
    navbar.style.backgroundColor = "rgba(255, 255, 255, 0.95)"
    navbar.style.backdropFilter = "blur(10px)"
  } else {
    navbar.style.backgroundColor = "white"
    navbar.style.backdropFilter = "none"
  }
})

// Intersection Observer for fade-in animations
const observerOptions = {
  threshold: 0.1,
  rootMargin: "0px 0px -50px 0px",
}

const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add("visible")
    }
  })
}, observerOptions)

// Add fade-in class to elements and observe them
document.addEventListener("DOMContentLoaded", () => {
  const elementsToAnimate = document.querySelectorAll(".feature-card, .product-card, .testimonial-card")

  elementsToAnimate.forEach((el) => {
    el.classList.add("fade-in")
    observer.observe(el)
  })
})

// Product card interactions
document.addEventListener("DOMContentLoaded", () => {
  const productCards = document.querySelectorAll(".product-card")

  productCards.forEach((card) => {
    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-15px) scale(1.02)"
    })

    card.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0) scale(1)"
    })
  })

  // Product order buttons
  const orderButtons = document.querySelectorAll(".product-card .btn")
  orderButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const productName = this.closest(".product-card").querySelector("h5").textContent
      alert(
        `Terima kasih! Anda akan memesan ${productName}. Silakan hubungi kami di +62 812-3456-7890 untuk melanjutkan pesanan.`,
      )
    })
  })
})

// Mobile menu toggle enhancement
document.addEventListener("DOMContentLoaded", () => {
  const navbarToggler = document.querySelector(".navbar-toggler")
  const navbarCollapse = document.querySelector(".navbar-collapse")

  if (navbarToggler && navbarCollapse) {
    navbarToggler.addEventListener("click", () => {
      setTimeout(() => {
        if (navbarCollapse.classList.contains("show")) {
          document.body.style.overflow = "hidden"
        } else {
          document.body.style.overflow = "auto"
        }
      }, 300)
    })

    // Close mobile menu when clicking on a link
    const navLinks = document.querySelectorAll(".navbar-nav .nav-link")
    navLinks.forEach((link) => {
      link.addEventListener("click", () => {
        if (navbarCollapse.classList.contains("show")) {
          navbarToggler.click()
        }
      })
    })
  }
})

// Parallax effect for hero background elements
window.addEventListener("scroll", () => {
  const scrolled = window.pageYOffset
  const shapes = document.querySelectorAll(".bg-shape")

  shapes.forEach((shape, index) => {
    const speed = 0.5 + index * 0.1
    shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`
  })
})

// Button hover effects
document.addEventListener("DOMContentLoaded", () => {
  const buttons = document.querySelectorAll(".btn")

  buttons.forEach((button) => {
    button.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-2px)"
      this.style.boxShadow = "0 8px 25px rgba(0,0,0,0.15)"
    })

    button.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0)"
      this.style.boxShadow = "none"
    })
  })
})

// Loading animation
window.addEventListener("load", () => {
  document.body.classList.add("loaded")

  // Trigger initial animations
  setTimeout(() => {
    const heroElements = document.querySelectorAll(".hero-content > *")
    heroElements.forEach((el, index) => {
      setTimeout(() => {
        el.style.opacity = "1"
        el.style.transform = "translateY(0)"
      }, index * 200)
    })
  }, 300)
})

// Initialize hero elements for animation
document.addEventListener("DOMContentLoaded", () => {
  const heroElements = document.querySelectorAll(".hero-content > *")
  heroElements.forEach((el) => {
    el.style.opacity = "0"
    el.style.transform = "translateY(30px)"
    el.style.transition = "all 0.6s ease"
  })
})

// Add click handlers for call-to-action buttons - FIXED VERSION
document.addEventListener("DOMContentLoaded", () => {
  // Helper function to check if button text contains specific words
  function hasText(element, searchText) {
    return element.textContent.toLowerCase().includes(searchText.toLowerCase())
  }

  // Get all buttons
  const allButtons = document.querySelectorAll("button")

  // Shop/Order buttons
  allButtons.forEach((button) => {
    if (hasText(button, "Belanja Sekarang") || hasText(button, "Pesan Online") || hasText(button, "Pesan Sekarang")) {
      button.addEventListener("click", (e) => {
        e.preventDefault()
        alert("Sistem pemesanan online segera hadir! Silakan hubungi kami di +62 812-3456-7890 untuk memesan.")
      })
    }
  })

  // Call/Contact buttons
  allButtons.forEach((button) => {
    if (hasText(button, "Hubungi Kami") || hasText(button, "Telepon Pesan")) {
      button.addEventListener("click", (e) => {
        e.preventDefault()
        window.open("tel:+6281234567890", "_self")
      })
    }
  })

  // WhatsApp contact for specific sections
  const whatsappButtons = document.querySelectorAll('a[href*="whatsapp"]')
  whatsappButtons.forEach((button) => {
    button.addEventListener("click", (e) => {
      e.preventDefault()
      const message = encodeURIComponent("Halo Akbar Photocopy, saya ingin bertanya tentang produk dan layanan Anda.")
      window.open(`https://wa.me/6281234567890?text=${message}`, "_blank")
    })
  })
})

// Add smooth scroll behavior for anchor links
document.addEventListener("DOMContentLoaded", () => {
  // Handle navigation menu clicks
  const navLinks = document.querySelectorAll(".navbar-nav .nav-link")
  navLinks.forEach((link) => {
    link.addEventListener("click", (e) => {
      const href = link.getAttribute("href")
      if (href.startsWith("#")) {
        e.preventDefault()
        const targetId = href.substring(1)
        const targetElement = document.getElementById(targetId)
        if (targetElement) {
          targetElement.scrollIntoView({
            behavior: "smooth",
            block: "start"
          })
        }
      }
    })
  })
})

// Enhanced mobile responsiveness
document.addEventListener("DOMContentLoaded", () => {
  // Handle window resize
  let resizeTimer
  window.addEventListener("resize", () => {
    clearTimeout(resizeTimer)
    resizeTimer = setTimeout(() => {
      // Reset any inline styles that might conflict with responsive CSS
      const testimonialTrack = document.querySelector(".testimonial-track-2col")
      if (testimonialTrack) {
        showSlide2Col(currentSlide2Col)
      }
    }, 250)
  })

  // Touch events for mobile slider
  let startX = 0
  let endX = 0

  const testimonialContainer = document.querySelector(".testimonial-container-2col")
  if (testimonialContainer) {
    testimonialContainer.addEventListener("touchstart", (e) => {
      startX = e.touches[0].clientX
    })

    testimonialContainer.addEventListener("touchend", (e) => {
      endX = e.changedTouches[0].clientX
      handleSwipe()
    })

    function handleSwipe() {
      const swipeThreshold = 50
      const diff = startX - endX

      if (Math.abs(diff) > swipeThreshold) {
        if (diff > 0) {
          // Swipe left - next slide
          nextTestimonial2Col()
        } else {
          // Swipe right - previous slide
          prevTestimonial2Col()
        }
      }
    }
  }
})

// Performance optimization - Debounce scroll events
function debounce(func, wait) {
  let timeout
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout)
      func(...args)
    }
    clearTimeout(timeout)
    timeout = setTimeout(later, wait)
  }
}

// Apply debouncing to scroll events
const debouncedParallax = debounce(() => {
  const scrolled = window.pageYOffset
  const shapes = document.querySelectorAll(".bg-shape")

  shapes.forEach((shape, index) => {
    const speed = 0.5 + index * 0.1
    shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`
  })
}, 16) // ~60fps

const debouncedNavbar = debounce(() => {
  const navbar = document.querySelector(".navbar")
  if (window.scrollY > 50) {
    navbar.style.backgroundColor = "rgba(255, 255, 255, 0.95)"
    navbar.style.backdropFilter = "blur(10px)"
  } else {
    navbar.style.backgroundColor = "white"
    navbar.style.backdropFilter = "none"
  }
}, 10)

// Replace the original scroll event listeners
window.removeEventListener("scroll", () => {}) // Remove if exists
window.addEventListener("scroll", debouncedParallax)
window.addEventListener("scroll", debouncedNavbar)

// script untuk ection maps
// Location Section JavaScript Functions
// Location Section JavaScript - Simplified
function openGoogleMaps() {
  const address = "Jl. Pedongkelan Raya, Cengkareng, Jakarta Barat, DKI Jakarta";
  const encodedAddress = encodeURIComponent(address);
  const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodedAddress}`;
  window.open(mapsUrl, '_blank');
}

// Initialize location section when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
  // Add click handler to map overlay
  const mapOverlay = document.querySelector('.map-overlay-content');
  if (mapOverlay) {
      mapOverlay.style.pointerEvents = 'auto';
      mapOverlay.style.cursor = 'pointer';
      mapOverlay.addEventListener('click', openGoogleMaps);
  }
  
  // Add hover effects to legend items
  const legendItems = document.querySelectorAll('.legend-item');
  legendItems.forEach(item => {
      item.addEventListener('mouseenter', function() {
          this.style.backgroundColor = '#f8fafc';
      });
      
      item.addEventListener('mouseleave', function() {
          this.style.backgroundColor = 'white';
      });
  });
  
  // Equal height adjustment for dynamic content
  function adjustEqualHeights() {
      const locationCard = document.querySelector('.location-card');
      const mapContainer = document.querySelector('.map-container');
      
      if (locationCard && mapContainer && window.innerWidth >= 992) {
          // Reset heights
          locationCard.style.minHeight = '';
          mapContainer.style.minHeight = '';
          
          // Get the natural heights
          const cardHeight = locationCard.offsetHeight;
          const mapHeight = mapContainer.offsetHeight;
          
          // Set both to the maximum height
          const maxHeight = Math.max(cardHeight, mapHeight, 500);
          
          locationCard.style.minHeight = maxHeight + 'px';
          mapContainer.style.minHeight = maxHeight + 'px';
          
          const mapWrapper = mapContainer.querySelector('.map-wrapper');
          const mapIframe = mapContainer.querySelector('iframe');
          
          if (mapWrapper && mapIframe) {
              mapWrapper.style.minHeight = maxHeight + 'px';
              mapIframe.style.minHeight = maxHeight + 'px';
          }
      }
  }
  
  // Adjust heights on load
  setTimeout(adjustEqualHeights, 100);
  
  // Adjust heights on window resize
  let resizeTimeout;
  window.addEventListener('resize', function() {
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(adjustEqualHeights, 250);
  });
});

// Optional: Additional function to manually trigger height adjustment
function adjustLocationHeights() {
  const locationCard = document.querySelector('.location-card');
  const mapContainer = document.querySelector('.map-container');
  
  if (locationCard && mapContainer && window.innerWidth >= 992) {
      const cardHeight = locationCard.scrollHeight;
      const mapHeight = mapContainer.scrollHeight;
      const maxHeight = Math.max(cardHeight, mapHeight, 500);
      
      locationCard.style.minHeight = maxHeight + 'px';
      mapContainer.style.minHeight = maxHeight + 'px';
      
      const mapWrapper = mapContainer.querySelector('.map-wrapper');
      const mapIframe = mapContainer.querySelector('iframe');
      
      if (mapWrapper && mapIframe) {
          mapWrapper.style.height = maxHeight + 'px';
          mapIframe.style.height = maxHeight + 'px';
      }
  }
}