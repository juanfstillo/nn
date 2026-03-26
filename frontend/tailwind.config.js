/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        gestiona: {
          green: '#abe336',
          'green-dark': '#6bb332',
          dark: '#2a2929',
          neutral: '#463f4b',
          red: '#cc2030',
        }
      },
    },
  },
  plugins: [],
}