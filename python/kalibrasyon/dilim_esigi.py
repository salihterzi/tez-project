# -*- coding: utf-8 -*-
"""
Zaman dilimi eşiği — bireysel modal dilim kaç gözlemden sonra güvenilir? (2026-12-29)
=====================================================================================
Önerilen zamanlama tasarımının (bkz. oturum kaydı) ön koşulunu sınar: mesaj saati artık
sürekli bir dairesel kestirim değil, DÖRT DİLİMDEN birinin başı olacak —

    Sabah 09:00-12:00 · Öğleden sonra 12:00-17:00 · Akşam 17:00-22:00 · Gece 22:00-09:00
    gönderim saati = dilimin BAŞI → 09:00 · 12:00 · 17:00 · 22:00

NİÇİN BU BETİK. Bugünkü saat kestirimi sin/cos bileşenleri üzerinde `mixedlm` ile yapılıyor
ve iki tepeli öğrencilerde tahmin TEPELERİN ARASINA düşüyor (gerçek örnek: öğrenci 204206244,
kütlesi 00-06 ve 12-17'de, tahmin 06:13 — ikisinde de erişimi yok). Dilim kategorik olduğu
için SAYMAYLA bulunur ve sayma, karşıt noktaların ortalamasını almaz: sapmaya yapısal olarak
bağışıktır.

Ama kategorik tahminin de bir eşiği olmalı: öğrencinin kendi modal dilimi kaç gözlemden
sonra popülasyon dilimini yenmeye başlar? Bu betik onu ölçer. Sonuç, tasarımın İP-2
adımının YAPILIP YAPILMAYACAĞINI belirler (aşağıya bakın).

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Ampirik alt-örnekleme ile kip sınıfı tutarlılığı** (empirical subsampling / resampling-based
modal-class agreement). Parametrik model YOK, dağılım varsayımı YOK.

    kip(S)        = argmax_d  Σ_{u∈S} 1[dilim(u) = d]        (beraberlikte en küçük d)
    İsabet(n)     = ort_ö ( (1/R) Σ_{r=1..R} 1[ kip(S_ö,r^(n)) = kip(S_ö^tam) ] )
    Taban(faz)    = ort_ö ( 1[ kip_popülasyon = kip(S_ö^tam) ] )
    n*            = min { n : İsabet(n) > Taban }

burada S_ö,r^(n) = öğrenci ö'nün birimlerinden YERİNE KOYMADAN çekilmiş n birimlik r. örneklem,
R = TEKRAR = 200, "gerçek" kip veri-zengin öğrencinin (>= MIN_TRUE_N = 30 birim) TÜM verisinden.

SEÇİM ÖLÇÜTÜ: mutlak bir isabet hedefi değil, **popülasyon taban çizgisini geçme noktası** —
"bireyselleştirme, hiç yapmamaktan ne zaman iyi olur" sorusu. Dört dilimde taban yüksek olduğu
için bu, hedef-oran ölçütünden (bkz. `gun_esik.py`, τ = 0,70) daha muhafazakârdır.

NE DEĞİL: bu bir hipotez testi değildir; p-değeri üretmez. Eşik, bir karar kuralının kesişim
noktasıdır, anlamlılık sınırı değil.

YÖNTEM — gün modelinin metodolojisi, λ FORMÜLÜ ÖDÜNÇ ALINMAZ
-----------------------------------------------------------
`MIN_FAZ_GOZLEM_ESIGI` = 4 (EMEKLİ; 2026-12-30'da üretimden çıktı, türetmesi `method.md`
§4.1'de tarihsel kayıt) BLUP shrinkage'ın λ = n/(n+w) formülünden türetilmiştir ve
SÜREKLİ bir kestirim içindir. Kategorik bir hedefte varyans ayrıştırması aynı anlama
gelmez — bu, projenin kendi dersidir: `kalibrasyon/gun_esik.py` gün modeli için formülü BİLEREK
ödünç almamış, ampirik alt-örnekleme kullanmıştır (`GUN_MIN_FAZ_GOZLEM_ESIGI` = 10). Burada
aynı yöntem uygulanır:

  1. Veri-zengin öğrencileri bul (o fazda >= MIN_TRUE_N birim).
  2. Onların TÜM verisinden çıkan modal dilim "gerçek" kabul edilir.
  3. Artan n için alt-örneklem çekilir (yerine koymadan), modal dilim hesaplanır.
  4. İsabet(n) = alt-örneklem modu gerçek modu tutturan öğrenci oranı.
  5. POPÜLASYON TABAN ÇİZGİSİ = o fazın popülasyon modal diliminin, öğrencilerin gerçek
     modunu tutturma oranı. Yani "hiç bireyselleştirme yapmasaydık" isabeti.
  6. Eşik = İsabet(n)'in taban çizgisini ilk geçtiği n.

OLASI SONUÇ VE NE ANLAMA GELİR (baştan beyan)
---------------------------------------------
Dilim sayısı DÖRT (gün modelinde yedi) ve dağılım yoğun; bu yüzden popülasyon taban
çizgisi YÜKSEK olacak. Yüksek taban çizgisini geçmek zordur. İki olasılık:

  * Bir n'de geçiliyorsa → eşik odur, İP-2 uygulanabilir.
  * HİÇBİR n'de geçilmiyorsa → bu bir başarısızlık DEĞİL, BULGUDUR: "dilim tahmininde
    bireyselleştirme popülasyon modundan daha iyi değildir." O zaman doğru karar gözlemi
    hiç kullanmamak, yalnızca BEYANA dayanmaktır. Gün modelinde `top_n=7` denemesinde tam
    bu yaşanmıştı ("hiçbir n'de popülasyon taban çizgisini geçemedi").

Yani bu betik, İP-2'nin yapılıp yapılmayacağına da karar verir.

SAYIM BİRİMİ — VARSAYILAN "GÜN", OLAY DEĞİL
-------------------------------------------
Tek gecede 50 erişim yapan öğrencide Gece kovası tek bir seansla dolar ve o seans dilimi
belirler. Bu yüzden varsayılan birim ayrı **(gün, dilim) çifti**: "kaç farklı günde bu
dilimde girdi". T2 kalibrasyonundaki "öğrenci-günü çözünürlüğü" ilkesiyle tutarlıdır.
`--birim olay` ile ham olay sayımı da üretilebilir; ikisi birlikte raporlanmalıdır, çünkü
birim seçimi eşiği değiştirir.

ÜRETİMLE HİZA
-------------
Faz ataması `pipeline.oznitelik_olustur()` ile yapılır — yani `DonemTakvimi` ve
`sinav_oncesi_pencere_gun` üretimdekiyle aynıdır. Dilim sınırları yukarıdaki tasarım
kararıdır ve `PreferredStudyTime`'ın BUGÜNKÜ anket etiketlerinden FARKLIDIR
(form "Sabah (06:00-12:00)" diyor, tasarım 09:00-12:00); hizalama ayrı bir iş kalemidir.

KULLANIM
--------
    docker compose exec python python kalibrasyon/dilim_esigi.py --yil 2024 --donem 2
    docker compose exec python python kalibrasyon/dilim_esigi.py --birim olay

Canlı sistemin parçası DEĞİLDİR; tek seferlik bir türetme aracıdır.
"""

import argparse
import csv
import sys

import numpy as np
import pandas as pd

import _ortak
from _ortak import pipeline, vir, yuzde
from _ortak import DILIMLER, DILIM_ADLARI, DILIM_BASLANGIC, dilim_kodla

# Alt-örnekleme ızgarası. Üst sınır MIN_TRUE_N'den küçük olmalı — aksi halde alt-örneklem
# öğrencinin tüm verisine yaklaşır ve isabet yapay olarak 1'e gider.
N_IZGARA = [1, 2, 3, 4, 5, 6, 8, 10, 12, 15, 20]
MIN_TRUE_N = 30          # "gerçek" modal dilimin güvenilir sayılması için gereken birim
TEKRAR = 200             # öğrenci başına alt-örneklem tekrarı
TOHUM = 20261229
MAKS_OGRENCI = 3000      # hız için veri-zengin havuzdan örneklenecek öğrenci sayısı


def birimleri_cikar(olaylar: pd.DataFrame, birim: str) -> pd.DataFrame:
    """(ogrenci_no, FAZ, dilim_kod) birimleri.

    `birim='gun'`: ayrı (gün, dilim) çiftleri — tek seansın dilimi belirlemesini engeller.
    `birim='olay'`: ham olay sayımı.
    """
    df = olaylar[["ogrenci_no", "FAZ", "saat", "islem_zamani"]].copy()
    df["dilim_kod"] = dilim_kodla(df["saat"].to_numpy())
    if birim == "gun":
        df["tarih"] = df["islem_zamani"].dt.normalize()
        df = df[["ogrenci_no", "FAZ", "tarih", "dilim_kod"]].drop_duplicates()
    return df[["ogrenci_no", "FAZ", "dilim_kod"]]


def _mod(kodlar: np.ndarray) -> int:
    """Modal dilim kodu. Beraberlikte EN KÜÇÜK kod kazanır (deterministik olsun diye)."""
    return int(np.bincount(kodlar, minlength=4).argmax())


def modal_yogunluk(birimler: pd.DataFrame, min_n: int) -> pd.DataFrame:
    """Öğrenci başına: birimlerinin kaçta kaçı KENDİ modal diliminde?

    Bu, eşik tartışmasından ÖNCE gelen sorudur. Oran %25'e yakınsa (dört dilimde rastgele
    dağılım) öğrencinin baskın bir dilimi YOKTUR ve "modal dilim" boş bir kavramdır; o
    zaman bireysel de popülasyon da tahmin edemez. Oran yüksekse dilim gerçek bir
    özelliktir ve eşik aramak anlamlıdır.
    """
    satirlar = []
    for faz, grup in birimler.groupby("FAZ"):
        paylar, n_ogr = [], 0
        for _, alt in grup.groupby("ogrenci_no"):
            kodlar = alt["dilim_kod"].to_numpy()
            if kodlar.size < min_n:
                continue
            sayim = np.bincount(kodlar, minlength=4)
            paylar.append(sayim.max() / kodlar.size)
            n_ogr += 1
        if not paylar:
            continue
        p = np.array(paylar)
        satirlar.append({
            "faz": faz, "ogrenci": n_ogr,
            "ort_modal_pay": float(p.mean()),
            "medyan": float(np.median(p)),
            "pay_040_alti": float(np.mean(p < 0.40)),
            "pay_060_ustu": float(np.mean(p >= 0.60)),
        })
    return pd.DataFrame(satirlar)


def populasyon_dilimi(birimler: pd.DataFrame) -> dict:
    """Faz başına popülasyon modal dilimi — tüm öğrencilerin birimleri havuzlanarak."""
    return {faz: _mod(grup["dilim_kod"].to_numpy())
            for faz, grup in birimler.groupby("FAZ")}


def alt_ornekleme(birimler: pd.DataFrame, pop_dilim: dict, rng,
                  min_true_n: int, tekrar: int) -> tuple:
    """TABLO 2: İsabet(n) eğrisi + popülasyon taban çizgisi, faz başına.

    Her veri-zengin öğrenci için kendi birim dizisinden n birimlik alt-örneklemler çekilir
    (yerine koymadan) ve alt-örneklem modunun GERÇEK modu tutturma oranı ölçülür.
    """
    satirlar, ozet = [], []

    for faz, grup in birimler.groupby("FAZ"):
        ogrenci_dizileri = {}
        for ogr, alt in grup.groupby("ogrenci_no"):
            kodlar = alt["dilim_kod"].to_numpy()
            if kodlar.size >= min_true_n:
                ogrenci_dizileri[ogr] = kodlar

        if not ogrenci_dizileri:
            ozet.append({"faz": faz, "veri_zengin_ogrenci": 0, "taban_cizgisi": float("nan"),
                         "esik_n": None, "pop_dilim": DILIM_ADLARI[pop_dilim.get(faz, 3)]})
            continue

        secili = list(ogrenci_dizileri)
        if len(secili) > MAKS_OGRENCI:
            secili = list(rng.choice(secili, size=MAKS_OGRENCI, replace=False))

        gercek = {o: _mod(ogrenci_dizileri[o]) for o in secili}
        pop = pop_dilim.get(faz, 3)
        taban = float(np.mean([gercek[o] == pop for o in secili]))

        esik_n = None
        for n in N_IZGARA:
            isabetler = []
            for o in secili:
                kodlar = ogrenci_dizileri[o]
                if kodlar.size < n:
                    continue
                idx = rng.integers(0, kodlar.size, size=(tekrar, n))   # yerine koyarak
                ornek = kodlar[idx]                                     # (tekrar, n)
                sayim = (ornek[:, :, None] == np.arange(4)).sum(axis=1) # (tekrar, 4)
                moda = sayim.argmax(axis=1)
                isabetler.append(float(np.mean(moda == gercek[o])))
            if not isabetler:
                continue
            isabet = float(np.mean(isabetler))
            satirlar.append({"faz": faz, "n": n, "isabet": isabet,
                             "taban_cizgisi": taban, "ogrenci": len(isabetler)})
            if esik_n is None and isabet > taban:
                esik_n = n

        ozet.append({"faz": faz, "veri_zengin_ogrenci": len(secili), "taban_cizgisi": taban,
                     "esik_n": esik_n, "pop_dilim": DILIM_ADLARI[pop]})

    return pd.DataFrame(satirlar), pd.DataFrame(ozet)


def main():
    ap = argparse.ArgumentParser(description="Zaman dilimi eşiği — bireysel modal dilim türetmesi")
    ap.add_argument("--yil", type=int, default=2024, help="akademik yılın BAŞLANGIÇ yılı")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--birim", choices=["gun", "olay"], default="gun",
                    help="sayım birimi: ayrı (gün, dilim) çiftleri [varsayılan] ya da ham olay")
    ap.add_argument("--min-true-n", type=int, default=MIN_TRUE_N)
    ap.add_argument("--min-yogunluk-n", type=int, default=10,
                    help="TABLO 1b için asgari birim (kısa fazlarda MIN_TRUE_N tutmaz)")
    ap.add_argument("--tekrar", type=int, default=TEKRAR)
    ap.add_argument("--sinav-oncesi-pencere", type=int, default=None,
                    help="sınav öncesi pencere (gün). Verilmezse dönemin kendi takvimi "
                         "kullanılır (2024/2 icin 7). SINAV GUNLERI pencereye DAHILDIR, "
                         "yani faz uzunlugu = pencere + sinav gun sayisi.")
    ap.add_argument("--haric-sinav-gunleri", action="store_true",
                    help="Sinav GUNLERINDEKI olaylari tamamen analiz disi birak. Uretimde o "
                         "gunlerde zaten hicbir proaktif mesaj gitmiyor (Phase::SinavGunu'nde "
                         "T1-T4 kapali), dolayisiyla o gunler gonderim saatini bilgilendirmemeli.")
    ap.add_argument("--csv", dest="csv_yolu", default=None)
    a = ap.parse_args()

    _ortak.sentetik_donem_uyarisi(a.yil, a.donem)
    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem), pipeline.BAHAR_2024_TAKVIMI)
    if a.sinav_oncesi_pencere is not None:
        import dataclasses
        takvim = dataclasses.replace(takvim, sinav_oncesi_pencere_gun=a.sinav_oncesi_pencere)
    print(f"  sinav oncesi faz  : {takvim.ara_sinav_oncesi_baslangic.date()} -> "
          f"{takvim.ara_sinav_bitis.date()} "
          f"({(takvim.ara_sinav_bitis - takvim.ara_sinav_oncesi_baslangic).days + 1} gun, "
          f"pencere={takvim.sinav_oncesi_pencere_gun} + sinav gunleri)")
    rng = np.random.default_rng(TOHUM)

    engine = pipeline.get_engine()
    print(f"Veri yükleniyor: {a.yil}/{a.donem} ...")
    mat, sin, _dem = pipeline.veriyi_yukle(engine, a.yil, a.donem)
    print(f"  materyal_erisim_log: {len(mat)} satır · sinav_sonucu: {len(sin)} satır")
    if mat.empty and sin.empty:
        print("Bu dönem için veri yok.", file=sys.stderr)
        return 1

    olaylar = pipeline.mat_sin_birlestir(mat, sin)
    olaylar = pipeline.oznitelik_olustur(olaylar, takvim)      # saat + FAZ, ÜRETİMLE AYNI
    if a.haric_sinav_gunleri:
        t = olaylar["islem_zamani"]
        sinav_gunu = (((t >= takvim.ara_sinav_baslangic) & (t <= takvim.ara_sinav_bitis))
                      | ((t >= takvim.final_baslangic) & (t <= takvim.final_bitis)))
        print(f"  sinav gunu olaylari HARIC: {int(sinav_gunu.sum())} olay atildi")
        olaylar = olaylar[~sinav_gunu]

    birimler = birimleri_cikar(olaylar, a.birim)
    print(f"  sayım birimi      : {a.birim}  ({len(birimler)} birim, "
          f"{birimler['ogrenci_no'].nunique()} öğrenci)\n")

    pop = populasyon_dilimi(birimler)

    print("=" * 78)
    print(f"TABLO 1 — Dilim dağılımı (birim: {a.birim})")
    print("=" * 78)
    t1 = (birimler.groupby(["FAZ", "dilim_kod"]).size().rename("birim").reset_index())
    t1["dilim"] = t1["dilim_kod"].map(lambda k: DILIM_ADLARI[k])
    t1["pay"] = t1.groupby("FAZ")["birim"].transform(lambda s: s / s.sum())
    g1 = t1.pivot(index="FAZ", columns="dilim", values="pay").reindex(columns=DILIM_ADLARI)
    print(g1.map(lambda v: yuzde(v) if pd.notna(v) else "—").to_string())
    print("\nPopülasyon modal dilimi (faz başına): "
          + " · ".join(f"{f} → {DILIM_ADLARI[k]} ({DILIM_BASLANGIC[DILIM_ADLARI[k]]})"
                       for f, k in pop.items()))

    print("\n" + "=" * 78)
    print(f"TABLO 1b — Modal dilim yoğunluğu (>= {a.min_yogunluk_n} birimi olan öğrenciler)")
    print("=" * 78)
    t1b = modal_yogunluk(birimler, a.min_yogunluk_n)
    if t1b.empty:
        print("Yeterli birimi olan öğrenci yok.")
    else:
        g1b = pd.DataFrame({
            "faz": t1b["faz"], "öğrenci": t1b["ogrenci"],
            "ort. modal pay": t1b["ort_modal_pay"].map(yuzde),
            "medyan": t1b["medyan"].map(yuzde),
            "< %40 olan": t1b["pay_040_alti"].map(yuzde),
            ">= %60 olan": t1b["pay_060_ustu"].map(yuzde),
        })
        print(g1b.to_string(index=False))
        print("\nDört dilimde tamamen rastgele dağılım %25 verir. Oran buna yakınsa\n"
              "öğrencinin BASKIN BİR DİLİMİ YOKTUR ve modal dilim boş bir kavramdır —\n"
              "o durumda ne bireysel ne popülasyon tahmini işe yarar.")

    egri, ozet = alt_ornekleme(birimler, pop, rng, a.min_true_n, a.tekrar)

    print("\n" + "=" * 78)
    print("TABLO 2 — İsabet(n): bireysel modal dilim, popülasyon taban çizgisine karşı")
    print("=" * 78)
    if egri.empty:
        print("Veri-zengin öğrenci bulunamadı (--min-true-n çok yüksek olabilir).")
    else:
        g2 = egri.pivot(index="n", columns="faz", values="isabet")
        print(g2.map(yuzde).to_string())
        print("\nTaban çizgileri (bireyselleştirme YOKKEN isabet):")
        for r in ozet.itertuples():
            print(f"  {r.faz:<18} taban={yuzde(r.taban_cizgisi)}  "
                  f"pop. dilim={r.pop_dilim:<14} veri-zengin öğrenci={r.veri_zengin_ogrenci}")

    print("\n" + "=" * 78)
    print("TABLO 3 — Eşik")
    print("=" * 78)
    for r in ozet.itertuples():
        if r.esik_n is None or (isinstance(r.esik_n, float) and np.isnan(r.esik_n)):
            print(f"  {r.faz:<18} → EŞİK YOK. Hiçbir n'de popülasyon taban çizgisi "
                  f"({yuzde(r.taban_cizgisi)}) geçilemedi.")
        else:
            print(f"  {r.faz:<18} → eşik n = {r.esik_n} birim "
                  f"(taban {yuzde(r.taban_cizgisi)} ilk kez aşıldı)")
    print("\nOKUNUŞU: eşik bulunamayan fazda bireyselleştirme popülasyon modundan İYİ DEĞİLDİR;\n"
          "o fazda doğru karar gözlemi kullanmamak, yalnızca BEYANA dayanmaktır (modül\n"
          "docstring'i, 'OLASI SONUÇ'). Eşik bulunan fazda İP-2 uygulanabilir ve\n"
          "`secenek_b_bireysel`/`secenek_a_fallback` ayrımı bu n ile kurulur.")

    hedef = (_ortak.rapor_dizini(__file__) / f"dilim_esigi_{a.birim}.csv") if not a.csv_yolu \
        else __import__("pathlib").Path(a.csv_yolu)
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "faz", "anahtar", "sutun", "deger"])
        for r in t1.itertuples():
            y.writerow(["TABLO 1", r.FAZ, r.dilim, "pay", r.pay])
        for r in t1b.itertuples():
            for sutun in ("ogrenci", "ort_modal_pay", "medyan", "pay_040_alti", "pay_060_ustu"):
                y.writerow(["TABLO 1b", r.faz, "modal_yogunluk", sutun, getattr(r, sutun)])
        for r in egri.itertuples():
            y.writerow(["TABLO 2", r.faz, f"n={r.n}", "isabet", r.isabet])
        for r in ozet.itertuples():
            y.writerow(["TABLO 3", r.faz, "ozet", "taban_cizgisi", r.taban_cizgisi])
            y.writerow(["TABLO 3", r.faz, "ozet", "esik_n", r.esik_n])
            y.writerow(["TABLO 3", r.faz, "ozet", "pop_dilim", r.pop_dilim])
        y.writerow(["META", "", "birim", "sayim_birimi", a.birim])
        y.writerow(["META", "", "donem", "yil_donem", f"{a.yil}/{a.donem}"])
        y.writerow(["META", "", "parametre", "min_true_n", a.min_true_n])
        y.writerow(["META", "", "parametre", "tekrar", a.tekrar])
        y.writerow(["META", "", "parametre", "tohum", TOHUM])
    print(f"\nCSV yazıldı: {hedef}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
