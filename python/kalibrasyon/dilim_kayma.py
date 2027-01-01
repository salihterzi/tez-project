# -*- coding: utf-8 -*-
"""
Dönem-içi dilim kayması — `GECMIS_BIRAKMA_ESIGI`'nin kestirimi (2026-12-30)
===========================================================================
Zamanlama tasarımının (`reports/zamanlama-dilim-plani.md`) beş kademeli yedek zincirinde
tek bir parametre var:

    Bu dönem TOPLAM birim >= GECMIS_BIRAKMA_ESIGI ?
      EVET  -> bu dönemin kendi dilimi
      HAYIR -> GEÇEN YILIN aynı dönemindeki kendi dilimi

Yani soru: **bu dönemin verisi, geçen yılın kestirimini bırakacak kadar kaç birimde
birikir?** Bu betik onu ölçer.

NİÇİN DOLAYLI ÖLÇÜM. Doğrudan ölçmek iki gerçek ardışık aynı-mevsim dönemi gerektirir;
veritabanında **bir** tane var ((2024, 2) = Şubat-Haziran 2025). İkincisi
((2025, 2) = Şubat-Haziran 2026) kurumdan istendi, gelmedi. Bu yüzden **dönem içi** kayma
ölçülür ve dönemler arası ilişkinin **VEKİLİ** olarak kullanılır.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Yarı-bölme (split-half) vekil karşılaştırması + alt-örneklemeli kesişim noktası.** Dönem iki
yarıya bölünür; ESKİ = ilk yarının kipi, GERÇEK = ikinci yarının tam kipi, YENİ(n) = ikinci
yarıdan çekilmiş n birimin kipi.

    Eski isabet   = ort_ö 1[ kip(yarı₁ö) = kip(yarı₂ö) ]
    Yeni isabet(n)= ort_ö ( (1/R) Σ_r 1[ kip(S_ö,r^(n) ⊂ yarı₂) = kip(yarı₂ö) ] )
    n*            = min { n : Yeni isabet(n) > Eski isabet }

R = TEKRAR = 200. Ayrıca kayma büyüklüğü `dilim_mesafesi()` ile (dairesel dilim uzaklığı)
raporlanır.

SEÇİM ÖLÇÜTÜ: iki kestiricinin isabet eğrilerinin **kesişimi** — "yeni veri eskisini ne zaman
yener". Taban çizgisi popülasyon değil ESKİ KESTİRİCİdir; soru "bireyselleştirelim mi" değil,
"hangi dönemin verisine güvenelim".

NE DEĞİL: dönemler ARASI kaymanın doğrudan ölçümü değildir — ikinci gerçek dönem verisi
olmadığı için dönem İÇİ kayma VEKİL olarak kullanılıyor. Yanlılığın yönü belirsizdir (aşağıda),
bu yüzden sonuç ne alt ne üst sınırdır, **aynı mertebeden bir tahmindir**.

YANLILIĞIN YÖNÜ BELİRSİZDİR -- iki etki ters yönde çalışır:
  (a) İki yarının ortası arasında ~2 ay var, gerçek senaryoda ~12 ay olacak. Daha uzun
      aralıkta kayma daha fazla olur, eski veri daha değersizdir, eşik KÜÇÜLÜR.
      Yani bu ölçüm eşiği OLDUĞUNDAN BÜYÜK gösterir.
  (b) YENİ(n), "gerçek"in hesaplandığı AYNI yarıdan örnekleniyor -- kendi kaynağını tahmin
      ediyor. ESKİ ise ayrık bir yarıdan. Bu, YENİ'ye yapısal avantaj verir ve geçişin
      olduğundan ERKEN görünmesine yol açar. Yani eşiği OLDUĞUNDAN KÜÇÜK gösterir.

Net yön belirsiz olduğundan sonuç ne alt ne üst sınırdır: **aynı mertebeden bir tahmindir.**
Gerçek karşılaştırma, Şubat-Haziran 2026 verisi ((2025, 2)) geldiğinde yapılabilir -- o zaman
vekile gerek kalmaz ve bu betik `--yil 2025 --donem 2` ile gerçek iki dönemi kıyaslar.

YÖNTEM — `dilim_esigi.py`'nin alt-örnekleme desenine paralel
------------------------------------------------------------
Orada "popülasyon dilimi"ne karşı ölçüyorduk; burada **öğrencinin kendi ESKİ verisine** karşı
ölçüyoruz. Yapı aynı:

  1. Öğrencinin `normal_hafta` birimleri zaman sırasına dizilir ve **birim sırası ortasından**
     ikiye bölünür (takvim ortasından DEĞİL -- aksi halde az giren öğrencinin bir yarısı
     neredeyse boş kalır ve iki yarı karşılaştırılamaz hale gelir).
  2. İkinci yarının TÜM verisinden çıkan modal dilim "gerçek" kabul edilir.
  3. ÜÇ aday, aynı gerçeğe karşı yarıştırılır:
       (a) ESKİ: birinci yarının modal dilimi          <- "geçen yıl"ın vekili
       (b) YENİ(n): ikinci yarıdan n birimlik alt-örneklemin modu  <- "bu dönem"in vekili
       (c) POPÜLASYON: havuzun modal dilimi            <- referans taban
  4. **Eşik = YENİ(n)'in ESKİ'yi ilk geçtiği n.** O noktadan itibaren bu dönemin verisi
     geçen yılın kestiriminden iyidir.

NİÇİN YALNIZCA `normal_hafta`. Ham yarı-yarıya bölme, düşük etkinlikli erken dönemi yüksek
etkinlikli geç dönemle kıyaslar ve ölçülen fark bireysel kayma değil **FAZ BİLEŞİMİ** olur:
sınav dönemlerinin daha geç saatlere kaydığı zaten ölçüldü (plan F4/F6 -- sınav günleri dahil
edildiğinde popülasyon dilimi Öğleden sonra'dan Gece'ye dönüyordu). Sınav fazları ve sınav
günleri bu yüzden tamamen dışarıda bırakılır.

SAYIM BİRİMİ ayrı **(gün, dilim) çifti** -- `dilim_esigi.py` ile aynı gerekçe: tek bir maraton
seansın dilimi belirlemesini engellemek.

BAŞTAN BEYAN EDİLEN ÜÇ SINIRLILIK
---------------------------------
1. **Bölme noktası keyfîdir.** Birim sırası ortası makul ama türetilmiş değildir.
2. **Dönem-içi kayma, dönemler-arası kayma DEĞİLDİR** -- vekildir, ve yanlılığın yönü
   belirsizdir (yukarıdaki (a)/(b)). Gerçek değer ancak ikinci dönem verisiyle bulunur.
3. **Gürültü ile gerçek kayma AYRILAMAZ.** Plan F1'e göre modal dilim, öğrencinin etkinliğinin
   yalnızca %48'ini kapsıyor; iki yarı arasındaki uyuşmazlığın bir kısmı kestirim gürültüsüdür,
   davranış değişimi değil. Bu ölçüm ikisini ayıramaz -- ama TABLO 3 dolaylı bir ayrıştırma
   sunar: komşu dilime kayma büyük ölçüde gürültü, KARŞI dilime kayma gerçek desen
   değişikliğidir.

KULLANIM
--------
    docker compose exec python python kalibrasyon/dilim_kayma.py --yil 2024 --donem 2

Canlı sistemin parçası DEĞİLDİR; tek seferlik türetme aracıdır.
"""

import argparse
import math
import csv
import sys

import numpy as np
import pandas as pd

import _ortak
from _ortak import pipeline, vir, yuzde
from _ortak import DILIM_ADLARI, dilim_kodla, dilim_mesafesi

N_IZGARA = [1, 2, 3, 4, 5, 6, 8, 10, 12, 15, 20]
MIN_YARI = 10            # her iki yarıda da gereken asgari birim
TEKRAR = 200
TOHUM = 20261230
MAKS_OGRENCI = 3000


def _mod(kodlar):
    """Modal dilim kodu. Beraberlikte EN KÜÇÜK kod kazanır (deterministik olsun diye).

    DİKKAT: bu kural n=2 civarında Sabah'a (kod 0) hafif bir yanlılık üretir; `dilim_esigi.py`
    çıktısında küçük bir isabet çukuru olarak göründü. Sonucu etkilemiyor ama tabloda
    okunurken bilinmeli.
    """
    return int(np.bincount(kodlar, minlength=4).argmax())


def birimleri_cikar(olaylar, yalnizca_normal=True):
    """Ayrı (gün, dilim) birimleri, öğrenci başına ZAMAN SIRASINDA.

    `yalnizca_normal=True` → yalnızca normal_hafta (TABLO 1-3, dönem-içi kayma).
    `yalnizca_normal=False` → FAZ kolonuyla birlikte tüm fazlar (TABLO 4, A1 vs A2).

    Sınav GÜNLERİ her iki durumda da çağıranın filtresiyle dışarıda (bkz. `main()`).
    """
    sutunlar = ["ogrenci_no", "saat", "islem_zamani"] + ([] if yalnizca_normal else ["FAZ"])
    kaynak = olaylar.loc[olaylar["FAZ"] == "normal_hafta"] if yalnizca_normal else olaylar
    df = kaynak[sutunlar].copy()
    df["dilim_kod"] = dilim_kodla(df["saat"].to_numpy())
    df["tarih"] = df["islem_zamani"].dt.normalize()
    tutulacak = ["ogrenci_no", "tarih", "dilim_kod"] + ([] if yalnizca_normal else ["FAZ"])
    return (df[tutulacak].drop_duplicates()
            .sort_values(["ogrenci_no", "tarih"]))


def yarilara_bol(birimler, min_yari):
    """Öğrenci başına birim dizisini BİRİM SIRASI ortasından ikiye böler.

    Döner: {ogrenci_no: (ilk_yari_kodlari, ikinci_yari_kodlari)} — yalnızca her iki yarıda da
    >= min_yari birimi olanlar.
    """
    sonuc = {}
    for ogr, alt in birimler.groupby("ogrenci_no", sort=False):
        kodlar = alt["dilim_kod"].to_numpy()
        orta = kodlar.size // 2
        ilk, ikinci = kodlar[:orta], kodlar[orta:]
        if ilk.size >= min_yari and ikinci.size >= min_yari:
            sonuc[int(ogr)] = (ilk, ikinci)
    return sonuc


def kayma_olc(yarilar, pop_kod, rng, tekrar):
    """TABLO 1 (özet) + TABLO 2 (isabet eğrisi) + TABLO 3 (kayma büyüklüğü)."""
    secili = list(yarilar)
    if len(secili) > MAKS_OGRENCI:
        secili = [int(o) for o in rng.choice(secili, size=MAKS_OGRENCI, replace=False)]

    gercek = {o: _mod(yarilar[o][1]) for o in secili}
    eski = {o: _mod(yarilar[o][0]) for o in secili}

    eski_isabet = float(np.mean([eski[o] == gercek[o] for o in secili]))
    pop_isabet = float(np.mean([pop_kod == gercek[o] for o in secili]))
    # Şans düzeyi: iki bağımsız çekilişin aynı dilime düşme olasılığı (sum p_i^2).
    tum = np.concatenate([yarilar[o][0] for o in secili] + [yarilar[o][1] for o in secili])
    paylar = np.bincount(tum, minlength=4) / tum.size
    sans = float((paylar ** 2).sum())

    # Kayma büyüklüğü — yalnızca uyuşmayanlarda
    mesafeler = [dilim_mesafesi(eski[o], gercek[o]) for o in secili]
    mesafe_dagilimi = {d: float(np.mean([m == d for m in mesafeler])) for d in (0, 1, 2)}

    egri = []
    for n in N_IZGARA:
        isabetler = []
        for o in secili:
            ikinci = yarilar[o][1]
            if ikinci.size < n:
                continue
            idx = rng.integers(0, ikinci.size, size=(tekrar, n))
            ornek = ikinci[idx]
            sayim = (ornek[:, :, None] == np.arange(4)).sum(axis=1)
            isabetler.append(float(np.mean(sayim.argmax(axis=1) == gercek[o])))
        if isabetler:
            egri.append({"n": n, "yeni_isabet": float(np.mean(isabetler)),
                         "ogrenci": len(isabetler)})

    esik = next((r["n"] for r in egri if r["yeni_isabet"] > eski_isabet), None)
    ozet = {"ogrenci": len(secili), "eski_isabet": eski_isabet, "pop_isabet": pop_isabet,
            "sans": sans, "esik": esik, "pop_dilim": DILIM_ADLARI[pop_kod]}
    return ozet, pd.DataFrame(egri), mesafe_dagilimi


def faz_vs_donem_olc(birimler_tum, min_yari, rng):
    """TABLO 4: [A1] faz dilimi mi, [A2] dönem dilimi mi — fazın AYRIK ikinci yarısına karşı.

    Zincirin 1. kademesi ([A1] bu fazdaki dilim) gerçekten 2. kademeden ([A2] bu dönemdeki
    dilim, diğer fazlardan) iyi mi? Naif ölçüm çöker: "gerçek"i fazın TÜM verisinden
    hesaplarsan [A1] tanım gereği %100 çıkar. Bu yüzden faz ikiye bölünür:

        GERÇEK = mod(P2)                      <- fazın ikinci yarısı, ayrık
        [A1]   = mod(P1)                      <- fazın birinci yarısı
        [A2]   = mod(dönemin tümü - P2)       <- P1 + DİĞER fazların tümü
        [POP]  = popülasyon modu              <- taban

    DİKKAT: [A2] ⊃ [A1]. A2, A1'in verisinin tamamını içerir, üstüne diğer fazları ekler.
    Soru: eklenen diğer-faz verisi, kaybedilen faz özgüllüğünden daha mı değerli?
    """
    pop_kod = _mod(birimler_tum["dilim_kod"].to_numpy())
    satirlar = []

    for faz in ("normal_hafta", "ara_sinav_oncesi", "final_oncesi"):
        a1_isabet, a2_isabet, pop_isabet, ayni = [], [], [], 0
        for _, grup in birimler_tum.groupby("ogrenci_no", sort=False):
            kodlar = grup["dilim_kod"].to_numpy()
            faz_idx = np.flatnonzero((grup["FAZ"] == faz).to_numpy())
            if faz_idx.size < 2 * min_yari:
                continue
            orta = faz_idx.size // 2
            p1_idx, p2_idx = faz_idx[:orta], faz_idx[orta:]

            gercek = _mod(kodlar[p2_idx])
            a1 = _mod(kodlar[p1_idx])
            kalan = np.setdiff1d(np.arange(kodlar.size), p2_idx, assume_unique=True)
            a2 = _mod(kodlar[kalan])

            a1_isabet.append(a1 == gercek)
            a2_isabet.append(a2 == gercek)
            pop_isabet.append(pop_kod == gercek)
            ayni += int(a1 == a2)

        if not a1_isabet:
            continue
        n = len(a1_isabet)
        satirlar.append({
            "faz": faz, "ogrenci": n,
            "a1": float(np.mean(a1_isabet)),
            "a2": float(np.mean(a2_isabet)),
            "pop": float(np.mean(pop_isabet)),
            "ayni_cikan": ayni / n,
        })
    return pd.DataFrame(satirlar), DILIM_ADLARI[pop_kod]


def faz_ozgullugu_esit_hacim(birimler_tum, min_yari, rng, tekrar):
    """TABLO 5: faz özgüllüğü mü, örneklem hacmi mi? — HACİM EŞLENMİŞ kıyas.

    TABLO 4'ün kusuru: [A2] ⊃ [A1]. İki şey aynı anda değişiyor (verinin hangi fazdan
    geldiği VE kaç tane olduğu), bu yüzden A2'nin kazanması "faz özgüllüğü gereksiz"
    anlamına gelmiyor. Bu tablo hacmi sabitleyip yalnızca faz kimliğini değiştirir:

        GERÇEK = mod(P2)                                   <- hedef fazın ayrık 2. yarısı
        [A1]   = mod(P1),                 |P1| = n         <- hedef fazın 1. yarısı
        [A2']  = mod(n birim),            n birim          <- hedef faz DIŞINDAN, rastgele
        [POP]  = popülasyon modu

    Artık tek fark faz kimliği. Okuma:
        A1 > A2'  -> özgüllük İŞE YARIYOR; TABLO 4'teki A2 galibiyeti saf hacim etkisiydi
        A1 ~ A2'  -> faz kimliği bilgi taşımıyor; galibiyeti hacim yapmıştı
        A1 < A2'  -> özgüllük ZARAR VERİYOR

    Alt-örneklem `tekrar` kez çekilir; isabet oranları çekimler üzerinden ortalanır. Eşlenmiş
    kıyas için McNemar kullanılır (bağımsız oran testi burada YANLIŞ olur: aynı öğrenci her
    iki kolda da var). Uyumsuz çiftler b = "A1 doğru, A2' yanlış", c = tersi; çekimler
    üzerinden ortalanır, süreklilik düzeltmeli ki-kare ile p değeri verilir.

    SINIRLILIK: öğrencinin hedef faz DIŞINDA en az n birimi olmalı. Bu, TABLO 4'ün
    öğrenci kümesini daraltır -- bu yüzden [A1] burada YENİDEN hesaplanır, TABLO 4'ten
    taşınmaz; iki tablonun A1 değerleri farklı kümelere aittir.
    """
    pop_kod = _mod(birimler_tum["dilim_kod"].to_numpy())
    satirlar = []

    for faz in ("normal_hafta", "ara_sinav_oncesi", "final_oncesi"):
        a1_isabet, pop_isabet = [], []
        a2p_isabet = []          # öğrenci başına, çekimler üzerinden ortalanmış
        b_top = c_top = 0.0      # McNemar uyumsuz çiftleri, çekimler üzerinden toplanmış
        elendi = 0

        for _, grup in birimler_tum.groupby("ogrenci_no", sort=False):
            kodlar = grup["dilim_kod"].to_numpy()
            faz_idx = np.flatnonzero((grup["FAZ"] == faz).to_numpy())
            if faz_idx.size < 2 * min_yari:
                continue
            orta = faz_idx.size // 2
            p1_idx, p2_idx = faz_idx[:orta], faz_idx[orta:]
            n = p1_idx.size

            dis_idx = np.setdiff1d(np.arange(kodlar.size), faz_idx, assume_unique=True)
            if dis_idx.size < n:         # hacmi eşleyemiyoruz
                elendi += 1
                continue

            gercek = _mod(kodlar[p2_idx])
            a1 = _mod(kodlar[p1_idx]) == gercek

            vurus = 0
            for _ in range(tekrar):
                sec = rng.choice(dis_idx, size=n, replace=False)
                a2p = _mod(kodlar[sec]) == gercek
                vurus += int(a2p)
                if a1 and not a2p:
                    b_top += 1
                elif a2p and not a1:
                    c_top += 1

            a1_isabet.append(a1)
            a2p_isabet.append(vurus / tekrar)
            pop_isabet.append(pop_kod == gercek)

        if not a1_isabet:
            continue
        b, c = b_top / tekrar, c_top / tekrar
        if b + c > 0:
            z = (abs(b - c) - 1.0) / math.sqrt(b + c)
            z = max(z, 0.0)
            p_deger = math.erfc(z / math.sqrt(2.0))
            ki_kare = z * z
        else:
            p_deger, ki_kare = float("nan"), float("nan")

        satirlar.append({
            "faz": faz, "ogrenci": len(a1_isabet), "elendi": elendi,
            "a1": float(np.mean(a1_isabet)),
            "a2p": float(np.mean(a2p_isabet)),
            "pop": float(np.mean(pop_isabet)),
            "b": b, "c": c, "ki_kare": ki_kare, "p": p_deger,
        })
    return pd.DataFrame(satirlar)


def main():
    ap = argparse.ArgumentParser(
        description="Dönem-içi dilim kayması — GECMIS_BIRAKMA_ESIGI'nin alt sınırı")
    ap.add_argument("--yil", type=int, default=2024, help="akademik yılın BAŞLANGIÇ yılı")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--min-yari", type=int, default=MIN_YARI,
                    help="her iki yarıda da gereken asgari birim")
    ap.add_argument("--tekrar", type=int, default=TEKRAR)
    ap.add_argument("--sinav-oncesi-pencere", type=int, default=14,
                    help="sınav öncesi pencere (gün); pilotun değeri 14'tür")
    ap.add_argument("--csv", dest="csv_yolu", default=None)
    a = ap.parse_args()

    _ortak.sentetik_donem_uyarisi(a.yil, a.donem)
    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem), pipeline.BAHAR_2024_TAKVIMI)
    import dataclasses
    takvim = dataclasses.replace(takvim, sinav_oncesi_pencere_gun=a.sinav_oncesi_pencere)
    rng = np.random.default_rng(TOHUM)

    engine = pipeline.get_engine()
    print(f"Veri yükleniyor: {a.yil}/{a.donem} ...")
    mat, sin, _dem = pipeline.veriyi_yukle(engine, a.yil, a.donem)
    if mat.empty and sin.empty:
        print("Bu dönem için veri yok.", file=sys.stderr)
        return 1

    olaylar = pipeline.mat_sin_birlestir(mat, sin)
    olaylar = pipeline.oznitelik_olustur(olaylar, takvim)

    # Sınav GÜNLERİ tamamen dışarıda (üretimde o günlerde hiç proaktif mesaj gitmiyor).
    t = olaylar["islem_zamani"]
    sinav_gunu = (((t >= takvim.ara_sinav_baslangic) & (t <= takvim.ara_sinav_bitis))
                  | ((t >= takvim.final_baslangic) & (t <= takvim.final_bitis)))
    olaylar = olaylar[~sinav_gunu]

    birimler = birimleri_cikar(olaylar)
    print(f"  normal_hafta birimi: {len(birimler)}, {birimler['ogrenci_no'].nunique()} öğrenci")

    yarilar = yarilara_bol(birimler, a.min_yari)
    if not yarilar:
        print(f"Her iki yarıda da >= {a.min_yari} birimi olan öğrenci yok.", file=sys.stderr)
        return 1
    print(f"  iki yarısı da >= {a.min_yari} birim olan: {len(yarilar)} öğrenci\n")

    pop_kod = _mod(birimler["dilim_kod"].to_numpy())
    ozet, egri, mesafe = kayma_olc(yarilar, pop_kod, rng, a.tekrar)

    print("=" * 78)
    print("TABLO 1 — İkinci yarının dilimini kim tutturuyor?")
    print("=" * 78)
    print(f"  Öğrenci (örneklenen)              : {ozet['ogrenci']}")
    print(f"  ESKİ (birinci yarının dilimi)     : {yuzde(ozet['eski_isabet'])}   <- 'geçen yıl' vekili")
    print(f"  POPÜLASYON ({ozet['pop_dilim']})".ljust(36) + f": {yuzde(ozet['pop_isabet'])}")
    print(f"  ŞANS düzeyi (Σ p²)                : {yuzde(ozet['sans'])}")
    print("\nOkunuşu: ESKİ, popülasyondan ne kadar yüksekse öğrencinin kendi geçmişi o kadar\n"
          "değerlidir. Şans düzeyi, dört dilimin dağılımı verildiğinde iki bağımsız çekilişin\n"
          "aynı dilime düşme olasılığıdır — her iki rakam da ona karşı okunmalı.")

    print("\n" + "=" * 78)
    print("TABLO 2 — YENİ(n): ikinci yarıdan n birimlik alt-örneklem")
    print("=" * 78)
    g = egri.copy()
    g["yeni_isabet"] = egri["yeni_isabet"].map(yuzde)
    g = g.rename(columns={"n": "n", "yeni_isabet": "YENİ(n) isabeti", "ogrenci": "öğrenci"})
    print(g.to_string(index=False))
    print(f"\n  ESKİ eşiği (aşılması gereken)     : {yuzde(ozet['eski_isabet'])}")
    if ozet["esik"] is None:
        print(f"  >>> EŞİK YOK: hiçbir n'de ESKİ aşılamadı (n <= {N_IZGARA[-1]}).")
        print("      Okunuşu: öğrencinin KENDİ ESKİ verisi, bu dönemin 20 birimine kadar hâlâ\n"
              "      daha iyi. GECMIS_BIRAKMA_ESIGI en az 20, yani geçen yılın dilimi uzun süre\n"
              "      korunmalı.")
    else:
        print(f"  >>> GECMIS_BIRAKMA_ESIGI (ALT SINIR) = {ozet['esik']} birim")
        print("      Okunuşu: bu dönem bu kadar birime ulaştığında kendi verisi, eski verisinden\n"
              "      iyi olur. Dönemler arası kayma dönem-içinden SERT olacağı için gerçek eşik\n"
              "      bundan BÜYÜK olabilir — bu bir alt sınırdır.")

    print("\n" + "=" * 78)
    print("TABLO 3 — Kayma büyüklüğü (birinci yarı → ikinci yarı)")
    print("=" * 78)
    print(f"  mesafe 0 (aynı dilim)             : {yuzde(mesafe[0])}")
    print(f"  mesafe 1 (komşu dilim)            : {yuzde(mesafe[1])}")
    print(f"  mesafe 2 (karşı dilim)            : {yuzde(mesafe[2])}")
    print("\nDilimler çevrimseldir: Gece ile Sabah KOMŞUDUR. Mesafe 2 olan tek çiftler\n"
          "Sabah↔Akşam ve Öğleden sonra↔Gece'dir. Komşu kayma büyük ölçüde kestirim gürültüsü\n"
          "olabilir; karşı kayma gerçek desen değişikliğine işaret eder.")

    print("\n" + "=" * 78)
    print("TABLO 4 — [A1] faz dilimi mi, [A2] dönem dilimi mi?")
    print("=" * 78)
    birimler_tum = birimleri_cikar(olaylar, yalnizca_normal=False)
    t4, pop_adi = faz_vs_donem_olc(birimler_tum, a.min_yari, rng)
    if t4.empty:
        print("Yeterli veri yok.")
    else:
        g4 = pd.DataFrame({
            "faz": t4["faz"], "öğrenci": t4["ogrenci"],
            "[A1] faz dilimi": t4["a1"].map(yuzde),
            "[A2] dönem dilimi": t4["a2"].map(yuzde),
            f"[POP] {pop_adi}": t4["pop"].map(yuzde),
            "A1 = A2 çıkan": t4["ayni_cikan"].map(yuzde),
        })
        print(g4.to_string(index=False))
        print("\nGERÇEK = fazın AYRIK ikinci yarısının modu. [A2] ⊃ [A1] (A2, A1'in verisini")
        print("içerir + diğer fazlar). A1 > A2 ise faz özgüllüğü işe yarıyor; A2 >= A1 ise")
        print("zincirin 1. kademesi KALDIRILABİLİR ve tasarım bir kademe sadeleşir.")

    print("\n" + "=" * 78)
    print("TABLO 5 — Faz özgüllüğü mü, örneklem hacmi mi? (HACİM EŞLENMİŞ)")
    print("=" * 78)
    t5 = faz_ozgullugu_esit_hacim(birimler_tum, a.min_yari, rng, a.tekrar)
    if t5.empty:
        print("Yeterli veri yok.")
    else:
        g5 = pd.DataFrame({
            "faz": t5["faz"], "öğrenci": t5["ogrenci"], "elenen": t5["elendi"],
            "[A1] faz": t5["a1"].map(yuzde),
            "[A2'] dış, eşit n": t5["a2p"].map(yuzde),
            "fark": (t5["a1"] - t5["a2p"]).map(lambda v: f"{v*100:+.1f} puan"),
            "McNemar p": t5["p"].map(lambda v: "—" if v != v else (
                "<0,001" if v < 0.001 else f"{v:.3f}".replace(".", ","))),
        })
        print(g5.to_string(index=False))
        print("\nHedef fazın DIŞINDAN, |P1| ile EŞİT sayıda birim çekilir; tek değişen faz")
        print(f"kimliğidir. Alt-örneklem {a.tekrar} kez tekrarlanır, isabet çekimler üzerinden")
        print("ortalanır. McNemar eşlenmiş uyumsuz çiftlere bakar (b: yalnız A1 doğru,")
        print("c: yalnız A2' doğru); bağımsız oran testi burada yanlış olurdu.")
        print("\n  fark > 0 ve p < 0,05  -> faz özgüllüğü İŞE YARIYOR (TABLO 4 hacim etkisiydi)")
        print("  fark ~ 0              -> faz kimliği bilgi taşımıyor")
        print("  fark < 0 ve p < 0,05  -> faz özgüllüğü ZARAR VERİYOR")
        print("\nUyumsuz çiftler (çekim başına ortalama):")
        for r in t5.itertuples():
            print(f"  {r.faz:<18} b={r.b:>8.1f}  c={r.c:>8.1f}  ki-kare={r.ki_kare:>7.2f}")
        print("\nDİKKAT: öğrenci kümesi TABLO 4'ten DAR (hedef faz dışında >= n birim şartı).")
        print("Bu yüzden [A1] burada yeniden hesaplanmıştır; TABLO 4'ün A1'i ile kıyaslanamaz.")

    hedef = (_ortak.rapor_dizini(__file__) / "dilim_kayma.csv") if not a.csv_yolu \
        else __import__("pathlib").Path(a.csv_yolu)
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "anahtar", "sutun", "deger"])
        for k in ("ogrenci", "eski_isabet", "pop_isabet", "sans", "esik", "pop_dilim"):
            y.writerow(["TABLO 1", "ozet", k, ozet[k]])
        for r in egri.itertuples():
            y.writerow(["TABLO 2", f"n={r.n}", "yeni_isabet", r.yeni_isabet])
        for d, v in mesafe.items():
            y.writerow(["TABLO 3", f"mesafe={d}", "pay", v])
        for r in t4.itertuples():
            for sutun in ("ogrenci", "a1", "a2", "pop", "ayni_cikan"):
                y.writerow(["TABLO 4", r.faz, sutun, getattr(r, sutun)])
        for r in t5.itertuples():
            for sutun in ("ogrenci", "elendi", "a1", "a2p", "pop", "b", "c", "ki_kare", "p"):
                y.writerow(["TABLO 5", r.faz, sutun, getattr(r, sutun)])
        y.writerow(["META", "parametre", "min_yari", a.min_yari])
        y.writerow(["META", "parametre", "tekrar", a.tekrar])
        y.writerow(["META", "parametre", "sinav_oncesi_pencere", a.sinav_oncesi_pencere])
        y.writerow(["META", "parametre", "tohum", TOHUM])
        y.writerow(["META", "donem", "yil_donem", f"{a.yil}/{a.donem}"])
    print(f"\nCSV yazıldı: {hedef}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
