<?php
require_once __DIR__ . '/includes/auth.php';
requireB2BLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_rate'])) {
    $newRate = (float)($_POST['exchange_rate'] ?? 0);
    $newCurr = strtoupper(trim($_POST['secondary_currency'] ?? 'VES'));
    $newCurr = preg_replace('/[^A-Z]/', '', substr($newCurr, 0, 6)) ?: 'VES';

    if ($newRate > 0) {
        $stmt = $pdo->prepare("UPDATE settings SET exchange_rate = ?, secondary_currency = ? WHERE id = 1");
        $stmt->execute([$newRate, $newCurr]);
        redirect('index.php', 'Tasa de referencia actualizada correctamente.');
    } else {
        redirect('index.php', 'Ingresa una tasa mayor que cero.', 'warning');
    }
}

$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$allowedStatuses = ['Borrador', 'Enviada', 'Aprobada', 'Orden Generada', 'Cobrada'];

$where = [];
$params = [];

if (in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = "q.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $where[] = "(q.quote_code LIKE ? OR c.company_name LIKE ? OR c.contact_name LIKE ?)";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT q.*, c.company_name, c.contact_name
        FROM quotes q
        INNER JOIN b2b_companies c ON c.id = q.company_id";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY q.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$quotes = $stmt->fetchAll();

$totalQuotedUsd = (float)$pdo->query("SELECT COALESCE(SUM(total_usd), 0) FROM quotes WHERE status != 'Borrador'")->fetchColumn();
$totalPendingUsd = (float)$pdo->query("SELECT COALESCE(SUM(GREATEST(total_usd - paid_usd, 0)), 0) FROM quotes WHERE status IN ('Aprobada', 'Orden Generada')")->fetchColumn();
$totalCollectedUsd = (float)$pdo->query("SELECT COALESCE(SUM(paid_usd), 0) FROM quotes")->fetchColumn();

$pageTitle = 'Panel B2B';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-end">
      <input type="hidden" name="update_rate" value="1">
      <div class="col-md-4">
        <label class="form-label small text-muted mb-1">Tasa de referencia (1 USD =)</label>
        <input type="number" step="0.0001" min="0.0001" name="exchange_rate" value="<?= e((string)$rate) ?>" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label small text-muted mb-1">Moneda secundaria</label>
        <input type="text" name="secondary_currency" value="<?= e($secCurrency) ?>" class="form-control" maxlength="6" required>
      </div>
      <div class="col-md-5 d-flex justify-content-md-end align-items-center gap-2">
        <button type="submit" class="btn btn-dark">Actualizar Tasa</button>
      </div>
    </form>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Cotizado Activo (USD)</div>
        <div class="fs-4 fw-bold text-primary"><?= formatUsd($totalQuotedUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalQuotedUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Saldo Pendiente por Cobrar</div>
        <div class="fs-4 fw-bold text-warning"><?= formatUsd($totalPendingUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalPendingUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Total Cobrado</div>
        <div class="fs-4 fw-bold text-success"><?= formatUsd($totalCollectedUsd) ?></div>
        <div class="small text-muted"><?= formatSecondary($totalCollectedUsd, $rate, $secCurrency) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="GET" class="row g-2 align-items-center">
      <div class="col-md-6">
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Buscar por código (COT-...), empresa o contacto...">
      </div>
      <div class="col-md-4">
        <select name="status" class="form-select">
          <option value="">Todos los estados</option>
          <?php foreach ($allowedStatuses as $st): ?>
            <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-dark w-100">Filtrar</button>
        <a href="index.php" class="btn btn-outline-secondary">X</a>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Código</th>
          <th>Empresa B2B</th>
          <th>Estado</th>
          <th>Total (USD / Ref.)</th>
          <th>Saldo Pendiente</th>
          <th class="text-end">Acción</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$quotes): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">No hay cotizaciones con ese filtro.</td></tr>
        <?php endif; ?>
        <?php foreach ($quotes as $q):
          $pending = max(0, (float)$q['total_usd'] - (float)$q['paid_usd']);
        ?>
          <tr>
            <td class="fw-bold"><?= e($q['quote_code']) ?></td>
            <td>
              <div class="fw-semibold"><?= e($q['company_name']) ?></div>
              <div class="small text-muted"><?= e($q['contact_name']) ?> · <?= e($q['payment_terms']) ?></div>
            </td>
            <td><span class="badge <?= quoteStatusBadge($q['status']) ?>"><?= e($q['status']) ?></span></td>
            <td>
              <div class="fw-semibold"><?= formatUsd((float)$q['total_usd']) ?></div>
              <div class="small text-muted"><?= formatSecondary((float)$q['total_usd'], $rate, $secCurrency) ?></div>
            </td>
            <td class="<?= $pending > 0 ? 'text-danger fw-semibold' : 'text-success' ?>">
              <?= formatUsd($pending) ?>
            </td>
            <td class="text-end">
              <a href="quote_view.php?id=<?= (int)$q['id'] ?>" class="btn btn-sm btn-outline-primary">Ver / Gestionar</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>