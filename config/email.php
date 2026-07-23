<?php
require_once __DIR__ . '/load_env.php';

EnvLoader::load();

return [
    'smtp_host'       => EnvLoader::get('SMTP_HOST', 'smtp.gmail.com'),
    'smtp_port'       => (int)EnvLoader::get('SMTP_PORT', 587),
    'smtp_encryption' => EnvLoader::get('SMTP_ENCRYPTION', 'tls'),
    'smtp_username'   => EnvLoader::get('SMTP_USERNAME', ''),
    'smtp_password'   => EnvLoader::get('SMTP_PASSWORD', ''),
    'from_email'      => EnvLoader::get('FROM_EMAIL', ''),
    'from_name'       => EnvLoader::get('FROM_NAME', 'Sistema de Préstamos Bibliográficos - UTCH')
];
