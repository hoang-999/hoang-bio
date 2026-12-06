<?php
session_start();
require_once __DIR__ . '/db.php';

$adminPass = $_ENV['ADMIN_PASSWORD'] ?? $_SERVER['ADMIN_PASSWORD'] ?? getenv('ADMIN_PASSWORD') ?: '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /admin');
    exit;
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($adminPass !== '' && hash_equals($adminPass, $_POST['password'])) {
        $_SESSION['bio_admin_logged_in'] = true;
        header('Location: /admin');
        exit;
    } else {
        $loginError = 'Mật khẩu không đúng!';
    }
}

$isLoggedIn = !empty($_SESSION['bio_admin_logged_in']);
$saveMessage = '';
$saveError = '';

if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_default') {
    $defaultFile = __DIR__ . '/data.json';
    $defaultData = file_exists($defaultFile) ? (json_decode(file_get_contents($defaultFile), true) ?: []) : [];
    $res = saveBioData($defaultData);
    if ($res['ok']) {
        $saveMessage = 'Đã nạp lại toàn bộ dữ liệu chuẩn từ data.json vào Database!';
    } else {
        $saveError = $res['message'];
    }
}

if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    $current = loadBioData();

    $current['brandName'] = trim($_POST['brandName'] ?? 'Hoàng');
    $current['musicUrl'] = trim($_POST['musicUrl'] ?? '');
    $current['avatar'] = trim($_POST['avatar'] ?? '');
    $current['bio'] = trim($_POST['bio'] ?? '');
    $current['footerText'] = trim($_POST['footerText'] ?? '© 2026 Hoàng. All rights reserved.');

    $socials = [];
    if (!empty($_POST['social_name']) && is_array($_POST['social_name'])) {
        foreach ($_POST['social_name'] as $i => $name) {
            $name = trim($name);
            $url = trim($_POST['social_url'][$i] ?? '');
            if ($name !== '') {
                $socials[] = ['name' => $name, 'url' => $url];
            }
        }
    }
    $current['socials'] = $socials;

    $services = [];
    if (!empty($_POST['srv_title']) && is_array($_POST['srv_title'])) {
        foreach ($_POST['srv_title'] as $i => $title) {
            $title = trim($title);
            if ($title !== '') {
                $services[] = [
                    'id' => 'srv-' . ($i + 1),
                    'title' => $title,
                    'shortDesc' => trim($_POST['srv_short'][$i] ?? ''),
                    'detailDesc' => trim($_POST['srv_detail'][$i] ?? '')
                ];
            }
        }
    }
    $current['services'] = $services;

    $products = [];
    if (!empty($_POST['prod_title']) && is_array($_POST['prod_title'])) {
        foreach ($_POST['prod_title'] as $i => $title) {
            $title = trim($title);
            if ($title !== '') {
                $products[] = [
                    'id' => 'prod-' . ($i + 1),
                    'title' => $title,
                    'shortDesc' => trim($_POST['prod_short'][$i] ?? ''),
                    'detailDesc' => trim($_POST['prod_detail'][$i] ?? ''),
                    'image' => trim($_POST['prod_image'][$i] ?? '')
                ];
            }
        }
    }
    $current['products'] = $products;

    $contacts = [];
    if (!empty($_POST['contact_label']) && is_array($_POST['contact_label'])) {
        foreach ($_POST['contact_label'] as $i => $label) {
            $label = trim($label);
            $val = trim($_POST['contact_value'][$i] ?? '');
            if ($label !== '' && $val !== '') {
                $contacts[] = ['label' => $label, 'value' => $val];
            }
        }
    }
    $current['contacts'] = $contacts;

    $res = saveBioData($current);
    if ($res['ok']) {
        $saveMessage = $res['message'];
    } else {
        $saveError = $res['message'];
    }
}

$data = loadBioData();
function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="vi" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin — Quản trị Bio <?= h($data['brandName'] ?? 'Hoàng') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background: #eef2ff;
      color: #0f172a;
      overflow-x: hidden;
    }
    .glass-card {
      background: rgba(255, 255, 255, 0.66);
      backdrop-filter: blur(22px) saturate(160%);
      -webkit-backdrop-filter: blur(22px) saturate(160%);
      border: 1px solid rgba(255, 255, 255, 0.78);
      box-shadow: 0 12px 40px -10px rgba(59, 130, 246, 0.16), 0 4px 16px -4px rgba(99, 102, 241, 0.08);
    }
    .glass-input {
      background: rgba(255, 255, 255, 0.78);
      border: 1px solid rgba(148, 163, 184, 0.35);
      transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    }
    .glass-input:focus {
      outline: none;
      border-color: #6366f1;
      background: rgba(255, 255, 255, 0.95);
      box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14);
    }
    .blob {
      position: fixed;
      border-radius: 9999px;
      filter: blur(85px);
      opacity: 0.6;
      pointer-events: none;
      z-index: 0;
    }
    .blob-1 { width: 380px; height: 380px; top: -90px; left: -100px; background: radial-gradient(circle, #60a5fa 0%, #3b82f6 55%, transparent 100%); }
    .blob-2 { width: 420px; height: 420px; top: 30%; right: -120px; background: radial-gradient(circle, #a78bfa 0%, #6366f1 55%, transparent 100%); }
    .blob-3 { width: 360px; height: 360px; bottom: -100px; left: 15%; background: radial-gradient(circle, #38bdf8 0%, #818cf8 60%, transparent 100%); }
  </style>
</head>
<body class="min-h-screen py-8 px-4 antialiased">
  <div class="blob blob-1"></div>
  <div class="blob blob-2"></div>
  <div class="blob blob-3"></div>

  <div class="relative z-10">
    <?php if (!$isLoggedIn): ?>
      <div class="max-w-sm mx-auto mt-16 glass-card rounded-3xl p-7 sm:p-8 space-y-6">
        <div class="text-center space-y-2">
          <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-600 flex items-center justify-center text-white text-xl font-extrabold shadow-lg shadow-indigo-500/25">
            H
          </div>
          <h1 class="text-xl font-extrabold tracking-tight">Quản trị Bio</h1>
          <p class="text-xs text-slate-500">Đăng nhập để chỉnh sửa nội dung trực tiếp</p>
        </div>

        <?php if ($loginError): ?>
          <div class="text-xs font-medium text-red-700 bg-red-50/90 border border-red-200 rounded-2xl p-3.5 text-center">
            <?= h($loginError) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="/admin" class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mật khẩu quản trị</label>
            <input type="password" name="password" required placeholder="Nhập mật khẩu..." class="glass-input w-full rounded-2xl px-4 py-3 text-sm" />
          </div>
          <button type="submit" class="w-full py-3.5 rounded-2xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 hover:opacity-95 shadow-lg shadow-indigo-500/25 transition-all active:scale-[0.99] cursor-pointer">
            Đăng nhập
          </button>
        </form>

        <div class="text-center pt-1">
          <a href="/" class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 hover:text-indigo-700">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Quay lại trang Bio
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="max-w-3xl mx-auto space-y-5">
        <!-- Top Header -->
        <header class="glass-card rounded-3xl p-5 flex flex-wrap items-center justify-between gap-4">
          <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-600 via-indigo-600 to-purple-600 flex items-center justify-center text-white font-extrabold shadow-md shadow-indigo-500/20">
              H
            </div>
            <div>
              <h1 class="text-lg font-extrabold tracking-tight">Trang quản trị Bio</h1>
              <p class="text-xs text-slate-500">Chỉnh sửa &amp; đồng bộ trực tiếp lên Database</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="/admin" onsubmit="return confirm('Nạp lại toàn bộ dữ liệu mặc định từ data.json vào Database?');" class="inline">
              <input type="hidden" name="action" value="reset_default" />
              <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-500/10 border border-indigo-500/20 hover:bg-indigo-500/20 transition cursor-pointer">
                Nạp lại data.json
              </button>
            </form>
            <a href="/" target="_blank" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white/80 border border-slate-200 hover:bg-white transition">
              Xem trang Bio
            </a>
            <a href="/admin?logout=1" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-red-600 bg-red-500/10 border border-red-500/20 hover:bg-red-500/20 transition">
              Đăng xuất
            </a>
          </div>
        </header>

        <?php if ($saveMessage): ?>
          <div class="glass-card rounded-2xl p-4 text-sm font-medium text-emerald-800 bg-emerald-50/85 border-emerald-200 flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
            <span><?= h($saveMessage) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($saveError): ?>
          <div class="glass-card rounded-2xl p-4 text-sm font-medium text-red-800 bg-red-50/85 border-red-200 flex items-center gap-2.5">
            <span class="w-2.5 h-2.5 rounded-full bg-red-500 shrink-0"></span>
            <span><?= h($saveError) ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" action="/admin" class="space-y-5">
          <input type="hidden" name="action" value="save" />

          <!-- General Info -->
          <section class="glass-card rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between">
              <h2 class="text-base font-bold">Thông tin chung</h2>
              <span class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-blue-500/10 text-blue-700">Cơ bản</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tên thương hiệu</label>
                <input type="text" name="brandName" value="<?= h($data['brandName'] ?? '') ?>" class="glass-input w-full rounded-xl px-3.5 py-2.5 text-sm" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Link nhạc nền</label>
                <input type="text" name="musicUrl" value="<?= h($data['musicUrl'] ?? '') ?>" class="glass-input w-full rounded-xl px-3.5 py-2.5 text-sm" />
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Link ảnh Avatar</label>
              <input type="text" name="avatar" value="<?= h($data['avatar'] ?? '') ?>" class="glass-input w-full rounded-xl px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Giới thiệu ngắn</label>
              <textarea name="bio" rows="3" class="glass-input w-full rounded-xl px-3.5 py-2.5 text-sm resize-none"><?= h($data['bio'] ?? '') ?></textarea>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Footer bản quyền</label>
              <input type="text" name="footerText" value="<?= h($data['footerText'] ?? '') ?>" class="glass-input w-full rounded-xl px-3.5 py-2.5 text-sm" />
            </div>
          </section>

          <!-- Socials -->
          <section class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-bold">Mạng xã hội</h2>
            <div class="space-y-3">
              <?php foreach (($data['socials'] ?? []) as $s): ?>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <input type="text" name="social_name[]" value="<?= h($s['name']) ?>" placeholder="Tên (Facebook, Zalo...)" class="glass-input rounded-xl px-3.5 py-2.5 text-sm font-medium" />
                  <input type="text" name="social_url[]" value="<?= h($s['url']) ?>" placeholder="Link URL" class="glass-input sm:col-span-2 rounded-xl px-3.5 py-2.5 text-sm" />
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- Services -->
          <section class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-bold">Dịch vụ cung cấp</h2>
            <div class="space-y-3.5">
              <?php foreach (($data['services'] ?? []) as $srv): ?>
                <div class="p-4 rounded-2xl bg-white/55 border border-white/80 space-y-2.5">
                  <input type="text" name="srv_title[]" value="<?= h($srv['title']) ?>" placeholder="Tên dịch vụ" class="glass-input w-full rounded-xl px-3.5 py-2 text-sm font-semibold" />
                  <input type="text" name="srv_short[]" value="<?= h($srv['shortDesc']) ?>" placeholder="Mô tả ngắn" class="glass-input w-full rounded-xl px-3.5 py-2 text-xs" />
                  <textarea name="srv_detail[]" rows="2" placeholder="Mô tả chi tiết" class="glass-input w-full rounded-xl px-3.5 py-2 text-xs resize-none"><?= h($srv['detailDesc']) ?></textarea>
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- Products -->
          <section class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-bold">Sản phẩm nổi bật</h2>
            <div class="space-y-3.5">
              <?php foreach (($data['products'] ?? []) as $prod): ?>
                <div class="p-4 rounded-2xl bg-white/55 border border-white/80 space-y-2.5">
                  <input type="text" name="prod_title[]" value="<?= h($prod['title']) ?>" placeholder="Tên sản phẩm" class="glass-input w-full rounded-xl px-3.5 py-2 text-sm font-semibold" />
                  <input type="text" name="prod_image[]" value="<?= h($prod['image']) ?>" placeholder="Link ảnh minh họa" class="glass-input w-full rounded-xl px-3.5 py-2 text-xs" />
                  <input type="text" name="prod_short[]" value="<?= h($prod['shortDesc']) ?>" placeholder="Mô tả ngắn" class="glass-input w-full rounded-xl px-3.5 py-2 text-xs" />
                  <textarea name="prod_detail[]" rows="2" placeholder="Mô tả chi tiết" class="glass-input w-full rounded-xl px-3.5 py-2 text-xs resize-none"><?= h($prod['detailDesc']) ?></textarea>
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <!-- Contacts -->
          <section class="glass-card rounded-3xl p-6 space-y-4">
            <h2 class="text-base font-bold">Thông tin liên hệ</h2>
            <div class="space-y-3">
              <?php foreach (($data['contacts'] ?? []) as $c): ?>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <input type="text" name="contact_label[]" value="<?= h($c['label']) ?>" placeholder="Nhãn" class="glass-input rounded-xl px-3.5 py-2.5 text-sm font-medium" />
                  <input type="text" name="contact_value[]" value="<?= h($c['value']) ?>" placeholder="Giá trị" class="glass-input sm:col-span-2 rounded-xl px-3.5 py-2.5 text-sm" />
                </div>
              <?php endforeach; ?>
            </div>
          </section>

          <button type="submit" class="w-full py-4 rounded-2xl text-sm font-bold text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 shadow-xl shadow-indigo-500/25 hover:opacity-95 transition-all active:scale-[0.99] cursor-pointer">
            Lưu tất cả thay đổi
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
