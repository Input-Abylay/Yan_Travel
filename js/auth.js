/* =========================================================
   auth.js — вход и регистрация
   Проверка полей до отправки, индикатор надёжности пароля,
   проверка занятости email через AJAX (api/check_email.php)
   ========================================================= */

/* ---------- Вход ---------- */
const loginForm = document.getElementById('loginForm');
const forgotForm = document.getElementById('forgotForm');

if (loginForm) {
  enableLiveValidation(loginForm);

  loginForm.addEventListener('submit', event => {
    clearFormErrors(loginForm);
    const { email, password } = loginForm.elements;

    if (isEmpty(email.value) && isEmpty(password.value)) {
      event.preventDefault();
      showError(email, 'Введите email');
      showError(password, 'Введите пароль');
      showFormAlert(loginForm, 'Заполните email и пароль');
      email.focus();
      return;
    }
    let isValid = validateEmail(email);
    if (!validateRequired(password, 'Введите пароль')) isValid = false;
    if (!isValid) {
      event.preventDefault();
      focusFirstError(loginForm);
    }
  });

  // «Забыли пароль?» — учебная версия: письмо не отправляется
  document.getElementById('forgotLink').addEventListener('click', event => {
    event.preventDefault();
    forgotForm.hidden = !forgotForm.hidden;
    if (!forgotForm.hidden) {
      forgotForm.elements.email.value = loginForm.elements.email.value;
      forgotForm.elements.email.focus();
    }
  });

  forgotForm.addEventListener('submit', event => {
    event.preventDefault();
    clearFormErrors(forgotForm);
    if (!validateEmail(forgotForm.elements.email)) return;
    // Одинаковый ответ для любого email — не раскрываем, кто зарегистрирован
    showFormAlert(forgotForm, `Если аккаунт ${forgotForm.elements.email.value.trim()} существует, мы отправили на него ссылку для восстановления`, 'success');
  });

  // Кнопки «подставить» для демо-аккаунтов
  document.querySelectorAll('[data-demo-email]').forEach(button => {
    button.addEventListener('click', () => {
      clearFormErrors(loginForm);
      loginForm.elements.email.value = button.dataset.demoEmail;
      loginForm.elements.password.value = button.dataset.demoPassword;
    });
  });
}

/* ---------- Регистрация ---------- */
const registerForm = document.getElementById('registerForm');

// Надёжность пароля: длина, буквы, цифры, разный регистр, спецсимволы
function passwordScore(value) {
  let score = 0;
  if (value.length >= 8) score++;
  if (value.length >= 12) score++;
  if (/\p{L}/u.test(value) && /\d/.test(value)) score++;
  if (/\p{Lu}/u.test(value) && /\p{Ll}/u.test(value)) score++;
  if (/[^\p{L}\d]/u.test(value)) score++;
  return score;
}

if (registerForm) {
  enableLiveValidation(registerForm);
  const f = registerForm.elements;
  const emailStatus = document.getElementById('emailStatus');
  let emailTaken = false;
  let emailTimer = null;
  let emailController = null;

  // AJAX-проверка email через 500 мс после того, как пользователь перестал печатать
  f.email.addEventListener('input', () => {
    clearTimeout(emailTimer);
    emailStatus.textContent = '';
    emailStatus.className = 'field__hint';
    emailTaken = false;
    const value = f.email.value.trim();
    if (!PATTERNS.email.test(value)) return;

    emailTimer = setTimeout(async () => {
      emailController?.abort();
      emailController = new AbortController();
      emailStatus.innerHTML = '<span class="spinner spinner--sm" aria-hidden="true"></span> Проверяем email…';
      try {
        const result = await apiFetch('api/check_email.php', { params: { email: value }, signal: emailController.signal });
        emailTaken = !result.available;
        emailStatus.textContent = (result.available ? '✓ ' : '✕ ') + result.message;
        emailStatus.className = `field__hint ${result.available ? 'field__hint--ok' : 'field__hint--bad'}`;
      } catch (error) {
        if (error.name !== 'AbortError') emailStatus.textContent = 'Не удалось проверить email — проверим при отправке';
      }
    }, 500);
  });

  const bar = document.getElementById('strengthBar');
  const strengthText = document.getElementById('strengthText');
  const LEVELS = [
    ['', 'Минимум 8 символов, буквы и цифры'],
    ['weak', 'Слабый пароль'],
    ['weak', 'Слабый пароль'],
    ['medium', 'Средний пароль'],
    ['strong', 'Надёжный пароль'],
    ['strong', 'Очень надёжный пароль']
  ];
  f.password.addEventListener('input', () => {
    const score = f.password.value ? passwordScore(f.password.value) : 0;
    bar.style.width = `${score * 20}%`;
    bar.className = `strength__bar strength__bar--${LEVELS[score][0]}`;
    strengthText.textContent = LEVELS[score][1];
  });

  registerForm.addEventListener('submit', event => {
    clearFormErrors(registerForm);
    let isValid = true;
    if (!validateName(f.first_name, 'Имя')) isValid = false;
    if (!validateName(f.last_name, 'Фамилия')) isValid = false;
    if (!validateEmail(f.email)) isValid = false;
    else if (emailTaken) isValid = fail(f.email, 'Пользователь с таким email уже зарегистрирован');
    if (!validatePassword(f.password)) isValid = false;
    if (!validatePasswordConfirm(f.confirm_password, f.password)) isValid = false;
    if (!validatePhone(f.phone)) isValid = false;
    if (!validateBirthDate(f.birth_date)) isValid = false;
    if (!validatePhoto(f.photo)) isValid = false;
    if (!validateCheckbox(f.agree, 'Необходимо принять условия использования')) isValid = false;

    if (!isValid) {
      event.preventDefault();
      const formEmpty = [f.first_name, f.last_name, f.email, f.password].every(input => isEmpty(input.value));
      showFormAlert(registerForm, formEmpty
        ? 'Форма пустая — заполните обязательные поля, отмеченные звёздочкой *'
        : 'Проверьте правильность заполнения отмеченных полей');
      focusFirstError(registerForm);
    }
  });
}
