# -*- coding: utf-8 -*-
"""Anadolu Üniversitesi LEE Tez Yazım Kılavuzu'na göre Tez.docx iskeletini üretir.

Kaynak: tez-yazim-kilavuzu.pdf (35 sayfa). Uygulanan kurallar ve kılavuzdaki yerleri:

  1.1 Kâğıt    : A4; üst 3 cm, alt 2,5 cm, sol 3,5 cm, sağ 2,5 cm
  1.2 Yazı     : Times New Roman 12 punto; kalın yalnızca başlıklarda
  1.3 Aralık   : tüm metin 1,5 satır aralığı, iki yana yaslı;
                 paragraf öncesi ve sonrası 6 nk; paragraflar arasına boş satır konmaz
  1.4 Başlıklar: 5 düzey, hepsi SOLA DAYALI, öncesi/sonrası 6 nk —
                 1) kalın + TAMAMI BÜYÜK   2) kalın + Her Sözcük Baş Harfi
                 3) kalın + ilk sözcük     4) kalın + italik + ilk sözcük
                 5) italik + ilk sözcük
                 Başlık numarasından sonra NOKTA KONULMAZ.
  1.5 Numara   : sayfa altı ortada, TNR 11 punto (1 punto küçük);
                 ön kısım i, ii, iii... — Başlık ve Jüri sayfalarına numara YAZILMAZ
                 ama i ve ii sayılır; numaralandırma Özet'ten "iii" ile başlar;
                 ana metin 1, 2, 3...; Ekler ve Öz Geçmiş NUMARASIZ
  1.6 Tablo    : TNR 10 punto (2 punto küçük), tek satır aralığı
  2.1 Sıra     : BİÇİM-1 (Giriş / Alan Yazın / Yöntem / Bulgular / Sonuç-Tartışma-Öneriler)
  2.2 Ön kısım : İç Kapak → Başlık → Jüri Onay → Özet → Abstract → Ön Söz →
                 Etik Beyanname → Üretken YZ Beyanı → İçindekiler → Dizinler
  2.3.1        : birinci biçimde her ana başlık YENİ SAYFADAN başlar
  2.4          : Kaynakça (başlık numarası yok) → Ekler → Öz Geçmiş

Yeniden üretmek için:  python3 python/tez_iskeleti_olustur.py
DİKKAT: Tez.docx'i yeniden üretir ve içine yazılmış metni SİLER. İçerik yazılmaya
başlandıktan sonra bu betik yalnızca biçim referansı olarak kullanılmalıdır.
"""
from docx import Document
from docx.shared import Pt, Cm
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.enum.section import WD_SECTION
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

# ---------- kılavuz sabitleri (sayfa 5-7) ----------
FONT      = 'Times New Roman'
PT_GOVDE  = 12
PT_TABLO  = 10
PT_SAYFA  = 11
ARALIK    = 1.5          # satır aralığı
ONCE_SONRA= Pt(6)        # paragraf öncesi/sonrası 6 nk

d = Document()

# ---------- sayfa düzeni: A4, üst 3 / alt 2,5 / sol 3,5 / sağ 2,5 ----------
def sayfa_duzeni(s):
    s.page_width, s.page_height = Cm(21), Cm(29.7)
    s.top_margin, s.bottom_margin = Cm(3), Cm(2.5)
    s.left_margin, s.right_margin = Cm(3.5), Cm(2.5)

sayfa_duzeni(d.sections[0])

# ---------- Normal stili ----------
n = d.styles['Normal']
n.font.name = FONT
n.font.size = Pt(PT_GOVDE)
n._element.rPr.rFonts.set(qn('w:eastAsia'), FONT)
pf = n.paragraph_format
pf.line_spacing = ARALIK
pf.space_before = ONCE_SONRA
pf.space_after  = ONCE_SONRA
pf.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

def tr_buyut(t):
    """Türkçe büyütme: Python'ın upper() fonksiyonu i → I yapar, İ yapmaz."""
    return t.replace('i', 'İ').replace('ı', 'I').upper()


# ---------- başlık düzeyleri (Tablo 1.1) ----------
# 1: KALIN + TAMAMI BÜYÜK | 2: Kalın + Her Sözcük Baş Harfi | 3: Kalın + ilk sözcük
# 4: Kalın + italik + ilk sözcük | 5: italik + ilk sözcük   (hepsi sola dayalı)
def baslik(metin, duzey, yeni_sayfa=False):
    p = d.add_paragraph()
    if yeni_sayfa:
        p.paragraph_format.page_break_before = True
    p.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.LEFT
    p.paragraph_format.line_spacing = ARALIK
    p.paragraph_format.space_before = ONCE_SONRA
    p.paragraph_format.space_after  = ONCE_SONRA
    r = p.add_run(tr_buyut(metin) if duzey == 1 else metin)
    r.font.name = FONT
    r.font.size = Pt(PT_GOVDE)
    r.bold   = duzey in (1, 2, 3, 4)
    r.italic = duzey in (4, 5)
    return p

def gv(metin='', ortala=False, italik=False, punto=PT_GOVDE, aralik=ARALIK, kalin=False):
    p = d.add_paragraph()
    p.paragraph_format.alignment = (WD_ALIGN_PARAGRAPH.CENTER if ortala
                                    else WD_ALIGN_PARAGRAPH.JUSTIFY)
    p.paragraph_format.line_spacing = aralik
    p.paragraph_format.space_before = ONCE_SONRA
    p.paragraph_format.space_after  = ONCE_SONRA
    if metin:
        r = p.add_run(metin)
        r.font.name, r.font.size = FONT, Pt(punto)
        r.italic, r.bold = italik, kalin
    return p

def ortabaslik(metin):
    """İÇİNDEKİLER, KAYNAKÇA gibi sayfa ortasına büyük+kalın yazılan başlıklar."""
    p = gv(metin, ortala=True, kalin=True)
    p.paragraph_format.page_break_before = True
    return p

def not_kutusu(metin):
    p = gv(metin, italik=True, punto=PT_TABLO)
    return p

# ---------- sayfa numarası alanları ----------
def numaralandir(section, fmt, start=None, goster=True):
    sp = section._sectPr
    for e in sp.findall(qn('w:pgNumType')):
        sp.remove(e)
    pg = OxmlElement('w:pgNumType')
    pg.set(qn('w:fmt'), fmt)
    if start is not None:
        pg.set(qn('w:start'), str(start))
    sp.append(pg)
    section.footer.is_linked_to_previous = False
    p = section.footer.paragraphs[0]
    p.text = ''
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.line_spacing = 1.0
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(0)
    if goster:
        fld = OxmlElement('w:fldSimple')
        fld.set(qn('w:instr'), 'PAGE')
        r = OxmlElement('w:r')
        rPr = OxmlElement('w:rPr')
        rf = OxmlElement('w:rFonts'); rf.set(qn('w:ascii'), FONT); rf.set(qn('w:hAnsi'), FONT)
        sz = OxmlElement('w:sz'); sz.set(qn('w:val'), str(PT_SAYFA * 2))
        rPr.append(rf); rPr.append(sz)
        t = OxmlElement('w:t'); t.text = '1'
        r.append(rPr); r.append(t); fld.append(r)
        p._p.append(fld)

def yeni_bolum():
    s = d.add_section(WD_SECTION.NEW_PAGE)
    sayfa_duzeni(s)
    return s

# =========================================================================
# ÖN KISIM  (kılavuz 2.2 — sıra birebir)
# =========================================================================
TEZ_ADI  = ('AÇIK VE UZAKTAN ÖĞRENMEDE KİŞİSELLEŞTİRİLMİŞ YÖNLENDİRME '
            'MESAJLARININ ÖĞRENCİ KATILIMINA ETKİSİ')
OGRENCI  = 'Salih TERZİ'
PROGRAM  = '[Yüksek Lisans / Doktora] Tezi'
ANABILIM = 'Yönetim Bilişim Sistemleri Ana Bilim Dalı'
DANISMAN = '[Unvan Ad SOYAD]'

# --- 1) İç Kapak Sayfası (numarasız, sayılmaz) ---
for _ in range(3): gv()
gv(TEZ_ADI, ortala=True, kalin=True)
for _ in range(2): gv()
gv(OGRENCI, ortala=True)
for _ in range(2): gv()
gv(PROGRAM, ortala=True)
for _ in range(4): gv()
gv('Eskişehir', ortala=True)
gv('[Yıl]', ortala=True)
not_kutusu('İÇ KAPAK SAYFASI — kılavuz 2.2.2: tezin adı, programın adı, yazarın adı, '
           'şehir ve yıl. Ölçüler dış kapakla aynı olmalı (bkz. kılavuz EK-3). '
           'Bu sayfaya numara verilmez ve sayfa sayımına girmez.')

# --- 2) Başlık Sayfası (i, numarasız) ---
p = gv(); p.paragraph_format.page_break_before = True
for _ in range(2): gv()
gv(TEZ_ADI, ortala=True, kalin=True)
for _ in range(2): gv()
gv(OGRENCI, ortala=True)
for _ in range(2): gv()
gv(PROGRAM, ortala=True)
gv(ANABILIM, ortala=True)
for _ in range(2): gv()
gv('Danışman: ' + DANISMAN, ortala=True)
gv('[İkinci Danışman: Unvan Ad SOYAD]', ortala=True)
for _ in range(2): gv()
gv('Anadolu Üniversitesi', ortala=True)
gv('Lisansüstü Eğitim Enstitüsü', ortala=True)
gv('[Ay, Yıl]', ortala=True)
gv('Eskişehir', ortala=True)
not_kutusu('BAŞLIK SAYFASI — kılavuz 2.2.3 (bkz. EK-4). Proje desteği alındıysa kurum ve '
           'proje numarası bu sayfanın en altında İTALİK olarak yer alır. Bu sayfa "i" '
           'sayılır ama numara YAZILMAZ.')

# --- 3) Jüri ve Enstitü Onay Sayfası (ii, numarasız) ---
ortabaslik('JÜRİ VE ENSTİTÜ ONAYI')
not_kutusu('Kılavuz 2.2.4 (bkz. EK-5a; İngilizce tezlerde EK-5b). Danışmandan başlamak '
           'üzere jüri üyelerinin ad-unvanları akademik kıdem sırasıyla yazılır; üyelerin '
           'bağlı oldukları üniversite ve imzaları ile Enstitü Müdürünün onayı bulunur. '
           'Bu sayfa Enstitüden temin edilen biçimde doldurulur. "ii" sayılır, numara '
           'YAZILMAZ.')
numaralandir(d.sections[0], 'lowerRoman', start=1, goster=False)

# =========================================================================
# ÖN KISIM — numaralı (iii'ten itibaren)
# =========================================================================
s = yeni_bolum()
numaralandir(s, 'lowerRoman', start=3, goster=True)

# --- Özet ---
ortabaslik('ÖZET')
gv(TEZ_ADI, ortala=True, kalin=True)
gv(OGRENCI, ortala=True)
gv(ANABILIM, ortala=True)
gv(PROGRAM, ortala=True)
gv('Anadolu Üniversitesi, Lisansüstü Eğitim Enstitüsü, [Ay Yıl]', ortala=True)
gv('Danışman: ' + DANISMAN, ortala=True)
gv()
gv('[Özet metni buraya yazılacaktır.]')
gv()
gv('Anahtar Sözcükler: [Birinci Sözcük], [İkinci Sözcük], [Üçüncü Sözcük]', kalin=False)
not_kutusu('Kılavuz 2.2.5: Özet 100 sözcükten az, 250 sözcükten fazla olamaz ve TEK SAYFA '
           'olmalıdır. Tablo/görsel, kaynak, dipnot ve alt başlık KULLANILMAZ. Anahtar '
           'sözcük sayısı en az 3, en fazla 5; her birinin ilk harfi büyük. Bkz. EK-6a.')

# --- Abstract ---
ortabaslik('ABSTRACT')
gv('[ENGLISH TITLE OF THE THESIS]', ortala=True, kalin=True)
gv(OGRENCI, ortala=True)
gv('Department of Management Information Systems', ortala=True)
gv('[Master\'s / Doctoral] Thesis', ortala=True)
gv('Anadolu University, Graduate School, [Month Year]', ortala=True)
gv('Supervisor: ' + DANISMAN, ortala=True)
gv()
gv('[Abstract text — must be a translation of the Turkish Özet.]')
gv()
gv('Keywords: [First], [Second], [Third]')
not_kutusu('Kılavuz 2.2.5: Türkçe yazılan tezde İngilizce özet, Türkçe özetin ÇEVİRİSİ '
           'olmalıdır. Aynı sözcük sınırları geçerlidir.')

# --- Ön Söz / Teşekkür ---
ortabaslik('ÖN SÖZ')
gv('[Ön söz metni. Teze ilişkin kısa bilgi verilir; katkısı olan kişi ve kuruluşlara '
   'teşekkür edilebilir.]')
not_kutusu('Kılavuz 2.2.6: Ön söz ile teşekkür sayfalarından YALNIZCA BİRİ tercih edilir. '
           'Kılavuz 1.2: tezde yalnızca Ön Söz/Teşekkür ve dipnotlarda 1. tekil kişi '
           'anlatımı uygundur.')

# --- Etik beyanname ---
ortabaslik('ETİK İLKE VE KURALLARA UYGUNLUK BEYANNAMESİ')
gv('[Enstitünün EK-7a biçimindeki beyanname metni ve imza.]')
not_kutusu('Kılavuz 2.2.7: Zorunludur. Çalışma insan katılımcı içerdiği için "Etik Kurul '
           'Onay" belgesi de EK olarak verilmek zorundadır (bkz. EK-7c). Bu tez insan '
           'katılımcılarla yürütüleceği için Etik Kurul onayı ZORUNLUDUR.')

# --- Üretken Yapay Zekâ Kullanım Beyanı (Şablon 1) ---
ortabaslik('ÜRETKEN YAPAY ZEKÂ KULLANIM BEYANI')
gv('Bu tezin yazım ve geliştirme sürecinde aşağıda belirtilen üretken yapay zekâ '
   'programından yararlanılmıştır. Yararlanılan destekler kalem kalem aşağıda '
   'listelenmiştir.')
t = d.add_table(rows=4, cols=2); t.style = 'Table Grid'
satirlar = [
    ('Kullanılan program', 'Anthropic Claude (Claude Code arayüzü üzerinden)'),
    ('Yararlanılan destek türleri',
     '(1) Yazılım geliştirme: tetikleyici ve zamanlama algoritmalarının kodlanması, '
     'veri tabanı şeması ve göç dosyaları, test betikleri. '
     '(2) Veri analizi betiklerinin yazımı: eşik işletim noktası ölçümleri, metin '
     'kodlama ve karşılaştırma betikleri. '
     '(3) Doküman tutarlılık denetimi: tasarım dokümanlarının kaynak kod ile '
     'karşılaştırılması ve güncellenmesi. '
     '(4) Metin düzenleme ve biçimlendirme desteği.'),
    ('Yararlanılmayan alanlar',
     'Araştırma sorusu ve hipotezlerin belirlenmesi, kuramsal çerçevenin seçimi, '
     'araştırma tasarımına ilişkin kararlar ve bulguların yorumlanması tez yazarına '
     'aittir. [Bu satır kendi durumunuza göre gözden geçirilmelidir.]'),
    ('Kullanım dönemi', '[Başlangıç] – [Bitiş]'),
]
for i, (a, b) in enumerate(satirlar):
    for j, metin in enumerate((a, b)):
        hp = t.cell(i, j).paragraphs[0]
        hp.paragraph_format.line_spacing = 1.0
        hp.paragraph_format.space_before = Pt(0)
        hp.paragraph_format.space_after = Pt(0)
        r = hp.add_run(metin)
        r.font.name, r.font.size = FONT, Pt(PT_TABLO)
        r.bold = (j == 0)
not_kutusu('Kılavuz 2.2.8 (Şablon 1): Tezin yazımında üretken yapay zekâ programlarından '
           'yararlanılmışsa öğrenci yararlandığı programı ve destekleri BELİRTMEK '
           'ZORUNDADIR. Üretken yapay zekâ benzerlik oranı Enstitü Kurulunun belirlediği '
           'orandır. Yukarıdaki tablo Enstitünün Şablon 1 biçimine göre son hâline '
           'getirilmelidir.')

# --- İçindekiler / dizinler ---
ortabaslik('İÇİNDEKİLER')
gv('[Word\'ün otomatik içindekiler alanı buraya eklenecektir.]')
not_kutusu('Kılavuz 2.2.9: İçindekiler listesi 12 punto, 1,5 satır aralığı ve KALIN '
           'yazılır. Adlandırma ve numaralandırma metin içindekiyle BİREBİR aynı olmalıdır. '
           'Başlık adı ile sayfa numarası arası sıra noktalarla tamamlanır. Latince '
           'sözcükler ve özel karakterler dışında italik kullanılmaz.')
ortabaslik('TABLOLAR DİZİNİ')
not_kutusu('Kılavuz 2.2.10: Tablolar numara sırasına göre sola dayalı, alt alta ve '
           'aralarında 12 nk boşlukla listelenir (bkz. EK-10a).')
ortabaslik('ŞEKİLLER DİZİNİ')
not_kutusu('Bkz. EK-10b. Şekiller yoksa bu sayfa kullanılmaz.')
ortabaslik('KISALTMALAR DİZİNİ')
gv('AIM\tMüdahale Kabul Edilebilirlik Ölçeği [Acceptability of Intervention Measure]')
gv('APA-7\tAmerikan Psikoloji Derneği Yazım Kılavuzu 7. Sürüm')
gv('IAM\tMüdahale Uygunluk Ölçeği [Intervention Appropriateness Measure]')
gv('JITAI\tTam Zamanında Uyarlanabilir Müdahale [Just-in-Time Adaptive Intervention]')
gv('ÖYS\tÖğrenme Yönetim Sistemi')
not_kutusu('Kılavuz 2.2.11: Kısaltmalar ALFABETİK sırayla, sol çerçeve boşluğundan sonra '
           'alt alta; tanımlar 1 cm boşluk bırakılarak blok hâlinde, öncesi ve sonrası '
           '12 nk boşlukla yazılır (bkz. EK-11). Yukarıdaki liste örnektir, tez metnine '
           'göre tamamlanmalıdır.')

# =========================================================================
# ANA KISIM — BİÇİM-1, arap rakamı, 1'den başlar
# =========================================================================
s = yeni_bolum()
numaralandir(s, 'decimal', start=1, goster=True)

KAYNAK = ('Bu başlığın içeriği için hazır kaynak: {0}. Kılavuz 2.3.1: birinci biçimde '
          'her ana başlık YENİ SAYFADAN başlar.')

baslik('1 Giriş', 1)
not_kutusu(KAYNAK.format('Kisisellestirilmis_Mesaj_Modeli.docx Bölüm 1 '
                         '(Çözülmeye Çalışılan Sorun)'))
baslik('1.1 Sorun', 2);        gv('[Metin.]')
baslik('1.2 Amaç', 2);         gv('[Metin.]')
baslik('1.3 Önem', 2);         gv('[Metin.]')
baslik('1.4 Varsayımlar', 2);  gv('[Metin.]')
baslik('1.5 Sınırlılıklar', 2)
not_kutusu('Hazır metin: Degerlendirme_Tasarimi.docx Bölüm 11 (11.1 tasarım ve kuramsal '
           'çerçeve, 11.2 fark-içinde-fark sınırları, 11.3 ölçüm ve kapsam, '
           '11.4 tetikleyici eşikleri ve kohort karşılaştırması).')
gv('[Metin.]')
baslik('1.6 Tanımlar', 2);     gv('[Metin.]')

baslik('2 Alan Yazın', 1)
not_kutusu(KAYNAK.format('Kisisellestirilmis_Mesaj_Modeli.docx Bölüm 1.4 (kuramsal '
                         'konumlandırma), Bölüm 7 (karşılıklılık) ve Bölüm 10 (kaynakça)'))
baslik('2.1 [Alan yazın alt başlığı]', 2); gv('[Metin.]')
baslik('2.2 [Alan yazın alt başlığı]', 2); gv('[Metin.]')

baslik('3 Yöntem', 1)
not_kutusu(KAYNAK.format('Degerlendirme_Tasarimi.docx Bölüm 10 (Tez Yöntem Bölümü İçin '
                         'Hazır Metin) ve Bölüm 3 (Tasarım)'))
baslik('3.1 Araştırma Modeli', 2)
not_kutusu('Hazır metin: Degerlendirme_Tasarimi.docx 10.2 (temel tasarım: müdahale grubu + '
           'eşlenmiş karşılaştırma kohortu) ve 10.3 (randomizasyon uygulanmaması).')
gv('[Metin.]')
baslik('3.2 Evren ve Örneklem', 2)
not_kutusu('Birincil analiz örneklemi üçüncü sınıf öğrencileridir (2026-11-03 kararı); '
           'gerekçe ve dış geçerlilik notu Degerlendirme_Tasarimi.docx 11.2\'de.')
gv('[Metin.]')
baslik('3.3 Veri Toplama Tekniği ve Aracı', 2)
not_kutusu('Hazır kaynaklar: YBS_Arastirma_Kayit_Formu (anket alanlarının tek kaynağı), '
           'Degerlendirme_Tasarimi.docx 4.3 (kabul edilebilirlik ölçümü — AIM/IAM).')
gv('[Metin.]')
baslik('3.4 Veri Analizi', 2)
not_kutusu('Hazır metin: Degerlendirme_Tasarimi.docx Bölüm 5 (Analiz Planı) — 5.1 birincil '
           'analiz, 5.2 eşlenmiş fark-içinde-fark, 5.3 zamanlama ekseni, 5.4 A6, '
           '5.5 ortak kurallar.')
gv('[Metin.]')

baslik('4 Bulgular', 1)
not_kutusu('Bu bölümdeki her sayı, python/ altındaki bir betikten üretilmiş numaralı bir '
           'tabloya dayanmalıdır. Hâlihazırda yeniden üretilebilir ölçümler: '
           'ogrenci_erisim_ozeti.py, '
           'kalibrasyon/t2_esik.py.')
baslik('4.1 [Bulgu alt başlığı]', 2); gv('[Metin.]')
baslik('4.2 [Bulgu alt başlığı]', 2); gv('[Metin.]')

baslik('5 Sonuç, Tartışma ve Öneriler', 1)
baslik('5.1 Sonuç', 2);    gv('[Metin.]')
baslik('5.2 Tartışma', 2); gv('[Metin.]')
baslik('5.3 Öneriler', 2); gv('[Metin.]')

# =========================================================================
# ARKA KISIM
# =========================================================================
ortabaslik('KAYNAKÇA')
not_kutusu('Kılavuz 2.4.1: Başlık numarası VERİLMEZ. Yazar soyadına göre alfabetik. '
           'Asılı satır girintisi 1,25 cm, TEK satır aralığı, paragraf öncesi 0 nk, '
           'sonrası 6 nk. APA-7 esas alınır. Hazır kaynakçalar: '
           'Kisisellestirilmis_Mesaj_Modeli.docx Bölüm 10 ve '
           'Degerlendirme_Tasarimi.docx Bölüm 12.')

s = yeni_bolum()
numaralandir(s, 'decimal', goster=False)   # Ekler ve Öz Geçmiş numarasız (kılavuz 1.5)
ortabaslik('EKLER')
gv('Ek 1. Etik Kurul Onay Belgesi')
gv('Ek 2. Veri Toplama Aracı (YBS Araştırma Kayıt Formu)')
gv('Ek 3. [Diğer ekler]')
not_kutusu('Kılavuz 1.5: Ekler ve Öz Geçmiş sayfalarına sayfa numarası VERİLMEZ. '
           'Dört sayfadan uzun tablo/şekil/görseller Ek olarak verilir (kılavuz 1.6).')
ortabaslik('ÖZ GEÇMİŞ')
gv('[Kılavuz 2.4.3 biçiminde öz geçmiş.]')

d.save('Tez.docx')
print('Tez.docx yazıldı')
