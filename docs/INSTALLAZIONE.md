# Guida all'installazione

## Requisiti

- PHP **8.1** o successivo con le estensioni `pdo_sqlite` (oppure `pdo_mysql`), `gd`, `mbstring`; `curl` solo per l'assistente AI; `exif` consigliata (corregge l'orientamento delle foto da smartphone).
- Apache con `mod_rewrite` (la maggior parte degli hosting italiani) oppure nginx.
- Facoltativo: database MySQL 5.7+ / MariaDB 10.3+. Senza, viene usato SQLite.
- HTTPS (obbligatorio in produzione: senza, i browser non concedono la posizione GPS).

## 1. Caricare i file

Carica l'intera cartella sul server (FTP, SFTP o `git clone`).

**Caso consigliato** — puoi scegliere la cartella principale del sito (document root): impostala sulla sottocartella `public/`. Tutto il resto (configurazione, database, codice) resta fuori dalla portata del web.

**Hosting condiviso senza questa possibilità** — carica tutto nella cartella principale: il file `.htaccess` incluso inoltra automaticamente le richieste a `public/` e blocca l'accesso a `config/`, `data/`, `src/` e `templates/`. Verifica dopo l'installazione che `https://tuosito.it/config/config.sample.php` e `https://tuosito.it/data/` rispondano **403 Forbidden**.

## 2. Permessi

Il server web deve poter scrivere in:

```
data/              (database SQLite, log)
public/uploads/    (foto e documenti)
```

Di solito basta `chmod 775` su queste due cartelle.

## 3. Configurazione

```bash
cp config/config.sample.php config/config.php
```

Modifica almeno:

```php
'site' => [
    'name' => 'MioMunicipio',
    'base_url' => 'https://miomunicipio.it',
    'operator' => 'PINET di …',               // titolare del trattamento dei dati
    'operator_email' => 'info@miomunicipio.it',
],
'mail' => [
    'transport' => 'smtp',
    'from' => 'noreply@miomunicipio.it',
    'smtp_host' => 'smtps.example.it',
    'smtp_port' => 465,
    'smtp_secure' => 'ssl',
    'smtp_user' => 'noreply@miomunicipio.it',
    'smtp_pass' => '…',
],
```

### MySQL / MariaDB

Crea un database vuoto in `utf8mb4` dal pannello dell'hosting, poi:

```php
'db' => [
    'driver' => 'mysql',
    'host' => 'localhost',
    'name' => 'nome_database',
    'user' => 'utente',
    'password' => '…',
],
```

Le tabelle vengono create automaticamente alla prima visita.

## 4. Primo avvio

Prima di caricare i file su un server pubblico, imposta in `config/config.php` una **chiave di installazione** (`site.setup_key`) lunga e casuale: senza, chiunque arrivi per primo sul sito potrebbe creare l'account amministratore.

Apri il sito: compare la pagina **Configurazione iniziale**, dove inserisci la chiave e crei l'account amministratore (e, se vuoi, il primo Comune). La pagina si disattiva da sola dopo la creazione dell'amministratore.

Se all'hosting manca qualcosa (versione di PHP, estensioni, permessi di scrittura), al posto del sito compare l'elenco dei requisiti mancanti.

Nota: alcuni hosting tengono in memoria i file PHP per qualche secondo, quindi dopo una modifica a `config/config.php` può servire un attimo prima che abbia effetto.

## 5. Comuni

Da **Gestione → Comuni** aggiungi i Comuni uno per uno oppure importa un CSV:

```
nome;provincia;email_segnalazioni;pec;email_foia;url_trasparenza
Alessandria;AL;urp@…;protocollo@pec.…;;https://…
```

- **email_segnalazioni**: dove arrivano le segnalazioni inoltrate (di solito l'URP o l'ufficio tecnico).
- **pec**: usata per consegnare le proposte; viene suggerita ai cittadini per le richieste FOIA se manca `email_foia`. Gli indirizzi PEC ufficiali sono su [indicepa.gov.it](https://www.indicepa.gov.it).
- **url_trasparenza**: link alla sezione "Amministrazione trasparente" del sito del Comune.

## 6. nginx

```nginx
server {
    server_name miomunicipio.it;
    root /var/www/miomunicipio/public;
    index index.php;
    client_max_body_size 25M;

    location / { try_files $uri /index.php$is_args$args; }
    location ~ ^/uploads/.*\.(php|phtml|phar)$ { deny all; }
    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

## 7. Limiti di caricamento

Per foto da smartphone e documenti PDF, nel `php.ini` (o `.user.ini`) dell'hosting:

```
upload_max_filesize = 20M
post_max_size = 25M
```

## 8. Assistente AI (facoltativo)

Inserisci una chiave API di Anthropic in `ai.anthropic_api_key`. Nel modulo FOIA comparirà il pulsante "Scrivi la richiesta per me", che trasforma la domanda del cittadino in oggetto ed elenco puntuale dei documenti. Ogni utente può usarlo al massimo 10 volte l'ora. Il costo dipende dall'uso: imposta un limite di spesa nella console di Anthropic. Ricordati di aggiornare l'informativa privacy (il testo compare già automaticamente quando l'assistente è attivo).

## 9. Petizioni formali

Per ogni Comune, in **Gestione → Comuni**, puoi indicare l'articolo dello Statuto che disciplina le petizioni (es. "art. 12 dello Statuto comunale"), le firme richieste e i giorni entro cui il Comune deve rispondere. Leggi lo Statuto prima di compilare: le regole variano molto (alcuni chiedono la residenza, altri firme autenticate). Se il riferimento è vuoto, nel Comune si possono fare solo proposte. I campi si possono importare anche da CSV (`statuto_rif;petizione_firme;petizione_giorni`).

## 10. Invio delle richieste FOIA dalla piattaforma (facoltativo)

Serve una casella email dedicata, ad esempio `foia@tuodominio.it`, leggibile via IMAP:

```php
'foia_mailbox' => [
    'address' => 'foia@tuodominio.it',
    'plus_addressing' => false,   // true se la casella accetta foia+codice@tuodominio.it
    'imap_host' => 'imap.tuodominio.it',
    'imap_port' => 993,
    'imap_ssl'  => true,
    'imap_user' => 'foia@tuodominio.it',
    'imap_pass' => '…',
],
```

Le richieste partono dall'indirizzo `mail.from` con il nome del cittadino, e indicano come indirizzo di risposta la casella dedicata. Ogni richiesta ha un codice `[FOIA-numero-codice]` nell'oggetto: le risposte vengono collegate automaticamente (anche senza plus addressing, purché l'ente risponda mantenendo l'oggetto). I messaggi non collegati vengono segnalati agli amministratori.

Le risposte restano private finché il cittadino (o un moderatore) non decide di pubblicarle. Gli allegati ammessi sono documenti, immagini e archivi comuni (pdf, p7m, doc/docx, xls/xlsx, odt/ods, csv, zip…); i file eseguibili vengono scartati.

Attenzione: molte caselle PEC rifiutano i messaggi provenienti da email ordinarie. Per l'invio dalla piattaforma indica per ogni Comune un'**email per l'accesso civico** ordinaria; se c'è solo la PEC, al cittadino viene mostrato un avviso.

Sul piano legale, l'invio da email ordinaria per conto del cittadino è accettato da molti enti, ma alcuni possono chiedere un documento d'identità: il cittadino resta sempre libero di inviare dalla propria PEC.

## 11. Attività periodiche (cron)

Per leggere le risposte e inviare i promemoria delle scadenze, esegui ogni 15-30 minuti:

```
php /percorso/miomunicipio/bin/cron.php
```

In Plesk: **Operazioni pianificate** → Esegui uno script PHP. Se l'hosting non lo permette, imposta `'cron_key' => 'una-chiave-lunga'` e fai chiamare periodicamente l'indirizzo `https://tuosito.it/cron?key=una-chiave-lunga` (dal pannello o da un servizio di cron esterno).

## 12. Backup

Salva regolarmente:

- `data/miomunicipio.sqlite` (oppure il dump del database MySQL);
- `public/uploads/`;
- `config/config.php`.

## 13. Aggiornamenti

Fai un backup, poi sostituisci i file mantenendo `config/config.php`, `data/` e `public/uploads/`. Tabelle e colonne nuove vengono create automaticamente alla prima visita, senza perdere i dati esistenti.
