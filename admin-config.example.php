<?php
// Admin panel login (/admin/).
// Copy this file to "admin-config.php" and set a username and password.
// admin-config.php is never committed to git.
//
// After the first login, change the password under Admin > Website Settings.
// The new password is saved (hashed) in data/admin.json and replaces this one.
//
// You may give the password as plain text below, or, better, as a hash made with:
//   php -r "echo password_hash('your-password', PASSWORD_DEFAULT);"
// and set 'password_hash' => '...' instead of 'password'.
return [
    'username' => 'admin',
    'password' => 'change-this-password',
];
