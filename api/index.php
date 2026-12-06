<?php
require_once __DIR__ . '/db.php';
$bioData = loadBioData();
$brandName = htmlspecialchars($bioData['brandName'] ?? 'Hoàng', ENT_QUOTES, 'UTF-8');
$bioDesc = htmlspecialchars($bioData['bio'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $brandName ?> — Personal Bio</title>
  <meta name="description" content="<?= $brandName ?> — <?= $bioDesc ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
          },
        },
      },
    };
  </script>
  <style>
    :root {
      --bg-base: #eef2ff;
      --text-main: #0f172a;
      --text-muted: #475569;
      --glass-bg: rgba(255, 255, 255, 0.62);
      --glass-bg-hover: rgba(255, 255, 255, 0.78);
      --glass-border: rgba(255, 255, 255, 0.72);
      --glass-shadow: 0 12px 40px -10px rgba(59, 130, 246, 0.16), 0 4px 16px -4px rgba(99, 102, 241, 0.08);
      --modal-bg: rgba(255, 255, 255, 0.86);
      --input-bg: rgba(255, 255, 255, 0.75);
      --input-border: rgba(148, 163, 184, 0.35);
    }

    html.dark {
      --bg-base: #070b19;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --glass-bg: rgba(15, 23, 42, 0.58);
      --glass-bg-hover: rgba(30, 41, 59, 0.72);
      --glass-border: rgba(148, 163, 184, 0.18);
      --glass-shadow: 0 16px 44px -12px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(99, 102, 241, 0.08);
      --modal-bg: rgba(15, 23, 42, 0.88);
      --input-bg: rgba(30, 41, 59, 0.72);
      --input-border: rgba(148, 163, 184, 0.22);
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-base);
      color: var(--text-main);
      transition: background-color 0.4s ease, color 0.4s ease;
      overflow-x: hidden;
    }

    .glass-card {
      background: var(--glass-bg);
      backdrop-filter: blur(22px) saturate(160%);
      -webkit-backdrop-filter: blur(22px) saturate(160%);
      border: 1px solid var(--glass-border);
      box-shadow: var(--glass-shadow);
      transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.28s ease, box-shadow 0.28s ease;
    }

    .glass-interactive:hover {
      background: var(--glass-bg-hover);
      transform: translateY(-2px);
    }

    .glass-interactive:active {
      transform: translateY(0) scale(0.99);
    }

    .blob {
      position: fixed;
      border-radius: 9999px;
      filter: blur(80px);
      opacity: 0.65;
      pointer-events: none;
      z-index: 0;
      will-change: transform;
    }

    html.dark .blob {
      opacity: 0.36;
      filter: blur(95px);
    }

    .blob-1 {
      width: 380px;
      height: 380px;
      top: -90px;
      left: -100px;
      background: radial-gradient(circle, #60a5fa 0%, #3b82f6 55%, transparent 100%);
      animation: floatBlob1 18s ease-in-out infinite alternate;
    }

    .blob-2 {
      width: 420px;
      height: 420px;
      top: 32%;
      right: -130px;
      background: radial-gradient(circle, #a78bfa 0%, #6366f1 55%, transparent 100%);
      animation: floatBlob2 22s ease-in-out infinite alternate;
    }

    .blob-3 {
      width: 360px;
      height: 360px;
      bottom: -100px;
      left: 15%;
      background: radial-gradient(circle, #38bdf8 0%, #818cf8 60%, transparent 100%);
      animation: floatBlob3 20s ease-in-out infinite alternate;
    }

    @keyframes floatBlob1 {
      0% { transform: translate(0, 0) scale(1); }
      100% { transform: translate(60px, 50px) scale(1.12); }
    }

    @keyframes floatBlob2 {
      0% { transform: translate(0, 0) scale(1); }
      100% { transform: translate(-70px, -45px) scale(1.08); }
    }

    @keyframes floatBlob3 {
      0% { transform: translate(0, 0) scale(1); }
      100% { transform: translate(50px, -60px) scale(1.15); }
    }

    .reveal {
      opacity: 0;
      transform: translateY(18px);
      animation: fadeInUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }

    @keyframes fadeInUp {
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .eq-bar {
      width: 3px;
      border-radius: 9999px;
      background: currentColor;
      transition: height 0.2s ease;
    }

    .eq-playing .eq-bar:nth-child(1) { animation: eqBounce 0.75s ease-in-out infinite alternate; }
    .eq-playing .eq-bar:nth-child(2) { animation: eqBounce 0.55s ease-in-out 0.15s infinite alternate; }
    .eq-playing .eq-bar:nth-child(3) { animation: eqBounce 0.65s ease-in-out 0.3s infinite alternate; }

    @keyframes eqBounce {
      0% { height: 5px; }
      100% { height: 15px; }
    }

    #preloader {
      background: rgba(238, 242, 255, 0.78);
      backdrop-filter: blur(26px) saturate(160%);
      -webkit-backdrop-filter: blur(26px) saturate(160%);
      transition: opacity 0.55s ease, visibility 0.55s ease;
    }

    html.dark #preloader {
      background: rgba(7, 11, 25, 0.85);
    }

    #preloader.hidden-loader {
      opacity: 0;
      visibility: hidden;
      pointer-events: none;
    }

    .spinner-ring {
      background: conic-gradient(from 0deg, #3b82f6, #6366f1, #a855f7, transparent 75%);
      animation: spin 1.05s linear infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    .modal-backdrop {
      background: rgba(15, 23, 42, 0.45);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      opacity: 0;
      visibility: hidden;
      transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .modal-backdrop.open {
      opacity: 1;
      visibility: visible;
    }

    .modal-panel {
      background: var(--modal-bg);
      backdrop-filter: blur(26px) saturate(180%);
      -webkit-backdrop-filter: blur(26px) saturate(180%);
      border: 1px solid var(--glass-border);
      transform: translateY(16px) scale(0.97);
      transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .modal-backdrop.open .modal-panel {
      transform: translateY(0) scale(1);
    }

    #toast {
      transform: translate(-50%, 24px);
      opacity: 0;
      visibility: hidden;
      transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease, visibility 0.3s ease;
    }

    #toast.show {
      transform: translate(-50%, 0);
      opacity: 1;
      visibility: visible;
    }
  </style>
</head>
<body class="min-h-screen antialiased selection:bg-indigo-500/25 selection:text-indigo-700 dark:selection:text-indigo-200">
  <div id="preloader" class="fixed inset-0 z-50 flex flex-col items-center justify-center gap-4">
    <div class="relative flex items-center justify-center w-20 h-20">
      <div class="spinner-ring absolute inset-0 rounded-full p-[3px]">
        <div class="w-full h-full rounded-full bg-white/90 dark:bg-slate-950/90"></div>
      </div>
      <span class="relative text-2xl font-extrabold bg-gradient-to-br from-blue-600 to-indigo-600 dark:from-blue-400 dark:to-purple-400 bg-clip-text text-transparent">H</span>
    </div>
    <p class="text-xs font-bold tracking-[0.32em] text-slate-700 dark:text-slate-200 uppercase">HOÀNG</p>
  </div>

  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>

  <main class="relative z-10 max-w-xl mx-auto px-4 pt-5 pb-12 space-y-5">
    <header class="reveal flex items-center justify-between gap-2" style="animation-delay: 0.05s;">
      <div class="glass-card rounded-full px-3.5 py-2 flex items-center gap-2.5">
        <span class="relative flex h-2.5 w-2.5">
          <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
          <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
        </span>
        <span id="topbar-brand" class="text-sm font-semibold tracking-tight">Hoàng</span>
      </div>

      <div class="flex items-center gap-2">
        <button id="music-btn" type="button" class="glass-card glass-interactive rounded-full px-3.5 py-2 flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer" aria-label="Phát nhạc nền">
          <span id="eq-icon" class="flex items-end gap-[2.5px] h-4 text-blue-600 dark:text-indigo-400">
            <span class="eq-bar h-[6px]"></span>
            <span class="eq-bar h-[12px]"></span>
            <span class="eq-bar h-[8px]"></span>
          </span>
          <span id="music-label">Nhạc nền</span>
        </button>

        <button id="share-btn" type="button" class="glass-card glass-interactive rounded-full p-2.5 text-slate-700 dark:text-slate-200 cursor-pointer" aria-label="Chia sẻ trang">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
          </svg>
        </button>

        <button id="theme-btn" type="button" class="glass-card glass-interactive rounded-full p-2.5 text-slate-700 dark:text-slate-200 cursor-pointer" aria-label="Chuyển giao diện Sáng/Tối">
          <svg id="icon-moon" class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
          </svg>
          <svg id="icon-sun" class="w-4 h-4 hidden dark:block text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
          </svg>
        </button>
      </div>
    </header>

    <section class="reveal glass-card rounded-3xl p-6 sm:p-8 text-center" style="animation-delay: 0.12s;">
      <div class="relative inline-block mx-auto mb-4">
        <div class="p-[3px] rounded-full bg-gradient-to-tr from-blue-500 via-indigo-500 to-purple-500 shadow-lg shadow-indigo-500/20">
          <img id="hero-avatar" src="" alt="<?= $brandName ?>" class="w-24 h-24 sm:w-28 sm:h-28 rounded-full object-cover bg-white dark:bg-slate-900" />
        </div>
        <span class="absolute bottom-1 right-1 w-7 h-7 rounded-full bg-blue-500 border-2 border-white dark:border-slate-900 flex items-center justify-center shadow-md" title="Đã xác minh">
          <svg class="w-3.5 h-3.5 text-white" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
          </svg>
        </span>
      </div>
      <h1 id="hero-name" class="text-2xl sm:text-3xl font-extrabold tracking-tight"><?= $brandName ?></h1>
      <p id="hero-bio" class="mt-2.5 text-sm sm:text-[15px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-md mx-auto"></p>
    </section>

    <section id="socials-grid" class="reveal grid grid-cols-3 gap-3" style="animation-delay: 0.19s;"></section>

    <section class="reveal glass-card rounded-3xl p-5 sm:p-6 space-y-4" style="animation-delay: 0.26s;">
      <div class="flex items-center justify-between">
        <h2 class="text-base sm:text-lg font-bold tracking-tight">Dịch vụ cung cấp</h2>
        <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-blue-500/12 text-blue-700 dark:bg-indigo-400/15 dark:text-indigo-300 border border-blue-500/20">Chuyên nghiệp</span>
      </div>
      <div id="services-list" class="space-y-3"></div>
    </section>

    <section class="reveal glass-card rounded-3xl p-5 sm:p-6 space-y-4" style="animation-delay: 0.33s;">
      <div class="flex items-center justify-between">
        <h2 class="text-base sm:text-lg font-bold tracking-tight">Sản phẩm nổi bật</h2>
        <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-full bg-purple-500/12 text-purple-700 dark:bg-purple-400/15 dark:text-purple-300 border border-purple-500/20">Best Seller</span>
      </div>
      <div id="products-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5"></div>
    </section>

    <section class="reveal glass-card rounded-3xl p-5 sm:p-6 space-y-4" style="animation-delay: 0.4s;">
      <div class="flex items-center justify-between">
        <h2 class="text-base sm:text-lg font-bold tracking-tight">Thông tin liên hệ</h2>
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Chạm để sao chép</span>
      </div>
      <div id="contact-list" class="space-y-2.5"></div>
      <button id="open-consult-btn" type="button" class="w-full mt-2 py-3.5 px-5 rounded-2xl font-semibold text-sm text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 hover:from-blue-500 hover:via-indigo-500 hover:to-purple-500 shadow-lg shadow-indigo-500/25 transition-all duration-200 active:scale-[0.99] cursor-pointer">
        Nhận tư vấn nhanh
      </button>
    </section>

    <footer class="reveal pt-2 pb-4 text-center" style="animation-delay: 0.46s;">
      <p id="footer-copy" class="text-xs text-slate-500 dark:text-slate-400"></p>
    </footer>
  </main>

  <div id="share-modal" class="modal-backdrop fixed inset-0 z-40 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="share-modal-title">
    <div class="modal-panel w-full max-w-md rounded-3xl p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between">
        <h3 id="share-modal-title" class="text-lg font-bold">Chia sẻ trang Bio</h3>
        <button type="button" class="close-modal p-1.5 rounded-full hover:bg-slate-500/10 text-slate-500 dark:text-slate-400 cursor-pointer" aria-label="Đóng">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <div class="flex items-center gap-2">
        <input id="share-url-input" type="text" readonly class="w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm bg-[var(--input-bg)] border border-[var(--input-border)] outline-none" />
        <button id="copy-share-btn" type="button" class="shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:opacity-95 cursor-pointer">Sao chép</button>
      </div>
      <div class="rounded-2xl p-3.5 bg-blue-500/10 dark:bg-indigo-500/15 border border-blue-500/20 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
        <strong>Mẹo:</strong> Bạn có thể gắn đường dẫn này vào mã <strong>QR Code</strong> trên danh thiếp hoặc ghi trực tiếp vào thẻ <strong>NFC</strong> để khách hàng chạm là mở ngay trang Bio.
      </div>
    </div>
  </div>

  <div id="detail-modal" class="modal-backdrop fixed inset-0 z-40 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title">
    <div class="modal-panel w-full max-w-md rounded-3xl p-6 space-y-4 shadow-2xl">
      <div class="flex items-start justify-between gap-3">
        <div>
          <span id="detail-modal-badge" class="inline-block text-[11px] font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 mb-1.5"></span>
          <h3 id="detail-modal-title" class="text-lg font-bold leading-snug"></h3>
        </div>
        <button type="button" class="close-modal p-1.5 rounded-full hover:bg-slate-500/10 text-slate-500 dark:text-slate-400 cursor-pointer" aria-label="Đóng">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <img id="detail-modal-img" src="" alt="" class="hidden w-full h-44 object-cover rounded-2xl border border-[var(--glass-border)]" />
      <p id="detail-modal-desc" class="text-sm leading-relaxed text-slate-600 dark:text-slate-300"></p>
      <button id="detail-consult-btn" type="button" class="w-full py-3 rounded-2xl font-semibold text-sm text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 hover:opacity-95 shadow-md shadow-indigo-500/20 cursor-pointer">
        Tư vấn mục này
      </button>
    </div>
  </div>

  <div id="consult-modal" class="modal-backdrop fixed inset-0 z-40 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="consult-modal-title">
    <div class="modal-panel w-full max-w-md rounded-3xl p-6 space-y-4 shadow-2xl">
      <div class="flex items-center justify-between">
        <h3 id="consult-modal-title" class="text-lg font-bold">Nhận tư vấn nhanh</h3>
        <button type="button" class="close-modal p-1.5 rounded-full hover:bg-slate-500/10 text-slate-500 dark:text-slate-400 cursor-pointer" aria-label="Đóng">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <form id="consult-form" class="space-y-3.5">
        <div>
          <label for="consult-name" class="block text-xs font-semibold mb-1.5 text-slate-700 dark:text-slate-300">Tên của bạn</label>
          <input id="consult-name" type="text" required placeholder="Nhập tên của bạn..." class="w-full rounded-xl px-3.5 py-2.5 text-sm bg-[var(--input-bg)] border border-[var(--input-border)] outline-none focus:border-indigo-500" />
        </div>
        <div>
          <label for="consult-service" class="block text-xs font-semibold mb-1.5 text-slate-700 dark:text-slate-300">Chọn dịch vụ quan tâm</label>
          <select id="consult-service" class="w-full rounded-xl px-3.5 py-2.5 text-sm bg-[var(--input-bg)] border border-[var(--input-border)] outline-none focus:border-indigo-500"></select>
        </div>
        <div>
          <label for="consult-note" class="block text-xs font-semibold mb-1.5 text-slate-700 dark:text-slate-300">Ghi chú thêm</label>
          <textarea id="consult-note" rows="3" placeholder="Mô tả ngắn nhu cầu của bạn..." class="w-full rounded-xl px-3.5 py-2.5 text-sm bg-[var(--input-bg)] border border-[var(--input-border)] outline-none focus:border-indigo-500 resize-none"></textarea>
        </div>
        <button type="submit" class="w-full py-3 rounded-2xl font-semibold text-sm text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 hover:opacity-95 shadow-lg shadow-indigo-500/25 cursor-pointer">
          Tạo tin nhắn &amp; Sao chép gửi Zalo
        </button>
      </form>
    </div>
  </div>

  <div id="toast" class="fixed bottom-6 left-1/2 z-50 px-4 py-2.5 rounded-full glass-card text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-100 shadow-xl flex items-center gap-2 whitespace-nowrap">
    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
    <span id="toast-text">Đã sao chép!</span>
  </div>

  <script>
    const BIO_CONFIG = <?= json_encode($bioData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const SOCIAL_META = {
      Facebook: {
        color: "text-blue-600 dark:text-blue-400",
        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/></svg>`
      },
      Zalo: {
        color: "text-sky-600 dark:text-sky-400",
        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.477 2 2 6.145 2 11.258c0 2.912 1.454 5.51 3.728 7.213-.164 1.196-.623 2.522-1.406 3.553a.5.5 0 00.464.794c1.693-.245 3.314-.915 4.417-1.578.89.227 1.83.348 2.797.348 5.523 0 10-4.145 10-9.33C22 6.145 17.523 2 12 2zm-3.2 12.1H6.1a.6.6 0 01-.468-.975l2.63-3.285H6.2a.6.6 0 110-1.2h3.3a.6.6 0 01.468.975l-2.63 3.285H8.8a.6.6 0 110 1.2zm4.1 0a.6.6 0 01-.6-.6v-1.2a2.1 2.1 0 110-2.4v-.3a.6.6 0 111.2 0v3.9a.6.6 0 01-.6.6zm3.3 0a.6.6 0 01-.6-.6V8.4a.6.6 0 111.2 0v5.1a.6.6 0 01-.6.6zm2.5-1.9a1.9 1.9 0 110-3.8 1.9 1.9 0 010 3.8z"/></svg>`
      },
      TikTok: {
        color: "text-slate-900 dark:text-white",
        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-5.2 1.74 2.89 2.89 0 012.31-4.64 2.93 2.93 0 01.88.13V9.4a6.84 6.84 0 00-1-.05A6.33 6.33 0 005 20.1a6.34 6.34 0 0010.86-4.43v-7a8.16 8.16 0 004.77 1.52v-3.4a4.85 4.85 0 01-1-.1z"/></svg>`
      }
    };

    const DEFAULT_SERVICE_ICON = `<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>`;
    const DEFAULT_CONTACT_ICON = `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;

    const htmlEl = document.documentElement;
    if (localStorage.getItem("hoang_bio_theme") === "dark") {
      htmlEl.classList.add("dark");
    }

    document.getElementById("theme-btn").addEventListener("click", () => {
      const isDark = htmlEl.classList.toggle("dark");
      localStorage.setItem("hoang_bio_theme", isDark ? "dark" : "light");
    });

    document.getElementById("topbar-brand").textContent = BIO_CONFIG.brandName || "Hoàng";
    document.getElementById("hero-avatar").src = BIO_CONFIG.avatar || "";
    document.getElementById("hero-name").textContent = BIO_CONFIG.brandName || "Hoàng";
    document.getElementById("hero-bio").textContent = BIO_CONFIG.bio || "";
    document.getElementById("footer-copy").textContent = BIO_CONFIG.footerText || "© 2026 Hoàng. All rights reserved.";

    document.getElementById("socials-grid").innerHTML = (BIO_CONFIG.socials || [])
      .map((s) => {
        const meta = SOCIAL_META[s.name] || { color: "text-indigo-600 dark:text-indigo-400", icon: DEFAULT_SERVICE_ICON };
        return `
      <a href="${s.url}" target="_blank" rel="noopener noreferrer" class="glass-card glass-interactive rounded-2xl py-3.5 px-3 flex flex-col items-center justify-center gap-1.5 text-center">
        <span class="${meta.color}">${meta.icon}</span>
        <span class="text-xs font-semibold">${s.name}</span>
      </a>`;
      })
      .join("");

    document.getElementById("services-list").innerHTML = (BIO_CONFIG.services || [])
      .map(
        (srv, idx) => `
      <button type="button" data-type="service" data-index="${idx}" class="detail-trigger w-full text-left glass-card glass-interactive rounded-2xl p-4 flex items-start gap-3.5 cursor-pointer">
        <div class="shrink-0 w-10 h-10 rounded-xl bg-gradient-to-br from-blue-500/15 to-indigo-500/20 text-blue-600 dark:text-indigo-300 flex items-center justify-center border border-blue-500/15">
          ${DEFAULT_SERVICE_ICON}
        </div>
        <div class="min-w-0 flex-1">
          <h3 class="text-sm font-bold leading-snug">${srv.title}</h3>
          <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">${srv.shortDesc}</p>
        </div>
        <svg class="w-4 h-4 shrink-0 mt-1 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
      </button>`
      )
      .join("");

    document.getElementById("products-grid").innerHTML = (BIO_CONFIG.products || [])
      .map(
        (prod, idx) => `
      <button type="button" data-type="product" data-index="${idx}" class="detail-trigger text-left glass-card glass-interactive rounded-2xl overflow-hidden flex flex-col cursor-pointer">
        <img src="${prod.image}" alt="${prod.title}" class="w-full h-36 object-cover" loading="lazy" />
        <div class="p-3.5 flex-1 flex flex-col justify-between">
          <div>
            <h3 class="text-sm font-bold leading-snug">${prod.title}</h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">${prod.shortDesc}</p>
          </div>
        </div>
      </button>`
      )
      .join("");

    document.getElementById("contact-list").innerHTML = (BIO_CONFIG.contacts || [])
      .map(
        (c) => `
      <button type="button" data-copy="${c.value}" class="copy-contact w-full text-left glass-card glass-interactive rounded-2xl px-4 py-3 flex items-center justify-between gap-3 cursor-pointer">
        <div class="flex items-center gap-3 min-w-0">
          <span class="shrink-0 w-8 h-8 rounded-xl bg-blue-500/12 dark:bg-indigo-500/20 text-blue-600 dark:text-indigo-300 flex items-center justify-center">
            ${DEFAULT_CONTACT_ICON}
          </span>
          <div class="min-w-0">
            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">${c.label}</p>
            <p class="text-xs sm:text-sm font-semibold truncate">${c.value}</p>
          </div>
        </div>
        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
      </button>`
      )
      .join("");

    const consultSelect = document.getElementById("consult-service");
    consultSelect.innerHTML = (BIO_CONFIG.services || [])
      .map((s) => `<option value="${s.title}">${s.title}</option>`)
      .join("");

    let toastTimer = null;
    function showToast(message) {
      const toast = document.getElementById("toast");
      document.getElementById("toast-text").textContent = message;
      toast.classList.add("show");
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.classList.remove("show"), 2400);
    }

    async function copyToClipboard(text, successMsg) {
      try {
        await navigator.clipboard.writeText(text);
        showToast(successMsg || "Đã sao chép vào bộ nhớ tạm!");
      } catch {
        const ta = document.createElement("textarea");
        ta.value = text;
        ta.style.position = "fixed";
        ta.style.opacity = "0";
        document.body.appendChild(ta);
        ta.select();
        document.execCommand("copy");
        document.body.removeChild(ta);
        showToast(successMsg || "Đã sao chép vào bộ nhớ tạm!");
      }
    }

    document.querySelectorAll(".copy-contact").forEach((btn) => {
      btn.addEventListener("click", () => {
        const val = btn.getAttribute("data-copy");
        copyToClipboard(val, `Đã sao chép: ${val}`);
      });
    });

    function openModal(id) { document.getElementById(id).classList.add("open"); }
    function closeAllModals() { document.querySelectorAll(".modal-backdrop").forEach((m) => m.classList.remove("open")); }

    document.querySelectorAll(".close-modal").forEach((btn) => btn.addEventListener("click", closeAllModals));
    document.querySelectorAll(".modal-backdrop").forEach((backdrop) => {
      backdrop.addEventListener("click", (e) => { if (e.target === backdrop) closeAllModals(); });
    });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") closeAllModals(); });

    document.getElementById("share-btn").addEventListener("click", () => {
      document.getElementById("share-url-input").value = window.location.href;
      openModal("share-modal");
    });
    document.getElementById("copy-share-btn").addEventListener("click", () => {
      copyToClipboard(document.getElementById("share-url-input").value, "Đã sao chép đường dẫn trang Bio!");
    });

    let activeDetailTitle = "";
    document.querySelectorAll(".detail-trigger").forEach((btn) => {
      btn.addEventListener("click", () => {
        const type = btn.getAttribute("data-type");
        const index = Number(btn.getAttribute("data-index"));
        const item = type === "service" ? BIO_CONFIG.services[index] : BIO_CONFIG.products[index];
        activeDetailTitle = item.title;

        document.getElementById("detail-modal-badge").textContent = type === "service" ? "Dịch vụ" : "Sản phẩm";
        document.getElementById("detail-modal-title").textContent = item.title;
        document.getElementById("detail-modal-desc").textContent = item.detailDesc;

        const imgEl = document.getElementById("detail-modal-img");
        if (item.image) {
          imgEl.src = item.image;
          imgEl.alt = item.title;
          imgEl.classList.remove("hidden");
        } else {
          imgEl.classList.add("hidden");
        }
        openModal("detail-modal");
      });
    });

    document.getElementById("detail-consult-btn").addEventListener("click", () => {
      closeAllModals();
      const options = Array.from(consultSelect.options).map((o) => o.value);
      if (options.includes(activeDetailTitle)) {
        consultSelect.value = activeDetailTitle;
      } else {
        document.getElementById("consult-note").value = `Quan tâm: ${activeDetailTitle}`;
      }
      openModal("consult-modal");
    });

    document.getElementById("open-consult-btn").addEventListener("click", () => openModal("consult-modal"));

    document.getElementById("consult-form").addEventListener("submit", (e) => {
      e.preventDefault();
      const name = document.getElementById("consult-name").value.trim();
      const service = document.getElementById("consult-service").value;
      const note = document.getElementById("consult-note").value.trim();
      const msg = `Chào ${BIO_CONFIG.brandName}, mình tên là ${name}. Mình đang quan tâm dịch vụ: ${service}.${note ? " Ghi chú: " + note : ""}`;
      copyToClipboard(msg, "Đã sao chép tin nhắn mẫu! Bạn hãy dán gửi qua Zalo nhé.");
      closeAllModals();
    });

    const musicBtn = document.getElementById("music-btn");
    const musicLabel = document.getElementById("music-label");
    const eqIcon = document.getElementById("eq-icon");
    let isPlaying = false;
    let audioEl = null;
    let audioCtx = null;
    let ambientTimer = null;
    let ambientNodes = [];

    function startAmbientChill() {
      const AudioContext = window.AudioContext || window.webkitAudioContext;
      if (!audioCtx) audioCtx = new AudioContext();
      if (audioCtx.state === "suspended") audioCtx.resume();
      const chords = [
        [261.63, 329.63, 392.0, 493.88],
        [220.0, 261.63, 329.63, 392.0],
        [174.61, 220.0, 261.63, 349.23],
        [196.0, 246.94, 293.66, 392.0]
      ];
      let step = 0;
      const playChord = () => {
        if (!isPlaying) return;
        const now = audioCtx.currentTime;
        const chord = chords[step % chords.length];
        step++;
        chord.forEach((freq) => {
          const osc = audioCtx.createOscillator();
          const gain = audioCtx.createGain();
          osc.type = "sine";
          osc.frequency.setValueAtTime(freq, now);
          gain.gain.setValueAtTime(0.0001, now);
          gain.gain.exponentialRampToValueAtTime(0.025, now + 1.2);
          gain.gain.exponentialRampToValueAtTime(0.0001, now + 4.2);
          osc.connect(gain);
          gain.connect(audioCtx.destination);
          osc.start(now);
          osc.stop(now + 4.3);
          ambientNodes.push(osc);
        });
      };
      playChord();
      ambientTimer = setInterval(playChord, 4000);
    }

    function stopAmbientChill() {
      clearInterval(ambientTimer);
      ambientNodes.forEach((osc) => { try { osc.stop(); } catch {} });
      ambientNodes = [];
    }

    function setMusicUI(playing) {
      isPlaying = playing;
      musicLabel.textContent = playing ? "Đang phát" : "Nhạc nền";
      eqIcon.classList.toggle("eq-playing", playing);
    }

    async function tryPlayMusic() {
      if (isPlaying) return;
      setMusicUI(true);
      try {
        if (!audioEl) {
          audioEl = new Audio(BIO_CONFIG.musicUrl);
          audioEl.loop = true;
          audioEl.crossOrigin = "anonymous";
        }
        await audioEl.play();
      } catch {
        setMusicUI(false);
        const unlock = async () => {
          document.removeEventListener("click", unlock);
          document.removeEventListener("touchstart", unlock);
          if (!isPlaying) {
            setMusicUI(true);
            try {
              await audioEl.play();
            } catch {
              startAmbientChill();
            }
          }
        };
        document.addEventListener("click", unlock, { once: true });
        document.addEventListener("touchstart", unlock, { once: true });
      }
    }

    musicBtn.addEventListener("click", async (e) => {
      e.stopPropagation();
      if (isPlaying) {
        if (audioEl) audioEl.pause();
        stopAmbientChill();
        setMusicUI(false);
        return;
      }
      setMusicUI(true);
      try {
        if (!audioEl) {
          audioEl = new Audio(BIO_CONFIG.musicUrl);
          audioEl.loop = true;
          audioEl.crossOrigin = "anonymous";
        }
        await audioEl.play();
      } catch {
        startAmbientChill();
      }
    });

    window.addEventListener("load", () => {
      setTimeout(() => document.getElementById("preloader").classList.add("hidden-loader"), 450);
      tryPlayMusic();
    });
  </script>
</body>
</html>
