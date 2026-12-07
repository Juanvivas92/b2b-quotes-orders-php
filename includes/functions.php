<?php
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $url, string $message = '', string $type = 'success'): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if ($message !== '') {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
    }
    header("Location: {$url}");
    exit;
}

function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function formatUsd(float $amount): string {
    return '$' . number_format($amount, 2, '.', ',');
}

function formatSecondary(float $usdAmount, float $rate, string $currency = 'VES'): string {
    return e($currency) . ' ' . number_format($usdAmount * $rate, 2, ',', '.');
}

function quoteStatusBadge(string $status): string {
    return match ($status) {
        'Borrador'       => 'bg-secondary',
        'Enviada'        => 'bg-info text-dark',
        'Aprobada'       => 'bg-primary',
        'Orden Generada' => 'bg-warning text-dark',
        'Cobrada'        => 'bg-success',
        default          => 'bg-light text-dark',
    };
}