<?php $needsMap = true; ?>
<section class="wrap narrow page">
  <h1>Nuova segnalazione</h1>
  <p class="lead">Descrivi il problema, indica il punto sulla mappa e, se puoi, aggiungi una foto. Un moderatore la verifica e la inoltra all'indirizzo ufficiale del Comune.</p>

  <form method="post" action="<?= e(url('segnalazioni/nuova')) ?>" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?>
    <div class="grid-2">
      <label>Comune
        <select name="comune_id" required>
          <option value="">Scegli…</option>
          <?php foreach ($comuni as $c): ?><option value="<?= (int)$c['id'] ?>"<?= old('comune_id') == $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Categoria
        <select name="category_id" required>
          <option value="">Scegli…</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"<?= old('category_id') == $c['id'] ? ' selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>

    <label>Titolo<input type="text" name="title" required minlength="5" maxlength="120" placeholder="es. Buca profonda davanti al civico 12" value="<?= e(old('title')) ?>"></label>

    <label>Descrizione
      <textarea name="description" rows="5" required minlength="15" placeholder="Da quanto tempo c'è il problema? È pericoloso? Per chi?"><?= e(old('description')) ?></textarea>
    </label>

    <fieldset>
      <legend>Dove si trova?</legend>
      <p class="small muted">Tocca la mappa per posizionare il segnaposto, oppure usa la tua posizione.</p>
      <button type="button" class="btn btn-small btn-ghost" data-locate>📍 Usa la mia posizione</button>
      <div class="map" id="picker-map" data-picker></div>
      <input type="hidden" name="lat" value="<?= e(old('lat')) ?>">
      <input type="hidden" name="lng" value="<?= e(old('lng')) ?>">
      <label>Indirizzo o riferimento (facoltativo)<input type="text" name="address" maxlength="250" placeholder="es. Via Roma 12, angolo Piazza Garibaldi" value="<?= e(old('address')) ?>"></label>
    </fieldset>

    <label>Foto (facoltativa)
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="environment">
      <small class="muted">JPG, PNG o WebP fino a <?= (int)config('upload_max_mb', 8) ?> MB. La posizione GPS e gli altri dati nascosti della foto vengono eliminati automaticamente.</small>
    </label>

    <div class="notice">
      <strong>Prima di inviare</strong>
      <ul>
        <li>Niente volti riconoscibili, targhe leggibili o dati personali: la segnalazione sarà pubblica.</li>
        <li>Descrivi il problema, non le persone: niente accuse né insulti.</li>
        <li>Per emergenze e pericoli immediati chiama il <strong>112</strong>.</li>
      </ul>
      <label class="check"><input type="checkbox" name="conferma" value="1" required> <span>Ho letto e rispetto le <a href="<?= e(url('regole')) ?>" target="_blank">regole di partecipazione</a>.</span></label>
    </div>

    <div><button class="btn btn-lg">Invia segnalazione</button></div>
  </form>
</section>
