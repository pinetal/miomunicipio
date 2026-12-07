# MioMunicipio

**Piattaforma civica open source per segnalare problemi, proporre soluzioni e chiedere documenti pubblici ai Comuni italiani.**

MioMunicipio è un sito indipendente, pensato per essere gestito da un'associazione, un gruppo di cittadini o un'azienda del territorio, che si affianca ai canali ufficiali dei Comuni. Non li sostituisce: li rende più facili da usare e rende pubblico l'esito di ogni richiesta.

| Sezione | Cosa fa |
|---|---|
| **Segnalazioni** | Il cittadino segnala un problema (buca, lampione, rifiuti, barriera architettonica…) con mappa e foto. Un moderatore verifica e inoltra via email all'indirizzo ufficiale del Comune. Cronologia pubblica, "Anch'io", commenti, chiusura quando il problema è risolto. |
| **Proposte e petizioni** | Idee dei cittadini con argomenti a favore e contro votabili, discussione e raccolta di sostegni da utenti con email verificata. Al raggiungimento della soglia la proposta viene consegnata via PEC al Comune e la risposta pubblicata. Dove è configurato lo Statuto comunale, **petizioni formali** (art. 8 TUEL) con elenco dei firmatari consenzienti, documento formale e termine di risposta. |
| **Accesso civico (FOIA)** | Procedura guidata che genera una richiesta di accesso civico generalizzato (art. 5, c. 2, d.lgs. 33/2013) formalmente corretta, scadenzario (30 giorni, riesame 20 giorni), lettera di riesame pronta e **registro pubblico** di richieste ed esiti, senza dati personali. **Richieste multiple** a più Comuni con tabella di confronto. **Invio dalla piattaforma** facoltativo, sul modello di Alaveteli: le risposte degli enti, con gli allegati, vengono lette da una casella IMAP e collegate alla richiesta. Assistente AI facoltativo. |
| **Trasparenza** | Cruscotto per Comune: segnalazioni inoltrate e con risposta, tempo medio di risposta, richieste rimaste senza esito, FOIA accolte e scadute. |
| **Dati aperti** | Esportazione in GeoJSON e CSV con licenza CC BY 4.0. |

## Caratteristiche

- **PHP 8.1+ senza dipendenze**: nessun Composer, nessun framework. Si installa copiando i file su un normale hosting condiviso.
- **SQLite** (zero configurazione) oppure **MySQL/MariaDB**. Lo schema del database si crea da solo al primo avvio.
- **Privacy by design**: in pubblico compare solo "Nome I."; le foto vengono ridimensionate e ricodificate eliminando i dati EXIF (compresa la posizione GPS); nel registro FOIA non compaiono mai nomi o recapiti; nessun cookie di profilazione, nessun font o script esterno (Leaflet è incluso nel pacchetto); cancellazione dell'account con anonimizzazione dei contenuti.
- **Moderazione**: pubblicazione previa verifica (disattivabile), segnalazione di contenuti inappropriati, commenti nascondibili, sospensione degli account, ruoli cittadino / moderatore / amministratore.
- **Sicurezza**: token CSRF su ogni modulo, password con `password_hash`, query preparate, escape di tutto l'output, campo trappola contro i bot, limite di segnalazioni giornaliere, cartella dei caricamenti senza esecuzione di script.
- **Email** via file di log (sviluppo), `mail()` di PHP o SMTP con STARTTLS/SSL.
- **Accessibile e responsive**: HTML semantico, navigazione da tastiera, contrasti adeguati, funziona da smartphone (posizione GPS e fotocamera dal modulo di segnalazione).
- **Multi-Comune**: un'unica installazione può servire tutti i Comuni di una provincia; importazione degli indirizzi da CSV.

## Installazione rapida

```bash
git clone https://github.com/pinetal/miomunicipio.git
cd miomunicipio
php -S localhost:8080 -t public bin/router.php
```

Apri <http://localhost:8080>: al primo avvio la piattaforma chiede di creare l'account amministratore.

Per la messa online su un hosting vero (Apache, nginx, hosting condiviso) segui la [guida all'installazione](docs/INSTALLAZIONE.md).

## Configurazione

Copia `config/config.sample.php` in `config/config.php` e modifica:

- nome del sito, gestore (titolare del trattamento) e URL;
- database (`sqlite` o `mysql`);
- invio email (`log`, `mail` o `smtp`);
- centro iniziale della mappa;
- soglia di sostegni per le proposte, limiti, moderazione;
- chiave API di Anthropic se vuoi attivare l'assistente che scrive le richieste FOIA (facoltativo).

Poi, dal pannello **Gestione → Comuni**, aggiungi i Comuni con l'email per le segnalazioni, la PEC (la trovi su [indicepa.gov.it](https://www.indicepa.gov.it)) e l'eventuale email per l'accesso civico.

## Struttura

```
public/            cartella pubblica (document root): index.php, assets, uploads
src/               logica: database, email, router, assistente AI
src/routes/        i moduli: auth, reports, proposals, foia, pages, data, admin
templates/         pagine HTML (PHP semplice)
config/            configurazione
data/              database SQLite e log (non accessibile dal web)
docs/              documentazione
bin/cron.php       attività periodiche (risposte FOIA via email, promemoria)
tests/             test end-to-end (e2e.py, e2e_v2.py)
bin/router.php     router per il server di sviluppo di PHP
```

## Prima della messa online

- Adatta l'**informativa privacy** (`templates/pages/privacy.php`) alla tua organizzazione: è un modello, non un parere legale.
- Configura l'invio **email** e verifica che arrivino (link di conferma, notifiche, inoltri ai Comuni).
- Nomina almeno un **moderatore** oltre all'amministratore.
- Avvisa i Comuni: un messaggio di presentazione all'URP aiuta molto ad avere risposte.

## Contribuire

Segnalazioni di bug, proposte e pull request sono benvenute: leggi [CONTRIBUTING.md](CONTRIBUTING.md). Il progetto è scritto in italiano perché è pensato per i Comuni italiani.

## Licenza

Copyright © 2026 PINET – Giancarlo Finesso e contributori.

Distribuito con licenza **[EUPL-1.2](LICENSE)** (European Union Public Licence), la licenza open source dell'Unione Europea, compatibile con GPL, AGPL, LGPL e altre licenze copyleft e adatta al riuso nella pubblica amministrazione. Chi modifica il software e lo mette a disposizione di altri, anche solo come servizio online, deve rendere disponibile il codice sorgente delle modifiche.

Componenti inclusi: [Leaflet](https://leafletjs.com) 1.9.4 (licenza BSD-2-Clause, `public/assets/vendor/leaflet/LICENSE`). Mappe © contributori di [OpenStreetMap](https://www.openstreetmap.org/copyright).
