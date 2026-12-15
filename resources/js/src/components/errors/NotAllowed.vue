<script>
export default {
  props: { message: { type: String, default: 'Anda tidak memiliki akses ke halaman ini. Hubungi administrator bila perlu.' } },
  computed: {
    backUrl() { return window.location.pathname.startsWith('/alumni-portal') ? '/alumni-portal' : (window._PORTAL ? '/' : '/dashboard'); },
  },
};
</script>

<template>
  <div class="min-h-[60vh] grid place-items-center px-4 py-16">
    <div class="text-center max-w-md ">
      <div class="mx-auto mb-4 w-14 h-14 rounded-full bg-rose-50 grid place-items-center text-rose-500">
        <Icon icon="solar:shield-cross-linear" class="text-3xl" />
      </div>
      <h2 class="text-xl font-semibold text-gray-800 mb-1">Akses Ditolak</h2>
      <p class="text-gray-500 mb-6">{{ message }}</p>
      <a :href="backUrl"><a-button type="primary" class="btn-brand">Kembali</a-button></a>
    </div>
  </div>
</template>
