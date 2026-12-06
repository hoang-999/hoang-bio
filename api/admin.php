<?php
session_start();
require_once __DIR__ . '/db.php';

$adminPass = getenv('ADMIN_PASSWORD') ?: '';

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($adminPass !== '' && hash_equals($adminPass, $_POST['password'])) {
        $_SESSION['bio_admin_logged_in'] = true;
        header('Location: admin.php');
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
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin — Quản trị Bio <?= h($data['brandName'] ?? 'Hoàng') ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body { font-family: 'Inter', sans-serif; background: #eef2ff; color: #0f172a; }
    .glass {
      background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(20px) saturate(160%);
      border: 1px solid rgba(255, 255, 255, 0.8);
      box-shadow: 0 12px 36px -10px rgba(59, 130, 246, 0.15);
    }
  </style>
</head>
<body class="min-h-screen py-8 px-4">
  <?php if (!$isLoggedIn): ?>
    <div class="max-w-sm mx-auto mt-20 glass rounded-3xl p-7 space-y-5">
      <div class="text-center">
        <h1 class="text-xl font-bold">Quản trị Bio</h1>
        <p class="text-xs text-slate-500 mt-1">Đăng nhập để chỉnh sửa nội dung</p>
      </div>
      <?php if ($loginError): ?>
        <div class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-xl p-3"><?= h($loginError) ?></div>
      <?php endif; ?>
      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold mb-1.5">Mật khẩu quản trị</label>
          <input type="password" name="password" required class="w-full rounded-xl px-3.5 py-2.5 text-sm bg-white/80 border border-slate-300 outline-none focus:border-indigo-500" />
        </div>
        <button type="submit" class="w-full py-3 rounded-2xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:opacity-95 cursor-pointer">
          Đăng nhập
        </button>
      </form>
      <div class="text-center">
        <a href="index.php" class="text-xs text-indigo-600 hover:underline">← Quay lại trang Bio</a>
      </div>
    </div>
  <?php else: ?>
    <div class="max-w-3xl mx-auto space-y-6">
      <div class="glass rounded-3xl p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-lg font-bold">Trang quản trị Bio</h1>
          <p class="text-xs text-slate-500">Chỉnh sửa nội dung và lưu trực tiếp</p>
        </div>
        <div class="flex items-center gap-2">
          <form method="POST" onsubmit="return confirm('Nạp lại toàn bộ dữ liệu mặc định từ data.json vào Database?');" class="inline">
            <input type="hidden" name="action" value="reset_default" />
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 cursor-pointer">Nạp lại từ data.json</button>
          </form>
          <a href="index.php" target="_blank" class="px-4 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-200 hover:bg-slate-50">Xem trang Bio</a>
          <a href="admin.php?logout=1" class="px-4 py-2 rounded-xl text-xs font-semibold text-red-600 bg-red-50 border border-red-200 hover:bg-red-100">Đăng xuất</a>
        </div>
      </div>

      <?php if ($saveMessage): ?>
        <div class="rounded-2xl p-4 text-sm font-medium text-emerald-800 bg-emerald-50 border border-emerald-200"><?= h($saveMessage) ?></div>
      <?php endif; ?>
      <?php if ($saveError): ?>
        <div class="rounded-2xl p-4 text-sm font-medium text-red-800 bg-red-50 border border-red-200"><?= h($saveError) ?></div>
      <?php endif; ?>

      <form method="POST" class="space-y-6">
        <input type="hidden" name="action" value="save" />

        <div class="glass rounded-3xl p-6 space-y-4">
          <h2 class="text-base font-bold">Thông tin chung</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold mb-1">Tên thương hiệu</label>
              <input type="text" name="brandName" value="<?= h($data['brandName'] ?? '') ?>" class="w-full rounded-xl px-3.5 py-2 text-sm bg-white/80 border border-slate-300" />
            </div>
            <div>
              <label class="block text-xs font-semibold mb-1">Link nhạc nền</label>
              <input type="text" name="musicUrl" value="<?= h($data['musicUrl'] ?? '') ?>" class="w-full rounded-xl px-3.5 py-2 text-sm bg-white/80 border border-slate-300" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Link ảnh Avatar</label>
            <input type="text" name="avatar" value="<?= h($data['avatar'] ?? '') ?>" class="w-full rounded-xl px-3.5 py-2 text-sm bg-white/80 border border-slate-300" />
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Giới thiệu ngắn</label>
            <textarea name="bio" rows="3" class="w-full rounded-xl px-3.5 py-2 text-sm bg-white/80 border border-slate-300"><?= h($data['bio'] ?? '') ?></textarea>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1">Footer bản quyền</label>
            <input type="text" name="footerText" value="<?= h($data['footerText'] ?? '') ?>" class="w-full rounded-xl px-3.5 py-2 text-sm bg-white/80 border border-slate-300" />
          </div>
        </div>

        <div class="glass rounded-3xl p-6 space-y-4">
          <h2 class="text-base font-bold">Mạng xã hội</h2>
          <?php foreach (($data['socials'] ?? []) as $s): ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <input type="text" name="social_name[]" value="<?= h($s['name']) ?>" placeholder="Tên (Facebook, Zalo...)" class="rounded-xl px-3 py-2 text-sm bg-white/80 border border-slate-300" />
              <input type="text" name="social_url[]" value="<?= h($s['url']) ?>" placeholder="Link URL" class="sm:col-span-2 rounded-xl px-3 py-2 text-sm bg-white/80 border border-slate-300" />
            </div>
          <?php endforeach; ?>
        </div>

        <div class="glass rounded-3xl p-6 space-y-4">
          <h2 class="text-base font-bold">Dịch vụ cung cấp</h2>
          <?php foreach (($data['services'] ?? []) as $srv): ?>
            <div class="p-4 rounded-2xl bg-white/60 border border-slate-200 space-y-2.5">
              <input type="text" name="srv_title[]" value="<?= h($srv['title']) ?>" placeholder="Tên dịch vụ" class="w-full rounded-xl px-3 py-2 text-sm font-semibold bg-white border border-slate-300" />
              <input type="text" name="srv_short[]" value="<?= h($srv['shortDesc']) ?>" placeholder="Mô tả ngắn" class="w-full rounded-xl px-3 py-2 text-xs bg-white border border-slate-300" />
              <textarea name="srv_detail[]" rows="2" placeholder="Mô tả chi tiết" class="w-full rounded-xl px-3 py-2 text-xs bg-white border border-slate-300"><?= h($srv['detailDesc']) ?></textarea>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="glass rounded-3xl p-6 space-y-4">
          <h2 class="text-base font-bold">Sản phẩm nổi bật</h2>
          <?php foreach (($data['products'] ?? []) as $prod): ?>
            <div class="p-4 rounded-2xl bg-white/60 border border-slate-200 space-y-2.5">
              <input type="text" name="prod_title[]" value="<?= h($prod['title']) ?>" placeholder="Tên sản phẩm" class="w-full rounded-xl px-3 py-2 text-sm font-semibold bg-white border border-slate-300" />
              <input type="text" name="prod_image[]" value="<?= h($prod['image']) ?>" placeholder="Link ảnh minh họa" class="w-full rounded-xl px-3 py-2 text-xs bg-white border border-slate-300" />
              <input type="text" name="prod_short[]" value="<?= h($prod['shortDesc']) ?>" placeholder="Mô tả ngắn" class="w-full rounded-xl px-3 py-2 text-xs bg-white border border-slate-300" />
              <textarea name="prod_detail[]" rows="2" placeholder="Mô tả chi tiết" class="w-full rounded-xl px-3 py-2 text-xs bg-white border border-slate-300"><?= h($prod['detailDesc']) ?></textarea>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="glass rounded-3xl p-6 space-y-4">
          <h2 class="text-base font-bold">Thông tin liên hệ</h2>
          <?php foreach (($data['contacts'] ?? []) as $c): ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <input type="text" name="contact_label[]" value="<?= h($c['label']) ?>" placeholder="Nhãn" class="rounded-xl px-3 py-2 text-sm bg-white/80 border border-slate-300" />
              <input type="text" name="contact_value[]" value="<?= h($c['value']) ?>" placeholder="Giá trị" class="sm:col-span-2 rounded-xl px-3 py-2 text-sm bg-white/80 border border-slate-300" />
            </div>
          <?php endforeach; ?>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-2xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 shadow-lg shadow-indigo-500/25 hover:opacity-95 cursor-pointer">
          Lưu tất cả thay đổi
        </button>
      </form>
    </div>
  <?php endif; ?>
</body>
</html>
