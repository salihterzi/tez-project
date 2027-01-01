"""
Geçici deneme: Gün modelinin (top-N mod) kendi min-faz-gözlem eşiğini, saat
modelinin BLUP shrinkage formülünü ödünç almadan, ampirik alt-örnekleme
(subsampling) ile türetir.

Yöntem:
  1) Her FAZ için, o fazda >= MIN_TRUE_N gözlemi olan "veri zengin" öğrenciler
     bulunur -- bunların TÜM verisinden çıkan top-N gün, o öğrenci için
     "gerçek" (ground-truth) kabul edilir.
  2) Aday n değerleri için, her veri-zengin öğrencinin gözlemlerinden rastgele
     n tanesi (TEKRAR kez) örneklenir, o örneklemden top-N hesaplanır, ve
     "gerçek" top-N ile örtüşme oranı (|kesişim| / top_n) ölçülür.
  3) Tüm öğrenciler ve tekrarlar üzerinden ortalama örtüşme oranı, n'nin
     fonksiyonu olarak raporlanır. Hedef oran (0.7) ilk aşılan n, o fazın
     n_esik'i olarak önerilir.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Ampirik alt-örnekleme ile top-N küme örtüşmesi** (empirical subsampling / resampling-based
set overlap). Parametrik model ve dağılım varsayımı YOK.

    Örtüşme(n) = ort_ö ( (1/R) Σ_r  |topN(S_ö,r^(n)) ∩ topN(S_ö^tam)| / N )
    n*         = min { n : Örtüşme(n) >= τ },   τ = HEDEF_ORAN = 0,70

S_ö,r^(n) = öğrencinin gözlemlerinden rastgele n tanesi (R = TEKRAR = 50), "gerçek" top-N
veri-zengin öğrencinin (>= MIN_TRUE_N = 40 gözlem) TÜM verisinden, N = `top_n` = KISISEL_GUN_SAYISI.

SEÇİM ÖLÇÜTÜ: **beyan edilmiş hedef oran τ = 0,70.** Küme örtüşmesi olduğu için ölçü
Jaccard'ın pay kısmıdır (kesişim / N) — paydada birleşim değil sabit N vardır, çünkü iki küme de
tam olarak N elemanlıdır.

NE DEĞİL: hipotez testi değildir, p-değeri üretmez. λ = n/(n+w) BLUP formülü BİLEREK ödünç
alınmadı: o formül SÜREKLİ bir hedef içindir, buradaki hedef KATEGORİK bir kümedir.

NE ÜRETİR: `GUN_MIN_FAZ_GOZLEM_ESIGI` (= 10) — gün modelinde öğrencinin KENDİ günlerinin
kullanılabilmesi için gereken asgari gözlem sayısı. `KISISEL_GUN_SAYISI`'nı ÜRETMEZ, onu
GİRDİ olarak okur (`top_n`).

İKİNCİ KULLANIMI: `TOPLAM_GUN_SAYISI = 7` kararının dayanağı. `top_n`'i 7 yaparak koşulduğunda
bireysel verinin haftanın 4.-7. gününü sıralayamadığı görülmüştü — popülasyon taban çizgisini
test edilen hiçbir n'de (35'e kadar) geçemedi.

2026-12-31: "Bu dosya kalıcı değil" notu KALDIRILDI. Betik kategori B'deki canlı bir sabitin
tek üreticisi; geçici statüde tutulması TODO madde 3'te zaten sorun olarak kayıtlıydı. Aynı
tarihte `python/kalibrasyon/` altına taşındı ve bozuk `FAZ_TOP_N` atfı onarıldı.
"""

import argparse
import importlib.util
import warnings

# KLASÖR DEĞİŞTİ (2026-12-31): bu betik `python/` kökünden `python/kalibrasyon/` altına
# taşındı. `from db import ...` ve pipeline yüklemesi `python/` kökünü gerektirdiği için
# yol burada açıkça kuruluyor — `_ortak.py`'nin yaptığının aynısı, ama bu betik onu
# kullanmıyor (kendi bağımlılıkları farklı).
import pathlib
import sys

PYTHON_KOKU = pathlib.Path(__file__).resolve().parent.parent
if str(PYTHON_KOKU) not in sys.path:
    sys.path.insert(0, str(PYTHON_KOKU))


import numpy as np
import pandas as pd

from db import get_engine

warnings.filterwarnings('ignore')

_pipeline_path = PYTHON_KOKU / "mesaj_zamanlamasi_pipeline-v2.py"
_spec = importlib.util.spec_from_file_location("mesaj_zamanlamasi_pipeline_v2", _pipeline_path)
pipeline = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(pipeline)

_gun_path = PYTHON_KOKU / "mesaj_zamanlamasi_gun_hibrit.py"
_spec2 = importlib.util.spec_from_file_location("mesaj_zamanlamasi_gun_hibrit", _gun_path)
gun_mod = importlib.util.module_from_spec(_spec2)
_spec2.loader.exec_module(gun_mod)

FAZLAR = pipeline.FAZLAR
# 2026-12-31 ONARIMI: gün modelinde `FAZ_TOP_N` → `KISISEL_GUN_SAYISI` olarak yeniden
# adlandırılmıştı (o modülün docblock'u "eski FAZ_TOP_N" diyerek kaydediyor) ama bu betik
# güncellenmemişti ve `AttributeError` ile düşüyordu. Bu betik `GUN_MIN_FAZ_GOZLEM_ESIGI`nin
# TEK ÜRETİCİSİ olduğu için sabit, üreticisi koşmaz hâldeyken savunuluyordu.
FAZ_TOP_N = gun_mod.KISISEL_GUN_SAYISI
_top_n_gun = gun_mod._top_n_gun

MIN_TRUE_N = 40      # "gerçek" top-N'i güvenilir saymak için gereken minimum toplam gözlem
MAKS_OGRENCI = 300   # hız için, veri-zengin havuzdan örneklenecek maksimum öğrenci
ADAY_N = [1, 2, 3, 4, 5, 6, 8, 10, 12, 15, 20, 25, 30, 35]
TEKRAR = 50          # her (öğrenci, n) için kaç kez rastgele alt-örnekleme yapılacak
HEDEF_ORAN = 0.7

rng = np.random.default_rng(42)


def main():
    ap = argparse.ArgumentParser(description="Gün modeli min-faz-gözlem eşiği")
    ap.add_argument('--yil', type=int, default=2024)
    ap.add_argument('--donem', type=int, default=2)
    a = ap.parse_args()

    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem))
    if takvim is None:
        raise SystemExit(f"({a.yil}, {a.donem}) için TAKVIM_KAYITLARI'nda kayıt yok.")

    engine = get_engine()
    mat, sin, dem = pipeline.veriyi_yukle(engine, yil=a.yil, donem=a.donem)

    # ÜRETİM SEMANTİĞİYLE HİZALANDI (2027-01-01, Z25). Bu betik 2026-12-31'e kadar
    # YALNIZCA `materyal_erisim_log` kullanıyor ve sınav günü filtresi UYGULAMIYORDU; üretim
    # ise 2026-12-30'dan beri sınav günlerini eliyor (İP-F/Z15) ve 2026-12-31'den beri
    # `mat_sin_birlestir()` ile sınav olaylarını da sayıyor (sürüm 3). Yani eşik, üretimin
    # saymadığı bir olay kümesinden türetiliyordu: "10 gözlem" iki tarafta AYNI ŞEYİ
    # ifade etmiyordu. Eşiğin anlamlı olması için sayım tanımının birebir aynı olması şart.
    olay = pipeline.mat_sin_birlestir(mat, sin)
    mat = pipeline.oznitelik_olustur(olay, takvim, sinav_gunlerini_haric_tut=True)

    # Popülasyon havuzu (MIN_GOZLEM_ESIGI'yi geçen öğrenciler) -- gun_hibrit.py'deki
    # fallback ile aynı tanım.
    counts_toplam = mat.groupby('ogrenci_no').size()
    yeterli = counts_toplam[counts_toplam >= pipeline.MIN_GOZLEM_ESIGI].index
    sub_pop = mat[mat['ogrenci_no'].isin(yeterli)]

    sonuc_satirlari = []
    baseline_satirlari = []
    for faz in FAZLAR:
        top_n = FAZ_TOP_N[faz]
        faz_mat = mat[mat['FAZ'] == faz]
        counts = faz_mat.groupby('ogrenci_no').size()
        veri_zengin = counts[counts >= MIN_TRUE_N].index

        print(f"FAZ={faz}: veri zengin öğrenci sayısı (>={MIN_TRUE_N} gözlem) = {len(veri_zengin)}")

        if len(veri_zengin) > MAKS_OGRENCI:
            veri_zengin = rng.choice(veri_zengin, size=MAKS_OGRENCI, replace=False)

        ogrenci_gunler = {
            o: faz_mat.loc[faz_mat['ogrenci_no'] == o, 'gun_index'].values
            for o in veri_zengin
        }
        gercek_top = {
            o: set(_top_n_gun(pd.Series(g), top_n))
            for o, g in ogrenci_gunler.items()
        }

        # BASELINE: hiç kişiselleştirme yapmadan, HERKESE popülasyonun top-N'ini
        # atasaydık, ortalama örtüşme ne olurdu? (bireysel verinin "değer katmaya
        # başladığı" n'i bulmak için referans çizgi.)
        pop_top = set(_top_n_gun(sub_pop.loc[sub_pop['FAZ'] == faz, 'gun_index'], top_n))
        baseline_oranlar = [len(pop_top & gercek_top[o]) / top_n for o in ogrenci_gunler]
        baseline_ort = float(np.mean(baseline_oranlar))
        baseline_satirlari.append({'FAZ': faz, 'top_n': top_n,
                                    'populasyon_baseline_orani': round(baseline_ort, 3)})

        for n in ADAY_N:
            oranlar = []
            for o, gunler in ogrenci_gunler.items():
                if len(gunler) < n:
                    continue
                gercek = gercek_top[o]
                for _ in range(TEKRAR):
                    orn = rng.choice(gunler, size=n, replace=False)
                    tahmin = set(_top_n_gun(pd.Series(orn), top_n))
                    oran = len(tahmin & gercek) / top_n
                    oranlar.append(oran)
            if oranlar:
                ort_oran = float(np.mean(oranlar))
                sonuc_satirlari.append({
                    'FAZ': faz, 'n': n, 'top_n': top_n,
                    'ort_ortusme_orani': round(ort_oran, 3),
                    'n_ogrenci': len(oranlar) // TEKRAR,
                })

    sonuc = pd.DataFrame(sonuc_satirlari)
    baseline = pd.DataFrame(baseline_satirlari)
    print()
    print("=== Popülasyon baseline (hiç kişiselleştirme yapılmasa, ortalama örtüşme) ===")
    print(baseline.to_string(index=False))
    print()
    print(sonuc.to_string(index=False))

    print(f"\n=== Hedef örtüşme oranı >= {HEDEF_ORAN} için ilk n ===")
    for faz in FAZLAR:
        alt = sonuc[sonuc['FAZ'] == faz].sort_values('n')
        yeterli = alt[alt['ort_ortusme_orani'] >= HEDEF_ORAN]
        if len(yeterli) > 0:
            print(f"{faz}: n_esik (hedef %70) = {int(yeterli.iloc[0]['n'])}")
        else:
            print(f"{faz}: hiçbir aday n, hedef orana ulaşamadı "
                  f"(en yüksek: {alt['ort_ortusme_orani'].max():.3f})")

    print(f"\n=== Bireysel verinin popülasyon baseline'ını İLK GEÇTİĞİ n (crossover) ===")
    for faz in FAZLAR:
        alt = sonuc[sonuc['FAZ'] == faz].sort_values('n')
        taban = baseline.loc[baseline['FAZ'] == faz, 'populasyon_baseline_orani'].iloc[0]
        gecen = alt[alt['ort_ortusme_orani'] > taban]
        if len(gecen) > 0:
            print(f"{faz}: popülasyon baseline={taban:.3f}, bunu ilk geçen n = "
                  f"{int(gecen.iloc[0]['n'])} (o n'de oran={gecen.iloc[0]['ort_ortusme_orani']:.3f})")
        else:
            print(f"{faz}: popülasyon baseline={taban:.3f}, hiçbir aday n bunu geçemedi")


if __name__ == "__main__":
    main()
