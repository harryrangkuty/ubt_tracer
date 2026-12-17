<script>
export default {
  props: { title: String },
  data() { return { loading: true, u: null }; },
  mounted() { this.load(); },
  methods: {
    async load() {
      try {
        const { data } = await this.axios.get(this.readRoute, { params: { req: 'user_data' } });
        this.u = data.models;
      } catch (e) { this.$onAjaxError(e); } finally { this.loading = false; }
    },
    headline(s) { return String(s || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()); },
  },
};
</script>

<template>
  <div>
    <page-hero icon="solar:user-circle-bold-duotone" :title="title" sub="Akun Anda terhubung dengan SSO SI-DARA. Perubahan nama, email, foto, dan kata sandi dilakukan melalui SI-DARA." />
    <div v-if="loading" class="skeleton h-48"></div>
    <div v-else-if="u" class="grid lg:grid-cols-[340px_1fr] gap-4">
      <a-card :bordered="false">
        <div class="text-center">
          <div class="avatar-ring mx-auto w-28 h-28 rounded-full overflow-hidden grid place-items-center text-4xl font-bold text-white" style="background:#d97706">
            <img v-if="u.photo" :src="u.photo" class="w-full h-full object-cover" alt="foto" />
            <span v-else>{{ (u.name || '?').charAt(0) }}</span>
          </div>
          <div class="text-xl font-semibold mt-3">{{ u.name }}</div>
          <div class="text-gray-500 text-sm">{{ u.identifier }}</div>
          <div class="text-gray-500 text-sm">{{ u.email }}</div>
        </div>
      </a-card>
      <div class="grid gap-4 content-start">
        <a-card :bordered="false" title="Peran (Role)">
          <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
            <div v-for="r in u.roles" :key="r.id" class="soft-panel flex items-center gap-3">
              <Icon icon="solar:shield-user-bold-duotone" class="text-2xl text-orange-500" />
              <div class="flex-1 font-semibold">{{ headline(r.name) }}</div>
            </div>
          </div>
        </a-card>
        <a-card :bordered="false" title="Cakupan Data">
          <a-descriptions :column="1" size="small" bordered>
            <a-descriptions-item label="Fakultas">{{ u.faculty?.name || 'Seluruh fakultas' }}</a-descriptions-item>
            <a-descriptions-item label="Program studi">{{ u.study_program ? u.study_program.level + ' ' + u.study_program.name : 'Seluruh program studi' }}</a-descriptions-item>
            <a-descriptions-item label="Tipe akun">{{ u.type || '-' }}</a-descriptions-item>
          </a-descriptions>
          <div class="text-xs text-gray-500 mt-2">Cakupan diatur oleh administrator di menu Manajemen Akun Pengguna.</div>
        </a-card>
      </div>
    </div>
  </div>
</template>
