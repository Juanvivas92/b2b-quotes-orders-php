<?php
require_once __DIR__ . '/includes/auth.php';
requireB2BLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$currentRate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

$companies = $pdo->query("SELECT * FROM b2b_companies ORDER BY company_name ASC")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $companyId = (int)($_POST['company_id'] ?? 0);
    $newCompanyName = trim($_POST['new_company_name'] ?? '');
    $newCompanyTax = trim($_POST['new_company_tax'] ?? '');
    $newContactName = trim($_POST['new_contact_name'] ?? '');
    $newContactEmail = trim($_POST['new_contact_email'] ?? '');
    $paymentTerms = trim($_POST['payment_terms'] ?? 'Crédito 15 días');
    $discountPct = max(0, min(100, (float)($_POST['discount_pct'] ?? 0)));
    $notes = trim($_POST['notes'] ?? '');

    $itemNames = $_POST['item_name'] ?? [];
    $itemQtys  = $_POST['item_qty'] ?? [];
    $itemPrices = $_POST['item_price'] ?? [];

    $validItems = [];
    for ($i = 0; $i < count($itemNames); $i++) {
        $name = trim($itemNames[$i] ?? '');
        $qty  = (float)($itemQtys[$i] ?? 0);
        $price = (float)($itemPrices[$i] ?? 0);
        if ($name !== '' && $qty > 0 && $price >= 0) {
            $lineTotal = round($qty * $price, 2);
            $validItems[] = [
                'name' => $name,
                'qty' => $qty,
                'price' => $price,
                'line_total' => $lineTotal,
            ];
        }
    }

    if ($companyId <= 0 && $newCompanyName === '') {
        $error = 'Selecciona una empresa existente o ingresa los datos de una nueva empresa.';
    } elseif (!$validItems) {
        $error = 'Agrega al menos un ítem válido con cantidad mayor que cero.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($companyId <= 0) {
                $insComp = $pdo->prepare("INSERT INTO b2b_companies (company_name, tax_id, contact_name, contact_email, payment_terms) VALUES (?, ?, ?, ?, ?)");
                $insComp->execute([
                    $newCompanyName,
                    $newCompanyTax !== '' ? $newCompanyTax : null,
                    $newContactName !== '' ? $newContactName : 'Contacto Principal',
                    $newContactEmail !== '' ? $newContactEmail : 'compras@empresa.example',
                    $paymentTerms,
                ]);
                $companyId = (int)$pdo->lastInsertId();
            }

            $subtotal = 0.0;
            foreach ($validItems as $it) {
                $subtotal += $it['line_total'];
            }
            $subtotal = round($subtotal, 2);
            $totalUsd = round($subtotal * (1 - ($discountPct / 100)), 2);
            $quoteCode = 'COT-' . date('Y') . '-' . random_int(1000, 9999);

            $insQuote = $pdo->prepare("INSERT INTO quotes (quote_code, company_id, status, payment_terms, discount_pct, subtotal_usd, total_usd, rate_snapshot, paid_usd, notes) VALUES (?, ?, 'Borrador', ?, ?, ?, ?, ?, 0.00, ?)");
            $insQuote->execute([
                $quoteCode,
                $companyId,
                $paymentTerms,
                $discountPct,
                $subtotal,
                $totalUsd,
                $currentRate,
                $notes !== '' ? $notes : null,
            ]);
            $quoteId = (int)$pdo->lastInsertId();

            $insItem = $pdo->prepare("INSERT INTO quote_items (quote_id, item_name, quantity, unit_price_usd, line_total_usd) VALUES (?, ?, ?, ?, ?)");
            foreach ($validItems as $it) {
                $insItem->execute([$quoteId, $it['name'], $it['qty'], $it['price'], $it['line_total']]);
            }

            $pdo->commit();
            redirect("quote_view.php?id={$quoteId}", "Cotización {$quoteCode} creada correctamente.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'No se pudo guardar la cotización. Revisa los datos ingresados.';
        }
    }
}

$pageTitle = 'Nueva Cotización B2B';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <h4 class="fw-bold mb-1">Nueva Cotización / Orden B2B</h4>
    <p class="text-muted small mb-4">Tasa activa de referencia: <strong>1 USD = <?= e((string)$currentRate) ?> <?= e($secCurrency) ?></strong></p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">Empresa cliente existente</label>
          <select name="company_id" id="companySelect" class="form-select">
            <option value="0">-- Crear nueva empresa abajo --</option>
            <?php foreach ($companies as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($_POST['company_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                <?= e($c['company_name']) ?> (<?= e($c['payment_terms']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Condición de pago</label>
          <input type="text" name="payment_terms" value="<?= e($_POST['payment_terms'] ?? 'Crédito 15 días') ?>" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Descuento (%)</label>
          <input type="number" step="0.01" min="0" max="100" name="discount_pct" id="discountInput" value="<?= e($_POST['discount_pct'] ?? '0') ?>" class="form-control">
        </div>
      </div>

      <div id="newCompanyBox" class="p-3 bg-light rounded border mb-4">
        <div class="small fw-semibold mb-2">Datos de nueva empresa (si no seleccionaste una existente)</div>
        <div class="row g-2">
          <div class="col-md-4">
            <input type="text" name="new_company_name" class="form-control form-control-sm" placeholder="Razón social / Empresa">
          </div>
          <div class="col-md-2">
            <input type="text" name="new_company_tax" class="form-control form-control-sm" placeholder="RIF / NIT / Tax ID">
          </div>
          <div class="col-md-3">
            <input type="text" name="new_contact_name" class="form-control form-control-sm" placeholder="Nombre de contacto">
          </div>
          <div class="col-md-3">
            <input type="email" name="new_contact_email" class="form-control form-control-sm" placeholder="correo@empresa.com">
          </div>
        </div>
      </div>

      <h6 class="fw-bold mb-2">Ítems o servicios (en USD)</h6>
      <div class="table-responsive mb-3">
        <table class="table table-bordered align-middle" id="itemsTable">
          <thead class="table-light">
            <tr>
              <th>Concepto / Producto / Servicio</th>
              <th style="width: 130px;">Cantidad</th>
              <th style="width: 160px;">Precio Unit. (USD)</th>
              <th style="width: 150px;">Subtotal</th>
              <th style="width: 60px;"></th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><input type="text" name="item_name[]" class="form-control item-name" placeholder="Ej. Implementación y soporte mensual" required></td>
              <td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control item-qty" value="1" required></td>
              <td><input type="number" step="0.01" min="0" name="item_price[]" class="form-control item-price" value="0.00" required></td>
              <td class="line-subtotal fw-semibold">$0.00</td>
              <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row">×</button></td>
            </tr>
          </tbody>
        </table>
      </div>

      <button type="button" id="addRowBtn" class="btn btn-sm btn-outline-secondary mb-4">+ Agregar ítem</button>

      <div class="row g-3 align-items-center mb-4">
        <div class="col-md-7">
          <label class="form-label">Notas / Condiciones operativas</label>
          <textarea name="notes" rows="2" class="form-control" placeholder="Alcance, tiempos de entrega, datos de facturación..."><?= e($_POST['notes'] ?? '') ?></textarea>
        </div>
        <div class="col-md-5 text-md-end">
          <div class="small text-muted">Subtotal: <span id="lblSubtotal">$0.00</span></div>
          <div class="fs-5 fw-bold">Total Estimado: <span id="lblTotal" class="text-primary">$0.00</span></div>
          <div class="small text-muted">Ref.: <span id="lblSec">0,00</span> <?= e($secCurrency) ?></div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success">Guardar Cotización</button>
        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
const rate = <?= json_encode($currentRate) ?>;
const tbody = document.querySelector('#itemsTable tbody');
const addRowBtn = document.getElementById('addRowBtn');
const discountInput = document.getElementById('discountInput');

function recalc() {
  let sub = 0;
  tbody.querySelectorAll('tr').forEach(tr => {
    const qty = parseFloat(tr.querySelector('.item-qty').value) || 0;
    const price = parseFloat(tr.querySelector('.item-price').value) || 0;
    const line = qty * price;
    sub += line;
    tr.querySelector('.line-subtotal').textContent = '$' + line.toFixed(2);
  });
  const disc = Math.min(100, Math.max(0, parseFloat(discountInput.value) || 0));
  const total = sub * (1 - disc / 100);
  document.getElementById('lblSubtotal').textContent = '$' + sub.toFixed(2);
  document.getElementById('lblTotal').textContent = '$' + total.toFixed(2);
  document.getElementById('lblSec').textContent = (total * rate).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

addRowBtn.addEventListener('click', () => {
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td><input type="text" name="item_name[]" class="form-control item-name" placeholder="Concepto adicional" required></td>
    <td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control item-qty" value="1" required></td>
    <td><input type="number" step="0.01" min="0" name="item_price[]" class="form-control item-price" value="0.00" required></td>
    <td class="line-subtotal fw-semibold">$0.00</td>
    <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-row">×</button></td>
  `;
  tbody.appendChild(tr);
  recalc();
});

tbody.addEventListener('input', recalc);
tbody.addEventListener('click', (e) => {
  if (e.target.classList.contains('remove-row') && tbody.querySelectorAll('tr').length > 1) {
    e.target.closest('tr').remove();
    recalc();
  }
});
discountInput.addEventListener('input', recalc);
recalc();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>