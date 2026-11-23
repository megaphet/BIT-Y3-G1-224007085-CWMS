<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function getServices(): array
{
    $sql = 'SELECT service_id, name, price, duration_minutes FROM services ORDER BY price, name';
    return db()->query($sql)->fetchAll();
}
