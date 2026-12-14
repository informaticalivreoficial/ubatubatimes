/** @type {import('tailwindcss').Config} */
export default {
  content: [
      './resources/**/*.blade.php',
      './resources/**/*.js',
      './resources/**/*.vue',
  ],
  theme: {
    extend: {},
  },
  plugins: [
    require('@tailwindcss/typography'),
  ],
  safelist: [
    'from-fuchsia-500',
    'to-rose-500',
    'from-blue-600',
    'to-blue-500',
    'from-red-600',
    'to-red-500',
    'from-slate-800',
    'to-slate-600',
    'from-slate-900',
    'to-cyan-500',
  ],
}

