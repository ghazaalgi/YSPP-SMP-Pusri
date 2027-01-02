<?php
/**
 * @Created by          : Waris Agung Widodo (ido.alit@gmail.com)
 * @Date                : 2020-01-03 08:49
 * @File name           : visitor_template.php
 */

$main_template_path = __DIR__ . '/login_template.inc.php';

// set default language
if (isset($_GET['select_lang'])) {
    $select_lang = trim(strip_tags($_GET['select_lang']));
    // delete previous language cookie
    if (isset($_COOKIE['select_lang'])) {
        #@setcookie('select_lang', $select_lang, time()-14400, SWB);
        #@setcookie('select_lang', $select_lang, time()-14400, SWB, "", FALSE, TRUE);

        @setcookie('select_lang', $select_lang, [
            'expires' => time()-14400,
            'path' => SWB,
            'domain' => '',
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);



    }
    // create language cookie
    #@setcookie('select_lang', $select_lang, time()+14400, SWB);
    #@setcookie('select_lang', $select_lang, time()+14400, SWB, "", FALSE, TRUE);

    @setcookie('select_lang', $select_lang, [
        'expires' => time()+14400,
        'path' => SWB,
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);



    $sysconf['default_lang'] = $select_lang;
} else if (isset($_COOKIE['select_lang'])) {
    $sysconf['default_lang'] = trim(strip_tags($_COOKIE['select_lang']));
}

?>
<div class="<?= $sysconf['template']['classic_library_disableslide'] ? 'vegas-slide c-header' : 'vegas-slide' ?>" style="position: fixed; z-index: -1"></div>
<div class="flex w-full" id="visitor-counter" style="background: rgba(0,0,0,0.3)">
    <div class="bg-white w-full md:w-1/3 px-8 pt-8 pb-3 flex flex-col justify-between">
        <div>
            <a href="index.php" class="btn btn-outline-primary mb-3">Kembali ke beranda</a>
            <h1 class="ys-heading">Buku Tamu</h1>
            <p><?= htmlspecialchars((string)$sysconf['library_name'], ENT_QUOTES, 'UTF-8') ?></p>
            <div v-cloak>
              <div class="ys-modes" role="group" aria-label="Jenis pengunjung">
                <button v-for="(name, key) in modes" :key="key" type="button" :disabled="busy"
                        :aria-pressed="String(kind === key)" @click="choose(key)">{{name}}</button>
              </div>
              <form class="mt-4" @submit.prevent="onSubmit" :aria-busy="String(busy)" novalidate autocomplete="off">
                <div class="form-group">
                    <label for="ys-visit-id">{{kind === 'member' ? 'ID anggota' : 'Nama tamu'}}</label>
                    <input v-model="values[kind]" ref="memberId" type="text" class="form-control" id="ys-visit-id"
                           :maxlength="kind === 'member' ? 20 : 255" required :disabled="busy"
                           :aria-invalid="String(field === 'memberId')" aria-describedby="ys-visit-help ys-visit-error">
                    <small id="ys-visit-help">{{kind === 'member' ? 'Pindai kartu atau ketik ID anggota.' : 'Masukkan nama lengkapmu.'}}</small>
                    <div id="ys-visit-error" role="status" :class="{'ys-error': field === 'memberId'}">{{field === 'memberId' ? error : ''}}</div>
                </div>
                <div v-if="kind === 'guest'" class="form-group">
                    <label for="ys-org">Asal sekolah atau instansi</label>
                    <input v-model="institution" ref="institution" type="text" class="form-control" id="ys-org"
                           required maxlength="100" :disabled="busy" :aria-invalid="String(field === 'institution')" aria-describedby="ys-org-error">
                    <div id="ys-org-error" role="status" :class="{'ys-error': field === 'institution'}">{{field === 'institution' ? error : ''}}</div>
                </div>
                <button type="submit" class="btn btn-primary btn-block" :disabled="busy">{{busy ? 'Mencatat…' : 'Catat kunjungan'}}</button>
                <div role="status" class="mt-3" :class="{'ys-ok':textInfo}">{{textInfo}}</div>
              </form>
            </div>
        </div>
        <div class="text-right">
            <small class="text-grey-dark"><?= __('Powered by ')?> <code>SLiMS</code></small>
        </div>
    </div>
    <div class="flex-1 hidden md:block">
        <div class="h-screen">
            <div v-show="textInfo !== ''" class="flex items-center h-screen p-8">
                <div class="w-32">
                    <div class="w-32 h-32 bg-white rounded-full border-white border-4 shadow">
                        <img :src="image" alt="image" class="rounded-full" @error="onImageError">
                    </div>
                </div>
                <div class="px-8">
                    <h3 class="font-light text-white mb-2" v-text="textInfo"></h3>
                </div>
            </div>
            <div class="flex h-screen items-end p-8">
                <blockquote class="blockquote" v-show="textInfo === ''">
                    <p class="text-white">{{quotes.content}}</p>
                    <footer class="blockquote-footer text-grey-light">{{quotes.author}}</footer>
                </blockquote>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo $sysconf['template']['dir'].'/'.$sysconf['template']['theme'].'/assets/js/axios.min.js'; ?>"></script>
<script src="<?= JWB . 'he.js' ?>"></script>
<script>
    new Vue({
        el: '#visitor-counter',
        data() {
            return {
                kind: 'member', modes: {member: 'Anggota', guest:'Tamu'},
                values: {member:'', guest:''}, field:'', error:'', busy:false,
                institution: '',
                textInfo: '',
                image: './images/persons/photo.png',
                quotes: {},
                timeout: null,
                csrfName: '<?= \Volnix\CSRF\CSRF::getTokenName() ?>',
                csrfToken: '<?= \Volnix\CSRF\CSRF::getToken() ?>'
            }
        },
        mounted() {
            this.$refs.memberId.focus()
            this.getQuotes()
        },
        methods: {
            onImageError: function() {
                this.image = './images/persons/photo.png'
            },
            getQuotes: function() {
                // Alternative Free Quotes API: https://api.quotable.io/random
                axios.get('https://slims.web.id/kutipan/')
                    .then(res => {
                        res.data.content = he.decode(res.data.content)
                        this.quotes = res.data
                    })
                    .catch(() => {
                        this.quotes = {
                            content: "Selamat membaca di perpustakaan.",
                            author: "Perpustakaan"
                        }
                    })
            },
            choose(kind) {
                this.kind = kind
                this.field = this.error = this.textInfo = ''
                this.$nextTick(() => this.$refs.memberId.focus())
            },
            invalid(field, message) {
                this.field = field
                this.error = message
                this.$nextTick(() => this.$refs[field].focus())
            },
            async onSubmit() {
                if (this.busy) return
                this.error = this.field = this.textInfo = ''
                const name = this.values[this.kind].trim()
                if (!name) return this.invalid('memberId', this.kind === 'member' ? 'Isi ID anggota.' : 'Isi nama tamu.')
                if (this.kind === 'guest' && !this.institution.trim()) return this.invalid('institution','Isi asal sekolah atau instansi.')
                const url = new URL('index.php?p=visitor', location.href)
                const room = new URLSearchParams(location.search).get('room')
                if (room) url.searchParams.set('room', room)
                const data = new FormData()
                data.append('visitKind', this.kind)
                data.append('memberID', name)
                data.append('institution', this.kind === 'guest' ? this.institution.trim() : '')
                data.append('counter', 1)
                data.append(this.csrfName, this.csrfToken)
                this.busy = true
                clearTimeout(this.timeout)
                try {
                    const response = await axios.post(url.href, data, {headers:{'X-Response-With':'application/json'}})
                    const result = response.data || {}
                    if (result.new_token) this.csrfToken = result.new_token
                    if (result.ok !== true) {
                        this.invalid(result.field === 'institution' ? 'institution' : 'memberId',
                            result.field ? result.message : 'Sesi berubah. Coba kirim kembali.')
                        return
                    }
                    this.textInfo = result.message
                    this.image = './images/persons/' + encodeURIComponent(result.image)
                    this.values[this.kind] = ''
                    if (this.kind === 'guest') this.institution = ''
                    this.timeout = setTimeout(() => {
                        this.textInfo = ''
                        this.image = './images/persons/photo.png'
                        this.getQuotes()
                    }, 5000)
                    <?php if ($sysconf['template']['visitor_log_voice']) : ?>
                    if ('speechSynthesis' in window) this.textToSpeech(this.textInfo)
                    <?php endif; ?>
                } catch (err) {
                    const result = err.response && err.response.data
                    if (result && result.new_token) this.csrfToken = result.new_token
                    if (!this.textInfo) this.invalid('memberId', 'Belum ada konfirmasi. Periksa koneksi atau hubungi petugas.')
                } finally {
                    this.busy = false
                    this.$nextTick(() => this.$refs[this.field || 'memberId'].focus())
                }
            },
            textToSpeech: function(message) {
                var message = new SpeechSynthesisUtterance(message);
                var voices = speechSynthesis.getVoices();
                // console.log(message);
                message['volume'] = 1;
                message['rate'] = 1;
                message['pitch'] = 1;
                message['lang'] = document.documentElement.lang || 'id-ID';
                message['voice'] = null;
                speechSynthesis.cancel();
                speechSynthesis.speak(message);
            }
        }
    })
</script>
