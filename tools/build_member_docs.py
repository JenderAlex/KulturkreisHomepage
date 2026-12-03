"""Erzeugt die Mitgliedsunterlagen und den GiroCode für Spenden.

Aufruf (aus dem Hauptordner des Repos):
    python3 tools/build_member_docs.py

Erzeugt:
    dokumente/beitrittserklaerung.pdf   Beitrittserklärung + SEPA-Mandat (2 Seiten)
    dokumente/sepa-lastschriftmandat.pdf  nur das SEPA-Mandat (1 Seite)
    images/girocode-spende.svg          QR-Code für Spenden-Überweisungen

Benötigt nur reportlab (pip install reportlab).
Nach einer Änderung der Angaben unten das Skript erneut ausführen.
"""

from pathlib import Path

from reportlab.graphics.barcode.qr import QrCodeWidget
from reportlab.lib.colors import HexColor, black, white
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas

# ---------------------------------------------------------------------------
# Vereinsangaben – hier pflegen
# ---------------------------------------------------------------------------
VEREIN = "Kulturkreis Bösel-Saterland-Friesoythe e. V."
ANSCHRIFT = "Franziskusplatz 2, 26169 Friesoythe"
EMAIL = "buecherei@stmarienfriesoythe.de"
TELEFON = "04491 928916"

# Gläubiger-Identifikationsnummer des Vereins (Format: DE98ZZZ09999999999).
# Solange leer, steht im Mandat, dass sie mit der Aufnahmebestätigung
# mitgeteilt wird.
GLAEUBIGER_ID = "DE73ZZZ00000186544"

BEITRAG_EINZEL = "30 €"
BEITRAG_FAMILIE = "40 €"

# Spendenkonto für den GiroCode
SPENDE_IBAN = "DE53280501000084402775"
SPENDE_BIC = "SLZODE22XXX"
SPENDE_ZWECK = "Spende Kulturkreis"

# ---------------------------------------------------------------------------

ROOT = Path(__file__).resolve().parent.parent
BRAND = HexColor("#0c4da2")
MUTED = HexColor("#4f5b6d")
LINE = HexColor("#9aa7b8")
FIELD_BG = HexColor("#eef3fa")

FONT_DIR = Path("/usr/share/fonts/truetype/dejavu")
pdfmetrics.registerFont(TTFont("Sans", str(FONT_DIR / "DejaVuSans.ttf")))
pdfmetrics.registerFont(TTFont("Sans-Bold", str(FONT_DIR / "DejaVuSans-Bold.ttf")))

PAGE_W, PAGE_H = A4
LEFT = 20 * mm
RIGHT = PAGE_W - 20 * mm
WIDTH = RIGHT - LEFT


def wrap(c, text, x, y, width, font="Sans", size=9.5, leading=13, color=black):
    """Schreibt Fließtext mit Zeilenumbruch und gibt die neue y-Position zurück."""
    c.setFont(font, size)
    c.setFillColor(color)
    for paragraph in text.split("\n"):
        line = ""
        for word in paragraph.split(" "):
            candidate = f"{line} {word}".strip()
            if pdfmetrics.stringWidth(candidate, font, size) <= width:
                line = candidate
            else:
                c.drawString(x, y, line)
                y -= leading
                line = word
        c.drawString(x, y, line)
        y -= leading
    c.setFillColor(black)
    return y


def header(c, title):
    logo = ROOT / "images" / "logo.png"
    if logo.exists():
        c.drawImage(str(logo), LEFT, PAGE_H - 32 * mm, width=14 * mm, height=14.7 * mm,
                    mask="auto", preserveAspectRatio=True)
    c.setFont("Sans-Bold", 11)
    c.drawString(LEFT + 18 * mm, PAGE_H - 23 * mm, VEREIN)
    c.setFont("Sans", 8.5)
    c.setFillColor(MUTED)
    c.drawString(LEFT + 18 * mm, PAGE_H - 28 * mm, f"{ANSCHRIFT} · {EMAIL} · {TELEFON}")
    c.setFillColor(BRAND)
    c.setFont("Sans-Bold", 17)
    c.drawString(LEFT, PAGE_H - 46 * mm, title)
    c.setStrokeColor(BRAND)
    c.setLineWidth(1.2)
    c.line(LEFT, PAGE_H - 49 * mm, RIGHT, PAGE_H - 49 * mm)
    c.setFillColor(black)
    return PAGE_H - 58 * mm


def section(c, y, text):
    c.setFont("Sans-Bold", 10.5)
    c.setFillColor(BRAND)
    c.drawString(LEFT, y, text)
    c.setFillColor(black)
    return y - 7 * mm


def field(c, name, label, x, y, width, height=7.5 * mm):
    """Beschriftetes, am Bildschirm ausfüllbares Textfeld mit Linie zum Ausdrucken."""
    c.setFont("Sans", 7.5)
    c.setFillColor(MUTED)
    c.drawString(x, y, label)
    c.setFillColor(black)
    box_y = y - height - 1 * mm
    c.acroForm.textfield(
        name=name, x=x, y=box_y, width=width, height=height,
        borderWidth=0, fillColor=FIELD_BG, textColor=black,
        fontName="Helvetica", fontSize=10, forceBorder=False,
    )
    c.setStrokeColor(LINE)
    c.setLineWidth(0.6)
    c.line(x, box_y, x + width, box_y)
    return box_y - 5 * mm


def checkbox(c, name, label, x, y):
    c.acroForm.checkbox(name=name, x=x, y=y - 1 * mm, size=4.2 * mm,
                        borderColor=LINE, fillColor=white, buttonStyle="check",
                        borderWidth=0.8, forceBorder=True)
    c.setFont("Sans", 9.5)
    c.drawString(x + 6.5 * mm, y, label)


def signature_row(c, y, prefix):
    half = (WIDTH - 10 * mm) / 2
    field(c, f"{prefix}_ort_datum", "Ort, Datum", LEFT, y, half)
    c.setFont("Sans", 7.5)
    c.setFillColor(MUTED)
    c.drawString(LEFT + half + 10 * mm, y, "Unterschrift")
    c.setFillColor(black)
    c.setStrokeColor(LINE)
    c.line(LEFT + half + 10 * mm, y - 8.5 * mm, RIGHT, y - 8.5 * mm)
    return y - 16 * mm


def footer(c, text):
    c.setFont("Sans", 7.5)
    c.setFillColor(MUTED)
    c.drawString(LEFT, 14 * mm, text)
    c.setFillColor(black)


def page_beitritt(c):
    y = header(c, "Beitrittserklärung")
    y = wrap(c, f"Hiermit beantrage ich die Mitgliedschaft im {VEREIN}", LEFT, y, WIDTH)
    y -= 4 * mm

    y = section(c, y, "Art der Mitgliedschaft")
    checkbox(c, "mitgliedschaft_einzel", f"Einzelmitgliedschaft – {BEITRAG_EINZEL} pro Jahr", LEFT, y)
    checkbox(c, "mitgliedschaft_familie", f"Familienmitgliedschaft – {BEITRAG_FAMILIE} pro Jahr",
             LEFT + WIDTH / 2, y)
    y -= 12 * mm

    y = section(c, y, "Persönliche Angaben")
    half = (WIDTH - 10 * mm) / 2
    field(c, "vorname", "Vorname", LEFT, y, half)
    y = field(c, "nachname", "Nachname", LEFT + half + 10 * mm, y, half)
    y = field(c, "strasse", "Straße und Hausnummer", LEFT, y, WIDTH)
    field(c, "plz", "PLZ", LEFT, y, 30 * mm)
    y = field(c, "ort", "Ort", LEFT + 40 * mm, y, WIDTH - 40 * mm)
    field(c, "email", "E-Mail-Adresse", LEFT, y, half)
    y = field(c, "telefon", "Telefon", LEFT + half + 10 * mm, y, half)
    y = field(c, "familie", "Bei Familienmitgliedschaft: weitere Personen im Haushalt (Vor- und Nachname)",
              LEFT, y, WIDTH)
    y -= 3 * mm

    y = section(c, y, "Beitrag")
    y = wrap(c, "Der Jahresbeitrag wird per SEPA-Lastschrift eingezogen. Bitte füllen Sie dafür "
                "auch das SEPA-Lastschriftmandat auf der nächsten Seite aus.", LEFT, y, WIDTH)
    y -= 4 * mm

    y = section(c, y, "Datenschutz")
    y = wrap(c, "Ihre Angaben verwenden wir ausschließlich zur Verwaltung Ihrer Mitgliedschaft, "
                "zum Beitragseinzug und zur Information über Vereinsangelegenheiten und "
                "Veranstaltungen. Ausführliche Informationen finden Sie in unseren "
                "Datenschutzhinweisen auf unserer Website (Seite „Datenschutz“) oder erhalten "
                "Sie auf Anfrage in Papierform.", LEFT, y, WIDTH, size=8.5, leading=12)
    y -= 8 * mm

    signature_row(c, y, "beitritt")
    footer(c, "Bitte unterschrieben an die oben genannte Anschrift senden oder bei einer Veranstaltung abgeben.")


def page_sepa(c):
    y = header(c, "SEPA-Lastschriftmandat")

    c.setFont("Sans", 9.5)
    rows = [
        ("Zahlungsempfänger", VEREIN),
        ("Anschrift", ANSCHRIFT),
        ("Gläubiger-Identifikationsnummer",
         GLAEUBIGER_ID or "wird mit der Aufnahmebestätigung mitgeteilt"),
        ("Mandatsreferenz", "wird mit der Aufnahmebestätigung mitgeteilt"),
        ("Zahlungsart", "wiederkehrende Zahlung (Jahresbeitrag)"),
    ]
    for label, value in rows:
        c.setFont("Sans", 8)
        c.setFillColor(MUTED)
        c.drawString(LEFT, y, label)
        c.setFillColor(black)
        c.setFont("Sans", 9.5)
        c.drawString(LEFT + 58 * mm, y, value)
        y -= 6 * mm
    y -= 4 * mm

    y = wrap(c, f"Ich ermächtige den {VEREIN}, Zahlungen von meinem Konto mittels Lastschrift "
                f"einzuziehen. Zugleich weise ich mein Kreditinstitut an, die vom {VEREIN} auf "
                "mein Konto gezogenen Lastschriften einzulösen.", LEFT, y, WIDTH)
    y -= 2 * mm
    y = wrap(c, "Hinweis: Ich kann innerhalb von acht Wochen, beginnend mit dem Belastungsdatum, "
                "die Erstattung des belasteten Betrages verlangen. Es gelten dabei die mit meinem "
                "Kreditinstitut vereinbarten Bedingungen.", LEFT, y, WIDTH)
    y -= 6 * mm

    y = section(c, y, "Kontoinhaberin / Kontoinhaber")
    y = field(c, "sepa_name", "Vorname und Nachname", LEFT, y, WIDTH)
    y = field(c, "sepa_strasse", "Straße und Hausnummer", LEFT, y, WIDTH)
    field(c, "sepa_plz", "PLZ", LEFT, y, 30 * mm)
    y = field(c, "sepa_ort", "Ort", LEFT + 40 * mm, y, WIDTH - 40 * mm)
    y -= 2 * mm

    y = section(c, y, "Bankverbindung")
    y = field(c, "sepa_bank", "Kreditinstitut", LEFT, y, WIDTH)
    field(c, "sepa_iban", "IBAN", LEFT, y, WIDTH * 0.62)
    y = field(c, "sepa_bic", "BIC", LEFT + WIDTH * 0.62 + 10 * mm, y, WIDTH * 0.38 - 10 * mm)
    y -= 6 * mm

    signature_row(c, y, "sepa")
    footer(c, "Das Mandat ist nur mit Unterschrift gültig. Bitte im Original an die oben genannte "
              "Anschrift senden oder bei einer Veranstaltung abgeben.")


def build_pdfs():
    out = ROOT / "dokumente"
    out.mkdir(exist_ok=True)

    c = canvas.Canvas(str(out / "beitrittserklaerung.pdf"), pagesize=A4)
    c.setTitle(f"Beitrittserklärung – {VEREIN}")
    c.setAuthor(VEREIN)
    page_beitritt(c)
    c.showPage()
    page_sepa(c)
    c.showPage()
    c.save()

    c = canvas.Canvas(str(out / "sepa-lastschriftmandat.pdf"), pagesize=A4)
    c.setTitle(f"SEPA-Lastschriftmandat – {VEREIN}")
    c.setAuthor(VEREIN)
    page_sepa(c)
    c.showPage()
    c.save()


def build_girocode():
    # EPC-QR-Code (GiroCode), Version 002, UTF-8, ohne festen Betrag
    payload = "\n".join([
        "BCD", "002", "1", "SCT",
        SPENDE_BIC,
        VEREIN[:70],
        SPENDE_IBAN,
        "",  # Betrag: wählt die spendende Person selbst
        "",  # Purpose-Code
        "",  # strukturierte Referenz
        SPENDE_ZWECK[:140],
    ])
    widget = QrCodeWidget(payload, barLevel="M")
    widget.qr.make()
    n = widget.qr.getModuleCount()
    quiet = 4
    rects = []
    for r in range(n):
        c = 0
        while c < n:
            if widget.qr.isDark(r, c):
                start = c
                while c < n and widget.qr.isDark(r, c):
                    c += 1
                rects.append(f'<rect x="{start + quiet}" y="{r + quiet}" width="{c - start}" height="1"/>')
            else:
                c += 1
    total = n + 2 * quiet
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {total} {total}" '
           f'width="220" height="220" shape-rendering="crispEdges" role="img" '
           f'aria-label="GiroCode für eine Spende an den {VEREIN}">'
           f'<rect width="{total}" height="{total}" fill="#fff"/><g fill="#000">'
           + "".join(rects) + "</g></svg>\n")
    (ROOT / "images" / "girocode-spende.svg").write_text(svg, encoding="utf-8")

if __name__ == "__main__":
    build_pdfs()
    build_girocode()
    print("Fertig: dokumente/*.pdf und images/girocode-spende.svg")
