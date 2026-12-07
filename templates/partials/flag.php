<details class="flag-box">
  <summary>Segnala un contenuto inappropriato</summary>
  <form method="post" action="<?= e(url($base . '/abuso')) ?>"><?= csrf_field() ?>
    <label>Cosa non va? (dati personali, offese, contenuto falso…)<textarea name="reason" rows="2" required minlength="5"></textarea></label>
    <button class="btn btn-small btn-ghost">Invia ai moderatori</button>
  </form>
</details>
