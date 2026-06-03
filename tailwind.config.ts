import type { Config } from 'tailwindcss'

const config: Config = {
  content: ['./src/**/*.{js,ts,jsx,tsx,mdx}'],
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#eff6ff',
          100: '#dbeafe',
          200: '#bfdbfe',
          300: '#93c5fd',
          400: '#60a5fa',
          500: '#3b82f6',
          600: '#2563eb',
          700: '#1d4ed8',
          800: '#1e40af',
          900: '#1e3a8a',
        },
        gold: {
          50: '#fffbeb',
          100: '#fef3c7',
          200: '#fde68a',
          300: '#fcd34d',
          400: '#fbbf24',
          500: '#f59e0b',
          600: '#d97706',
          700: '#b45309',
          800: '#92400e',
          900: '#78350f',
        },
        // Variantes que respeitam as CSS variables do tema (configurável pelo admin)
        app: {
          bg: 'var(--app-bg, #F8FAFC)',
          header: 'var(--app-header, #FFFFFF)',
          'header-text': 'var(--app-header-text, #1E3A8A)',
          primary: 'var(--app-primary, #1D4ED8)',
          'primary-text': 'var(--app-primary-text, #FFFFFF)',
          card: 'var(--app-card, #FFFFFF)',
          border: 'var(--app-border, #E2E8F0)',
          accent: 'var(--app-accent, #F59E0B)',
          text: 'var(--app-text, #1E293B)',
          'text-muted': 'var(--app-text-muted, #64748B)',
        },
      },
      fontFamily: {
        sans: ['var(--font-inter)', 'system-ui', 'sans-serif'],
      },
    },
  },
  plugins: [],
}
export default config
