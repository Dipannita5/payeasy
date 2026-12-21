/* ==========================================================
   PayEasy — Frontend interactivity
   ========================================================== */

document.addEventListener('DOMContentLoaded', () => {

  /* ---- Mobile nav toggle ---- */
  const navToggle = document.getElementById('navToggle');
  const siteNav = document.getElementById('siteNav');
  if (navToggle && siteNav) {
    navToggle.addEventListener('click', () => {
      siteNav.classList.toggle('open');
    });
  }

  /* ---- Auto-dismiss alerts ---- */
  document.querySelectorAll('.alert').forEach((alert) => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.4s ease';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 400);
    }, 5000);
  });

  /* ---- Generic client-side validation ---- */
  document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      let valid = true;
      form.querySelectorAll('[required]').forEach((field) => {
        clearFieldError(field);
        if (!field.value.trim()) {
          showFieldError(field, 'This field is required.');
          valid = false;
        }
      });

      // Mobile number fields
      form.querySelectorAll('input[data-type="mobile"]').forEach((field) => {
        if (field.value && !/^01[3-9]\d{8}$/.test(field.value.trim())) {
          showFieldError(field, 'Enter a valid Bangladeshi mobile number (e.g. 017XXXXXXXX).');
          valid = false;
        }
      });

      // Email fields
      form.querySelectorAll('input[type="email"]').forEach((field) => {
        if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value.trim())) {
          showFieldError(field, 'Enter a valid email address.');
          valid = false;
        }
      });

      // Password confirmation
      const pass = form.querySelector('[name="password"]');
      const confirm = form.querySelector('[name="confirm_password"]');
      if (pass && confirm && confirm.value && pass.value !== confirm.value) {
        showFieldError(confirm, 'Passwords do not match.');
        valid = false;
      }

      // Amount fields must be positive
      form.querySelectorAll('input[data-type="amount"]').forEach((field) => {
        const val = parseFloat(field.value);
        if (field.value && (isNaN(val) || val <= 0)) {
          showFieldError(field, 'Enter a valid amount greater than 0.');
          valid = false;
        }
      });

      if (!valid) {
        e.preventDefault();
        return;
      }

      // Confirmation dialog for sensitive financial forms
      if (form.dataset.confirm) {
        if (!window.confirm(form.dataset.confirm)) {
          e.preventDefault();
          return;
        }
      }

      // Show loading state on submit button
      const btn = form.querySelector('button[type="submit"]');
      if (btn && valid) {
        btn.disabled = true;
        btn.dataset.originalText = btn.innerHTML;
        btn.innerHTML = '<span class="spinner"></span> Processing...';
      }
    });
  });

  function showFieldError(field, message) {
    field.classList.add('input-error');
    let hint = field.parentElement.querySelector('.field-error');
    if (!hint) {
      hint = document.createElement('div');
      hint.className = 'field-error';
      field.parentElement.appendChild(hint);
    }
    hint.textContent = message;
  }

  function clearFieldError(field) {
    field.classList.remove('input-error');
    const hint = field.parentElement.querySelector('.field-error');
    if (hint) hint.remove();
  }

  /* ---- Live amount preview (e.g. cash out charge calculator) ---- */
  const amountInput = document.getElementById('amount');
  const chargeRateHost = amountInput ? amountInput.closest('[data-charge-rate]') : null;
  const chargeRate = chargeRateHost ? chargeRateHost.dataset.chargeRate : null; // e.g. "0.0185"
  if (amountInput && chargeRate) {
    const chargeOut = document.getElementById('chargePreview');
    const totalOut = document.getElementById('totalPreview');
    amountInput.addEventListener('input', () => {
      const amt = parseFloat(amountInput.value) || 0;
      const charge = Math.round(amt * parseFloat(chargeRate) * 100) / 100;
      if (chargeOut) chargeOut.textContent = charge.toFixed(2);
      if (totalOut) totalOut.textContent = (amt + charge).toFixed(2);
    });
  }

  /* ---- Transaction history filter (client-side auto-submit) ---- */
  const filterForm = document.getElementById('filterForm');
  if (filterForm) {
    filterForm.querySelectorAll('select, input[type="date"]').forEach((el) => {
      el.addEventListener('change', () => filterForm.submit());
    });
  }
});
