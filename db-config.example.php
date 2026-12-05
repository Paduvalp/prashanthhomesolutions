<?php
// MySQL connection for the website and admin panel.
// Copy this file to "db-config.php" and fill in your details.
// db-config.php holds your password: never commit it to git.
//
// On cPanel (GoDaddy): create the database and a user under
// "MySQL Databases", add the user to the database with ALL PRIVILEGES,
// and use the full names cPanel shows (they start with your cPanel username,
// e.g. "cpuser_prashanthhomesolutions").
//
// The tables are created automatically the first time the site connects.
return [
    'host'     => 'localhost',
    'port'     => 3306,
    'database' => 'prashanthhomesolutions',
    'username' => 'your-database-user',
    'password' => 'your-database-password',
];
