<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

$categories = gallery_categories();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action   = post('action');
    $id       = post('id');
    $category = post('category');
    $caption  = mb_substr(post('caption'), 0, 120);

    if (in_array($action, ['upload', 'update'], true) && !isset($categories[$category])) {
        flash('error', 'Please choose a category.');
        redirect('gallery.php');
    }

    switch ($action) {
        case 'upload':
            $files = uploaded_files('photos');
            $added = [];
            foreach ($files as $file) {
                try {
                    $added[] = save_uploaded_image($file, 'gallery');
                } catch (RuntimeException $ex) {
                    flash('error', '"' . $file['name'] . '" ' . $ex->getMessage() . '.');
                }
            }
            // Each new photo goes to the top, so add them last-first to keep the chosen order.
            foreach (array_reverse($added) as $image) {
                add_gallery_item($image, $caption, $category);
            }
            if ($added) {
                flash('ok', count($added) . ' photo(s) added to the gallery.');
            } elseif (!$files) {
                flash('error', 'Please choose at least one photo.');
            }
            break;

        case 'update':
            update_gallery_item($id, $caption, $category);
            flash('ok', 'Photo details saved.');
            break;

        case 'up':
        case 'down':
            move_row('gallery', $id, $action === 'up' ? -1 : 1);
            break;

        case 'delete':
            $removed = gallery_item($id);
            if ($removed) {
                delete_gallery_item($id);
                if (!gallery_image_in_use($removed['image'])) {
                    delete_uploaded_image($removed['image']);
                }
                flash('ok', 'Photo removed from the gallery.');
            }
            break;
    }
    redirect('gallery.php' . (in_array($action, ['up', 'down', 'update'], true) ? '#p-' . rawurlencode($id) : ''));
}

$items = gallery();
admin_header('Gallery', 'gallery');
?>
<section class="panel" id="upload">
  <h2>Upload Photos</h2>
  <form class="form-grid" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="upload">
    <div class="full">
      <label for="photos">Photos <span class="muted">(JPG, PNG or WebP, up to 8 MB each, you can pick several)</span></label>
      <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required>
    </div>
    <div>
      <label for="up-category">Category</label>
      <select id="up-category" name="category" required>
<?php foreach ($categories as $key => $label): ?>
        <option value="<?= e($key) ?>"><?= e($label) ?></option>
<?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="up-caption">Caption</label>
      <input id="up-caption" name="caption" maxlength="120" placeholder="e.g. Modular kitchen, Whitefield">
    </div>
    <div class="full"><button class="btn primary" type="submit">Upload</button></div>
  </form>
</section>

<section class="panel">
  <h2>Gallery Photos <span class="muted">(<?= count($items) ?>, shown on the website in this order)</span></h2>
<?php if (!$items): ?>
  <p class="muted">No photos yet.</p>
<?php endif; ?>
  <div class="photo-grid">
<?php foreach ($items as $n => $item): ?>
    <div class="photo-card" id="p-<?= e($item['id']) ?>">
      <a href="../<?= e($item['image']) ?>" target="_blank" rel="noopener"><img src="../<?= e($item['image']) ?>" alt="<?= e($item['caption']) ?>" loading="lazy"></a>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($item['id']) ?>">
        <input name="caption" maxlength="120" value="<?= e($item['caption']) ?>" placeholder="Caption" aria-label="Caption">
        <select name="category" aria-label="Category">
<?php foreach ($categories as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $key === $item['category'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
        <div class="row-btns">
          <button class="btn small primary" name="action" value="update" type="submit">Save</button>
          <button class="btn small" name="action" value="up" type="submit" title="Move earlier"<?= $n === 0 ? ' disabled' : '' ?>>↑</button>
          <button class="btn small" name="action" value="down" type="submit" title="Move later"<?= $n === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
          <button class="btn small danger" name="action" value="delete" type="submit" onclick="return confirm('Remove this photo from the gallery?')">Delete</button>
        </div>
      </form>
    </div>
<?php endforeach; ?>
  </div>
</section>
<?php admin_footer(); ?>
