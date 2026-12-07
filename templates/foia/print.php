<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<title><?= e($title) ?></title>
<style>
  @page { size: A4; margin: 2.5cm 2.2cm; }
  body { font: 12pt/1.55 Georgia, "Times New Roman", serif; color: #111; max-width: 17cm; margin: 2rem auto; padding: 0 1rem; }
  pre { white-space: pre-wrap; font: inherit; margin: 0; }
  .bar { font: 14px system-ui, sans-serif; margin-bottom: 2rem; padding: .75rem 1rem; background: #f1f5f9; border-radius: 8px; }
  .bar button { font: inherit; padding: .4rem .9rem; cursor: pointer; }
  @media print { .bar { display: none; } body { margin: 0; padding: 0; } }
</style>
</head>
<body>
<div class="bar">Controlla il testo, poi <button onclick="window.print()">Stampa o salva in PDF</button></div>
<pre><?= e($text) ?></pre>
</body>
</html>
