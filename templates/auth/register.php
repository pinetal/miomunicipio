<section class="wrap narrow page">
  <h1>Registrati</h1>
  <p class="lead">Serve un account con email verificata per segnalare, proporre e sostenere: così ogni sostegno corrisponde a una persona reale.</p>
  <form method="post" action="<?= e(url('registrati')) ?>" class="card stack">
    <?= csrf_field() ?>
    <label>Nome e cognome<input type="text" name="name" required minlength="3" autocomplete="name" value="<?= e(old('name')) ?>">
      <small class="muted">Pubblicamente comparirà solo il nome e l'iniziale del cognome (es. "Mario R.").</small></label>
    <label>Email<input type="email" name="email" required autocomplete="email" value="<?= e(old('email')) ?>"></label>
    <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password">
      <small class="muted">Almeno 8 caratteri.</small></label>
    <label class="check"><input type="checkbox" name="privacy" value="1" required>
      <span>Ho letto l'<a href="<?= e(url('privacy')) ?>" target="_blank">informativa sulla privacy</a> e accetto le <a href="<?= e(url('regole')) ?>" target="_blank">regole di partecipazione</a>.</span></label>
    <div><button class="btn">Crea account</button></div>
  </form>
  <p>Hai già un account? <a href="<?= e(url('accedi')) ?>">Accedi</a>.</p>
</section>
