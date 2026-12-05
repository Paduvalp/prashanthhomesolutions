<?php
$pageTitle = 'Services | Prashanth Home Solutions';
$activePage = 'services';
include __DIR__ . '/includes/header.php';
?>

<section class="banner banner-services"><div class="container">
  <h1>Our <span>Services</span></h1>
  <p>Everything your home needs, under one roof</p>
</div></section>

<section class="section">
  <div class="container">
    <div class="section-title"><h2>What We <span>Do</span></h2><div class="bar"></div></div>
    <div class="grid g3">
<?php foreach (services() as $service): ?>
      <div class="card<?= !empty($service['image']) ? ' has-img' : '' ?>"><?php if (!empty($service['image'])): ?><div class="card-img"><img src="<?= e($service['image']) ?>" alt="<?= e($service['title']) ?>" loading="lazy"></div><?php endif; ?><?php if ($service['icon'] !== ''): ?><div class="icon"><?= e($service['icon']) ?></div><?php endif; ?><h3><?= e($service['title']) ?></h3><p><?= e($service['description']) ?></p><?php if ($service['points']): ?><ul><?php foreach ($service['points'] as $point): ?><li><?= e($point) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
