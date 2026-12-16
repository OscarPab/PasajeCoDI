<?php
declare(strict_types=1);

/**
 * Pasaje CoDi · lógica de unidades, QR fijo y boletos.
 * Cada unidad tiene UN QR CoDi sin vencimiento con el monto de la tarifa (pey permite pagar un QR muchas veces).
 * Cada pago que pey confirma se vuelve un boleto; el chofer lo ve al instante.
 */

function ticket_folio(int $id): string { return 'PC-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT); }

function unit_by_code(string $code): ?array
{
    if (!preg_match('/^[a-f0-9]{12}$/', $code)) { return null; }
    return q('SELECT u.*, us.business_name FROM units u JOIN users us ON us.id = u.user_id WHERE u.code = ?', [$code])->fetch() ?: null;
}

function unit_by_key(string $key): ?array
{
    if (!preg_match('/^[a-f0-9]{24}$/', $key)) { return null; }
    return q('SELECT u.*, us.business_name FROM units u JOIN users us ON us.id = u.user_id WHERE u.driver_key = ?', [$key])->fetch() ?: null;
}

function unit_qr(array $unit): ?array
{
    return q('SELECT * FROM unit_qrs WHERE unit_id = ? AND is_current = 1 ORDER BY id DESC LIMIT 1', [$unit['id']])->fetch() ?: null;
}

/** Crea (o renueva, si cambió la tarifa) el QR fijo de la unidad. */
function unit_make_qr(array $unit): ?array
{
    $owner = q('SELECT pey_bank_id, pey_bank_status FROM users WHERE id = ?', [$unit['user_id']])->fetch();
    $bank = ($owner && $owner['pey_bank_status'] === 'ACTIVE') ? $owner['pey_bank_id'] : null;
    $charged = codi_charge((float)$unit['fare']);
    try {
        $r = pey_create_codi_qr($charged, 'Pasaje ' . $unit['name'], (string)($unit['id'] % 10000000 ?: 1), ['unit' => (int)$unit['id'], 'app' => 'pasajecodi'], $bank, 0);
    } catch (RuntimeException $e) { return null; }
    q('UPDATE unit_qrs SET is_current = 0 WHERE unit_id = ?', [$unit['id']]);
    q('INSERT INTO unit_qrs (unit_id, qr_id, qr_string, fare, charged, is_current, created_at) VALUES (?,?,?,?,?,1,?)',
        [$unit['id'], $r['id'], $r['qr'], $unit['fare'], $charged, now_str()]);
    return unit_qr($unit);
}

function unit_create(int $userId, string $name, string $route, float $fare): int
{
    q('INSERT INTO units (user_id, code, driver_key, name, route, fare, active, created_at) VALUES (?,?,?,?,?,?,1,?)',
        [$userId, bin2hex(random_bytes(6)), bin2hex(random_bytes(12)), $name, $route, $fare, now_str()]);
    $id = (int)db()->lastInsertId();
    $u = q('SELECT * FROM units WHERE id = ?', [$id])->fetch();
    unit_make_qr($u);
    return $id;
}

/** Trae de pey los pagos nuevos de los QR de la unidad y los guarda como boletos. Devuelve cuántos boletos nuevos entraron. */
function unit_sync(array $unit, bool $force = false): int
{
    if (!$force && $unit['last_sync_at'] && time() - strtotime((string)$unit['last_sync_at']) < 2) { return 0; }
    q('UPDATE units SET last_sync_at = ? WHERE id = ?', [now_str(), $unit['id']]);
    $new = 0;
    foreach (q('SELECT * FROM unit_qrs WHERE unit_id = ? ORDER BY id DESC LIMIT 4', [$unit['id']])->fetchAll() as $qr) {
        $pays = pey_codi_qr_payments($qr['qr_id']);
        foreach ($pays ?? [] as $p) {
            if ($p['id'] === '') { continue; }
            $st = q('INSERT IGNORE INTO tickets (unit_id, user_id, tx_id, fare, paid, paid_at) VALUES (?,?,?,?,?,?)',
                [$unit['id'], $unit['user_id'], $p['id'], $qr['fare'], $p['amount'], $p['paid_at']]);
            $new += $st->rowCount();
        }
    }
    return $new;
}

function user_sync_all(int $userId): void
{
    foreach (q('SELECT * FROM units WHERE user_id = ? AND active = 1', [$userId])->fetchAll() as $u) { unit_sync($u); }
}

function day_summary(int $userId, ?string $ymd = null): array
{
    $ymd = $ymd ?: date('Y-m-d');
    $r = q('SELECT COUNT(*) n, COALESCE(SUM(fare),0) total, COALESCE(SUM(paid),0) cobrado FROM tickets WHERE user_id = ? AND paid_at >= ? AND paid_at < ?',
        [$userId, $ymd . ' 00:00:00', date('Y-m-d', strtotime($ymd . ' +1 day')) . ' 00:00:00'])->fetch();
    return ['n' => (int)$r['n'], 'total' => (float)$r['total'], 'cobrado' => (float)$r['cobrado']];
}

function units_with_today(int $userId): array
{
    $from = date('Y-m-d') . ' 00:00:00';
    return q('SELECT u.*, (SELECT COUNT(*) FROM tickets t WHERE t.unit_id = u.id AND t.paid_at >= ?) AS n_today,
                     (SELECT COALESCE(SUM(t.fare),0) FROM tickets t WHERE t.unit_id = u.id AND t.paid_at >= ?) AS sum_today
              FROM units u WHERE u.user_id = ? ORDER BY u.active DESC, u.name', [$from, $from, $userId])->fetchAll();
}

function state_sig(int $userId): string
{
    $r = q('SELECT COUNT(*) n, COALESCE(MAX(id),0) m FROM tickets WHERE user_id = ?', [$userId])->fetch();
    return $r['n'] . '|' . $r['m'];
}

/** Datos de demostración: unidades con boletos de hoy y de días anteriores. */
function seed_demo(int $userId): void
{
    if ((int)q('SELECT COUNT(*) FROM units WHERE user_id = ?', [$userId])->fetchColumn() > 0) { return; }
    $demo = [['Ruta 12 · Unidad 07', 'Centro – Angelópolis', 12.0], ['Ruta 12 · Unidad 11', 'Centro – Angelópolis', 12.0], ['Mototaxi 3 · San Pedro', 'Terminal – San Pedro', 20.0], ['Combi Ruta 5 · Unidad 02', 'CAPU – Cholula', 15.0]];
    $n = 0;
    foreach ($demo as $i => [$name, $route, $fare]) {
        $uid = unit_create($userId, $name, $route, $fare);
        $count = [38, 26, 19, 31][$i];
        for ($k = 0; $k < $count; $k++) {
            $day = $k < $count * 0.55 ? 0 : random_int(1, 6);
            $t = strtotime(date('Y-m-d') . ' 06:00:00') - $day * 86400 + random_int(0, 13 * 3600);
            if ($day === 0 && $t > time()) { $t = time() - random_int(30, 3 * 3600); }
            q('INSERT INTO tickets (unit_id, user_id, tx_id, fare, paid, paid_at) VALUES (?,?,?,?,?,?)', [$uid, $userId, 'demo-' . (++$n) . '-' . $uid, $fare, 0.01, date('Y-m-d H:i:s', $t)]);
        }
    }
}
