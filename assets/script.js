// ===== THEME MANAGEMENT =====
const initTheme = () => {
  const savedTheme = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', savedTheme);
  
  const toggleButtons = document.querySelectorAll('[id^="themeToggle"]');
  toggleButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const currentTheme = document.documentElement.getAttribute('data-theme');
      const newTheme = currentTheme === 'light' ? 'dark' : 'light';
      
      document.documentElement.setAttribute('data-theme', newTheme);
      localStorage.setItem('theme', newTheme);
      
      // Animate theme transition
      document.body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
      
      // Add ripple effect to button
      createRipple(btn);
    });
  });
};

// ===== RIPPLE EFFECT =====
const createRipple = (button) => {
  const ripple = document.createElement('span');
  ripple.style.position = 'absolute';
  ripple.style.borderRadius = '50%';
  ripple.style.background = 'rgba(255, 255, 255, 0.6)';
  ripple.style.width = '20px';
  ripple.style.height = '20px';
  ripple.style.animation = 'ripple 0.6s ease-out';
  ripple.style.pointerEvents = 'none';
  
  const rect = button.getBoundingClientRect();
  ripple.style.left = '50%';
  ripple.style.top = '50%';
  ripple.style.transform = 'translate(-50%, -50%)';
  
  button.style.position = 'relative';
  button.style.overflow = 'hidden';
  button.appendChild(ripple);
  
  setTimeout(() => ripple.remove(), 600);
};

// Add ripple CSS animation if not exists
if (!document.querySelector('#ripple-animation')) {
  const style = document.createElement('style');
  style.id = 'ripple-animation';
  style.textContent = `
    @keyframes ripple {
      to {
        width: 200px;
        height: 200px;
        opacity: 0;
      }
    }
  `;
  document.head.appendChild(style);
}

// Add ripple to all buttons
document.addEventListener('DOMContentLoaded', () => {
  const buttons = document.querySelectorAll('.btn');
  buttons.forEach(btn => {
    btn.addEventListener('click', (e) => {
      if (!btn.querySelector('span[style*="ripple"]')) {
        createRipple(btn);
      }
    });
  });
});

// ===== RENTAL COST CALCULATOR =====
const initRentalCalculator = () => {
  const form = document.getElementById('rentForm');
  if (!form) return;
  
  const itemSelect = document.getElementById('item_id');
  const startDate = document.getElementById('start_date');
  const endDate = document.getElementById('end_date');
  const quantityInput = document.getElementById('quantity');
  const previewDays = document.getElementById('previewDays');
  const previewRate = document.getElementById('previewRate');
  const previewCost = document.getElementById('previewCost');
  const previewQty = document.getElementById('previewQty');
  
  // Set minimum date to today
  const today = new Date().toISOString().split('T')[0];
  if (startDate) startDate.min = today;
  if (endDate) endDate.min = today;
  
  const calculateCost = () => {
    const selectedOption = itemSelect?.options[itemSelect.selectedIndex];
    const rate = parseFloat(selectedOption?.dataset.rate || 0);
    const quantity = parseInt(quantityInput?.value || 1);
    
    const start = startDate?.value ? new Date(startDate.value) : null;
    const end = endDate?.value ? new Date(endDate.value) : null;
    
    if (start && end && start <= end) {
      const diffTime = Math.abs(end - start);
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
      // Total cost = quantity × days × rate per day
      const totalCost = diffDays * rate * quantity;
      
      if (previewDays) {
        previewDays.textContent = diffDays;
        animateNumber(previewDays, 0, diffDays, 300);
      }
      if (previewRate) previewRate.textContent = rate.toFixed(2);
      if (previewQty) previewQty.textContent = quantity;
      if (previewCost) {
        animateNumber(previewCost, 0, totalCost, 500);
      }
      
      // Add visual feedback
      const previewBox = document.querySelector('.preview-box');
      if (previewBox && totalCost > 0) {
        previewBox.style.animation = 'none';
        setTimeout(() => {
          previewBox.style.animation = 'pulse 2s infinite';
        }, 10);
      }
    } else {
      if (previewDays) previewDays.textContent = '0';
      if (previewRate) previewRate.textContent = rate.toFixed(2);
      if (previewQty) previewQty.textContent = quantity;
      if (previewCost) previewCost.textContent = '0.00';
    }
  };
  
  // Make calculateCost globally available for quantity selector
  window.calculateCost = calculateCost;
  
  // Animate number counting
  const animateNumber = (element, start, end, duration) => {
    const startTime = performance.now();
    const animate = (currentTime) => {
      const elapsed = currentTime - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const current = start + (end - start) * easeOutQuad(progress);
      element.textContent = current.toFixed(2);
      if (progress < 1) {
        requestAnimationFrame(animate);
      }
    };
    requestAnimationFrame(animate);
  };
  
  const easeOutQuad = (t) => t * (2 - t);
  
  itemSelect?.addEventListener('change', calculateCost);
  startDate?.addEventListener('change', () => {
    if (endDate && startDate.value) {
      endDate.min = startDate.value;
      if (endDate.value && endDate.value < startDate.value) {
        endDate.value = startDate.value;
      }
    }
    calculateCost();
  });
  endDate?.addEventListener('change', calculateCost);
  
  // Initial calculation
  calculateCost();
};

// ===== CONFIRMATION DIALOGS =====
window.confirmApprove = () => {
  return confirm('Are you sure you want to approve this rental request?');
};

window.confirmDecline = () => {
  return confirm('Are you sure you want to decline this rental request?');
};

window.confirmMarkReturned = () => {
  return confirm('Confirm that this item has been returned in good condition?');
};

window.confirmMarkOverdue = () => {
  return confirm('Mark this rental as overdue? The user will be notified.');
};

// ===== SEARCH HIGHLIGHT =====
const initSearchHighlight = () => {
  const searchInput = document.getElementById('search');
  if (!searchInput) return;
  
  searchInput.addEventListener('input', (e) => {
    const searchTerm = e.target.value.toLowerCase();
    const tableRows = document.querySelectorAll('tbody tr');
    
    tableRows.forEach(row => {
      const text = row.textContent.toLowerCase();
      if (searchTerm && text.includes(searchTerm)) {
        row.style.background = 'var(--primary-light)';
        row.style.transition = 'background 0.3s ease';
      } else {
        row.style.background = '';
      }
    });
  });
};

// ===== SMOOTH SCROLL =====
const initSmoothScroll = () => {
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });
};

// ===== CARD HOVER EFFECT =====
const initCardEffects = () => {
  const cards = document.querySelectorAll('.summary-card, .rent-form-card');
  
  cards.forEach(card => {
    card.addEventListener('mouseenter', (e) => {
      card.style.transform = 'translateY(-5px) scale(1.02)';
    });
    
    card.addEventListener('mouseleave', (e) => {
      card.style.transform = '';
    });
  });
};

// ===== TABLE ROW ANIMATION =====
const initTableAnimation = () => {
  const rows = document.querySelectorAll('tbody tr');
  
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
      if (entry.isIntersecting) {
        setTimeout(() => {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateX(0)';
        }, index * 50);
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  
  rows.forEach(row => {
    row.style.opacity = '0';
    row.style.transform = 'translateX(-20px)';
    row.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(row);
  });
};

// ===== FORM VALIDATION FEEDBACK =====
const initFormValidation = () => {
  const forms = document.querySelectorAll('form');
  
  forms.forEach(form => {
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
      input.addEventListener('blur', () => {
        if (!input.value.trim()) {
          input.style.borderColor = 'var(--danger)';
          input.style.animation = 'shake 0.3s ease';
        } else {
          input.style.borderColor = 'var(--success)';
        }
      });
      
      input.addEventListener('input', () => {
        if (input.value.trim()) {
          input.style.borderColor = 'var(--success)';
        }
      });
    });
  });
  
  // Add shake animation
  if (!document.querySelector('#shake-animation')) {
    const style = document.createElement('style');
    style.id = 'shake-animation';
    style.textContent = `
      @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-10px); }
        75% { transform: translateX(10px); }
      }
    `;
    document.head.appendChild(style);
  }
};

// ===== AUTO-DISMISS ALERTS =====
const initAutoDismissAlerts = () => {
  const alerts = document.querySelectorAll('.alert');
  
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-20px)';
      
      setTimeout(() => {
        alert.remove();
      }, 500);
    }, 5000);
  });
};

// ===== LOADING STATE FOR FORMS =====
const initFormLoadingState = () => {
  const forms = document.querySelectorAll('form');
  
  forms.forEach(form => {
    form.addEventListener('submit', (e) => {
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn && !submitBtn.classList.contains('loading')) {
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading"></span> Processing...';
        submitBtn.classList.add('loading');
        
        // Re-enable after 3 seconds if form doesn't actually submit
        setTimeout(() => {
          if (submitBtn.classList.contains('loading')) {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
            submitBtn.classList.remove('loading');
          }
        }, 3000);
      }
    });
  });
};

// ===== KEYBOARD SHORTCUTS =====
const initKeyboardShortcuts = () => {
  document.addEventListener('keydown', (e) => {
    // Alt + T for theme toggle
    if (e.altKey && e.key === 't') {
      e.preventDefault();
      const themeBtn = document.querySelector('[id^="themeToggle"]');
      if (themeBtn) themeBtn.click();
    }
    
    // Alt + S to focus search
    if (e.altKey && e.key === 's') {
      e.preventDefault();
      const searchInput = document.getElementById('search');
      if (searchInput) searchInput.focus();
    }
  });
};

// ===== BADGE ANIMATION =====
const initBadgeAnimation = () => {
  const badges = document.querySelectorAll('.badge');
  
  badges.forEach(badge => {
    badge.addEventListener('mouseenter', () => {
      badge.style.transform = 'scale(1.1) rotate(2deg)';
    });
    
    badge.addEventListener('mouseleave', () => {
      badge.style.transform = '';
    });
  });
};

// ===== INITIALIZE ALL =====
document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initRentalCalculator();
  initSearchHighlight();
  initSmoothScroll();
  initCardEffects();
  initTableAnimation();
  initFormValidation();
  initAutoDismissAlerts();
  initFormLoadingState();
  initKeyboardShortcuts();
  initBadgeAnimation();
  
  // Add entrance animation to main container
  const container = document.querySelector('.container');
  if (container) {
    container.style.animation = 'fadeIn 0.6s ease';
  }
  
  console.log('🎨 BorrowBox modern UI initialized');
  console.log('⌨️  Keyboard shortcuts: Alt+T (theme), Alt+S (search)');
});

// Image Modal Functionality
document.addEventListener('DOMContentLoaded', () => {
    // Create modal element
    const modal = document.createElement('div');
    modal.className = 'image-modal';
    modal.innerHTML = '<span class="image-modal-close">&times;</span><img src="" alt="Full size image">';
    document.body.appendChild(modal);
    
    const modalImg = modal.querySelector('img');
    const closeBtn = modal.querySelector('.image-modal-close');
    
    // Add click handler to all item images
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('item-image-zoom') || 
            e.target.classList.contains('item-thumbnail')) {
            modal.style.display = 'block';
            modalImg.src = e.target.src;
        }
    });
    
    // Close modal on click
    modal.addEventListener('click', () => {
        modal.style.display = 'none';
    });
    
    closeBtn.addEventListener('click', () => {
        modal.style.display = 'none';
    });
    
    // Close on ESC key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            modal.style.display = 'none';
        }
    });
});