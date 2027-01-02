/* Menu modul dan penyesuaian konten yang dimuat melalui simbioAJAX. */
(() => {
  'use strict';
  const mobile = matchMedia('(max-width: 959px)');
  const toggle = document.getElementById('ys-menu');
  const side = document.getElementById('sidepan');
  if (side && toggle) {
    const close = document.getElementById('ys-close');
    const mask = document.getElementById('ys-mask');
    const openMenu = (open, focus = true) => {
      toggle.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('ys-open', open);
      mask.hidden = !open;
      if (focus) (open ? close : toggle).focus();
    };
    toggle.onclick = () => openMenu(toggle.getAttribute('aria-expanded') !== 'true');
    mask.onclick = close.onclick = () => openMenu(false);
    side.addEventListener('click', e => {
      if (mobile.matches && e.target.closest('a')) openMenu(false);
    }, true);
    document.addEventListener('keydown', e => {
      if (mask.hidden) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        e.stopImmediatePropagation();
        openMenu(false);
      } else if (e.key === 'Tab') {
        const items = [...side.querySelectorAll('button,a[href],input')].filter(el => el.offsetWidth);
        const last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === close) { e.preventDefault(); last.focus(); }
        if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); close.focus(); }
      }
    }, true);
    mobile.addEventListener('change', () => openMenu(false, false));
    const current = document.querySelector('#mainMenu .menuCurrent');
    if (current && mobile.matches) current.scrollIntoView({block:'nearest', inline:'center'});
  }
  const content = document.querySelector('#mainContent, #pageContent');
  if (!content) return;
  function enhance() {
    content.querySelectorAll('#dataList tr.dataListHeader > td').forEach(cell => {
      const heading = document.createElement('th');
      for (const attr of cell.attributes) heading.setAttribute(attr.name, attr.value);
      heading.scope = 'col';
      heading.append(...cell.childNodes);
      cell.replaceWith(heading);
    });
    content.querySelectorAll('#dataList tr').forEach(row => {
      const title = row.querySelector('.media .title')?.textContent.trim();
      if (!title) return;
      const edit = row.querySelector('a.editLink');
      if (edit) {
        edit.title = 'Sunting ' + title;
        edit.setAttribute('aria-label', edit.title);
      }
      row.querySelector('input.selected-row')?.setAttribute('aria-label','Pilih ' + title);
    });
    content.querySelectorAll('table').forEach(table => {
      if (table.closest('.yp-scroll,.ys-scroll,.table-responsive,.cke,.ck-editor') ||
          table.matches('.s-member__account, .s-circulation__member, #mainForm > table') ||
          table.parentElement.closest('table') || table.querySelector('[name=saveData]')) return;
      const wrap = document.createElement('div');
      wrap.className = 'ys-scroll';
      wrap.setAttribute('role','region');
      wrap.setAttribute('aria-label','Tabel data, geser mendatar bila perlu');
      wrap.tabIndex = 0;
      table.before(wrap);
      wrap.append(table);
    });
  }
  enhance();
  if (window.jQuery) jQuery(content).on('simbioAJAXloaded', enhance);
  let queued = false;
  new MutationObserver(changes => {
    if (queued || !changes.some(c => [...c.addedNodes].some(n => n.nodeType === 1 && (n.matches('table,form') || n.querySelector('table,form'))))) return;
    queued = true;
    requestAnimationFrame(() => { queued = false; enhance(); });
  }).observe(content,{childList:true,subtree:true});
})();
