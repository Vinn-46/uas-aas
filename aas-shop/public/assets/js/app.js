(function () {
  'use strict';

  // Mobile left-sidebar drawer toggle
  const navToggle = document.querySelector('[data-nav-toggle]');
  const sidebar = document.querySelector('[data-sidebar]');
  const overlay = document.querySelector('[data-sidebar-overlay]');
  if (navToggle && sidebar) {
    const closeSidebar = function () {
      sidebar.classList.remove('open');
      if (overlay) overlay.classList.remove('open');
      navToggle.setAttribute('aria-expanded', 'false');
    };

    navToggle.addEventListener('click', function () {
      const opened = sidebar.classList.toggle('open');
      if (overlay) overlay.classList.toggle('open', opened);
      navToggle.setAttribute('aria-expanded', opened ? 'true' : 'false');
    });

    if (overlay) {
      overlay.addEventListener('click', closeSidebar);
    }
  }

  // Dismissible alerts
  document.addEventListener('click', function (e) {
    const closeBtn = e.target.closest('[data-alert-close]');
    if (closeBtn) {
      const alertEl = closeBtn.closest('.alert');
      if (alertEl) alertEl.remove();
    }
  });

  // Toggle password visibility
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    const targetId = btn.getAttribute('data-toggle-password');
    const input = document.getElementById(targetId);
    if (!input) return;
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.textContent = isPassword ? 'Sembunyikan' : 'Lihat';
  });

  // Password strength indicator
  document.querySelectorAll('[data-password-strength]').forEach(function (input) {
    const meterId = input.getAttribute('data-password-strength');
    const bar = document.getElementById(meterId);
    const label = document.getElementById(meterId + '-label');
    if (!bar) return;

    input.addEventListener('input', function () {
      const val = input.value || '';
      let score = 0;
      if (val.length >= 8) score++;
      if (/[a-z]/.test(val) && /[A-Z]/.test(val)) score++;
      if (/\d/.test(val)) score++;
      if (/[^A-Za-z0-9]/.test(val)) score++;

      const widths = ['0%', '25%', '50%', '75%', '100%'];
      const colors = ['#e6dfd7', '#b42318', '#9a5b13', '#5d0703', '#1b6b3a'];
      const texts = ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat'];

      bar.style.width = widths[score];
      bar.style.background = colors[score];
      if (label) {
        label.textContent = val.length
          ? 'Kekuatan sandi: ' + texts[score]
          : '[Minimal 8 karakter, kombinasi huruf besar, kecil, angka & simbol.]';
      }
    });
  });

  // Confirm password match feedback
  document.querySelectorAll('[data-match-target]').forEach(function (confirmInput) {
    const targetId = confirmInput.getAttribute('data-match-target');
    const targetInput = document.getElementById(targetId);
    if (!targetInput) return;

    const validateMatch = function () {
      if (confirmInput.value && confirmInput.value !== targetInput.value) {
        confirmInput.setCustomValidity('Konfirmasi password tidak cocok.');
      } else {
        confirmInput.setCustomValidity('');
      }
    };

    confirmInput.addEventListener('input', validateMatch);
    targetInput.addEventListener('input', validateMatch);
  });

  // Conditional Toko field on Register
  const roleInputs = document.querySelectorAll('[data-register-role]');
  const tokoGroup = document.querySelector('[data-toko-group]');
  if (roleInputs.length && tokoGroup) {
    const syncTokoField = function () {
      let currentVal = 'customer';
      roleInputs.forEach(function (el) {
        if (el.tagName === 'SELECT') {
          currentVal = el.value;
        } else if (el.checked) {
          currentVal = el.value;
        }
      });
      const isSeller = currentVal === 'pegawai';
      tokoGroup.style.display = isSeller ? 'block' : 'none';
      const tokoInput = tokoGroup.querySelector('input');
      if (tokoInput) {
        tokoInput.required = isSeller;
      }
    };
    roleInputs.forEach(function (el) {
      el.addEventListener('change', syncTokoField);
    });
    syncTokoField();
  }

  // Conditional Pre-Order estimation days
  const poCheckbox = document.querySelector('[data-po-toggle]');
  const poGroup = document.querySelector('[data-po-days-group]');
  if (poCheckbox && poGroup) {
    const syncPoField = function () {
      const active = poCheckbox.checked;
      poGroup.style.display = active ? 'block' : 'none';
      const poInput = poGroup.querySelector('input');
      if (poInput) poInput.required = active;
    };
    poCheckbox.addEventListener('change', syncPoField);
    syncPoField();
  }

  // Client-side file upload check (extension + size <= 2MB + preview)
  document.querySelectorAll('[data-image-upload]').forEach(function (fileInput) {
    const previewId = fileInput.getAttribute('data-image-upload');
    const maxMb = parseFloat(fileInput.getAttribute('data-max-mb') || '2');
    const errorEl = document.getElementById(fileInput.id + '-error');
    const previewEl = document.getElementById(previewId);

    fileInput.addEventListener('change', function () {
      if (errorEl) errorEl.textContent = '';
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;

      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowedTypes.includes(file.type)) {
        if (errorEl) errorEl.textContent = 'Format file harus JPG, PNG, atau WEBP.';
        fileInput.value = '';
        return;
      }

      if (file.size > maxMb * 1024 * 1024) {
        if (errorEl) errorEl.textContent = 'Ukuran file melebihi batas maksimal ' + maxMb + ' MB.';
        fileInput.value = '';
        return;
      }

      if (previewEl) {
        const reader = new FileReader();
        reader.onload = function (ev) {
          previewEl.innerHTML = '';
          const img = document.createElement('img');
          img.src = ev.target.result;
          img.alt = 'Preview gambar';
          img.style.width = '100%';
          img.style.height = '100%';
          img.style.objectFit = 'cover';
          previewEl.appendChild(img);
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // Modal controls
  document.addEventListener('click', function (e) {
    const openBtn = e.target.closest('[data-modal-open]');
    if (openBtn) {
      const modalId = openBtn.getAttribute('data-modal-open');
      const modal = document.getElementById(modalId);
      if (modal) {
        Array.from(openBtn.attributes).forEach(function (attr) {
          if (attr.name.startsWith('data-fill-')) {
            const fieldName = attr.name.replace('data-fill-', '');
            const input = modal.querySelector('[name="' + fieldName + '"]');
            if (input) {
              if (input.type === 'checkbox') {
                input.checked = attr.value === '1' || attr.value === 'true';
              } else {
                input.value = attr.value;
              }
            }
          }
        });
        modal.classList.add('open');
      }
      return;
    }

    const closeBtn = e.target.closest('[data-modal-close]');
    if (closeBtn) {
      const modal = closeBtn.closest('.modal-backdrop');
      if (modal) modal.classList.remove('open');
      return;
    }

    if (e.target.classList.contains('modal-backdrop')) {
      e.target.classList.remove('open');
    }
  });

  // Confirm destructive actions
  document.addEventListener('submit', function (e) {
    const form = e.target.closest('form[data-confirm]');
    if (!form) return;
    const msg = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    if (!window.confirm(msg)) {
      e.preventDefault();
    }
  });

  // Print button
  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-print-trigger]');
    if (btn) {
      e.preventDefault();
      window.print();
    }
  });

  // Dynamic checkout total recalculation
  const checkoutForm = document.querySelector('[data-checkout-calc]');
  if (checkoutForm) {
    const formatRp = function (num) {
      return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    };

    const recalc = function () {
      let grandTotal = 0;
      let totalQty = 0;
      checkoutForm.querySelectorAll('[data-checkout-row]').forEach(function (row) {
        const price = parseFloat(row.getAttribute('data-unit-price') || '0');
        const qtyInput = row.querySelector('[data-qty-input]');
        const subtotalEl = row.querySelector('[data-row-subtotal]');
        const qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : '1', 10) || 1);
        const sub = price * qty;
        grandTotal += sub;
        totalQty += qty;
        if (subtotalEl) subtotalEl.textContent = formatRp(sub);
      });

      const totalEl = checkoutForm.querySelector('[data-grand-total]');
      const qtySummaryEl = checkoutForm.querySelector('[data-total-items]');
      if (totalEl) totalEl.textContent = formatRp(grandTotal);
      if (qtySummaryEl) qtySummaryEl.textContent = String(totalQty) + ' item';
    };

    checkoutForm.addEventListener('input', recalc);
    recalc();
  }
})();
