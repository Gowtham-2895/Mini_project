// Global UI helpers
document.addEventListener('DOMContentLoaded', () => {
  const tg = document.getElementById('sidebarToggle');
  if (tg) tg.addEventListener('click', () => document.getElementById('sidebar').classList.toggle('show'));

  // DataTables auto-init
  if (window.jQuery && jQuery.fn.dataTable) {
    jQuery('table.datatable').DataTable({ pageLength: 25, order: [] });
  }
});

function toast(msg, type='success'){
  const host = document.getElementById('toastHost'); if(!host) return alert(msg);
  const el = document.createElement('div');
  el.className = `toast align-items-center text-bg-${type} border-0 show`;
  el.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div>
    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
  host.appendChild(el);
  setTimeout(()=>el.remove(), 4000);
}

// Dynamic line item helper used by PO / SO forms
function addLineRow(tableId, opts){
  const tbody = document.querySelector(`#${tableId} tbody`);
  const idx = tbody.children.length;
  const productOptions = window.__PRODUCT_OPTIONS__ || '';
  const showDisc = !!opts?.discount;
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><select name="items[${idx}][product_id]" class="form-select form-select-sm prod" required>${productOptions}</select></td>
    <td><input type="number" min="1" name="items[${idx}][quantity]" value="1" class="form-control form-control-sm qty" required></td>
    <td><input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" value="0" class="form-control form-control-sm price" required></td>
    ${showDisc?`<td><input type="number" step="0.01" min="0" max="100" name="items[${idx}][discount_pct]" value="0" class="form-control form-control-sm disc"></td>`:''}
    <td class="text-end line-total">₹0.00</td>
    <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove();recalcTotals('${tableId}',${showDisc?1:0})"><i class="bi bi-x"></i></button></td>`;
  tbody.appendChild(tr);
  tr.querySelectorAll('input,select').forEach(el => el.addEventListener('input', ()=>recalcTotals(tableId, showDisc?1:0)));
}

function recalcTotals(tableId, hasDisc){
  let sub = 0;
  document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
    const q = parseFloat(tr.querySelector('.qty')?.value||0);
    const p = parseFloat(tr.querySelector('.price')?.value||0);
    const d = hasDisc ? parseFloat(tr.querySelector('.disc')?.value||0) : 0;
    const line = q*p*(1 - d/100);
    tr.querySelector('.line-total').textContent = '₹' + line.toFixed(2);
    sub += line;
  });
  const gst = sub * 0.18;
  const grand = sub + gst;
  const fmt = n => '₹' + n.toFixed(2);
  const set = (id,v) => { const e=document.getElementById(id); if(e) e.textContent = fmt(v); };
  set('subTotal', sub); set('gstTotal', gst); set('grandTotal', grand);
  const sh = document.getElementById('subTotalHidden');   if(sh) sh.value = sub.toFixed(2);
  const gh = document.getElementById('gstTotalHidden');   if(gh) gh.value = gst.toFixed(2);
  const th = document.getElementById('grandTotalHidden'); if(th) th.value = grand.toFixed(2);
}
