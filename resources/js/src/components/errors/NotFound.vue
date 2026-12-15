<script>
export default {
  props: { message: { type: String, default: 'Halaman yang Anda cari tidak ditemukan atau sudah dipindahkan.' } },
};
</script>

<template>
  <div class="min-h-[70vh] grid place-items-center px-4 py-16">
    <div class="text-center max-w-md ">
      <div class="text-[120px] leading-none font-bold text-gradient">404</div>
      <div class="mx-auto -mt-2 mb-4 w-16 h-16 rounded-lg bg-amber-100 grid place-items-center text-amber-600">
        <Icon icon="solar:map-point-search-bold-duotone" class="text-4xl" />
      </div>
      <h2 class="text-xl font-semibold text-gray-800 mb-1">Oops, jejaknya hilang</h2>
      <p class="text-gray-500 mb-6">{{ message }}</p>
      <a href="/"><a-button type="primary" size="large" class="btn-brand">Kembali ke Beranda</a-button></a>
    </div>
  </div>
</template>
