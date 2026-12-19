import { defineConfig } from 'vite';

// base './' supaya hasil build (folder dist/) bisa ditaruh di folder mana saja di hosting.
export default defineConfig({
  base: './',
  server: { port: 5173 },
});
