import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        // Tailwind's optimizer rewrites :dir(rtl) as a :lang() list that includes Urdu,
        // which would flip our left-to-right Roman Urdu (ur-Latn) pages.
        tailwindcss({ optimize: false }),
    ]),
    build: {
        // First versions with native :dir(), so it is not rewritten here either.
        cssTarget: ['chrome120', 'edge120', 'firefox49', 'safari16.4'],
    },
    server: {
        cors: true,
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
});
