/* =========================================================
   validation.js — проверка форм в браузере
   Те же правила, что и в includes/validation.php: браузер подсказывает сразу,
   а сервер всё равно проверяет данные ещё раз (его обойти нельзя).
   Каждая функция validate...() показывает ошибку под полем и возвращает true/false.
   ========================================================= */

const PATTERNS = {
  email: /^[^\s@]+@[^\s@]+\.[a-zA-Zа-яА-Я]{2,}$/,
  name: /^[A-Za-zА-Яа-яЁёӘәІіҢңҒғҮүҰұҚқӨөҺһ\s'-]+$/,
  phone: /^\+?[\d\s()-]+$/,
  image: /^(https?:\/\/|images\/|uploads\/)\S+$/
};

const MAX_PHOTO_SIZE = 1024 * 1024; // 1 МБ
const ALLOWED_PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/* ---------- Простые проверки ---------- */
function isEmpty(value) {
  return String(value ?? '').trim() === '';
}

function isWholeNumber(value) {
  return /^-?\d+$/.test(String(value).trim());
}

function todayISO() {
  const date = new Date();
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function getAge(isoDate) {
  const birth = new Date(isoDate);
  const today = new Date();
  let age = today.getFullYear() - birth.getFullYear();
  const monthDiff = today.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) age--;
  return age;
}

/* ---------- Показ и скрытие ошибок ---------- */
function showError(input, message) {
  const field = input.closest('.field');
  if (!field) return;
  field.classList.add('field--error');
  input.setAttribute('aria-invalid', 'true');

  let error = field.querySelector('.field__error');
  if (!error) {
    error = document.createElement('p');
    error.className = 'field__error';
    error.id = `${input.id || input.name}-error`;
    field.appendChild(error);
  }
  input.setAttribute('aria-describedby', error.id);
  error.textContent = message;
}

function clearError(input) {
  const field = input.closest('.field');
  if (!field) return;
  field.classList.remove('field--error');
  input.removeAttribute('aria-invalid');
  const error = field.querySelector('.field__error');
  if (error) error.remove();
}

// Короткая запись: показать ошибку и вернуть false
function fail(input, message) {
  showError(input, message);
  return false;
}

function showFormAlert(form, message, type = 'error') {
  const alert = form.querySelector('.form-alert');
  if (!alert) return;
  alert.className = `form-alert form-alert--${type}`;
  alert.textContent = message;
  alert.hidden = false;
}

function hideFormAlert(form) {
  const alert = form.querySelector('.form-alert');
  if (alert) alert.hidden = true;
}

function clearFormErrors(form) {
  form.querySelectorAll('input, select, textarea').forEach(clearError);
  hideFormAlert(form);
}

// Ошибка исчезает, как только пользователь начинает исправлять поле
function enableLiveValidation(form) {
  const handle = event => {
    if (event.target.type !== 'file') clearError(event.target);
  };
  form.addEventListener('input', handle);
  form.addEventListener('change', handle);
}

function focusFirstError(form) {
  const first = form.querySelector('[aria-invalid="true"]');
  if (first) first.focus();
}

/* ---------- Проверки полей ---------- */
function validateRequired(input, message) {
  return isEmpty(input.value) ? fail(input, message) : true;
}

function validateName(input, fieldName) {
  const value = input.value.trim();
  if (value === '') return fail(input, `Поле «${fieldName}» обязательно для заполнения`);
  if (value.length < 2) return fail(input, `Поле «${fieldName}» должно содержать минимум 2 символа`);
  if (value.length > 40) return fail(input, `Поле «${fieldName}» должно быть не длиннее 40 символов`);
  if (!PATTERNS.name.test(value)) return fail(input, `Поле «${fieldName}» может содержать только буквы, пробел и дефис`);
  return true;
}

function validateEmail(input) {
  if (isEmpty(input.value)) return fail(input, 'Введите email');
  if (!PATTERNS.email.test(input.value.trim())) return fail(input, 'Введите корректный email, например name@mail.ru');
  return true;
}

function validatePassword(input) {
  const value = input.value;
  if (value === '') return fail(input, 'Введите пароль');
  if (value.length < 8) return fail(input, 'Пароль слишком короткий — минимум 8 символов');
  if (!/\p{L}/u.test(value) || !/\d/.test(value)) return fail(input, 'Пароль должен содержать хотя бы одну букву и одну цифру');
  return true;
}

function validatePasswordConfirm(input, passwordInput) {
  if (input.value === '') return fail(input, 'Повторите пароль');
  if (input.value !== passwordInput.value) return fail(input, 'Пароли не совпадают');
  return true;
}

function validatePhone(input, required = false) {
  const value = input.value.trim();
  if (value === '') return required ? fail(input, 'Введите номер телефона') : true;
  const digits = value.replace(/\D/g, '');
  if (!PATTERNS.phone.test(value) || digits.length < 10 || digits.length > 15) {
    return fail(input, 'Неверный формат телефона, например +7 700 123 45 67');
  }
  return true;
}

function validateBirthDate(input) {
  const value = input.value;
  if (value === '') return true;
  if (value > todayISO()) return fail(input, 'Дата рождения не может быть в будущем');
  if (value < '1900-01-01') return fail(input, 'Проверьте год рождения');
  if (getAge(value) < 14) return fail(input, 'Регистрация доступна с 14 лет');
  return true;
}

function validatePhoto(input) {
  const file = input.files && input.files[0];
  if (!file) return true;
  if (!ALLOWED_PHOTO_TYPES.includes(file.type)) return fail(input, 'Можно загрузить только изображение (JPG, PNG, WEBP)');
  if (file.size > MAX_PHOTO_SIZE) return fail(input, 'Размер фото не должен превышать 1 МБ');
  return true;
}

function validateCheckbox(input, message) {
  return input.checked ? true : fail(input, message);
}

function validateLength(input, min, max, emptyMessage) {
  const length = input.value.trim().length;
  if (length === 0) return fail(input, emptyMessage);
  if (length < min) return fail(input, `Слишком коротко — минимум ${min} символов`);
  if (length > max) return fail(input, `Слишком длинно — максимум ${max} символов`);
  return true;
}
