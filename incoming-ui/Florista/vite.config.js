import { defineConfig } from "vite";
export default defineConfig({
  base: "./",
  build: {
    cssCodeSplit: false,
    assetsInlineLimit: 100000,
    rollupOptions: { output: { format: "iife", entryFileNames: "app.js" } },
  },
  plugins: [
    {
      name: "local",
      enforce: "post",
      transformIndexHtml(html) {
        return html
          .replace('type="module" crossorigin', "defer")
          .replaceAll(" crossorigin", "");
      },
    },
  ],
});
