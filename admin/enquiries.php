<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

const PER_PAGE = 20;

$statuses = enquiry_statuses();
$sources  = ['contact' => 'Contact Us page', 'home' => 'Home page quote form', '' => 'Website form'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();
    $id = post('id');

    switch (post('action')) {
        case 'update':
            $status = post('status');
            if (isset($statuses[$status])) {
                update_enquiry($id, $status, mb_substr(post('note'), 0, 1000));
                flash('ok', 'Enquiry updated.');
            }
            break;

        case 'delete':
            delete_enquiry($id);
            flash('ok', 'Enquiry deleted.');
            break;
    }
    // back to the same filtered view
    $back = post('back');
    redirect(preg_match('#^enquiries\.php(\?[^\s]*)?$#', $back) ? $back : 'enquiries.php');
}

/* ------------------------------------------------------------ filtering */

$filter = $_GET['status'] ?? 'all';
$filter = is_string($filter) && isset($statuses[$filter]) ? $filter : 'all';
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';

$counts = enquiry_counts();
$total  = count_enquiries($filter, $search);

/* ----------------------------------------------------------- CSV export */

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads it as UTF-8
    // Stop spreadsheet apps treating visitor text as a formula.
    $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    fputcsv($out, ['Date', 'Name', 'Phone', 'Service', 'Message', 'Status', 'Note', 'Form']);
    foreach (find_enquiries($filter, $search) as $q) {
        fputcsv($out, array_map($safe, [
            date('d-m-Y H:i', strtotime($q['time'])), $q['name'], $q['phone'], $q['service'],
            $q['message'], $statuses[$q['status']] ?? $q['status'], $q['note'], $sources[$q['source']] ?? '',
        ]));
    }
    exit;
}

/* ----------------------------------------------------------- pagination */

$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$shown = find_enquiries($filter, $search, PER_PAGE, ($page - 1) * PER_PAGE);

/** Link to this page with some query parameters changed. */
function enquiries_url(array $change): string
{
    global $filter, $search, $page;
    $params = array_merge(['status' => $filter, 'q' => $search, 'page' => $page], $change);
    $params = array_filter($params, fn($v, $k) => !($k === 'status' && $v === 'all') && $v !== '' && !($k === 'page' && (int) $v === 1), ARRAY_FILTER_USE_BOTH);
    return 'enquiries.php' . ($params ? '?' . http_build_query($params) : '');
}

$here = enquiries_url([]);

admin_header('Contact Requests', 'enquiries');
?>
<section class="panel">
  <div class="filter-bar">
    <div class="tabs">
      <a href="<?= e(enquiries_url(['status' => 'all', 'page' => 1])) ?>"<?= $filter === 'all' ? ' class="on"' : '' ?>>All <span><?= $counts['all'] ?></span></a>
<?php foreach ($statuses as $key => $label): ?>
      <a href="<?= e(enquiries_url(['status' => $key, 'page' => 1])) ?>"<?= $filter === $key ? ' class="on"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?></span></a>
<?php endforeach; ?>
    </div>
    <form class="search" method="get" action="enquiries.php">
<?php if ($filter !== 'all'): ?>
      <input type="hidden" name="status" value="<?= e($filter) ?>">
<?php endif; ?>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, phone, message…" aria-label="Search enquiries">
      <button class="btn" type="submit">Search</button>
<?php if ($search !== ''): ?>
      <a class="btn" href="<?= e(enquiries_url(['q' => '', 'page' => 1])) ?>">Clear</a>
<?php endif; ?>
    </form>
  </div>

  <div class="panel-head">
    <p class="muted"><?= $total ?> request(s)<?= $search !== '' ? ' matching "' . e($search) . '"' : '' ?></p>
<?php if ($total): ?>
    <a class="btn small" href="<?= e(enquiries_url(['export' => 'csv', 'page' => 1])) ?>">⬇ Download CSV</a>
<?php endif; ?>
  </div>

<?php if (!$shown): ?>
  <p class="empty"><?= $counts['all'] ? 'No requests match this filter.' : 'No contact requests yet. Requests sent from the website\'s Contact Us page and home page quote form will appear here.' ?></p>
<?php endif; ?>

  <div class="enquiry-list">
<?php foreach ($shown as $q):
    $wa = 'https://wa.me/' . (strlen($d = preg_replace('/\D/', '', $q['phone'])) === 10 ? '91' . $d : $d);
?>
    <article class="enquiry status-<?= e($q['status']) ?>" id="q-<?= e($q['id']) ?>">
      <header>
        <div>
          <h3><?= e($q['name']) ?> <span class="badge <?= e($q['status']) ?>"><?= e($statuses[$q['status']] ?? $q['status']) ?></span></h3>
          <p class="muted small"><?= e(date('d M Y, g:i a', strtotime($q['time']))) ?> · <?= e($sources[$q['source']] ?? 'Website form') ?></p>
        </div>
        <div class="row-btns">
          <a class="btn small" href="<?= e(tel_link($q['phone'])) ?>">📞 <?= e($q['phone']) ?></a>
          <a class="btn small wa-btn" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= whatsapp_icon() ?> WhatsApp</a>
        </div>
      </header>
      <p><b>Service:</b> <?= e($q['service']) ?></p>
      <p class="message"><?= $q['message'] !== '' ? nl2br(e($q['message'])) : '<span class="muted">(no message)</span>' ?></p>
      <form method="post" class="enquiry-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($q['id']) ?>">
        <input type="hidden" name="back" value="<?= e($here) ?>">
        <select name="status" aria-label="Status">
<?php foreach ($statuses as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $key === $q['status'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
        </select>
        <input name="note" maxlength="1000" value="<?= e($q['note']) ?>" placeholder="Private note (e.g. site visit on Monday)" aria-label="Note">
        <button class="btn small primary" name="action" value="update" type="submit">Save</button>
        <button class="btn small danger" name="action" value="delete" type="submit" onclick="return confirm('Delete this request?')">Delete</button>
      </form>
    </article>
<?php endforeach; ?>
  </div>

<?php if ($pages > 1): ?>
  <nav class="pager">
<?php if ($page > 1): ?><a class="btn small" href="<?= e(enquiries_url(['page' => $page - 1])) ?>">← Newer</a><?php endif; ?>
    <span class="muted">Page <?= $page ?> of <?= $pages ?></span>
<?php if ($page < $pages): ?><a class="btn small" href="<?= e(enquiries_url(['page' => $page + 1])) ?>">Older →</a><?php endif; ?>
  </nav>
<?php endif; ?>
</section>
<?php admin_footer(); ?>
