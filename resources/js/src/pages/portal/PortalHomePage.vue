<script>
export default {
  props: { title: String },
  data() {
    return {
      loading: true,
      data: { alumni: {}, periods: [], history: [], vacancies: [] },
      tab: 'survei',
      photoError: false,
      profile: {},
      saving: false,
      vacancy: null,
    };
  },
  computed: {
    a() { return this.data.alumni || {}; },
    pending() { return this.data.periods.filter((p) => p.status !== 'submitted'); },
  },
  mounted() { this.load(); },
  methods: {
    async load() {
      this.loading = true;
      try {
        const { data } = await this.axios.get('/alumni-portal/read', { params: { req: 'home' } });
        this.data = data;
        this.profile = { email: data.alumni.email, phone: data.alumni.phone, city: data.alumni.city, province: data.alumni.province, linkedin: data.alumni.linkedin };
      } catch (e) {
        this.openNotification('Gagal memuat data portal.', 'error');
      } finally {
        this.loading = false;
      }
    },
    async saveProfile() {
      this.saving = true;
      try {
        await this.axios.post('/alumni-portal/write', { req: 'profile', ...this.profile });
        this.openNotification('Data kontak berhasil diperbarui.', 'success');
        this.load();
      } catch (e) {
        this.openNotification(e.response?.data?.message || 'Gagal menyimpan.', 'error');
      } finally {
        this.saving = false;
      }
    },
    statusTag(s) {
      return { submitted: ['green', 'Sudah dikirim'], draft: ['orange', 'Draf'], belum: ['default', 'Belum diisi'] }[s] || ['default', s];
    },
  },
};
</script>

<template>
  <div>
    <section class="portal-hero portal-hero--soft">
      <div class="relative z-10 max-w-6xl mx-auto px-4 pt-8 pb-14 md:pt-10">
        <div class="flex items-center gap-4">
          <img v-if="a.photo && !photoError" :src="a.photo" alt="Foto" class="w-12 h-12 md:w-16 md:h-16 shrink-0 rounded-full object-cover border-2 border-white" @error="photoError = true" />
          <div v-else class="w-12 h-12 md:w-16 md:h-16 shrink-0 rounded-full bg-amber-600 grid place-items-center text-xl md:text-2xl font-semibold text-white">{{ (a.name || '?').charAt(0) }}</div>
          <div class="flex-1">
            <div class="text-sm text-stone-500">Selamat datang,</div>
            <h1 class="text-xl md:text-3xl font-bold text-stone-900 m-0 leading-tight">{{ a.name || '...' }}</h1>
            <div class="flex flex-wrap gap-x-3 gap-y-1 mt-2 text-[13px] text-stone-600">
              <span class="">NIM {{ a.nim }}</span>
              <span class="">{{ a.prodi }}</span>
              <span v-if="a.graduation_year">Lulus {{ a.graduation_year }}</span>
              <span v-else-if="a.id" class="text-amber-800">Tahun lulus belum tercatat</span>
              <span v-if="a.employment_status" class="">{{ employmentLabel(a.employment_status) }}</span>
            </div>
          </div>
        </div>
      </div>
          <svg class="hero-waves" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,66 C260,96 520,40 780,62 C1040,84 1260,52 1440,64 L1440,90 L0,90 Z" fill="#fbf8f1" />
      </svg>
    </section>

    <div class="max-w-6xl mx-auto px-4 -mt-8 relative z-10">
      <div class="pill-tabs mb-5 bg-white rounded-lg px-2 border border-stone-200">
        <span class="pill" :class="{ 'is-active': tab === 'survei' }" @click="tab = 'survei'"><Icon icon="solar:clipboard-list-bold-duotone" /> Survei Saya
          <a-badge v-if="pending.length" :count="pending.length" :number-style="{ backgroundColor: '#e11d48' }" /></span>
        <span class="pill" :class="{ 'is-active': tab === 'profil' }" @click="tab = 'profil'"><Icon icon="solar:user-id-bold-duotone" /> Data Kontak</span>
        <span class="pill" :class="{ 'is-active': tab === 'loker' }" @click="tab = 'loker'"><Icon icon="solar:case-minimalistic-bold-duotone" /> Lowongan</span>
      </div>

      <div v-if="loading" class="grid md:grid-cols-2 gap-4"><div class="skeleton h-40"></div><div class="skeleton h-40"></div></div>

      <!-- SURVEI -->
      <div v-else-if="tab === 'survei'" class="grid lg:grid-cols-[1fr_320px] gap-5">
        <div class="grid gap-4 content-start">
          <div v-if="!data.periods.length" class="survey-card p-10 text-center">
            <Icon icon="solar:sleeping-square-bold-duotone" class="text-6xl text-amber-400 mx-auto" />
            <template v-if="a.id && !a.graduation_year">
              <div class="font-semibold text-lg mt-3">Tahun lulus Anda belum tercatat</div>
              <div class="text-stone-500 text-sm max-w-md mx-auto">Survei ditampilkan sesuai tahun kelulusan. Tim tracer study akan melengkapi data Anda dari SIAKAD; bila perlu, hubungi kontak di samping.</div>
            </template>
            <template v-else>
              <div class="font-semibold text-lg mt-3">Belum ada survei untuk Anda saat ini</div>
              <div class="text-stone-500 text-sm">Kami akan mengabari lewat email/WhatsApp saat periode tracer study angkatan Anda dibuka.</div>
            </template>
          </div>
          <div v-for="p in data.periods" :key="p.id" class="survey-card p-5 md:p-6 flex flex-col md:flex-row md:items-center gap-4">
            <div class="w-14 h-14 rounded-lg grid place-items-center shrink-0"
              :class="p.status === 'submitted' ? 'bg-teal-100 text-teal-600' : 'bg-amber-100 text-amber-600'">
              <Icon :icon="p.status === 'submitted' ? 'solar:check-read-bold-duotone' : 'solar:pen-new-round-bold-duotone'" class="text-3xl" />
            </div>
            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-orange-600">{{ p.stage_label }}</span>
                <a-tag :color="statusTag(p.status)[0]" class="!m-0">{{ statusTag(p.status)[1] }}</a-tag>
              </div>
              <div class="font-semibold text-lg text-stone-800">{{ p.name }}</div>
              <div class="text-xs text-stone-500">Ditutup {{ dayjs(p.end_date).format('DD MMMM YYYY') }} · {{ p.days_left >= 0 ? p.days_left + ' hari lagi' : 'sudah lewat' }}</div>
              <div v-if="p.status === 'draft'" class="mt-2 max-w-sm">
                <div class="progress-track"><div class="progress-fill" :style="{ width: p.progress + '%' }"></div></div>
                <div class="text-[11px] text-stone-500 mt-1">Progres {{ p.progress }}%</div>
              </div>
            </div>
            <a :href="'/alumni-portal/survei/' + p.id">
              <a-button v-if="p.status === 'submitted'" size="large">Lihat</a-button>
              <a-button v-else type="primary" size="large" class="btn-brand">{{ p.status === 'draft' ? 'Lanjutkan' : 'Mulai Isi' }} <Icon icon="solar:arrow-right-linear" class="inline ml-1" /></a-button>
            </a>
          </div>
        </div>
        <div class="grid gap-4 content-start">
          <div class="survey-card p-5">
            <div class="section-title mb-3">Riwayat pengisian</div>
            <a-empty v-if="!data.history.length" description="Belum ada" :image="null" />
            <div v-for="h in data.history" :key="h.id" class="flex items-center gap-3 py-2 border-b border-dashed border-amber-100 last:border-0">
              <Icon icon="solar:verified-check-bold" class="text-teal-500 text-xl" />
              <div class="min-w-0">
                <div class="font-semibold text-sm truncate">{{ h.period }}</div>
                <div class="text-xs text-stone-500">{{ filterDateTime(h.submitted_at) }}</div>
              </div>
            </div>
          </div>
          <div class="survey-card p-5">
            <div class="font-semibold mb-1">Butuh bantuan?</div>
            <div class="text-sm text-stone-600 mb-3">Hubungi tim tracer study bila ada kendala pengisian.</div>
            <div class="grid gap-2 text-sm">
              <a v-if="data.contact_email" :href="'mailto:' + data.contact_email" class="font-semibold text-orange-600"><Icon icon="solar:letter-bold-duotone" class="inline" /> {{ data.contact_email }}</a>
              <span v-if="data.contact_whatsapp" class="font-semibold"><Icon icon="logos:whatsapp-icon" class="inline" /> {{ data.contact_whatsapp }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- PROFIL -->
      <div v-else-if="tab === 'profil'" class="survey-card p-5 md:p-7 max-w-3xl">
        <div class="section-title mb-1">Perbarui data kontak</div>
        <p class="text-sm text-stone-500 mb-5">Data ini digunakan untuk mengirim undangan survei dan informasi alumni. Data akademik (nama, NIM, prodi) hanya dapat diubah oleh admin.</p>
        <a-form layout="vertical">
          <div class="grid md:grid-cols-2 gap-x-4">
            <a-form-item label="Email"><a-input v-model:value="profile.email" size="large" /></a-form-item>
            <a-form-item label="No. HP / WhatsApp"><a-input v-model:value="profile.phone" size="large" /></a-form-item>
            <a-form-item label="Kota / Kabupaten"><a-input v-model:value="profile.city" size="large" /></a-form-item>
            <a-form-item label="Provinsi"><a-input v-model:value="profile.province" size="large" /></a-form-item>
            <a-form-item label="Profil LinkedIn" class="md:col-span-2"><a-input v-model:value="profile.linkedin" size="large" placeholder="https://linkedin.com/in/..." /></a-form-item>
          </div>
          <a-button type="primary" size="large" class="btn-brand" :loading="saving" @click="saveProfile">Simpan Perubahan</a-button>
        </a-form>
      </div>

      <!-- LOKER -->
      <div v-else class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div v-if="!data.vacancies.length" class="survey-card p-10 text-center md:col-span-3">
          <Icon icon="solar:case-minimalistic-bold-duotone" class="text-6xl text-amber-300 mx-auto" />
          <div class="font-bold mt-2">Belum ada lowongan aktif</div>
        </div>
        <div v-for="v in data.vacancies" :key="v.id" class="feature-card !p-5 cursor-pointer" @click="vacancy = v">
          <div class="font-semibold text-stone-800">{{ v.title }}</div>
          <div class="text-sm text-stone-500 mb-3">{{ v.company_name }}</div>
          <div class="flex flex-wrap gap-2 text-xs">
            <span v-if="v.location" class="px-2 py-1 rounded-lg bg-stone-100">{{ v.location }}</span>
            <span v-if="v.employment_type" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700">{{ v.employment_type }}</span>
            <span v-if="v.salary_range" class="px-2 py-1 rounded-lg bg-teal-50 text-teal-700">{{ v.salary_range }}</span>
          </div>
          <div v-if="v.deadline" class="text-xs text-rose-600 mt-3">Batas lamaran {{ dayjs(v.deadline).format('DD MMM YYYY') }}</div>
        </div>
      </div>
    </div>

    <a-modal :open="!!vacancy" :title="vacancy?.title" :footer="null" @cancel="vacancy = null" width="640px">
      <template v-if="vacancy">
        <div class="text-stone-500 mb-3">{{ vacancy.company_name }} · {{ vacancy.location }}</div>
        <div class="whitespace-pre-line text-[14px] leading-relaxed mb-4">{{ vacancy.description }}</div>
        <a v-if="vacancy.apply_url" :href="vacancy.apply_url" target="_blank" rel="noopener"><a-button type="primary" class="btn-brand">Lamar Sekarang</a-button></a>
      </template>
    </a-modal>
  </div>
</template>
