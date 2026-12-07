<section class="wrap page">
  <?php partial('admin_nav'); ?>
  <h1>Categorie delle segnalazioni</h1>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Icona</th><th>Nome</th><th>Ordine</th><th>Attiva</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): ?>
        <tr><td colspan="5">
          <form method="post" action="<?= e(url('admin/categorie')) ?>" class="row-form"><?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <input type="text" name="icon" value="<?= e($c['icon']) ?>" class="w-icon" aria-label="Icona">
            <input type="text" name="name" value="<?= e($c['name']) ?>" required aria-label="Nome">
            <input type="number" name="position" value="<?= (int)$c['position'] ?>" class="w-num" aria-label="Ordine">
            <label class="check"><input type="checkbox" name="active" value="1"<?= $c['active'] ? ' checked' : '' ?>> <span>Attiva</span></label>
            <button class="btn btn-small btn-ghost">Salva</button>
          </form>
        </td></tr>
      <?php endforeach; ?>
        <tr><td colspan="5">
          <form method="post" action="<?= e(url('admin/categorie')) ?>" class="row-form"><?= csrf_field() ?>
            <input type="text" name="icon" placeholder="🔧" class="w-icon" aria-label="Icona">
            <input type="text" name="name" placeholder="Nuova categoria" required aria-label="Nome">
            <input type="number" name="position" value="<?= count($categories) ?>" class="w-num" aria-label="Ordine">
            <input type="hidden" name="active" value="1">
            <button class="btn btn-small">Aggiungi</button>
          </form>
        </td></tr>
      </tbody>
    </table>
  </div>
</section>
