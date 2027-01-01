# -*- coding: utf-8 -*-
"""
Sınav öncesi faz penceresi 7 gün mü 14 gün mü — GEREKÇELENDİRME betiği (2027-01-01)
===================================================================================
`DonemTakvimi.sinav_oncesi_pencere_gun`, sınavdan kaç gün öncesinin "sınav öncesi faz"
sayılacağını belirler. İki kaynak 2026-12-31'e kadar ÇELİŞİYORDU:

    Python  `pipeline-v2.py` varsayılanı          =  7 gün  (2024/2 bu varsayılanı miras aldı)
    Üretim  `term_phases` tablosu (TERM_ID = 1)   = 14 gün  (Ara_Sinav_Oncesi / Final_Oncesi)

Yani tüm kalibrasyon 7 günlük pencerede koştu, üretim 14 günlük pencerede çalışıyor
(`reports/method.md` §7.14). Bu betik hangisinin DAVRANIŞA uyduğunu ölçer.

NİÇİN ÖNEMLİ: pencere üç şeyi birden belirliyor — (i) mesajın sınav öncesi varyantlarının ne
zaman devreye gireceğini, (ii) gün/dilim modelinin hangi gözlemleri "sınav öncesi" sayacağını,
(iii) T2 eşiğinin hangi tarihte gevşeyeceğini. Yanlış pencere, davranış olarak sınav hazırlığı
yapan bir haftayı `normal_hafta` sayar.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Olaya hizalanmış blok karşılaştırması** (event-aligned block comparison). Günler sınav
tarihine göre hizalanır ve 7'şer günlük bloklara toplanır; ardışık bloklar oranlanır.

    B_k   = Σ_{g ∈ [sınav − 7k, sınav − 7(k−1) )} birim(g)      k = 1, 2, 3, …
    oran  = B_k / B_{k+1}        (sınava yaklaşırken artış katsayısı)

Birim = ayrı **(öğrenci, gün)** çifti — tıklama sayısı DEĞİL; yoksa tek oturumda sayfayı
kırk kez yenileyen öğrenci bloğu şişirirdi. Sınav günlerinin kendisi bloklardan ÇIKARILIR
(İP-F ile tutarlı: o günlerde hiç mesaj gitmiyor ve etkinlik günlük ortalamanın ~5,8 katı).

NİÇİN BLOK, GÜNLÜK SERİ DEĞİL — METODOLOJİK ZORUNLULUK
-----------------------------------------------------
Bu ölçüm önce GÜNLÜK seriyle yapıldı ve sınava −12 ile −5 gün kala belirgin sıçramalar
göründü. İkisi de PAZARTESİYE denk geliyordu: 2024/2'de her iki sınav da cumartesi başlıyor,
dolayısıyla −12 ve −5 zorunlu olarak pazartesidir. Bu veride hafta günü etkisi güçlü (hafta
sonu, hafta içinin ~%58'i), yani o sıçramalar sınav yakınlığı DEĞİL hafta günü etkisiydi.

7 günlük blok bu tuzağı **yapısal olarak** kapatır: her blokta haftanın her günü TAM bir kez
bulunur, dolayısıyla hafta günü bileşeni bloklar arasında sabittir ve oranda sadeleşir.
Tablo 3 bu tuzağı ayrıca gösterir — kaldırılmamalı, ölçümün kendi kontrolüdür.

NE DEĞİL: hipotez testi değildir, p-değeri üretmez. Blok oranları betimleyicidir; "artış
istatistiksel olarak anlamlı mı" değil, "rejim hangi blokta değişiyor" sorusu sorulur.

SINIRLILIK — KARIŞTIRICI: dönem ilerledikçe genel etkinlik de yükselir, yani blok oranları
saf sınav etkisi değildir. Kontrol, **sınavdan uzak bloklardır**: eğer uzak bloklarda da
benzer artış varsa trend, yoksa sınav yakınlığı. Bu yüzden betik sınavdan 5 hafta geriye
kadar bakar ve uzak blokların oranını da basar.

YENİ DÖNEM VERİSİ GELDİĞİNDE YENİDEN KOŞULMALI: `--yil/--donem` ile. Karar tek dönemin
(2024/2) iki sınavına dayanıyor; Şubat-Haziran 2026 verisi geldiğinde dört sınav olur.

KULLANIM
    docker compose exec python python gerekce/sinav_oncesi_pencere.py --yil 2024 --donem 2
"""

from __future__ import annotations

import argparse
import csv
import pathlib
import sys

import pandas as pd

_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402
from _ortak import pipeline, vir                         # noqa: E402

from db import get_engine                                # noqa: E402

GUN_KISA = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz']
BLOK_SAYISI = 5          # sınavdan kaç hafta geriye bakılacak


def main():
    ap = argparse.ArgumentParser(description=__doc__,
                                 formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--yil', type=int, default=2024)
    ap.add_argument('--donem', type=int, default=2)
    ap.add_argument('--blok', type=int, default=BLOK_SAYISI, help='kaç haftalık blok')
    a = ap.parse_args()

    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem))
    if takvim is None:
        raise SystemExit(f"({a.yil}, {a.donem}) için TAKVIM_KAYITLARI'nda kayıt yok — "
                         "sınav tarihleri bilinmeden hizalama yapılamaz.")

    engine = get_engine()
    mat, sin, _dem = pipeline.veriyi_yukle(engine, yil=a.yil, donem=a.donem)
    olay = pipeline.mat_sin_birlestir(mat, sin)
    olay['gun'] = olay['islem_zamani'].dt.normalize()

    # BİRİM = ayrı (öğrenci, gün); üretimin gün modeliyle aynı birim.
    birim = olay.drop_duplicates(['ogrenci_no', 'gun'])
    gunluk = birim.groupby('gun').size()
    sinav_gunu = set(pd.Series(olay.loc[takvim.sinav_gunu_mu(olay['islem_zamani']), 'gun']).unique())

    sinavlar = [('ara sınav', pd.Timestamp(takvim.ara_sinav_baslangic).normalize()),
                ('final', pd.Timestamp(takvim.final_baslangic).normalize())]

    print("=" * 78)
    print(f"SINAV ÖNCESİ PENCERE · {a.yil}/{a.donem}")
    print("=" * 78)
    print(f"Birim: ayrı (öğrenci, gün) · toplam {vir(len(birim), 0)} · "
          f"sınav günü bloklardan ÇIKARILDI ({len(sinav_gunu)} gün)")
    print("Hizalama noktaları: " + " · ".join(
        f"{ad} {t.date()} ({GUN_KISA[t.dayofweek]})" for ad, t in sinavlar))

    # ---------------- TABLO 1 ----------------
    print("\n" + "=" * 78)
    print("TABLO 1 — Olaya hizalanmış 7 günlük bloklar")
    print("=" * 78)
    print("  Her blokta haftanın her günü TAM bir kez var → hafta günü etkisi sabit.\n")
    bloklar = {}
    for k in range(1, a.blok + 1):
        ust, alt = 7 * k, 7 * (k - 1) + 1
        for ad, t in sinavlar:
            gunler = [t - pd.Timedelta(days=d) for d in range(alt, ust + 1)]
            gunler = [g for g in gunler if g not in sinav_gunu]
            bloklar[(ad, k)] = sum(int(gunluk.get(g, 0)) for g in gunler)

    t1 = pd.DataFrame([
        {'blok': f"-{7*k} .. -{7*(k-1)+1}",
         **{ad: bloklar[(ad, k)] for ad, _ in sinavlar}}
        for k in range(1, a.blok + 1)
    ])
    print(pd.DataFrame({
        'blok (sınava kalan gün)': t1['blok'],
        **{ad: t1[ad].map(lambda v: vir(v, 0)) for ad, _ in sinavlar},
    }).to_string(index=False))

    # ---------------- TABLO 2 ----------------
    print("\n" + "=" * 78)
    print("TABLO 2 — Bir önceki bloğa göre artış  [KARARIN GEREKÇESİ]")
    print("=" * 78)
    t2 = pd.DataFrame([
        {'gecis': f"-{7*(k+1)} bloğu → -{7*k} bloğu",
         **{ad: (bloklar[(ad, k)] / bloklar[(ad, k + 1)] if bloklar[(ad, k + 1)] else float('nan'))
            for ad, _ in sinavlar}}
        for k in range(a.blok - 1, 0, -1)
    ])
    print(pd.DataFrame({
        'geçiş': t2['gecis'],
        **{ad: t2[ad].map(lambda v: f"{v:.2f}x") for ad, _ in sinavlar},
    }).to_string(index=False))
    print("\n  OKUMA: 1,00x = artış yok. Sınava UZAK bloklarda oran 1'e yakınsa genel dönem")
    print("  trendi sıçramaları açıklamıyor demektir — karıştırıcının kontrolü budur.")

    # ÖLÇÜT SABİT BİR SAYI DEĞİL, SINAVIN KENDİ SÜRÜKLENMESİ (2027-01-01 düzeltmesi).
    # İlk sürüm ikinci haftayı sabit 1,15x eşiğiyle kıyaslıyordu; finalin UZAK blokları da
    # 1,23-1,34x sürüklendiği için o eşik finali haksız yere geçirirdi. Doğru karşılaştırma
    # her sınavın KENDİ arka plan trendidir: sınava uzak blokların (−35→−28, −28→−21) medyanı.
    son = t2.iloc[-1]           # -14 bloğu -> -7 bloğu
    onceki = t2.iloc[-2] if len(t2) >= 2 else None
    uzak = t2.iloc[:-2] if len(t2) >= 3 else None

    print("\n  SON HAFTA (-7..-1): " + " · ".join(f"{ad} {son[ad]:.2f}x" for ad, _ in sinavlar))
    if onceki is not None:
        print("  İKİNCİ HAFTA (-14..-8): " + " · ".join(f"{ad} {onceki[ad]:.2f}x" for ad, _ in sinavlar))
    if uzak is not None and len(uzak):
        print("  ARKA PLAN SÜRÜKLENMESİ (uzak blokların medyanı): "
              + " · ".join(f"{ad} {uzak[ad].median():.2f}x" for ad, _ in sinavlar))

    print()
    if onceki is None or uzak is None or not len(uzak):
        print("  >> Blok sayısı karşılaştırma için yetersiz (--blok >= 3 gerekir).")
    else:
        for ad, _t in sinavlar:
            surukle = float(uzak[ad].median())
            ikinci = float(onceki[ad])
            fazla = ikinci / surukle if surukle else float("nan")
            karar = "SÜRÜKLENMENİN ÜSTÜNDE" if fazla >= 1.30 else (
                "sürüklenmeye YAKIN — ayırt edilemiyor" if fazla >= 0.90 else "sürüklenmenin ALTINDA")
            print(f"  {ad:<10} ikinci hafta {ikinci:.2f}x / sürüklenme {surukle:.2f}x "
                  f"= {fazla:.2f}x → {karar}")
        print()
        print("  OKUNUŞU — İKİ SINAV AYNI ŞEYİ SÖYLEMİYOR. Ara sınavda ikinci hafta arka plan")
        print("  trendinin açık biçimde üstünde; finalde ikinci haftanın artışı kendi")
        print("  sürüklenmesinden ayırt edilemiyor. Yani 14 günün kanıtı ESAS OLARAK ARA")
        print("  SINAVDAN geliyor. Son hafta ise ikisinde de tartışmasız (1,8x üzeri).")
        print()
        print("  KARAR İÇİN: 14 gün, ara sınav kanıtıyla ve üretimin `term_phases` değeriyle")
        print("  uyumlu; finalde ZARARSIZ (fazladan hafta yanlış sınıflandırma üretmiyor,")
        print("  yalnızca sınav öncesi varyantları bir hafta erken başlatıyor). 7 gün ise ara")
        print("  sınavda davranışa açıkça aykırı. ASİMETRİ TEZDE BEYAN EDİLMELİ.")

    # ---------------- TABLO 3 ----------------
    print("\n" + "=" * 78)
    print("TABLO 3 — Niçin günlük seriye bakılmaz (ölçümün kendi kontrolü)")
    print("=" * 78)
    satirlar3 = []
    for ad, t in sinavlar:
        for k in (12, 5):
            g = t - pd.Timedelta(days=k)
            onceki_g = g - pd.Timedelta(days=1)
            satirlar3.append({
                'sinav': ad, 'kalan_gun': k, 'tarih': str(g.date()),
                'hafta_gunu': GUN_KISA[g.dayofweek],
                'birim': int(gunluk.get(g, 0)),
                'onceki_gun_birim': int(gunluk.get(onceki_g, 0)),
                'onceki_gunun_haftagunu': GUN_KISA[onceki_g.dayofweek],
            })
    t3 = pd.DataFrame(satirlar3)
    print(pd.DataFrame({
        'sınav': t3['sinav'], 'kalan gün': t3['kalan_gun'], 'tarih': t3['tarih'],
        'hafta günü': t3['hafta_gunu'],
        'birim': t3['birim'].map(lambda v: vir(v, 0)),
        'bir önceki gün': t3.apply(lambda r: f"{vir(r.onceki_gun_birim, 0)} ({r.onceki_gunun_haftagunu})", axis=1),
    }).to_string(index=False))
    print("\n  Günlük seride −12 ve −5'te 'sıçrama' görünüyor, ama ikisi de aynı HAFTA GÜNÜNE")
    print("  düşüyor (sınavlar cumartesi başladığı için zorunlu olarak pazartesi). Hafta sonu")
    print("  bu veride hafta içinin ~%58'i; dolayısıyla o sıçrama sınav yakınlığı değil hafta")
    print("  günü etkisidir. TABLO 1/2'nin blok yöntemi bunu yapısal olarak eler.")

    # ---------------- TEZ METNİ ----------------
    # Cümleler ÖLÇÜLEN değişkenlerden kuruluyor; sabit sayı gömülmüyor.
    ad = {k: v for k, v in sinavlar}
    o_ara, o_fin = (t2.iloc[-1][k] for k in ('ara sınav', 'final')) if len(t2) else (float('nan'),) * 2
    i_ara, i_fin = (t2.iloc[-2][k] for k in ('ara sınav', 'final')) if len(t2) >= 2 else (float('nan'),) * 2
    s_ara = float(t2.iloc[:-2]['ara sınav'].median()) if len(t2) >= 3 else float('nan')
    s_fin = float(t2.iloc[:-2]['final'].median()) if len(t2) >= 3 else float('nan')

    _ortak.tez_metni_yaz(
        __file__, f"sinav_oncesi_pencere_{a.yil}_{a.donem}",
        f"Sınav öncesi faz penceresinin uzunluğu ({a.yil}/{a.donem})",
        [
            f"Sınav öncesi fazın uzunluğu, etkinliğin sınav tarihine göre hizalanması yoluyla "
            f"belirlenmiştir. {a.yil}/{a.donem} döneminin erişim kayıtları "
            f"({vir(len(birim), 0, binlik=True)} ayrı öğrenci-gün) her iki sınav tarihine ayrı ayrı "
            f"hizalanmış ve yedişer günlük bloklara toplanmıştır. Blok uzunluğunun yedi gün "
            f"seçilmesi zorunludur: her blokta haftanın her günü tam bir kez yer aldığından, "
            f"haftanın gününe bağlı dalgalanma bloklar arasında sabit kalmakta ve ardışık "
            f"blokların oranında sadeleşmektedir. Sınav günlerinin kendisi, bu günlerde "
            f"yönlendirme mesajı gönderilmediği için bloklardan çıkarılmıştır.",

            f"Sınavdan önceki son hafta, kendisinden önceki haftanın ara sınavda {vir(o_ara, 2)}, "
            f"finalde {vir(o_fin, 2)} katı düzeyinde etkinlik taşımaktadır. İkinci hafta ise ara "
            f"sınavda {vir(i_ara, 2)}, finalde {vir(i_fin, 2)} kat artış göstermektedir. Bu oranlar, "
            f"sınava uzak bloklarda ölçülen arka plan eğilimiyle karşılaştırılmıştır (ara sınav "
            f"{vir(s_ara, 2)}, final {vir(s_fin, 2)} kat); böylece dönem ilerledikçe görülen genel "
            f"yükselişin etkisi denetlenmiştir. Ara sınav öncesinde ikinci haftanın artışı arka "
            f"plan eğiliminin {vir(i_ara / s_ara, 2)} katıdır ve eğilimle açıklanamamaktadır; "
            f"final öncesinde ise bu oran {vir(i_fin / s_fin, 2)} olup artış arka plan eğiliminden "
            f"ayırt edilememektedir.",

            f"Bulgu, sınav hazırlığı davranışının sınavdan iki hafta önce başladığı yönündedir "
            f"ve faz penceresi buna göre **14 gün** olarak tanımlanmıştır; bu değer sistemin "
            f"`term_phases` tablosundaki üretim tanımıyla da örtüşmektedir. Bulgunun "
            f"**ara sınava özgü olduğu açıkça belirtilmelidir**: final öncesinde ikinci haftanın "
            f"yükselişi arka plan eğiliminden ayrılamamaktadır, dolayısıyla on dört günlük "
            f"pencerenin ampirik dayanağı iki sınavdan yalnızca birinde güçlüdür. Ölçüm tek "
            f"döneme ve iki sınav tarihine dayanmaktadır; yeni dönem verisi sağlandığında aynı "
            f"yöntemle yinelenecektir.",
        ])

    # ---------------- CSV ----------------
    yol = _ortak.rapor_dizini(__file__) / f"sinav_oncesi_pencere_{a.yil}_{a.donem}.csv"
    with yol.open('w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['tablo', 'anahtar', 'sutun', 'deger'])
        for _, r in t1.iterrows():
            for ad, _t in sinavlar:
                w.writerow(['TABLO 1', r['blok'], ad, r[ad]])
        for _, r in t2.iterrows():
            for ad, _t in sinavlar:
                w.writerow(['TABLO 2', r['gecis'], ad, round(float(r[ad]), 4)])
        for _, r in t3.iterrows():
            w.writerow(['TABLO 3', f"{r['sinav']}/-{r['kalan_gun']}",
                        f"{r['tarih']} ({r['hafta_gunu']})", r['birim']])
        w.writerow(['META', 'donem', 'yil_donem', f"{a.yil}/{a.donem}"])
        w.writerow(['META', 'pencere', 'python_varsayilan', takvim.sinav_oncesi_pencere_gun])
    print(f"\nCSV yazıldı: {yol}")


if __name__ == '__main__':
    main()
