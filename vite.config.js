import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    experimental: {
        // O CSS procura as fontes ao lado dele mesmo. Assim os ícones aparecem tanto
        // no "php artisan serve" quanto numa subpasta do XAMPP.
        renderBuiltUrl: () => ({ relative: true }),
    },
    plugins: [
        laravel({
            input: ['resources/scss/app.scss', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // O Bootstrap 5.3 ainda usa recursos antigos do Sass.
                // Escondemos os avisos que não dependem de nós.
                quietDeps: true,
                silenceDeprecations: ['import'],
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
