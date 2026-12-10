import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

const berkasDevSementara = [
    path.resolve(process.cwd(), 'public/hot'),
    path.resolve(process.cwd(), 'public/fonts-manifest.dev.json'),
];

const hapusBerkasHot = () => {
    for (const file of berkasDevSementara) {
        fs.rmSync(file, { force: true });
    }
};

function pembersihHotVite() {
    return [
        {
            name: 'frs-bersihkan-hot-saat-build',
            apply: 'build',
            buildStart() {
                hapusBerkasHot();
            },
            closeBundle() {
                hapusBerkasHot();
            },
        },
        {
            name: 'frs-bersihkan-hot-saat-serve-tutup',
            apply: 'serve',
            configureServer(server) {
                const tanganiBreak = () => {
                    hapusBerkasHot();
                    process.exit(0);
                };

                process.once('SIGBREAK', tanganiBreak);
                server.httpServer?.once('close', () => {
                    process.removeListener('SIGBREAK', tanganiBreak);
                });
            },
        },
    ];
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/home/pimpinan-motion.js',
                'resources/js/home/orbit-fakultas.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
        ...pembersihHotVite(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
