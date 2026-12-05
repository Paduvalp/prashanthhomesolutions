<?php
/**
 * Admin page shell: admin_header('Title', 'dashboard') ... admin_footer().
 */

function admin_header(string $title, string $active): void
{
    $nav = [
        'dashboard' => ['index.php', 'Dashboard', '📊'],
        'enquiries' => ['enquiries.php', 'Contact Requests', '📩'],
        'gallery'   => ['gallery.php', 'Gallery', '🖼️'],
        'services'  => ['services.php', 'Services', '🧰'],
        'reviews'   => ['reviews.php', 'Reviews', '⭐'],
        'settings'  => ['settings.php', 'Website Settings', '⚙️'],
    ];
    $site = settings();
    $newRequests = enquiry_counts()['new'];
    $css  = 'admin.css?v=' . (@filemtime(__DIR__ . '/../admin.css') ?: '1');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> | Admin | <?= e($site['business_name']) ?></title>
<link rel="stylesheet" href="<?= e($css) ?>">
</head>
<body class="admin">
<aside class="side">
  <div class="side-brand"><?php if ($site['logo'] !== ''): ?><img src="../<?= e($site['logo']) ?>" alt=""><?php endif; ?><b><?= e($site['business_name']) ?></b><small>Admin Panel</small></div>
  <button class="side-toggle" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">☰</button>
  <nav>
<?php foreach ($nav as $key => [$href, $label, $icon]): ?>
    <a href="<?= $href ?>"<?= $key === $active ? ' class="on"' : '' ?>><span><?= $icon ?></span><?= e($label) ?><?php if ($key === 'enquiries' && $newRequests): ?><em class="count" title="New requests"><?= $newRequests ?></em><?php endif; ?></a>
<?php endforeach; ?>
    <a href="../index.php" target="_blank" rel="noopener"><span>🌐</span>View Website</a>
    <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit"><span>🚪</span>Logout</button></form>
  </nav>
</aside>
<main class="main">
  <div class="topbar"><h1><?= e($title) ?></h1><span class="who">Logged in as <b><?= e($_SESSION['admin'] ?? '') ?></b></span></div>
<?php foreach (take_flashes() as [$type, $message]): ?>
  <div class="alert <?= e($type) ?>"><?= e($message) ?></div>
<?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
</main>
</body>
</html>
<?php
}
