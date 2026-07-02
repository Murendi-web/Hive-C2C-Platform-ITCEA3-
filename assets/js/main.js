// © DataHive Technologies (PTY) LTD – Hive Platform JS
document.addEventListener('DOMContentLoaded', function () {

  // ── NAV DROPDOWN – click avatar to toggle ───────────────────
  var avatarWrap = document.querySelector('.nav-avatar-wrap');
  var dropdown   = document.querySelector('.nav-dropdown');
  if (avatarWrap && dropdown) {
    // Click avatar image only — not the whole wrap
    var avatarImg = avatarWrap.querySelector('.nav-avatar');
    if (avatarImg) {
      avatarImg.addEventListener('click', function (e) {
        e.stopPropagation();
        var isOpen = dropdown.classList.contains('open');
        if (isOpen) {
          dropdown.classList.remove('open');
        } else {
          dropdown.classList.add('open');
        }
      });
    }
    // Close when clicking anywhere outside
    document.addEventListener('click', function (e) {
      if (!avatarWrap.contains(e.target)) {
        dropdown.classList.remove('open');
      }
    });
    // Links inside dropdown navigate normally — do NOT stopPropagation
  }

  // ── PASSWORD VISIBILITY TOGGLE (login + register) ───────────
  document.querySelectorAll('.toggle-password').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-target');
      var input    = document.getElementById(targetId);
      var icon     = btn.querySelector('i');
      if (!input) return;
      if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    });
  });

  // ── CVV TOGGLE (payment page) ────────────────────────────────
  var toggleCvv  = document.getElementById('toggle-cvv');
  var cvvInput   = document.getElementById('card_cvv');
  var cvvIcon    = document.getElementById('toggle-cvv-icon');
  if (toggleCvv && cvvInput && cvvIcon) {
    toggleCvv.addEventListener('click', function () {
      if (cvvInput.type === 'password') {
        cvvInput.type = 'text';
        cvvIcon.classList.remove('fa-eye');
        cvvIcon.classList.add('fa-eye-slash');
      } else {
        cvvInput.type = 'password';
        cvvIcon.classList.remove('fa-eye-slash');
        cvvIcon.classList.add('fa-eye');
      }
    });
  }

  // ── CVV digits only ──────────────────────────────────────────
  if (cvvInput) {
    cvvInput.addEventListener('input', function (e) {
      e.target.value = e.target.value.replace(/\D/g, '').substring(0, 4);
    });
  }

  // ── PAYMENT CARD LIVE PREVIEW ────────────────────────────────
  var cardNumber = document.getElementById('card_number');
  var cardName   = document.getElementById('cardholder_name');
  var cardExpiry = document.getElementById('card_expiry');
  var pcpNumber  = document.getElementById('pcp-number');
  var pcpName    = document.getElementById('pcp-name');
  var pcpExpiry  = document.getElementById('pcp-expiry');
  var pcpBrand   = document.getElementById('pcp-brand');

  if (cardNumber && pcpNumber) {
    cardNumber.addEventListener('input', function (e) {
      var v = e.target.value.replace(/\D/g, '').substring(0, 16);
      // Format with spaces
      var formatted = v.replace(/(.{4})/g, '$1 ').trim();
      e.target.value = formatted;
      // Preview — pad with bullets
      var padded = v;
      while (padded.length < 16) padded += '\u2022';
      pcpNumber.textContent = padded.replace(/(.{4})/g, '$1 ').trim();
      // Brand detection
      if (pcpBrand) {
        if (/^4/.test(v))            pcpBrand.textContent = 'VISA';
        else if (/^5[1-5]/.test(v)) pcpBrand.textContent = 'MC';
        else if (/^3[47]/.test(v))  pcpBrand.textContent = 'AMEX';
        else                         pcpBrand.textContent = '';
      }
    });
  }

  if (cardName && pcpName) {
    cardName.addEventListener('input', function (e) {
      pcpName.textContent = e.target.value.toUpperCase() || 'YOUR NAME';
    });
  }

  if (cardExpiry && pcpExpiry) {
    cardExpiry.addEventListener('input', function (e) {
      var v = e.target.value.replace(/\D/g, '').substring(0, 4);
      if (v.length >= 3) v = v.substring(0, 2) + '/' + v.substring(2);
      e.target.value = v;
      pcpExpiry.textContent = v || 'MM/YY';
    });
  }

  // ── CLIENT-SIDE PAYMENT VALIDATION ──────────────────────────
  var payForm = document.getElementById('payment-form');
  if (payForm) {
    payForm.addEventListener('submit', function (e) {
      var num = cardNumber ? cardNumber.value.replace(/\s/g, '') : '';
      if (num.length < 13 || num.length > 16) {
        e.preventDefault();
        showAlert('Please enter a valid card number (13–16 digits).', 'danger');
        return;
      }
      var expVal = cardExpiry ? cardExpiry.value : '';
      if (!/^\d{2}\/\d{2}$/.test(expVal)) {
        e.preventDefault();
        showAlert('Please enter a valid expiry date as MM/YY.', 'danger');
        return;
      }
      var mm = parseInt(expVal.split('/')[0], 10);
      var yy = parseInt(expVal.split('/')[1], 10);
      var now = new Date();
      var expDate = new Date(2000 + yy, mm - 1, 1);
      var thisMonth = new Date(now.getFullYear(), now.getMonth(), 1);
      if (expDate < thisMonth) {
        e.preventDefault();
        showAlert('Your card has expired.', 'danger');
        return;
      }
      var cvv = cvvInput ? cvvInput.value : '';
      if (!/^\d{3,4}$/.test(cvv)) {
        e.preventDefault();
        showAlert('CVV must be 3 or 4 digits.', 'danger');
      }
    });
  }

  // ── CONTACT MESSAGE CHARACTER COUNTER ────────────────────────
  var msgArea   = document.getElementById('contact_message');
  var charCount = document.getElementById('char-count');
  if (msgArea && charCount) {
    msgArea.addEventListener('input', function () {
      charCount.textContent = msgArea.value.length;
    });
  }

  // ── IMAGE UPLOAD PREVIEW ─────────────────────────────────────
  var imgInput   = document.getElementById('listing_image');
  var imgPreview = document.getElementById('img-preview');
  if (imgInput && imgPreview) {
    imgInput.addEventListener('change', function (e) {
      var file = e.target.files[0];
      if (file && file.type.startsWith('image/')) {
        var reader = new FileReader();
        reader.onload = function (ev) {
          imgPreview.src = ev.target.result;
          imgPreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // ── CATEGORY FILTER CHIPS ────────────────────────────────────
  var chips = document.querySelectorAll('.chip[data-cat]');
  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      chips.forEach(function (c) { c.classList.remove('active'); });
      chip.classList.add('active');
      var cat = chip.dataset.cat;
      document.querySelectorAll('.listing-card-wrap').forEach(function (card) {
        card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
      });
    });
  });

  // ── AUTO-DISMISS ALERTS ──────────────────────────────────────
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (el) {
    setTimeout(function () { el.remove(); }, 4000);
  });

  // ── INLINE ALERT HELPER ──────────────────────────────────────
  function showAlert(msg, type) {
    var existing = document.querySelector('.js-alert');
    if (existing) existing.remove();
    var div = document.createElement('div');
    div.className = 'alert alert-' + type + ' js-alert';
    var icon = (type === 'danger') ? 'exclamation-circle' : 'info-circle';
    div.innerHTML = '<i class="fas fa-' + icon + '"></i> ' + msg;
    var form = document.getElementById('payment-form');
    if (form) form.parentNode.insertBefore(div, form);
    setTimeout(function () { if (div.parentNode) div.remove(); }, 5000);
  }

});