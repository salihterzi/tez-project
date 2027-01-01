# -*- coding: utf-8 -*-
"""
T4_KOHORT_ORANI — kohort eşiği oranının türetilmesi (2026-12-29)
================================================================
KAYBOLDU VE GERİ GELDİ (2027-01-01)
----------------------------------
Bu betik 2026-12-29'da yazıldı, koşuldu, **commit edilmediği için diskten kayboldu** ve iki gün
boyunca `method.md` §7.2/§7.9'da "üretici betik yok" borcu olarak taşındı. 2027-01-01'de
kullanıcı tarafından geri getirildi ve `python/betikler/` → `python/kalibrasyon/` altına alındı
(o dizin 2026-12-31'de emekliye ayrılmıştı).

**YENİDEN ÜRETİLEBİLİRLİK AYNI GÜN DOĞRULANDI.** `degisken_kararlari.md` madde 2'deki beş
satırın TAMAMI birebir üretildi — ama yalnızca şu tam çağrıyla:

    python kalibrasyon/t4_kohort_orani.py --yil 2024 --donem 2 \
        --oranlar 0.20 0.30 0.50 0.70 1.00 --ogrenci-sayisi 53431

`--ogrenci-sayisi` OLMADAN SAYILAR TUTMAZ: betik yalnızca veride görünen 49.440 öğrenciyi satır
alır, medyan 20 çıkar ve 0,50'de %37,0 / 1,56× / %57,9 verir. Bayrakla eksik satırlar sıfır
olarak eklenir, medyan 16 olur ve kayıttaki %38,9 / 1,63× / %63,2 çıkar. Üretim semantiği
sıfır erişimlileri DÂHİL ettiği için doğru olan ikincisidir.

KALDIRAÇ TAVANI — okurken dikkat. P(sessiz | tetiklendi) ≤ 1 olduğundan kaldıraç en fazla
1/P(sessiz) olabilir. Sonuç penceresi kısaldıkça taban yükselir ve tavan düşer: aynı veride
7 günlük pencereyle taban %81, tavan 1,24× olur ve ölçülen kaldıraç 1,17×'e iner. Bu, kuralın
kötüleşmesi DEĞİL, başka bir soruya cevap vermesidir ("gelecek hafta susacak mı" ↔ "bu dönem
bir daha dönmeyecek mi"). Bu betiğin penceresi İKİNCİSİDİR (kontrol noktasından dönem sonuna).

`App\\Service\\DailyTriggerEvaluator::T4_KOHORT_ORANI` (= 0,70 yazıldığı gün; bugün **0,50**)
sabitini geçmiş dönem
verisinden türetir. 2026-12-29 kullanıcı kararı: **türetilmeli** (önceki kategori:
**I — izi sürülemedi**).

MOTİVASYON (reports/method.md §7.2). `KARARLAR.md`'de yalnızca KULLANIM kayıtları var
("kendi medyanının %70'inin altına düşemez"), türetme YOK;
`Donem_Mesaj_Takvimi_ve_Sablonlari.docx`'ten devralınmış görünüyor. T3'ün 0,5'inin aksine
burada tanımsal bir çıkış kapısı da yok: "yarılanma" gibi %70'i aritmetik olarak zorunlu
kılan bir kavram yok — yuvarlak bir sayı olmak tanımsal olmak değildir.

İKİNCİ BORÇ DA BURADA KAPANIYOR (§7.9). Kontrol noktası kohort medyanları (4./8./12.
haftada 0/1/19) bugün yalnızca `DailyTriggerEvaluator.php:148` docblock'unda kayıtlı;
üretici betik (`t4_kohort_medyani.py`) HİÇ YOK. TABLO 1 o seriyi yeniden üretir.
`_sim_kohort_n_esik.py` bu işi yapamaz: o, `ogrenci_erisim_ozeti`'ndeki DÖNEM SONU anlık
görüntüsünü okur ve "kohort kaç kişi olmalı" sorusunu yanıtlar — kontrol noktası ANINDAKİ
medyan serisini değil.

ÖLÇÜT NASIL KURULUYOR (T3'ten yapısal olarak farklı)
----------------------------------------------------
T3'te doğal bir doğruluk etiketi vardı: tetiklenen öğrenci gerçekten sessizleşti mi. T4
bir OLAY değil bir KONUM tespit eder ("kohortun gerisinde"), bu yüzden ölçüt kurulmalıdır.

**TUZAK — tahmin edici, sonucun bir parçasıdır.** T4'ün girdisi dönem başından kontrol
noktasına kadarki KÜMÜLATİF erişimdir. Sonuç "dönem sonu aktif gün oranı" diye
tanımlanırsa, girdi sonucun İÇİNDE olur (12. haftadaki kümülatif erişim dönem toplamının
büyük kısmıdır) ve ölçülen şey öngörü değil ÖZDEŞLİK olur; kaldıraç yapay olarak şişer.
Bu yüzden sonuç, kontrol noktasından SONRAKİ ayrık pencerede tanımlanır:

    tahmin edici : [dönem başı, kontrol noktası)   <- T4'ün gördüğü
    sonuç        : [kontrol noktası, dönem sonu]   <- AYRIK, hiç örtüşmüyor

İki sonuç tanımı birlikte raporlanır (biri sert, biri tezin birincil sonucuyla aynı
ölçekte): kalan dönemde HİÇ erişim olmaması, ve kalan dönem AKTİF GÜN ORANININ alt
çeyrekte kalması.

**YAPISAL ÇAPA.** Eşik kohortun kendi medyanı olduğu için `r = 1,0`'da tanım gereği
kohortun ~yarısı tetiklenir. r'nin tek işi alt yarının içinden bir KUYRUK kesmektir;
hacim eğrisi r→1'de %50'ye yakınsamıyorsa hesapta hata vardır (TABLO 2'nin sağlaması).

**HEDEF OPTİMUM DEĞİL, İŞLETİM NOKTASIDIR** (T2'deki gibi, `method.md` §10 kural 1).
0,70 pekâlâ kalabilir — ama eğri gösterilerek.

POPÜLASYON SAPMASI — BU BETİĞİN BULGUSU
---------------------------------------
Üretim kohort medyanını DEĞERLENDİRİLEN TÜM öğrenciler üzerinden alır ve erişim özeti
olmayana 0 verir (`DailyTriggerEvaluator.php:196-200`, `?? 0`) — yani SIFIR ERİŞİMLİ
öğrenciler medyana DÂHİLDİR. Oysa kayıtlı 0/1/19 serisi `method.md` §2.2'ye göre
"dönemde EN AZ BİR erişimi olan 49.384 öğrenci" üzerinde ölçülmüş. Havuzdaki sıfır oranı
%7,5 (`_sim_kohort_n_esik.py`). İki popülasyon farklıdır ve sıfırlar medyanı AŞAĞI çeker.

TABLO 1 ikisini de hesaplar ki fark gizlenmek yerine ölçülsün. Tezde hangi popülasyonun
raporlandığı BEYAN EDİLMELİDİR; üretim davranışı esas alınacaksa "tüm öğrenciler"
sütunu doğru olandır (KOD ESASTIR).

Not: bu betik yalnızca VERİDE GÖRÜNEN öğrencileri satır olarak alır (bkz.
`_ortak.gunluk_matris` uyarısı), yani üretimdeki "hiç kaydı olmayan öğrenci" grubunu
TAM olarak temsil edemez. `--ogrenci-sayisi` ile o grubun büyüklüğü verilirse eksik
satırlar sıfır olarak eklenir ve üretim semantiği birebir üretilir.

DÜRÜST SINIR — referans veride yalnızca 12. hafta konuşur
---------------------------------------------------------
Ön koşul `medyan × r > 1`'dir ({@see DailyTriggerEvaluator::T4_MIN_ANLAMLI_ESIK}).
Ölçülmüş medyanlar 4. haftada 0, 8. haftada 1:

    medyan 0 -> her r'de eşik 0, ön koşul sağlanmaz
    medyan 1 -> en yüksek aday 0,90'da bile eşik 0,9 <= 1, sağlanmaz

Yani 2024/2 verisinde 4. ve 8. hafta HER ORAN İÇİN sessizdir; tarama yalnızca 12. haftada
bilgi üretir. Bu bir betik kusuru değil, §2.2'nin zaten bulduğu şeydir — ama türetmenin
KAPSAMINI belirler ve çıktı böyle raporlanmalıdır: "r, üç kontrol noktasının yalnızca
birinde kalibre edilebildi". Bu, T4'ün "ampirik olarak en zayıf tetikleyici" nitelemesini
güçlendiren bir bulgudur.

KULLANIM
--------
    docker compose exec python python betikler/t4_kohort_orani.py --yil 2024 --donem 2
    docker compose exec python python betikler/t4_kohort_orani.py --oranlar 0.6 0.7 0.8

Canlı sistemin parçası DEĞİLDİR; tek seferlik kalibrasyon aracıdır
(`t2_esik_kalibrasyonu.py` ile aynı statü). Bulgulara göre
`DailyTriggerEvaluator::T4_KOHORT_ORANI` ELLE güncellenir; betik hiçbir şey yazmaz.
"""

import argparse
import csv
import sys

import numpy as np
import pandas as pd

import _ortak
from _ortak import pipeline, vir, yuzde

# DailyTriggerEvaluator'daki sabitlerin aynısı — elle kopyalanan değer kaynağından
# sapmasın diye tek yerde ve nereden geldiği yazılı.
URETIM_ORANI = 0.50          # DailyTriggerEvaluator::T4_KOHORT_ORANI (2026-12-29: 0,70 -> 0,50)
MIN_ANLAMLI_ESIK = 1.0       # DailyTriggerEvaluator::T4_MIN_ANLAMLI_ESIK
KONTROL_NOKTALARI = [4, 8, 12]   # DailyTriggerEvaluator::T4_KONTROL_NOKTALARI_HAFTA

ORAN_ADAYLARI = [0.50, 0.60, 0.70, 0.80, 0.90]

# Alt çeyrek sonucunun eşiği: kalan dönem aktif gün oranının en düşük %25'i.
ALT_CEYREK = 0.25


def medyan_serisi(kum, gunler, baslangic, kontrol_gunleri):
    """TABLO 1: her kontrol noktası günü için kohort medyanı, İKİ popülasyonda.

    - "tüm öğrenciler": üretim semantiği (sıfır erişimliler DÂHİL, `?? 0`)
    - ">= 1 erişim": method.md §2.2'nin ölçtüğü popülasyon

    Üretim her kontrol haftasının HER GÜNÜ değerlendirme yaptığı için medyan gün gün
    değişir; tek bir gün seçmek yerine haftanın tamamı raporlanır (min/medyan/maks).
    """
    donem_toplami = kum[:, -1]
    en_az_bir = donem_toplami > 0

    satirlar = []
    for hafta, gun_indeksleri in kontrol_gunleri.items():
        tum_gunluk, alt_gunluk = [], []
        for i in gun_indeksleri:
            kumulatif = kum[:, i]
            tum_gunluk.append(float(np.median(kumulatif)))
            alt_gunluk.append(float(np.median(kumulatif[en_az_bir])) if en_az_bir.any() else float("nan"))
        # Ön koşul GÜN GÜN değerlendirilir (üretim her gün koşar), haftanın
        # medyan-medyanı üzerinden DEĞİL: haftanın 7 gününde medyan değiştiği için
        # ikisi farklı sonuç verebilir ve bu, TABLO 2 ile çelişki GÖRÜNTÜSÜ yaratır.
        onkosul_gun = sum(1 for mg in tum_gunluk if mg * URETIM_ORANI > MIN_ANLAMLI_ESIK)
        satirlar.append({
            "hafta": hafta,
            "gun_sayisi": len(gun_indeksleri),
            "onkosul_gun": onkosul_gun,
            "tum_min": min(tum_gunluk), "tum_medyan": float(np.median(tum_gunluk)), "tum_maks": max(tum_gunluk),
            "alt_min": min(alt_gunluk), "alt_medyan": float(np.median(alt_gunluk)), "alt_maks": max(alt_gunluk),
        })
    return pd.DataFrame(satirlar)


def oran_taramasi(kum, var_kum, kontrol_gunleri, oranlar, sadece_erisenler):
    """TABLO 2: her (kontrol noktası × oran) için hacim + öngörü gücü.

    Sonuç AYRIK ileri pencerede tanımlanır (modül docstring'i, "TUZAK"):
      - `hic_erisim_yok` : [kontrol noktası, dönem sonu] boyunca sıfır olay
      - `alt_ceyrek`     : aynı pencerede AKTİF GÜN ORANI alt %25'te

    Her ikisi de aynı öğrenci-günü kümesinde hesaplanır, böylece kaldıraç ve duyarlılık
    iki tanım arasında kıyaslanabilir.
    """
    n_gun_toplam = kum.shape[1] - 1
    satirlar = []

    for hafta, gun_indeksleri in kontrol_gunleri.items():
        for oran in oranlar:
            (n_degerlendirilen, n_tetik, n_tetik_sessiz, n_sessiz,
             n_tetik_altceyrek, n_altceyrek, onkosul_gun) = 0, 0, 0, 0, 0, 0, 0

            for i in gun_indeksleri:
                kumulatif = kum[:, i]
                medyan_havuzu = kumulatif[kum[:, -1] > 0] if sadece_erisenler else kumulatif
                medyan = float(np.median(medyan_havuzu)) if medyan_havuzu.size else 0.0
                esik = medyan * oran
                if not esik > MIN_ANLAMLI_ESIK:
                    continue          # ön koşul sağlanmadı: T4 o gün TAMAMEN devre dışı
                onkosul_gun += 1

                kalan_olay = kum[:, n_gun_toplam] - kum[:, i]
                kalan_aktif_gun = var_kum[:, n_gun_toplam] - var_kum[:, i]
                kalan_gun_sayisi = n_gun_toplam - i
                aktif_oran = kalan_aktif_gun / kalan_gun_sayisi if kalan_gun_sayisi else np.zeros_like(kalan_aktif_gun, dtype=float)

                sessiz = kalan_olay == 0
                kesme = np.quantile(aktif_oran, ALT_CEYREK)
                alt_ceyrek = aktif_oran <= kesme

                tetik = kumulatif < esik

                n_degerlendirilen += kumulatif.size
                n_tetik += int(tetik.sum())
                n_sessiz += int(sessiz.sum())
                n_altceyrek += int(alt_ceyrek.sum())
                n_tetik_sessiz += int((tetik & sessiz).sum())
                n_tetik_altceyrek += int((tetik & alt_ceyrek).sum())

            if onkosul_gun == 0:
                satirlar.append({
                    "hafta": hafta, "oran": oran, "onkosul_gun": 0,
                    "tetiklenen_pay": float("nan"),
                    "kaldirac_sessiz": float("nan"), "duyarlilik_sessiz": float("nan"),
                    "kaldirac_altceyrek": float("nan"), "duyarlilik_altceyrek": float("nan"),
                })
                continue

            taban_sessiz = n_sessiz / n_degerlendirilen
            taban_altceyrek = n_altceyrek / n_degerlendirilen
            satirlar.append({
                "hafta": hafta, "oran": oran, "onkosul_gun": onkosul_gun,
                "tetiklenen_pay": n_tetik / n_degerlendirilen,
                "kaldirac_sessiz": ((n_tetik_sessiz / n_tetik) / taban_sessiz) if n_tetik and taban_sessiz else float("nan"),
                "duyarlilik_sessiz": (n_tetik_sessiz / n_sessiz) if n_sessiz else float("nan"),
                "kaldirac_altceyrek": ((n_tetik_altceyrek / n_tetik) / taban_altceyrek) if n_tetik and taban_altceyrek else float("nan"),
                "duyarlilik_altceyrek": (n_tetik_altceyrek / n_altceyrek) if n_altceyrek else float("nan"),
            })
    return pd.DataFrame(satirlar)


def main():
    ap = argparse.ArgumentParser(
        description="T4_KOHORT_ORANI türetmesi — kontrol noktası × oran (geçmiş dönem verisiyle)")
    ap.add_argument("--yil", type=int, default=2024, help="akademik yılın BAŞLANGIÇ yılı")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--oranlar", type=float, nargs="+", default=ORAN_ADAYLARI)
    ap.add_argument("--donem-baslangici", default=None,
                    help="resmî ders başlangıcı (YYYY-AA-GG); verilmezse _ortak'tan okunur")
    ap.add_argument("--ogrenci-sayisi", type=int, default=None,
                    help="kayıtlı TOPLAM öğrenci sayısı; verilirse hiç erişimi olmayanlar "
                         "sıfır satır olarak eklenir (üretim `?? 0` semantiği)")
    ap.add_argument("--medyan-sadece-erisenler", action="store_true",
                    help="medyanı yalnızca >=1 erişimi olanlardan al (method.md §2.2 "
                         "popülasyonu). VARSAYILAN ÜRETİM SEMANTİĞİDİR: tüm öğrenciler.")
    ap.add_argument("--csv", dest="csv_yolu", default=None)
    a = ap.parse_args()

    oranlar = sorted(a.oranlar)
    _ortak.sentetik_donem_uyarisi(a.yil, a.donem)
    baslangic = _ortak.donem_baslangici(a.yil, a.donem, a.donem_baslangici)

    engine = pipeline.get_engine()
    print(f"Veri yükleniyor: {a.yil}/{a.donem} ...")
    mat, sin, _dem = pipeline.veriyi_yukle(engine, a.yil, a.donem)
    print(f"  materyal_erisim_log: {len(mat)} satır, {mat['ogrenci_no'].nunique()} öğrenci")
    print(f"  sinav_sonucu       : {len(sin)} satır, {sin['ogrenci_no'].nunique()} öğrenci")
    if mat.empty and sin.empty:
        print("Bu dönem için veri yok — çıkılıyor.", file=sys.stderr)
        return 1

    sayac, ogrenciler, gunler = _ortak.gunluk_matris(mat, sin)

    # Üretim `ogrenci` tablosundaki TÜM öğrencileri değerlendirir ve erişim özeti
    # olmayana 0 verir. Veride görünmeyen öğrenciler sıfır satır olarak eklenmezse
    # kohort medyanı YUKARI sapar (bkz. modül docstring'i, "POPÜLASYON SAPMASI").
    eklenen_sifir = 0
    if a.ogrenci_sayisi:
        eklenen_sifir = max(0, a.ogrenci_sayisi - len(ogrenciler))
        if eklenen_sifir:
            sayac = np.vstack([sayac, np.zeros((eklenen_sifir, sayac.shape[1]), dtype=sayac.dtype)])

    print(f"  gözlem penceresi   : {gunler[0].date()} → {gunler[-1].date()} ({len(gunler)} gün)")
    print(f"  resmî dönem başı   : {baslangic.date()}")
    print(f"  analiz satırı      : {sayac.shape[0]} öğrenci"
          + (f" ({eklenen_sifir} sıfır satır eklendi)" if eklenen_sifir else "")
          + "\n")

    kum = _ortak.prefix_toplam(sayac)
    var_kum = _ortak.prefix_toplam((sayac > 0).astype(np.int32))   # aktif GÜN sayısı için

    # Kontrol haftalarının gün indeksleri — hafta numarası PHP'nin formülüyle hesaplanır.
    kontrol_gunleri = {h: [] for h in KONTROL_NOKTALARI}
    for i, g in enumerate(gunler):
        h = _ortak.hafta_no(g, baslangic)
        if h in kontrol_gunleri:
            kontrol_gunleri[h].append(i)
    kontrol_gunleri = {h: ix for h, ix in kontrol_gunleri.items() if ix}
    if not kontrol_gunleri:
        print("Gözlem penceresi hiçbir kontrol noktası haftasını kapsamıyor — "
              "dönem başlangıcı doğru mu?", file=sys.stderr)
        return 1

    print("=" * 78)
    print("TABLO 1 — Kontrol noktası kohort medyanları (iki popülasyon)")
    print("=" * 78)
    t1 = medyan_serisi(kum, gunler, baslangic, kontrol_gunleri)
    gosterim = pd.DataFrame({
        "hafta": t1["hafta"],
        "gün": t1["gun_sayisi"],
        "medyan (tüm öğrenciler)": [f"{vir(r.tum_medyan)}  [{vir(r.tum_min)}–{vir(r.tum_maks)}]" for r in t1.itertuples()],
        "medyan (≥1 erişim)": [f"{vir(r.alt_medyan)}  [{vir(r.alt_min)}–{vir(r.alt_maks)}]" for r in t1.itertuples()],
        f"eşik @ {vir(URETIM_ORANI, 2)}": [vir(r.tum_medyan * URETIM_ORANI, 2) for r in t1.itertuples()],
        f"ön koşul @ {vir(URETIM_ORANI, 2)}": [f"{r.onkosul_gun}/{r.gun_sayisi} gün"
                                               for r in t1.itertuples()],
    })
    print(gosterim.to_string(index=False))
    print("\nKöşeli parantez: kontrol haftasının 7 günü boyunca görülen en düşük-en yüksek\n"
          "medyan (üretim o haftanın HER GÜNÜ değerlendirme yapar). 'Ön koşul' sütunu da\n"
          "bu yüzden GÜN SAYISIDIR: haftanın kaç gününde `medyan × oran > 1` sağlandı.\n"
          "0/7 ise T4 o hafta hiç çalışmaz.")
    print("İki sütun FARKLI popülasyondur: 'tüm öğrenciler' üretim semantiğidir (sıfır\n"
          "erişimliler dâhil, DailyTriggerEvaluator.php:196-200 `?? 0`); '≥1 erişim' ise\n"
          "method.md §2.2'nin ölçtüğü popülasyondur. Tezde HANGİSİ raporlanıyorsa\n"
          "beyan edilmeli — kod esas alınacaksa ilk sütun doğru olandır.")
    print(f"\nDOĞRULAMA: docblock'taki seri (4./8./12. hafta = 0/1/19) '≥1 erişim'\n"
          "sütununda yeniden üretilmelidir (reports/method.md §7.9).")

    print("\n" + "=" * 78)
    print(f"TABLO 2 — Oran taraması (sonuç penceresi: kontrol noktasından dönem sonuna)")
    print("=" * 78)
    t2 = oran_taramasi(kum, var_kum, kontrol_gunleri, oranlar, a.medyan_sadece_erisenler)
    g2 = pd.DataFrame({
        "hafta": t2["hafta"],
        "oran": [vir(o, 2) + (" *" if abs(o - URETIM_ORANI) < 1e-9 else "") for o in t2["oran"]],
        "ön koşul gün": t2["onkosul_gun"],
        "tetiklenen pay": [yuzde(v) for v in t2["tetiklenen_pay"]],
        "kaldıraç (sessiz)": [vir(v, 2) + "×" if not np.isnan(v) else "—" for v in t2["kaldirac_sessiz"]],
        "duyarlılık (sessiz)": [yuzde(v) for v in t2["duyarlilik_sessiz"]],
        "kaldıraç (alt çeyrek)": [vir(v, 2) + "×" if not np.isnan(v) else "—" for v in t2["kaldirac_altceyrek"]],
        "duyarlılık (alt çeyrek)": [yuzde(v) for v in t2["duyarlilik_altceyrek"]],
    })
    print(g2.to_string(index=False))
    print(f"\n* = yürürlükteki değer (T4_KOHORT_ORANI = {vir(URETIM_ORANI, 2)})")
    print("'ön koşul gün' = kontrol haftasının kaç gününde `medyan × oran > 1` sağlandı.\n"
          "0 ise T4 o hafta o oranda HİÇ çalışmaz ve diğer sütunlar tanımsızdır (—).")
    print("Sonuç tanımları AYRIK ileri pencerededir: 'sessiz' = kalan dönemde hiç erişim\n"
          "yok; 'alt çeyrek' = kalan dönem aktif gün oranı en düşük %25'te. Tahmin edici\n"
          "([dönem başı, kontrol noktası)) sonuçla HİÇ ÖRTÜŞMEZ — örtüşseydi kaldıraç\n"
          "öngörüyü değil özdeşliği ölçerdi.")
    print("SAĞLAMA: oran 1,0'a yaklaştıkça 'tetiklenen pay' %50'ye yakınsamalıdır (eşik\n"
          "kohortun kendi medyanıdır). Yakınsamıyorsa hesapta hata vardır.")

    # ÇIKTI `raporlar/` ALTINA (2027-01-01): `python/var/` gitignore'da ve bu betiğin
    # önceki çıktıları tam da orada izlenmedikleri için kayboldu.
    hedef = (_ortak.rapor_dizini(__file__) / "t4_kohort_orani.csv") if not a.csv_yolu \
        else __import__("pathlib").Path(a.csv_yolu)
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "hafta", "anahtar", "sutun", "deger"])
        for r in t1.itertuples():
            for sutun in ("tum_min", "tum_medyan", "tum_maks", "alt_min", "alt_medyan",
                          "alt_maks", "gun_sayisi", "onkosul_gun"):
                y.writerow(["TABLO 1", r.hafta, "medyan", sutun, getattr(r, sutun)])
        for r in t2.itertuples():
            for sutun in ("onkosul_gun", "tetiklenen_pay", "kaldirac_sessiz", "duyarlilik_sessiz",
                          "kaldirac_altceyrek", "duyarlilik_altceyrek"):
                y.writerow(["TABLO 2", r.hafta, f"oran={r.oran:.2f}", sutun, getattr(r, sutun)])
        y.writerow(["META", "", "donem", "yil_donem", f"{a.yil}/{a.donem}"])
        y.writerow(["META", "", "donem_baslangici", "tarih", str(baslangic.date())])
        y.writerow(["META", "", "medyan_havuzu", "sadece_erisenler", bool(a.medyan_sadece_erisenler)])
        y.writerow(["META", "", "eklenen_sifir_satir", "adet", eklenen_sifir])
    print(f"\nCSV yazıldı: {hedef}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
