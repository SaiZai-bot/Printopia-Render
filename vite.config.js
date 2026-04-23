import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  // 1. Tell Vite you are in the 'printopia' folder
  base: '/printopia/', 
  
  plugins: [react()],
  
  // 2. RE-ENABLE the public directory (This was your main error)
  publicDir: 'public', 
  
  define: {
    'process.env.NODE_ENV': JSON.stringify('production'),
    'process.env': {},
    'global': 'window',
  },

  build: {
    // 3. Set a standard build folder
    outDir: 'dist', 
    emptyOutDir: true,
    manifests: true,
  }
})