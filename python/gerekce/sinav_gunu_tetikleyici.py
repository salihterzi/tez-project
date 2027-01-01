# -*- coding: utf-8 -*-
"""
Sınav günleri tetikleyici hattını bozuyor mu? — GEREKÇELENDİRME betiği (2026-12-31)
===================================================================================
`ogrenci_erisim_ozeti`'nde (T1-T4'ün okuduğu tek tablo) sınav günleri HARİÇ TUTULMUYOR.
Zamanlama modellerinde tutuluyor (İP-F/Z15). Bu betik o asimetrinin ölçülmüş gerekçesidir.

NİÇİN ASİMETRİ DOĞRU — iki hat farklı soru soruyor:

  * ZAMANLAMA MODELLERİ "mesajı NE ZAMAN göndereyim" diye sorar. Sınav günü verisi orada
    kullanılamaz: o günlerde hiçbir proaktif mesaj gitmiyor (`Phase::SinavGunu`), yani model
    üzerine asla hareket edilemeyecek bir deseni öğreniyordu.
  * TETİKLEYİCİLER "öğrenci kopuyor mu" diye sorar. Sınav günü girişi GERÇEK bir etkileşim
    kanıtıdır; silmek, olmuş bir şeyi olmamış saymaktır.

ÜRETTİĞİ ÜÇ TABLO

  TABLO 1 · Sınav günü payı — tüm dönemde ve İÇİNDE BULUNDUĞU haftalık pencerede. Pencere
            payı asıl risktir: T3 yedi günlük pencerelerle çalışıyor.
  TABLO 2 · T3 tetiklenmesi, sınav günleri dâhil ↔ hariç. Kaybolan tetiklenmelerin hangi
            pencerede sınav günü taşıdığı da kırılıyor (mekanizma iddiası ölçülüyor, varsayılmıyor).
  TABLO 3 · Eleme YAPILSAYDI T1/T2'de ne olurdu — kararın reddedilme gerekçesi.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Karşı-olgusal yeniden koşum (counterfactual replay):** üretim kuralı, tek bir girdi
değiştirilerek (sınav günleri dâhil ↔ hariç) aynı veri üzerinde iki kez işletilir ve
sonuçlar karşılaştırılır. Model kurulmaz, parametre kestirilmez.

    pencere(t)        = Σ olay ∈ [t−7, t)   (kümülatif toplamla: cum[t] − cum[t−7])
    T3(t)             = 1[ gecen>0 ∧ onceki>0 ∧ bu < gecen·0,50 ∧ gecen < onceki·0,50 ]
    Δ                 = ( Σ_t T3^hariç(t) − Σ_t T3^dâhil(t) ) / Σ_t T3^dâhil(t)

Atıf (hangi pencere sorumlu), kaybolan her tetiklenme için üç pencerenin sınav günü taşıyıp
taşımadığına bakılarak yapılır — **mekanizma ölçülür, varsayılmaz**.

SEÇİM ÖLÇÜTÜ YOK: betik bir karar ÜRETMEZ, bir kararın bedelini ölçer.

NE DEĞİL: bu bir müdahale etkisi kestirimi değildir (ne randomizasyon ne kontrol grubu var).
Aynı veri üzerinde iki kuralın aritmetik karşılaştırmasıdır; belirsizlik aralığı yoktur çünkü
örnekleme yoktur — sayım tamdır.

T3 ÜRETİM SEMANTİĞİYLE YENİDEN KURULUYOR, blok yaklaşımıyla değil: üretim her GÜN değerlendirme
yapıyor ve pencereler `[bugun-7, bugun)`, `[bugun-14, bugun-7)`, `[bugun-21, bugun-14)`
({@see ogrenci_erisim_ozeti.ozet_hesapla}). Sabit haftalık bloklar farklı sayı verir. Tetiklenme
ÖĞRENCİ-GÜN olarak sayılıyor; üretimde haftalık tavan 1 olduğu için gerçek mesaj sayısı daha
azdır — ayrı öğrenci-hafta sayısı da basılıyor.

SINIRLILIK: tek dönem (2024/2) ve dört sınav günü. Sınav günü sayısı/yerleşimi değişirse
paylar da değişir.

KULLANIM
    docker compose exec python python gerekce/sinav_gunu_tetikleyici.py --yil 2024 --donem 2
"""

from __future__ import annotations

import argparse
import csv
import pathlib
import sys

import numpy as np
import pandas as pd

# BAĞIMLILIK YÖNÜ gerekce → kalibrasyon; `gun_ekseni.py` ile aynı desen, aynı gerekçe
# (iki kopya bu projede üç kez sapmıştır — CLAUDE.md).
_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402
from _ortak import pipeline, vir, yuzde                  # noqa: E402

from db import get_engine                                # noqa: E402

# `DailyTriggerEvaluator::T3_DUSUS_ORANI` (PHP) — elle kopya, kaynağı yorumda.
T3_DUSUS_ORANI = 0.50


def olaylari_getir(engine, yil, donem):
    """Üretim semantiği: materyal + sınav olayı birleşik (`mat_sin_birlestir`), süzgeç yok.
    `ogrenci_erisim_ozeti.py`'nin yaptığının aynısı."""
    mat, sin, dem = pipeline.veriyi_yukle(engine, yil, donem)
    olaylar = pipeline.mat_sin_birlestir(mat, sin)[['ogrenci_no', 'islem_zamani']].copy()
    olaylar['gun'] = olaylar['islem_zamani'].dt.normalize()
    return olaylar, dem


def gunluk_matris(olaylar):
    """(öğrenci × gün) olay sayısı matrisi — kenar boşluğu yok, günler kesintisiz."""
    sayim = olaylar.groupby(['ogrenci_no', 'gun']).size()
    tbl = sayim.unstack(fill_value=0)
    tam_aralik = pd.date_range(tbl.columns.min(), tbl.columns.max(), freq='D')
    return tbl.reindex(columns=tam_aralik, fill_value=0).astype(np.int32)


def pencere_toplamlari(tbl):
    """Her gün için üç kayan 7 günlük pencere. `[t-7, t)` yani BUGÜN HARİÇ — üretimde
    gece koşan job bugünün henüz oluşmamış erişimini sayamaz (`ozet_hesapla`'nın notu).

    Kümülatif toplamla kuruluyor: `pencere(a, b) = cum[b-1] - cum[a-1]`.
    """
    cum = np.cumsum(tbl.to_numpy(), axis=1)
    sifir = np.zeros((cum.shape[0], 1), dtype=cum.dtype)
    cum = np.hstack([sifir, cum])                     # cum[:, k] = ilk k günün toplamı

    n_gun = tbl.shape[1]
    bu, gecen, onceki = {}, {}, {}
    for t in range(21, n_gun):                        # 21 gün geçmiş şart (üç pencere)
        bu[t] = cum[:, t] - cum[:, t - 7]
        gecen[t] = cum[:, t - 7] - cum[:, t - 14]
        onceki[t] = cum[:, t - 14] - cum[:, t - 21]
    return bu, gecen, onceki


def t3_tetiklenmeleri(bu, gecen, onceki):
    """`DailyTriggerEvaluator`'ın match kolundan BİREBİR:
        gecenHafta > 0 && oncekiHafta > 0
        && buHafta  < gecenHafta * 0,50
        && gecenHafta < oncekiHafta * 0,50
    """
    return {
        t: (gecen[t] > 0) & (onceki[t] > 0)
           & (bu[t] < gecen[t] * T3_DUSUS_ORANI)
           & (gecen[t] < onceki[t] * T3_DUSUS_ORANI)
        for t in bu
    }


def main():
    ap = argparse.ArgumentParser(description=__doc__,
                                 formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--yil', type=int, default=2024)
    ap.add_argument('--donem', type=int, default=2)
    a = ap.parse_args()

    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem))
    if takvim is None:
        raise SystemExit(
            f"({a.yil}, {a.donem}) için takvim kaydı yok (pipeline.TAKVIM_KAYITLARI). "
            "Sınav günleri bilinmeden bu ölçüm yapılamaz; tahmin edilmiyor.")

    engine = get_engine()
    olaylar, dem = olaylari_getir(engine, a.yil, a.donem)
    olaylar['sinav_gunu'] = takvim.sinav_gunu_mu(olaylar['gun'])
    sinav_gunleri = sorted(olaylar.loc[olaylar.sinav_gunu, 'gun'].unique())

    print("=" * 78)
    print(f"SINAV GÜNÜ ↔ TETİKLEYİCİ HATTI · {a.yil}/{a.donem}")
    print("=" * 78)
    print(f"Olay: {vir(len(olaylar), 0)} · öğrenci: {vir(olaylar.ogrenci_no.nunique(), 0)} · "
          f"sınav günü: {', '.join(str(pd.Timestamp(g).date()) for g in sinav_gunleri)}")

    # ---------------- TABLO 1 ----------------
    print("\n" + "=" * 78)
    print("TABLO 1 — Sınav günü payı: tüm dönem ↔ içinde bulunduğu haftalık pencere")
    print("=" * 78)
    satirlar_t1 = [{
        'kapsam': 'tüm dönem',
        'olay': len(olaylar),
        'sinav_gunu_olayi': int(olaylar.sinav_gunu.sum()),
        'pay': float(olaylar.sinav_gunu.mean()),
    }]
    # Her sınav bloğu için, o bloğu İÇEREN 7 günlük pencere (blok sonunda biten).
    bloklar = [(takvim.ara_sinav_baslangic, takvim.ara_sinav_bitis),
               (takvim.final_baslangic, takvim.final_bitis)]
    for bas, bit in bloklar:
        bas, bit = pd.Timestamp(bas).normalize(), pd.Timestamp(bit).normalize()
        pen_bas = bit - pd.Timedelta(days=6)
        pen = olaylar[(olaylar.gun >= pen_bas) & (olaylar.gun <= bit)]
        satirlar_t1.append({
            'kapsam': f"{pen_bas.date()}–{bit.date()} (sınavı içeren 7 gün)",
            'olay': len(pen),
            'sinav_gunu_olayi': int(pen.sinav_gunu.sum()),
            'pay': float(pen.sinav_gunu.mean()) if len(pen) else float('nan'),
        })
    t1 = pd.DataFrame(satirlar_t1)
    print(pd.DataFrame({
        'kapsam': t1['kapsam'],
        'olay': t1['olay'].map(lambda v: vir(v, 0)),
        'sınav günü olayı': t1['sinav_gunu_olayi'].map(lambda v: vir(v, 0)),
        'pay': t1['pay'].map(yuzde),
    }).to_string(index=False))
    print("\n  ASIL RİSK PENCERE PAYIDIR: T3 yedi günlük pencerelerle çalışıyor, dönem")
    print("  genelindeki pay ile değil.")

    # ---------------- TABLO 2 ----------------
    print("\n" + "=" * 78)
    print("TABLO 2 — T3 tetiklenmesi: sınav günleri dâhil ↔ hariç")
    print("=" * 78)

    tbl_dahil = gunluk_matris(olaylar)
    tbl_haric = gunluk_matris(olaylar[~olaylar.sinav_gunu]).reindex(
        index=tbl_dahil.index, columns=tbl_dahil.columns, fill_value=0)

    bu_d, gec_d, onc_d = pencere_toplamlari(tbl_dahil)
    bu_h, gec_h, onc_h = pencere_toplamlari(tbl_haric)
    tet_d = t3_tetiklenmeleri(bu_d, gec_d, onc_d)
    tet_h = t3_tetiklenmeleri(bu_h, gec_h, onc_h)

    gunler = tbl_dahil.columns
    n_dahil = sum(int(m.sum()) for m in tet_d.values())
    n_haric = sum(int(m.sum()) for m in tet_h.values())

    # Ayrı öğrenci-hafta (haftalık tavan 1 → gerçek mesaj sayısına yakın üst sınır)
    def ogrenci_hafta(tet):
        kume = set()
        for t, m in tet.items():
            hafta = (gunler[t] - gunler[0]).days // 7
            for i in np.nonzero(m)[0]:
                kume.add((i, hafta))
        return len(kume)

    oh_dahil, oh_haric = ogrenci_hafta(tet_d), ogrenci_hafta(tet_h)

    t2 = pd.DataFrame([
        {'sayım': 'öğrenci-GÜN (her gün değerlendirme)', 'dahil': n_dahil, 'haric': n_haric},
        {'sayım': 'ayrı öğrenci-HAFTA (haftalık tavan 1)', 'dahil': oh_dahil, 'haric': oh_haric},
    ])
    t2['fark'] = t2['haric'] - t2['dahil']
    t2['fark_pay'] = t2['fark'] / t2['dahil']
    print(pd.DataFrame({
        'sayım': t2['sayım'],
        'sınav günleri DÂHİL': t2['dahil'].map(lambda v: vir(v, 0)),
        'HARİÇ': t2['haric'].map(lambda v: vir(v, 0)),
        'fark': t2['fark'].map(lambda v: f"{v:+,}".replace(',', '.')),
        'oran': t2['fark_pay'].map(lambda v: f"%{v * 100:+.1f}"),
    }).to_string(index=False))

    # Kaybolan tetiklenmeler hangi pencerede sınav günü taşıyor?
    sinav_maske = pd.Series(takvim.sinav_gunu_mu(pd.Series(gunler)).to_numpy(), index=range(len(gunler)))
    pencere_sayim = {'bu_hafta': 0, 'gecen_hafta': 0, 'onceki_hafta': 0, 'hicbiri': 0}
    for t in tet_d:
        kaybolan = tet_d[t] & ~tet_h[t]
        k = int(kaybolan.sum())
        if not k:
            continue
        bu_s = bool(sinav_maske[t - 7:t].any())
        gec_s = bool(sinav_maske[t - 14:t - 7].any())
        onc_s = bool(sinav_maske[t - 21:t - 14].any())
        if onc_s:
            pencere_sayim['onceki_hafta'] += k
        elif gec_s:
            pencere_sayim['gecen_hafta'] += k
        elif bu_s:
            pencere_sayim['bu_hafta'] += k
        else:
            pencere_sayim['hicbiri'] += k

    print("\n  KAYBOLAN tetiklenmeler hangi pencerede sınav günü taşıyordu")
    print("  (öncelik: önceki > geçen > bu; bir tetiklenme birden çok pencerede taşıyabilir):")
    toplam_k = sum(pencere_sayim.values()) or 1
    for ad, deger in pencere_sayim.items():
        print(f"    {ad:<13} {vir(deger, 0):>8}  ({yuzde(deger / toplam_k)})")
    print("\n  MEKANİZMA ÖLÇÜLDÜ, VARSAYILMADI: sınav şişmesi `onceki_hafta`'daysa ikinci")
    print("  koşulu (gecen < onceki×0,50) KOLAYLAŞTIRIR; `gecen_hafta`'daysa birinci koşulu")
    print("  kolaylaştırıp ikinciyi zorlaştırır — net etki a priori belli değildi.")

    # ---------------- TABLO 3 ----------------
    print("\n" + "=" * 78)
    print("TABLO 3 — Eleme YAPILSAYDI T1/T2'de ne olurdu (kararın reddedilme gerekçesi)")
    print("=" * 78)
    son_dahil = olaylar.groupby('ogrenci_no')['islem_zamani'].max()
    son_haric = olaylar[~olaylar.sinav_gunu].groupby('ogrenci_no')['islem_zamani'].max()
    son_haric = son_haric.reindex(son_dahil.index)

    null_olan = int(son_haric.isna().sum())
    kayma = (son_dahil - son_haric).dt.days.dropna()
    kayma = kayma[kayma > 0]

    t3 = pd.DataFrame([
        {'etki': "son_erisim NULL olur → T1'in 'hiç erişim yok' kümesine girer",
         'ogrenci': null_olan},
        {'etki': 'son_erisim GERİYE kayar', 'ogrenci': int(len(kayma))},
        {'etki': 'kayma >= 7 gün (tek başına T2 eşiğini geçirir)',
         'ogrenci': int((kayma >= 7).sum())},
    ])
    t3['pay'] = t3['ogrenci'] / len(dem)
    print(pd.DataFrame({
        'etki': t3['etki'],
        'öğrenci': t3['ogrenci'].map(lambda v: vir(v, 0)),
        'kayıtlı öğrencinin payı': t3['pay'].map(yuzde),
    }).to_string(index=False))
    print(f"\n  Kayma dağılımı: medyan {kayma.median():.0f} gün · ortalama {kayma.mean():.1f} · "
          f"en çok {kayma.max():.0f}")
    print("\n  OKUMA: eleme, sınav günü sisteme GİREN öğrenciye 'hiç giriş yapmamışsınız'")
    print("  (T1) ve 'günlerdir sessizsiniz' (T2) dedirtirdi. İkisi de olgusal olarak")
    print("  yanlış mesaj; bu yüzden eleme tetikleyici hattına UYGULANMADI.")

    # ---------------- CSV ----------------
    yol = _ortak.rapor_dizini(__file__) / f"sinav_gunu_tetikleyici_{a.yil}_{a.donem}.csv"
    with yol.open('w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['tablo', 'satir', 'deger'])
        for _, r in t1.iterrows():
            w.writerow(['1', r['kapsam'], f"{r['pay']:.4f}"])
        for _, r in t2.iterrows():
            w.writerow(['2', f"{r['sayım']} · dahil", r['dahil']])
            w.writerow(['2', f"{r['sayım']} · haric", r['haric']])
        for ad, deger in pencere_sayim.items():
            w.writerow(['2', f"kaybolan · {ad}", deger])
        for _, r in t3.iterrows():
            w.writerow(['3', r['etki'], r['ogrenci']])
    print(f"\nCSV yazıldı: {yol}")


if __name__ == '__main__':
    main()
