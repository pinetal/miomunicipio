<?php
$u = user();
$site = config('site.name');
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$active = function (string $p) use ($current): string {
    return strpos((string)$current, url($p)) === 0 ? ' aria-current="page"' : '';
};
?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') !== '' ? $title . ' · ' . $site : $site . ' – ' . config('site.tagline')) ?></title>
<meta name="description" content="<?= e(config('site.tagline')) ?>">
<meta name="theme-color" content="#0b4f6c">
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<?php if (!empty($needsMap)): ?>
<link rel="stylesheet" href="<?= e(asset('vendor/leaflet/leaflet.css')) ?>">
<script src="<?= e(asset('vendor/leaflet/leaflet.js')) ?>"></script>
<?php endif; ?>
<script>window.MM = <?= json_encode([
    'base' => base_path(),
    'map' => ['lat' => config('map.lat'), 'lng' => config('map.lng'), 'zoom' => config('map.zoom'),
        'tiles' => config('map.tiles'), 'attribution' => config('map.attribution')],
], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Vai al contenuto</a>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="<?= e(url('')) ?>">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="36" height="36">
      <span><?= e($site) ?></span>
    </a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="nav">Menu</button>
    <nav id="nav" class="nav" aria-label="Principale">
      <a href="<?= e(url('segnalazioni')) ?>"<?= $active('segnalazioni') ?>>Segnalazioni</a>
      <a href="<?= e(url('proposte')) ?>"<?= $active('proposte') ?>>Proposte</a>
      <a href="<?= e(url('foia')) ?>"<?= $active('foia') ?>>Accesso civico</a>
      <a href="<?= e(url('trasparenza')) ?>"<?= $active('trasparenza') ?>>Trasparenza</a>
      <span class="nav-sep"></span>
      <?php if ($u): ?>
        <?php if (is_staff()): ?><a href="<?= e(url('admin/moderazione')) ?>"<?= $active('admin') ?>>Gestione</a><?php endif; ?>
        <a href="<?= e(url('profilo')) ?>"<?= $active('profilo') ?>><?= e(public_name($u['name'])) ?></a>
        <form method="post" action="<?= e(url('esci')) ?>" class="inline"><?= csrf_field() ?><button class="linklike">Esci</button></form>
      <?php else: ?>
        <a href="<?= e(url('accedi')) ?>"<?= $active('accedi') ?>>Accedi</a>
        <a class="btn btn-small" href="<?= e(url('registrati')) ?>">Registrati</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main id="main">
  <?php $flashes = take_flashes(); if ($flashes): ?>
  <div class="wrap flashes" role="status">
    <?php foreach ($flashes as [$type, $msg]): ?>
      <div class="flash flash-<?= e($type) ?>"><?= e($msg) ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?= $content ?>
</main>

<footer class="site-footer">
  <div class="wrap footer-inner">
    <div>
      <strong><?= e($site) ?></strong><br>
      <span class="muted">Piattaforma civica indipendente, non collegata ad alcun ente pubblico né partito.<br>
      Gestita da <?= e(config('site.operator')) ?>.</span>
    </div>
    <nav aria-label="Informazioni">
      <a href="<?= e(url('come-funziona')) ?>">Come funziona</a>
      <a href="<?= e(url('regole')) ?>">Regole</a>
      <a href="<?= e(url('privacy')) ?>">Privacy</a>
      <a href="<?= e(url('dati')) ?>">Dati aperti</a>
      <a href="<?= e((string)config('site.source_url', 'https://github.com/pinetal/miomunicipio')) ?>" rel="noopener">Codice sorgente (EUPL-1.2)</a>
    </nav>
  </div>
  <div class="wrap emergency">Per emergenze e pericoli immediati chiama il <strong>112</strong>. Questa piattaforma non sostituisce i servizi di emergenza né le denunce alle autorità.</div>
</footer>
</body>
</html>
