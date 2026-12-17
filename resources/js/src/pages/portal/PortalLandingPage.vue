<script>
export default {
  props: { constant: { type: Object, default: () => ({}) } },
  data() {
    return {
      features: [
        { icon: 'solar:graph-up-linear', title: 'Evaluasi Kurikulum', text: 'Masukan alumni menjadi dasar penyempurnaan kurikulum agar relevan dengan kebutuhan dunia kerja.', color: '' },
        { icon: 'solar:medal-ribbon-star-linear', title: 'Akreditasi & Mutu', text: 'Data tracer study menjadi bukti capaian lulusan untuk akreditasi BAN-PT, LAM, dan IKU kampus.', color: '' },
        { icon: 'solar:users-group-two-rounded-linear', title: 'Jejaring Alumni', text: 'Mempererat hubungan almamater, membuka peluang kolaborasi, mentoring, dan informasi lowongan.', color: '' },
        { icon: 'solar:buildings-3-linear', title: 'Suara Pengguna Lulusan', text: 'Penilaian instansi tempat alumni bekerja membantu kami menyiapkan lulusan yang lebih kompeten.', color: '' },
      ],
      steps: [
        { icon: 'solar:login-3-linear', title: 'Masuk', text: 'Login dengan akun SI-DARA (NIM), atau klik tautan undangan dari email/WhatsApp.' },
        { icon: 'solar:checklist-minimalistic-linear', title: 'Isi Kuesioner', text: 'Sekitar 15 menit. Jawaban tersimpan otomatis, bisa dilanjutkan kapan saja.' },
        { icon: 'solar:verified-check-linear', title: 'Selesai', text: 'Data Anda dirahasiakan dan hanya digunakan untuk pengembangan mutu pendidikan.' },
      ],
      faqs: [
        { q: 'Siapa yang perlu mengisi tracer study?', a: 'Seluruh alumni yang lulus 1-2 tahun terakhir (sesuai periode yang dibuka). Alumni angkatan lain juga dipersilakan memperbarui data kariernya.' },
        { q: 'Bagaimana cara masuk ke portal alumni?', a: 'Klik tombol Masuk lalu login dengan akun SI-DARA Anda (NIM). Bila sudah login di SI-DARA, Anda otomatis masuk. Bisa juga lewat tautan undangan pribadi yang dikirim lewat email/WhatsApp.' },
        { q: 'Apakah data saya aman?', a: 'Ya. Data dijaga kerahasiaannya dan hanya dilaporkan secara agregat untuk keperluan penjaminan mutu dan pelaporan ke Kemdiktisaintek.' },
        { q: 'Saya atasan alumni UBT, bagaimana memberikan penilaian?', a: 'Gunakan tautan undangan yang kami kirimkan, atau isi formulir umum Survei Pengguna Lulusan pada halaman ini.' },
      ],
    };
  },
  computed: {
    portal() { return window._PORTAL || {}; },
    loginUrl() { return this.portal.login_url || '/login'; },
    alumni() { return window._ALUMNI || null; },
    loggedIn() { return !!(this.alumni || this.portal.is_admin); },
    primaryHref() { return this.alumni ? '/alumni-portal' : (this.portal.is_admin ? '/dashboard' : this.loginUrl); },
    primaryLabel() { return this.alumni ? 'Buka Portal Saya' : (this.portal.is_admin ? 'Buka Dashboard' : 'Masuk dengan SI-DARA'); },
    s() { return this.constant.stats || {}; },
    periods() { return this.constant.periods || []; },
    vacancies() { return this.constant.vacancies || []; },
    contactEmail() { return this.constant.contact_email || this.portal.contact_email || ''; },
    hasEmployerSurvey() { return this.periods.some((p) => p.stage === 'user_survey'); },
  },
  methods: {
    daysLeft(p) {
      const d = this.dayjs(p.end_date).endOf('day').diff(this.dayjs(), 'day');
      return d >= 0 ? d : null;
    },
    stageLabel(s) {
      return { exit_survey: 'Exit Survey', pre_tracer: 'Pre-Tracer', tracer_1: 'Tracer Tahap 1', tracer_2: 'Tracer Tahap 2', user_survey: 'Pengguna Lulusan' }[s] || s;
    },
  },
};
</script>

<template>
  <div>
    <!-- JUDUL / HERO -->
    <section class="portal-hero">
      <div class="relative z-10 max-w-6xl mx-auto px-4 pt-10 pb-16 md:pt-16 md:pb-28 grid md:grid-cols-[1.2fr_1fr] gap-8 md:gap-12 items-center">
        <div>
          <div class="inline-flex items-center gap-2 text-[13px] font-medium text-stone-800 bg-white/60 rounded-full px-3 py-1 mb-4">
            <span class="pulse-dot"></span>
            {{ periods.length ? periods.length + ' periode survei sedang dibuka' : 'Tracer Study ' + (constant.institution || 'Universitas Bunda Thamrin') }}
          </div>
          <h1 class="text-[28px] leading-tight md:text-[42px] md:leading-[1.15] font-bold text-stone-900 mb-4">
            {{ constant.headline }}
          </h1>
          <p class="text-[15px] md:text-[17px] leading-relaxed text-stone-800 max-w-xl mb-7">
            {{ constant.tagline || 'Bagikan perjalanan karier Anda setelah lulus. Setiap jawaban membantu kampus menyiapkan pendidikan yang lebih relevan.' }}
          </p>
          <div v-if="portal.error" class="mb-5 max-w-xl rounded-lg bg-white border border-rose-200 px-4 py-3 text-sm text-rose-700 flex gap-2">
            <Icon icon="solar:danger-circle-linear" class="text-lg shrink-0 mt-0.5" /> {{ portal.error }}
          </div>
          <div class="flex flex-col sm:flex-row gap-3">
            <a :href="primaryHref" class="sm:w-auto">
              <a-button type="primary" size="large" class="btn-brand w-full sm:w-auto !h-11 !px-6">
                <Icon :icon="loggedIn ? 'solar:arrow-right-linear' : 'solar:login-3-linear'" class="inline mr-1.5" /> {{ primaryLabel }}
              </a-button>
            </a>
            <a v-if="hasEmployerSurvey" href="/pengguna-lulusan/umum" class="sm:w-auto">
              <a-button size="large" class="w-full sm:w-auto !h-11 !px-6 !bg-white !border-white">
                <Icon icon="solar:buildings-2-linear" class="inline mr-1.5" /> Saya Pengguna Lulusan
              </a-button>
            </a>
          </div>
          <ul class="hero-trust">
            <li><Icon icon="solar:shield-check-linear" /> Data dirahasiakan</li>
            <li><Icon icon="solar:clock-circle-linear" /> Sekitar 15 menit</li>
            <li><Icon icon="solar:diskette-linear" /> Tersimpan otomatis</li>
          </ul>
        </div>

        <!-- ringkasan data alumni -->
        <div class="glass-card shadow-[0_18px_40px_-24px_rgba(120,53,15,.45)]">
          <div class="flex items-center justify-between px-5 py-4 border-b border-stone-200">
            <div class="font-semibold text-stone-800">Ringkasan Jejak Alumni</div>
            <span class="text-xs text-stone-500">Data terkini</span>
          </div>
          <div class="grid grid-cols-2">
            <div class="p-5 border-b border-r border-stone-200">
              <div class="text-[13px] text-stone-500">Alumni terdata</div>
              <div class="text-2xl md:text-[28px] font-bold mt-1 text-stone-900 tabular-nums">{{ formatNumber(s.alumni) }}</div>
            </div>
            <div class="p-5 border-b border-stone-200">
              <div class="text-[13px] text-stone-500">Responden</div>
              <div class="text-2xl md:text-[28px] font-bold mt-1 text-stone-900 tabular-nums">{{ formatNumber(s.responses) }}</div>
            </div>
            <div class="p-5 border-r border-stone-200">
              <div class="text-[13px] text-stone-500">Bekerja / berwirausaha</div>
              <div class="text-2xl md:text-[28px] font-bold mt-1 text-stone-900 tabular-nums">{{ pct(s.employed_rate, 0) }}</div>
            </div>
            <div class="p-5">
              <div class="text-[13px] text-stone-500">Rata-rata masa tunggu</div>
              <div class="text-2xl md:text-[28px] font-bold mt-1 text-stone-900 tabular-nums">{{ s.avg_waiting ?? '-' }}<span class="text-sm font-medium text-stone-500"> bulan</span></div>
            </div>
          </div>
          <div class="px-5 py-4 border-t border-stone-200">
            <div class="flex justify-between text-[13px] mb-2"><span class="text-stone-600">Kesesuaian bidang kerja</span><span class="font-semibold text-stone-900">{{ pct(s.field_match_rate, 0) }}</span></div>
            <div class="progress-track"><div class="progress-fill" :style="{ width: (s.field_match_rate || 0) + '%' }"></div></div>
          </div>
        </div>
      </div>
      <svg class="hero-waves" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,52 C220,88 420,18 720,46 C1000,72 1220,26 1440,44 L1440,90 L0,90 Z" fill="#fffbeb" fill-opacity=".45" />
        <path d="M0,66 C260,96 520,40 780,62 C1040,84 1260,52 1440,64 L1440,90 L0,90 Z" fill="#fbf8f1" />
      </svg>
    </section>

    <!-- PERIODE AKTIF -->
    <section v-if="periods.length" class="max-w-6xl mx-auto px-4 pt-10">
      <div class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Periode aktif</div>
      <h2 class="text-xl md:text-2xl font-bold text-stone-900 mb-1">Survei yang sedang dibuka</h2>
      <p class="text-stone-500 text-[15px] mb-6">Pilih survei sesuai tahun kelulusan Anda.</p>
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="p in periods" :key="p.id" class="feature-card period-card !p-5 flex flex-col">
          <div class="flex items-center gap-2 mb-2 text-xs">
            <span class="font-semibold px-2 py-0.5 rounded bg-amber-100 text-amber-800">{{ stageLabel(p.stage) }}</span>
            <span v-if="p.graduation_year_from" class="text-stone-500">Lulusan {{ p.graduation_year_from }}{{ p.graduation_year_to && p.graduation_year_to !== p.graduation_year_from ? '–' + p.graduation_year_to : '' }}</span>
          </div>
          <div class="font-semibold text-stone-900 mb-1">{{ p.name }}</div>
          <div class="text-[13px] text-stone-500 mb-4">
            Dibuka hingga {{ dayjs(p.end_date).format('DD MMMM YYYY') }}
            <span v-if="daysLeft(p) !== null" class="block mt-1 font-medium text-stone-700">Sisa {{ daysLeft(p) }} hari</span>
          </div>
          <a :href="p.stage === 'user_survey' ? '/pengguna-lulusan/umum' : (alumni ? '/alumni-portal' : loginUrl)" class="period-card__cta">
            Isi sekarang <Icon icon="solar:arrow-right-linear" />
          </a>
        </div>
      </div>
    </section>

    <!-- ALUR PENGISIAN -->
    <section class="max-w-6xl mx-auto px-4 pt-14">
      <div class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Cara mengisi</div>
      <h2 class="text-xl md:text-2xl font-bold text-stone-900 mb-1">Alur pengisian</h2>
      <p class="text-stone-500 text-[15px] mb-6">Tiga langkah, sekitar 15 menit.</p>
      <ol class="steps-row grid md:grid-cols-3 gap-4 list-none p-0 m-0">
        <li v-for="(st, i) in steps" :key="st.title" class="feature-card !p-5 flex gap-4">
          <span class="w-9 h-9 shrink-0 rounded-full bg-amber-400 text-stone-900 text-sm font-bold grid place-items-center ring-4 ring-amber-100">{{ i + 1 }}</span>
          <div>
            <div class="font-semibold text-stone-900 mb-1">{{ st.title }}</div>
            <div class="text-sm text-stone-600 leading-relaxed">{{ st.text }}</div>
          </div>
        </li>
      </ol>
    </section>

    <!-- MANFAAT -->
    <section class="max-w-6xl mx-auto px-4 pt-14">
      <div class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Manfaat</div>
      <h2 class="text-xl md:text-2xl font-bold text-stone-900 mb-1">Mengapa tracer study penting</h2>
      <p class="text-stone-500 text-[15px] mb-6">Jawaban alumni dipakai untuk penjaminan mutu dan pengembangan program studi.</p>
      <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="f in features" :key="f.title" class="feature-card feature-card--hover">
          <div class="w-11 h-11 rounded-lg bg-amber-100 text-amber-700 grid place-items-center mb-3"><Icon :icon="f.icon" class="text-2xl" /></div>
          <div class="font-semibold text-stone-900 mb-1">{{ f.title }}</div>
          <div class="text-sm text-stone-600 leading-relaxed">{{ f.text }}</div>
        </div>
      </div>
    </section>

    <!-- LOWONGAN -->
    <section v-if="vacancies.length" class="max-w-6xl mx-auto px-4 pt-14">
      <div class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Karier</div>
      <div class="flex items-end justify-between mb-5">
        <h2 class="text-xl md:text-2xl font-bold text-stone-900 m-0">Lowongan terbaru untuk alumni</h2>
        <a :href="loginUrl" class="text-sm font-semibold text-amber-700 hidden sm:block">Lihat semua di portal</a>
      </div>
      <div class="grid md:grid-cols-3 gap-4">
        <div v-for="v in vacancies" :key="v.id" class="feature-card feature-card--hover !p-5">
          <div class="font-semibold text-stone-900 truncate">{{ v.title }}</div>
          <div class="text-[13px] text-stone-500 truncate mb-3">{{ v.company_name }}</div>
          <div class="flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-stone-600">
            <span v-if="v.location"><Icon icon="solar:map-point-linear" class="inline" /> {{ v.location }}</span>
            <span v-if="v.employment_type">{{ v.employment_type }}</span>
            <span v-if="v.deadline">s.d. {{ dayjs(v.deadline).format('DD MMM YYYY') }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="max-w-6xl mx-auto px-4 pt-14 grid lg:grid-cols-[1fr_1.6fr] gap-6 lg:gap-10 items-start">
      <div>
        <div class="text-xs font-semibold uppercase tracking-wider text-amber-700 mb-1">Bantuan</div>
        <h2 class="text-xl md:text-2xl font-bold text-stone-900 mb-2">Pertanyaan umum</h2>
        <p class="text-stone-500 text-[15px] mb-4">Belum menemukan jawabannya? Hubungi Unit Layanan Karir dan Alumni.</p>
        <a v-if="contactEmail" :href="'mailto:' + contactEmail" class="inline-flex items-center gap-2 text-sm font-semibold text-amber-800 bg-amber-100 hover:bg-amber-200 rounded-lg px-3 py-2">
          <Icon icon="solar:letter-linear" class="text-base" /> {{ contactEmail }}
        </a>
      </div>
      <a-collapse accordion :bordered="false" class="faq-list" expand-icon-position="end">
        <a-collapse-panel v-for="(f, i) in faqs" :key="i" :header="f.q" class="font-medium">
          <p class="font-normal text-stone-600 m-0 leading-relaxed">{{ f.a }}</p>
        </a-collapse-panel>
      </a-collapse>
    </section>

    <!-- AJAKAN -->
    <section class="max-w-6xl mx-auto px-4 pt-14 pb-4">
      <div class="cta-band">
        <div>
          <h2 class="text-lg md:text-xl font-bold text-stone-900 m-0">{{ loggedIn ? 'Lanjutkan pengisian Anda' : 'Sudah lulus? Bagikan jejak karier Anda' }}</h2>
          <p class="text-[14px] text-stone-700 mt-1 mb-0">Cukup sekali isi per periode. Jawaban Anda sangat berarti bagi adik tingkat.</p>
        </div>
        <a :href="primaryHref" class="shrink-0">
          <a-button type="primary" size="large" class="btn-brand !h-11 !px-6">
            {{ primaryLabel }} <Icon icon="solar:arrow-right-linear" class="inline ml-1.5" />
          </a-button>
        </a>
      </div>
    </section>
  </div>
</template>
