/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/js/Pages/Landing/**/*.vue',
        './resources/views/landing-app.blade.php',
        './resources/views/components/adsense*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                sage: '#8A9A5B',
                cream: '#FAF9F6',
                charcoal: '#2D2D2D',
            },
            fontFamily: {
                sans: ['Inter', 'sans-serif'],
                display: ['Playfair Display', 'serif'],
            },
        },
    },
    plugins: [],
};
