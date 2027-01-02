(() => {
  'use strict';
  // Pilih hanya menu yang diterbitkan SLiMS untuk pengguna ini.
  const target = new URLSearchParams(location.search).get('tujuan');
  const routes = new Map([['kilat', /\/quick_return\.php/],['cadangan',/\/backup\.php/],
    ['tambahbuku',/\/bibliography\/index\.php\?action=detail/],['tambahanggota',/\/membership\/index\.php\?action=detail/],
    ['usulan', /^Usulan Buku$/i],['dashboard',/^Dashboard Perpustakaan$/i],['visualisasi',/^Visualisasi Data$/i]]);
  if (routes.has(target) && window.jQuery) {
    const item = Array.from(document.querySelectorAll('#sidepan a.subMenuItem')).find(a =>
      routes.get(target).test(a.textContent.trim()) || routes.get(target).test(a.pathname+a.search));
    if (item) {
      let done = false;
      const jump = () => {
        if (done) return;
        done = true;
        item.click();
      };
      jQuery(document).one('ajaxStop',jump);
      window.addEventListener('load',()=>{ if (!jQuery.active) jump(); },{once:true});
    } else {
      const msg = document.createElement('div');
      msg.className='infoBox';
      msg.textContent='Menu belum aktif atau tidak tersedia untuk akun ini. Hubungi admin.';
      document.querySelector('#mainContent')?.before(msg);
    }
  }
})();

(() => {
  const form = document.getElementById('yp-scan');
  if (!form) return;
  const panel = document.getElementById('yp-kios');
  const full = document.getElementById('yp-full');
  const out = document.getElementById('yp-hasil');
  const input = form.elements.id;
  let timer, busy = false;
  full.hidden = !document.fullscreenEnabled;
  full.onclick = async () => {
    try {
      if (document.fullscreenElement) await document.exitFullscreen();
      else await panel.requestFullscreen();
      input.focus();
    } catch { out.textContent='Layar penuh tidak diizinkan peramban ini.'; }
  };
  document.addEventListener('fullscreenchange',()=>{
    full.textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Layar penuh';
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    busy = true;
    clearTimeout(timer);
    const data = new FormData(form);
    input.readOnly=true;
    out.className='';
    out.textContent='Memeriksa kartu…';
    const controller = new AbortController();
    const deadline = setTimeout(()=>controller.abort(),12000);
    try {
      const res=await fetch(form.action,{method:'POST',body:data,signal:controller.signal,redirect:'error'});
      if (!res.ok) throw new Error();
      const r = await res.json();
      if (r.galat) {
        out.textContent=r.galat;
        out.className='yp-note yp-err';
      } else {
        const img=document.createElement('img');
        img.src=r.foto;
        img.alt='';
        img.onerror=()=>img.remove();
        const name=document.createElement('strong');
        name.textContent=r.nama;
        const status=document.createElement('p');
        status.textContent=r.pesan;
        out.className='yp-note '+(r.lama?'yp-warn':'yp-ok');
        out.replaceChildren(img,name,r.kelas+' · '+r.waktu+' WIB',status);
        input.value='';
      }
    } catch {
      out.className='yp-note yp-err';
      out.textContent='Belum ada konfirmasi. Cek jaringan atau masuk kembali, lalu periksa kunjungan.';
    } finally {
      clearTimeout(deadline);
      busy=false;
      input.readOnly=false;
      input.focus();
      input.select();
      timer=setTimeout(()=>{out.textContent='Siap memindai';out.className='';},5000);
    }
  });
})();
