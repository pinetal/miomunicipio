<section class="wrap narrow page prose">
  <h1>Dati aperti</h1>
  <p class="lead">Tutti i dati pubblici della piattaforma sono scaricabili e riutilizzabili con licenza <a href="https://creativecommons.org/licenses/by/4.0/deed.it" rel="noopener">Creative Commons Attribuzione 4.0</a>, citando la fonte "<?= e(config('site.name')) ?>".</p>
  <ul class="downloads">
    <li><a href="<?= e(url('dati/segnalazioni.geojson')) ?>">Segnalazioni — GeoJSON</a> <span class="muted">(per mappe e GIS, es. QGIS, uMap)</span></li>
    <li><a href="<?= e(url('dati/segnalazioni.csv')) ?>">Segnalazioni — CSV</a></li>
    <li><a href="<?= e(url('dati/proposte.csv')) ?>">Proposte — CSV</a></li>
    <li><a href="<?= e(url('dati/foia.csv')) ?>">Registro delle richieste di accesso civico — CSV</a></li>
  </ul>
  <p>I file CSV usano il punto e virgola come separatore e la codifica UTF-8, così si aprono correttamente in Excel e LibreOffice. I dati non contengono informazioni personali degli utenti.</p>
</section>
