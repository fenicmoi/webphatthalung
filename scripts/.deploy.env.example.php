<?php
/**
 * Example Deploy Config — Copy to `scripts/.deploy.env.php` and fill in real credentials.
 * `scripts/.deploy.env.php` is listed in .gitignore and will NEVER be pushed to GitHub.
 */
return [
    'ftp_host'   => 'ftp.example.go.th',
    'ftp_user'   => 'your_ftp_user',
    'ftp_pass'   => 'YOUR_FTP_PASSWORD',
    'target_dir' => 'public_html/2026/',
    'site_url'   => 'https://www.phatthalung.go.th/2026/',
    'db_host'    => 'localhost',
    'db_user'    => 'your_db_user',
    'db_pass'    => 'YOUR_DB_PASSWORD',
    'db_name'    => 'your_db_name',
];
