const card = document.getElementById('authCard');
const loginBox = card ? card.querySelector('.form-box.login') : null;
const registerBox = card ? card.querySelector('.form-box.register') : null;
const loginInfo = card ? card.querySelector('.info-content.login') : null;
const registerInfo = card ? card.querySelector('.info-content.register') : null;
const toast = document.getElementById('toast');
const toastText = document.getElementById('toastText');
let toastTimer;

const EYE_OPEN_ICON = `
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
    <circle cx="12" cy="12" r="3" />
  </svg>`;

const EYE_OFF_ICON = `
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
    <line x1="2" x2="22" y1="2" y2="22" />
  </svg>`;

// Syncs inert and aria-hidden so off-screen panels are skipped by keyboard & screen readers
function setAuthMode(isRegister) {
  if (!card || !loginBox || !registerBox || !loginInfo || !registerInfo) return;
  card.classList.toggle('active', isRegister);
  loginBox.inert = isRegister;
  registerBox.inert = !isRegister;
  loginInfo.setAttribute('aria-hidden', String(isRegister));
  registerInfo.setAttribute('aria-hidden', String(!isRegister));
}

function showToast(message, isError = false) {
  if (!toast || !toastText || !message) return;
  toastText.textContent = message;
  toast.classList.toggle('toast-error', isError);
  toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('show'), 3600);
}

// Smooth transition between separate PHP auth pages while preserving real href navigation
let isNavigating = false;

function bindPageSwitch(linkEl, targetIsRegister) {
  if (!linkEl) return;
  linkEl.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
      return;
    }
    const href = linkEl.getAttribute('href');
    if (!href) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isMobile = window.matchMedia('(max-width: 720px)').matches;
    if (prefersReduced || isMobile) {
      return;
    }

    e.preventDefault();
    if (isNavigating) return;
    isNavigating = true;

    setAuthMode(targetIsRegister);
    window.setTimeout(() => {
      window.location.href = href;
    }, 1500);
  });
}

bindPageSwitch(document.getElementById('toRegister'), true);
bindPageSwitch(document.getElementById('toLogin'), false);

// Password visibility toggle
document.querySelectorAll('.toggle-pw').forEach((btn) => {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', String(show));
    btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    btn.innerHTML = show ? EYE_OFF_ICON : EYE_OPEN_ICON;
    input.focus();
  });
});

// Client-side password confirmation & validation for registration form
const registerForm = document.getElementById('form-registrasi');
if (registerForm) {
  const pwInput = document.getElementById('password');
  const confirmInput = document.getElementById('ulangipassword');
  const pwMsg = document.getElementById('pesanPassword');

  const clearMismatch = () => {
    if (pwMsg && pwInput && confirmInput && pwInput.value === confirmInput.value) {
      pwMsg.textContent = '';
    }
  };

  if (pwInput) pwInput.addEventListener('input', clearMismatch);
  if (confirmInput) confirmInput.addEventListener('input', clearMismatch);

  registerForm.addEventListener('submit', (event) => {
    if (!pwInput || !confirmInput) return;

    if (pwInput.value !== confirmInput.value) {
      event.preventDefault();
      if (pwMsg) {
        pwMsg.textContent = 'Konfirmasi password tidak cocok.';
      }
      showToast('Konfirmasi password tidak cocok.', true);
      confirmInput.focus();
    }
  });
}

// Client-side password confirmation & validation for reset password form
const resetPasswordForm = document.getElementById('form-reset-password');
if (resetPasswordForm) {
  const newPwInput = document.getElementById('passwordBaru');
  const confirmNewPwInput = document.getElementById('konfirmasiPasswordBaru');
  const resetPwMsg = document.getElementById('pesanResetPassword');

  const clearResetError = () => {
    if (resetPwMsg && newPwInput && confirmNewPwInput && newPwInput.value === confirmNewPwInput.value) {
      resetPwMsg.textContent = '';
    }
  };

  if (newPwInput) newPwInput.addEventListener('input', clearResetError);
  if (confirmNewPwInput) confirmNewPwInput.addEventListener('input', clearResetError);

  resetPasswordForm.addEventListener('submit', (event) => {
    if (!newPwInput || !confirmNewPwInput) return;

    if (newPwInput.value.length < 8) {
      event.preventDefault();
      if (resetPwMsg) {
        resetPwMsg.textContent = 'Password baru minimal 8 karakter.';
      }
      showToast('Password baru minimal 8 karakter.', true);
      newPwInput.focus();
      return;
    }

    if (newPwInput.value !== confirmNewPwInput.value) {
      event.preventDefault();
      if (resetPwMsg) {
        resetPwMsg.textContent = 'Konfirmasi password baru tidak cocok.';
      }
      showToast('Konfirmasi password baru tidak cocok.', true);
      confirmNewPwInput.focus();
    }
  });
}

// Show server-side feedback toast on initial load if provided via data attributes
if (card && card.dataset.toastMessage) {
  showToast(card.dataset.toastMessage, card.dataset.toastType === 'error');
}
