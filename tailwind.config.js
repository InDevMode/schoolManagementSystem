import defaultTheme from 'tailwindcss/defaultTheme';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,ts,js}',
    ],
    safelist: [
        // Variantes AppBadge dynamiques (typeMap) — purple, cyan, amber
        // Les classes sont construites dynamiquement donc non détectées par le scanner Tailwind
        'bg-purple-100', 'text-purple-700', 'dark:bg-purple-900/30', 'dark:text-purple-300', 'bg-purple-500',
        'bg-cyan-100',   'text-cyan-700',   'dark:bg-cyan-900/30',   'dark:text-cyan-300',   'bg-cyan-500',
        'bg-amber-100',  'text-amber-700',  'dark:bg-amber-900/30',  'dark:text-amber-300',  'bg-amber-500',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                inter: ['Inter', ...defaultTheme.fontFamily.sans],
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Couleur primaire : Violet #8B4AE3 (palette ByZagid)
                primary: {
                    50:  '#f6f1ff',
                    100: '#f0e8ff',
                    200: '#e1d2fc',
                    300: '#c2a4f4',
                    400: '#a874ec',
                    500: '#9a5ce8',
                    600: '#8B4AE3', // principale
                    700: '#7637c9',
                    800: '#4a1d78',
                    900: '#31134f',
                    950: '#190b2e',
                },
                // Couleur secondaire : Indigo doux
                secondary: {
                    50:  '#eef2ff',
                    100: '#e0e7ff',
                    200: '#c7d2fe',
                    300: '#a5b4fc',
                    400: '#818cf8',
                    500: '#6366f1',
                    600: '#4f46e5',
                    700: '#4338ca',
                    800: '#3730a3',
                    900: '#312e81',
                },
                // Succès
                success: {
                    50:  '#f0fdf4',
                    100: '#dcfce7',
                    300: '#86efac',
                    500: '#22c55e',
                    600: '#16a34a',
                    700: '#15803d',
                    900: '#14532d',
                },
                // Danger
                danger: {
                    50:  '#fff1f2',
                    100: '#ffe4e6',
                    300: '#fca5a5',
                    500: '#ef4444',
                    600: '#dc2626',
                    700: '#b91c1c',
                    900: '#7f1d1d',
                },
                // Warning
                warning: {
                    50:  '#fffbeb',
                    100: '#fef3c7',
                    300: '#fcd34d',
                    500: '#f59e0b',
                    600: '#d97706',
                    700: '#b45309',
                    900: '#78350f',
                },
                // Info
                info: {
                    50:  '#eff6ff',
                    100: '#dbeafe',
                    300: '#93c5fd',
                    500: '#3b82f6',
                    600: '#2563eb',
                    700: '#1d4ed8',
                    900: '#1e3a8a',
                },
            },
            boxShadow: {
                card: '0 1px 3px 0 rgba(0,0,0,0.08), 0 1px 2px -1px rgba(0,0,0,0.06)',
                'card-md': '0 4px 6px -1px rgba(0,0,0,0.08), 0 2px 4px -2px rgba(0,0,0,0.06)',
                'card-lg': '0 10px 15px -3px rgba(0,0,0,0.08), 0 4px 6px -4px rgba(0,0,0,0.06)',
            },
            borderRadius: {
                xl: '0.75rem',
                '2xl': '1rem',
                '3xl': '1.5rem',
            },
            animation: {
                'fade-in': 'fadeIn 0.2s ease-out',
                'slide-down': 'slideDown 0.2s ease-out',
                'slide-up': 'slideUp 0.2s ease-out',
                'fade-slide': 'fadeSlide 0.45s cubic-bezier(0.16, 1, 0.3, 1)',
            },
            transitionDuration: {
                '400': '400ms',
            },
            keyframes: {
                fadeIn: {
                    from: { opacity: '0' },
                    to:   { opacity: '1' },
                },
                slideDown: {
                    from: { opacity: '0', transform: 'translateY(-8px)' },
                    to:   { opacity: '1', transform: 'translateY(0)' },
                },
                slideUp: {
                    from: { opacity: '0', transform: 'translateY(8px)' },
                    to:   { opacity: '1', transform: 'translateY(0)' },
                },
            },
        },
    },
    plugins: [],
};
