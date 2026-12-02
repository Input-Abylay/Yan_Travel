/* =========================================================
   profile.js — личный кабинет
   Открытие формы редактирования, проверка полей,
   отмена бронирования через AJAX с подтверждением.
   ========================================================= */

const profileForm = document.getElementById('profileForm');
const editPanel = document.getElementById('editPanel');
const editButton = document.getElementById('editProfileBtn');

function setEditOpen(isOpen) {
  editPanel.hidden = !isOpen;
  editButton.setAttribute('aria-expanded', String(isOpen));
  if (isOpen) {
    editPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    profileForm.elements.first_name.focus({ preventScroll: true });
  }
}

editButton.addEventListener('click', () => setEditOpen(editPanel.hidden));
document.getElementById('cancelEditBtn').addEventListener('click', () => setEditOpen(false));

enableLiveValidation(profileForm);
profileForm.addEventListener('submit', event => {
  clearFormErrors(profileForm);
  const f = profileForm.elements;
  let isValid = true;

  if (!validateName(f.first_name, 'Имя')) isValid = false;
  if (!validateName(f.last_name, 'Фамилия')) isValid = false;
  if (!validateEmail(f.email)) isValid = false;
  if (!validatePhone(f.phone)) isValid = false;
  if (!validateBirthDate(f.birth_date)) isValid = false;
  if (!validatePhoto(f.photo)) isValid = false;
  if (f.new_password.value || f.confirm_password.value) {
    if (!validatePassword(f.new_password)) isValid = false;
    if (!validatePasswordConfirm(f.confirm_password, f.new_password)) isValid = false;
    if (isEmpty(f.current_password.value)) isValid = fail(f.current_password, 'Введите текущий пароль, чтобы сменить пароль');
  }

  if (!isValid) {
    event.preventDefault();
    showFormAlert(profileForm, 'Проверьте правильность заполнения отмеченных полей');
    focusFirstError(profileForm);
  }
});

/* ---------- Отмена бронирования без перезагрузки ---------- */
document.getElementById('bookingsBody').addEventListener('click', async event => {
  const button = event.target.closest('[data-cancel]');
  if (!button) return;
  const id = Number(button.dataset.cancel);
  if (!confirm(`Отменить бронирование #${id}? Это действие нельзя отменить.`)) return;

  button.disabled = true;
  button.innerHTML = '<span class="spinner spinner--sm" aria-hidden="true"></span> Отмена…';

  try {
    const result = await apiFetch('api/bookings.php', { method: 'POST', data: { action: 'cancel', booking_id: id } });
    const row = document.querySelector(`[data-booking-row="${id}"]`);
    row.querySelector('[data-status-cell]').innerHTML =
      `<span class="badge badge--${result.booking.status}">${escapeHtml(result.booking.status_label)}</span>`;
    row.querySelector('[data-action-cell]').textContent = '—';
    row.classList.add('row--flash');
    document.getElementById('activeCount').textContent = result.active_count;
    showToast(result.message);
  } catch (error) {
    showToast(error.message, 'error');
    button.disabled = false;
    button.textContent = 'Отменить';
  }
});
