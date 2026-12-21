(() => {
  const input = document.getElementById('employee-search');
  const status = document.getElementById('directory-status');
  const results = document.getElementById('directory-results');
  const template = document.getElementById('employee-row');
  const pager = document.getElementById('directory-pager');
  const prev = document.getElementById('directory-prev');
  const next = document.getElementById('directory-next');
  let timer, request;

  function employeeRow({ nama, email }) {
    const row = template.content.cloneNode(true);
    row.querySelector('.initials').textContent = nama.trim().split(/\s+/).slice(0, 2)
      .map(word => Array.from(word)[0]).join('').toUpperCase();
    row.querySelector('h2').textContent = nama;
    row.querySelector('.email').textContent = email;
    const button = row.querySelector('button');
    button.setAttribute('aria-label', 'Salin email ' + nama);
    button.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(email);
        button.textContent = 'Tersalin';
        setTimeout(() => { button.textContent = 'Salin'; }, 2000);
      } catch {
        if (button.isConnected) status.textContent = 'Pilih alamat email lalu salin secara manual.';
      }
    });
    return row;
  }

  async function search(q, page = 1, navigating = false) {
    request?.abort();
    prev.disabled = next.disabled = true;
    status.textContent = q ? 'Mencari…' : 'Memuat direktori…';
    request = new AbortController();
    const { signal } = request;
    const url = new URL(input.dataset.url);
    url.searchParams.set('q', q);
    url.searchParams.set('page', page);
    try {
      const response = await fetch(url, { signal, headers: { Accept: 'application/json' } });
      if (signal.aborted) return;
      if (response.status === 429) {
        status.textContent = 'Terlalu banyak pencarian. Coba lagi dalam satu menit.';
        return;
      }
      if (!response.ok) throw new Error();
      const { data: employees, total, last } = await response.json();
      if (signal.aborted) return;
      results.replaceChildren(...employees.map(employeeRow));
      results.hidden = !employees.length;
      const end = Math.min(page * 10, total);
      status.textContent = employees.length
        ? 'Menampilkan ' + (end - employees.length + 1) + '–' + end + ' dari ' + total.toLocaleString('id-ID') + ' karyawan.'
        : (q ? 'Karyawan tidak ditemukan.' : 'Belum ada data karyawan.');
      pager.hidden = last <= 1;
      pager.querySelector('span').textContent = page + ' / ' + last;
      prev.onclick = page > 1 ? () => search(q, page - 1, true) : null;
      next.onclick = page < last ? () => search(q, page + 1, true) : null;
      if (navigating) {
        status.focus({ preventScroll: true });
        input.scrollIntoView({ block: 'start' });
      }
    } catch {
      if (!signal.aborted) status.textContent = 'Pencarian gagal. Silakan coba lagi.';
    } finally {
      if (!signal.aborted) {
        prev.disabled = !prev.onclick;
        next.disabled = !next.onclick;
      }
    }
  }

  function schedule(event) {
    clearTimeout(timer);
    request?.abort();
    pager.hidden = true;
    results.hidden = true;
    results.replaceChildren();
    const q = input.value.trim();
    if (event.isComposing || (q && Array.from(q).length < 3)) {
      status.textContent = 'Ketik minimal 3 karakter untuk mencari.';
      return;
    }
    status.textContent = 'Mencari…';
    timer = setTimeout(() => search(q), 200);
  }

  input.addEventListener('input', schedule);
  input.addEventListener('compositionend', schedule);
  search('');
})();
