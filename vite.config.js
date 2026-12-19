import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// No proxy needed: the PHP API is served by Laragon on localhost:80 and
// api/cors.php reflects back whichever localhost:PORT Vite happens to be on.
export default defineConfig({
  plugins: [react()],
})
