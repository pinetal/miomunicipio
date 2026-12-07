"""Test end-to-end di MioMunicipio.

Avvia un'installazione pulita (database vuoto, email in modalita' 'log'):
    php -S 127.0.0.1:8080 -t public bin/router.php
poi, in un altro terminale:
    pip install requests pillow
    python3 tests/e2e.py
"""
import re, requests, sys, os, io
B = os.environ.get("MM_URL", "http://127.0.0.1:8080")
MAIL = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "data", "mail.log")
fails = []
def check(cond, msg):
    print(("OK   " if cond else "FAIL ") + msg)
    if not cond: fails.append(msg)
def csrf(s, path):
    r = s.get(B + path); m = re.search(r'name="_csrf" value="([^"]+)"', r.text)
    return m.group(1) if m else None, r
def post(s, path, data, files=None, src=None):
    t, _ = csrf(s, src or path)
    data = dict(data); data["_csrf"] = t
    return s.post(B + path, data=data, files=files, allow_redirects=True)
def flashes(r): return re.findall(r'class="flash flash-\w+">([^<]+)<', r.text)

admin = requests.Session()
r = post(admin, "/configurazione", {"name": "Giancarlo Finesso", "email": "admin@example.org", "password": "passwordlunga1", "comune": "Alessandria", "provincia": "al"})
check("/admin/comuni" in r.url, "setup admin -> comuni")
r = admin.get(B + "/configurazione"); check(r.url.rstrip("/") == B, "setup locked after admin exists")
# configure comune emails
cid = re.search(r'modifica=(\d+)', admin.get(B + "/admin/comuni").text).group(1)
r = post(admin, "/admin/comuni", {"id": cid, "name": "Alessandria", "provincia": "AL", "email_segnalazioni": "urp@comune.example.it", "pec": "protocollo@pec.example.it", "email_foia": "", "url_trasparenza": "comune.example.it/trasparenza", "active": "1"}, src="/admin/comuni")
check("Comune aggiornato" in r.text, "comune updated")
csv = "nome;provincia;email_segnalazioni;pec\nValenza;AL;urp@valenza.example.it;pec@valenza.example.it\nCasale Monferrato;AL;bad-email;\n"
r = post(admin, "/admin/comuni/importa", {}, files={"csv": ("c.csv", csv.encode())}, src="/admin/comuni")
check("2 Comuni aggiunti" in r.text, "csv import: " + str(flashes(r)))

# citizen
cit = requests.Session()
r = post(cit, "/registrati", {"name": "Mario Rossi", "email": "mario@example.org", "password": "segreta123", "privacy": "1"})
check("/profilo" in r.url, "register -> profilo")
r = cit.get(B + "/segnalazioni/nuova"); check("/profilo" in r.url, "unverified cannot report")
log = open(MAIL).read()
tok = re.findall(r"conferma\?t=([0-9a-f]+)", log)[-1]
r = cit.get(B + "/conferma?t=" + tok); check("Email confermata" in r.text, "verify email")
# duplicate
r = post(requests.Session(), "/registrati", {"name": "Mario Rossi", "email": "mario@example.org", "password": "segreta123", "privacy": "1"})
check("Esiste già" in r.text, "duplicate email rejected")

# report with photo
from PIL import Image
buf = io.BytesIO(); Image.new("RGB", (3000, 2000), (120, 90, 60)).save(buf, "JPEG"); buf.seek(0)
t, page = csrf(cit, "/segnalazioni/nuova")
cat = re.search(r'name="category_id".*?<option value="(\d+)"', page.text, re.S).group(1)
r = cit.post(B + "/segnalazioni/nuova", data={"_csrf": t, "comune_id": cid, "category_id": cat, "title": "Buca profonda in via Roma", "description": "Buca di 20 cm davanti al civico 12, pericolosa per bici e scooter.", "lat": "44.9135", "lng": "8.6152", "address": "Via Roma 12", "conferma": "1"}, files={"photo": ("p.jpg", buf, "image/jpeg")})
check("rapida verifica" in r.text, "report submitted to moderation")
rid = re.search(r"/segnalazioni/(\d+)", r.url).group(1)
img = re.search(r'src="(/uploads/[^"]+)"', r.text).group(1)
im = Image.open(io.BytesIO(requests.get(B + img).content)); check(max(im.size) == 1600, f"photo resized {im.size}")
check(requests.get(B + "/segnalazioni/" + rid).status_code == 404, "pending report hidden from public")
# bad report
r = post(cit, "/segnalazioni/nuova", {"comune_id": cid, "category_id": cat, "title": "x", "description": "y", "lat": "", "lng": ""})
check(len(flashes(r)) >= 3, "validation errors shown: %d" % len(flashes(r)))

# moderation
r = admin.get(B + "/admin/moderazione"); check("Buca profonda" in r.text, "admin sees pending")
r = post(admin, "/admin/modera", {"entity": "report", "id": rid, "action": "approve"}, src="/admin/moderazione")
check("Contenuto pubblicato" in r.text, "approve report")
check(requests.get(B + "/segnalazioni/" + rid).status_code == 200, "public sees report")
r = post(admin, f"/segnalazioni/{rid}/inoltra", {}, src=f"/segnalazioni/{rid}")
check("inoltrata al Comune" in r.text, "forward to comune")
log = open(MAIL).read()
check("A: urp@comune.example.it" in log and "Mario" not in log.split("A: urp@comune.example.it")[1].split("====")[0], "forward email sent without author name")
# support + comment + flag
r = post(cit, f"/segnalazioni/{rid}/sostieni", {}, src=f"/segnalazioni/{rid}"); check("sostegno" in r.text, "support")
r = post(cit, f"/segnalazioni/{rid}/commenta", {"body": "Confermo, ci sono passato ieri."}, src=f"/segnalazioni/{rid}"); check("Commento pubblicato" in r.text, "comment")
r = post(requests.Session(), f"/segnalazioni/{rid}/abuso", {"reason": "test di segnalazione abuso"}, src=f"/segnalazioni/{rid}"); check("moderatore" in r.text, "anonymous flag")
# official update
r = post(admin, f"/segnalazioni/{rid}/aggiorna", {"status": "in_carico", "note": "Il Comune risponde: intervento entro 15 giorni.", "official": "1"}, src=f"/segnalazioni/{rid}")
check("Risposta del Comune" in r.text, "official update")
# citizen cannot set other statuses
t, _ = csrf(cit, f"/segnalazioni/{rid}")
r = cit.post(B + f"/segnalazioni/{rid}/aggiorna", data={"_csrf": t, "status": "respinta"}); check(r.status_code == 403, "citizen cannot change status arbitrarily")
r = post(cit, f"/segnalazioni/{rid}/aggiorna", {"status": "risolta", "note": "Sistemata!"}, src=f"/segnalazioni/{rid}"); check("Risolta" in r.text, "author marks resolved")
# csrf
r = cit.post(B + f"/segnalazioni/{rid}/commenta", data={"body": "no token"}); check(r.status_code == 400, "csrf enforced")

# proposals
r = post(cit, "/proposte/nuova", {"comune_id": cid, "title": "Rastrelliere per bici in stazione", "summary": "Installare 30 posti bici coperti davanti alla stazione ferroviaria.", "body": "Il problema: oggi le bici vengono legate ai pali e alle ringhiere. La soluzione: rastrelliere coperte. Costi stimati: circa 8.000 euro. Benefici: più persone in bici, meno auto."})
pid = re.search(r"/proposte/(\d+)", r.url).group(1)
check("verifica dei moderatori" in r.text, "proposal pending")
post(admin, "/admin/modera", {"entity": "proposal", "id": pid, "action": "approve"}, src="/admin/moderazione")
r = requests.get(B + "/proposte/" + pid); check("1 <span>sostegni" in r.text, "proposal public with author support")
r = post(admin, f"/proposte/{pid}/sostieni", {}, src=f"/proposte/{pid}")
r = post(admin, f"/proposte/{pid}/consegna", {}, src=f"/proposte/{pid}"); check("Proposta consegnata" in r.text, "proposal delivered")
r = post(admin, f"/proposte/{pid}/risposta", {"status": "risposta", "response": "La Giunta valuterà nel bilancio 2027."}, src=f"/proposte/{pid}")
check("La Giunta valuterà" in r.text, "proposal response")

# FOIA
r = post(cit, "/foia/nuova", {"comune_id": cid, "ente": "", "subject": "Spese manutenzione strade 2023-2025", "body": "- Determinazioni di affidamento 2023-2025\n- Importi liquidati", "contact": "mario@pec.example.it", "format": "elettronico"})
fid = re.search(r"/foia/(\d+)", r.url).group(1)
check("accesso civico generalizzato ai sensi dell&#039;art. 5, comma 2" in r.text and "Mario Rossi" in r.text, "foia letter generated")
check(requests.get(B + "/foia/" + fid).status_code == 404, "draft not public")
check("protocollo@pec.example.it" in r.text, "suggests PEC when no foia email")
r = post(cit, f"/foia/{fid}/inviata", {"sent_at": "2026-10-20", "channel": "PEC"}, src=f"/foia/{fid}")
check("termine scaduto" in r.text, "deadline passed shown (sent 2026-10-20)")
pub = requests.get(B + "/foia/" + fid)
check(pub.status_code == 200 and "Mario" not in pub.text and "mario@pec" not in pub.text, "public foia hides personal data")
r = cit.get(B + f"/foia/{fid}/lettera?tipo=riesame"); check("Richiesta di riesame" in r.text and "non è pervenuto alcun provvedimento" in r.text, "riesame letter (silence)")
r = post(cit, f"/foia/{fid}/riesame", {"date": "2026-11-25"}, src=f"/foia/{fid}"); check("20 giorni" in r.text, "riesame recorded")
pdf = b"%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"
t, _ = csrf(cit, f"/foia/{fid}")
r = cit.post(B + f"/foia/{fid}/esito", data={"_csrf": t, "status": "riesame_ok", "response_at": "2026-12-01", "summary": "Documenti trasmessi."}, files={"file": ("r.pdf", pdf, "application/pdf")})
check("Accolta dopo riesame" in r.text and ".pdf" in r.text, "foia outcome with pdf")
check(requests.get(B + f"/foia/{fid}/lettera").status_code in (403, 302) or "Accesso negato" in requests.get(B + f"/foia/{fid}/lettera").text, "letter owner-only")

# pages & data
for p in ["/", "/segnalazioni", "/proposte", "/foia", "/trasparenza", "/come-funziona", "/regole", "/privacy", "/dati", "/dati/segnalazioni.csv", "/dati/proposte.csv", "/dati/foia.csv", "/api/mappa"]:
    rr = requests.get(B + p); check(rr.status_code == 200, f"GET {p}")
g = requests.get(B + "/dati/segnalazioni.geojson").json(); check(len(g["features"]) == 1, "geojson feature")
t = requests.get(B + "/trasparenza").text; check("Alessandria" in t and "Valenza" in t, "transparency table")
check(requests.get(B + "/nonesiste").status_code == 404, "404")
# users admin
r = admin.get(B + "/admin/utenti"); check("mario@example.org" in r.text, "users list")
check(cit.get(B + "/admin/utenti").status_code == 403, "citizen blocked from admin")
# delete account
r = post(cit, "/profilo", {"action": "delete", "current": "segreta123"}); check("eliminato" in r.text, "account deleted")
check("Utente eliminato" in requests.get(B + "/segnalazioni/" + rid).text or "Utente" in requests.get(B + "/segnalazioni/" + rid).text, "content anonymized")
print("\nFAILS:", len(fails)); sys.exit(1 if fails else 0)
