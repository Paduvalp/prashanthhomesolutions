<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = post('action');
    $id     = post('id');

    switch ($action) {
        case 'save':
            $existing = $id !== '' ? service($id) : null;
            $service = [
                'id'          => $existing ? $id : new_id(),
                'icon'        => mb_substr(post('icon'), 0, 8),
                'title'       => mb_substr(post('title'), 0, 100),
                'description' => mb_substr(post('description'), 0, 500),
                'points'      => array_values(array_filter(array_map('trim', explode("\n", mb_substr(post('points'), 0, 2000))), 'strlen')),
                'image'       => $existing['image'] ?? '',
            ];
            $back = 'services.php?edit=' . rawurlencode($existing ? $id : 'new');
            if ($service['title'] === '') {
                flash('error', 'Please enter a service name.');
                redirect($back);
            }

            $oldImage = $service['image'];
            $upload = uploaded_files('image');
            if ($upload) {
                try {
                    $service['image'] = save_uploaded_image($upload[0], 'services');
                } catch (RuntimeException $ex) {
                    flash('error', 'The image "' . $upload[0]['name'] . '" ' . $ex->getMessage() . '.');
                    redirect($back);
                }
            } elseif (post('remove_image') === '1') {
                $service['image'] = '';
            }

            save_service($service);
            if ($oldImage !== '' && $oldImage !== $service['image']) {
                delete_uploaded_image($oldImage);
            }
            flash('ok', '"' . $service['title'] . '" saved.');
            break;

        case 'up':
        case 'down':
            move_row('services', $id, $action === 'up' ? -1 : 1);
            break;

        case 'delete':
            $removed = service($id);
            if ($removed) {
                delete_service($id);
                delete_uploaded_image($removed['image']);
                flash('ok', 'Service deleted.');
            }
            break;
    }
    redirect('services.php');
}

$items = services();

// Which service is being edited: ?edit=<id>, or ?edit=new for a new one.
$editId = $_GET['edit'] ?? '';
$editing = null;
if ($editId === 'new') {
    $editing = ['id' => '', 'icon' => '', 'title' => '', 'description' => '', 'points' => [], 'image' => ''];
} elseif (is_string($editId) && $editId !== '') {
    foreach ($items as $item) {
        if ($item['id'] === $editId) {
            $editing = $item;
        }
    }
}

admin_header('Services', 'services');

if ($editing !== null): ?>
<section class="panel">
  <h2><?= $editing['id'] === '' ? 'Add Service' : 'Edit Service' ?></h2>
  <form class="form-grid" method="post" action="services.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= e($editing['id']) ?>">
    <div class="icon-field">
      <label for="icon">Icon <span class="muted">(an emoji)</span></label>
      <input id="icon" name="icon" maxlength="8" value="<?= e($editing['icon']) ?>" placeholder="🛠️">
    </div>
    <div>
      <label for="title">Service name</label>
      <input id="title" name="title" maxlength="100" required value="<?= e($editing['title']) ?>">
    </div>
    <div class="full">
      <label for="description">Short description</label>
      <textarea id="description" name="description" maxlength="500" rows="2"><?= e($editing['description']) ?></textarea>
    </div>
    <div class="full">
      <label for="points">Bullet points <span class="muted">(one per line)</span></label>
      <textarea id="points" name="points" rows="4"><?= e(implode("\n", $editing['points'])) ?></textarea>
    </div>
    <div class="full">
      <label for="image">Photo <span class="muted">(optional, JPG, PNG or WebP up to 8 MB; shown at the top of the service card)</span></label>
<?php if (!empty($editing['image'])): ?>
      <div class="current-image">
        <img src="../<?= e($editing['image']) ?>" alt="">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove this photo</label>
      </div>
<?php endif; ?>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
<?php if (!empty($editing['image'])): ?>
      <small class="help">Choosing a new photo replaces the current one.</small>
<?php endif; ?>
    </div>
    <div class="full row-btns">
      <button class="btn primary" type="submit">Save Service</button>
      <a class="btn" href="services.php">Cancel</a>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2>Services <span class="muted">(<?= count($items) ?>, shown on the Services page in this order)</span></h2>
    <a class="btn primary" href="services.php?edit=new">➕ Add Service</a>
  </div>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th></th><th>Service</th><th>Details</th><th class="nowrap">Actions</th></tr></thead>
    <tbody>
<?php foreach ($items as $n => $item): ?>
      <tr>
        <td class="emoji"><?php if (!empty($item['image'])): ?><img class="thumb" src="../<?= e($item['image']) ?>" alt=""><?php else: ?><?= e($item['icon']) ?><?php endif; ?></td>
        <td><b><?= e($item['title']) ?></b><br><span class="muted"><?= e($item['description']) ?></span></td>
        <td><?php if ($item['points']): ?><ul class="points"><?php foreach ($item['points'] as $point): ?><li><?= e($point) ?></li><?php endforeach; ?></ul><?php endif; ?></td>
        <td class="nowrap">
          <form method="post" class="row-btns">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($item['id']) ?>">
            <a class="btn small primary" href="services.php?edit=<?= e(rawurlencode($item['id'])) ?>">Edit</a>
            <button class="btn small" name="action" value="up" type="submit" title="Move up"<?= $n === 0 ? ' disabled' : '' ?>>↑</button>
            <button class="btn small" name="action" value="down" type="submit" title="Move down"<?= $n === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
            <button class="btn small danger" name="action" value="delete" type="submit" onclick="return confirm('Delete this service?')">Delete</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php admin_footer(); ?>
