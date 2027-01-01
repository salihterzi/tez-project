# -*- coding: utf-8 -*-
"""
İP-F · Sınav günleri zamanlama modellerinden niçin çıkarıldı — GEREKÇELENDİRME betiği (2026-12-31)
==================================================================================================
İP-F, `oznitelik_olustur(..., sinav_gunlerini_haric_tut=True)` kararıdır: sınav GÜNLERİNE düşen
olaylar zamanlama modellerinin (dilim + gün) hesabından çıkarılır. Karar 2026-12-30'da dilim
modeline, 2026-12-31'de (Z15) gün modeline uygulandı. Dayandığı sayılar o güne kadar sohbette
ve kod yorumlarında duruyordu; `/olcum` kuralı gereği buraya taşındı.

TEMEL ARGÜMAN: `Phase::SinavGunu` gereği sınav günlerinde **hiçbir proaktif mesaj gitmiyor**.
Model o günleri öğrenerek, üzerine asla hareket edilemeyecek bir desen çıkarıyordu. Soru
"veri doğru mu" değil, "bu veri karar için kullanılabilir mi".

KAPSAM — BU BETİK DİLİM (SAAT) EKSENİNİ ÖLÇER. Gün ekseninin karşılığı
`gerekce/gun_ekseni.py` TABLO 2 ve 3'tedir (sınav günü kirliliği + popülasyon gün sıralaması);
burada tekrarlanmıyor. TABLO 5 iki eksen için de ortaktır.

ÜRETTİĞİ BEŞ TABLO

  TABLO 1 · Düşen hacim — kaç olay, dönemin yüzde kaçı, günlük ortalamanın kaç katı
  TABLO 2 · Sınav günlerinin DİLİM dağılımı ↔ dönemin geri kalanı (kayıklık var mı)
  TABLO 3 · Faz bazında popülasyon modal dilimi, dâhil ↔ hariç (kararın asıl gerekçesi)
  TABLO 4 · Sınav OLAYI kirletici DEĞİL — filtre GÜNÜ eliyor, olayı değil (plan F5)
  TABLO 5 · Bedeli — dönemde hiç birimi kalmayan öğrenci sayısı

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Karşı-olgusal yeniden koşum + betimsel oran karşılaştırması.** Üretim yüklemi
(`oznitelik_olustur`) tek bir bayrak değiştirilerek iki kez çağrılır; model kurulmaz.

    kip(S)         = argmax_d Σ_{u∈S} 1[dilim(u) = d]     (beraberlikte en küçük d)
    pay(dilim)     = o dilimdeki birim / toplam birim
    fark (puan)    = 100 · ( pay_A − pay_B )              — oran farkı, oran ORANI değil
    saat farkı     = min( |h_A − h_B| , 24 − |h_A − h_B| )  (dairesel, dilim BAŞLANGIÇ saati)
    kat            = (sınav günü olay / sınav günü sayısı) ÷ (diğer olay / diğer gün sayısı)

Yüzde farkları **puan** olarak verilir (yüzde değişimi değil): iki oranın aritmetik farkı.
Dairesel fark, saatin 24'te döndüğü için gereklidir — 22:00 ile 12:00 arası 10 saattir, 10
değil 14 demek olan düz çıkarma yanlış olurdu.

SEÇİM ÖLÇÜTÜ YOK: betik bir sabit üretmez, verilmiş bir kararın gerekçesini ölçer.

NE DEĞİL: kip karşılaştırması için anlamlılık testi YAPILMAZ. Soru "fark istatistiksel olarak
anlamlı mı" değil, "üretimin yazacağı değer değişiyor mu" — ikincisi ikili ve kesindir.

İKİ FARKLI BİRİM KULLANILIYOR, KARIŞTIRILMAMALI:
  * TABLO 1 ve 4 → **ham olay satırı** (hacim sorusu: "kaç kayıt düşüyor")
  * TABLO 2, 3, 5 → **birim = ayrı (öğrenci, faz, gün, dilim) dörtlüsü**, yani üretimin
    kendi birimi (`mesaj_zamanlamasi_dilim.birimleri_cikar()`). Aynı dilimde beş kez giren
    öğrenci BİR birim üretir — modelin gördüğü budur, ham olay sayısı değil.

SINIRLILIK: tek dönem (2024/2) ve dört sınav günü, hepsi Cumartesi/Pazar. Sınav günlerinin
sayısı ya da haftanın gününe yerleşimi değişirse bu tabloların hiçbiri taşınmaz.

KULLANIM
    docker compose exec python python gerekce/ipf_sinav_gunu_elemesi.py --yil 2024 --donem 2
"""

from __future__ import annotations

import argparse
import csv
import importlib.util
import pathlib
import sys

import numpy as np
import pandas as pd

# BAĞIMLILIK YÖNÜ gerekce → kalibrasyon; `gun_ekseni.py` ile aynı desen, aynı gerekçe.
_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402
from _ortak import pipeline, vir, yuzde                  # noqa: E402
from dilim import DILIM_ADLARI, DILIM_BASLANGIC, dilim_kodla   # noqa: E402

from db import get_engine                                # noqa: E402

# ÜRETİM BİRİMİ KOPYALANMIYOR, İTHAL EDİLİYOR: `birimleri_cikar()` dilim modelinin kendi
# yüklemi. Buraya elle yazılsaydı birim tanımı iki yerde yaşardı ve sapardı (CLAUDE.md:
# üç sapma, biri veri kaybı riskiydi).
_spec = importlib.util.spec_from_file_location(
    "mesaj_zamanlamasi_dilim", _KOK / "mesaj_zamanlamasi_dilim.py")
dilim_modeli = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(dilim_modeli)

FAZLAR = ('normal_hafta', 'ara_sinav_oncesi', 'final_oncesi')


def _saat_farki(a: str, b: str) -> int:
    """İki dilim başlangıcı arasındaki DAİRESEL saat farkı (en kısa yön)."""
    sa, sb = (int(DILIM_BASLANGIC[x].split(':')[0]) for x in (a, b))
    d = abs(sa - sb)
    return min(d, 24 - d)


def _modal_dilim(birimler: pd.DataFrame) -> str | None:
    """Üretimdeki `_mod()` ile AYNI kural: en sık kod, beraberlikte en küçük kod."""
    if birimler.empty:
        return None
    return DILIM_ADLARI[dilim_modeli._mod(birimler['dilim_kod'].to_numpy())]


def main():
    ap = argparse.ArgumentParser(description=__doc__,
                                 formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--yil', type=int, default=2024)
    ap.add_argument('--donem', type=int, default=2)
    a = ap.parse_args()

    takvim = pipeline.TAKVIM_KAYITLARI.get((a.yil, a.donem))
    if takvim is None:
        raise SystemExit(
            f"({a.yil}, {a.donem}) için TAKVIM_KAYITLARI'nda takvim kaydı yok — sınav günleri "
            "bilinmeden bu ölçüm yapılamaz. Tahmin edilmiyor.")

    engine = get_engine()
    mat, sin, dem = pipeline.veriyi_yukle(engine, yil=a.yil, donem=a.donem)
    olay = pipeline.mat_sin_birlestir(mat, sin)

    # ÜRETİM SEMANTİĞİ: aynı yüklem, yalnızca filtre açık/kapalı.
    dahil = pipeline.oznitelik_olustur(olay, takvim, sinav_gunlerini_haric_tut=False).copy()
    haric = pipeline.oznitelik_olustur(olay, takvim, sinav_gunlerini_haric_tut=True).copy()
    dahil['sinav_gunu'] = takvim.sinav_gunu_mu(dahil['islem_zamani'])

    b_dahil = dilim_modeli.birimleri_cikar(dahil)
    b_haric = dilim_modeli.birimleri_cikar(haric)

    sinav_gunleri = sorted(pd.Series(dahil.loc[dahil.sinav_gunu, 'islem_zamani']).dt.normalize().unique())
    gun_sayisi = dahil['islem_zamani'].dt.normalize().nunique()

    print("=" * 78)
    print(f"İP-F · SINAV GÜNÜ ELEMESİ — DİLİM EKSENİ · {a.yil}/{a.donem}")
    print("=" * 78)
    print(f"Olay: {vir(len(dahil), 0)} · birim: {vir(len(b_dahil), 0)} · "
          f"öğrenci: {vir(dahil.ogrenci_no.nunique(), 0)} · veri günü: {gun_sayisi}")
    print("Sınav günleri: " + ", ".join(
        f"{pd.Timestamp(g).date()} ({['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'][pd.Timestamp(g).dayofweek]})"
        for g in sinav_gunleri))

    # ---------------- TABLO 1 ----------------
    print("\n" + "=" * 78)
    print("TABLO 1 — Düşen hacim")
    print("=" * 78)
    n_sinav = int(dahil.sinav_gunu.sum())
    gunluk_ort_diger = (len(dahil) - n_sinav) / max(gun_sayisi - len(sinav_gunleri), 1)
    gunluk_ort_sinav = n_sinav / max(len(sinav_gunleri), 1)
    t1 = pd.DataFrame([{
        'olay_toplam': len(dahil), 'sinav_gunu_olay': n_sinav,
        'pay': n_sinav / len(dahil),
        'birim_toplam': len(b_dahil), 'birim_dusen': len(b_dahil) - len(b_haric),
        'birim_pay': (len(b_dahil) - len(b_haric)) / len(b_dahil),
        'gunluk_ort_sinav': gunluk_ort_sinav, 'gunluk_ort_diger': gunluk_ort_diger,
        'kat': gunluk_ort_sinav / gunluk_ort_diger if gunluk_ort_diger else float('nan'),
    }])
    r = t1.iloc[0]
    print(f"  Ham olay      : {vir(r.sinav_gunu_olay, 0)} / {vir(r.olay_toplam, 0)} = {yuzde(r.pay)}")
    print(f"  ÜRETİM BİRİMİ : {vir(r.birim_dusen, 0)} / {vir(r.birim_toplam, 0)} = {yuzde(r.birim_pay)}")
    print(f"  Günlük ortalama: sınav günü {vir(r.gunluk_ort_sinav, 0)} olay · "
          f"diğer günler {vir(r.gunluk_ort_diger, 0)} olay → **{r.kat:.1f} katı**")
    print("\n  NASIL HESAPLANDI: 'sınav günü' = `takvim.sinav_gunu_mu()`, yani ara sınav ve")
    print("  final ARALIKLARINA düşen takvim günleri. Kat = (sınav günü olayı / sınav günü")
    print("  sayısı) ÷ (diğer olay / diğer gün sayısı); 'veri günü' olay görülen ayrı gün sayısı.")
    print("  İki satır arasındaki fark BİRİM TANIMIDIR: ham olay 'kaç kayıt', birim ise")
    print("  'kaç ayrı (öğrenci, faz, gün, dilim)' — modelin gerçekte gördüğü budur.")

    # ---------------- TABLO 2 ----------------
    print("\n" + "=" * 78)
    print("TABLO 2 — Sınav günlerinin dilim dağılımı ↔ dönemin geri kalanı")
    print("=" * 78)
    saat = dahil['islem_zamani'].dt.hour + dahil['islem_zamani'].dt.minute / 60
    dahil['dilim_kod'] = dilim_kodla(saat.to_numpy())
    dahil['gun'] = dahil['islem_zamani'].dt.normalize()
    bir_hepsi = dahil.drop_duplicates(subset=['ogrenci_no', 'FAZ', 'gun', 'dilim_kod'])

    sg = bir_hepsi[bir_hepsi.sinav_gunu]['dilim_kod'].value_counts(normalize=True)
    dg = bir_hepsi[~bir_hepsi.sinav_gunu]['dilim_kod'].value_counts(normalize=True)
    t2 = pd.DataFrame({
        'dilim': DILIM_ADLARI,
        'sinav_gunu': [float(sg.get(i, 0.0)) for i in range(4)],
        'diger_gunler': [float(dg.get(i, 0.0)) for i in range(4)],
    })
    t2['fark_puan'] = (t2.sinav_gunu - t2.diger_gunler) * 100
    print(pd.DataFrame({
        'dilim': t2['dilim'],
        'sınav günü': t2['sinav_gunu'].map(yuzde),
        'diğer günler': t2['diger_gunler'].map(yuzde),
        'fark': t2['fark_puan'].map(lambda v: f"{v:+.1f} puan"),
    }).to_string(index=False))
    print("\n  NASIL HESAPLANDI: birim bazında (ayrı öğrenci-faz-gün-dilim), ham olay değil —")
    print("  aksi halde sınav gününde arka arkaya yenilenen sayfa dilimi şişirirdi. Dilim")
    print("  sınırlarının tek sahibi `python/dilim.py` (üretim modülü); burada tanımlanmıyor.")

    # ---------------- TABLO 3 ----------------
    print("\n" + "=" * 78)
    print("TABLO 3 — Faz bazında popülasyon modal dilimi: dâhil ↔ hariç  [KARARIN GEREKÇESİ]")
    print("=" * 78)
    satirlar3 = []
    for faz in FAZLAR:
        d = _modal_dilim(b_dahil[b_dahil.FAZ == faz])
        h = _modal_dilim(b_haric[b_haric.FAZ == faz])
        satirlar3.append({
            'faz': faz, 'dahil': d or '—', 'haric': h or '—',
            'degisti': (d != h),
            'saat_farki': _saat_farki(d, h) if (d and h and d != h) else 0,
        })
    t3 = pd.DataFrame(satirlar3)
    print(pd.DataFrame({
        'faz': t3['faz'],
        'sınav günleri DÂHİL': t3['dahil'],
        'HARİÇ': t3['haric'],
        'gönderim saati farkı': t3.apply(
            lambda r: f"{r.saat_farki} saat" if r.degisti else "— (değişmedi)", axis=1),
    }).to_string(index=False))
    print("\n  NASIL HESAPLANDI: modal dilim = o fazın BİRİMLERİ arasında en sık görülen dilim;")
    print("  beraberlikte en küçük kod kazanır. Kural üretimden İTHAL EDİLİYOR")
    print("  (`mesaj_zamanlamasi_dilim._mod`), kopyalanmıyor. 'Gönderim saati farkı', iki")
    print("  dilimin BAŞLANGIÇ saatleri arasındaki dairesel farktır (`dilim.DILIM_BASLANGIC`) —")
    print("  üretim dilimin başında gönderdiği için öğrencinin gördüğü fark tam olarak budur.")

    degisen = t3[t3.degisti]
    if len(degisen):
        print(f"\n  >> {len(degisen)} fazda popülasyon dilimi DEĞİŞİYOR. İP-F'in gerekçesi budur:")
        print("     sınav günleri, mesajın gideceği saati kendi başlarına kaydırıyordu.")
    else:
        print("\n  >> Hiçbir fazda değişmiyor — bu dönemde İP-F'in DİLİM ekseninde etkisi yok.")
        print("     Karar yine de geçerli: gerekçe ampirik değil YAPISALDIR (o günlerde hiç")
        print("     mesaj gitmiyor), ama tezde bu tablo 'etkisi ölçüldü ve küçüktü' der.")

    # ---------------- TABLO 4 ----------------
    print("\n" + "=" * 78)
    print("TABLO 4 — Sınav OLAYI kirletici DEĞİL: filtre GÜNÜ eliyor, olayı değil")
    print("=" * 78)
    pencere = bir_hepsi[bir_hepsi.FAZ.isin(('ara_sinav_oncesi', 'final_oncesi'))]
    m = pencere[pencere.etkinlik_tipi == 'materyal']['dilim_kod'].value_counts(normalize=True)
    s_ = pencere[pencere.etkinlik_tipi == 'sinav']['dilim_kod'].value_counts(normalize=True)
    t4 = pd.DataFrame({
        'dilim': DILIM_ADLARI,
        'materyal': [float(m.get(i, 0.0)) for i in range(4)],
        'sinav_olayi': [float(s_.get(i, 0.0)) for i in range(4)],
    })
    t4['fark_puan'] = (t4.sinav_olayi - t4.materyal) * 100
    print(pd.DataFrame({
        'dilim': t4['dilim'],
        'materyal erişimi': t4['materyal'].map(yuzde),
        'sınav olayı': t4['sinav_olayi'].map(yuzde),
        'fark': t4['fark_puan'].map(lambda v: f"{v:+.1f} puan"),
    }).to_string(index=False))
    print(f"\n  En büyük fark: {t4.fark_puan.abs().max():.1f} puan · "
          f"sınav olayı bu penceredeki birimlerin %{100 * (pencere.etkinlik_tipi == 'sinav').mean():.1f}'i")
    print("  NASIL HESAPLANDI: AYNI pencerede (iki sınav öncesi fazı) `etkinlik_tipi` kırılımı.")
    print("  OKUMA: iki dağılım birbirine yakınsa sınav OLAYLARININ kendisi kirletici değildir;")
    print("  kirleten, o GÜNLERDEKİ genel etkinlik yoğunluğudur. Filtrenin günü eliyor olması")
    print("  (olayı değil) bu yüzden doğru tasarımdır.")

    # ---------------- TABLO 5 ----------------
    print("\n" + "=" * 78)
    print("TABLO 5 — Bedeli: dönemde hiç birimi kalmayan öğrenci")
    print("=" * 78)
    kayitli = len(dem)
    var_dahil = b_dahil.ogrenci_no.nunique()
    var_haric = b_haric.ogrenci_no.nunique()
    t5 = pd.DataFrame([
        {'durum': 'sınav günleri DÂHİL', 'birimi_olan': var_dahil,
         'birimi_olmayan': kayitli - var_dahil},
        {'durum': 'sınav günleri HARİÇ', 'birimi_olan': var_haric,
         'birimi_olmayan': kayitli - var_haric},
    ])
    t5['pay'] = t5['birimi_olmayan'] / kayitli
    print(pd.DataFrame({
        'durum': t5['durum'],
        'birimi olan': t5['birimi_olan'].map(lambda v: vir(v, 0)),
        'hiç birimi olmayan': t5['birimi_olmayan'].map(lambda v: vir(v, 0)),
        'kayıtlının payı': t5['pay'].map(yuzde),
    }).to_string(index=False))
    kaybeden = var_dahil - var_haric
    print(f"\n  >> {vir(kaybeden, 0)} öğrenci (kayıtlının {yuzde(kaybeden / kayitli)}) "
          f"kişiselleştirmeyi TAMAMEN kaybediyor.")
    print("  NASIL HESAPLANDI: paydada `ogrenci` tablosundaki TÜM kayıtlı öğrenci, mat/sin'de")
    print("  hiç satırı olmayanlar dâhil (`veriyi_yukle`'nin demografik sorgusu).")
    print("\n  BU KAYIP YÖNLÜDÜR, RASTGELE DEĞİL: dönem boyunca sisteme yalnızca sınav sonucuna")
    print("  bakmak için giren öğrenci, 'risk altındaki öğrenci' arketipinin ta kendisidir.")
    print("  Yani İP-F, kişiselleştirmeyi EN ÇOK İHTİYACI OLAN alt gruptan çekip alıyor.")
    print("  Mesaj gitmeye devam ediyor — popülasyon dilimi/gün listesiyle, yani herkese")
    print("  gidenle aynı. Tezde sınırlılık olarak raporlanmalı (TODO Z8).")
    print("  DEĞERLENDİRİLMEMİŞ ALTERNATİF: sınav günü verisini SON ÇARE olarak kullanmak")
    print("  (başka hiç birimi olmayan öğrenci için).")

    # ---------------- CSV ----------------
    yol = _ortak.rapor_dizini(__file__) / f"ipf_sinav_gunu_elemesi_{a.yil}_{a.donem}.csv"
    with yol.open('w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['tablo', 'anahtar', 'sutun', 'deger'])
        for s in t1.columns:
            w.writerow(['TABLO 1', '-', s, t1.iloc[0][s]])
        for _, r in t2.iterrows():
            for s in ('sinav_gunu', 'diger_gunler', 'fark_puan'):
                w.writerow(['TABLO 2', r['dilim'], s, r[s]])
        for _, r in t3.iterrows():
            for s in ('dahil', 'haric', 'saat_farki'):
                w.writerow(['TABLO 3', r['faz'], s, r[s]])
        for _, r in t4.iterrows():
            for s in ('materyal', 'sinav_olayi', 'fark_puan'):
                w.writerow(['TABLO 4', r['dilim'], s, r[s]])
        for _, r in t5.iterrows():
            for s in ('birimi_olan', 'birimi_olmayan', 'pay'):
                w.writerow(['TABLO 5', r['durum'], s, r[s]])
        w.writerow(['META', 'donem', 'yil_donem', f"{a.yil}/{a.donem}"])
        w.writerow(['META', 'sinav_gunu', 'tarihler',
                    " · ".join(str(pd.Timestamp(g).date()) for g in sinav_gunleri)])
    print(f"\nCSV yazıldı: {yol}")


if __name__ == '__main__':
    main()
