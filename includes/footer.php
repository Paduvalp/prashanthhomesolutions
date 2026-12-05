<?php
/**
 * Shared page footer: site footer, floating call/WhatsApp buttons and scripts.
 */
require_once __DIR__ . '/site.php';
$site = settings();
?>
<footer><div class="container foot">
  <div><h4><?= e($site['business_name']) ?></h4><p><?= e($site['footer_about']) ?></p></div>
  <div><h4>Quick Links</h4><ul><li><a href="index.php">Home</a></li><li><a href="about.php">About Us</a></li><li><a href="services.php">Services</a></li><li><a href="gallery.php">Gallery</a></li><li><a href="contact.php">Contact Us</a></li></ul></div>
  <div><h4>Services</h4><ul><li>Kitchen Renovation</li><li>Bathroom Renovation/Remodelling</li><li>Interior &amp; Painting</li><li>Home Renovation</li></ul></div>
  <div><h4>Get In Touch</h4><ul><?php if ($site['proprietor'] !== ''): ?><li>Prop: <?= e($site['proprietor']) ?></li><?php endif; ?><li><a href="<?= e(tel_link($site['phone'])) ?>"><?= e($site['phone']) ?></a></li><li><a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></li></ul></div>
</div><div class="copy">© <?= date('Y') ?> <?= e($site['business_name']) ?>. All rights reserved. Designed and Developed by KPNT Tech Pvt Ltd.</div></footer>

<div class="float">
  <a class="wa" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" title="Chat on WhatsApp"><?= whatsapp_icon() ?></a>
  <a class="call" href="<?= e(tel_link($site['phone'])) ?>" aria-label="Call" title="Call us">✆</a>
</div>
<script src="js/script.js?v=<?= @filemtime(__DIR__ . '/../js/script.js') ?: '1' ?>"></script>
</body>
</html>
