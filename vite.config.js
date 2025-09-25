// vite.config.js
import { defineConfig } from "vite";
import symfonyPlugin from "vite-plugin-symfony";
import tailwindcss from "tailwindcss";
import postcss from "./postcss.config.js";

export default defineConfig({
    plugins: [symfonyPlugin()],
    css: {
        postcss,
    },
    build: {
        outDir: "public/build",
        emptyOutDir: true,
    },
});
