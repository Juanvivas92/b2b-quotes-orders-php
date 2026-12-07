<?php
require_once __DIR__ . '/includes/auth.php';
requireB2BLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT q.*, c.company_name, c.tax_id, c.contact_name, c.contact_email
                       FROM quotes q
                       INNER JOIN b2b_companies c ON c.id = q.company_id
                       WHERE q.id = ? LIMIT 1");
$stmt->execute([$id]);
$quote = $stmt->fetch();

if (!$quote) {
    redirect('index.php', 'Cotización no encontrada.', 'warning');
}

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($quote['rate_snapshot'] ?: ($settings['exchange_rate'] ?? 50.00));
$secCurrency = $settings['secondary_currency'] ?? 'VES';

$allowedStatuses = ['Borrador', 'Enviada', 'Aprobada', 'Orden Generada', 'Cobrada'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : $quote['status'];
    $paidUsd = max(0, (float)($_POST['paid_usd'] ?? $quote['paid_usd']));
    $notes = trim($_POST['notes'] ?? '');

    if ($paidUsd >= (float)$quote['total_usd'] && (float)$quote['total_usd'] > 0 && $newStatus !== 'Borrador') {
        $newStatus = 'Cobrada';
    }

    $upd = $pdo->prepare("UPDATE quotes SET status = ?, paid_usd = ?, notes = ? WHERE id = ?");
    $upd->execute([$newStatus, $paidUsd, $notes !== '' ? $notes : null, $id]);

    redirect("quote_view.php?id={$id}", 'Cotización / orden actualizada.');
}

$itemsStmt = $pdo->prepare("SELECT * FROM quote_items WHERE quote_id = ? ORDER BY id ASC");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

$pendingUsd = max(0, (float)$quote['total_usd'] - (float)$quote['paid_usd']);

$pageTitle = $quote['quote_code'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h4 class="fw-bold mb-0"><?= e($quote['quote_code']) ?> — <?= e($quote['company_name']) ?></h4>
    <div class="small text-muted">
      Contacto: <?= e($quote['contact_name']) ?> (<?= e($quote['contact_email']) ?>)
      <?php if ($quote['tax_id']): ?> · ID Fiscal: <?= e($quote['tax_id']) ?><?php endif; ?>
    </div>
  </div>
  <div class="d-flex gap-2">
    <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm">Imprimir / PDF</button>
    <a href="index.php" class="btn btn-outline-dark btn-sm">Volver</a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="badge <?= quoteStatusBadge($quote['status']) ?> fs-6"><?= e($quote['status']) ?></span>
          <span class="small text-muted">Condición: <strong><?= e($quote['payment_terms']) ?></strong></span>
        </div>

        <div class="table-responsive mb-3">
          <table class="table table-sm align-middle">
            <thead class="table-light">
              <tr>
                <th>Concepto</th>
                <th class="text-end">Cant.</th>
                <th class="text-end">Unit. (USD)</th>
                <th class="text-end">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?= e($it['item_name']) ?></td>
                  <td class="text-end"><?= e((string)$it['quantity']) ?></td>
                  <td class="text-end"><?= formatUsd((float)$it['unit_price_usd']) ?></td>
                  <td class="text-end fw-semibold"><?= formatUsd((float)$it['line_total_usd']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="border-top pt-3 small">
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Subtotal:</span>
            <span><?= formatUsd((float)$quote['subtotal_usd']) ?></span>
          </div>
          <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Descuento (<?= e((string)$quote['discount_pct']) ?>%):</span>
            <span>-<?= formatUsd((float)$quote['subtotal_usd'] - (float)$quote['total_usd']) ?></span>
          </div>
          <div class="d-flex justify-content-between fs-6 fw-bold mt-2">
            <span>Total (Tasa <?= e((string)$rate) ?>):</span>
            <span><?= formatUsd((float)$quote['total_usd']) ?> <span class="text-muted fw-normal small">(<?= formatSecondary((float)$quote['total_usd'], $rate, $secCurrency) ?>)</span></span>
          </div>
          <div class="d-flex justify-content-between text-success mt-1">
            <span>Abonado / Cobrado:</span>
            <span><?= formatUsd((float)$quote['paid_usd']) ?></span>
          </div>
          <div class="d-flex justify-content-between fw-bold <?= $pendingUsd > 0 ? 'text-danger' : 'text-success' ?> mt-1">
            <span>Saldo Pendiente:</span>
            <span><?= formatUsd($pendingUsd) ?></span>
          </div>
        </div>

        <?php if ($quote['notes']): ?>
          <div class="mt-3 p-3 bg-light rounded border small">
            <strong>Notas:</strong><br><?= nl2br(e($quote['notes'])) ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="fw-bold mb-3">Actualizar Estado y Cobro</h5>
        <form method="POST">
          <div class="mb-3">
            <label class="form-label">Estado del ciclo B2B</label>
            <select name="status" class="form-select">
              <?php foreach ($allowedStatuses as $st): ?>
                <option value="<?= $st ?>" <?= $quote['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Monto acumulado cobrado (USD)</label>
            <input type="number" step="0.01" min="0" name="paid_usd" value="<?= e((string)$quote['paid_usd']) ?>" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Notas internas / seguimiento</label>
            <textarea name="notes" rows="3" class="form-control"><?= e($quote['notes']) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary w-100">Guardar Cambios</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>