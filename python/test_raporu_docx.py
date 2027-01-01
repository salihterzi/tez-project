# -*- coding: utf-8 -*-
"""`test-senaryolari/*.md` test raporlarını tek bir Word belgesine çevirir.

NİYE BETİK: raporların kendisi her test koşumunda yeniden üretiliyor
(`DonemSimulasyonuTest`, `SenaryoTablosuTest`). Word'e elle dönüştürülen bir kopya ilk
koşumda bayatlar. Bu betik tek komutla yeniden üretilebilir hâlde tutuyor:

    python3 python/test_raporu_docx.py            # yatay (geniş tablolar okunabilsin)
    python3 python/test_raporu_docx.py --dikey    # tez kılavuzunun A4 dikey düzeni

Biçim `tez-yazim-kilavuzu.pdf` esas alınarak kuruldu: Times New Roman, 12 punto gövde,
tablolarda 10 punto (§1.6), `--dikey` modunda kenar boşlukları üst 3 / alt 2,5 / sol 3,5 /
sağ 2,5 cm (§1.1).

KILAVUZDAN BİLİNÇLİ İKİ SAPMA — bu bir test raporu, tez gövdesi değil:
  · satır aralığı 1,15 (§1.3 tüm metin için 1,5 diyor) — 1.062 veri satırı var
  · gün gün çizelge 8 punto; 10 puntoda sayfa sayısı iki katına çıkıyor
Belge tez EK'i olarak konacaksa bu iki değer kılavuza çekilmeli.

Varsayılan YATAY çünkü gün gün çizelge beş geniş kolon; dikey sayfada satırlar okunamayacak
kadar sıkışıyor. `--dikey` kılavuzun A4 dikey düzenini kurar.

Markdown'ın yalnızca raporlarda GEÇEN parçası desteklenir: `#`/`##` başlık, `>` not
kutusu, boru işaretli tablo, satır içi `**kalın**` ve `` `kod` ``. Raporlara yeni bir
markdown yapısı girerse burası da genişletilmeli — sessizce düz metne düşer.
"""
import re
import sys
from pathlib import Path

from docx import Document
from docx.enum.section import WD_ORIENT
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

KOK = Path(__file__).resolve().parent.parent
CIKTI = KOK / 'Test_Raporu.docx'

FONT = 'Times New Roman'
FONT_KOD = 'Consolas'
PT_GOVDE = 12
PT_TABLO = 10
PT_CIZELGE = 8  # gün gün çizelge 940+ satır; 10 puntoda sayfa sayısı iki katına çıkıyor

# Sırası belgedeki sırayı belirler: özet rapor önce, senaryo tablosu sonra.
KAYNAKLAR = [
    ('test-senaryolari/donem-simulasyonu.md', 'Dönem simülasyonu'),
    ('test-senaryolari/senaryo-mesaj-tablosu.md', 'Senaryo → mesaj tablosu'),
]

# Gün gün çizelge diğer tablolardan farklı davranmalı (küçük punto + sabit kolon
# genişlikleri), başlık satırından tanınıyor.
CIZELGE_BASLIGI = ['Gün', 'Öğrenci', 'Tip', 'Mesaj / durum', 'Ayrıntı', 'Ne oldu']
# Toplam 25,7 cm = yatay A4 (29,7) eksi 2+2 cm kenar. "Ne oldu" tam cümle taşıdığı için en
# geniş kolon; toplam içerik genişliğini aşarsa Word kolonları kendi dağıtır ve hizalama bozulur.
CIZELGE_GENISLIK_CM = [1.9, 2.6, 1.6, 5.7, 5.7, 8.2]


def sayfa_duzeni(bolum, yatay):
    """§1.1 kenar boşlukları. Yatayda genişlik/yükseklik TAKAS EDİLİR — python-docx
    yalnızca `orientation` atandığında sayfayı kendisi döndürmez."""
    uzun, kisa = Cm(29.7), Cm(21)
    if yatay:
        bolum.orientation = WD_ORIENT.LANDSCAPE
        bolum.page_width, bolum.page_height = uzun, kisa
        bolum.top_margin, bolum.bottom_margin = Cm(2), Cm(2)
        bolum.left_margin, bolum.right_margin = Cm(2), Cm(2)
    else:
        bolum.orientation = WD_ORIENT.PORTRAIT
        bolum.page_width, bolum.page_height = kisa, uzun
        bolum.top_margin, bolum.bottom_margin = Cm(3), Cm(2.5)
        bolum.left_margin, bolum.right_margin = Cm(3.5), Cm(2.5)


def temel_bicim(belge):
    stil = belge.styles['Normal']
    stil.font.name = FONT
    stil.font.size = Pt(PT_GOVDE)
    # Kiril/Yunan dışı alfabeler için eastAsia da atanmalı, yoksa Word kendi varsayılanına
    # düşüyor ve Türkçe karakterler farklı bir yüzle çiziliyor.
    stil.element.rPr.rFonts.set(qn('w:eastAsia'), FONT)
    pf = stil.paragraph_format
    pf.space_before, pf.space_after = Pt(0), Pt(6)
    pf.line_spacing = 1.15


def satir_ici(paragraf, metin, punto, kalin_hepsi=False):
    """`**kalın**` ve `` `kod` `` parçalarını ayrı run'lara böler."""
    for parca in re.split(r'(\*\*[^*]+\*\*|`[^`]+`)', metin):
        if not parca:
            continue
        kalin, kod, govde = kalin_hepsi, False, parca
        if parca.startswith('**') and parca.endswith('**'):
            kalin, govde = True, parca[2:-2]
        elif parca.startswith('`') and parca.endswith('`'):
            kod, govde = True, parca[1:-1]
        run = paragraf.add_run(govde)
        run.bold = kalin
        run.font.size = Pt(punto)
        run.font.name = FONT_KOD if kod else FONT
        if kod:
            run.font.size = Pt(punto - 1)
            run.font.color.rgb = RGBColor(0x33, 0x33, 0x33)


def tr_buyut(metin):
    """Türkçe büyütme. Python'ın `upper()`'ı i → I yapar, İ yapmaz; ilk üretimde başlık
    "YÖNLENDIRME ... SISTEMI" çıktı (CLAUDE.md'de uyarılan tuzak).
    `tez_iskeleti_olustur.py`'deki eşiyle aynı."""
    return metin.replace('i', 'İ').replace('ı', 'I').upper()


def baslik(belge, metin, duzey):
    """§1.4: 1. düzey kalın + TAMAMI BÜYÜK, 2. düzey kalın. Hepsi sola dayalı, numara yok."""
    p = belge.add_paragraph()
    p.paragraph_format.space_before = Pt(12 if duzey == 1 else 10)
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.keep_with_next = True
    run = p.add_run(tr_buyut(metin) if duzey == 1 else metin)
    run.bold = True
    run.font.name = FONT
    run.font.size = Pt(PT_GOVDE + (2 if duzey == 1 else 0))


def not_kutusu(belge, satirlar):
    p = belge.add_paragraph()
    p.paragraph_format.left_indent = Cm(0.6)
    p.paragraph_format.space_after = Pt(8)
    satir_ici(p, ' '.join(satirlar), PT_GOVDE - 1)
    for run in p.runs:
        run.italic = True
    kenar_cizgisi(p)


def kenar_cizgisi(paragraf):
    """Not kutusunun sol kenarına çizgi — markdown'daki `>` işaretinin görsel karşılığı."""
    pPr = paragraf._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    sol = OxmlElement('w:left')
    sol.set(qn('w:val'), 'single')
    sol.set(qn('w:sz'), '12')
    sol.set(qn('w:space'), '8')
    sol.set(qn('w:color'), '808080')
    pBdr.append(sol)
    pPr.append(pBdr)


def govde(belge, satirlar):
    p = belge.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    satir_ici(p, ' '.join(satirlar), PT_GOVDE)


def hucre_bicim(hucre, metin, punto, kalin):
    hucre.text = ''
    p = hucre.paragraphs[0]
    p.paragraph_format.space_before = Pt(1)
    p.paragraph_format.space_after = Pt(1)
    p.paragraph_format.line_spacing = 1.0
    satir_ici(p, metin, punto, kalin_hepsi=kalin)


def baslik_satirini_tekrarla(satir):
    """Tablo sayfa aşarsa başlık satırı her sayfada yeniden çizilsin."""
    trPr = satir._tr.get_or_add_trPr()
    th = OxmlElement('w:tblHeader')
    th.set(qn('w:val'), 'true')
    trPr.append(th)


def tablo_ekle(belge, satirlar):
    basliklar = satirlar[0]
    cizelge = basliklar == CIZELGE_BASLIGI
    punto = PT_CIZELGE if cizelge else PT_TABLO

    tablo = belge.add_table(rows=0, cols=len(basliklar))
    tablo.style = 'Table Grid'
    tablo.alignment = WD_TABLE_ALIGNMENT.CENTER
    tablo.autofit = not cizelge

    for i, ham in enumerate(satirlar):
        hucreler = tablo.add_row().cells
        for j in range(len(basliklar)):
            hucre_bicim(hucreler[j], ham[j] if j < len(ham) else '', punto, kalin=(i == 0))
    baslik_satirini_tekrarla(tablo.rows[0])

    if cizelge:
        # autofit kapalıyken genişlik HER HÜCREYE yazılmalı; yalnızca kolona yazmak Word'de
        # göz ardı ediliyor.
        for j, cm in enumerate(CIZELGE_GENISLIK_CM):
            for satir in tablo.rows:
                satir.cells[j].width = Cm(cm)

    belge.add_paragraph().paragraph_format.space_after = Pt(4)
    return len(satirlar) - 1


def markdown_isle(belge, yol):
    """Dosyayı sırayla gezer; blok tipi değiştiğinde biriken tamponu boşaltır."""
    tampon, tip, tablo_satirlari, tablo_adedi, satir_adedi = [], None, [], 0, 0

    def bosalt():
        nonlocal tampon, tip
        if not tampon:
            return
        if tip == 'not':
            not_kutusu(belge, tampon)
        elif tip == 'govde':
            govde(belge, tampon)
        tampon, tip = [], None

    def tabloyu_bosalt():
        nonlocal tablo_satirlari, tablo_adedi, satir_adedi
        if tablo_satirlari:
            satir_adedi += tablo_ekle(belge, tablo_satirlari)
            tablo_adedi += 1
            tablo_satirlari = []

    for ham in yol.read_text(encoding='utf-8').splitlines():
        s = ham.rstrip()

        if s.startswith('|'):
            bosalt()
            hucreler = [h.strip() for h in s.strip('|').split('|')]
            if all(re.fullmatch(r':?-{2,}:?', h) for h in hucreler):
                continue  # ayırıcı satır
            tablo_satirlari.append(hucreler)
            continue
        tabloyu_bosalt()

        if not s:
            bosalt()
        elif m := re.match(r'^(#{1,4})\s+(.*)', s):
            bosalt()
            baslik(belge, m.group(2), len(m.group(1)))
        elif s.startswith('>'):
            if tip != 'not':
                bosalt()
            tip = 'not'
            tampon.append(s.lstrip('> ').strip())
        else:
            if tip != 'govde':
                bosalt()
            tip = 'govde'
            tampon.append(s.strip())

    bosalt()
    tabloyu_bosalt()

    return tablo_adedi, satir_adedi


def main():
    yatay = '--dikey' not in sys.argv

    belge = Document()
    temel_bicim(belge)
    sayfa_duzeni(belge.sections[0], yatay)

    baslik(belge, 'WhatsApp Yönlendirme Mesajı Sistemi — Test Raporu', 1)
    ust = belge.add_paragraph()
    satir_ici(
        ust,
        'Bu belge `test-senaryolari/` altındaki iki raporun birleşimidir ve '
        '`python/test_raporu_docx.py` tarafından üretilmiştir. Kaynak raporlar her test '
        'koşumunda yeniden yazıldığı için bu belge de koşum sonrası yeniden üretilmelidir. '
        '**Gerçek WhatsApp gönderimi yapılmamıştır**: ayrı `whatsapp_messenger_test` şeması, '
        'casus istemciler ve `MockHttpClient` kullanılır.',
        PT_GOVDE,
    )
    ust.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

    toplam = []
    for bagil, ad in KAYNAKLAR:
        yol = KOK / bagil
        if not yol.exists():
            raise SystemExit(f'rapor yok: {bagil} — önce `docker compose exec php bin/phpunit`')
        belge.add_paragraph().add_run().add_break()
        tablo, satir = markdown_isle(belge, yol)
        toplam.append((ad, bagil, tablo, satir))

    belge.save(CIKTI)

    print(f'Yazıldı: {CIKTI.relative_to(KOK)}  ({"yatay" if yatay else "dikey"} A4)\n')
    print('| rapor | kaynak | tablo | veri satırı |')
    print('|---|---|---|---|')
    for ad, bagil, tablo, satir in toplam:
        print(f'| {ad} | `{bagil}` | {tablo} | {satir} |')
    print(f'| **toplam** | | **{sum(t for *_, t, _ in toplam)}** | **{sum(s for *_, s in toplam)}** |')


if __name__ == '__main__':
    main()
