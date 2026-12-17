// ============================================================================== //
// form component
// ============================================================================== //

// Submits form-builder forms with fetch so the success state appears in place
// instead of a full reload that drops people back at the top of the page.
// Without JS the form posts normally and redirects back to its anchor.
//
// Forms with spam protection may carry Cloudflare Turnstile: its script loads
// the first time someone starts filling the form in, the check runs in the
// background, and the widget only shows if Cloudflare wants a click. Submits
// wait for its token, which travels with the form as cf-turnstile-response.

// selectors
const FORM_SELECTOR = '[data-form-builder]';
const SUCCESS_TEMPLATE_SELECTOR = 'template[data-form-success]';
const FIELD_SELECTOR = '.form__field';
const FIELDS_SELECTOR = '.form__fields';
const TURNSTILE_SELECTOR = '[data-turnstile-sitekey]';

// classes
const BUSY_CLASS = 'is-busy';
const FIELD_ERROR_CLASS = 'form__field--error';
const ERROR_CLASS = 'form__error';
const FORM_ERROR_CLASS = 'form__error--form';
const INTERACTIVE_CLASS = 'is-interactive';

// settings
const TURNSTILE_SCRIPT = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

let turnstileScript = null;

export function init() {
  document.querySelectorAll(FORM_SELECTOR).forEach(setupForm);
}

function setupForm(form) {
  const turnstile = setupTurnstile(form);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (form.classList.contains(BUSY_CLASS)) return;

    // let the browser flag empty required fields and bad emails first
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }

    form.classList.add(BUSY_CLASS);
    clearErrors(form);

    try {
      await turnstile?.ready();

      const response = await fetch(form.action || window.location.href, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },
      });
      const data = await response.json();

      if (data.success) {
        if (data.redirect) {
          window.location.href = data.redirect;
          return;
        }
        showSuccess(form);
        return;
      }

      // a Turnstile token only works once, so get a fresh one for the retry
      turnstile?.reset();
      showErrors(form, data.errors ?? {});
    } catch {
      // network or server trouble: fall back to a normal post
      form.submit();
    } finally {
      form.classList.remove(BUSY_CLASS);
    }
  });
}

function loadTurnstile() {
  turnstileScript ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = TURNSTILE_SCRIPT;
    script.async = true;
    script.onload = () => resolve(window.turnstile);
    script.onerror = reject;
    document.head.append(script);
  });

  return turnstileScript;
}

function setupTurnstile(form) {
  const container = form.querySelector(TURNSTILE_SELECTOR);
  if (!container) return null;

  let started = null;
  let widgetId = null;
  let token = null;
  let waiting = [];

  // hands the token (or null, if Turnstile failed) to any submit waiting on it
  const settle = (value) => {
    token = value;
    waiting.forEach((resolve) => resolve(value));
    waiting = [];
  };

  const start = () => {
    started ??= loadTurnstile()
      .then((turnstile) => {
        widgetId = turnstile.render(container, {
          sitekey: container.dataset.turnstileSitekey,
          appearance: 'interaction-only',
          theme: 'auto',
          size: 'flexible',
          callback: settle,
          'expired-callback': () => { token = null; },
          // the server then explains, and a retry starts a fresh check
          'error-callback': () => settle(null),
          'before-interactive-callback': () => container.classList.add(INTERACTIVE_CLASS),
          'after-interactive-callback': () => container.classList.remove(INTERACTIVE_CLASS),
        });
      })
      // blocked or offline: submit anyway and let the server explain
      .catch(() => settle(null));

    return started;
  };

  // start checking as soon as someone begins filling the form in
  form.addEventListener('focusin', start, { once: true });

  return {
    ready() {
      start();
      return token ? Promise.resolve(token) : new Promise((resolve) => waiting.push(resolve));
    },
    reset() {
      token = null;
      if (widgetId !== null) window.turnstile.reset(widgetId);
    },
  };
}

function showSuccess(form) {
  const template = form.querySelector(SUCCESS_TEMPLATE_SELECTOR);
  if (!template) return;

  const success = template.content.firstElementChild.cloneNode(true);
  form.replaceWith(success);
  success.setAttribute('tabindex', '-1');
  success.focus({ preventScroll: true });
}

function showErrors(form, errors) {
  let first = null;
  const general = [];

  Object.entries(errors).forEach(([handle, message]) => {
    const input = form.querySelector(`[name="fields[${handle}]"], [name="fields[${handle}][]"]`);
    const field = input?.closest(FIELD_SELECTOR);

    // errors that aren't about one field, like Turnstile's
    if (!field) {
      general.push(message);
      return;
    }

    const error = document.createElement('p');
    error.className = ERROR_CLASS;
    error.id = `${input.id}-error`;
    error.textContent = message;

    field.classList.add(FIELD_ERROR_CLASS);
    field.append(error);
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', error.id);
    first ??= input;
  });

  if (general.length) {
    const error = document.createElement('p');
    error.className = `${ERROR_CLASS} ${FORM_ERROR_CLASS}`;
    error.setAttribute('role', 'alert');
    error.textContent = general.join(' ');
    form.querySelector(FIELDS_SELECTOR)?.append(error);
  }

  first?.focus();
}

function clearErrors(form) {
  form.querySelectorAll(`.${ERROR_CLASS}`).forEach((error) => error.remove());
  form.querySelectorAll(`.${FIELD_ERROR_CLASS}`).forEach((field) => field.classList.remove(FIELD_ERROR_CLASS));
  form.querySelectorAll('[aria-invalid]').forEach((input) => {
    input.removeAttribute('aria-invalid');
    input.removeAttribute('aria-describedby');
  });
}

// Modular scripts are injected as standalone <script type="module"> tags by the asset registry
// Self-initialise, while keeping the named export so main.js can drive it too
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
  init();
}
