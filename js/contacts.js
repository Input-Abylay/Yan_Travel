/* =========================================================
   contacts.js — проверка формы обратной связи до отправки
   ========================================================= */

const contactForm = document.getElementById('contactForm');
enableLiveValidation(contactForm);

contactForm.addEventListener('submit', event => {
  clearFormErrors(contactForm);
  const f = contactForm.elements;
  let isValid = true;

  if (!validateName(f.name, 'Ваше имя')) isValid = false;
  if (!validateEmail(f.email)) isValid = false;
  if (!validateRequired(f.topic, 'Выберите тему обращения')) isValid = false;
  if (!validateLength(f.message, 10, 1000, 'Напишите сообщение')) isValid = false;

  if (!isValid) {
    event.preventDefault();
    showFormAlert(contactForm, 'Проверьте правильность заполнения отмеченных полей');
    focusFirstError(contactForm);
    return;
  }
  contactForm.querySelector('[type="submit"]').disabled = true;
});
