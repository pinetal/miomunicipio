<section class="wrap narrow page">
  <h1>Recupera la password</h1>
  <form method="post" action="<?= e(url('password-dimenticata')) ?>" class="card stack">
    <?= csrf_field() ?>
    <label>Email con cui ti sei registrato<input type="email" name="email" required autocomplete="email"></label>
    <div><button class="btn">Inviami il link</button></div>
  </form>
</section>
