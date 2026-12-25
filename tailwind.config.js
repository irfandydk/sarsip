/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './index.php',
    './views/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
        doc: ['Arial', '"Times New Roman"', 'serif'],
      },
      colors: {
        role: {
          primary: 'var(--role-primary)',
          hover: 'var(--role-primary-dark)',
          accent: 'var(--role-accent)',
          soft: 'var(--role-soft)',
          'soft-text': 'var(--role-soft-text)',
          border: 'var(--role-border)',
        },
        basarnas: {
          50: '#fff7ed',
          100: '#ffedd5',
          200: '#fed7aa',
          300: '#fdba74',
          400: '#fb923c',
          500: '#f97316',
          600: '#ea580c',
          700: '#c2410c',
          800: '#9a3412',
          900: '#7c2d12',
        },
      },
      boxShadow: {
        card: '0 1px 3px 0 rgba(15, 23, 42, 0.06), 0 1px 2px -1px rgba(15, 23, 42, 0.04)',
        'role-glow': '0 10px 25px -8px rgba(var(--role-primary-rgb), 0.35)',
        paper: '0 10px 30px rgba(15, 23, 42, 0.14)',
      },
    },
  },
  plugins: [],
};
