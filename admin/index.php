<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

$gallery   = gallery();
$services  = services();
$counts    = enquiry_counts();
$enquiries = recent_enquiries(8);

$thisWeek = $counts['week'];
$newCount = $counts['new'];

$categories = gallery_categories();
$perCategory = array_fill_keys(array_keys($categories), 0);
foreach ($gallery as $item) {
    if (isset($perCategory[$item['category']])) {
        $perCategory[$item['category']]++;
    }
}

admin_header('Dashboard', 'dashboard');
?>
<div class="stats">
  <a class="stat" href="gallery.php"><b><?= count($gallery) ?></b><span>Gallery photos</span></a>
  <a class="stat" href="services.php"><b><?= count($services) ?></b><span>Services</span></a>
  <a class="stat<?= $newCount ? ' alert-stat' : '' ?>" href="enquiries.php?status=new"><b><?= $newCount ?></b><span>New contact requests</span></a>
  <a class="stat" href="enquiries.php"><b><?= $thisWeek ?></b><span>Requests this week (<?= $counts['all'] ?> total)</span></a>
</div>

<div class="cols">
  <section class="panel">
    <h2>Quick Actions</h2>
    <div class="quick">
      <a class="btn primary" href="gallery.php#upload">➕ Upload Photos</a>
      <a class="btn" href="services.php?edit=new">➕ Add Service</a>
      <a class="btn" href="reviews.php?edit=new">⭐ Add Review</a>
      <a class="btn" href="enquiries.php?status=new">📩 New Requests</a>
      <a class="btn" href="settings.php">⚙️ Website Settings</a>
      <a class="btn" href="../index.php" target="_blank" rel="noopener">🌐 View Website</a>
    </div>
  </section>
  <section class="panel">
    <h2>Photos by Category</h2>
    <table class="table">
<?php foreach ($categories as $key => $label): ?>
      <tr><td><?= e($label) ?></td><td class="num"><?= $perCategory[$key] ?></td></tr>
<?php endforeach; ?>
    </table>
  </section>
</div>

<section class="panel">
  <div class="panel-head"><h2>Latest Contact Requests</h2><a class="btn small" href="enquiries.php">View all →</a></div>
<?php if (!$enquiries): ?>
  <p class="muted">No contact requests yet. Requests sent from the website's forms will appear here.</p>
<?php else: ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th class="hide-sm">Date</th><th>Name</th><th>Phone</th><th class="hide-sm">Service</th><th>Status</th></tr></thead>
    <tbody>
<?php foreach ($enquiries as $q): ?>
      <tr>
        <td class="nowrap hide-sm"><?= e(date('d M, g:i a', strtotime($q['time']))) ?></td>
        <td><a href="enquiries.php#q-<?= e($q['id']) ?>"><b><?= e($q['name']) ?></b></a></td>
        <td class="nowrap"><a href="<?= e(tel_link($q['phone'])) ?>"><?= e($q['phone']) ?></a></td>
        <td class="hide-sm"><?= e($q['service']) ?></td>
        <td><span class="badge <?= e($q['status']) ?>"><?= e(enquiry_statuses()[$q['status']] ?? $q['status']) ?></span></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
</section>
<?php admin_footer(); ?>
