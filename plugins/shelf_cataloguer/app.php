<?php 
declare(strict_types=1);

if (!defined('INDEX_AUTH')) {
    define('INDEX_AUTH', '1');
}

defined('SC_ROUTED') || die('Access via plugin_container.php');

if (empty($_SESSION['uid'])) {
    header('Location: ' . SWB . 'index.php?p=login');
    exit;
}

if (!utility::havePrivilege('bibliography', 'r')) {
    http_response_code(403);
    exit('Access denied: Bibliography permission required.');
}

$apiUrl = SC_BASE_URL . '&view=api';
$editBaseUrl = SWB . 'admin/modules/bibliography/index.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Shelf Cataloguer</title>
    <script defer src="https://unpkg.com/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <link rel="stylesheet" href="<?= SWB ?>plugins/shelf_cataloguer/assets/app.php.css">
</head>
<body x-data="shelfCataloger(<?= htmlspecialchars(json_encode($apiUrl), ENT_QUOTES, 'UTF-8') ?>)">
    <div class="wrap">
    <!-- Main Column -->
    <div style="display:flex; flex-direction:column; gap:12px;">

      <!-- Session expired warning (preserves form state) -->
      <div class="card" x-show="sessionExpired" x-cloak style="border-color:#dc2626; background:#fef2f2;">
        <strong style="color:#b91c1c;">Login session expired.</strong>
        <p style="margin:4px 0 8px; font-size:0.88rem;">Your current book draft is still here. Log in inside a new tab, then tap Save again.</p>
        <a class="btn btn-danger" href="<?= htmlspecialchars(SWB . 'index.php?p=login', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Open Login</a>
        <button type="button" class="btn btn-secondary" @click="sessionExpired = false">Dismiss</button>
      </div>

      <!-- Sticky Batch Defaults -->
      <div class="card">
        <div class="row" style="justify-content:space-between;">
          <span style="font-weight:700; font-size:0.9rem;">Batch Defaults (sticky across scans)</span>
          <button type="button" class="btn btn-secondary" style="padding:4px 10px; font-size:0.8rem;" @click="showDefaults = !showDefaults" x-text="showDefaults ? 'Hide' : 'Edit'"></button>
        </div>
        <div class="grid2" style="margin-top:10px;" x-show="showDefaults" x-cloak>
          <div>
            <label>Rack / Location</label>
            <select x-model="defaults.location_id" @change="persistDefaults()">
              <option value="">— Default —</option>
              <template x-for="opt in lists.locations" :key="opt.id">
                <option :value="opt.id" x-text="opt.name"></option>
              </template>
            </select>
          </div>
          <div>
            <label>Collection Type</label>
            <select x-model="defaults.coll_type_id" @change="persistDefaults()">
              <option value="">— Default —</option>
              <template x-for="opt in lists.coll_types" :key="opt.id">
                <option :value="opt.id" x-text="opt.name"></option>
              </template>
            </select>
          </div>
          <div>
            <label>GMD</label>
            <select x-model="defaults.gmd_id" @change="persistDefaults()">
              <option value="">— Default —</option>
              <template x-for="opt in lists.gmds" :key="opt.id">
                <option :value="opt.id" x-text="opt.name"></option>
              </template>
            </select>
          </div>
          <div>
            <label>Item Status</label>
            <select x-model="defaults.item_status_id" @change="persistDefaults()">
              <option value="">— Available —</option>
              <template x-for="opt in lists.item_statuses" :key="opt.id">
                <option :value="opt.id" x-text="opt.name"></option>
              </template>
            </select>
          </div>
        </div>
      </div>

      <!-- Step 1: Scan / ISBN Input -->
      <div class="card">
        <label for="isbn-box">Scan ISBN (USB Scanner or Camera)</label>
        <div class="row">
          <input
            id="isbn-box"
            x-ref="isbnField"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            placeholder="Scan or type ISBN-10 / ISBN-13, then Enter"
            style="flex:1; min-width:180px;"
            x-model="isbnInput"
            @keydown.enter.prevent="lookupByInput()"
          >
          <button type="button" class="btn btn-primary" :disabled="mode === 'looking'" @click="lookupByInput()">
            <span x-text="mode === 'looking' ? 'Searching...' : 'Lookup'"></span>
          </button>
        </div>
        <div class="row" style="margin-top:8px;">
          <button type="button" class="btn btn-secondary" @click="toggleScanner()" x-text="scannerOpen ? 'Close Camera' : 'Camera Scan'"></button>
          <button type="button" class="btn btn-secondary" x-show="scannerOpen && torchSupported" @click="toggleTorch()" x-text="torchOn ? 'Flash Off' : 'Flash On'"></button>
          <button type="button" class="btn btn-secondary" @click="startManualEntry()">No Barcode / Manual</button>
        </div>
        <div id="reader" x-show="scannerOpen"></div>
      </div>

      <!-- Step 2A: Existing Title -> Add Copies -->
      <div class="card" x-show="mode === 'existing'" x-cloak style="border-color:#16a34a;">
        <div class="row" style="justify-content:space-between; margin-bottom:8px;">
          <span class="badge" style="background:#dcfce7; color:#166534;">Already in Catalog — Add Copies</span>
          <button type="button" class="btn btn-secondary" style="padding:4px 10px; font-size:0.8rem;" @click="resetToScan()">Cancel</button>
        </div>
        <div style="display:flex; gap:12px; align-items:flex-start;">
          <div class="cover-box">
            <template x-if="existing.cover_preview"><img :src="existing.cover_preview" alt="cover"></template>
            <template x-if="!existing.cover_preview"><span>No Cover</span></template>
          </div>
          <div style="flex:1;">
            <div style="font-weight:700; font-size:1.05rem;" x-text="existing.title"></div>
            <div style="font-size:0.85rem; color:#475569;">
              ISBN: <span x-text="existing.isbn_issn || '-'"></span> •
              Existing copies: <strong x-text="existing.existing_copies"></strong>
            </div>
            <form @submit.prevent="saveBook()" style="margin-top:12px;">
              <div class="grid2">
                <div>
                  <label>Add Copies</label>
                  <input x-ref="copiesField" type="number" min="1" max="50" x-model.number="copies" required>
                </div>
                <div>
                  <label>Old No Induk (optional)</label>
                  <input type="text" x-model="inventoryCode" placeholder="e.g. 3962/PS/SMP/2024">
                </div>
              </div>
              <button type="submit" class="btn btn-success" style="width:100%; margin-top:10px;" :disabled="saving || !canWrite">
                <span x-text="saving ? 'Saving...' : 'Add Copies to SLiMS'"></span>
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Step 2B: New Title Review Form -->
      <form class="card" x-show="mode === 'new'" x-cloak @submit.prevent="saveBook()">
        <div class="row" style="justify-content:space-between; margin-bottom:10px;">
          <div>
            <span class="badge" x-text="lookupSource ? ('Prefilled: ' + lookupSource) : 'Manual Entry'"></span>
          </div>
          <button type="button" class="btn btn-secondary" style="padding:4px 10px; font-size:0.8rem;" @click="resetToScan()">Cancel</button>
        </div>

        <div style="display:flex; gap:12px; align-items:flex-start; margin-bottom:12px;">
          <div class="cover-box">
            <template x-if="coverPreview"><img :src="coverPreview" alt="cover"></template>
            <template x-if="!coverPreview"><span>No Cover</span></template>
          </div>
          <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
            <label style="margin:0;">Front Cover Photo (resized before upload)</label>
            <input type="file" accept="image/*" capture="environment" @change="handleCoverFile($event)">
            <span style="font-size:0.75rem; color:#64748b;">Leave untouched to keep the fetched cover, or snap a photo to replace it.</span>
          </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:10px;">
          <div>
            <label>Title *</label>
            <input x-ref="titleField" type="text" x-model="book.title" required placeholder="Book title">
          </div>
          <div class="grid2">
            <div>
              <label>Author(s) (comma-separated)</label>
              <input type="text" x-model="book.authors" placeholder="e.g. A. Fuadi">
            </div>
            <div>
              <label>Publisher</label>
              <input type="text" x-model="book.publisher" placeholder="e.g. Gramedia">
            </div>
          </div>
          <div class="grid2">
            <div>
              <label>ISBN</label>
              <input type="text" x-model="book.isbn" placeholder="Optional for old books">
            </div>
            <div>
              <label>Publish Year</label>
              <input type="text" x-model="book.publish_year" placeholder="e.g. 2024" maxlength="4">
            </div>
          </div>
          <div class="grid2">
            <div>
              <label>Edition / Cetakan</label>
              <input type="text" x-model="book.edition" placeholder="Optional">
            </div>
            <div>
              <label>DDC / Classification (optional)</label>
              <input type="text" x-model="book.classification" placeholder="e.g. 813 or fill later on PC">
            </div>
          </div>
          <div class="grid2">
            <div>
              <label>Copies on Shelf *</label>
              <input type="number" min="1" max="50" x-model.number="copies" required>
            </div>
            <div>
              <label>Old No Induk (optional)</label>
              <input type="text" x-model="inventoryCode" placeholder="e.g. 3962/PS/SMP/2024">
            </div>
          </div>
          <div>
            <label>Notes (optional)</label>
            <textarea rows="2" x-model="book.notes" placeholder="Condition or shelf notes"></textarea>
          </div>
          <button type="submit" class="btn btn-success" style="width:100%;" :disabled="saving || !canWrite">
            <span x-text="saving ? 'Saving...' : ('Save ' + copies + (copies === 1 ? ' Copy' : ' Copies') + ' to SLiMS')"></span>
          </button>
        </div>
      </form>
    </div>

    <!-- Side Column: Recently Saved -->
    <div class="card" style="align-self:start;">
      <div class="row" style="justify-content:space-between; margin-bottom:6px;">
        <span style="font-weight:700; font-size:0.95rem;">Recently Cataloged</span>
        <button type="button" class="btn btn-secondary" style="padding:3px 8px; font-size:0.75rem;" @click="loadDefaults()">Refresh</button>
      </div>
      <template x-if="recent.length === 0">
        <div style="font-size:0.85rem; color:#64748b;">No books saved yet.</div>
      </template>
      <template x-for="item in recent" :key="item.biblio_id">
        <div class="recent-item">
          <template x-if="item.cover_preview">
            <img class="recent-thumb" :src="item.cover_preview" alt="">
          </template>
          <template x-if="!item.cover_preview">
            <div class="recent-thumb"></div>
          </template>
          <div style="min-width:0; flex:1;">
            <div style="font-size:0.85rem; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" x-text="item.title"></div>
            <div style="font-size:0.75rem; color:#64748b;">
              <span x-text="item.isbn_issn || 'No ISBN'"></span> •
              <span x-text="item.copy_count + ' copy'"></span>
            </div>
          </div>
          <a
            style="font-size:0.75rem; color:#2563eb; white-space:nowrap; text-decoration:none; font-weight:600;"
            :href="<?= htmlspecialchars(json_encode($editBaseUrl), ENT_QUOTES, 'UTF-8') ?> + '?inPopUp=true&action=detail&itemID=' + item.biblio_id"
            target="_blank" rel="noopener"
          >View</a>
        </div>
      </template>
    </div>
  </div>

  <!-- Toast -->
  <div class="toast" x-show="toast.text" x-cloak :style="'background:' + (toast.type === 'error' ? '#dc2626' : (toast.type === 'warn' ? '#d97706' : '#16a34a'))" x-text="toast.text"></div>

  <script>
    function shelfCataloger(apiUrl) {
      let qrScanner = null;
      let toastTimer = null;
      let objectUrl = null;

      return {
        apiUrl,
        mode: 'idle', // idle | looking | existing | new
        saving: false,
        canWrite: true,
        sessionExpired: false,
        showDefaults: false,
        scannerOpen: false,
        torchSupported: false,
        torchOn: false,
        isbnInput: '',
        lookupSource: null,
        copies: 1,
        inventoryCode: '',
        coverFile: null,
        coverPreview: null,
        lists: { locations: [], coll_types: [], gmds: [], item_statuses: [] },
        defaults: { location_id: '', coll_type_id: '', gmd_id: '', item_status_id: '' },
        recent: [],
        existing: {},
        book: { isbn: '', title: '', authors: '', publisher: '', publish_year: '', edition: '', classification: '', notes: '', cover_url: null },
        toast: { text: '', type: 'ok' },

        async init() {
          try {
            const saved = JSON.parse(localStorage.getItem('sc_defaults') || '{}');
            this.defaults = Object.assign(this.defaults, saved);
          } catch {}
          await this.loadDefaults();
          this.focusIsbn();
        },

        persistDefaults() {
          try { localStorage.setItem('sc_defaults', JSON.stringify(this.defaults)); } catch {}
        },

        showToast(text, type = 'ok', ms = 3200) {
          this.toast = { text, type };
          clearTimeout(toastTimer);
          toastTimer = setTimeout(() => { this.toast.text = ''; }, ms);
        },

        focusIsbn() {
          this.$nextTick(() => this.$refs.isbnField && this.$refs.isbnField.focus());
        },

        async loadDefaults() {
          try {
            const res = await fetch(`${this.apiUrl}&action=defaults`, { credentials: 'same-origin' });
            if (res.status === 401) { this.sessionExpired = true; return; }
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Failed to load defaults');
            this.lists = {
              locations: data.locations || [],
              coll_types: data.coll_types || [],
              gmds: data.gmds || [],
              item_statuses: data.item_statuses || [],
            };
            this.recent = data.recent || [];
            this.canWrite = !!data.can_write;
          } catch (e) {
            this.showToast(e.message, 'error');
          }
        },

        isValidIsbn(raw) {
          const s = (raw || '').replace(/[^0-9Xx]/g, '').toUpperCase();
          if (/^\d{9}[\dX]$/.test(s)) {
            let sum = 0;
            for (let i = 0; i < 10; i++) sum += (s[i] === 'X' ? 10 : Number(s[i])) * (10 - i);
            return sum % 11 === 0;
          }
          if (/^\d{13}$/.test(s)) {
            let sum = 0;
            for (let i = 0; i < 13; i++) sum += Number(s[i]) * (i % 2 === 0 ? 1 : 3);
            return sum % 10 === 0;
          }
          return false;
        },

        async lookupByInput() {
          const raw = this.isbnInput.trim();
          if (!raw) return;
          if (!this.isValidIsbn(raw)) {
            this.showToast('Not a valid ISBN-10 / ISBN-13 barcode.', 'warn');
            this.isbnInput = '';
            this.focusIsbn();
            return;
          }
          await this.stopScanner();
          this.mode = 'looking';
          this.clearCover();

          try {
            const res = await fetch(`${this.apiUrl}&action=lookup&isbn=${encodeURIComponent(raw)}`, { credentials: 'same-origin' });
            if (res.status === 401) { this.sessionExpired = true; this.mode = 'idle'; return; }
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Lookup failed');

            this.copies = 1;
            this.inventoryCode = '';

            if (data.match === 'existing') {
              this.existing = data.biblio;
              this.mode = 'existing';
              this.$nextTick(() => this.$refs.copiesField && this.$refs.copiesField.select());
            } else {
              this.book = Object.assign({ isbn: raw, title: '', authors: '', publisher: '', publish_year: '', edition: '', classification: '', notes: '', cover_url: null }, data.book);
              this.coverPreview = this.book.cover_url || null;
              this.lookupSource = data.source || null;
              this.mode = 'new';
              if (data.match === 'miss') {
                this.showToast('ISBN not found online — enter details & snap cover.', 'warn');
              }
              this.$nextTick(() => this.$refs.titleField && this.$refs.titleField.focus());
            }
          } catch (e) {
            this.mode = 'idle';
            this.showToast(e.message, 'error');
          }
        },

        startManualEntry() {
          this.stopScanner();
          this.clearCover();
          this.book = { isbn: this.isbnInput.trim(), title: '', authors: '', publisher: '', publish_year: '', edition: '', classification: '', notes: '', cover_url: null };
          this.lookupSource = null;
          this.copies = 1;
          this.inventoryCode = '';
          this.mode = 'new';
          this.$nextTick(() => this.$refs.titleField && this.$refs.titleField.focus());
        },

        clearCover() {
          if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
          this.coverFile = null;
          this.coverPreview = null;
        },

        handleCoverFile(event) {
          const file = event.target.files?.[0];
          if (!file) return;
          const img = new Image();
          const tmpUrl = URL.createObjectURL(file);
          img.onload = () => {
            const maxW = 700;
            const scale = Math.min(1, maxW / img.width);
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(tmpUrl);
            canvas.toBlob((blob) => {
              if (!blob) return;
              this.clearCover();
              this.coverFile = blob;
              objectUrl = URL.createObjectURL(blob);
              this.coverPreview = objectUrl;
            }, 'image/jpeg', 0.8);
          };
          img.src = tmpUrl;
        },

        async saveBook() {
          if (this.saving) return;
          this.saving = true;

          const fd = new FormData();
          fd.append('copies', String(this.copies));
          fd.append('inventory_code', this.inventoryCode);
          fd.append('location_id', this.defaults.location_id);
          fd.append('coll_type_id', this.defaults.coll_type_id);
          fd.append('gmd_id', this.defaults.gmd_id);
          fd.append('item_status_id', this.defaults.item_status_id);

          if (this.mode === 'existing') {
            fd.append('existing_biblio_id', String(this.existing.biblio_id));
          } else {
            fd.append('existing_biblio_id', '0');
            Object.entries(this.book).forEach(([k, v]) => fd.append(k, v ?? ''));
            if (this.coverFile) {
              fd.append('cover', this.coverFile, 'cover.jpg');
            }
          }

          try {
            const res = await fetch(`${this.apiUrl}&action=save`, {
              method: 'POST',
              credentials: 'same-origin',
              body: fd,
            });
            if (res.status === 401) { this.sessionExpired = true; return; }
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Save failed');

            const codes = (data.item_codes || []).join(', ');
            const warn = data.indexed ? '' : ' (run OPAC Update Index if not visible)';
            this.showToast(`Saved ${data.item_codes.length} copy: ${codes}${warn}`, 'ok', 4200);
            await this.loadDefaults();
            this.resetToScan();
          } catch (e) {
            this.showToast(e.message, 'error', 4500);
          } finally {
            this.saving = false;
          }
        },

        resetToScan() {
          this.mode = 'idle';
          this.isbnInput = '';
          this.copies = 1;
          this.inventoryCode = '';
          this.existing = {};
          this.clearCover();
          this.focusIsbn();
        },

        async toggleScanner() {
          if (this.scannerOpen) {
            await this.stopScanner();
            return;
          }
          if (typeof Html5Qrcode === 'undefined') {
            this.showToast('Camera library failed to load.', 'error');
            return;
          }
          this.scannerOpen = true;
          this.torchOn = false;
          this.torchSupported = false;
          await this.$nextTick();

          try {
            qrScanner = new Html5Qrcode('reader', {
              formatsToSupport: [
                Html5QrcodeSupportedFormats.EAN_13,
                Html5QrcodeSupportedFormats.EAN_8,
              ],
            });
            await qrScanner.start(
              { facingMode: 'environment' },
              { fps: 10, qrbox: { width: 260, height: 130 } },
              (decodedText) => {
                if (this.isValidIsbn(decodedText)) {
                  this.isbnInput = decodedText;
                  this.lookupByInput();
                }
              },
              () => {}
            );
            const track = qrScanner.getRunningTrackCapabilities?.();
            this.torchSupported = !!(track && track.torch);
          } catch (e) {
            this.showToast('Camera unavailable (check HTTPS & permission).', 'error', 4200);
            await this.stopScanner();
          }
        },

        async toggleTorch() {
          if (!qrScanner || !this.torchSupported) return;
          try {
            this.torchOn = !this.torchOn;
            await qrScanner.applyVideoConstraints({ advanced: [{ torch: this.torchOn }] });
          } catch {
            this.torchOn = false;
          }
        },

        async stopScanner() {
          if (qrScanner) {
            try { await qrScanner.stop(); qrScanner.clear(); } catch {}
            qrScanner = null;
          }
          this.scannerOpen = false;
          this.torchOn = false;
          this.torchSupported = false;
        },
      };
    }
  </script>
</body>
</html>