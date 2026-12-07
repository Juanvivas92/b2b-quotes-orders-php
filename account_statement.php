<?php
require_once __DIR__ . '/includes/auth.php';
requireB2BLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

$sql = "SELECT
          c.*,
          COUNT(q.id) AS total_quotes,
          COALESCE(SUM(CASE WHEN q.status != 'Borrador' THEN q.total_usd ELSE 0 END), 0) AS billed_usd,
          COALESCE(SUM(q.paid_usd), 0) AS paid_usd
        FROM b2b_companies c
        LEFT JOIN quotes q ON q.company_id = c.id
        GROUP BY c.id
        ORDER BY c.company_name ASC";
$accounts = $pdo->query($sql)->fetchAll();

$pageTitle = 'Cuentas Corporativas B2B';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0">Estado de Cuenta por Empresa (B2B)</h4>
    <div class="small text-muted">Resumen de compras, abonos y saldos pendientes por cliente corporativo.</div>
  </div>
  <a href="quote_create.php" class="btn btn-primary btn-sm">+ Nueva Cotización</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Empresa</th>
          <th>Condición / Límite</th>
          <th class="text-end">Total Activo (USD)</th>
          <th class="text-end">Cobrado (USD)</th>
          <th class="text-end">Saldo Pendiente</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $acc):
          $pending = max(0, (float)$acc['billed_usd'] - (float)$acc['paid_usd']);
        ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($acc['company_name']) ?></div>
              <div class="small text-muted"><?= e($acc['contact_name']) ?> · <?= e($acc['contact_email']) ?></div>
            </td>
            <td>
              <div><?= e($acc['payment_terms']) ?></div>
              <div class="small text-muted">Límite: <?= formatUsd((float)$acc['credit_limit_usd']) ?></div>
            </td>
            <td class="text-end">
              <div class="fw-semibold"><?= formatUsd((float)$acc['billed_usd']) ?></div>
              <div class="small text-muted"><?= formatSecondary((float)$acc['billed_usd'], $rate, $secCurrency) ?></div>
            </td>
            <td class="text-end text-success fw-semibold"><?= formatUsd((float)$acc['paid_usd']) ?></td>
            <td class="text-end fw-bold <?= $pending > 0 ? 'text-danger' : 'text-success' ?>">
              <?= formatUsd($pending) ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>