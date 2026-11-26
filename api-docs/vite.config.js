import { defineConfig } from 'vite'

export default defineConfig({
  base: '/docs/',
  server: {
    proxy: {
      '/api': {
        target: 'http://hello-docker.loc',
        changeOrigin: true,
      },
    },
  },
})
