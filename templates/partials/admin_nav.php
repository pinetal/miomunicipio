<nav class="admin-nav" aria-label="Gestione">
  <a href="<?= e(url('admin/moderazione')) ?>">Moderazione</a>
  <?php if (is_role('admin')): ?>
    <a href="<?= e(url('admin/comuni')) ?>">Comuni</a>
    <a href="<?= e(url('admin/categorie')) ?>">Categorie</a>
    <a href="<?= e(url('admin/utenti')) ?>">Utenti</a>
  <?php endif; ?>
</nav>
