(() => {
  const editor = document.querySelector('[data-ot-document="nusantara-main"]');
  if (!editor) return;

  const form = editor.closest('form');
  const status = document.createElement('p');
  status.className = 'mt-2 text-xs font-semibold text-slate-500';
  status.setAttribute('role', 'status');
  status.setAttribute('aria-live', 'polite');
  status.textContent = 'Menghubungkan editor bersama...';
  editor.insertAdjacentElement('afterend', status);

  const apiUrl = '/rute-bus-lokal/ot.php';
  const clientId = crypto.randomUUID();
  let documentText = '';
  let revision = 0;
  let ready = false;
  let busy = false;
  let pending = null;
  let waitingSubmitter = null;
  let debounceTimer = null;

  function setStatus(message, isError = false) {
    status.textContent = message;
    status.className = `mt-2 text-xs font-semibold ${isError ? 'text-rose-600' : 'text-slate-500'}`;
  }

  function appendComponent(operation, type, value) {
    if ((type === 'retain' || type === 'delete') && value === 0) return;
    const previous = operation[operation.length - 1];
    if (type === 'insert' && previous?.insert !== undefined) {
      previous.insert += value;
    } else if (type !== 'insert' && previous?.[type] !== undefined) {
      previous[type] += value;
    } else {
      operation.push({ [type]: value });
    }
  }

  function diff(before, after) {
    const oldChars = Array.from(before);
    const newChars = Array.from(after);
    let prefix = 0;
    while (prefix < oldChars.length && prefix < newChars.length && oldChars[prefix] === newChars[prefix]) {
      prefix++;
    }

    let suffix = 0;
    while (
      suffix < oldChars.length - prefix
      && suffix < newChars.length - prefix
      && oldChars[oldChars.length - 1 - suffix] === newChars[newChars.length - 1 - suffix]
    ) {
      suffix++;
    }

    const operation = [];
    appendComponent(operation, 'retain', prefix);
    appendComponent(operation, 'delete', oldChars.length - prefix - suffix);
    appendComponent(operation, 'insert', newChars.slice(prefix, newChars.length - suffix).join(''));
    appendComponent(operation, 'retain', suffix);
    return operation;
  }

  function apply(text, operation) {
    const chars = Array.from(text);
    let cursor = 0;
    let result = '';
    for (const component of operation) {
      if (component.insert !== undefined) {
        result += component.insert;
      } else if (component.retain !== undefined) {
        result += chars.slice(cursor, cursor + component.retain).join('');
        cursor += component.retain;
      } else if (component.delete !== undefined) {
        cursor += component.delete;
      }
    }
    if (cursor !== chars.length) throw new Error('Operasi perubahan graf tidak cocok dengan dokumen.');
    return result;
  }

  async function request(url, options) {
    const response = await fetch(url, { cache: 'no-store', ...options });
    const data = await response.json();
    if (!response.ok || !data.ok) {
      throw new Error(data.error || `Permintaan gagal (${response.status}).`);
    }
    return data;
  }

  async function sendPending() {
    if (busy || !ready) return false;
    if (!pending) {
      const desiredText = editor.value;
      if (desiredText === documentText) return true;
      pending = {
        desiredText,
        payload: {
          clientId,
          operationId: crypto.randomUUID(),
          baseRevision: revision,
          operation: diff(documentText, desiredText),
        },
      };
    }

    busy = true;
    editor.readOnly = true;
    setStatus('Menerapkan dan menyelaraskan perubahan...');
    try {
      const result = await request(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(pending.payload),
      });
      revision = result.revision;
      documentText = result.text;
      editor.value = documentText;
      pending = null;
      editor.readOnly = false;
      busy = false;
      setStatus(`Tersinkron · revisi ${revision} · buka tab lain untuk mencoba kolaborasi.`);
      if (waitingSubmitter !== null && form) {
        const submitter = waitingSubmitter;
        waitingSubmitter = null;
        window.setTimeout(() => {
          if (submitter) form.requestSubmit(submitter);
          else form.requestSubmit();
        }, 0);
      }
      return true;
    } catch (error) {
      busy = false;
      setStatus(`${error.message} Perubahan lokal dipertahankan; mencoba ulang...`, true);
      window.setTimeout(sendPending, 1500);
      return false;
    } finally {
      if (!pending) busy = false;
    }
  }

  async function poll() {
    if (!ready || busy || pending || editor.value !== documentText) return;
    try {
      const result = await request(`${apiUrl}?action=poll&after=${revision}`);
      for (const change of result.operations) {
        if (change.revision !== revision + 1) {
          throw new Error('Riwayat revisi graf tidak berurutan; muat ulang halaman.');
        }
        documentText = apply(documentText, change.operation);
        revision = change.revision;
      }
      if (editor.value !== documentText) editor.value = documentText;
      setStatus(`Tersinkron · revisi ${revision} · pembaruan tab lain muncul otomatis.`);
    } catch (error) {
      setStatus(error.message, true);
    }
  }

  editor.readOnly = true;
  request(`${apiUrl}?action=snapshot`)
    .then((snapshot) => {
      documentText = snapshot.text;
      revision = snapshot.revision;
      editor.value = documentText;
      editor.readOnly = false;
      ready = true;
      setStatus(`Tersinkron · revisi ${revision} · pembaruan tab lain muncul otomatis.`);
    })
    .catch((error) => {
      setStatus(`Editor bersama tidak tersedia: ${error.message}`, true);
    });

  editor.addEventListener('input', () => {
    if (!ready || busy) return;
    window.clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(sendPending, 250);
  });

  if (form) {
    form.addEventListener('submit', (event) => {
      if (!ready || busy || pending || editor.value !== documentText) {
        event.preventDefault();
        if (ready) {
          waitingSubmitter = event.submitter || false;
          if (!busy) sendPending();
        } else {
          setStatus('Tunggu sampai editor tersinkron sebelum menghitung rute.');
        }
      }
    });
  }

  window.setInterval(poll, 800);
})();
