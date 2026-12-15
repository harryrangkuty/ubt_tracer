/** @type {import('tailwindcss').Config} */

// Skala warna tema Tracer Study — HARUS sama dengan token di resources/sass/app.scss
module.exports = {
  content: [
    './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    './storage/framework/views/*.php',
    './resources/views/**/*.blade.php',
    './resources/js/**/*.js',
    './resources/js/**/*.vue',
  ],
  theme: {
    extend: {
      colors: {
        // cokelat tua untuk teks di atas kuning
        cocoa: {
          50: '#fbf6ee',
          100: '#f3e6cc',
          300: '#c9a77a',
          500: '#8a6a3a',
          700: '#5a3a17',
          800: '#3b2410',
          900: '#2a1706',
        },
        honey: {
          50: '#fffbeb',
          100: '#fef3c7',
          200: '#fde68a',
          300: '#fcd34d',
          400: '#fbbf24',
          500: '#f59e0b',
          600: '#d97706',
          700: '#b45309',
        },
      },
      fontFamily: {
        // satu keluarga huruf (Inter) agar tampilan formal & konsisten
        serif: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        '4xl': '2rem',
      },
    },
  },
  plugins: [],
}
