/**
 * Interactividad ligera sin dependencias:
 * - menú móvil
 * - selects dependientes área → tema → subtema
 * - confirmaciones antes de acciones destructivas
 * - atajos de teclado en la práctica (A–E y Enter)
 */

document.addEventListener('DOMContentLoaded', () => {
  // Menú móvil / barra lateral
  document.querySelectorAll('[data-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.toggle);
      if (!target) return;
      target.classList.toggle('hidden');
      btn.setAttribute('aria-expanded', String(!target.classList.contains('hidden')));
    });
  });

  // Selects dependientes: <select data-depends-on="id-del-padre"> con <option data-parent="valor">
  document.querySelectorAll('select[data-depends-on]').forEach((child) => {
    const parent = document.getElementById(child.dataset.dependsOn);
    if (!parent) return;

    const options = Array.from(child.querySelectorAll('option[data-parent]'));

    const refresh = (resetValue) => {
      const value = parent.value;
      let currentStillValid = false;
      options.forEach((opt) => {
        const visible = value !== '' && opt.dataset.parent === value;
        opt.hidden = !visible;
        opt.disabled = !visible;
        if (visible && opt.selected) currentStillValid = true;
      });
      if (resetValue && !currentStillValid) {
        child.value = '';
      }
      child.disabled = value === '' || options.every((o) => o.hidden);
      child.dispatchEvent(new Event('refresh'));
    };

    parent.addEventListener('change', () => {
      refresh(true);
      child.dispatchEvent(new Event('change'));
    });
    parent.addEventListener('refresh', () => refresh(true));
    refresh(false);
  });

  // Confirmación antes de enviar formularios marcados
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // Autoenvío de filtros
  document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.querySelectorAll('select').forEach((select) => {
      select.addEventListener('change', () => form.requestSubmit());
    });
  });

  // Práctica: atajos de teclado
  const answerForm = document.getElementById('answer-form');
  if (answerForm) {
    const submit = answerForm.querySelector('button[type="submit"]');
    const radios = Array.from(answerForm.querySelectorAll('input[type="radio"]'));
    const updateButton = () => {
      if (submit) submit.disabled = !radios.some((r) => r.checked);
    };
    radios.forEach((r) => r.addEventListener('change', updateButton));
    updateButton();

    document.addEventListener('keydown', (event) => {
      if (event.target.closest('input[type="text"], textarea, select')) return;
      const key = event.key.toUpperCase();
      const radio = radios.find((r) => r.dataset.label === key);
      if (radio) {
        radio.checked = true;
        updateButton();
        radio.focus();
      } else if (event.key === 'Enter' && radios.some((r) => r.checked)) {
        event.preventDefault();
        answerForm.requestSubmit();
      }
    });

    answerForm.addEventListener('submit', () => {
      if (submit) {
        submit.disabled = true;
        submit.textContent = 'Enviando…';
      }
    });
  }

  // Cerrar avisos
  document.querySelectorAll('[data-dismiss]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('[data-dismissible]')?.remove());
  });
});

/**
 * Simulacro: una pregunta a la vez, guardado automático, navegación,
 * marcas de revisión y temporizador. El servidor valida el tiempo;
 * aquí solo se muestra la cuenta regresiva y se entrega al llegar a cero.
 */
document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('simulation');
  if (!root) return;

  const form = document.getElementById('simulation-form');
  const items = Array.from(root.querySelectorAll('[data-item]'));
  const navButtons = new Map(Array.from(root.querySelectorAll('[data-goto]')).map((b) => [b.dataset.goto, b]));
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  const saveUrl = root.dataset.saveUrl;
  const statusEl = root.querySelector('[data-save-status]');
  const answeredEl = root.querySelector('[data-answered-count]');
  const dialog = root.querySelector('[data-submit-dialog]');
  let current = 0;
  let submitting = false;

  const isAnswered = (item) => !!item.querySelector('input[type="radio"]:checked');
  const isFlagged = (item) => item.querySelector('[data-flag]').checked;

  const paintNav = () => {
    items.forEach((item, i) => {
      const btn = navButtons.get(item.dataset.item);
      if (!btn) return;
      const answered = isAnswered(item);
      const flagged = isFlagged(item);
      btn.className = 'nav-cell relative flex aspect-square items-center justify-center rounded-lg text-xs font-semibold ring-inset transition '
        + (flagged ? 'bg-amber-400 text-white ring-1 ring-amber-500 '
          : answered ? 'bg-turq-500 text-white ring-1 ring-turq-600 '
            : 'bg-white text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50 ')
        + (i === current ? 'outline-2 outline-offset-1 outline-navy-900' : '');
      btn.setAttribute('aria-current', i === current ? 'step' : 'false');
    });
    answeredEl.textContent = items.filter(isAnswered).length;
  };

  const show = (index) => {
    current = Math.max(0, Math.min(items.length - 1, index));
    items.forEach((item, i) => item.classList.toggle('hidden', i !== current));
    paintNav();
    const top = root.getBoundingClientRect().top + window.scrollY - 8;
    if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
  };

  const setStatus = (text, cls) => {
    statusEl.textContent = text;
    statusEl.className = cls;
  };

  // Guarda en el servidor; reintenta una vez si falla la red.
  const save = async (itemId, payload, retry = true) => {
    setStatus('Guardando…', 'text-slate-400');
    try {
      const res = await fetch(`${saveUrl}/${itemId}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(payload),
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        setStatus('Guardado ✓', 'text-emerald-600');
        if (typeof data.remaining === 'number') syncTimer(data.remaining);
      } else if (data.expired) {
        expire();
      } else {
        setStatus(data.message || 'No se pudo guardar', 'text-rose-600');
      }
    } catch (e) {
      if (retry) {
        setTimeout(() => save(itemId, payload, false), 1500);
      } else {
        setStatus('Sin conexión: se guardará al entregar', 'text-amber-600');
      }
    }
  };

  items.forEach((item, i) => {
    if (i !== 0) item.classList.add('hidden');
    item.querySelectorAll('input[type="radio"]').forEach((radio) => {
      radio.addEventListener('change', () => {
        paintNav();
        save(item.dataset.item, { alternative_id: Number(radio.value) });
      });
    });
    item.querySelector('[data-flag]').addEventListener('change', (e) => {
      paintNav();
      save(item.dataset.item, { flagged: e.target.checked });
    });
    item.querySelector('[data-clear]')?.addEventListener('click', () => {
      item.querySelectorAll('input[type="radio"]').forEach((r) => { r.checked = false; });
      paintNav();
      save(item.dataset.item, { alternative_id: null });
    });
    item.querySelector('[data-prev]')?.addEventListener('click', () => show(i - 1));
    item.querySelector('[data-next]')?.addEventListener('click', () => show(i + 1));
  });

  navButtons.forEach((btn, id) => {
    btn.addEventListener('click', () => show(items.findIndex((it) => it.dataset.item === id)));
  });

  // Atajos: A–E elige, flechas navegan, M marca.
  document.addEventListener('keydown', (event) => {
    if (dialog.open || event.target.closest('input[type="text"], textarea')) return;
    const item = items[current];
    const key = event.key.toUpperCase();
    const radio = item.querySelector(`input[type="radio"][data-label="${key}"]`);
    if (radio) {
      radio.checked = true;
      radio.dispatchEvent(new Event('change'));
    } else if (event.key === 'ArrowRight') {
      show(current + 1);
    } else if (event.key === 'ArrowLeft') {
      show(current - 1);
    } else if (key === 'M') {
      const flag = item.querySelector('[data-flag]');
      flag.checked = !flag.checked;
      flag.dispatchEvent(new Event('change'));
    }
  });

  // Confirmación de entrega
  root.querySelectorAll('[data-open-submit]').forEach((btn) => btn.addEventListener('click', () => {
    const answered = items.filter(isAnswered).length;
    root.querySelector('[data-summary-answered]').textContent = answered;
    root.querySelector('[data-summary-pending]').textContent = items.length - answered;
    root.querySelector('[data-summary-flagged]').textContent = items.filter(isFlagged).length;
    root.querySelector('[data-summary-hint]').textContent = items.length - answered > 0
      ? `Tienes ${items.length - answered} sin responder. Después de entregar no podrás cambiar tus respuestas.`
      : 'Después de entregar no podrás cambiar tus respuestas.';
    dialog.showModal();
  }));
  root.querySelector('[data-close-submit]').addEventListener('click', () => dialog.close());

  form.addEventListener('submit', () => {
    submitting = true;
  });

  // Temporizador
  const timerEl = root.querySelector('[data-timer]');
  let deadline = Date.now() + Number(root.dataset.remaining) * 1000;

  function syncTimer(remainingSeconds) {
    deadline = Date.now() + remainingSeconds * 1000;
  }

  function expire() {
    if (submitting) return;
    submitting = true;
    const overlay = root.querySelector('[data-expired-overlay]');
    overlay.classList.remove('hidden');
    overlay.classList.add('flex');
    root.querySelector('[data-auto-field]').value = '1';
    form.submit();
  }

  const tick = () => {
    const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    const h = Math.floor(left / 3600);
    const m = Math.floor((left % 3600) / 60);
    const s = left % 60;
    timerEl.textContent = (h ? `${h}:${String(m).padStart(2, '0')}` : String(m).padStart(2, '0')) + ':' + String(s).padStart(2, '0');
    timerEl.parentElement.classList.toggle('bg-rose-600', left <= 60);
    timerEl.parentElement.classList.toggle('bg-navy-900', left > 60);
    if (left === 0) {
      expire();
    } else {
      setTimeout(tick, 250);
    }
  };
  tick();

  // Aviso al salir sin entregar (las respuestas ya están guardadas).
  window.addEventListener('beforeunload', (event) => {
    if (!submitting) {
      event.preventDefault();
    }
  });

  show(0);
});

/** Flashcards: revelar la respuesta y valorar con el teclado (espacio, 1, 2, 3). */
document.addEventListener('DOMContentLoaded', () => {
  const root = document.getElementById('flashcard-study');
  if (!root) return;

  const back = root.querySelector('[data-back]');
  const reveal = root.querySelector('[data-reveal]');
  const ratings = root.querySelector('[data-ratings]');
  let revealed = false;
  let sent = false;

  const show = () => {
    if (revealed) return;
    revealed = true;
    back.classList.remove('hidden');
    reveal.classList.add('hidden');
    ratings.classList.remove('hidden');
    ratings.querySelector('[data-rating-key="3"] button')?.focus({ preventScroll: true });
  };

  reveal.addEventListener('click', show);
  root.querySelectorAll('[data-rating-key]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (sent) e.preventDefault();
      sent = true;
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.target.closest('input, textarea, select')) return;
    if (!revealed && (event.key === ' ' || event.key === 'Enter')) {
      event.preventDefault();
      show();
    } else if (revealed && ['1', '2', '3'].includes(event.key)) {
      const form = root.querySelector(`[data-rating-key="${event.key}"]`);
      if (form && !sent) {
        sent = true;
        form.submit();
      }
    }
  });
});

/** Tooltips de los gráficos: cualquier elemento con data-tip. */
document.addEventListener('DOMContentLoaded', () => {
  const targets = document.querySelectorAll('[data-tip]');
  if (!targets.length) return;

  const tip = document.createElement('div');
  tip.setAttribute('role', 'tooltip');
  tip.className = 'pointer-events-none fixed z-50 hidden max-w-xs rounded-lg bg-navy-950 px-3 py-2 text-xs text-white shadow-lg';
  document.body.appendChild(tip);

  const move = (e) => {
    const pad = 12;
    let x = e.clientX + pad;
    let y = e.clientY + pad;
    const r = tip.getBoundingClientRect();
    if (x + r.width > window.innerWidth - 8) x = e.clientX - r.width - pad;
    if (y + r.height > window.innerHeight - 8) y = e.clientY - r.height - pad;
    tip.style.left = `${x}px`;
    tip.style.top = `${y}px`;
  };

  targets.forEach((el) => {
    el.addEventListener('mouseenter', (e) => {
      tip.textContent = el.dataset.tip;
      tip.classList.remove('hidden');
      move(e);
    });
    el.addEventListener('mousemove', move);
    el.addEventListener('mouseleave', () => tip.classList.add('hidden'));
  });
});

/** Corazones y celebraciones. */
document.addEventListener('DOMContentLoaded', () => {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const hearts = (n = 18) => {
    if (reduced) return;
    const symbols = ['💗', '💖', '💕', '❤️', '✨'];
    for (let i = 0; i < n; i++) {
      const h = document.createElement('span');
      h.className = 'floating-heart';
      h.textContent = symbols[i % symbols.length];
      h.style.left = `${Math.random() * 100}vw`;
      h.style.fontSize = `${16 + Math.random() * 22}px`;
      h.style.setProperty('--d', `${2.8 + Math.random() * 2}s`);
      h.style.setProperty('--r', `${-30 + Math.random() * 60}deg`);
      h.style.animationDelay = `${Math.random() * 0.9}s`;
      document.body.appendChild(h);
      setTimeout(() => h.remove(), 6000);
    }
  };
  window.psicoHearts = hearts;

  const celebration = document.querySelector('[data-celebration]');
  if (celebration) {
    hearts(28);
    celebration.querySelector('[data-close-celebration]')?.addEventListener('click', () => celebration.remove());
    celebration.addEventListener('click', (e) => { if (e.target === celebration) celebration.remove(); });
  }

  const toast = document.querySelector('[data-love-toast]');
  if (toast) {
    hearts(8);
  }

  // Botones que lanzan corazones (p. ej., al abrir una carta).
  document.querySelectorAll('[data-hearts]').forEach((el) => el.addEventListener('click', () => hearts(14)));
  if (document.querySelector('[data-hearts-on-load]')) hearts(16);
});

/* ---------- Modo claro / oscuro ---------- */
// partials/head aplica la preferencia guardada antes de pintar; aquí solo se cambia.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (! button) return;

    const dark = document.documentElement.classList.toggle('dark');
    try {
        localStorage.setItem('tema', dark ? 'oscuro' : 'claro');
    } catch (e) {
        // Sin almacenamiento (modo privado): el cambio dura hasta recargar.
    }
    document.querySelectorAll('[data-theme-toggle]').forEach((b) => b.setAttribute('aria-pressed', String(dark)));
});
