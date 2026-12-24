import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import {
    defineConfig
} from 'vite';
import tailwindcss from "@tailwindcss/vite";
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    // public/build/licenses.md: avisos de copyright del JavaScript que se distribuye. Se enlaza en /credits
    build: {
        license: { fileName: 'licenses.md' },
    },
    define: {
        PACKAGE_VERSION: JSON.stringify('3.2.1'),
    },
    optimizeDeps: {
        include: ['@headlessui/react', 'katex', 'rehype-katex', 'remark-math', 'rehype-mathjax'],
        esbuildOptions: {
            define: {
                PACKAGE_VERSION: JSON.stringify('3.2.1'),
            },
        },
    },
    server: {
	cors: true,
        host: 'localhost',
        port: 5173,
        strictPort: true,
        origin: 'http://localhost:5173',
        // Sin esto vigila unos 25.000 archivos que no son del frontend y la web tarda más de un minuto en salir
        watch: {
            ignored: ['**/vendor/**', '**/storage/**', '**/graphify-out/**', '**/public/build/**'],
        },
        hmr: {
            protocol: 'ws',
            host: 'localhost',
            clientPort: 5173,
        },
    },
});
