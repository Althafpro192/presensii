---
tags: [belajar-otomatis, pemrograman, desain-web, mendalam]
date: 2026-06-14
source: "https://dev.to/gabrielanhaia/module-resolution-in-2026-bundler-node16-and-why-your-imports-break-1efn"
---

# Module Resolution in 2026: bundler, node16, and Why Your Imports Break

## 📌 Ringkasan Eksekutif

Artikel ini menyoroti masalah umum namun kritis dalam pengembangan modern: mengapa kode JavaScript/TypeScript yang berfungsi baik di lingkungan pengembangan atau CI bisa gagal saat di-deploy ke runtime Node.js yang sebenarnya, terutama saat dipublikasikan sebagai paket. Akar masalahnya terletak pada konfigurasi `moduleResolution` di `tsconfig.json`. Bidang ini menentukan bagaimana `import { x } from "./util"` diterjemahkan menjadi jalur file fisik. Kesalahan dalam konfigurasi ini menyebabkan TypeScript mengizinkan impor yang tidak valid bagi runtime Node.js, terutama dengan perbedaan antara CommonJS dan ESM. Bagi developer full-stack, memahami ini sangat penting untuk membangun pustaka yang andal, mengelola dependensi, dan memastikan proses build yang konsisten. Bagi desainer web, meskipun terkesan teknis, resolusi modul yang benar adalah fondasi bagi sistem desain yang stabil, memastikan komponen UI/UX dapat diimpor dan digunakan secara konsisten tanpa kerusakan, yang pada akhirnya menjamin pengalaman pengguna yang lancar dan bebas bug.

## 🧠 Konsep & Arsitektur

### Konsep Utama
Artikel ini secara fundamental membahas `moduleResolution`, sebuah properti krusial dalam file `tsconfig.json` yang sering diabaikan. `moduleResolution` mendefinisikan strategi TypeScript untuk menemukan file yang diacu oleh pernyataan `import` atau `require`. Kegagalan dalam memahami dan mengonfigurasi properti ini dapat menyebabkan inkonsistensi yang signifikan antara fase kompilasi TypeScript dan eksekusi runtime JavaScript, menghasilkan pesan kesalahan `Cannot find module` yang membingungkan.

1.  **`moduleResolution`:** Ini adalah inti dari permasalahan. Ada beberapa mode utama:
    *   **`node` (atau `classic`):** Mode resolusi modul lama yang didasarkan pada strategi CommonJS Node.js. Dalam mode ini, TypeScript akan mencoba mencari file dengan ekstensi `.ts`, `.tsx`, `.d.ts`, `.js`, `.jsx`, `.json` tanpa perlu secara eksplisit menyebutkan ekstensi. Misalnya, `import { x } from "./util"` akan mencari `./util.ts`, `./util.d.ts`, `./util.js`, dst.
    *   **`node16` (atau `nodenext`):** Mode resolusi modul yang diperkenalkan untuk mendukung ECMAScript Modules (ESM) di Node.js. Dalam mode ini, TypeScript mengikuti aturan resolusi Node.js yang lebih ketat, terutama mengenai ekstensi file. Di Node.js ESM, impor harus menyertakan ekstensi file yang lengkap, seperti `import { x } from "./util.js"`. `node16` juga mendukung `package.json` `exports` field, yang memberikan kontrol eksplisit atas bagaimana modul diakses. Mode ini dirancang untuk mencerminkan perilaku runtime Node.js secara akurat.
    *   **`bundler`:** Mode resolusi modul yang relatif baru, dirancang untuk lingkungan yang menggunakan bundler modern seperti Vite, Webpack, Rollup, atau esbuild. Bundler ini sering memiliki heuristik resolusi yang lebih fleksibel dan canggih dibandingkan Node.js native. `bundler` mencoba meniru perilaku bundler dengan lebih baik, seringkali memungkinkan impor tanpa ekstensi atau menggunakan alias, dan dapat mengatasi resolusi CommonJS dan ESM secara lebih mulus dalam satu proyek, bahkan jika target output adalah ESM. Ini sering menjadi pilihan terbaik untuk aplikasi frontend yang di-bundle.

2.  **ESM vs CommonJS:** Ini adalah dualitas fundamental dalam ekosistem JavaScript.
    *   **CommonJS (CJS):** Sistem modul tradisional Node.js, menggunakan `require()` untuk mengimpor dan `module.exports` atau `exports` untuk mengekspor. Synchronous secara default.
    *   **ECMAScript Modules (ESM):** Standar modul JavaScript, menggunakan `import` dan `export`. Asynchronous secara default dan mendukung fitur-fitur modern seperti *tree shaking*. Node.js mendukung ESM, tetapi dengan aturan yang lebih ketat, seperti kebutuhan ekstensi `.js` (atau `.mjs`) dan penanganan `package.json` `type` field (`"type": "module"` untuk ESM, `"type": "commonjs"` untuk CJS).

3.  **`package.json` `exports` field:** Fitur ini di `package.json` memberikan kontrol eksplisit kepada pembuat paket tentang bagaimana modul internal paket tersebut dapat diimpor oleh konsumen. Ini memungkinkan definisi jalur ekspor yang berbeda untuk CJS dan ESM, menyembunyikan detail implementasi internal, dan bahkan memetakan impor ke file yang berbeda tergantung pada lingkungan (misalnya, browser vs Node.js). Contoh:
    ```json
    {
      "name": "my-lib",
      "version": "1.0.0",
      "type": "module", // Mengindikasikan bahwa file `.js` default adalah ESM
      "exports": {
        ".": { // Impor utama `my-lib`
          "import": "./dist/index.mjs", // Untuk ESM
          "require": "./dist/index.cjs"  // Untuk CJS
        },
        "./utils": "./dist/utils.js" // Ekspor subpath
      }
    }
    ```
    Tanpa `exports`, Node.js akan mencari `main` field atau `index.js`. Dengan `exports`, Node.js akan menggunakan aturan resolusi yang lebih spesifik.

4.  **Ekstensi File (`.js`, `.mjs`, `.cjs`):**
    *   `.js`: Dapat berupa CJS atau ESM tergantung pada `type` field di `package.json` terdekat.
    *   `.mjs`: Secara eksplisit menyatakan file sebagai ESM.
    *   `.cjs`: Secara eksplisit menyatakan file sebagai CommonJS.
    Memahami ini penting untuk `node16` `moduleResolution`, di mana perbedaan ini ditegakkan.

### Pola Desain Perangkat Lunak
*   **Module Pattern:** Modul adalah unit kode yang dapat digunakan kembali, mengkapsulasi logika dan data internal, dan mengekspos API publik. Konsep `moduleResolution` memastikan bahwa pola ini berfungsi dengan baik, karena dependensi antar modul harus dapat ditemukan dan dimuat dengan benar.
*   **Dependency Injection (implisit melalui impor):** Ketika Anda mengimpor sebuah modul, Anda secara implisit "menyuntikkan" dependensi tersebut ke dalam kode Anda. Sistem resolusi modul yang kuat memastikan dependensi ini dapat diselesaikan, yang merupakan fondasi untuk arsitektur yang modular dan teruji.

### Arsitektur Sistem & Struktur Visual
*   **Monorepo:** Dalam arsitektur monorepo, di mana banyak paket (library, aplikasi, komponen UI) berada dalam satu repositori, resolusi modul menjadi sangat kompleks. Misalnya, bagaimana satu komponen React di satu paket mengimpor sebuah utilitas dari paket lain? `moduleResolution` dan alias (`paths` di `tsconfig.json`) menjadi krusial untuk menjaga agar impor tetap berfungsi di antara paket-paket internal.
*   **Library Authoring:** Ketika membuat pustaka untuk dipublikasikan ke npm, konfigurasi `moduleResolution` (terutama `node16`) sangat penting. Anda harus memastikan bahwa pustaka Anda dapat dikonsumsi dengan benar oleh proyek lain, baik yang menggunakan CJS maupun ESM. `package.json` `exports` adalah bagian tak terpisahkan dari strategi ini.
*   **Build Pipeline:** Bundler (Webpack, Vite, Rollup) memainkan peran besar dalam bagaimana modul diselesaikan di lingkungan browser. `moduleResolution: "bundler"` di TypeScript berupaya menyelaraskan proses kompilasi TypeScript dengan cara kerja bundler ini. Keselarasan ini penting untuk *tree shaking* (menghilangkan kode yang tidak digunakan) dan optimasi ukuran bundle.

### Analogi Dunia Nyata
Bayangkan sebuah perpustakaan besar tempat buku-buku adalah modul kode Anda.
*   **`moduleResolution`** adalah seperti sistem katalog dan petugas perpustakaan.
    *   **`node` (atau `classic`)** seperti petugas perpustakaan lama yang tahu semua buku berdasarkan judul pendek atau nama penulis, dan menganggap semua buku adalah jenis yang sama. Dia akan mencari di rak buku fiksi, non-fiksi, dan majalah secara berurutan sampai menemukan yang cocok.
    *   **`node16`** adalah petugas perpustakaan baru yang sangat teliti. Dia mengharuskan Anda memberikan judul lengkap buku beserta jenisnya (misalnya, "Harry Potter dan Batu Bertuah.novel" atau "Panduan Memasak Cepat.buku_masak"). Dia juga tahu ada katalog khusus (`package.json` `exports`) yang bilang, "Jika kamu ingin buku tentang 'Teknik Jahit', lihat rak 'Keterampilan Praktis', bukan 'Fiksi'." Jika Anda salah memberikan detail, dia tidak akan bisa menemukannya.
    *   **`bundler`** seperti seorang ahli mesin pencari yang sangat canggih. Anda hanya ketik beberapa kata kunci ("buku masak cepat"), dan dia akan mencarinya di semua jenis format, bahkan di dalam konten buku, dan memberikan hasil terbaik. Dia lebih fleksibel dan "pintar" daripada petugas perpustakaan biasa.
*   **`import { x } from "./util"`** adalah seperti Anda mencoba meminta buku "util". Tanpa ekstensi yang benar, petugas perpustakaan `node16` akan bingung, karena dia memerlukan "util.js" atau "util.ts".

### Kaitkan dengan Stack Lain dan Prinsip Desain
*   **Laravel (PHP):** Meskipun PHP menggunakan Composer untuk dependensi backend (yang memiliki mekanisme resolusi serupa tetapi di tingkat server-side), aplikasi Laravel modern seringkali memiliki frontend yang dibangun dengan React/Vue dan di-bundle dengan Vite atau Webpack. Di sinilah `moduleResolution` untuk JavaScript/TypeScript menjadi relevan. Pengelolaan aset frontend, seperti komponen React atau utilitas JS, harus melewati proses resolusi modul yang benar agar dapat di-bundle dan disajikan ke browser dengan sukses.
*   **React:** React adalah pustaka berbasis komponen yang sangat bergantung pada `import` statements. Komponen React, hooks, dan utilitas semuanya diimpor sebagai modul. Jika `moduleResolution` salah dikonfigurasi, komponen-komponen ini tidak akan dapat ditemukan, menyebabkan aplikasi React gagal di-bundle atau bahkan di-render. Ini sangat penting untuk sistem desain (Design Systems) yang dibangun dengan React, di mana komponen dibagi dan diimpor di berbagai aplikasi.
*   **Node.js:** Ini adalah lingkungan runtime yang menjadi pusat masalah `node16` `moduleResolution`. Memahami bagaimana Node.js menyelesaikan modul (terutama perbedaan ESM/CJS dan `exports` field) adalah kunci untuk membangun aplikasi backend yang stabil atau pustaka yang kompatibel.
*   **Flutter (Dart):** Dart memiliki sistem modulnya sendiri dengan `import` statement dan pengelolaan paket melalui Pub. Meskipun sintaksnya mirip, Dart tidak menghadapi kompleksitas CommonJS/ESM dan berbagai mode resolusi seperti JavaScript/TypeScript. Namun, prinsip dasar untuk memastikan dependensi dapat ditemukan dan dimuat adalah universal.
*   **Golang:** Golang memiliki "Go Modules" untuk manajemen dependensi. Ini juga merupakan sistem yang sangat berbeda, dengan kompilasi statis yang menangani resolusi dependensi pada waktu kompilasi. Go tidak memiliki masalah runtime seperti Node.js ESM/CJS karena sifatnya yang di-compile.
*   **Docker:** Dalam lingkungan Docker, `node_modules` harus dibangun dengan benar *di dalam container* atau di-mount dari host. Jika `moduleResolution` salah di host atau selama build image, proyek mungkin gagal di dalam container, karena lingkungan runtime Node.js di Docker akan sama ketatnya dengan lingkungan Node.js native.
*   **Tailwind CSS:** Tidak secara langsung terkait dengan resolusi modul JavaScript, tetapi jika Anda mengelola konfigurasi Tailwind (misalnya, file `tailwind.config.js`) atau menggunakan plugin Tailwind kustom sebagai modul, maka resolusi modul JS/TS akan berlaku. Lebih jauh lagi, sistem desain (yang seringkali menggunakan token desain sebagai modul JS/TS) yang diimplementasikan dengan Tailwind memerlukan resolusi modul yang baik untuk memastikan token warna, tipografi, dan spasi konsisten di seluruh komponen.
*   **Prinsip Desain (Material Design, Neumorphism):** Prinsip-prinsip ini menekankan konsistensi, prediktabilitas, dan kemudahan penggunaan. Dalam konteks teknis, resolusi modul yang benar adalah fondasi untuk mencapai ini. Jika komponen UI/UX tidak dapat diimpor secara konsisten atau sering rusak karena masalah resolusi, upaya desain untuk konsistensi akan sia-sia. Pengembang tidak dapat membangun antarmuka yang kohesif jika fondasi modulnya rapuh.

## 🎨 Analisis Desain & UI/UX

Meskipun artikel ini sangat teknis dan tidak menyajikan antarmuka visual, penting untuk memahami bagaimana fondasi teknis seperti `moduleResolution` secara fundamental memengaruhi kemampuan desainer untuk membuat dan mengimplementasikan UI/UX yang efektif. Masalah resolusi modul dapat menghambat proses pengembangan sistem desain dan penerapannya di berbagai produk, yang pada gilirannya berdampak langsung pada pengalaman pengguna.

### Tipografi
*   **Keterbacaan Kode:** Artikel ini sendiri menggunakan tipografi standar untuk kode, yaitu font monospaced (seperti Courier New, Monaco, Consolas) dalam blok `<pre>` atau `<code>`. Ini adalah praktik terbaik untuk kode karena setiap karakter memiliki lebar yang sama, memudahkan perbandingan dan identifikasi kesalahan. Dalam konteks catatan ini, kami akan mempertahankan penggunaan ini untuk semua blok kode.
*   **Hirarki Informasi:** Untuk teks penjelasan, font sans-serif yang bersih digunakan (seperti yang umum di `dev.to`). Hirarki judul (`<h2>`, `<h3>`) dengan ukuran yang berbeda membantu memandu pembaca melalui struktur artikel. Ini adalah prinsip desain informasi yang penting.
*   **Implementasi Desain Sistem:** Dalam sistem desain, token tipografi (misalnya, `font-family-body`, `font-size-h1`, `line-height-base`) sering didefinisikan sebagai modul JavaScript/TypeScript. Jika modul-modul ini tidak dapat diimpor dan diselesaikan dengan benar oleh komponen UI, maka konsistensi tipografi di seluruh aplikasi akan terganggu. Resolusi modul yang kokoh memastikan bahwa semua komponen mengakses token tipografi yang sama, sehingga menghasilkan tampilan yang seragam dan profesional.

### Palet Warna
*   **Skema Warna:** Artikel ini tidak menampilkan palet warna, tetapi secara implisit menggunakan skema warna `dev.to` (putih, abu-abu, teks hitam, aksen ungu untuk tautan). Dalam pengembangan UI/UX, palet warna didefinisikan secara ketat (primary, secondary, accent, success, error, warning).
*   **Token Desain Warna:** Sama seperti tipografi, variabel warna (misalnya, `--color-primary-500`, `--color-accent-blue`) diekspor sebagai modul dari pustaka desain. Ini memungkinkan pengembang untuk mengimpor dan menggunakan warna-warna ini secara konsisten di React komponen, utilitas Tailwind, atau bahkan di sisi server untuk rendering email. Jika modul token warna tidak dapat diselesaikan, pengembang akan terpaksa menggunakan nilai hardcode atau warna yang tidak konsisten, merusak estetika dan branding aplikasi.
*   **Implementasi dengan Tailwind CSS:** Tailwind memungkinkan definisi palet warna kustom di `tailwind.config.js`. Jika konfigurasi ini diekspor sebagai modul atau mengimpor token warna dari modul lain, `moduleResolution` yang tepat diperlukan untuk memuat konfigurasi ini dengan benar.
    ```javascript
    // tailwind.config.js
    const colors = require('./src/design-tokens/colors'); // Membutuhkan resolusi modul yang benar

    module.exports = {
      theme: {
        extend: {
          colors: {
            // Menggunakan warna dari modul design-tokens
            primary: colors.primary,
            secondary: colors.secondary,
            accent: colors.accent,
          }
        },
      },
      plugins: [],
    };
    ```

### Tata Letak (Layout)
*   **Grid, Flex, Positioning:** Komponen UI modern dibangun dengan mempertimbangkan tata letak responsif menggunakan CSS Grid atau Flexbox. Pustaka komponen (yang dibagikan sebagai modul) sering kali mencakup komponen tata letak dasar seperti `Container`, `Row`, `Col`, atau `Stack`.
*   **Konsistensi Layout:** Jika komponen-komponen tata letak ini tidak dapat diimpor secara andal karena masalah resolusi modul, pengembang akan kesulitan membangun tata letak yang konsisten di seluruh aplikasi. Setiap halaman atau fitur mungkin berakhir dengan tata letak yang sedikit berbeda, merusak pengalaman pengguna dan menyebabkan beban teknis yang lebih tinggi.
*   **Whitespace:** Penggunaan whitespace yang efektif sangat penting untuk keterbacaan dan estetika. Dalam sistem desain, spasi (padding, margin, gap) juga dapat distandarisasi sebagai token desain yang diimpor dari modul.

### Aksesibilitas
*   **Kontras, Fokus, ARIA-Label:** Aksesibilitas adalah pilar desain yang kritis. Komponen UI yang dibuat dengan aksesibilitas dalam pikiran seringkali memiliki properti ARIA, manajemen fokus keyboard, dan rasio kontras warna yang tepat.
*   **Dampak Resolusi Modul:** Jika pustaka komponen yang aksesibel tidak dapat diimpor karena masalah resolusi modul, pengembang mungkin berakhir menggunakan komponen non-standar atau membangun ulang fitur yang kurang aksesibel. Hal ini secara langsung merugikan pengguna penyandang disabilitas. Misalnya, jika pustaka komponen `DatePicker` yang aksesibel tidak dapat diimpor, pengembang mungkin menggunakan input teks sederhana yang tidak mendukung navigasi keyboard atau pembaca layar.
*   **Uji Otomatis:** Banyak alat uji aksesibilitas (misalnya, Axe-core) diintegrasikan ke dalam build pipeline. Resolusi modul yang rusak dapat mencegah alat-alat ini berjalan dengan benar, atau bahkan mencegah komponen yang diuji dimuat, sehingga masalah aksesibilitas tidak terdeteksi.

### Pengalaman Pengguna (UX)
*   **Keterpercayaan Aplikasi:** UX yang baik sangat bergantung pada aplikasi yang stabil dan dapat diprediksi. Masalah resolusi modul, yang menyebabkan impor gagal atau komponen tidak dimuat, secara langsung merusak stabilitas ini. Aplikasi yang sering mengalami "layar kosong" atau "komponen rusak" karena masalah resolusi modul akan menimbulkan frustrasi dan ketidakpercayaan pengguna.
*   **Konsistensi Visual:** Pengalaman pengguna ditingkatkan ketika antarmuka visual konsisten. Komponen UI yang sama, dengan gaya dan interaksi yang sama, harus muncul di mana pun mereka digunakan. Resolusi modul yang andal memungkinkan hal ini dengan memastikan bahwa semua bagian aplikasi mengimpor dan menggunakan versi komponen yang benar dari pustaka desain.
*   **Pengembangan yang Efisien:** Dari perspektif developer sebagai "pengguna" sistem desain, UX yang buruk terjadi ketika mereka harus menghabiskan waktu berjam-jam men-debug masalah impor atau harus membangun ulang komponen karena tidak dapat menggunakan yang sudah ada. Ini menghambat produktivitas dan memperlambat peluncuran fitur baru.
*   **Contoh Implementasi dengan Tailwind CSS atau CSS biasa:**
    Bayangkan sebuah komponen `Button` yang didefinisikan dalam sebuah pustaka modul:
    ```javascript
    // packages/ui/src/Button.tsx (menggunakan React dan Tailwind)
    import React from 'react';
    // Asumsi kita punya modul token desain yang diimpor
    import { spacing, colors } from '@my-design-system/tokens';

    interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
      variant?: 'primary' | 'secondary';
      size?: 'small' | 'medium' | 'large';
    }

    const Button: React.FC<ButtonProps> = ({
      variant = 'primary',
      size = 'medium',
      children,
      className,
      ...props
    }) => {
      const baseClasses = `font-semibold rounded-md transition duration-200 ease-in-out ${spacing.px2} ${spacing.py1}`; // Menggunakan token spasi
      const variantClasses = {
        primary: `${colors.bgPrimary} ${colors.textWhite} hover:${colors.bgPrimaryDark}`, // Menggunakan token warna
        secondary: `${colors.bgSecondary} ${colors.textBlack} hover:${colors.bgSecondaryDark}`,
      }[variant];

      const sizeClasses = {
        small: `text-sm px-3 py-1`,
        medium: `text-base px-4 py-2`,
        large: `text-lg px-6 py-3`,
      }[size];

      return (
        <button
          className={`${baseClasses} ${variantClasses} ${sizeClasses} ${className || ''}`}
          {...props}
        >
          {children}
        </button>
      );
    };

    export default Button;
    ```
    Dalam aplikasi konsumen, kita akan mengimpornya:
    ```javascript
    // apps/web/src/App.tsx
    import React from 'react';
    import Button from '@my-design-system/ui/Button'; // Impor dari paket UI

    function App() {
      return (
        <div className="p-8">
          <Button variant="primary" size="large">Klik Saya</Button>
          <Button variant="secondary" size="medium" className="ml-4">Pelajari Lebih</Button>
        </div>
      );
    }

    export default App;
    ```
    Jika `moduleResolution` untuk `@my-design-system/ui` atau `@my-design-system/tokens` tidak dikonfigurasi dengan benar di `tsconfig.json` proyek `apps/web` (misalnya, `paths` alias atau `exports` yang salah), impor `Button` atau token desain akan gagal, menyebabkan error kompilasi atau runtime. Ini berarti tombol tidak akan muncul, atau muncul tanpa gaya yang benar, merusak UX dan desain visual.

## 💻 Contoh Kode Praktis

Berikut adalah beberapa blok kode untuk mengilustrasikan konfigurasi `moduleResolution`, `package.json` `exports`, dan perbedaan antara ESM serta CommonJS. Setiap blok akan disertai dengan penjelasan detail.

### Blok Kode 1: Konfigurasi `tsconfig.json` untuk `moduleResolution`

File `tsconfig.json` adalah pusat kontrol untuk kompilator TypeScript. Perhatikan bagaimana `moduleResolution` dan `module` diatur untuk skenario berbeda.

```json
// tsconfig.json
{
  "compilerOptions": {
    "target": "es2020",                // Menentukan versi JavaScript target. "es2020" mendukung fitur modern seperti import/export.
    "lib": ["es2020", "dom"],          // Pustaka yang disertakan saat kompilasi. "dom" untuk proyek browser.
    "module": "esnext",                // Menentukan sistem modul keluaran. "esnext" untuk ESM yang fleksibel.
    "moduleResolution": "bundler",     // Mode resolusi modul. Optimal untuk proyek yang di-bundle dengan Webpack/Vite.
    "jsx": "react-jsx",                // Dukungan JSX untuk React.
    "strict": true,                    // Mengaktifkan semua mode pemeriksaan tipe yang ketat.
    "esModuleInterop": true,           // Memungkinkan interoperabilitas default impor untuk modul CJS.
    "skipLibCheck": true,              // Melewati pemeriksaan tipe pada file deklarasi pustaka.
    "forceConsistentCasingInFileNames": true, // Memaksa konsistensi penggunaan huruf besar/kecil di nama file.
    "allowJs": true,                   // Memungkinkan kompilasi file JavaScript.
    "outDir": "./dist",                // Direktori output untuk file yang dikompilasi.
    "baseUrl": "./",                   // Direktori dasar untuk resolusi modul non-relatif.
    "paths": {
      "@components/*": ["src/components/*"], // Alias impor kustom untuk memudahkan.
      "@utils/*": ["src/utils/*"]
    }
  },
  "include": ["src/**/*.ts", "src/**/*.tsx"], // File yang akan disertakan dalam kompilasi.
  "exclude": ["node_modules", "dist"]          // File yang akan dikecualikan.
}
```

**Penjelasan Baris per Baris:**
*   `"target": "es2020"`: Menginstruksikan TypeScript untuk mengompilasi kode ke standar ECMAScript 2020. Ini penting karena fitur-fitur modul modern akan dipertahankan atau ditranspilasi sesuai kebutuhan.
*   `"module": "esnext"`: Menentukan bahwa TypeScript harus menghasilkan kode dengan sintaks modul ES (import/export). Ini krusial untuk bundler modern.
*   `"moduleResolution": "bundler"`: Ini adalah bagian terpenting. Mode "bundler" memberi tahu TypeScript untuk menggunakan strategi resolusi modul yang mirip dengan bundler JavaScript modern (seperti Webpack, Vite, Rollup). Ini fleksibel dalam menangani ekstensi file dan alias, menjadikannya pilihan ideal untuk aplikasi frontend.
*   `"jsx": "react-jsx"`: Mengaktifkan transform JSX baru yang tidak memerlukan `import React from 'react'`.
*   `"esModuleInterop": true`: Opsi ini sangat penting untuk memastikan CommonJS dan ESM dapat saling berinteraksi dengan baik. Ini menambahkan *boilerplate* kecil untuk mengizinkan impor default dari modul CJS.
*   `"paths": { ... }`: Alias impor kustom. Misalnya, `import Button from '@components/Button'` akan merujuk ke `src/components/Button`. Ini sangat berguna dalam monorepo atau proyek besar untuk menghindari path relatif yang panjang dan rumit, serta bergantung pada `baseUrl`.

**Contoh Output/Implikasi:**
Dengan konfigurasi ini, Anda bisa menulis:
```typescript
// src/App.tsx
import { Button } from '@components/Button'; // Resolusi via `paths` dan `moduleResolution: "bundler"`

// src/components/Button.tsx
export const Button = () => <button>Hello</button>;
```
TypeScript akan berhasil mengompilasi ini, dan bundler akan menemukan `src/components/Button.tsx`.

### Blok Kode 2: Konfigurasi `package.json` dengan `exports` Field

`package.json` `exports` adalah fitur Node.js yang memungkinkan pembuat paket untuk secara eksplisit mendefinisikan titik masuk publik ke paket mereka dan bagaimana modul tersebut diselesaikan.

```json
// package.json (untuk sebuah library/paket yang ingin Anda publikasikan)
{
  "name": "my-shared-library",
  "version": "1.0.0",
  "description": "A collection of shared utilities and components.",
  "type": "module", // Ini penting! Menetapkan bahwa file .js secara default adalah ESM.
  "main": "./dist/cjs/index.js", // Fallback untuk lingkungan CJS lama (opsional jika 'exports' cukup)
  "module": "./dist/esm/index.js", // Untuk bundler ESM (opsional jika 'exports' cukup)
  "types": "./dist/esm/index.d.ts", // File deklarasi tipe utama

  "exports": {
    ".": { // Titik masuk utama untuk `my-shared-library`
      "import": { // Untuk environment yang mendukung ESM (Node.js native ESM, bundler)
        "types": "./dist/esm/index.d.ts",
        "default": "./dist/esm/index.js"
      },
      "require": { // Untuk environment yang mendukung CommonJS (Node.js require)
        "types": "./dist/cjs/index.d.ts",
        "default": "./dist/cjs/index.js"
      }
    },
    "./utils": { // Subpath export untuk `my-shared-library/utils`
      "import": {
        "types": "./dist/esm/utils.d.ts",
        "default": "./dist/esm/utils.js"
      },
      "require": {
        "types": "./dist/cjs/utils.d.ts",
        "default": "./dist/cjs/utils.js"
      }
    },
    "./package.json": "./package.json" // Mengizinkan impor package.json (praktik umum)
  },

  "scripts": {
    "build": "tsc -p tsconfig.esm.json && tsc -p tsconfig.cjs.json", // Contoh script build untuk dual-package
    "prepublishOnly": "npm run build"
  },
  "devDependencies": {
    "typescript": "^5.0.0"
  }
}
```

**Penjelasan Baris per Baris:**
*   `"type": "module"`: Ini sangat penting di Node.js. Ketika diatur ke `"module"`, semua file `.js` di dalam paket (kecuali yang diakhiri dengan `.cjs`) akan diperlakukan sebagai ESM. Jika ini `"commonjs"` (atau tidak ada), maka `.js` akan diperlakukan sebagai CJS.
*   `"main"` dan `"module"`: Ini adalah bidang lama yang masih didukung oleh beberapa alat. `"main"` untuk CommonJS, `"module"` untuk ESM yang dikonsumsi oleh bundler. `exports` field menggantikan dan memperluas fungsionalitas ini.
*   `"exports": { ... }`: Inilah inti dari dual-package.
    *   `".": { ... }`: Mendefinisikan titik masuk utama saat paket diimpor sebagai `import 'my-shared-library'`.
        *   `"import": { ... }`: Aturan resolusi ketika diimpor menggunakan `import` statement (ESM). Ini menunjuk ke versi ESM dari paket.
            *   `"types": "./dist/esm/index.d.ts"`: Memberikan file deklarasi tipe untuk ESM.
            *   `"default": "./dist/esm/index.js"`: Memberikan implementasi JavaScript untuk ESM.
        *   `"require": { ... }`: Aturan resolusi ketika diimpor menggunakan `require()` (CommonJS). Ini menunjuk ke versi CJS.
            *   `"types": "./dist/cjs/index.d.ts"`: Memberikan file deklarasi tipe untuk CJS.
            *   `"default": "./dist/cjs/index.js"`: Memberikan implementasi JavaScript untuk CJS.
    *   `"./utils": { ... }`: Mendefinisikan *subpath export*. Ini memungkinkan `import { someUtil } from 'my-shared-library/utils'` yang akan merujuk ke `./dist/esm/utils.js` atau `./dist/cjs/utils.js` tergantung pada konteks impor.
*   `"scripts": { "build": "..." }`: Menunjukkan bahwa pustaka ini kemungkinan besar akan membutuhkan dua proses build terpisah (satu untuk ESM, satu untuk CJS) untuk mendukung `exports` dengan benar.

**Contoh Input/Output:**
Konsumen yang menggunakan ESM (misalnya, aplikasi React yang di-bundle dengan Vite):
```typescript
import { myFunction } from 'my-shared-library'; // Akan merujuk ke dist/esm/index.js
import { someUtil } from 'my-shared-library/utils'; // Akan merujuk ke dist/esm/utils.js
```
Konsumen yang menggunakan CommonJS (misalnya, skrip Node.js lama):
```javascript
const { myFunction } = require('my-shared-library'); // Akan merujuk ke dist/cjs/index.js
const { someUtil } = require('my-shared-library/utils'); // Akan merujuk ke dist/cjs/utils.js
```
`moduleResolution: "node16"` di `tsconfig.json` konsumen akan sangat menghormati `exports` field ini.

### Blok Kode 3: Modul ESM dan CommonJS serta Impornya

Ini menunjukkan bagaimana modul didefinisikan dalam format ESM dan CJS, serta bagaimana mereka diimpor.

```javascript
// ====== src/esm-module.js (ESM - ECMAScript Module) ======
// Untuk memastikan ini diperlakukan sebagai ESM di Node.js,
// file package.json di direktori ini atau direktori induk harus memiliki "type": "module",
// ATAU file ini harus memiliki ekstensi .mjs.
export const greetESM = (name) => `Hello from ESM, ${name}!`;

export class ESMAreaCalculator {
  calculateRectangle(width, height) {
    return width * height;
  }
}

// ====== src/cjs-module.js (CommonJS Module) ======
// Untuk memastikan ini diperlakukan sebagai CJS di Node.js,
// file package.json di direktori ini atau direktori induk harus memiliki "type": "commonjs",
// ATAU file ini harus memiliki ekstensi .cjs.
const greetCJS = (name) => `Hi from CJS, ${name}!`;

class CJSAreaCalculator {
  calculateCircle(radius) {
    return Math.PI * radius * radius;
  }
}

module.exports = {
  greetCJS,
  CJSAreaCalculator
};

// ====== src/main.js (Mengimpor kedua jenis modul) ======
// Contoh impor dalam file ESM (misalnya, jika package.json memiliki "type": "module")
import { greetESM, ESMAreaCalculator } from './esm-module.js'; // Diperlukan ekstensi .js untuk native ESM Node.js
import { greetCJS, CJSAreaCalculator } from './cjs-module.js'; // Diperlukan ekstensi .js untuk native ESM Node.js, Node.js akan mengidentifikasinya sebagai CJS

console.log(greetESM('Alice')); // Output: Hello from ESM, Alice!
const esmCalc = new ESMAreaCalculator();
console.log('ESM Rectangle Area:', esmCalc.calculateRectangle(10, 5)); // Output: ESM Rectangle Area: 50

console.log(greetCJS('Bob')); // Output: Hi from CJS, Bob!
const cjsCalc = new CJSAreaCalculator();
console.log('CJS Circle Area:', cjsCalc.calculateCircle(7)); // Output: CJS Circle Area: 153.93804002589985

// Contoh impor dalam file CJS (misalnya, jika package.json memiliki "type": "commonjs")
// const { greetESM, ESMAreaCalculator } = require('./esm-module.js'); // Ini akan gagal jika esm-module.js adalah ESM murni dan tidak ada interoperabilitas.
// const { greetCJS, CJSAreaCalculator } = require('./cjs-module.js'); // Ini akan berhasil.
// Node.js dengan "esModuleInterop": true (dari Babel/TypeScript) sering memungkinkan require() ESM.
```

**Penjelasan Baris per Baris:**
*   **`esm-module.js`**:
    *   `export const greetESM = ...`: Menggunakan sintaks `export` standar untuk mendefinisikan ekspor bernama.
    *   `export class ESMAreaCalculator { ... }`: Mengekspor sebuah kelas.
    *   Agar Node.js memperlakukan ini sebagai ESM, direktori harus memiliki `package.json` dengan `"type": "module"`, atau file itu sendiri harus dinamai `esm-module.mjs`.
*   **`cjs-module.js`**:
    *   `const greetCJS = ...`: Mendefinisikan fungsi.
    *   `class CJSAreaCalculator { ... }`: Mendefinisikan kelas.
    *   `module.exports = { ... }`: Menggunakan sintaks CommonJS untuk mengekspor objek yang berisi `greetCJS` dan `CJSAreaCalculator`.
    *   Agar Node.js memperlakukan ini sebagai CJS, direktori harus memiliki `package.json` dengan `"type": "commonjs"` (atau tidak ada `type` field sama sekali), atau file itu sendiri harus dinamai `cjs-module.cjs`.
*   **`main.js`**:
    *   `import { greetESM, ESMAreaCalculator } from './esm-module.js';`: Ini adalah `import` statement ESM.
        *   **Kritis:** Perhatikan ekstensi `.js`. Dalam Node.js native ESM, Anda *harus* menyertakan ekstensi file yang lengkap untuk impor relatif, kecuali jika di-bundle. Ini adalah penyebab umum "Why Your Imports Break".
    *   `import { greetCJS, CJSAreaCalculator } from './cjs-module.js';`: Mengimpor modul CommonJS dari dalam modul ESM. Node.js memiliki mekanisme untuk mengatasi ini (disebut CJS/ESM interop). Hasil impor CJS akan menjadi objek modul default (seperti `{ default: { greetCJS, CJSAreaCalculator } }`) jika `"esModuleInterop": true` tidak diatur, atau langsung objek jika diatur.

**Contoh Output:**
Output akan menunjukkan pesan dan hasil perhitungan yang benar dari kedua jenis modul, mengonfirmasi bahwa kedua modul berhasil diimpor dan dijalankan.
```
Hello from ESM, Alice!
ESM Rectangle Area: 50
Hi from CJS, Bob!
CJS Circle Area: 153.93804002589985
```

### Blok Kode 4: Contoh Impor yang Rusak dan Perbaikannya

Ini adalah inti dari masalah yang dijelaskan dalam artikel: impor yang berfungsi di TypeScript tetapi gagal di runtime Node.js native ESM.

```typescript
// ====== packages/my-lib/src/util.ts ======
export function someUtilFunction() {
  return "Data from util";
}

// ====== packages/my-lib/src/index.ts ======
import { someUtilFunction } from './util'; // <-- Ini adalah impor yang "bermasalah"

export function mainFunction() {
  return `Main function called: ${someUtilFunction()}`;
}

// ====== packages/my-lib/tsconfig.json ======
{
  "compilerOptions": {
    "module": "esnext", // Output sebagai ESM
    "moduleResolution": "node", // Default atau "classic" - Fleksibel dalam resolusi
    "outDir": "./dist"
    // ... opsi lain
  }
}

// --- Setelah kompilasi (tsc) ---
// ====== packages/my-lib/dist/util.js (Output setelah kompilasi) ======
export function someUtilFunction() {
  return "Data from util";
}

// ====== packages/my-lib/dist/index.js (Output setelah kompilasi) ======
import { someUtilFunction } from './util'; // <-- Hasil kompilasi, masih tanpa .js
export function mainFunction() {
  return `Main function called: ${someUtilFunction()}`;
}

// --- KETIKA DIJALANKAN di Node.js native ESM (misalnya, dengan "type": "module" di package.json) ---
// Output Error di Runtime:
// Error [ERR_MODULE_NOT_FOUND]: Cannot find module
// '/app/node_modules/my-lib/dist/util' imported from
// /app/node_modules/my-lib/dist/index.js
// Did you mean to import "./util.js"?
```

**Penjelasan Masalah dan Perbaikan:**
*   **Masalah:** Dalam `packages/my-lib/src/index.ts`, impor `import { someUtilFunction } from './util';` valid di TypeScript dengan `moduleResolution: "node"` karena TypeScript secara otomatis mencari ekstensi seperti `.ts` atau `.js`. Setelah dikompilasi ke JavaScript, impor ini menjadi `import { someUtilFunction } from './util';` di `dist/index.js`. Namun, ketika Node.js mencoba memuat `dist/index.js` sebagai *ESM native*, ia menuntut ekstensi file yang eksplisit untuk impor relatif. Node.js tidak akan secara otomatis mencoba menambahkan `.js`. Inilah sebabnya mengapa Anda melihat saran "`Did you mean to import "./util.js"?`".
*   **Perbaikan (Strategi 1: Ubah `tsconfig.json` ke `node16`):**
    ```json
    // packages/my-lib/tsconfig.json (Perbaikan)
    {
      "compilerOptions": {
        "module": "esnext",
        "target": "es2022", // Atau lebih tinggi
        "moduleResolution": "node16", // <-- Perubahan di sini!
        "outDir": "./dist"
        // ... opsi lain
      }
    }
    ```
    Dengan `moduleResolution: "node16"`, TypeScript akan menegakkan aturan Node.js ESM. Ini berarti Anda harus mengubah kode sumber Anda untuk menyertakan ekstensi `.js` (atau `.mjs`):
    ```typescript
    // packages/my-lib/src/index.ts (Dengan moduleResolution: "node16")
    import { someUtilFunction } from './util.js'; // <-- Perbaikan di sini!

    export function mainFunction() {
      return `Main function called: ${someUtilFunction()}`;
    }
    ```
    TypeScript sekarang akan memvalidasi impor ini dan mengompilasinya menjadi `import { someUtilFunction } from './util.js';` di `dist/index.js`, yang akan berfungsi di Node.js native ESM.

*   **Perbaikan (Strategi 2: Gunakan `moduleResolution: "bundler"` untuk Aplikasi Frontend):**
    Jika `my-lib` adalah pustaka internal yang selalu digunakan dalam proyek yang di-bundle (misalnya, aplikasi React/Next.js dengan Webpack/Vite), maka `moduleResolution: "bundler"` di `tsconfig.json` aplikasi konsumen akan sering "menyelamatkan" impor tanpa ekstensi, karena bundler memiliki logika resolusi yang lebih canggih. Namun, jika `my-lib` akan dipublikasikan dan digunakan di berbagai lingkungan, `node16` dengan ekstensi eksplisit adalah pilihan yang lebih aman dan kompatibel.

*   **Perbaikan (Strategi 3: Konfigurasi `package.json` `exports`):**
    Jika `my-lib` adalah paket yang dipublikasikan, menggunakan `exports` field akan memberikan kontrol paling granular dan kompatibilitas.
    ```json
    // packages/my-lib/package.json
    {
      "name": "my-lib",
      "type": "module",
      "main": "./dist/index.js", // Untuk fallback CJS atau bundler
      "exports": {
        ".": "./dist/index.js",
        "./util": "./dist/util.js" // Secara eksplisit mengekspor utilitas
      }
    }
    ```
    Dengan `exports` ini, konsumen bisa mengimpor `import { someUtilFunction } from 'my-lib/util';` (tanpa `.js` di akhir karena `exports` yang menanganinya) atau `import { mainFunction } from 'my-lib';`. Node.js akan meresolusi ini dengan benar berdasarkan `exports` map.

**Implikasi:**
Memahami perbedaan ini sangat penting untuk menulis kode TypeScript/JavaScript yang dapat diandalkan, terutama saat mengembangkan pustaka atau mengelola lingkungan build yang kompleks. Pilihan `moduleResolution` harus selaras dengan lingkungan runtime target dan alat bundling yang digunakan.

## 🧪 Studi Kasus / Proyek Mini

### Membangun Sistem Desain Komponen UI/UX yang Responsif dan Aksesibel dengan React, TypeScript, dan Tailwind CSS, Menggunakan Strategi Resolusi Modul yang Kuat

**Tujuan:**
Membangun sebuah *design system* dasar dalam arsitektur monorepo, terdiri dari beberapa komponen UI (Button, Input, Card) dan token desain (warna, tipografi, spasi). Proyek ini akan menggunakan React, TypeScript, dan Tailwind CSS, serta berfokus pada konfigurasi `moduleResolution` yang benar untuk memastikan komponen dapat dibagikan dan digunakan secara konsisten di seluruh aplikasi konsumen, sambil tetap memperhatikan aspek desain responsif dan aksesibilitas.

**Struktur Monorepo:**
Kita akan menggunakan `yarn workspaces` (atau npm workspaces) untuk monorepo sederhana.

```
my-design-system/
├── package.json
├── packages/
│   ├── tokens/                  # Paket untuk token desain (warna, tipografi, spasi)
│   │   ├── package.json
│   │   ├── tsconfig.json
│   │   └── src/
│   │       ├── colors.ts
│   │       ├── typography.ts
│   │       └── index.ts        # Re-export semua token
│   ├── ui/                      # Paket untuk komponen UI React
│   │   ├── package.json
│   │   ├── tsconfig.json
│   │   ├── postcss.config.js    # Untuk Tailwind
│   │   ├── tailwind.config.js
│   │   └── src/
│   │       ├── components/
│   │       │   ├── Button.tsx
│   │       │   ├── Input.tsx
│   │       │   └── Card.tsx
│   │       └── index.ts         # Re-export semua komponen
│   └── webapp/                  # Aplikasi konsumen (misalnya, Next.js atau Vite React app)
│       ├── package.json
│       ├── tsconfig.json
│       ├── tailwind.config.js   # Konfigurasi Tailwind aplikasi
│       └── src/
│           ├── App.tsx
│           └── main.tsx
└── tsconfig.base.json           # Konfigurasi TypeScript dasar yang dibagikan
```

**Aspek Teknis (Resolusi Modul):**

1.  **`packages/tokens`:**
    *   Berisi definisi token desain dasar. Ini akan diekspor sebagai modul TypeScript.
    *   `package.json`:
        ```json
        // packages/tokens/package.json
        {
          "name": "@my-design-system/tokens",
          "version": "1.0.0",
          "type": "module", // Penting untuk ESM
          "main": "./dist/index.js",
          "types": "./dist/index.d.ts",
          "exports": {
            ".": {
              "import": { "types": "./dist/index.d.ts", "default": "./dist/index.js" },
              "require": { "types": "./dist/index.d.ts", "default": "./dist/index.cjs" }
            },
            "./colors": { /* similar structure */ },
            "./typography": { /* similar structure */ }
          },
          "scripts": { "build": "tsc" } // Sederhanakan untuk demo, di prod bisa dual-build ESM/CJS
        }
        ```
    *   `tsconfig.json`: Akan menggunakan `moduleResolution: "node16"` atau `bundler` tergantung target. Karena ini library, `node16` lebih aman untuk kompatibilitas luas, tetapi `bundler` akan bekerja jika hanya digunakan oleh bundler. Untuk kesederhanaan, kita asumsikan output ESM.
        ```json
        // packages/tokens/tsconfig.json
        {
          "extends": "../../tsconfig.base.json",
          "compilerOptions": {
            "outDir": "./dist",
            "module": "esnext", // Output ESM
            "moduleResolution": "node16", // Penting untuk library, memastikan ekstensi .js eksplisit
            "declaration": true // Hasilkan file .d.ts
          },
          "include": ["src/**/*.ts"]
        }
        ```
    *   `src/colors.ts`:
        ```typescript
        // packages/tokens/src/colors.ts
        export const colors = {
          primary: '#6366f1', // Indigo 500
          primaryDark: '#4f46e5', // Indigo 600
          secondary: '#e5e7eb', // Gray 200
          secondaryDark: '#d1d5db', // Gray 300
          textWhite: '#ffffff',
          textBlack: '#1f2937' // Gray 800
        };
        ```
    *   `src/index.ts`:
        ```typescript
        // packages/tokens/src/index.ts
        export * from './colors.js'; // Perhatikan '.js' karena moduleResolution: node16
        export * from './typography.js';
        ```
        (Asumsi `typography.ts` juga ada dan mengekspor `typography` object)

2.  **`packages/ui`:**
    *   Akan mengimpor token dari `@my-design-system/tokens` dan komponen React dari `src/components`.
    *   `package.json`:
        ```json
        // packages/ui/package.json
        {
          "name": "@my-design-system/ui",
          "version": "1.0.0",
          "type": "module",
          "main": "./dist/index.js",
          "types": "./dist/index.d.ts",
          "exports": {
            ".": { /* dual-package exports for index */ },
            "./Button": { /* dual-package exports for Button */ }
          },
          "scripts": { "build": "tsc" },
          "dependencies": {
            "react": "^18.0.0",
            "react-dom": "^18.0.0",
            "@my-design-system/tokens": "workspace:^" // Dependensi ke paket internal
          },
          "devDependencies": { "tailwindcss": "^3.0.0", "postcss": "^8.0.0", "autoprefixer": "^10.0.0" }
        }
        ```
    *   `tsconfig.json`: Mirip dengan `tokens`, dengan tambahan `jsx`.
        ```json
        // packages/ui/tsconfig.json
        {
          "extends": "../../tsconfig.base.json",
          "compilerOptions": {
            "outDir": "./dist",
            "module": "esnext",
            "moduleResolution": "node16", // Mengikuti Node.js native ESM rules
            "declaration": true,
            "jsx": "react-jsx"
          },
          "include": ["src/**/*.ts", "src/**/*.tsx"]
        }
        ```
    *   `src/components/Button.tsx`: Akan mengimpor `colors` dari `@my-design-system/tokens`.
        ```typescript
        // packages/ui/src/components/Button.tsx
        import React from 'react';
        // Impor token desain. moduleResolution:node16 akan merujuk ke exports field di package.json @my-design-system/tokens
        import { colors } from '@my-design-system/tokens';

        interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
          variant?: 'primary' | 'secondary';
          size?: 'small' | 'medium';
        }

        export const Button: React.FC<ButtonProps> = ({ variant = 'primary', size = 'medium', children, ...props }) => {
          const baseClasses = 'font-semibold rounded-md transition duration-200 ease-in-out';
          const variantClasses = variant === 'primary' ?
            `${colors.primary} text-white hover:${colors.primaryDark}` :
            `${colors.secondary} ${colors.textBlack} hover:${colors.secondaryDark}`;
          const sizeClasses = size === 'small' ? 'px-3 py-1 text-sm' : 'px-4 py-2 text-base';

          return (
            <button className={`${baseClasses} ${variantClasses} ${sizeClasses}`} {...props}>
              {children}
            </button>
          );
        };
        ```
        Perhatikan bahwa di sini, kita mengimpor `@my-design-system/tokens` tanpa ekstensi. Ini akan berhasil karena `moduleResolution: "node16"` di `packages/ui` akan membaca `package.json` dari `@my-design-system/tokens` dan menggunakan `exports` field untuk menemukan jalur yang benar (misalnya, `dist/index.js`).

3.  **`packages/webapp`:**
    *   Aplikasi frontend yang akan mengonsumsi komponen dari `@my-design-system/ui`.
    *   `package.json`:
        ```json
        // packages/webapp/package.json
        {
          "name": "webapp",
          "version": "1.0.0",
          "type": "module",
          "scripts": { "dev": "vite", "build": "vite build" },
          "dependencies": {
            "react": "^18.0.0",
            "react-dom": "^18.0.0",
            "@my-design-system/ui": "workspace:^" // Dependensi ke paket internal
          },
          "devDependencies": { "@vitejs/plugin-react": "^4.0.0", "vite": "^4.0.0", "typescript": "^5.0.0" }
        }
        ```
    *   `tsconfig.json`: Ini adalah aplikasi yang di-bundle, jadi `moduleResolution: "bundler"` adalah pilihan terbaik untuk fleksibilitas.
        ```json
        // packages/webapp/tsconfig.json
        {
          "extends": "../../tsconfig.base.json",
          "compilerOptions": {
            "outDir": "./dist",
            "module": "esnext",
            "moduleResolution": "bundler", // Optimal untuk aplikasi yang di-bundle dengan Vite/Webpack
            "jsx": "react-jsx",
            "paths": { // Alias tambahan khusus untuk aplikasi ini jika diperlukan
              "@app/*": ["src/*"]
            }
          },
          "include": ["src/**/*.ts", "src/**/*.tsx"]
        }
        ```
    *   `src/App.tsx`:
        ```typescript
        // packages/webapp/src/App.tsx
        import React from 'react';
        // Impor Button dari pustaka UI. moduleResolution:bundler di webapp's tsconfig
        // dan exports di @my-design-system/ui's package.json memastikan ini berhasil.
        import { Button, Card } from '@my-design-system/ui';

        function App() {
          return (
            <div className="p-8 flex flex-col gap-4 items-start">
              <h1 className="text-3xl font-bold text-gray-800">Welcome to My App</h1>
              <Button variant="primary" size="large">Primary Action</Button>
              <Button variant="secondary" size="small">Secondary Action</Button>

              <Card title="A Responsive Card" description="This is a description for the card, showcasing modular design and responsiveness.">
                <p className="text-gray-600">Additional content inside the card.</p>
              </Card>
            </div>
          );
        }

        export default App;
        ```

**Aspek Desain & UI/UX:**

1.  **Konsistensi Visual & Brand:** Dengan mendefinisikan token desain (`@my-design-system/tokens`) sebagai modul terpisah, kita memastikan bahwa warna, tipografi, dan spasi yang digunakan di seluruh komponen (`@my-design-system/ui`) dan akhirnya di aplikasi (`webapp`) adalah konsisten. Resolusi modul yang benar berarti semua bagian aplikasi akan menarik nilai-nilai ini dari sumber tunggal yang otoritatif. Jika token tidak dapat diimpor, pengembang mungkin menggunakan warna hardcode, merusak konsistensi brand.
2.  **Responsif:** Komponen `Button`, `Input`, dan `Card` di `packages/ui` akan dirancang dengan utilitas responsif Tailwind CSS (misalnya, `sm:p-4 md:p-6`). `moduleResolution` memastikan bahwa komponen-komponen ini, dengan semua kelas Tailwind-nya, dibundel dan disajikan dengan benar ke browser, sehingga desain responsif berfungsi sebagaimana mestinya di semua ukuran layar.
3.  **Aksesibilitas:**
    *   Setiap komponen UI (misalnya, `Button` dan `Input`) akan diimplementasikan dengan pertimbangan aksesibilitas (misalnya, elemen semantik HTML, label yang benar untuk input, manajemen fokus).
    *   Misalnya, `Input` akan menggunakan `<label htmlFor="inputId">` dan memastikan kontras warna yang cukup.
    *   Resolusi modul yang andal memastikan bahwa komponen aksesibel ini selalu dimuat, mencegah regresi aksesibilitas karena kesalahan build. Jika komponen `Input` yang aksesibel gagal dimuat, pengembang mungkin secara tidak sengaja menggunakan `<input>` dasar tanpa fitur aksesibilitas yang relevan.
4.  **Tata Letak Modular:** Komponen seperti `Card` dapat memiliki struktur internal yang kompleks namun teratur. Dengan mengimpornya sebagai modul, kita menjamin bahwa struktur tata letak ini diterapkan secara konsisten. Penggunaan Tailwind di dalamnya juga akan dijamin berfungsi, mendukung fleksibilitas tata letak yang diinginkan.
5.  **Pengalaman Pengguna (UX):**
    *   **Developer UX:** Arsitektur monorepo dengan resolusi modul yang jelas meningkatkan pengalaman developer. Pengembang dapat dengan mudah mengimpor komponen dari paket UI tanpa khawatir tentang jalur relatif yang rumit atau kegagalan runtime. Ini memungkinkan siklus pengembangan yang lebih cepat dan mengurangi frustrasi.
    *   **End-User UX:** Pada akhirnya, semua ini bermuara pada pengalaman pengguna akhir. Aplikasi yang stabil, visual yang konsisten, responsif, dan aksesibel secara intrinsik memberikan UX yang lebih baik. Fondasi teknis yang kuat yang didukung oleh resolusi modul yang tepat adalah kunci untuk mencapai ini.

**Kesimpulan Studi Kasus:**
Studi kasus ini menunjukkan bagaimana `moduleResolution` bukan hanya detail teknis semata, tetapi merupakan komponen penting yang memungkinkan pengembangan sistem desain yang kohesif. Dengan mengkonfigurasi `tsconfig.json` dan `package.json` secara strategis (terutama properti `moduleResolution` dan `exports`), kita dapat membangun arsitektur di mana token desain dan komponen UI dapat dibagikan dan digunakan secara efisien di berbagai proyek, sambil menjaga integritas desain, responsivitas, dan aksesibilitas. Ini adalah sinergi penting antara praktik teknis terbaik dan hasil desain yang unggul.

## ⚠️ Aturan & Best Practices

1.  **Pahami Perbedaan ESM dan CJS Secara Mendalam:** Kenali kapan dan bagaimana Node.js, bundler, dan browser menangani kedua sistem modul ini. Ini adalah fondasi untuk mengatasi masalah resolusi modul.
    *   **Mengapa Penting:** Kegagalan membedakan keduanya adalah penyebab utama error `ERR_MODULE_NOT_FOUND`, terutama di Node.js native ESM.
2.  **Selalu Eksplisit dengan Ekstensi File (`.js`, `.mjs`, `.cjs`) untuk Impor Relatif di Node.js Native ESM:** Ketika menargetkan runtime Node.js native ESM (`"type": "module"` di `package.json` atau file `.mjs`), sertakan ekstensi file lengkap dalam impor relatif (misalnya, `import { x } from './util.js'`).
    *   **Mengapa Penting:** Node.js tidak melakukan "ekstensi percobaan" seperti bundler atau TypeScript mode lama. Ini adalah persyaratan ketat ESM.
3.  **Manfaatkan `package.json` `exports` untuk Kontrol Resolusi Publik pada Library:** Gunakan `exports` field di `package.json` Anda untuk menentukan titik masuk publik paket Anda dan menyediakan jalur yang berbeda untuk konsumen CommonJS dan ESM.
    *   **Mengapa Penting:** Ini adalah cara standar dan paling robust untuk membangun pustaka JavaScript modern yang kompatibel dengan berbagai lingkungan, memberikan pembuat library kontrol penuh atas API internal mereka.
4.  **Pilih `moduleResolution` yang Sesuai di `tsconfig.json`:**
    *   Gunakan `moduleResolution: "bundler"` untuk aplikasi frontend yang di-bundle (React, Vue, dll.) dengan Vite, Webpack, Rollup, dsb.
    *   Gunakan `moduleResolution: "node16"` (atau `"nodenext"`) untuk library yang akan dipublikasikan ke npm atau aplikasi Node.js backend yang berjalan sebagai ESM native.
    *   **Mengapa Penting:** Mengoptimalkan cara TypeScript menyelesaikan modul agar sesuai dengan lingkungan runtime atau alat build Anda akan mencegah inkonsistensi antara kompilasi dan eksekusi.
5.  **Uji Library yang Dipublikasikan Secara Menyeluruh di Lingkungan Node.js Native ESM:** Pastikan library Anda berfungsi tidak hanya di lingkungan bundler tetapi juga saat diimpor langsung oleh Node.js (misalnya, dalam skrip backend atau test runner).
    *   **Mengapa Penting:** Banyak masalah resolusi modul muncul saat library dipindahkan dari lingkungan pengembangan yang fleksibel ke lingkungan produksi Node.js yang ketat.
6.  **Pikirkan tentang Monorepo dan Alias Impor (`paths` di `tsconfig.json`):** Untuk proyek monorepo, gunakan `paths` di `tsconfig.json` untuk membuat alias yang konsisten untuk impor antar paket. Pastikan bundler Anda juga dikonfigurasi untuk memahami alias ini.
    *   **Mengapa Penting:** `paths` menyederhanakan impor yang kompleks di monorepo dan meningkatkan keterbacaan kode, tetapi harus selaras dengan strategi `moduleResolution` Anda.
7.  **Pisahkan `type` dan `implementation` dalam `exports` (Conditional Exports):** Gunakan *conditional exports* di `package.json` `exports` field untuk menyediakan file deklarasi tipe (`.d.ts`) terpisah untuk CJS dan ESM jika ada perbedaan dalam API yang diekspos, dan untuk mengarahkan ke implementasi yang sesuai.
    *   **Mengapa Penting:** Memastikan TypeScript memiliki informasi tipe yang akurat untuk setiap versi modul, terlepas dari bagaimana ia diimpor.
8.  **Dokumentasikan Strategi Resolusi Modul Proyek Anda:** Cantumkan pilihan `moduleResolution`, alasan di baliknya, dan potensi jebakan dalam dokumentasi proyek Anda.
    *   **Mengapa Penting:** Membantu anggota tim baru dan mempertahankan proyek dalam jangka panjang, mencegah pengulangan kesalahan yang sama.
9.  **Gunakan `tsconfig.json` yang Konsisten di Seluruh Proyek:** Dalam monorepo, gunakan `extends` untuk berbagi konfigurasi dasar `tsconfig.json` untuk memastikan konsistensi dan mengurangi duplikasi.
    *   **Mengapa Penting:** Konsistensi mengurangi kesalahan konfigurasi dan membuat proyek lebih mudah dikelola.
10. **Prioritaskan Aksesibilitas dalam Desain Komponen yang Dibagikan:** Pastikan setiap komponen UI dalam sistem desain Anda dirancang dan diimplementasikan dengan mempertimbangkan standar aksesibilitas (WCAG).
    *   **Mengapa Penting:** Komponen adalah blok bangunan UX. Komponen yang tidak aksesibel akan menciptakan aplikasi yang tidak dapat digunakan oleh semua orang, merusak inklusivitas dan dapat menyebabkan masalah hukum. Resolusi modul yang benar memastikan komponen aksesibel ini selalu dimuat.
11. **Terapkan Konsistensi Tipografi dan Warna melalui Token Desain yang Diimpor:** Definisikan semua parameter gaya (warna, font, spasi) sebagai token desain dalam modul terpisah, dan impor secara konsisten di seluruh komponen Anda.
    *   **Mengapa Penting:** Memastikan identitas visual yang seragam di seluruh aplikasi, mempercepat perubahan desain global, dan mengurangi "desain bayangan." Resolusi modul yang benar adalah fondasi untuk sistem ini.
12. **Pastikan Tata Letak Responsif Didukung oleh Komponen Modular:** Rancang komponen UI Anda agar responsif secara inheren, menggunakan utilitas seperti Tailwind CSS atau CSS-in-JS.
    *   **Mengapa Penting:** Aplikasi modern harus berfungsi di berbagai perangkat. Komponen yang tidak responsif menciptakan UX yang buruk. Modul yang benar memastikan komponen ini dapat dimuat dan beradaptasi.
13. **Validasi Linting dan Format Kode untuk Menjaga Kualitas Modul:** Gunakan ESLint dan Prettier untuk memastikan kode Anda konsisten, bersih, dan sesuai dengan standar tim.
    *   **Mengapa Penting:** Kode yang bersih lebih mudah dibaca, dirawat, dan di-debug. Ini mengurangi kemungkinan kesalahan yang dapat memengaruhi resolusi modul atau fungsionalitas komponen.
14. **Gunakan Semantic Versioning untuk Paket:** Terapkan Semantic Versioning (SemVer) untuk library Anda yang dipublikasikan.
    *   **Mengapa Penting:** Mengkomunikasikan perubahan API dengan jelas kepada konsumen, memungkinkan mereka untuk memperbarui atau mengunci versi dependensi dengan aman, menghindari kerusakan tak terduga yang dapat memengaruhi resolusi modul.
15. **Perhatikan *Tree Shaking* untuk Optimasi Ukuran Bundle:** Dengan menggunakan ESM yang benar dan `package.json` `sideEffects: false`, bundler modern dapat menghilangkan kode yang tidak digunakan.
    *   **Mengapa Penting:** Mengurangi ukuran bundle aplikasi secara signifikan, yang mengarah pada waktu muat yang lebih cepat dan UX yang lebih baik. Resolusi modul yang tepat adalah prasyarat untuk *tree shaking* yang efektif.

## 🔁 Tindakan Lanjutan & Latihan

Untuk menginternalisasi konsep `moduleResolution` dan dampaknya pada pengembangan full-stack serta desain web, lakukan latihan berikut:

### Tantangan 1 (15 menit) – Teknis: Eksplorasi Resolusi Modul Node.js Native

1.  **Buat Direktori Proyek Baru:** Buat folder `module-resolution-challenge`.
2.  **Buat File `package.json`:**
    ```json
    // module-resolution-challenge/package.json
    {
      "name": "challenge-modules",
      "version": "1.0.0",
      "type": "module" // Ini akan membuat Node.js memperlakukan file .js sebagai ESM secara default
    }
    ```
3.  **Buat Dua File JavaScript:**
    *   `src/utils.js`:
        ```javascript
        export function add(a, b) { return a + b; }
        export function subtract(a, b) { return a - b; }
        ```
    *   `src/main.js`:
        ```javascript
        // import { add } from './utils'; // Coba baris ini dulu, lalu komentari
        import { add } from './utils.js'; // Lalu coba baris ini

        console.log("Result of add:", add(5, 3));
        ```
4.  **Jalankan dengan Node.js:** Buka terminal di `module-resolution-challenge` dan jalankan `node src/main.js`.
5.  **Observasi:** Apa yang terjadi saat Anda menggunakan `import { add } from './utils'`? Apa yang terjadi saat Anda menggunakan `import { add } from './utils.js'`?
    *   **Tujuan:** Memahami secara langsung persyaratan ekstensi `.js` untuk impor relatif di Node.js native ESM.

### Tantangan 2 (15 menit) – Desain: Desain Komponen "Testimonial Card"

1.  **Pilih Alat Desain:** Gunakan Figma, Adobe XD, Excalidraw, atau bahkan sketsa tangan.
2.  **Rancang Komponen:** Desain sebuah komponen "Testimonial Card" yang berisi:
    *   Kutipan testimoni
    *   Nama pengirim
    *   Jabatan/Perusahaan pengirim
    *   Foto profil (opsional, gunakan placeholder)
3.  **Definisikan Atribut Desain:**
    *   **Tipografi:** Tentukan ukuran font, berat, dan warna untuk kutipan, nama, dan jabatan.
    *   **Palet Warna:** Pilih warna latar belakang card, warna teks, dan mungkin warna aksen.
    *   **Tata Letak:** Bagaimana elemen-elemen ini disusun (misalnya, kutipan di atas, lalu foto/nama di bawah). Pertimbangkan padding, margin, dan border-radius.
    *   **Responsif:** Bagaimana card akan terlihat di layar ponsel (lebih sempit, mungkin tumpukan vertikal) dan desktop (lebih lebar, mungkin sejajar).
4.  **Tujuan:** Menerapkan prinsip desain UI/UX secara konkret, mempersiapkan untuk implementasi modular.

### Tantangan 3 (30 menit) – Integrasi Teknis + Desain: Implementasi Component dengan `moduleResolution: "bundler"`

1.  **Siapkan Proyek React/Vite:** Buat proyek React baru menggunakan Vite di dalam monorepo (misalnya, `my-design-system/packages/challenge-app`).
    *   `npm create vite@latest challenge-app -- --template react-ts`
    *   Pindahkan ke `packages/challenge-app`.
    *   Instal Tailwind CSS sesuai dokumentasi Vite/Tailwind.
2.  **Konfigurasi `tsconfig.json`:** Pastikan `packages/challenge-app/tsconfig.json` memiliki `moduleResolution: "bundler"`.
3.  **Buat Modul Token Desain:** Di dalam `packages/challenge-app/src/design-tokens/` buat `colors.ts` dan `typography.ts` yang mengekspor objek warna dan tipografi dasar.
4.  **Implementasikan Komponen Testimonial Card:** Buat `packages/challenge-app/src/components/TestimonialCard.tsx` yang mengimplementasikan desain dari Tantangan 2.
    *   Gunakan `import { colors } from '../design-tokens/colors';` (perhatikan impor relatif tanpa `.js`, ini akan berhasil dengan `bundler`).
    *   Gunakan kelas Tailwind CSS untuk styling berdasarkan token desain dan desain responsif Anda.
    *   Pastikan ada prop untuk `quote`, `author`, `title`, dan `imageSrc`.
5.  **Gunakan di `App.tsx`:** Impor `TestimonialCard` di `packages/challenge-app/src/App.tsx` dan tampilkan beberapa card dengan data dummy.
6.  **Verifikasi:** Jalankan aplikasi Vite Anda (`npm run dev`). Pastikan card muncul dengan gaya yang benar dan responsif.
    *   **Tujuan:** Mengintegrasikan desain dengan implementasi teknis, memverifikasi `moduleResolution: "bundler"` bekerja dengan impor relatif dan Tailwind.

### Pertanyaan Refleksi

1.  Bagaimana `moduleResolution` yang salah dapat memengaruhi kemampuan Anda untuk membangun dan memelihara sistem desain yang konsisten di berbagai aplikasi?
2.  Apa perbedaan utama antara `moduleResolution: "node16"` dan `moduleResolution: "bundler"`, dan kapan Anda akan memilih salah satu di atas yang lain? Berikan contoh skenario.
3.  Jika Anda adalah seorang desainer UI/UX, mengapa penting bagi Anda untuk peduli dengan detail teknis seperti resolusi modul yang baik di proyek Anda?
4.  Bagaimana `package.json` `exports` field membantu pembuat library mengatasi tantangan kompatibilitas CommonJS/ESM, dan bagaimana ini memengaruhi konsumen library tersebut?
5.  Bagaimana tools seperti Docker dapat memperburuk masalah resolusi modul jika tidak dikonfigurasi dengan hati-hati?

### Proyek Akhir (2–4 jam)

**Membangun Portofolio Komponen Monorepo dengan Dual-Output ESM/CJS**

1.  **Perluas Monorepo:** Kembangkan monorepo `my-design-system` dari studi kasus.
2.  **Paket `tokens` Dual-Output:** Modifikasi `packages/tokens` untuk menghasilkan output CommonJS dan ESM menggunakan dua `tsconfig.json` terpisah (`tsconfig.cjs.json` dan `tsconfig.esm.json`) dan `package.json` `exports` field yang lengkap.
    *   **Petunjuk:** `tsconfig.cjs.json` akan memiliki `"module": "commonjs"`, dan `tsconfig.esm.json` akan memiliki `"module": "esnext"`. Script build akan menjalankan keduanya.
3.  **Paket `ui` Mengimpor `tokens` Dual-Output:** Pastikan `packages/ui` mengimpor `packages/tokens` dengan benar menggunakan `moduleResolution: "node16"`. Ini akan secara otomatis memilih versi ESM dari `tokens` jika `ui` juga ESM, berkat `exports` di `tokens/package.json`.
4.  **Tambahkan Komponen UI Lain:** Buat setidaknya dua komponen lagi di `packages/ui/src/components` (misalnya, `Checkbox`, `Alert`). Pastikan mereka menggunakan `tokens` dan Tailwind CSS. Fokus pada aksesibilitas (misalnya, `Checkbox` dengan `aria-checked`, `Alert` dengan `aria-live`).
5.  **Buat Aplikasi Konsumen Node.js:** Buat paket baru di monorepo, misalnya `packages/backend-util`. Ini akan menjadi aplikasi Node.js sederhana (misalnya, skrip untuk menghasilkan data dummy).
    *   Di `backend-util/package.json`, setel `"type": "commonjs"`.
    *   Buat `backend-util/src/index.js` yang mengimpor sebuah utilitas (misalnya, `add` dari `packages/tokens` jika Anda menambahkan utilitas ke dalamnya, atau dari library umum lainnya) menggunakan `require()`.
    *   Verifikasi bahwa ia berhasil mengimpor paket `ui` atau `tokens` yang dibuat sebagai CommonJS melalui `exports` field.
6.  **Dokumentasi Minimal:** Tulis README.md singkat untuk monorepo yang menjelaskan:
    *   Bagaimana setiap paket dikonfigurasi untuk resolusi modul.
    *   Alasan di balik pilihan `moduleResolution` untuk setiap paket.
    *   Bagaimana komponen Anda mendukung desain responsif dan aksesibilitas.
7.  **Tujuan Akhir:** Membuat sistem yang robust di mana library dapat digunakan oleh aplikasi frontend yang di-bundle (ESM) dan aplikasi backend Node.js (CJS), semua bergantung pada konfigurasi resolusi modul yang benar. Ini adalah skenario dunia nyata untuk developer full-stack.

## 🧩 Glosarium Lengkap

1.  **Module Resolution** (Resolusi Modul): Proses yang digunakan oleh kompilator (misalnya, TypeScript) atau runtime (misalnya, Node.js) untuk menemukan file fisik di disk yang diacu oleh sebuah pernyataan `import` atau `require`.
    *   **Contoh Penggunaan:** "Konfigurasi `moduleResolution` di `tsconfig.json` sangat penting untuk memastikan impor di aplikasi React kami berfungsi di lingkungan produksi."
2.  **CommonJS (CJS)** (Modul CommonJS): Sistem modul asli Node.js yang menggunakan sintaks `require()` untuk mengimpor dan `module.exports` atau `exports` untuk mengekspor. Ini adalah sistem sinkron.
    *   **Contoh Penggunaan:** "Banyak library Node.js lama masih menggunakan CommonJS, tetapi project baru cenderung beralih ke ESM."
3.  **ECMAScript Modules (ESM)** (Modul ECMAScript): Standar modul JavaScript yang diperkenalkan dalam ES2015, menggunakan sintaks `import` dan `export`. Ini adalah sistem asinkron dan merupakan masa depan pengembangan modul JavaScript.
    *   **Contoh Penggunaan:** "React menggunakan ESM untuk mengimpor komponen, memungkinkan *tree shaking* yang efisien oleh bundler."
4.  **Bundler** (Pembundel): Alat perangkat lunak (misalnya, Webpack, Vite, Rollup, esbuild) yang mengambil kode sumber dan dependensinya, lalu menggabungkannya menjadi satu atau beberapa file JavaScript yang dioptimalkan untuk browser.
    *   **Contoh Penggunaan:** "`moduleResolution: "bundler"` di `tsconfig.json` adalah pilihan terbaik saat kita menggunakan Vite sebagai bundler."
5.  **`tsconfig.json`**: File konfigurasi untuk kompilator TypeScript, tempat properti seperti `target`, `module`, `moduleResolution`, dan `jsx` ditentukan.
    *   **Contoh Penggunaan:** "Setiap proyek TypeScript harus memiliki `tsconfig.json` yang dikonfigurasi dengan benar untuk memastikan kompilasi yang konsisten."
6.  **`package.json` `exports`**: Sebuah bidang di `package.json` yang memungkinkan pembuat paket untuk secara eksplisit mendefinisikan titik masuk publik ke paket mereka dan bagaimana modul internal harus diselesaikan oleh konsumen, mendukung kondisi `import` dan `require`.
    *   **Contoh Penggunaan:** "Dengan `exports` field di `package.json`, library kami dapat menyediakan versi ESM dan CJS untuk konsumen yang berbeda."
7.  **`node_modules`**: Direktori tempat semua dependensi proyek diinstal oleh manajer paket seperti npm atau Yarn. Ini adalah lokasi utama di mana Node.js mencari modul.
    *   **Contoh Penggunaan:** "Kesalahan resolusi modul sering terjadi karena modul tidak ditemukan di direktori `node_modules`."
8.  **`Did you mean to import "./util.js"?`**: Pesan kesalahan spesifik dari Node.js native ESM ketika sebuah `import` statement relatif tidak menyertakan ekstensi file yang diperlukan. Ini adalah tanda khas dari masalah `moduleResolution`.
    *   **Contoh Penggunaan:** "Saya mendapatkan error `Did you mean to import "./util.js"?` saat menjalankan skrip Node.js saya, yang berarti saya perlu menambahkan ekstensi file."
9.  **UI/UX (User Interface/User Experience)**: UI adalah antarmuka visual tempat pengguna berinteraksi dengan produk, sedangkan UX adalah keseluruhan pengalaman yang dimiliki pengguna saat berinteraksi dengan produk.
    *   **Contoh Penggunaan:** "Desain UI/UX yang baik membutuhkan komponen yang konsisten dan interaksi yang intuitif."
10. **Design Tokens** (Token Desain): Variabel yang mengrepresentasikan keputusan desain (misalnya, warna, spasi, tipografi) yang digunakan dalam sistem desain. Mereka berfungsi sebagai sumber kebenaran tunggal untuk gaya visual.
    *   **Contoh Penggunaan:** "Dengan mengimpor token desain dari sebuah modul, kita memastikan bahwa semua komponen React menggunakan palet warna yang sama."
11. **Monorepo**: Sebuah repositori tunggal yang menyimpan kode untuk beberapa proyek atau library terkait. Ini sering digunakan untuk mengelola sistem desain atau aplikasi mikro.
    *   **Contoh Penggunaan:** "Dalam lingkungan monorepo, konfigurasi `moduleResolution` yang tepat sangat penting untuk resolusi dependensi antar paket internal."
12. **Tree Shaking**: Teknik optimasi kompilasi yang menghilangkan kode JavaScript yang tidak digunakan dari bundle akhir, menghasilkan ukuran file yang lebih kecil. Ini paling efektif dengan ESM.
    *   **Contoh Penggunaan:** "Penggunaan ESM yang benar memungkinkan bundler untuk melakukan *tree shaking* secara efisien, mengurangi waktu muat aplikasi."
13. **Aksesibilitas (Accessibility)**: Prinsip desain dan pengembangan yang memastikan bahwa produk digital dapat digunakan oleh orang-orang dengan berbagai kemampuan, termasuk penyandang disabilitas.
    *   **Contoh Penggunaan:** "Memastikan rasio kontras warna yang cukup dan elemen semantik HTML adalah bagian integral dari desain aksesibel."
14. **Responsif (Responsive Design)**: Pendekatan desain web yang bertujuan untuk membuat tata letak dan konten situs web beradaptasi secara mulus dengan berbagai ukuran layar dan orientasi perangkat.
    *   **Contoh Penggunaan:** "Komponen card harus responsif, menyesuaikan tata letak kolomnya saat dilihat di perangkat seluler."

## 📚 Sumber & Bacaan Lanjut

1.  **Link Asli Artikel:**
    [Module Resolution in 2026: bundler, node16, and Why Your Imports Break](https://dev.to/gabrielanhaia/module-resolution-in-2026-bundler-node16-and-why-your-imports-break-1efn)

2.  **Topik Terkait (Teknis):**
    *   **TypeScript Documentation on Module Resolution:** Ini adalah sumber resmi dan paling mendalam untuk memahami berbagai strategi resolusi modul TypeScript.
        *   **Relevansi:** Memberikan pemahaman komprehensif tentang setiap opsi `moduleResolution` dan bagaimana TypeScript bekerja di balik layar.
        *   **Sumber Terpercaya:** [https://www.typescriptlang.org/docs/handbook/modules.html#how-typescript-resolves-modules](https://www.typescriptlang.org/docs/handbook/modules.html#how-typescript-resolves-modules)
    *   **Node.js ECMAScript Modules Documentation:** Penjelasan resmi dari Node.js tentang bagaimana ESM diimplementasikan, termasuk detail tentang `package.json` `type` field, `exports` field, dan perbedaan dengan CommonJS.
        *   **Relevansi:** Krusial untuk memahami perilaku runtime Node.js yang menjadi akar masalah resolusi modul yang dibahas dalam artikel.
        *   **Sumber Terpercaya:** [https://nodejs.org/api/esm.html](https://nodejs.org/api/esm.html)

3.  **Topik Terkait (Desain):**
    *   **Web Content Accessibility Guidelines (WCAG):** Standar internasional untuk aksesibilitas web. Memahami prinsip-prinsip ini sangat penting untuk membangun antarmuka yang inklusif.
        *   **Relevansi:** Meskipun artikel teknis, setiap desainer dan developer harus memastikan bahwa output dari sistem modular mereka aksesibel. WCAG memberikan pedoman yang jelas.
        *   **Sumber Terpercaya:** [https://www.w3.org/WAI/standards-guidelines/wcag/](https://www.w3.org/WAI/standards-guidelines/wcag/)
    *   **Google Material Design Guidelines - Color System:** Material Design menawarkan pedoman yang komprehensif tentang penggunaan warna, termasuk cara membuat palet, memastikan aksesibilitas, dan menerapkan token desain.
        *   **Relevansi:** Memberikan contoh praktis tentang bagaimana token desain (yang sering dikelola sebagai modul) diimplementasikan dalam praktik untuk menciptakan sistem warna yang konsisten dan aksesibel.
        *   **Sumber Terpercaya:** [https://m2.material.io/design/color/the-color-system.html](https://m2.material.io/design/color/the-color-system.html)

## 📝 Kesimpulan Akhir

Pemahaman mendalam tentang `moduleResolution` di TypeScript adalah fondasi kritis bagi setiap developer full-stack modern. Artikel ini dengan gamblang menunjukkan bagaimana detail konfigurasi kecil, seperti `moduleResolution` di `tsconfig.json` dan `exports` field di `package.json`, dapat menjadi penentu antara aplikasi yang berfungsi sempurna di pengembangan dan aplikasi yang lumpuh di produksi. Keselarasan antara cara TypeScript mengkompilasi impor dan cara runtime Node.js menyelesaikannya adalah kunci untuk membangun sistem yang robust dan dapat diandalkan.

Bagi developer, penguasaan konsep ini berarti kemampuan untuk menulis pustaka JavaScript/TypeScript yang kompatibel secara universal, mengelola monorepo dengan efisien, dan men-debug kesalahan impor dengan lebih cepat. Ini mengurangi *technical debt* dan meningkatkan produktivitas tim. Untuk desainer web, meskipun ini tampak sangat teknis, dampaknya langsung terasa. Resolusi modul yang kokoh adalah enabler bagi sistem desain yang stabil, memastikan token desain (warna, tipografi) dan komponen UI/UX dapat diimpor, dibagikan, dan digunakan secara konsisten di seluruh produk. Ini berarti visual yang kohesif, pengalaman pengguna yang dapat diprediksi, dan kemampuan untuk memastikan bahwa fitur responsif dan aksesibilitas berfungsi tanpa hambatan yang disebabkan oleh kegagalan infrastruktur di balik layar.

Singkatnya, baik Anda seorang desainer yang berfokus pada piksel atau seorang developer yang mengoptimalkan *build pipeline*, memahami cara modul diselesaikan adalah investasi waktu yang akan membayar dividen besar. Ini adalah jembatan antara spesifikasi teknis dan realitas pengalaman pengguna. Jangan biarkan detail kecil ini menjadi penghalang terbesar Anda; kuasai, dan bangunlah web yang lebih baik, lebih cepat, dan lebih andal. Mulailah dengan memeriksa konfigurasi `moduleResolution` di proyek Anda saat ini dan rencanakan migrasi yang tepat jika perlu.