# -*- coding: utf-8 -*-
"""
T3_DUSUS_ORANI — haftalık düşüş oranının türetilmesi (2026-12-29)
=================================================================
`App\\Service\\DailyTriggerEvaluator::T3_DUSUS_ORANI` (= 0,5) sabitinin gerekçesini
geçmiş dönem verisinden üretir.

ORANIN KATEGORİSİ: D (TANIMSAL) — 2026-12-29 kullanıcı kararı
--------------------------------------------------------------
0,50 **ayarlanmış bir parametre değil, "yarılanma" kavramının aritmetik karşılığıdır.**
Tezde kalibre edilmiş bir eşik gibi SUNULMAZ; tanım gereği 0,50 diye raporlanır
(reports/method.md kategori şeması: **D — yapısal/aritmetik zorunluluk**, önceki hâli
**I — izi sürülemedi**). Oran taraması bu yüzden TEZDE RAPORLANMAYACAK; betikte
`--oranlar` ile duruyor ama VARSAYILAN KOŞUM yalnızca 0,50 üretir.

Kararın gerekçesi: proje baştan beri "yarılanma" diyor (KARARLAR.md, CLAUDE.md,
Kisisellestirilmis_Mesaj_Modeli.docx, PHP docblock'u) ve 2026-11-06 ölçümünde
karşılaştırılan dört tanımın DÖRDÜ de `× 0,50` kullanıyor — yani oran hiç serbest
bırakılmamıştı. Serbest olan ve ölçülen eksen YAPIYDI (tek karşılaştırma → iki ardışık).
"Niye yarılanma" sorusunun cevabı ampirik değil iletişimseldir: yarılanma, öğrenciye,
jüriye ve koda AYNI biçimde anlatılabilen bir birimdir; literatürde %50'lik bir düşüş
eşiği yoktur, dolayısıyla alternatifi de literatürden gelmez.

DİKKAT — "yarısının yarısı" kuralın EŞDEĞERİ DEĞİL, SONUCUDUR
-------------------------------------------------------------
Kural iki AYRI karşılaştırmadır. `buHafta < gecenHafta × 0,5` VE
`gecenHafta < oncekiHafta × 0,5` koşulu "çeyreğe inme"yi GEREKTİRİR ama ona EŞDEĞER
DEĞİLDİR. Karşı örnek — (önceki, geçen, bu) = (12, 11, 2):

    çeyreğe indi mi?   2 < 12 × 0,25 = 3   ✓ evet
    kural tetikler mi? 11 < 12 × 0,5  = 6   ✗ HAYIR

Yani mantıksal yön tek taraflı: iki ardışık yarılanma ⟹ çeyreğe inme, tersi değil.
"Çeyreğe inme" DAHA GENİŞ bir kümedir ve tek başına tanım olarak kullanılırsa kural FAZLA
tetikler (yukarıdaki öğrenci iki hafta yüksek seyredip tek seferde çökmüştür — T3'ün
aradığı SÜREGELEN düşüş değildir).

Tez metninde ve dokümanlarda tanım **"iki ardışık haftalık yarılanma"** olarak yazılmalı;
"iki haftada çeyreğe inme" yalnızca ardından gelen SEZGİSEL OKUMA cümlesi olarak geçmeli.
PHP docblock'u bunu doğru yapıyor (önce koşul, sonra gloss) — ama o gloss tek başına tez
metnine taşınırsa tanım bozulur.

AYRICA (reports/method.md §7.9). T3'ün bugün tezde geçen sayıları (%55,4 → %12,1,
1,37× → 1,71×) yalnızca PHP docblock'unda kayıtlı; üretici betik `python/` ve `arsiv/`
altında YOKTU. Bu betik o borcu da kapatır — çıktısının ilk satırı, docblock'taki
`r = 0,50` sütununu yeniden üretmek zorundadır. Üretmiyorsa docblock'taki sayılar
yanlıştır ya da bu betik üretimden sapmıştır; iki durumda da sayı tezde geçemez.

NE ÖLÇÜLÜYOR
------------
İki eksenli ızgara: YAPI (tek karşılaştırma / iki ardışık) × ORAN (0,3 … 0,7). Her hücre
için dört gösterge:

  1. tetiklenen öğrenci-günü oranı      -> müdahale HACMİ (yük)
  2. en az bir kez tetiklenen öğrenci   -> KAPSAMA (kaç öğrenciye dokunur)
  3. kaldıraç = P(sonraki 7 gün sessiz | tetiklendi) / taban oran  -> İLERİ YÖNLÜ İSABET
  4. duyarlılık (recall) = tetiklenen sessizleşme / tüm sessizleşme -> KAÇIRILAN

Dördüncüsü MEVCUT ÖLÇÜMDE DE YOKTU ve eklenmesi zorunlu: kaldıraç tek başına oyuna
açıktır. Oranı 0,1 yapın — çok az tetiklenir, kaldıraç yüksek görünür, ama tetikleyici
fiilen ölmüştür. Hacim ile duyarlılık birlikte okunmadıkça "iyi eşik" cümlesi kurulamaz.

HEDEF BİR OPTİMUM DEĞİL, İŞLETİM NOKTASIDIR. T2'de aynı tuzaktan kaçınıldı: F1 optimumu
~30 günü işaret etti, 7 seçildi ve sapma açıkça gerekçelendirildi
(`DailyTriggerEvaluator.php:74-77`) — kategori A değil **C** oldu. T3 oranı için
hedeflenen de budur; 0,5 pekâlâ kalabilir, ama "eğriyi gördük, bilerek burada durduk"
diyerek.

TAMSAYI IZGARASI — PLATO (TABLO 2, yalnızca `--oranlar` ile birden çok oran verilirse).
2026-12-29 kararından sonra bu tablo TEZE GİRMEZ; duyarlılık merakı için bırakıldı. Koşul
`buHafta < gecenHafta × r` ve sayılar küçük tamsayılar. gecenHafta=3 iken r = 0,4 / 0,5 /
0,6 üçü de `buHafta <= 1` demektir — yani farklı oranlar AYNI kararı verir. Referans
veride haftalık sayılar dönemin büyük kısmında küçük (kohort medyanı 4. haftada 0,
8. haftada 1), dolayısıyla geniş bir platonun çıkması olası. Çıkarsa sonuç bir
optimizasyon değil DUYARLILIK ANALİZİ olur ve savunmadaki cümle şu olur: "sonuçlarımız
bu orana duyarlı değildir, 0,4-0,6 aralığında aynı öğrenci-günleri tetiklenir." Bu,
"0,5 optimaldir" demekten daha güçlüdür — soruyu savunmaz, ortadan kaldırır. TABLO 2
komşu oranlar arasında kararı DEĞİŞEN öğrenci-günü sayısını verir, yani platoyu ölçer.

ÜRETİMLE HİZA (uydurma yok, kopyalama var)
------------------------------------------
Pencereler `python/ogrenci_erisim_ozeti.py:65-67` ile BİREBİR aynı olmak zorunda; bu
projede simülasyon pencereleri üretimden saptığı için T3'ün "hiç tetiklenmiyor"
görünmesi bir kez yaşandı (KARARLAR.md 2026-12-2x girdisi, "Simülasyon pencereleri
üretimle hizalandı"):

    bu_hafta     = [bugun-7,  bugun)
    gecen_hafta  = [bugun-14, bugun-7)
    onceki_hafta = [bugun-21, bugun-14)

`bugun`ün kendisi GEÇMİŞ pencerelerin DIŞINDADIR (üretimde `islem_zamani < bugun`), çünkü
gece 02:30'da koşan iş bugünün henüz oluşmamış erişimini sayamaz. Buna karşılık İLERİ
pencere `[bugun, bugun+7)` bugünü İÇERİR — mesaj o gün gittiği için "tetiklenme sonrası
7 gün" o günden başlar.

GUARD da üretimden kopyalanır (`DailyTriggerEvaluator.php:266-270`): `gecenHafta > 0` VE
`oncekiHafta > 0` olmayan öğrenci-günü T3 için HİÇ DEĞERLENDİRİLMEZ (sıfıra bölme yerine
açık guard). Tamamen durmuş öğrenci T3'ün değil T2'nin işidir ve T2 daha yüksek
önceliklidir. Bu yüzden duyarlılık (recall) GUARD'DAN GEÇEN küme içinde hesaplanır —
aksi hâlde T3, yapısal olarak göremediği vakalardan sorumlu tutulmuş olur.

SAĞ-SANSÜR (t2_esik_kalibrasyonu.py'deki düzeltmenin aynısı). Bir öğrenci-günü ancak
ileri pencere TAM gözlenebiliyorsa (`gun + 7 <= gözlem sonu`) analize girer. Yoksa dönem
sonuna yakın günler yapay olarak "sessiz" görünür ve kaldıraç şişer.

ÖNCELİK SIRASI KAPSAM DIŞI. Bu betik T3 KURALINI ölçer, T3'ün GÖNDERİLME oranını değil.
Üretimde T1 > T2 > T3 > T4 önceliği var ve T3'e uyan öğrencilerin bir kısmında T2 önce
tetikleniyor (KARARLAR.md: "kâğıt üstünde %14'lük desen, uygulamada %8,6"). Haftalık
tavan ve sessizlik kapıları da burada yok. Karşılaştırılabilirlik için bu doğrudur —
2026-11-06 ölçümü de kuralı ölçmüştü — ama tezde "T3 öğrencilerin %X'ini tetikler"
cümlesi kurulurken bu fark BEYAN EDİLMELİDİR.

HANGİ VERİ
----------
`(yil=2024, donem=2)` = Şubat-Haziran 2025, 49.384 öğrenci: veritabanındaki TEK gerçek
kurumsal dönem (reports/method.md §3.1).

  - `(2027, 1)` SENTETİKTİR — 2024/2'nin 750 gün kaydırılmış kopyası, üstüne 301
    öğrencilik arketip simülasyonu yazılmış. Üzerinde oran taraması yapılırsa ölçülen şey
    davranış değil KAYDIRMA ARTIĞI olur (§3.5'te `_sim_q_esik.py` ile aynı tuzak).
    Betik bu dönem verilirse UYARI basar.
  - `(2026, 2)` 40 satırlık canlı duman testidir.
  - Şubat-Haziran 2026 verisi geldiğinde `--yil 2025 --donem 2` ile TEKRAR koşulmalıdır.
    ETİKET TUZAĞI: `yil` akademik yılın BAŞLANGIÇ yılıdır — Şubat-Haziran 2026 verisi
    (2025, 2) olarak yüklenmelidir, (2026, 2) olarak değil.

T3 için dönem seçimi diğer eşiklere göre daha az kritiktir: kural GÖRELİDİR (öğrenciyi
kendi önceki haftasıyla kıyaslar), bu yüzden `method.md` §3.6 taşınabilirliğini "yüksek"
işaretler. 2026 verisini beklemesi gereken T4'ün 0,70'idir, T3'ün 0,5'i değil.

KULLANIM
--------
    docker compose exec python python betikler/t3_dusus_orani.py --yil 2024 --donem 2
    docker compose exec python python betikler/t3_dusus_orani.py --oranlar 0.4 0.5 0.6

Bu betik canlı sistemin parçası DEĞİLDİR — tek seferlik/geriye dönük bir kalibrasyon
aracıdır (t2_esik_kalibrasyonu.py ile aynı statü). Bulgulara göre
`DailyTriggerEvaluator::T3_DUSUS_ORANI` ELLE güncellenir; betik hiçbir şey yazmaz.
"""

import argparse
import csv
import pathlib
import sys

import numpy as np
import pandas as pd

# Günlük matris, prefix toplam, dönem başlangıcı ve biçimleme ORTAK modüldedir — aynı
# mantık t4_kohort_orani.py'de de geçiyor ve iki kopya SESSİZCE sapardı (bkz. _ortak.py).
import _ortak
from _ortak import PYTHON_KOKU, pipeline
from _ortak import vir as _vir

# Üretimdeki değer ortada tutuluyor ki tablonun hangi satırının "yürürlükteki" olduğu
# çıktıda görünsün. DailyTriggerEvaluator::T3_DUSUS_ORANI ile AYNI olmalı.
URETIM_ORANI = 0.5

# VARSAYILAN YALNIZCA ÜRETİM ORANI (2026-12-29 kararı: oran TANIMSAL, taranmayacak).
# Varsayılan koşumun tek işi §7.9 borcunu kapatmak: docblock'taki %12,1 / %41,7 / 1,71×
# sayılarını yeniden üretmek. Duyarlılık merakı için: `--oranlar 0.3 0.4 0.5 0.6 0.7`.
ORAN_ADAYLARI = [0.50]

# İleri yönlü isabet penceresi (gün). 7, üretimdeki küresel sessizlik ufkuyla
# (SESSIZLIK_ESIGI_GUN) ve 2026-11-06 ölçümünün kullandığı pencereyle aynı — o ölçümün
# sayılarını yeniden üretebilmek için DEĞİŞTİRİLMEMELİ.
ILERI_PENCERE_GUN = 7

# Geçmiş pencerelerin toplam uzunluğu: [bugun-21, bugun). Bir günün değerlendirilebilmesi
# için gözlem başlangıcından bu kadar gün geçmiş olmalı.
GECMIS_PENCERE_GUN = 21

YAPILAR = ["tek", "iki_ardisik"]


def pencereleri_hesapla(sayac):
    """Kümülatif toplamdan üç geçmiş + bir ileri pencere.

    `kum[:, i]` = 0..i-1 günlerinin toplamı (sona göre DIŞLAYICI prefix), böylece
    [a, b) aralığı tek çıkarmayla gelir: `kum[:, b] - kum[:, a]`. Pencere tanımları
    `ogrenci_erisim_ozeti.py:65-67` ile birebir.
    """
    n_ogrenci, n_gun = sayac.shape
    kum = _ortak.prefix_toplam(sayac)

    i = np.arange(n_gun)
    bu_hafta = np.full((n_ogrenci, n_gun), -1, dtype=np.int64)
    gecen_hafta = np.full_like(bu_hafta, -1)
    onceki_hafta = np.full_like(bu_hafta, -1)
    ileri = np.full_like(bu_hafta, -1)

    # Geçmişi tam olan günler: i >= 21 (önceki haftanın başı gözlem penceresine düşsün).
    g = i >= GECMIS_PENCERE_GUN
    bu_hafta[:, g] = kum[:, i[g]] - kum[:, i[g] - 7]
    gecen_hafta[:, g] = kum[:, i[g] - 7] - kum[:, i[g] - 14]
    onceki_hafta[:, g] = kum[:, i[g] - 14] - kum[:, i[g] - 21]

    # İleri penceresi tam gözlenen günler (sağ-sansür): i + 7 <= n_gun.
    ileriye_yeter = (i + ILERI_PENCERE_GUN) <= n_gun
    ileri[:, ileriye_yeter] = (kum[:, i[ileriye_yeter] + ILERI_PENCERE_GUN]
                              - kum[:, i[ileriye_yeter]])

    analizde = np.zeros((n_ogrenci, n_gun), dtype=bool)
    analizde[:, g & ileriye_yeter] = True
    return bu_hafta, gecen_hafta, onceki_hafta, ileri, analizde


def tetikleme_maskesi(bu_hafta, gecen_hafta, onceki_hafta, analizde, yapi, oran):
    """Verilen (yapı, oran) için T3 koşulunun doğru olduğu öğrenci-günleri.

    Koşul `DailyTriggerEvaluator.php:266-270`'ten kopyalandı. Guard (`gecenHafta > 0` VE
    `oncekiHafta > 0`) HER İKİ yapıda da uygulanır — "tek" yapıda `oncekiHafta`
    karşılaştırmaya girmez ama guard'ı üretimdeki haliyle korumak, iki yapının AYNI
    öğrenci-günü kümesi üzerinde kıyaslanmasını sağlar; yoksa fark kuraldan değil
    paydadan gelirdi.
    """
    guard = analizde & (gecen_hafta > 0) & (onceki_hafta > 0)
    ilk = bu_hafta < gecen_hafta * oran
    if yapi == "tek":
        return guard & ilk
    return guard & ilk & (gecen_hafta < onceki_hafta * oran)


def izgarayi_tara(bu_hafta, gecen_hafta, onceki_hafta, ileri, analizde, oranlar):
    """TABLO 1: her (yapı, oran) hücresi için dört gösterge."""
    guard = analizde & (gecen_hafta > 0) & (onceki_hafta > 0)
    n_guard = int(guard.sum())

    # "Sessizleşme" = ileri pencerede hiç olay yok. Taban oran, GUARD'DAN GEÇEN tüm
    # öğrenci-günlerinde bu olayın olasılığıdır — kaldıracın paydası budur.
    sessiz = guard & (ileri == 0)
    taban = int(sessiz.sum()) / n_guard if n_guard else float("nan")

    satirlar = []
    for yapi in YAPILAR:
        for oran in oranlar:
            tetik = tetikleme_maskesi(bu_hafta, gecen_hafta, onceki_hafta, analizde, yapi, oran)
            n_tetik = int(tetik.sum())

            n_tetik_sessiz = int((tetik & sessiz).sum())
            isabet = n_tetik_sessiz / n_tetik if n_tetik else float("nan")
            kaldirac = isabet / taban if n_tetik and taban else float("nan")
            # Duyarlılık: gerçekten sessizleşen öğrenci-günlerinin kaçını yakaladık.
            duyarlilik = n_tetik_sessiz / int(sessiz.sum()) if sessiz.any() else float("nan")

            satirlar.append({
                "yapi": yapi,
                "oran": oran,
                "tetiklenen_ogrenci_gunu": n_tetik,
                "tetiklenen_gun_orani": n_tetik / n_guard if n_guard else float("nan"),
                "en_az_bir_kez_ogrenci_orani": float(tetik.any(axis=1).mean()),
                "ileri_isabet": isabet,
                "kaldirac": kaldirac,
                "duyarlilik": duyarlilik,
            })
    return pd.DataFrame(satirlar), taban, n_guard


def platoyu_olc(bu_hafta, gecen_hafta, onceki_hafta, analizde, oranlar):
    """TABLO 2: komşu oranlar arasında KARARI DEĞİŞEN öğrenci-günü sayısı.

    Tamsayı ızgarası yüzünden farklı oranlar aynı kararı verebilir (modül docstring'i).
    Burası onu ölçer: iki komşu oran arasındaki simetrik fark sıfıra yakınsa o aralık bir
    PLATODUR ve sonuçlar o aralıkta orana duyarlı değildir.
    """
    satirlar = []
    for yapi in YAPILAR:
        maskeler = [tetikleme_maskesi(bu_hafta, gecen_hafta, onceki_hafta, analizde, yapi, o)
                    for o in oranlar]
        for i in range(len(oranlar) - 1):
            farkli = int((maskeler[i] ^ maskeler[i + 1]).sum())
            # Payda BİRLEŞİM (|A ∪ B|), alt oranın kümesi DEĞİL: yüksek oran çok daha fazla
            # tetiklediğinde simetrik fark alt kümeden büyük olur ve pay %100'ü aşar
            # (ilk sürümde %192 basıldı). Birleşime bölünce ölçü Jaccard uzaklığıdır:
            # %0 = iki oran AYNI kararı verir (tam plato), %100 = hiç örtüşmez.
            birlesim = int((maskeler[i] | maskeler[i + 1]).sum()) or 1
            satirlar.append({
                "yapi": yapi,
                "aralik": f"{_vir(oranlar[i], 2)} → {_vir(oranlar[i + 1], 2)}",
                "karari_degisen_ogrenci_gunu": farkli,
                "birlesime_gore_pay": farkli / birlesim,
            })
    return pd.DataFrame(satirlar)


def _tablo_bas(df, sutun_adlari):
    gosterim = df.rename(columns=sutun_adlari)
    print(gosterim.to_string(index=False))


def main():
    ap = argparse.ArgumentParser(
        description="T3_DUSUS_ORANI taraması — yapı × oran ızgarası (geçmiş dönem verisiyle)")
    ap.add_argument("--yil", type=int, default=2024, help="akademik yılın BAŞLANGIÇ yılı")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--oranlar", type=float, nargs="+", default=ORAN_ADAYLARI)
    # GÖZLEM PENCERESİ BAYRAKLARI (2027-01-01). Betik ham veri aralığının TAMAMINI
    # kullanıyordu (2025-02-03 → 2025-06-28, 146 gün); oysa `DailyTriggerEvaluator`'ın
    # T3 docblock'undaki ölçüm 2025-03-03 → 2025-05-25 (84 gün) penceresini beyan ediyor.
    # Fark, betiğin kendi DOĞRULAMA KONTROLÜNÜ düşürüyordu. Pencere artık verilebiliyor;
    # beyan edilen ölçümü yeniden üretmek için ŞART.
    ap.add_argument("--pencere-basi", default=None,
                    help="gözlem penceresi başlangıcı (YYYY-AA-GG); verilmezse verinin ilk günü")
    ap.add_argument("--pencere-sonu", default=None,
                    help="gözlem penceresi bitişi (YYYY-AA-GG); verilmezse verinin son günü")
    ap.add_argument("--csv", dest="csv_yolu", default=None,
                    help="varsayılan: python/var/t3_dusus_orani.csv")
    a = ap.parse_args()

    oranlar = sorted(a.oranlar)

    _ortak.sentetik_donem_uyarisi(a.yil, a.donem)

    engine = pipeline.get_engine()
    print(f"Veri yükleniyor: {a.yil}/{a.donem} ...")
    mat, sin, _dem = pipeline.veriyi_yukle(engine, a.yil, a.donem)
    print(f"  materyal_erisim_log: {len(mat)} satır, {mat['ogrenci_no'].nunique()} öğrenci")
    print(f"  sinav_sonucu       : {len(sin)} satır, {sin['ogrenci_no'].nunique()} öğrenci")
    if mat.empty and sin.empty:
        print("Bu dönem için veri yok — çıkılıyor.", file=sys.stderr)
        return 1

    sayac, ogrenciler, gunler = _ortak.gunluk_matris(mat, sin)

    # Pencereyi kırp (isteğe bağlı). Kırpma MATRİS ÜZERİNDE yapılır ki hafta pencereleri
    # kırpılmış aralığın İÇİNDEN hesaplansın — aksi halde başlangıçtaki 21 günlük geçmiş
    # şartı kırpmadan önceki günlerden beslenir ve pencere fiilen genişler.
    if a.pencere_basi or a.pencere_sonu:
        bas = pd.Timestamp(a.pencere_basi) if a.pencere_basi else gunler[0]
        son = pd.Timestamp(a.pencere_sonu) if a.pencere_sonu else gunler[-1]
        maske = (gunler >= bas) & (gunler <= son)
        if not maske.any():
            raise SystemExit(f"Pencere ({bas.date()} → {son.date()}) veriyle kesişmiyor.")
        sayac = sayac[:, maske]
        gunler = gunler[maske]
        print(f"  PENCERE KIRPILDI   : {bas.date()} → {son.date()}")

    print(f"  gözlem penceresi   : {gunler[0].date()} → {gunler[-1].date()} "
          f"({len(gunler)} gün), {len(ogrenciler)} öğrenci\n")

    bu_hafta, gecen_hafta, onceki_hafta, ileri, analizde = pencereleri_hesapla(sayac)
    izgara, taban, n_guard = izgarayi_tara(
        bu_hafta, gecen_hafta, onceki_hafta, ileri, analizde, oranlar)

    print("=" * 78)
    print(f"TABLO 1 — Yapı × oran ızgarası (ileri pencere {ILERI_PENCERE_GUN} gün)")
    print("=" * 78)
    t1 = izgara.copy()
    t1["oran"] = t1["oran"].map(lambda o: _vir(o, 2) + (" *" if abs(o - URETIM_ORANI) < 1e-9 else ""))
    t1["tetiklenen_gun_orani"] = (100 * izgara["tetiklenen_gun_orani"]).map(lambda v: "%" + _vir(v))
    t1["en_az_bir_kez_ogrenci_orani"] = (100 * izgara["en_az_bir_kez_ogrenci_orani"]).map(lambda v: "%" + _vir(v))
    t1["ileri_isabet"] = (100 * izgara["ileri_isabet"]).map(lambda v: "%" + _vir(v))
    t1["kaldirac"] = izgara["kaldirac"].map(lambda v: _vir(v, 2) + "×")
    t1["duyarlilik"] = (100 * izgara["duyarlilik"]).map(lambda v: "%" + _vir(v))
    _tablo_bas(t1, {
        "yapi": "yapı", "oran": "oran",
        "tetiklenen_ogrenci_gunu": "tetiklenen öğr-günü",
        "tetiklenen_gun_orani": "tetiklenen gün",
        "en_az_bir_kez_ogrenci_orani": "en az bir kez öğrenci",
        "ileri_isabet": "ileri isabet", "kaldirac": "kaldıraç", "duyarlilik": "duyarlılık",
    })
    print(f"\n* = yürürlükteki değer (DailyTriggerEvaluator::T3_DUSUS_ORANI = {_vir(URETIM_ORANI, 2)})")
    print(f"Guard'dan geçen öğrenci-günü (payda): {n_guard}")
    print(f"Taban oran — guard'dan geçen bir öğrenci-gününün sonraki "
          f"{ILERI_PENCERE_GUN} günde sessiz kalma olasılığı: %{_vir(100 * taban)}")
    print("Kaldıraç = ileri isabet / taban oran. Duyarlılık = yakalanan sessizleşme /\n"
          "tüm sessizleşme (guard'dan geçen küme içinde). Hacim ile duyarlılık BİRLİKTE\n"
          "okunmalıdır: düşük oran kaldıracı şişirip tetikleyiciyi fiilen öldürebilir.")

    # Plato yalnızca birden çok oran verildiğinde tanımlıdır (karşılaştırılacak komşu
    # gerekir). VARSAYILAN KOŞUM tek oranlıdır (2026-12-29: oran tanımsal, taranmıyor),
    # yani normalde bu tablo hiç basılmaz — guard olmasaydı boş bir DataFrame basardı.
    plato = platoyu_olc(bu_hafta, gecen_hafta, onceki_hafta, analizde, oranlar)
    if plato.empty:
        print("\nTABLO 2 (plato) ATLANDI — tek oran verildi. Oran TANIMSALDIR "
              "(2026-12-29 kararı):\n\"yarılanma\" = 0,50, tezde kalibre edilmiş bir eşik "
              "olarak sunulmaz. Duyarlılık\nmerakı için: --oranlar 0.3 0.4 0.5 0.6 0.7")
    else:
        print("\n" + "=" * 78)
        print("TABLO 2 — Plato: komşu oranlar arasında kararı değişen öğrenci-günü")
        print("=" * 78)
        t2 = plato.copy()
        t2["birlesime_gore_pay"] = (100 * plato["birlesime_gore_pay"]).map(lambda v: "%" + _vir(v))
        _tablo_bas(t2, {
            "yapi": "yapı", "aralik": "aralık",
            "karari_degisen_ogrenci_gunu": "kararı değişen öğr-günü",
            "birlesime_gore_pay": "birleşime göre pay",
        })
        print("\nSıfıra yakın bir satır PLATO demektir: o aralıkta oran değişse de AYNI\n"
              "öğrenci-günleri tetiklenir, yani sonuç o orana duyarlı değildir. Koşul\n"
              "`buHafta < gecenHafta × r` ve sayılar küçük tamsayı olduğu için beklenen budur\n"
              "(gecenHafta=3 iken r=0,4/0,5/0,6 üçü de `buHafta <= 1` demektir).\n"
              "NOT: bu tablo TEZE GİRMEZ (oran tanımsal); yalnızca duyarlılık merakı için.")

    print("\n" + "=" * 78)
    print("TABLO 3 — Analiz kümesinin muhasebesi")
    print("=" * 78)
    toplam_hucre = sayac.size
    guard = analizde & (gecen_hafta > 0) & (onceki_hafta > 0)
    muhasebe = pd.DataFrame([
        ["öğrenci × gün hücresi (ham)", toplam_hucre],
        [f"geçmişi tam ({GECMIS_PENCERE_GUN} gün) + ileri penceresi tam (sağ-sansür)", int(analizde.sum())],
        ["guard'dan geçen (gecenHafta > 0 VE oncekiHafta > 0)", int(guard.sum())],
        [f"guard'dan geçip sonraki {ILERI_PENCERE_GUN} günde sessizleşen", int((guard & (ileri == 0)).sum())],
    ], columns=["küme", "öğrenci-günü"])
    print(muhasebe.to_string(index=False))
    print("\nGuard üretimden kopyalandı (DailyTriggerEvaluator.php:266-270): tamamen durmuş\n"
          "öğrenci T3'ün değil T2'nin işidir ve T2 daha yüksek önceliklidir. Duyarlılık bu\n"
          "yüzden guard'dan geçen küme İÇİNDE hesaplanır — aksi hâlde T3, yapısal olarak\n"
          "göremediği vakalardan sorumlu tutulurdu.")
    print("\nKAPSAM: bu betik T3 KURALINI ölçer, T3'ün GÖNDERİLME oranını değil. Üretimdeki\n"
          "T1 > T2 > T3 > T4 önceliği, haftalık tavan ve sessizlik kapıları burada yoktur.")

    # ÇIKTI `raporlar/` ALTINA (2027-01-01): `python/var/` gitignore'da.
    hedef = pathlib.Path(a.csv_yolu) if a.csv_yolu \
        else _ortak.rapor_dizini(__file__) / "t3_dusus_orani.csv"
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "yapi", "anahtar", "sutun", "deger"])
        for _, s in izgara.iterrows():
            for sutun in ("tetiklenen_ogrenci_gunu", "tetiklenen_gun_orani",
                          "en_az_bir_kez_ogrenci_orani", "ileri_isabet", "kaldirac", "duyarlilik"):
                y.writerow(["TABLO 1", s["yapi"], f"oran={s['oran']:.2f}", sutun, s[sutun]])
        for _, s in plato.iterrows():
            y.writerow(["TABLO 2", s["yapi"], s["aralik"], "karari_degisen_ogrenci_gunu",
                        s["karari_degisen_ogrenci_gunu"]])
            y.writerow(["TABLO 2", s["yapi"], s["aralik"], "birlesime_gore_pay",
                        s["birlesime_gore_pay"]])
        for _, s in muhasebe.iterrows():
            y.writerow(["TABLO 3", "", s["küme"], "ogrenci_gunu", s["öğrenci-günü"]])
        y.writerow(["META", "", "taban_oran", f"ileri_{ILERI_PENCERE_GUN}_gun_sessizlik", taban])
        y.writerow(["META", "", "donem", "yil_donem", f"{a.yil}/{a.donem}"])
    print(f"\nCSV yazıldı: {hedef}")

    print("\nDOĞRULAMA KONTROLÜ: 'iki_ardisik' + oran 0,50 satırı, "
          "DailyTriggerEvaluator.php:100-112\ndocblock'undaki ölçümü (%12,1 gün / %41,7 öğrenci / 1,71×) "
          "yeniden üretmelidir.\nÜretmiyorsa ya docblock'taki sayılar yanlıştır ya bu betik üretimden "
          "sapmıştır;\niki durumda da o sayılar tezde geçemez (reports/method.md §7.9).")
    return 0


if __name__ == "__main__":
    sys.exit(main())
