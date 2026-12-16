<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$u = require_user(true);
if (($_GET['a'] ?? '') === 'state') { user_sync_all((int)$u['id']); json_out(['sig' => state_sig((int)$u['id'])]); }
json_out(['error' => 'Acción desconocida.'], 404);
