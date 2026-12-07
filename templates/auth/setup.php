<section class="wrap narrow page">
  <h1>Benvenuto in <?= e(config('site.name')) ?></h1>
  <p class="lead">Primo avvio: crea l'account amministratore. Potrai nominare altri moderatori in seguito.</p>
  <?php if (!is_file(MM_ROOT . '/config/config.php')): ?>
    <div class="flash flash-warning">Stai usando la configurazione predefinita (database SQLite, email scritte su <code>data/mail.log</code>). Per l'uso reale copia <code>config/config.sample.php</code> in <code>config/config.php</code> e imposta nome del sito, gestore e invio email.</div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('configurazione')) ?>" class="card stack">
    <?= csrf_field() ?>
    <?php if ((string)config('site.setup_key', '') !== ''): ?>
    <label>Chiave di installazione<input type="password" name="setup_key" required autocomplete="off">
      <small class="muted">È la voce <code>setup_key</code> in <code>config/config.php</code>.</small></label>
    <?php endif; ?>
    <label>Nome e cognome<input type="text" name="name" required value="<?= e(old('name')) ?>"></label>
    <label>Email<input type="email" name="email" required value="<?= e(old('email')) ?>"></label>
    <label>Password<input type="password" name="password" required minlength="10" autocomplete="new-password">
      <small class="muted">Almeno 10 caratteri.</small></label>
    <fieldset>
      <legend>Primo Comune (facoltativo)</legend>
      <div class="grid-2">
        <label>Nome<input type="text" name="comune" placeholder="es. Alessandria" value="<?= e(old('comune')) ?>"></label>
        <label>Provincia<input type="text" name="provincia" maxlength="4" placeholder="AL" value="<?= e(old('provincia')) ?>"></label>
      </div>
    </fieldset>
    <div><button class="btn">Crea amministratore</button></div>
  </form>
</section>
