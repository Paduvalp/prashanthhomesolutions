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
require_once __DIR__ . '/site.php';
$site = settings();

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
<?php if ($site['logo'] !== ''): ?>
<link rel="icon" href="<?= e($site['logo']) ?>">
<?php endif; ?>
<link rel="stylesheet" href="css/style.css?v=<?= $assetVer('css/style.css') ?>">
<?php foreach ($extraCss as $css): ?>
<link rel="stylesheet" href="<?= htmlspecialchars($css) ?>?v=<?= $assetVer($css) ?>">
<?php endforeach; ?>
</head>
<body>
<div class="topstrip"><div class="container">
  <span>✉ <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></span>
  <span>📞 <a href="<?= e(tel_link($site['phone'])) ?>"><?= e($site['phone']) ?></a></span>
</div></div>

<header><div class="container nav">
  <a href="index.php" class="brand">
<?php if ($site['logo'] !== ''): ?>
    <img class="brand-logo" src="<?= e($site['logo']) ?>" alt="<?= e($site['business_name']) ?> logo">
<?php else: ?>
    <?= default_logo_svg() ?>
<?php endif; ?>
    <span><b><?= e($site['business_name']) ?></b><small><?= e($site['tagline']) ?></small></span>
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
