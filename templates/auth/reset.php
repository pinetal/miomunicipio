<section class="wrap narrow page">
  <h1>Scegli una nuova password</h1>
  <form method="post" action="<?= e(url('reimposta')) ?>" class="card stack">
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <label>Nuova password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <div><button class="btn">Salva</button></div>
  </form>
</section>
