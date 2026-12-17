// Merakit src/ menjadi satu file HTML yang bisa dibuka tanpa internet.
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
const sini = p => new URL(p, import.meta.url), baca = p => readFileSync(sini(p), 'utf8');
const kode = ['logo', 'sekolah', 'bank', 'inti', 'k13', 'contoh', 'ekspor', 'kerangka', 'hitung', 'rapor', 'mengajar', 'dasbor', 'kurikulum', 'kelola', 'impor', 'tampilan', 'mulai'].map(f => baca(`src/${f}.js`)).join('\n');
const huruf = readFileSync(sini('node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2')).toString('base64');
const pustaka = ['jspdf/dist/jspdf.umd.min.js', 'jspdf-autotable/dist/jspdf.plugin.autotable.min.js', 'exceljs/dist/exceljs.min.js']
  .map(p => `<script>${baca('node_modules/' + p).replaceAll('</script', '<\\/script')}</script>`).join('\n');
const html = baca('src/index.src.html')
  .replace('/*KODE*/', () => kode)
  .replace('<!--HURUF-->', () => `<style>@font-face{font-family:"Plus Jakarta Sans";font-weight:200 800;src:url(data:font/woff2;base64,${huruf}) format("woff2")}</style>`)
  .replace('<!--PUSTAKA-->', () => pustaka);
mkdirSync(sini('dist'), { recursive: true });
writeFileSync(sini('dist/aplikasi-rapor-sma.html'), html);
console.log(`dist/aplikasi-rapor-sma.html (${Math.round(html.length / 1024)} KB)`);
