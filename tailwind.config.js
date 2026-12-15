export default {
    content: [
        './resources/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/Support/**/*.php',
        './vendor/livewire/livewire/dist/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                ink: '#090a0d',
                panel: '#12141a',
                card: '#1a1d25',
                line: '#323744',
                brass: '#d4b06a',
                brass2: '#8d6b34',
                parchment: '#f4f0e6',
                mute: '#9c968b',
            },
            fontFamily: {
                sans: ['Barlow', 'ui-sans-serif', 'sans-serif'],
                display: ['Oswald', 'sans-serif'],
            },
            boxShadow: {
                card: '0 18px 40px rgba(0,0,0,.28)',
            },
        },
    },
    plugins: [],
};
