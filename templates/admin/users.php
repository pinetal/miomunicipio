<section class="wrap page">
  <?php partial('admin_nav'); ?>
  <h1>Utenti</h1>
  <form method="get" class="filters"><label>Cerca<input type="search" name="q" value="<?= e($q) ?>" placeholder="nome o email"></label><button class="btn btn-ghost">Cerca</button></form>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Nome</th><th>Email</th><th>Iscritto</th><th>Email confermata</th><th>Ruolo e stato</th></tr></thead>
      <tbody>
      <?php foreach ($users as $x): ?>
        <tr>
          <td><?= e($x['name']) ?></td>
          <td><?= e($x['email']) ?></td>
          <td><?= e(fmt_date($x['created_at'])) ?></td>
          <td><?= $x['verified_at'] ? 'Sì' : 'No' ?></td>
          <td>
            <form method="post" action="<?= e(url('admin/utenti/' . $x['id'])) ?>" class="row-form"><?= csrf_field() ?>
              <select name="role" aria-label="Ruolo">
                <?php foreach (['citizen' => 'Cittadino', 'moderator' => 'Moderatore', 'admin' => 'Amministratore'] as $k => $l): ?>
                  <option value="<?= $k ?>"<?= $x['role'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
              </select>
              <label class="check"><input type="checkbox" name="blocked" value="1"<?= $x['blocked'] ? ' checked' : '' ?>> <span>Sospeso</span></label>
              <button class="btn btn-small btn-ghost">Salva</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php partial('pagination', ['pg' => $pg]); ?>
</section>
