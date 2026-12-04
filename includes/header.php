<?php
/**
 * Shared page header: <head>, top strip and main navigation.
 *
 * Set these before including this file:
 *   $pageTitle       - text for the <title> tag (required)
 *   $pageDescription - meta description (optional)
 *   $activePage      - 'home' | 'about' | 'services' | 'gallery' | 'contact'
 *   $extraCss        - array of additional stylesheets (optional)
 */
$pageDescription = $pageDescription ?? '';
$activePage = $activePage ?? '';
$extraCss = $extraCss ?? [];

$navLinks = [
    'home'     => ['index.php', 'Home'],
    'about'    => ['about.php', 'About Us'],
    'services' => ['services.php', 'Services'],
    'gallery'  => ['gallery.php', 'Gallery'],
    'contact'  => ['contact.php', 'Contact Us'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?></title>
<?php if ($pageDescription !== ''): ?>
<meta name="description" content="<?= $pageDescription ?>">
<?php endif; ?>
<?php $assetVer = fn($f) => @filemtime(__DIR__ . '/../' . $f) ?: '1'; ?>
<link rel="stylesheet" href="css/style.css?v=<?= $assetVer('css/style.css') ?>">
<?php foreach ($extraCss as $css): ?>
<link rel="stylesheet" href="<?= htmlspecialchars($css) ?>?v=<?= $assetVer($css) ?>">
<?php endforeach; ?>
</head>
<body>
<div class="topstrip"><div class="container">
  <span>✉ <a href="mailto:prashanthhomesolutions@gmail.com">prashanthhomesolutions02@gmail.com</a></span>
  <span>📞 <a href="tel:+918892533841">8892533841</a></span>
</div></div>

<header><div class="container nav">
  <a href="index.php" class="brand">
    <svg viewBox="0 0 64 64"><rect x="26" y="10" width="12" height="46" fill="#1F3FA8"/><rect x="38" y="22" width="12" height="34" fill="#2f57d6"/><rect x="14" y="30" width="12" height="26" fill="#1F3FA8"/><path d="M6 44a26 26 0 0 1 40-22" fill="none" stroke="#F7941D" stroke-width="5" stroke-linecap="round"/></svg>
    <span><b>Prashanth Home Solutions</b><small>Quality is our 1st priority</small></span>
  </a>
  <button class="menu-btn" aria-label="Menu">☰</button>
  <nav><ul>
<?php foreach ($navLinks as $key => [$href, $label]):
    $classes = [];
    if ($key === $activePage) $classes[] = 'active';
    if ($key === 'contact') $classes[] = 'cta';
    $classAttr = $classes ? ' class="' . implode(' ', $classes) . '"' : '';
?>
    <li><a<?= $classAttr ?> href="<?= $href ?>"><?= $label ?></a></li>
<?php endforeach; ?>
  </ul></nav>
</div></header>
