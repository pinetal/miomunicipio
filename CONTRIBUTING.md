# Contribuire a MioMunicipio

Grazie per l'interesse! MioMunicipio è software civico: ogni miglioramento serve a tutti i Comuni che lo usano.

## Come contribuire

- **Segnalare un problema**: apri una *issue* descrivendo cosa succede, cosa ti aspettavi e come riprodurlo.
- **Proporre una funzione**: apri una *issue* spiegando il bisogno concreto (meglio se di un Comune o di un gruppo di cittadini reale).
- **Inviare codice**: fai un *fork*, crea un ramo, apri una *pull request* con una descrizione chiara.

## Principi del progetto

1. **Installabile da chiunque**: niente dipendenze che richiedano Composer, Node o un server dedicato. Deve funzionare su un hosting condiviso da pochi euro al mese.
2. **Privacy prima di tutto**: nessun tracciamento, nessuna risorsa esterna non necessaria, minimo indispensabile di dati personali pubblici.
3. **Affiancare, non sostituire**: la piattaforma porta le richieste ai canali ufficiali dei Comuni e rende pubblici gli esiti.
4. **Neutralità**: nessuna funzione pensata per la propaganda politica.
5. **Accessibilità**: HTML semantico, uso da tastiera e da smartphone.

## Sviluppo

```bash
php -S localhost:8080 -t public bin/router.php
```

Con la configurazione predefinita le email vengono scritte in `data/mail.log` invece di essere inviate.

Stile del codice: PHP 8.1, `declare(strict_types=1)`, PSR-12 quando possibile, query sempre preparate, output sempre passato da `e()`, ogni modulo POST protetto da `verify_post()`.

## Licenza dei contributi

Inviando un contributo accetti che sia distribuito con la licenza del progetto, [EUPL-1.2](LICENSE).
