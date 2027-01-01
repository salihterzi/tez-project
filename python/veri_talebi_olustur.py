# -*- coding: utf-8 -*-
"""Kurumsal veri talebi belgesini üretir: Kisisellestirilmis_Mesaj_Veri_Talebi.docx

Kaynak kararlar ve gerekçeleri `KARARLAR.md` 2026-11-12 girişlerindedir. Talep edilen
alanların listesi, `Degerlendirme_Tasarimi.docx`'in ihtiyaç duyduğu ama mevcut veri
çıkarımında BULUNMAYAN alanlardan türetilmiştir; her kalem için "niçin gerekli"
yazılmıştır, çünkü gerekçesiz veri talebi kurumda karşılık bulmaz.

ÖLÇÜT: yalnızca ŞART olan kalemler. "İyi olur" düzeyindeki kalemler (ders kayıt listesi,
kayıt dondurma kayıtları) bilinçli olarak DIŞARIDA bırakılmıştır — ders kayıt listesinin
gerekçesi 2026-11-12'de veriyle sınandı ve zayıf bulundu (eriştiği ders sayısı ile aktif
gün oranı arasındaki korelasyon 0,40; yani ders sayısı bağımsız bilgi taşıyor ve mevcut
eşleştirme ölçütleri yeterli).

Yeniden üretmek için:  python3 python/veri_talebi_olustur.py
DİKKAT: Belgeyi sıfırdan üretir; elle yapılmış düzenlemeleri SİLER.
"""
import pathlib

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Cm, Pt

FONT, PT_GOVDE, PT_TABLO = "Times New Roman", 11, 10
CIKTI = pathlib.Path(__file__).resolve().parent.parent / "Kisisellestirilmis_Mesaj_Veri_Talebi.docx"

d = Document()
s = d.sections[0]
s.top_margin, s.bottom_margin = Cm(2.5), Cm(2.5)
s.left_margin, s.right_margin = Cm(2.5), Cm(2.5)

normal = d.styles["Normal"]
normal.font.name, normal.font.size = FONT, Pt(PT_GOVDE)
normal.paragraph_format.space_after = Pt(6)


def tr_buyut(metin):
    """Türkçe büyük harf. Python'ın upper()'ı i -> I yapar, i -> İ yapmaz (CLAUDE.md)."""
    return metin.translate(str.maketrans("iıçğöşü", "İIÇĞÖŞÜ")).upper()


def baslik(metin, duzey=1):
    p = d.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    r = p.add_run(tr_buyut(metin) if duzey == 1 else metin)
    r.bold = True
    r.font.name, r.font.size = FONT, Pt(PT_GOVDE + (1 if duzey == 1 else 0))
    p.paragraph_format.space_before = Pt(12 if duzey == 1 else 8)
    return p


def gv(metin, yasli=True):
    p = d.add_paragraph(metin)
    if yasli:
        p.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    return p


def madde(metin):
    p = d.add_paragraph(metin, style="List Bullet")
    p.paragraph_format.space_after = Pt(3)
    return p


def tablo(basliklar, satirlar, genislikler=None):
    t = d.add_table(rows=1, cols=len(basliklar))
    t.style = "Table Grid"
    for i, b in enumerate(basliklar):
        hucre = t.rows[0].cells[i]
        hucre.text = ""
        r = hucre.paragraphs[0].add_run(b)
        r.bold = True
        r.font.name, r.font.size = FONT, Pt(PT_TABLO)
    for satir in satirlar:
        hucreler = t.add_row().cells
        for i, deger in enumerate(satir):
            hucreler[i].text = ""
            r = hucreler[i].paragraphs[0].add_run(str(deger))
            r.font.name, r.font.size = FONT, Pt(PT_TABLO)
    if genislikler:
        for satir in t.rows:
            for i, g in enumerate(genislikler):
                satir.cells[i].width = Cm(g)
    d.add_paragraph()
    return t


# ============================================================ BAŞLIK
p = d.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
r = p.add_run(tr_buyut("Kişiselleştirilmiş Mesaj Çalışması — Kurumsal Veri Talebi"))
r.bold = True
r.font.name, r.font.size = FONT, Pt(13)

gv("Anadolu Üniversitesi · Yönetim Bilişim Sistemleri · Yüksek Lisans Tez Çalışması", False)
gv("Belge sürümü: [tarih] · İlgili çalışma belgesi: Degerlendirme_Tasarimi.docx", False)

# ============================================================ 1
baslik("1 Talebin Amacı ve Kapsamı")
gv("Uzaktan eğitim öğrencilerine kişiselleştirilmiş yönlendirme mesajları gönderen bir "
   "bilgi sisteminin bir akademik dönem boyunca değerlendirilmesi planlanmaktadır. "
   "Değerlendirme, müdahale grubunun dönemler arası katılım değişimini, çalışmaya "
   "katılmayan eşlenmiş öğrencilerin aynı dönemdeki değişimiyle karşılaştıran yarı-deneysel "
   "bir tasarıma dayanmaktadır (eşlenmiş fark-içinde-fark).")
gv("Bu tasarımın geçerliliği iki koşula bağlıdır ve her iki koşul da aşağıda talep edilen "
   "veriyi gerektirir: (1) müdahale öncesi iki ardışık aynı mevsim döneminin bulunması — "
   "paralel eğilim varsayımının sınanabilmesi için; (2) karşılaştırma grubunun, müdahale "
   "grubuyla sınıf düzeyi ve program bakımından eşleştirilebilmesi.")
gv("Karşılaştırma grubu için hiçbir yeni veri toplanmayacak, hiçbir öğrenciyle iletişime "
   "geçilmeyecektir; yalnızca kurumun öğrenme yönetim sisteminde hâlihazırda tutulan "
   "kayıtlar üzerinde ikincil analiz yapılacaktır.")

# ============================================================ 2
baslik("2 Talep Edilen Kalemler")
gv("Dört kalem talep edilmektedir. Her kalemin yanında, çalışmanın hangi adımının o "
   "kaleme bağlı olduğu belirtilmiştir.")

tablo(
    ["No", "Kalem", "Niçin gerekli"],
    [
        ["1", "Şubat–Haziran 2026 dönemine ait etkileşim kayıtları",
         "Paralel eğilim testinin gerektirdiği ikinci ön-dönem. Birinci ön-dönem "
         "(Şubat–Haziran 2025) hâlihazırda mevcuttur. Bu kalem olmadan çalışmanın temel "
         "iddiası nedensel kipte kurulamaz."],
        ["2", "Öğrenci başına program / bölüm kodu",
         "Davet öncelikle Yönetim Bilişim Sistemleri programının üçüncü sınıf öğrencilerine "
         "yapılacak, katılım yetersiz kalırsa kurum genelindeki üçüncü sınıfa "
         "genişletilecektir. Her iki durumda da karşılaştırma grubu müdahale grubuyla aynı "
         "havuzdan seçilir. Mevcut çıkarımda program bilgisi bulunmadığından, program ancak "
         "ders kodundan tahmin edilebilmekte; bu da ortak dersler nedeniyle güvenilir "
         "değildir. Program kodu olmadan ne davet listesi ne karşılaştırma kohortu "
         "kurulabilir."],
        ["3", "Öğrenci başına sınıf düzeyi (dönem bazında)",
         "Eşleştirme ölçütlerinden biridir. Mevcut çıkarımda sınıf düzeyi ders kodunun "
         "düzey basamağından türetilmektedir; ders tekrarı ve farklı düzeyden seçmeli "
         "dersler bu türetmeyi yanıltmaktadır."],
        ["4", "Dönem akademik takvimi (her üç dönem için)",
         "Birincil sonuç değişkeni “aktif gün oranı”dır ve paydası dönemin gün sayısıdır. "
         "Resmî dönem sınırları olmadan farklı uzunluktaki dönemler karşılaştırılamaz."],
    ],
    [1.2, 5.5, 9.3],
)

# ============================================================ 3
baslik("3 Kalem 1 — Etkileşim Kayıtlarının Biçimi")
gv("Veri, hâlihazırda mevcut olan Şubat–Haziran 2025 çıkarımıyla AYNI yapıda istenmektedir; "
   "böylece ek bir dönüştürme gerekmez. Tercih edilen biçim tek bir elektronik tablo "
   "dosyasıdır; aşağıdaki sayfa adları ve sütun başlıkları birebir korunmalıdır. Sütunların "
   "sırası önemli değildir.")

baslik("3.1 Materyal_Erisim_Log sayfası (zorunlu)", 2)
tablo(["Sütun", "Tip", "Açıklama"],
      [["ogrenciNo", "tam sayı", "Anonimleştirilmiş öğrenci kimliği — bkz. Bölüm 4"],
       ["dersKodu", "metin", "Örn. YBS304U"],
       ["yil", "tam sayı", "Akademik yılın BAŞLANGIÇ yılı — bkz. Bölüm 4"],
       ["donem", "tam sayı", "Bahar dönemi için 2"],
       ["materyalTipi", "metin", "Örn. Ünite Özeti, Canlı Ders Kayıtları"],
       ["uniteNo", "tam sayı", "Ünite numarası (yoksa 0)"],
       ["islemZamani", "tarih-saat", "Erişim anı, saniye duyarlığında"]],
      [3.6, 2.6, 9.8])

baslik("3.2 Login_Log sayfası (ikincil analizler için)", 2)
tablo(["Sütun", "Tip", "Açıklama"],
      [["ogrenciNo", "tam sayı", "Aynı anonimleştirme"],
       ["yil", "tam sayı", "Akademik yıl başlangıcı"],
       ["donem", "tam sayı", "Bahar için 2"],
       ["islemZamani", "tarih-saat", "Giriş anı"]],
      [3.6, 2.6, 9.8])

baslik("3.3 Sinav_Sonuclari sayfası (ikincil analizler için)", 2)
tablo(["Sütun", "Tip", "Açıklama"],
      [["ogrenciNo · dersKodu · yil · donem", "—", "Yukarıdakiyle aynı"],
       ["puan · sure · soruSayisi", "tam sayı", "Sınav sonucu alanları"],
       ["dogru · yanlis · bos", "tam sayı", "Soru dağılımı"],
       ["uniteler", "metin", "İlgili üniteler"],
       ["islemZamani", "tarih-saat", "Sınav anı"]],
      [5.6, 2.2, 8.2])
gv("Not: mevcut çıkarımda sınav sonucu kaydı bulunan öğrenci sayısı, materyal erişimi "
   "bulunan öğrenci sayısının yaklaşık beşte biri kadardır. Bu oranın gerçek sınav katılımını "
   "mı yoksa çıkarımın kapsamını mı yansıttığının belirtilmesi, ikincil analizlerin "
   "yorumlanması açısından yararlı olacaktır.")

baslik("3.4 Demografik sayfası (yalnızca yeni öğrenci varsa)", 2)
gv("Öğrenci demografik kayıtları hâlihazırda mevcuttur. Bu sayfa yalnızca önceki çıkarımda "
   "bulunmayan öğrenciler için gereklidir: ogrenciNo, cinsiyet, dogumTarihi.")

# ============================================================ 4
baslik("4 Üç Zorunlu Koşul")
gv("Aşağıdaki üç koşul sağlanmazsa veri teslim edilmiş olsa bile analizde kullanılamaz. "
   "Bunlar teknik ayrıntı değil, tasarımın ön koşullarıdır.")

baslik("4.1 Öğrenci kimliği dönemler arasında eşleştirilebilir olmalıdır", 2)
gv("Öğrenci numarası anonimleştirilebilir; ancak AYNI öğrenciye her üç dönemde de AYNI "
   "takma kimlik verilmelidir. Çalışmanın tamamı, aynı öğrencinin dönemler arası "
   "değişimini ölçmeye dayanır. Her dönem için bağımsız üretilmiş takma kimlikler, veriyi "
   "bu çalışma için tümüyle kullanılamaz hâle getirir. Takma kimlik üretiminde kullanılan "
   "eşleme tablosunun araştırmacıyla paylaşılması gerekmez; yalnızca tutarlılık önemlidir.")

baslik("4.2 Dönem etiketlemesi mevcut çıkarımla aynı kurala uymalıdır", 2)
gv("Mevcut çıkarımda “yil” alanı akademik yılın BAŞLANGIÇ yılını taşımaktadır: "
   "Şubat–Haziran 2025 dönemi (yil = 2024, donem = 2) olarak kodlanmıştır. Yeni dönem buna "
   "uygun olarak (yil = 2025, donem = 2) biçiminde kodlanmalıdır. Takvim yılının "
   "kullanılması hâlinde “aynı mevsim dönemi” eşleştirmesi hatasız görünen ama yanlış "
   "sonuç üreten bir biçimde bozulur.")

baslik("4.3 Dosya boyutu ve biçim", 2)
gv("Mevcut çıkarımda Şubat–Haziran 2025 dönemi için yaklaşık 3,8 milyon materyal erişim "
   "satırı, 0,9 milyon giriş kaydı ve 0,4 milyon sınav sonucu bulunmaktadır; yeni dönemin "
   "benzer ölçekte olması beklenir. Elektronik tablo biçiminin sayfa başına satır sınırı "
   "(1.048.576) bu hacmi karşılamadığından, aşağıdaki iki seçenekten biri tercih "
   "edilmelidir:")
madde("CSV biçimi (UTF-8 kodlamalı, virgülle ayrılmış) — tercih edilen seçenek; "
      "her tablo ayrı bir dosya olarak teslim edilebilir.")
madde("Elektronik tablo biçiminde, aynı sayfa adının ardına sıra numarası eklenerek "
      "bölünmüş dosyalar (örn. Materyal_Erisim_Log_1, Materyal_Erisim_Log_2).")

# ============================================================ 5
baslik("5 Kalem 2–4 — Biçim")
baslik("5.1 Program ve sınıf düzeyi", 2)
gv("Öğrenci başına tek satır yeterlidir; anonimleştirilmiş kimlik, Bölüm 4.1’deki aynı "
   "takma kimlik olmalıdır.")
tablo(["Sütun", "Açıklama"],
      [["ogrenciNo", "Bölüm 4.1’deki takma kimlik"],
       ["programKodu", "Kayıtlı olduğu program / bölüm"],
       ["sinifDuzeyi", "Öğrenci bilgi sistemindeki resmî sınıf düzeyi"],
       ["donem", "Hangi döneme ait olduğu (sınıf düzeyi dönemle değişir)"]],
      [3.6, 12.4])

baslik("5.2 Akademik takvim", 2)
gv("Her üç dönem için (Şubat–Haziran 2025, Şubat–Haziran 2026 ve çalışma dönemi olan "
   "Şubat–Haziran 2027) resmî başlangıç ve bitiş tarihleri ile ara sınav ve dönem sonu "
   "sınav tarihleri. Serbest biçimde, kısa bir tablo yeterlidir.")
gv("Gerekçe: mevcut çıkarımda gözlenen etkinlik aralığı 146 gün sürmekte, buna karşılık "
   "planlanan çalışma dönemi 97 gündür. Birincil sonuç değişkeni bir ORAN olduğundan, "
   "paydanın her dönem için resmî takvimden alınması gerekir; aksi hâlde dönemler farklı "
   "ölçeklerde karşılaştırılmış olur.")

# ============================================================ 6
baslik("6 Zamanlama")
gv("Veri talebinin etik kurul başvurusundan ÖNCE sonuçlanması gerekmektedir. Başvuru "
   "dosyasında yer alacak örneklem büyüklüğü gerekçesi, aynı öğrencilerin iki ardışık "
   "dönemdeki katılım düzeyleri arasındaki korelasyona dayanmakta; bu korelasyon ise ancak "
   "Kalem 1 teslim edildikten sonra hesaplanabilmektedir. Etik kurul başvurusunun dönem "
   "başlangıcından en az iki-üç ay önce yapılması planlandığından, veri talebinin bu "
   "tarihten önce karşılanması kritik yolda yer almaktadır.")

# ============================================================ 7
baslik("7 Kişisel Veri ve Gizlilik")
madde("Karşılaştırma grubundaki hiçbir öğrenciyle iletişime geçilmeyecek, bu grup için "
      "hiçbir yeni veri toplanmayacaktır.")
madde("Ad, soyad, iletişim bilgisi ve T.C. kimlik numarası talep edilmemektedir.")
madde("Öğrenci numarası anonimleştirilmiş olarak teslim edilebilir; yalnızca dönemler "
      "arası tutarlılık gerekmektedir (Bölüm 4.1).")
madde("Veri yalnızca bu tez çalışması kapsamında kullanılacak, üçüncü taraflarla "
      "paylaşılmayacak ve çalışma tamamlandıktan sonra kurumun belirleyeceği süre "
      "sonunda imha edilecektir.")
madde("Analiz sonuçları birey düzeyinde değil, grup düzeyinde raporlanacaktır.")

d.save(CIKTI)
print(f"Yazıldı: {CIKTI}")
