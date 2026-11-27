<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Models/Database.php';

function db(): PDO
{
    return \App\Models\Database::connection();
}