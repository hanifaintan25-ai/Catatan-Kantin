(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function fmt(n) { return n ? String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; }

  /* Input jumlah: otomatis diberi titik ribuan (server mengambil angkanya saja). */
  $$('[data-money]').forEach(function (i) { i.value = fmt(i.value.replace(/\D/g, '')); });
  document.addEventListener('input', function (e) {
    if (e.target.matches && e.target.matches('[data-money]')) e.target.value = fmt(e.target.value.replace(/\D/g, ''));
  });

  /* Form tambah / ubah transaksi */
  function syncType() {
    var out = ($('#txn-form input[name=type]:checked') || {}).value === 'pengeluaran';
    $('#cat-block').hidden = !out;
    $('#txn-desc').placeholder = out ? 'Contoh: Beli beras 5 kg' : 'Contoh: Penjualan nasi kuning';
  }
  window.openTransactionForm = function (d) {
    var dlg = $('#txn-dialog'), form = $('#txn-form'), edit = d.mode === 'edit';
    $('#txn-title').textContent = edit ? 'Ubah transaksi' : 'Tambah transaksi';
    form.action = edit ? form.dataset.updateUrl.replace('__ID__', d.id) : form.dataset.storeUrl;
    $('#txn-method').disabled = !edit;
    $('#txn-mode').value = edit ? 'edit' : 'create';
    $('#txn-id').value = edit ? d.id : '';
    if (!d.keep) { // d.keep = dibuka ulang setelah gagal validasi: biarkan isian lama
      $$('.err', dlg).forEach(function (x) { x.remove(); });
      $('#txn-date').value = d.date || form.dataset.today;
      $$('input[name=type]', form).forEach(function (r) { r.checked = r.value === (d.type || 'pemasukan'); });
      $('#txn-desc').value = d.description || '';
      $$('input[name=category]', form).forEach(function (r) { r.checked = r.value === d.category; });
      $('#txn-amount').value = fmt(d.amount || '');
      $('#txn-note').value = d.note || '';
    }
    syncType();
    if (!dlg.open) dlg.showModal();
    $('#txn-desc').focus();
  };
  document.addEventListener('change', function (e) {
    if (e.target.name === 'type' && e.target.closest('#txn-form')) syncType();
  });

  /* Klik: buka/tutup dialog, menu baris, dsb. */
  document.addEventListener('click', function (e) {
    var t = e.target;
    var c = t.closest('[data-txn-create]');
    if (c) { openTransactionForm({ mode: 'create', date: c.dataset.date }); return; }
    var ed = t.closest('[data-txn-edit]');
    if (ed) {
      ed.closest('details').removeAttribute('open');
      var p = JSON.parse(ed.dataset.txnEdit); p.mode = 'edit'; openTransactionForm(p); return;
    }
    var del = t.closest('[data-txn-delete]');
    if (del) {
      del.closest('details').removeAttribute('open');
      var f = $('#del-form');
      f.action = f.dataset.url.replace('__ID__', del.dataset.id);
      $('#del-label').textContent = del.dataset.label;
      $('#del-dialog').showModal(); return;
    }
    var ts = t.closest('[data-target-set]');
    if (ts) { $('#target-dialog').showModal(); $('#target-amount').focus(); return; }
    var cl = t.closest('[data-close]');
    if (cl) { cl.closest('dialog').close(); return; }
    if (t.tagName === 'DIALOG') { t.close(); return; } // klik di luar kotak dialog
    $$('details.rowmenu[open]').forEach(function (d) { if (!d.contains(t)) d.removeAttribute('open'); });
  });

  /* Filter: submit otomatis saat pilihan berubah; pencarian setelah berhenti mengetik. */
  $$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
  var q = $('[data-search]');
  if (q) {
    var tm;
    q.addEventListener('input', function () {
      clearTimeout(tm);
      tm = setTimeout(function () { try { sessionStorage.setItem('refocus-q', '1'); } catch (e) {} q.form.submit(); }, 500);
    });
    try {
      if (sessionStorage.getItem('refocus-q')) {
        sessionStorage.removeItem('refocus-q');
        q.focus(); q.setSelectionRange(q.value.length, q.value.length);
      }
    } catch (e) {}
  }

  /* Toast */
  var toast = $('#toast');
  if (toast && toast.classList.contains('show')) setTimeout(function () { toast.classList.remove('show'); }, 5000);
})();
