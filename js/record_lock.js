// Acquire/release record locks for PO and SO edit forms.
(function(){
  const form = document.querySelector('form[data-lock-table]');
  if(!form) return;
  const table = form.dataset.lockTable;
  const id    = form.dataset.lockId;
  if(!id || id === '0') return;

  function lock(){
    fetch(`api/record_lock.php?action=lock&table=${encodeURIComponent(table)}&id=${id}`)
      .then(r=>r.json()).then(j=>{
        if(j.locked_by_other){
          const banner = document.getElementById('lockBanner');
          if(banner){
            banner.classList.remove('d-none');
            banner.querySelector('.who').textContent = j.holder_name || 'Another user';
          }
        }
      }).catch(()=>{});
  }
  function release(){
    navigator.sendBeacon?.(`api/record_lock.php?action=release&table=${encodeURIComponent(table)}&id=${id}`);
  }
  lock();
  setInterval(lock, 60000);     // refresh lock every minute
  window.addEventListener('beforeunload', release);
})();
