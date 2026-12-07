<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Portal B2B') ?> — Cotizaciones y Cuentas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php">B2B Cotizaciones &amp; Cuentas</a>
    <div class="d-flex gap-2 align-items-center">
      <?php if (isB2BLoggedIn()): ?>
        <a href="index.php" class="btn btn-sm btn-outline-light">Cotizaciones</a>
        <a href="quote_create.php" class="btn btn-sm btn-primary">+ Nueva Cotización</a>
        <a href="account_statement.php" class="btn btn-sm btn-outline-info">Cuentas B2B</a>
        <a href="logout.php" class="btn btn-sm btn-outline-danger">Salir</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-sm btn-outline-light">Acceso Operador</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<div class="container pb-5">
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= e($flash['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>