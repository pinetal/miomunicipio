<section class="wrap narrow page">
  <h1>Accedi</h1>
  <form method="post" action="<?= e(url('accedi')) ?>" class="card stack">
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e(old('email')) ?>"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <div class="row-between">
      <button class="btn">Accedi</button>
      <a href="<?= e(url('password-dimenticata')) ?>">Password dimenticata?</a>
    </div>
  </form>
  <p>Non hai un account? <a href="<?= e(url('registrati')) ?>">Registrati gratuitamente</a>.</p>
</section>
