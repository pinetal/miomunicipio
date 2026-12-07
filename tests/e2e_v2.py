"""Test end-to-end delle estensioni 0.2: argomenti, petizioni, FOIA multipla, invio dalla piattaforma.

Richiede un'installazione pulita con config/config.php che attivi la casella FOIA, ad esempio:
    'foia_mailbox' => ['address' => 'foia@example.org', 'plus_addressing' => true, ...],
    'cron_key' => 'chiave-cron-di-prova',
e trasporto email 'log'. Avvio:
    php -S 127.0.0.1:8080 -t public bin/router.php
    python3 tests/e2e_v2.py
"""
import re, requests, sys, os, subprocess, datetime
B = os.environ.get("MM_URL", "http://127.0.0.1:8080")
ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
MAIL = os.path.join(ROOT, "data", "mail.log")
fails = []
def check(cond, msg):
    print(("OK   " if cond else "FAIL ") + msg)
    if not cond: fails.append(msg)
def csrf(s, path):
    r = s.get(B + path); m = re.search(r'name="_csrf" value="([^"]+)"', r.text)
    return m.group(1) if m else None, r
def post(s, path, data, files=None, src=None):
    t, _ = csrf(s, src or path); d = dict(data); d["_csrf"] = t
    return s.post(B + path, data=d, files=files)
def maillog(): return open(MAIL).read() if os.path.exists(MAIL) else ""
def user(name, email):
    s = requests.Session()
    post(s, "/registrati", {"name": name, "email": email, "password": "segreta123", "privacy": "1"})
    tok = re.findall(r"conferma\?t=([0-9a-f]+)", maillog())[-1]; s.get(B + "/conferma?t=" + tok)
    return s

admin = requests.Session()
r = post(admin, "/configurazione", {"name": "Ada Admin", "email": "admin@example.org", "password": "passwordlunga1", "comune": "Alessandria", "provincia": "AL"})
check("/admin/comuni" in r.url, "setup")
csv = ("nome;provincia;email_segnalazioni;pec;email_foia;url_trasparenza;statuto_rif;petizione_firme;petizione_giorni\n"
       "Alessandria;AL;urp@al.example.it;pec@al.example.it;foia@al.example.it;;art. 12 dello Statuto comunale;3;60\n"
       "Valenza;AL;urp@va.example.it;pec@va.example.it;;;;;\n"
       "Tortona;AL;urp@to.example.it;;foia@to.example.it;;;;\n"
       "Ovada;AL;;;;;;;\n")
r = post(admin, "/admin/comuni/importa", {}, files={"csv": ("c.csv", csv.encode())}, src="/admin/comuni")
check("3 Comuni aggiunti, 1 aggiornati" in r.text, "csv import with statute columns")
check("art. 12 dello Statuto comunale · 3 firme" in r.text, "statute shown in admin table")
page = admin.get(B + "/admin/comuni").text
ids = dict((n, i) for i, n in re.findall(r'modifica=(\d+)#form-comune">Modifica</a></td>\s*</tr>', page) and [] or [])
rows = re.findall(r'<td>([^<(]+?)(?: \(AL\))?</td>.*?modifica=(\d+)', page, re.S)
cid = {n.strip(): i for n, i in rows}
check(set(["Alessandria", "Valenza", "Tortona", "Ovada"]) <= set(cid), "comuni ids found")

mario = user("Mario Rossi", "mario@example.org")
lucia = user("Lucia Bianchi", "lucia@example.org")
gino = user("Gino Verdi", "gino@example.org")

# ---------- Petizione ----------
form = mario.get(B + "/proposte/nuova").text
check('data-statuto="art. 12 dello Statuto comunale"' in form, "petition option data in form")
r = post(mario, "/proposte/nuova", {"comune_id": cid["Alessandria"], "kind": "petizione", "resident": "1",
    "title": "Più panchine nei giardini pubblici", "summary": "Installare dieci nuove panchine nei giardini della stazione.",
    "body": "Il problema: i giardini sono frequentati da anziani e famiglie ma ci sono poche sedute. La soluzione: dieci panchine. Costi stimati: 5.000 euro. Benefici: spazio pubblico più vivibile."})
pid = re.search(r"/proposte/(\d+)", r.url).group(1)
post(admin, "/admin/modera", {"entity": "proposal", "id": pid, "action": "approve"}, src="/admin/moderazione")
r = requests.get(B + "/proposte/" + pid)
check("Petizione formale" in r.text and "1 <span>firme su 3" in r.text, "petition public, threshold from statute")
check("Mario Rossi" not in r.text, "signer full name not public")
t, _ = csrf(lucia, "/proposte/" + pid)
r = lucia.post(B + f"/proposte/{pid}/sostieni", data={"_csrf": t})
check("acconsentire" in r.text, "signing without consent rejected")
r = post(lucia, f"/proposte/{pid}/sostieni", {"firma": "1", "resident": "1"}, src="/proposte/" + pid)
check("firma è stata registrata" in r.text and "2 <span>firme" in r.text, "petition signed")
r = post(gino, f"/proposte/{pid}/sostieni", {"firma": "1"}, src="/proposte/" + pid)
check("3 <span>firme" in r.text, "third signature")
check("Petizione pronta" in maillog() or "petizione" in maillog().lower(), "staff notified at threshold")
doc = mario.get(B + f"/proposte/{pid}/documento").text
check("art. 12 dello Statuto comunale" in doc and "Lucia Bianchi" in doc and "Gino Verdi" in doc and "dichiara di risiedere" in doc, "petition document with signers")
check(gino.get(B + f"/proposte/{pid}/documento").status_code == 403, "document restricted to author/staff")
r = post(admin, f"/proposte/{pid}/consegna", {}, src="/proposte/" + pid)
check("Petizione consegnata" in r.text, "petition delivered")
log = maillog().split("=" * 70)[-3:]
sent = [b for b in log if "A: pec@al.example.it" in b]
check(sent and "ELENCO DEI FIRMATARI" in sent[0] and "Lucia Bianchi" in sent[0], "delivery email to PEC with signers")
due = (datetime.date.today() + datetime.timedelta(days=60))
r = requests.get(B + "/proposte/" + pid)
check("deve rispondere entro il" in r.text, "statutory deadline shown")
# proposal (non-petition) in Comune without statute
r = post(mario, "/proposte/nuova", {"comune_id": cid["Valenza"], "kind": "petizione",
    "title": "Pista ciclabile verso la stazione", "summary": "Collegare il centro alla stazione con una pista ciclabile protetta.",
    "body": "Il problema: chi va in stazione in bici deve passare su strade trafficate. La soluzione: una pista protetta di 1,2 km. Costi e tempi da stimare con l'ufficio tecnico comunale."})
pid2 = re.search(r"/proposte/(\d+)", r.url).group(1)
post(admin, "/admin/modera", {"entity": "proposal", "id": pid2, "action": "approve"}, src="/admin/moderazione")
check("Petizione formale" not in requests.get(B + "/proposte/" + pid2).text, "kind falls back to proposta without statute")

# ---------- Argomenti ----------
r = post(lucia, f"/proposte/{pid2}/argomenti", {"side": "pro", "body": "Più sicurezza per chi va al lavoro in bici."}, src="/proposte/" + pid2)
check("Argomento aggiunto" in r.text, "argument pro added")
r = post(gino, f"/proposte/{pid2}/argomenti", {"side": "contro", "body": "Toglierebbe parcheggi in una via già stretta."}, src="/proposte/" + pid2)
aid = re.findall(r'id="arg-(\d+)"', r.text)
check(len(aid) == 2, "two arguments shown")
r = post(mario, f"/argomenti/{aid[0]}/utile", {}, src="/proposte/" + pid2)
check("Utile · 1" in r.text, "argument vote")
r = post(mario, f"/argomenti/{aid[0]}/utile", {}, src="/proposte/" + pid2)
check("Utile · 0" in r.text, "argument vote toggled off")
r = post(lucia, f"/proposte/{pid2}/argomenti", {"side": "pro", "body": "corto"}, src="/proposte/" + pid2)
check("tra 10 e 600" in r.text, "argument length validated")
r = post(requests.Session(), f"/argomenti/{aid[1]}/abuso", {"reason": "contenuto di prova da verificare"}, src="/proposte/" + pid2)
check("moderatore" in r.text, "argument flag")
check("Argomento: «Toglierebbe" in admin.get(B + "/admin/moderazione").text, "flag listed in moderation")
fid = re.search(r'admin/abusi/(\d+)', admin.get(B + "/admin/moderazione").text).group(1)
post(admin, f"/admin/abusi/{fid}", {"action": "hide"}, src="/admin/moderazione")
check("Toglierebbe" not in requests.get(B + "/proposte/" + pid2).text, "hidden argument not public")
check("Toglierebbe" in admin.get(B + "/proposte/" + pid2).text, "staff still sees hidden argument")
r = post(lucia, f"/proposte/{pid2}/commenta", {"body": "Commento da nascondere per prova"}, src="/proposte/" + pid2)
cmid = re.findall(r'action="/commenti/(\d+)/abuso"', r.text)[-1]
post(admin, f"/admin/commenti/{cmid}", {}, src="/proposte/" + pid2)
check("Commento da nascondere" not in requests.get(B + "/proposte/" + pid2).text, "hidden comment not public")
check("Commento da nascondere" in admin.get(B + "/proposte/" + pid2).text, "staff still sees hidden comment")
tt = requests.get(B + "/trasparenza").text
check("Petizioni oltre il termine" in tt, "transparency petitions column")

# ---------- FOIA multipla ----------
t, _ = csrf(mario, "/foia/nuova")
r = mario.post(B + "/foia/nuova", data=[("_csrf", t), ("multi", "1"), ("comuni[]", cid["Alessandria"]), ("comuni[]", cid["Valenza"]),
    ("comuni[]", cid["Tortona"]), ("comuni[]", cid["Ovada"]), ("comune_id", ""), ("subject", "Contratti di illuminazione pubblica 2024-2026"),
    ("body", "- Contratti in essere per la gestione dell'illuminazione pubblica\n- Spesa annua 2024 e 2025"), ("contact", "mario@example.org"), ("format", "elettronico")])
check("/foia/campagne/" in r.url and "per 4 Comuni" in r.text, "multi request created")
bid = re.search(r"/foia/campagne/(\d+)", r.url).group(1)
check(requests.get(B + "/foia/campagne/" + bid).status_code == 404, "campaign not public while all drafts")
mail_before = maillog()
r = post(mario, f"/foia/campagne/{bid}/invia", {"mode": "piattaforma", "autorizzo": "1"}, src="/foia/campagne/" + bid)
check("Richieste inviate: 3" in r.text and "Ovada" in r.text, "platform send: 3 sent, Ovada skipped (no address)")
new = maillog()[len(mail_before):]
check("A: foia@al.example.it" in new and "A: pec@va.example.it" in new and "A: foia@to.example.it" in new, "sent to email_foia, else PEC")
check("Da: Mario Rossi tramite" in new, "from name = citizen via platform")
refs = re.findall(r"Rispondi a: (foia\+foia-(\d+)-([0-9a-f]{8})@example\.org)", new)
check(len(refs) == 3, "plus-address reply-to per request")
check("Copia della tua richiesta" in new, "citizen receives copy")
r = requests.get(B + "/foia/campagne/" + bid)
check(r.status_code == 200 and "Valenza" in r.text and "Ovada" not in r.text, "public campaign shows sent ones only")
r = post(mario, f"/foia/campagne/{bid}/invia", {"mode": "manuale", "sent_at": datetime.date.today().isoformat()}, src="/foia/campagne/" + bid)
check("Richieste inviate: 1" in r.text, "remaining draft marked as sent manually")
check("Richieste a più Comuni" in requests.get(B + "/foia").text, "campaign listed on FOIA index")
letter = [b for b in new.split("=" * 70) if "A: foia@al.example.it" in b][0]
check("[FOIA-" in letter and "Data: " in letter and "Firma ____" not in letter, "platform letter: reference and no signature line")
check("mario@example.org" not in letter.split("Oggetto:")[1].split("CHIEDE")[0], "letter uses platform reply address as contact")

# ---------- Risposta in arrivo ----------
addr, foia_id, tok = refs[0]
raw = (f"From: Ufficio URP <urp@al.example.it>\r\nTo: {addr}\r\nSubject: =?UTF-8?Q?Re:_Richiesta_di_accesso_civico_=E2=80=93_risposta?=\r\n"
       f"Message-ID: <test-1@al.example.it>\r\nMIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=\"XYZ\"\r\n\r\n"
       "--XYZ\r\nContent-Type: text/plain; charset=ISO-8859-1\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
       "Gentile richiedente,\r\nin allegato i contratti richiesti. Cordiali saluti, l'Ufficio.=0D=0A\r\n\r\n"
       "Il giorno lun 7 dic 2026 alle 10:00 Mario Rossi tramite MioMunicipio ha scritto:\r\n> testo originale\r\n"
       "--XYZ\r\nContent-Type: application/pdf; name=\"contratto illuminazione.pdf\"\r\nContent-Disposition: attachment; filename*=UTF-8''contratto%20illuminazione%C3%A0.pdf\r\nContent-Transfer-Encoding: base64\r\n\r\n"
       "JVBERi0xLjQKJSVFT0YK\r\n--XYZ\r\nContent-Type: application/x-msdownload; name=\"virus.exe\"\r\nContent-Transfer-Encoding: base64\r\n\r\nTVqQAAMAAAAE\r\n--XYZ--\r\n")
script = ("<?php require 'src/bootstrap.php'; $router = new Router(); require 'src/routes/foia.php';"
          "echo Inbox::handle(stream_get_contents(STDIN)) ? 'MATCH' : 'NOMATCH';")
out = subprocess.run(["php", "-r", script.replace("<?php ", "")], input=raw.encode(), cwd=ROOT, capture_output=True)
check(out.stdout.decode().endswith("MATCH") and "NOMATCH" not in out.stdout.decode(), "inbound email matched: " + out.stdout.decode()[-40:] + out.stderr.decode()[:200])
out2 = subprocess.run(["php", "-r", script.replace("<?php ", "")], input=raw.encode(), cwd=ROOT, capture_output=True)
r = mario.get(B + "/foia/" + foia_id)
check(r.text.count("Ricevuto da urp@al.example.it") == 1, "duplicate message-id ignored")
check("in allegato i contratti richiesti" in r.text and "testo originale" not in r.text, "body decoded, quoted text stripped")
check("contratto illuminazioneà.pdf" in r.text and "virus.exe" not in r.text, "pdf kept (RFC2231 name), exe dropped")
check("ha risposto alla tua richiesta" in maillog(), "owner notified of reply")
check("in allegato i contratti" not in requests.get(B + "/foia/" + foia_id).text, "reply private until published")
mid = re.search(r'action="/foia/messaggi/(\d+)"', r.text).group(1)
post(mario, f"/foia/messaggi/{mid}", {}, src="/foia/" + foia_id)
check("in allegato i contratti" in requests.get(B + "/foia/" + foia_id).text, "reply public after owner publishes")
pdf = re.search(r'href="(/uploads/documenti/[^"]+\.pdf)"', r.text).group(1)
check(requests.get(B + pdf).content.startswith(b"%PDF"), "attachment downloadable")
raw2 = "From: x@spam.example\r\nTo: foia@example.org\r\nSubject: offerta\r\n\r\nciao\r\n"
out = subprocess.run(["php", "-r", script.replace("<?php ", "")], input=raw2.encode(), cwd=ROOT, capture_output=True)
check(out.stdout.decode().endswith("NOMATCH") and "Email non collegata" in maillog(), "unmatched email reported to staff")

# ---------- Singola via piattaforma + riesame ----------
r = post(lucia, "/foia/nuova", {"comune_id": cid["Tortona"], "subject": "Elenco dei contributi alle associazioni 2025",
    "body": "- Delibere di concessione di contributi ad associazioni nel 2025 con importi", "contact": "lucia@example.org", "format": "elettronico"})
sid = re.search(r"/foia/(\d+)", r.url).group(1)
check("Inviala dalla piattaforma" in r.text and "foia@to.example.it" in r.text, "single platform send offered")
r = post(lucia, f"/foia/{sid}/invia-piattaforma", {}, src="/foia/" + sid)
check("autorizzare" in r.text, "authorization required")
r = post(lucia, f"/foia/{sid}/invia-piattaforma", {"autorizzo": "1"}, src="/foia/" + sid)
check("Richiesta inviata" in r.text and "In attesa di risposta" in r.text, "single sent via platform")
r = post(lucia, f"/foia/{sid}/invia-piattaforma", {"autorizzo": "1", "tipo": "riesame"}, src="/foia/" + sid)
check("Riesame inviato" in r.text and "Riesame richiesto" in r.text, "riesame via platform")
check("Richiesta di riesame (accesso civico generalizzato)" in maillog(), "riesame email sent")

# ---------- Cron ----------
check(requests.get(B + "/cron?key=sbagliata").status_code == 404, "cron key enforced")
j = requests.get(B + "/cron?key=chiave-cron-di-prova").json()
check("inbox" in j and "reminders" in j, f"web cron runs: {j}")
out = subprocess.run(["php", "bin/cron.php"], cwd=ROOT, capture_output=True)
check(b'"reminders"' in out.stdout, "CLI cron runs: " + out.stdout.decode()[:80] + out.stderr.decode()[:200])
print("\nFAILS:", len(fails)); sys.exit(1 if fails else 0)
