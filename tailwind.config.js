/** @type {import('tailwindcss').Config} */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.vue',
    './app/Livewire/**/*.php',
    './app/Http/Livewire/**/*.php',
  ],
  safelist: [
    {
      pattern: /bg-(slate|blue|emerald|violet|cyan|pink|teal)-(50|100|400|500|600)\/(10|15|20|30|40|50|70)/,
    },
    {
      pattern: /bg-(slate|blue|emerald|violet|cyan|pink|teal)-(50|100|400|500|600)/,
    },
    {
      pattern: /text-(slate|blue|emerald|violet|cyan|pink|teal)-(300|400|500|600|700|800)/,
    },
    {
      pattern: /border-(slate|blue|emerald|violet|cyan|pink|teal)-(100|200|300|400|500)/,
    },
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'ui-sans-serif', 'system-ui'],
      },
      colors: {
        // Base backgrounds (Clean Light Theme)
        'bg-primary':   '#f8fafc',   // Slate 50 - Very clean light background
        'bg-secondary': '#ffffff',   // White for cards and sidebars
        'bg-elevated':  '#e2e8f0',   // Slate 200 for borders/dividers

        // Brand (premium slate indigo/blue)
        'primary':      '#3b82f6',   // Vibrant Blue for clean modern look
        'primary-hover':'#2563eb',   // Indigo-like blue
        'primary-light':'#dbeafe',   // Light blue

        // Status
        'success':      '#10b981',
        'warning':      '#f59e0b',
        'danger':       '#ef4444',
        'info':         '#3b82f6',

        // Token statistik/kartu (2026-08-10, v3.54) -- dipakai komponen
        // <x-stat-card>. 3 dari 4 SENGAJA cuma alias warna status di atas
        // (success/warning/info) biar 1 sumber kebenaran, cuma 'accent'
        // yg baru (belum ada token utk metrik netral/hitungan spt "jumlah
        // kegiatan"). Jangan tambah token warna stat baru tanpa taruh di
        // sini dulu -- itu tujuan token ini ada (FSD §8 #21, ditutup).
        //
        // Catatan: nama 'accent' SENGAJA sama dgn role bawaan DaisyUI (lihat
        // blok `daisyui.themes` di bawah, accent DaisyUI = '#64748b' slate,
        // BEDA dari punya kita di sini) -- ini KONSISTEN dgn pola yg SUDAH
        // ada dari awal (primary/success/warning/info di atas jg sengaja
        // nabrak nama role DaisyUI), aman krn urutan `@tailwind base;
        // components; utilities;` di `app.css` bikin utility Tailwind
        // (`bg-accent` dst, dari `theme.extend.colors`) SELALU menang atas
        // kelas komponen DaisyUI yg nama sama. Jangan panik kalau nemu lagi
        // nama tabrakan spt ini -- itu memang polanya, bukan bug.
        'accent':       '#8b5cf6',
      },
      borderRadius: {
        DEFAULT: '0.5rem',
        'xl': '0.75rem',
        '2xl': '1rem',
      },
      animation: {
        'fade-in':  'fadeIn 0.3s ease-in-out',
        'slide-in': 'slideIn 0.25s ease-out',
        'pulse-soft': 'pulseSoft 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
        'spin-slow': 'spin 2.5s linear infinite',
      },
      keyframes: {
        fadeIn: {
          '0%':   { opacity: '0', transform: 'translateY(8px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        slideIn: {
          '0%':   { transform: 'translateX(-100%)' },
          '100%': { transform: 'translateX(0)' },
        },
        pulseSoft: {
          '0%, 100%': { opacity: '1' },
          '50%':      { opacity: '.7' },
        },
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms')({
      strategy: 'class',
    }),
    require('daisyui'),
  ],
  daisyui: {
    themes: [
      {
        simbape: {
          'primary':          '#3b82f6',
          'primary-content':  '#ffffff',
          'secondary':        '#06b6d4',
          'secondary-content':'#ffffff',
          'accent':           '#64748b',
          'accent-content':   '#ffffff',
          'neutral':          '#0f172a',
          'neutral-content':  '#94a3b8',
          'base-100':         '#080c14',
          'base-200':         '#0f172a',
          'base-300':         '#1e293b',
          'base-content':     '#f8fafc',
          'info':             '#3b82f6',
          'success':          '#10b981',
          'warning':          '#f59e0b',
          'error':            '#ef4444',
        },
      },
    ],
    darkTheme: 'simbape',
    base: true,
    styled: true,
    utils: true,
    logs: false,
  },
};
