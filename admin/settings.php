<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/layout.php';
require_login();

// name => [label, help text, max length, input type]
$fields = [
    'business_name' => ['Business name', 'Shown in the header, footer and page titles.', 80, 'text'],
    'tagline'       => ['Tagline', 'Small text under the business name in the header.', 100, 'text'],
    'proprietor'    => ['Proprietor', 'Shown on the Contact Us page and footer.', 80, 'text'],
    'phone'         => ['Phone number', 'Used for all "Call" buttons, e.g. 8892533841.', 20, 'tel'],
    'whatsapp'      => ['WhatsApp number', 'With country code, digits only, e.g. 918892533841.', 20, 'tel'],
    'email'         => ['Email address', 'Shown in the top bar, footer and Contact Us page.', 120, 'email'],
    'address'       => ['Address', 'Optional. Shown on the Contact Us page if filled in.', 300, 'textarea'],
    'hours'         => ['Working hours', 'Optional, e.g. Mon–Sat, 9 am – 7 pm.', 120, 'text'],
    'footer_about'  => ['Footer about text', 'Short description in the footer.', 400, 'textarea'],
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_check();

    if (post('action') === 'settings') {
        $values = [];
        foreach ($fields as $name => [$label, , $max]) {
            $values[$name] = mb_substr(post($name), 0, $max);
        }
        $values['whatsapp'] = preg_replace('/\D/', '', $values['whatsapp']);

        $errors = [];
        foreach (['business_name', 'phone', 'whatsapp', 'email'] as $required) {
            if ($values[$required] === '') {
                $errors[] = $fields[$required][0] . ' is required.';
            }
        }
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($values['phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $values['phone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if ($values['whatsapp'] !== '' && (strlen($values['whatsapp']) < 10 || strlen($values['whatsapp']) > 15)) {
            $errors[] = 'WhatsApp number must include the country code (e.g. 91) and be 10–15 digits.';
        }

        if ($errors) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            $_SESSION['settings_draft'] = $values; // keep what was typed
        } else {
            save_settings($values);
            flash('ok', 'Website settings saved.');
        }
    }

    if (post('action') === 'logo') {
        $upload = uploaded_files('logo');
        $remove = post('remove_logo') === '1';
        $newLogo = null;
        if ($upload) {
            try {
                $newLogo = save_uploaded_image($upload[0], 'branding');
            } catch (RuntimeException $ex) {
                flash('error', 'The logo "' . $upload[0]['name'] . '" ' . $ex->getMessage() . '.');
            }
        } elseif ($remove) {
            $newLogo = '';
        } else {
            flash('error', 'Please choose a logo image.');
        }
        if ($newLogo !== null) {
            $oldLogo = settings()['logo'];
            save_settings(['logo' => $newLogo]);
            delete_uploaded_image($oldLogo);
            flash('ok', $newLogo === '' ? 'Logo removed. The built-in logo is shown again.' : 'Logo updated.');
        }
    }

    if (post('action') === 'password') {
        $current  = (string) ($_POST['current_password'] ?? '');
        $new      = (string) ($_POST['new_password'] ?? '');
        $confirm  = (string) ($_POST['confirm_password'] ?? '');
        $username = post('username');
        $credentials = admin_credentials();

        if (!$credentials || !admin_password_matches($credentials, $current)) {
            flash('error', 'Your current password is not correct.');
        } elseif (!preg_match('/^[A-Za-z0-9._@-]{3,40}$/', $username)) {
            flash('error', 'Username must be 3–40 letters, numbers or . _ @ -');
        } elseif (strlen($new) < 8) {
            flash('error', 'The new password must be at least 8 characters.');
        } elseif ($new !== $confirm) {
            flash('error', 'The new passwords do not match.');
        } else {
            save_admin_credentials($username, $new);
            $_SESSION['admin'] = $username;
            session_regenerate_id(true);
            flash('ok', 'Login details changed. Use the new password next time you log in.');
        }
    }
    redirect('settings.php');
}

$values = array_merge(settings(), $_SESSION['settings_draft'] ?? []);
unset($_SESSION['settings_draft']);

admin_header('Website Settings', 'settings');
?>
<section class="panel">
  <h2>Logo</h2>
  <form class="logo-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="logo">
    <div class="logo-preview" title="How the logo looks in the website header">
<?php if ($values['logo'] !== ''): ?>
      <img src="../<?= e($values['logo']) ?>" alt="Current logo">
<?php else: ?>
      <?= default_logo_svg() ?>
<?php endif; ?>
      <span><b><?= e($values['business_name']) ?></b><small><?= e($values['tagline']) ?></small></span>
    </div>
    <div>
      <label for="logo">Upload a new logo</label>
      <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp">
      <small class="help">PNG with a transparent background works best (the header is dark). Shown about 50 px tall; also used as the browser tab icon.</small>
      <div class="row-btns" style="margin-top:12px">
        <button class="btn primary" type="submit">Upload Logo</button>
<?php if ($values['logo'] !== ''): ?>
        <button class="btn danger" type="submit" name="remove_logo" value="1" onclick="return confirm('Remove the logo and show the built-in one?')">Remove Logo</button>
<?php endif; ?>
      </div>
    </div>
  </form>
</section>

<section class="panel">
  <h2>Business &amp; Contact Details</h2>
  <form class="form-grid" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="settings">
<?php foreach ($fields as $name => [$label, $help, $max, $type]): ?>
    <div<?= $type === 'textarea' ? ' class="full"' : '' ?>>
      <label for="<?= $name ?>"><?= e($label) ?></label>
<?php if ($type === 'textarea'): ?>
      <textarea id="<?= $name ?>" name="<?= $name ?>" maxlength="<?= $max ?>" rows="3"><?= e($values[$name] ?? '') ?></textarea>
<?php else: ?>
      <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" maxlength="<?= $max ?>" value="<?= e($values[$name] ?? '') ?>">
<?php endif; ?>
      <small class="help"><?= e($help) ?></small>
    </div>
<?php endforeach; ?>
    <div class="full"><button class="btn primary" type="submit">Save Settings</button></div>
  </form>
</section>

<section class="panel">
  <h2>Admin Login</h2>
  <form class="form-grid" method="post" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <div>
      <label for="username">Username</label>
      <input id="username" name="username" required maxlength="40" value="<?= e($_SESSION['admin']) ?>" autocomplete="username">
    </div>
    <div>
      <label for="current_password">Current password</label>
      <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
    </div>
    <div>
      <label for="new_password">New password <span class="muted">(at least 8 characters)</span></label>
      <input id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password">
    </div>
    <div>
      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" name="confirm_password" type="password" required minlength="8" autocomplete="new-password">
    </div>
    <div class="full"><button class="btn primary" type="submit">Change Login</button></div>
  </form>
</section>
<?php admin_footer(); ?>
