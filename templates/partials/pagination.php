<?php if ($pg['pages'] > 1):
    $q = $_GET; ?>
<nav class="pagination" aria-label="Pagine">
  <?php if ($pg['page'] > 1): $q['pagina'] = $pg['page'] - 1; ?>
    <a href="?<?= e(http_build_query($q)) ?>">‹ Precedente</a>
  <?php endif; ?>
  <span>Pagina <?= (int)$pg['page'] ?> di <?= (int)$pg['pages'] ?></span>
  <?php if ($pg['page'] < $pg['pages']): $q['pagina'] = $pg['page'] + 1; ?>
    <a href="?<?= e(http_build_query($q)) ?>">Successiva ›</a>
  <?php endif; ?>
</nav>
<?php endif; ?>
