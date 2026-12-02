/* =========================================================
   admin.js — админ-панель
   • смена статуса брони через AJAX (api/bookings.php) без перезагрузки
   • история статусов в модальном окне (GET api/bookings.php?id=…)
   • проверка формы тура и предпросмотр фото
   ========================================================= */

/* ---------- Смена статуса бронирования ---------- */
const STATUS_LABELS = {
  pending: 'Ожидает подтверждения',
  confirmed: 'Подтверждено',
  completed: 'Завершено',
  cancelled: 'Отменено'
};

document.querySelectorAll('[data-status-select]').forEach(select => {
  select.addEventListener('change', async () => {
    const id = Number(select.dataset.statusSelect);
    const previous = select.dataset.current;
    const next = select.value;

    if (!confirm(`Бронирование #${id}: «${STATUS_LABELS[previous]}» → «${STATUS_LABELS[next]}»?`)) {
      select.value = previous;
      return;
    }

    select.disabled = true;
    select.classList.add('is-saving');
    try {
      const result = await apiFetch('api/bookings.php', { method: 'POST', data: { action: 'status', booking_id: id, status: next } });
      select.dataset.current = result.booking.status;
      // Разрешаем только те переходы, которые допускает сервер из нового статуса
      [...select.options].forEach(option => {
        option.disabled = option.value !== result.booking.status && !result.allowed.includes(option.value);
      });
      select.closest('tr').classList.add('row--flash');
      setTimeout(() => select.closest('tr').classList.remove('row--flash'), 1200);
      showToast(result.message);
      select.disabled = result.allowed.length === 0;
    } catch (error) {
      select.value = previous;
      select.disabled = false;
      showToast(error.message, 'error');
    } finally {
      select.classList.remove('is-saving');
    }
  });
});

/* ---------- Модальное окно с историей статусов ---------- */
const historyModal = document.getElementById('historyModal');

function openModal(modal) {
  modal.classList.add('modal--open');
  modal.setAttribute('aria-hidden', 'false');
  document.body.classList.add('modal-open');
  modal.querySelector('.modal__close').focus();
}

function closeModal(modal) {
  modal.classList.remove('modal--open');
  modal.setAttribute('aria-hidden', 'true');
  document.body.classList.remove('modal-open');
}

if (historyModal) {
  const body = document.getElementById('historyBody');

  document.addEventListener('click', async event => {
    const button = event.target.closest('[data-history]');
    if (!button) return;
    const id = button.dataset.history;
    document.getElementById('historyTitle').textContent = `История бронирования #${id}`;
    body.innerHTML = '<div class="loader"><span class="spinner" aria-hidden="true"></span> Загружаем историю…</div>';
    openModal(historyModal);

    try {
      const result = await apiFetch('api/bookings.php', { params: { id } });
      body.innerHTML = result.history.length
        ? `<ol class="timeline">${result.history.map(item => `
            <li class="timeline__item">
              <time>${escapeHtml(item.changed_at)}</time>
              <span class="badge badge--${escapeHtml(item.new_status)}">${escapeHtml(item.label)}</span>
              <span class="text-muted">${escapeHtml(item.note || '')} · ${escapeHtml(item.by)}</span>
            </li>`).join('')}</ol>`
        : '<p class="text-muted">История пуста</p>';
    } catch (error) {
      body.innerHTML = `<p class="form-alert form-alert--error">${escapeHtml(error.message)}</p>`;
    }
  });

  historyModal.addEventListener('click', event => {
    if (event.target === historyModal || event.target.closest('[data-close-modal]')) closeModal(historyModal);
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && historyModal.classList.contains('modal--open')) closeModal(historyModal);
  });
}

/* ---------- Форма тура ---------- */
const tourForm = document.getElementById('tourForm');

if (tourForm) {
  const f = tourForm.elements;
  const preview = document.getElementById('imagePreview');

  function updatePreview() {
    const value = f.image.value.trim();
    if (f.image_file.files[0]) return;
    if (!value) preview.src = preview.dataset.placeholder;
    else preview.src = /^https?:\/\//.test(value) ? value : `${preview.dataset.base}/${value}`;
  }

  f.image.addEventListener('input', updatePreview);
  preview.addEventListener('error', () => {
    if (preview.src !== preview.dataset.placeholder) preview.src = preview.dataset.placeholder;
  });
  f.image_file.addEventListener('change', () => {
    clearError(f.image_file);
    if (!f.image_file.files[0]) return updatePreview();
    if (!validatePhoto(f.image_file)) return;
    preview.src = URL.createObjectURL(f.image_file.files[0]);
  });

  enableLiveValidation(tourForm);
  tourForm.addEventListener('submit', event => {
    clearFormErrors(tourForm);
    let isValid = true;

    const title = f.title.value.trim();
    if (title === '') isValid = fail(f.title, 'Введите название тура');
    else if (title.length < 5) isValid = fail(f.title, 'Название должно содержать минимум 5 символов');
    if (!validateRequired(f.country, 'Укажите страну')) isValid = false;
    if (!validateRequired(f.city, 'Укажите город')) isValid = false;
    if (!validateRequired(f.type, 'Выберите тип отдыха')) isValid = false;
    if (!validateRequired(f.hotel, 'Укажите название отеля')) isValid = false;

    const nights = Number(f.nights.value);
    if (!isWholeNumber(f.nights.value) || nights < 1 || nights > 30) isValid = fail(f.nights, 'Количество ночей — целое число от 1 до 30');
    const price = Number(f.price.value);
    if (!isWholeNumber(f.price.value) || price < 1000 || price > 10000000) isValid = fail(f.price, 'Цена — целое число от 1 000 до 10 000 000 ₽');
    const rating = Number(String(f.rating.value).replace(',', '.'));
    if (isEmpty(f.rating.value) || Number.isNaN(rating) || rating < 1 || rating > 5) isValid = fail(f.rating, 'Рейтинг — число от 1 до 5, например 4.7');

    const image = f.image.value.trim();
    if (!f.image_file.files[0]) {
      if (image === '') isValid = fail(f.image, 'Укажите путь к фото или загрузите файл');
      else if (!PATTERNS.image.test(image)) isValid = fail(f.image, 'Путь должен начинаться с https://, images/ или uploads/');
    } else if (!validatePhoto(f.image_file)) {
      isValid = false;
    }

    if (f.description.value.trim().length < 20) isValid = fail(f.description, 'Описание должно содержать минимум 20 символов');
    if (f.features.value.split('\n').filter(line => line.trim()).length === 0) isValid = fail(f.features, 'Добавьте хотя бы одну особенность тура');

    if (!isValid) {
      event.preventDefault();
      showFormAlert(tourForm, 'Исправьте ошибки в отмеченных полях');
      focusFirstError(tourForm);
    }
  });
}
