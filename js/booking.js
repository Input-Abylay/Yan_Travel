/* =========================================================
   booking.js — форма бронирования
   Цена пересчитывается при каждом изменении формы,
   ошибки показываются до отправки. Окончательную сумму считает сервер.
   ========================================================= */

const bookingForm = document.getElementById('bookingForm');
const cfg = bookingForm.dataset;
const PRICE = Number(cfg.price);
const NIGHTS = Number(cfg.nights);
const CHILD_DISCOUNT = Number(cfg.childDiscount);
const MAX_ADULTS = Number(cfg.maxAdults);
const MAX_CHILDREN = Number(cfg.maxChildren);

function readCount(input, max) {
  const value = parseInt(input.value, 10);
  if (Number.isNaN(value) || value < 0) return 0;
  return Math.min(value, max);
}

function selectedRoom() {
  const option = bookingForm.elements.room.selectedOptions[0];
  return { name: option.textContent, coefficient: Number(option.dataset.coefficient) || 1 };
}

// Та же формула, что calculateTotal() в includes/bookings.php
function calculateTotal(adults, children, coefficient) {
  return Math.round((PRICE * adults + PRICE * CHILD_DISCOUNT * children) * coefficient);
}

function updateSummary() {
  const f = bookingForm.elements;
  const adults = readCount(f.adults, MAX_ADULTS);
  const children = readCount(f.children, MAX_CHILDREN);
  const room = selectedRoom();
  const city = f.departure_city.selectedOptions[0];

  document.getElementById('sumDates').textContent = f.date.value
    ? `${formatDate(f.date.value)} — ${formatDate(addDays(f.date.value, NIGHTS))}`
    : `${formatNights(NIGHTS)}, дата не выбрана`;
  document.getElementById('sumFlight').textContent =
    [f.departure_city.value ? city.textContent : '', f.time.value].filter(Boolean).join(', ') || 'не выбран';
  document.getElementById('sumAdults').textContent = `${adults} × ${formatPrice(PRICE)}`;
  document.getElementById('sumChildren').textContent = `${children} × ${formatPrice(PRICE * CHILD_DISCOUNT)}`;
  document.getElementById('sumRoom').textContent = room.name;

  const total = document.getElementById('sumTotal');
  total.textContent = formatPrice(calculateTotal(adults, children, room.coefficient));
  total.classList.remove('pulse');
  void total.offsetWidth; // перезапуск CSS-анимации
  total.classList.add('pulse');
}

function validateBookingForm() {
  const f = bookingForm.elements;
  let isValid = true;

  if (f.date.value === '') isValid = fail(f.date, 'Выберите дату вылета');
  else if (f.date.value < cfg.minDate) isValid = fail(f.date, 'Дата вылета должна быть не раньше завтрашнего дня');
  else if (f.date.value > cfg.maxDate) isValid = fail(f.date, 'Бронирование доступно не более чем на год вперёд');

  if (!validateRequired(f.time, 'Выберите время вылета')) isValid = false;
  if (!validateRequired(f.departure_city, 'Выберите город вылета')) isValid = false;

  const adults = Number(f.adults.value);
  if (!isWholeNumber(f.adults.value) || adults < 1) isValid = fail(f.adults, 'Укажите хотя бы одного взрослого');
  else if (adults > MAX_ADULTS) isValid = fail(f.adults, `Максимум ${MAX_ADULTS} взрослых в одном бронировании`);

  const children = f.children.value === '' ? 0 : Number(f.children.value);
  if (f.children.value !== '' && (!isWholeNumber(f.children.value) || children < 0)) isValid = fail(f.children, 'Некорректное количество детей');
  else if (children > MAX_CHILDREN) isValid = fail(f.children, `Максимум ${MAX_CHILDREN} детей в одном бронировании`);

  if (!validatePhone(f.phone, true)) isValid = false;
  if (f.comment.value.length > 500) isValid = fail(f.comment, 'Комментарий не должен превышать 500 символов');
  if (!validateCheckbox(f.agree, 'Подтвердите согласие с условиями бронирования')) isValid = false;

  return isValid;
}

enableLiveValidation(bookingForm);
bookingForm.addEventListener('input', updateSummary);
bookingForm.addEventListener('change', updateSummary);
updateSummary();

bookingForm.addEventListener('submit', event => {
  clearFormErrors(bookingForm);
  if (!validateBookingForm()) {
    event.preventDefault();
    showFormAlert(bookingForm, 'Исправьте ошибки в отмеченных полях');
    focusFirstError(bookingForm);
    return;
  }
  const total = document.getElementById('sumTotal').textContent;
  if (!confirm(`Подтвердить бронирование на сумму ${total}?`)) {
    event.preventDefault();
    return;
  }
  bookingForm.querySelector('[type="submit"]').disabled = true; // защита от двойной отправки
});
