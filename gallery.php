<?php
$pageTitle = 'Gallery | Prashanth Home Solutions';
$activePage = 'gallery';
include __DIR__ . '/includes/header.php';
?>

<section class="banner banner-gallery"><div class="container">
  <h1>Our <span>Gallery</span></h1>
  <p>Our work, our pride</p>
</div></section>

<section class="section">
  <div class="container">
    <div class="filters">
      <button class="on" data-f="all">All</button>
<?php foreach (gallery_categories() as $key => $label): ?>
      <button data-f="<?= e($key) ?>"><?= e($label) ?></button>
<?php endforeach; ?>
    </div>

    <div class="gallery">
<?php foreach (gallery() as $item): ?>
      <div class="tile" data-c="<?= e($item['category']) ?>"><img src="<?= e($item['image']) ?>" alt="<?= e($item['caption']) ?>" loading="lazy"><div class="cap"><?= e($item['caption']) ?></div></div>
<?php endforeach; ?>
    </div>
    <p class="note">Tap any photo to enlarge.</p>
  </div>
</section>

<div class="lightbox"><div></div><p></p></div>

<?php include __DIR__ . '/includes/footer.php'; ?>
