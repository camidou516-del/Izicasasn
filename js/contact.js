/**
 * Izicasa — Formulaire de contact (envoi PHP)
 */
(function () {
  'use strict';

  const form = document.getElementById('contact-form');
  if (!form) return;

  const successMsg = document.getElementById('form-success');
  const errorMsg = document.getElementById('form-error');
  const submitBtn = form.querySelector('[type="submit"]');
  const defaultBtnText = submitBtn ? submitBtn.textContent : '';

  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    hideMessages();

    const nom = form.querySelector('[name="nom"]');
    const tel = form.querySelector('[name="telephone"]');
    const email = form.querySelector('[name="email"]');

    if (!nom.value.trim() || !tel.value.trim() || !email.value.trim()) {
      showError('Veuillez remplir tous les champs obligatoires.');
      return;
    }

    setLoading(true);

    try {
      const response = await fetch('api/contact.php', {
        method: 'POST',
        body: new FormData(form),
        headers: {
          Accept: 'application/json',
        },
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        showError(data.message || 'Une erreur est survenue. Veuillez réessayer.');
        return;
      }

      showSuccess(data.message);
      form.reset();
    } catch (err) {
      showError('Impossible de contacter le serveur. Vérifiez votre connexion.');
    } finally {
      setLoading(false);
    }
  });

  function hideMessages() {
    if (successMsg) successMsg.classList.remove('visible');
    if (errorMsg) errorMsg.classList.remove('visible');
  }

  function showSuccess(message) {
    if (!successMsg) return;
    successMsg.textContent = message;
    successMsg.classList.add('visible');

    setTimeout(function () {
      successMsg.classList.remove('visible');
    }, 8000);
  }

  function showError(message) {
    if (!errorMsg) return;
    errorMsg.textContent = message;
    errorMsg.classList.add('visible');
  }

  function setLoading(isLoading) {
    if (!submitBtn) return;
    submitBtn.disabled = isLoading;
    submitBtn.textContent = isLoading ? 'Envoi en cours…' : defaultBtnText;
  }
})();
