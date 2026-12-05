<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

const HOME_REVIEW_LIMIT = 6;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $action = post('action');
    $id     = post('id');

    switch ($action) {
        case 'save':
            $existing = $id !== '' ? review($id) : null;
            $date = post('date');
            $review = [
                'id'       => $existing ? $id : new_id(),
                'name'     => mb_substr(post('name'), 0, 80),
                'location' => mb_substr(post('location'), 0, 80),
                'rating'   => max(1, min(5, (int) post('rating'))),
                'text'     => mb_substr(post('text'), 0, 1200),
                'date'     => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $d) && checkdate((int) $d[2], (int) $d[3], (int) $d[1]) ? $date : '',
                'visible'  => post('visible') === '1',
                'photo'    => $existing['photo'] ?? '',
            ];
            $back = 'reviews.php?edit=' . rawurlencode($existing ? $id : 'new');
            if ($review['name'] === '' || $review['text'] === '') {
                flash('error', 'Please enter the customer name and the review.');
                $_SESSION['review_draft'] = $review;
                redirect($back);
            }

            $oldPhoto = $review['photo'];
            $upload = uploaded_files('photo');
            if ($upload) {
                try {
                    $review['photo'] = save_uploaded_image($upload[0], 'reviews');
                } catch (RuntimeException $ex) {
                    flash('error', 'The photo "' . $upload[0]['name'] . '" ' . $ex->getMessage() . '.');
                    $_SESSION['review_draft'] = $review;
                    redirect($back);
                }
            } elseif (post('remove_photo') === '1') {
                $review['photo'] = '';
            }

            save_review($review);
            if ($oldPhoto !== '' && $oldPhoto !== $review['photo']) {
                delete_uploaded_image($oldPhoto);
            }
            flash('ok', 'Review from ' . $review['name'] . ($existing ? ' saved.' : ' added.'));
            break;

        case 'toggle':
            if ($r = review($id)) {
                set_review_visible($id, !$r['visible']);
            }
            break;

        case 'up':
        case 'down':
            move_row('reviews', $id, $action === 'up' ? -1 : 1);
            break;

        case 'delete':
            $removed = review($id);
            if ($removed) {
                delete_review($id);
                delete_uploaded_image($removed['photo']);
                flash('ok', 'Review deleted.');
            }
            break;
    }
    redirect('reviews.php' . (in_array($action, ['up', 'down', 'toggle'], true) ? '#r-' . rawurlencode($id) : ''));
}

$items = reviews();

// Which review is being edited: ?edit=<id>, or ?edit=new for a new one.
$editId = $_GET['edit'] ?? '';
$editing = null;
if ($editId === 'new') {
    $editing = ['id' => '', 'name' => '', 'location' => '', 'rating' => 5, 'text' => '', 'date' => date('Y-m-d'), 'visible' => true, 'photo' => ''];
} elseif (is_string($editId) && $editId !== '') {
    foreach ($items as $item) {
        if ($item['id'] === $editId) {
            $editing = $item;
        }
    }
}
if ($editing !== null && isset($_SESSION['review_draft'])) {
    $editing = array_merge($editing, $_SESSION['review_draft'], ['photo' => $editing['photo']]);
}
unset($_SESSION['review_draft']);

$visibleCount = count(array_filter($items, fn($r) => $r['visible']));

admin_header('Reviews', 'reviews');

if ($editing !== null): ?>
<section class="panel">
  <h2><?= $editing['id'] === '' ? 'Add Review' : 'Edit Review' ?></h2>
  <form class="form-grid" method="post" action="reviews.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= e($editing['id']) ?>">
    <div>
      <label for="name">Customer name</label>
      <input id="name" name="name" maxlength="80" required value="<?= e($editing['name']) ?>" placeholder="e.g. Ravi Kumar">
    </div>
    <div>
      <label for="location">Area / project <span class="muted">(optional)</span></label>
      <input id="location" name="location" maxlength="80" value="<?= e($editing['location']) ?>" placeholder="e.g. Whitefield · Kitchen renovation">
    </div>
    <div>
      <span class="label">Rating</span>
      <div class="star-input" role="radiogroup" aria-label="Rating">
<?php for ($n = 5; $n >= 1; $n--): ?>
        <input type="radio" id="star<?= $n ?>" name="rating" value="<?= $n ?>"<?= (int) $editing['rating'] === $n ? ' checked' : '' ?>><label for="star<?= $n ?>" title="<?= $n ?> star<?= $n > 1 ? 's' : '' ?>">★</label>
<?php endfor; ?>
      </div>
    </div>
    <div>
      <label for="date">Review date <span class="muted">(optional)</span></label>
      <input id="date" name="date" type="date" value="<?= e($editing['date']) ?>">
    </div>
    <div class="full">
      <label for="text">Review</label>
      <textarea id="text" name="text" maxlength="1200" rows="5" required placeholder="What the customer said about your work"><?= e($editing['text']) ?></textarea>
    </div>
    <div class="full">
      <label for="photo">Customer photo <span class="muted">(optional, JPG, PNG or WebP; without one, their initials are shown)</span></label>
<?php if (!empty($editing['photo'])): ?>
      <div class="current-image">
        <img class="avatar-preview" src="../<?= e($editing['photo']) ?>" alt="">
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
      </div>
<?php endif; ?>
      <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="full">
      <label class="check"><input type="checkbox" name="visible" value="1"<?= $editing['visible'] ? ' checked' : '' ?>> Show this review on the website</label>
    </div>
    <div class="full row-btns">
      <button class="btn primary" type="submit">Save Review</button>
      <a class="btn" href="reviews.php">Cancel</a>
    </div>
  </form>
</section>
<?php endif; ?>

<section class="panel">
  <div class="panel-head">
    <h2>Customer Reviews <span class="muted">(<?= count($items) ?>)</span></h2>
    <a class="btn primary" href="reviews.php?edit=new">➕ Add Review</a>
  </div>
  <p class="muted small" style="margin-bottom:14px">The home page shows the first <?= HOME_REVIEW_LIMIT ?> reviews marked “Shown”, in this order. <?= $visibleCount ?> review(s) are shown at the moment.</p>
<?php if (!$items): ?>
  <p class="empty">No reviews yet. Click <b>Add Review</b> to add what a customer said. The “What Our Customers Say” section appears on the home page once at least one review is shown.</p>
<?php endif; ?>
  <div class="review-list">
<?php $shownSoFar = 0; foreach ($items as $n => $r):
    $onHome = $r['visible'] && ++$shownSoFar <= HOME_REVIEW_LIMIT; ?>
    <article class="review-admin<?= $r['visible'] ? '' : ' hidden-review' ?>" id="r-<?= e($r['id']) ?>">
      <div class="who">
<?php if ($r['photo'] !== ''): ?>
        <img class="avatar" src="../<?= e($r['photo']) ?>" alt="">
<?php else: ?>
        <span class="avatar"><?= e(initials($r['name'])) ?></span>
<?php endif; ?>
        <div>
          <b><?= e($r['name']) ?></b>
          <div class="muted small"><?= e($r['location']) ?><?= $r['location'] !== '' && $r['date'] !== '' ? ' · ' : '' ?><?= $r['date'] !== '' ? e(date('d M Y', strtotime($r['date']))) : '' ?></div>
          <div class="stars" aria-label="<?= (int) $r['rating'] ?> out of 5"><?= stars((int) $r['rating']) ?></div>
        </div>
        <span class="badge <?= $onHome ? 'closed' : ($r['visible'] ? 'contacted' : 'new') ?>"><?= $onHome ? 'On home page' : ($r['visible'] ? 'Shown (beyond first ' . HOME_REVIEW_LIMIT . ')' : 'Hidden') ?></span>
      </div>
      <p class="review-text"><?= nl2br(e($r['text'])) ?></p>
      <form method="post" class="row-btns">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($r['id']) ?>">
        <a class="btn small primary" href="reviews.php?edit=<?= e(rawurlencode($r['id'])) ?>">Edit</a>
        <button class="btn small" name="action" value="toggle" type="submit"><?= $r['visible'] ? 'Hide' : 'Show' ?></button>
        <button class="btn small" name="action" value="up" type="submit" title="Move up"<?= $n === 0 ? ' disabled' : '' ?>>↑</button>
        <button class="btn small" name="action" value="down" type="submit" title="Move down"<?= $n === count($items) - 1 ? ' disabled' : '' ?>>↓</button>
        <button class="btn small danger" name="action" value="delete" type="submit" onclick="return confirm('Delete this review?')">Delete</button>
      </form>
    </article>
<?php endforeach; ?>
  </div>
</section>
<?php admin_footer(); ?>
