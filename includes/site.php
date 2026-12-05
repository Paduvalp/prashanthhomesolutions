<?php
/**
 * Site data shared by the public pages and the admin panel.
 *
 * Website settings, services, gallery photos, reviews and enquiries are stored
 * in the MySQL database (see db.php and db-config.php). Uploaded images
 * (gallery, services, reviews, logo) are files in /uploads, which is not in
 * git, so a cPanel deployment never overwrites them.
 */

require_once __DIR__ . '/db.php';

const UPLOAD_ROOT = __DIR__ . '/../uploads'; // uploads/gallery, uploads/services, uploads/reviews, uploads/branding

date_default_timezone_set('Asia/Kolkata');

/** Escape text for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** A short random id for new items. */
function new_id(): string
{
    return bin2hex(random_bytes(6));
}

/**
 * Read from the database for a public page. If the database is unreachable the
 * page still loads with $fallback (and the error is logged); in the admin panel
 * the error is shown instead, so nothing is edited on top of missing data.
 */
function db_read(callable $read, $fallback)
{
    try {
        return $read();
    } catch (Throwable $e) {
        if (defined('ADMIN_AREA')) {
            throw $e;
        }
        error_log('Database read failed: ' . $e->getMessage());
        return $fallback;
    }
}

/** Tables whose rows have a sort_order the admin can change. */
const SORTABLE_TABLES = ['services', 'gallery', 'reviews'];

/** Move a row one place up ($step = -1) or down ($step = 1). */
function move_row(string $table, string $id, int $step): void
{
    if (!in_array($table, SORTABLE_TABLES, true)) {
        throw new InvalidArgumentException("Cannot reorder $table");
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ids = $pdo->query("SELECT id FROM $table ORDER BY sort_order, id FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        $from = array_search($id, $ids, true);
        $to = $from === false ? -1 : $from + $step;
        if ($to >= 0 && $to < count($ids)) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            // Renumber everything, which also repairs any duplicate positions.
            $stmt = $pdo->prepare("UPDATE $table SET sort_order = ? WHERE id = ?");
            foreach ($ids as $i => $rowId) {
                $stmt->execute([$i, $rowId]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** sort_order for a new row: before the first one, or after the last one. */
function next_sort_order(string $table, bool $atTop): int
{
    if (!in_array($table, SORTABLE_TABLES, true)) {
        throw new InvalidArgumentException("Cannot reorder $table");
    }
    $sql = $atTop ? "SELECT COALESCE(MIN(sort_order), 1) - 1 FROM $table" : "SELECT COALESCE(MAX(sort_order), -1) + 1 FROM $table";
    return (int) db()->query($sql)->fetchColumn();
}

/* --------------------------------------------------------------- settings */

function default_settings(): array
{
    return [
        'business_name' => 'Prashanth Home Solutions',
        'tagline'       => 'Interior, Renovation, Constructions',
        'proprietor'    => 'Prashanth',
        'phone'         => '8892533841',
        'whatsapp'      => '918892533841',
        'email'         => 'prashanthhomesolutions02@gmail.com',
        'address'       => '',
        'hours'         => '',
        'footer_about'  => 'Quality is our 1st priority. Your one-stop partner for home interiors, renovation and construction.',
        'logo'          => '', // uploaded logo image; empty = the built-in logo
    ];
}

function settings(): array
{
    static $settings = null;
    if ($settings === null) {
        $saved = db_read(fn() => db()->query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR), []);
        $settings = array_merge(default_settings(), array_intersect_key($saved, default_settings()));
    }
    return $settings;
}

/** Save some settings (name => value). */
function save_settings(array $values): void
{
    $stmt = db()->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
    foreach ($values as $name => $value) {
        if (array_key_exists($name, default_settings())) {
            $stmt->execute([$name, (string) $value]);
        }
    }
}

/** The built-in logo, used when no logo has been uploaded. */
function default_logo_svg(): string
{
    return '<svg viewBox="0 0 64 64" aria-hidden="true"><rect x="26" y="10" width="12" height="46" fill="#1F3FA8"/><rect x="38" y="22" width="12" height="34" fill="#2f57d6"/><rect x="14" y="30" width="12" height="26" fill="#1F3FA8"/><path d="M6 44a26 26 0 0 1 40-22" fill="none" stroke="#F7941D" stroke-width="5" stroke-linecap="round"/></svg>';
}

/** tel: link for a phone number; 10-digit numbers get the India code. */
function tel_link(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    return 'tel:+' . $digits;
}

function whatsapp_link(): string
{
    return 'https://wa.me/' . preg_replace('/\D/', '', settings()['whatsapp']);
}

/** The WhatsApp logo as inline SVG (uses the current text colour). */
function whatsapp_icon(string $class = ''): string
{
    return '<svg' . ($class !== '' ? ' class="' . e($class) . '"' : '') . ' viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.304-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>';
}

/* --------------------------------------------------------------- services */

function default_services(): array
{
    $list = [
        ['🍳', 'Kitchen Renovation', 'Transform your kitchen with a fresh, practical design.', ['Layout, tiles & fittings']],
        ['🛁', 'Bathroom Renovation / Remodel', 'Modern bathroom makeovers done right.', ['Tiles, plumbing & waterproofing']],
        ['🏠', 'Home / Flat Renovation', 'Complete renovation of homes and flats.', ['Masonry work (construction)', 'Finishing & handover on time']],
        ['⚡', 'Electrical Works', 'Complete electrical solutions for homes and flats.', ['New wiring & rewiring', 'Switches, lights & fittings', 'Fault finding & repairs']],
        ['🚰', 'Plumbing Works', 'Reliable plumbing for new and existing homes.', ['Pipelines & fittings', 'Leak repairs', 'Bathroom & kitchen plumbing']],
        ['🔥', 'Copper Gas Pipeline', 'Safe copper gas pipeline installation.', ['Safety-focused installation', 'Kitchen gas connections']],
        ['🏗️', 'False Ceiling Works', 'Modern false ceilings with lighting layouts.', ['Living, bedroom & kitchen ceilings', 'Decorative cove lighting']],
        ['📹', 'CCTV Sales, Service & Installation', 'Keep your home and business secure.', ['Camera & DVR setup', 'Servicing & upgrades']],
        ['🧱', 'Tiles Work', 'Neat, precise tiling for floors and walls.', ['Floor & wall tiles', 'Kitchen & bathroom tiling']],
        ['🎨', 'Painting Works', 'Interior and exterior painting with a smooth finish.', ['Interior & exterior', 'Texture & finishing']],
        ['💧', 'Water Proofing', 'Protect your home from leakage and dampness.', ['Terrace & bathroom', 'Wall seepage treatment']],
        ['🛋️', 'Interior Works', 'Functional, beautiful interiors tailored to your space.', ['Wardrobes & storage', 'Complete home interiors']],
    ];
    $services = [];
    foreach ($list as $i => [$icon, $title, $description, $points]) {
        $services[] = ['id' => 's' . ($i + 1), 'icon' => $icon, 'title' => $title, 'description' => $description, 'points' => $points];
    }
    return $services;
}

function service_from_row(array $row): array
{
    $row['points'] = $row['points'] === '' ? [] : explode("\n", $row['points']);
    unset($row['sort_order']);
    return $row;
}

function services(): array
{
    return db_read(
        fn() => array_map('service_from_row', db()->query('SELECT * FROM services ORDER BY sort_order, id')->fetchAll()),
        default_services()
    );
}

function service(string $id): ?array
{
    $row = db_query('SELECT * FROM services WHERE id = ?', [$id])->fetch();
    return $row ? service_from_row($row) : null;
}

/** Add a new service (at the end) or update an existing one. */
function save_service(array $s): void
{
    $values = [$s['icon'], $s['title'], $s['description'], implode("\n", $s['points']), $s['image'], $s['id']];
    if (service($s['id'])) {
        db_query('UPDATE services SET icon = ?, title = ?, description = ?, points = ?, image = ? WHERE id = ?', $values);
    } else {
        db_query('INSERT INTO services (icon, title, description, points, image, id, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)', [...$values, next_sort_order('services', false)]);
    }
}

function delete_service(string $id): void
{
    db_query('DELETE FROM services WHERE id = ?', [$id]);
}

/* ---------------------------------------------------------------- gallery */

/** Gallery filter categories: key => label. */
function gallery_categories(): array
{
    return [
        'kitch'    => 'Kitchen Renovation',
        'bath'     => 'Bathroom Renovation',
        'reno'     => 'Renovation',
        'interior' => 'Interior & Ceiling',
        'elec'     => 'Electrical & Plumbing',
    ];
}

function default_gallery(): array
{
    $list = [
        ['reno', 'kitchen8.jpeg', 'Kitchen renovation'],
        ['reno', 'kitchen&god.jpeg', 'Kitchen renovation'],
        ['reno', 'bathroom2.jpeg', 'Bathroom renovation / remodel'],
        ['elec', 'electric-5.jpeg', 'Electrical wiring & fittings'],
        ['reno', 'bathroom.jpeg', 'Plumbing & bathroom fittings'],
        ['interior', 'ceiling.jpeg', 'False ceiling with cove lighting'],
        ['interior', 'hall6.jpeg', 'Interior works'],
        ['reno', 'hall.jpeg', 'Tiles work'],
        ['interior', 'hall10.jpeg', 'Painting works'],
        ['reno', 'hall2.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen8.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen7.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen6.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen5.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen4.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen3.jpeg', 'Home / flat renovation'],
        ['kitch', 'kitchen.jpeg', 'Home / flat renovation'],
        ['bath', 'bathroom.jpeg', 'Bathroom Renovation'],
        ['bath', 'bathroom2.jpeg', 'Bathroom Renovation'],
        ['bath', 'bathroom6.jpeg', 'Bathroom Renovation'],
    ];
    $gallery = [];
    foreach ($list as $i => [$category, $file, $caption]) {
        $gallery[] = ['id' => 'g' . ($i + 1), 'image' => 'images/gallery/' . $file, 'caption' => $caption, 'category' => $category];
    }
    return $gallery;
}

function gallery(): array
{
    return db_read(
        fn() => db()->query('SELECT id, image, caption, category FROM gallery ORDER BY sort_order, id')->fetchAll(),
        default_gallery()
    );
}

function gallery_item(string $id): ?array
{
    return db_query('SELECT id, image, caption, category FROM gallery WHERE id = ?', [$id])->fetch() ?: null;
}

/** Add a photo at the top of the gallery. */
function add_gallery_item(string $image, string $caption, string $category): void
{
    db_query('INSERT INTO gallery (id, sort_order, image, caption, category) VALUES (?, ?, ?, ?, ?)',
        [new_id(), next_sort_order('gallery', true), $image, $caption, $category]);
}

function update_gallery_item(string $id, string $caption, string $category): void
{
    db_query('UPDATE gallery SET caption = ?, category = ? WHERE id = ?', [$caption, $category, $id]);
}

function delete_gallery_item(string $id): void
{
    db_query('DELETE FROM gallery WHERE id = ?', [$id]);
}

/** Is this image still used by any gallery item? */
function gallery_image_in_use(string $image): bool
{
    return (bool) db_query('SELECT 1 FROM gallery WHERE image = ? LIMIT 1', [$image])->fetchColumn();
}

/* -------------------------------------------------------------- enquiries */

/** Save an enquiry from the website's forms. */
function log_enquiry(array $q): void
{
    db_query('INSERT INTO enquiries (id, created_at, name, phone, service, message, source, status, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [new_id(), date('Y-m-d H:i:s'), $q['name'], $q['phone'], $q['service'], $q['message'], $q['source'] ?? '', 'new', '']);
}

/** Enquiry statuses: key => label. */
function enquiry_statuses(): array
{
    return ['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'];
}

const ENQUIRY_COLUMNS = 'id, created_at AS time, name, phone, service, message, source, status, note';

/** The newest enquiries. */
function recent_enquiries(int $limit): array
{
    return db_query('SELECT ' . ENQUIRY_COLUMNS . ' FROM enquiries ORDER BY created_at DESC, id LIMIT ' . max(1, $limit))->fetchAll();
}

/** Number of enquiries per status, plus 'all' and 'week' (last 7 days). */
function enquiry_counts(): array
{
    $counts = array_fill_keys(array_keys(enquiry_statuses()), 0);
    foreach (db()->query('SELECT status, COUNT(*) FROM enquiries GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $n) {
        $counts[$status] = (int) $n;
    }
    $counts['all'] = array_sum($counts);
    $counts['week'] = (int) db_query('SELECT COUNT(*) FROM enquiries WHERE created_at >= ?', [date('Y-m-d H:i:s', strtotime('-7 days'))])->fetchColumn();
    return $counts;
}

/** WHERE clause and parameters for an enquiry status filter ('all' = any) and search text. */
function enquiry_filter(string $status, string $search): array
{
    $where = [];
    $params = [];
    if ($status !== 'all') {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $match = 'name LIKE ? OR phone LIKE ? OR service LIKE ? OR message LIKE ? OR note LIKE ?';
        array_push($params, $like, $like, $like, $like, $like);
        // A search that looks like a phone number also matches regardless of spaces or dashes.
        if (preg_match('/^[\d\s+()-]{3,}$/', $search)) {
            $match .= " OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ?";
            $params[] = '%' . preg_replace('/\D/', '', $search) . '%';
        }
        $where[] = "($match)";
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function count_enquiries(string $status, string $search): int
{
    [$where, $params] = enquiry_filter($status, $search);
    return (int) db_query("SELECT COUNT(*) FROM enquiries $where", $params)->fetchColumn();
}

/** Enquiries matching a filter, newest first. $limit = 0 means all. */
function find_enquiries(string $status, string $search, int $limit = 0, int $offset = 0): array
{
    [$where, $params] = enquiry_filter($status, $search);
    $page = $limit > 0 ? ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, (int) $offset) : '';
    return db_query('SELECT ' . ENQUIRY_COLUMNS . " FROM enquiries $where ORDER BY created_at DESC, id$page", $params)->fetchAll();
}

function update_enquiry(string $id, string $status, string $note): void
{
    db_query('UPDATE enquiries SET status = ?, note = ? WHERE id = ?', [$status, $note, $id]);
}

function delete_enquiry(string $id): void
{
    db_query('DELETE FROM enquiries WHERE id = ?', [$id]);
}

/* ---------------------------------------------------------------- reviews */

const REVIEW_COLUMNS = "id, name, location, rating, review_text AS text, photo, visible, COALESCE(review_date, '') AS date";

function review_from_row(array $row): array
{
    $row['rating'] = (int) $row['rating'];
    $row['visible'] = (bool) $row['visible'];
    return $row;
}

/** Customer reviews, in the order set in the admin panel. Starts empty. */
function reviews(): array
{
    return array_map('review_from_row', db()->query('SELECT ' . REVIEW_COLUMNS . ' FROM reviews ORDER BY sort_order, id')->fetchAll());
}

function review(string $id): ?array
{
    $row = db_query('SELECT ' . REVIEW_COLUMNS . ' FROM reviews WHERE id = ?', [$id])->fetch();
    return $row ? review_from_row($row) : null;
}

/** Reviews shown on the home page. */
function home_reviews(int $limit = 6): array
{
    return db_read(fn() => array_map('review_from_row',
        db()->query('SELECT ' . REVIEW_COLUMNS . ' FROM reviews WHERE visible = 1 ORDER BY sort_order, id LIMIT ' . (int) $limit)->fetchAll()
    ), []);
}

/** Add a new review (at the top) or update an existing one. */
function save_review(array $r): void
{
    $values = [$r['name'], $r['location'], $r['rating'], $r['text'], $r['photo'], $r['visible'] ? 1 : 0, $r['date'] !== '' ? $r['date'] : null, $r['id']];
    if (review($r['id'])) {
        db_query('UPDATE reviews SET name = ?, location = ?, rating = ?, review_text = ?, photo = ?, visible = ?, review_date = ? WHERE id = ?', $values);
    } else {
        db_query('INSERT INTO reviews (name, location, rating, review_text, photo, visible, review_date, id, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...$values, next_sort_order('reviews', true)]);
    }
}

function set_review_visible(string $id, bool $visible): void
{
    db_query('UPDATE reviews SET visible = ? WHERE id = ?', [$visible ? 1 : 0, $id]);
}

function delete_review(string $id): void
{
    db_query('DELETE FROM reviews WHERE id = ?', [$id]);
}

/** Star rating as text, e.g. ★★★★☆ for 4. */
function stars(int $rating): string
{
    $rating = max(1, min(5, $rating));
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}

/** Initials for a reviewer without a photo, e.g. "Ravi Kumar" -> "RK". */
function initials(string $name): string
{
    $letters = '';
    foreach (preg_split('/\s+/u', trim($name)) as $word) {
        if ($word !== '' && mb_strlen($letters) < 2) {
            $letters .= mb_strtoupper(mb_substr($word, 0, 1));
        }
    }
    return $letters !== '' ? $letters : '?';
}
