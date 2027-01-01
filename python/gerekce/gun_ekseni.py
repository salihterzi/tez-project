# -*- coding: utf-8 -*-
"""
Gün ekseni ölçümleri — hafta günü yoğunlaşması ve sınav günü kirliliği (2026-12-31)
===================================================================================
Bu betik, gün tarafında alınan kararların dayandığı dört ölçümü üretir. Hepsi daha önce
sohbette koşulmuştu; `/olcum` kuralı gereği ("tezde geçecek her sayı bir betikten, numaralı
bir tablo olarak") buraya taşındı. K1/K6/F4'ün aynı borcu.

NİÇİN GÜN EKSENİ AYRI BİR ÖLÇÜM. Saat ekseninde öğrencinin BEYANI var (anket Soru 6'nın saat
sorusu); gün ekseninde 2026-12-31'e kadar **hiç beyan yoktu** — anket yalnızca KAÇ gün
soruyordu, *hangi* günler sorusunu tamamen sistem yanıtlıyordu. Bu betik o sistemin ne kadar
şey bildiğini ölçer.

ÜRETTİĞİ DÖRT TABLO

  TABLO 1 · Hafta günü yoğunlaşması — davranış "hangi gün" sorusuna ne kadar cevap veriyor?
            (saat ekseninde F1'in karşılığı: modal dilim etkinliğin %48'ini kapsıyordu)
  TABLO 2 · Sınav günü kirliliği — sınav öncesi fazlarında etkinliğin ne kadarı sınav
            GÜNLERİNDE ve çıkarılınca gün dağılımı nasıl değişiyor?
  TABLO 3 · Popülasyon gün sıralaması — sınav günleri dâhil ↔ hariç. TABLO 2'nin sonucunun
            doğrudan çıktıya yansıması.
  TABLO 4 · Bireysel/popülasyon payı, liste sırası bazında — `gun_tahmini_gecmisi`'nden.

TABLO 3 VE 4 ARTIK TEK SÜRÜM GÖSTERİR (2026-12-31). İkisi de `hesap_surumu`'nü yan yana
koymak üzere yazılmıştı:
    sürüm 1 = sınav günleri dâhil, yalnızca materyal
    sürüm 2 = sınav günleri hariç, yalnızca materyal
    sürüm 3 = sınav günleri hariç, materyal + sınav olayı
    sürüm 4 = + sınav öncesi pencere 14 gün, KISISEL_GUN_SAYISI her fazda 4 (2027-01-01, Z24)
31 Aralık'ta sürüm 1 ve 2 silindi (yalnızca 3 üzerinden gidiliyor; tablo 850 MB → 176 MB) ve
karşılaştırma silinmeden önce donduruldu:
`arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md`. Tablodan yeniden üretilemez.

YÖNTEMİN ADI (tezde böyle anılacak)
-----------------------------------
**Betimsel oran analizi, şans düzeyine göre okunan yoğunlaşma ölçüsü.** Çıkarımsal test YOK.

  TABLO 1 — yoğunlaşma: öğrenci başına gün dağılımının sıralanıp tepeden toplanması
      top-k payı(ö) = ( Σ_{i<=k} sıralı_azalan(sayım_ö) ) / Σ sayım_ö
      ŞANS DÜZEYİ tekdüze dağılımda k/7 (top-1 = %14,3, top-3 = %42,9). Çıplak yüzde
      yanıltır; oran bu tabana GÖRE okunur. "Yoğunlaşmış öğrenci" = top-1 payı >= 0,60.
  TABLO 2 — kirlilik payı: pay(faz) = sınav GÜNLERİNE düşen olay / o fazın tüm olayı
  TABLO 3 — üretimin yazdığı sıralamanın OKUNMASI (yeniden hesap değil)
  TABLO 4 — yontem kolonunun sıra bazında dağılımı (sayım)

SEÇİM ÖLÇÜTÜ YOK: bu betik bir sabit üretmez, bir iddiayı ölçer. `gerekce/` klasörünün tanımı
budur (bkz. OKUBENI).

NE DEĞİL: top-k payı bir entropi ya da Gini ölçüsü değildir — sıralı kümülatif paydır.
Entropi tercih edilmedi çünkü karar "kaç gün kişiselleştirilsin" sorusudur ve top-k doğrudan
o kararın birimidir.

SINIRLILIK — BİRİM TANIMI. Gün ekseninde birim = ayrı bir (öğrenci, GÜN) çiftidir; saat
ekseninin (öğrenci, gün, DİLİM) biriminden farklı. Aynı gün iki dilimde giren öğrenci gün
ekseninde BİR birim üretir. İki eksenin birim sayıları bu yüzden doğrudan karşılaştırılamaz.

KULLANIM
    docker compose exec python python gerekce/gun_ekseni.py --yil 2024 --donem 2
"""

from __future__ import annotations

import argparse
import csv
import sys

import numpy as np
import pandas as pd

# KLASÖR AYRIMI (2026-12-31): bu betik `python/gerekce/` altında, `_ortak.py` ise
# `python/kalibrasyon/` altında. İkisi ayrı klasörde çünkü ayrı TÜRDEN işler:
# kalibrasyon bir SABİT üretir ve koda elle taşınır; gerekçelendirme yalnızca TABLO üretir
# ve koda hiçbir şey taşımaz.
#
# BAĞIMLILIK YÖNÜ gerekce → kalibrasyon. `_ortak.py` kopyalanmadı: iki kopya bu projede üç kez
# sapmıştır (CLAUDE.md). Köke taşınmadı çünkü kullanıcılarının çoğu kalibrasyon tarafında ve
# kök zaten üretim betikleriyle dolu — oraya koymak kalibrasyon yardımcısını üretim
# dosyalarının arasına karıştırırdı.
import pathlib

_KOK = pathlib.Path(__file__).resolve().parent.parent
sys.path.insert(0, str(_KOK / "kalibrasyon"))
sys.path.insert(0, str(_KOK))

import _ortak                                            # noqa: E402
from _ortak import pipeline, vir, yuzde                  # noqa: E402

from db import get_connection, get_engine                # noqa: E402

# SÜRÜM NUMARASI ÜRETİMDEN OKUNUR, ELLE YAZILMAZ (2027-01-01): çıktıda "sürüm 3" diye sabit
# yazılıydı ve Z24 ile üretim 4'e geçince sapmıştı.
import importlib.util as _ilu                            # noqa: E402
_sp = _ilu.spec_from_file_location("gun_modeli", _KOK / "mesaj_zamanlamasi_gun_hibrit.py")
_gm = _ilu.module_from_spec(_sp)
_sp.loader.exec_module(_gm)
gun_surumu = _gm.HESAP_SURUMU

# PHP `MessageDispatchScheduler::GUN_ADLARI` ve Python gün modeliyle AYNI sıra: 0 = Pazartesi
# (`pandas.dt.dayofweek` ile birebir). Tek harf sapması tüm tabloları sessizce kaydırır.
GUN_ADLARI = ['Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar']

# TABLO 1'in iki eşiği. Niçin iki: tek eşik, sonucun eşik seçimine ne kadar duyarlı olduğunu
# gizler. `dilim_esigi.py`/`dilim_kayma.py`'deki aynı disiplin (MIN_YARI 10 ↔ 5).
YOGUNLASMA_ESIKLERI = (10, 20)

# "Yoğunlaşmış öğrenci" ölçütü — beyan edilmiş, veriden türetilmemiş. Saat ekseninde de aynı
# eşik kullanıldı (F1: modal dilim >= %60 olan öğrenci oranı), karşılaştırılabilirlik için.
YOGUN_ESIGI = 0.60


def olaylari_hazirla(engine, yil, donem, sinav_gunleri_haric):
    """Olay günlüğü + FAZ + hafta günü. `sinav_gunleri_haric=True` ise sınav GÜNLERİ düşer.

    MATERYAL + SINAV BİRLEŞİK (2026-12-31'den beri) — üretimi TAKİP EDİYOR.

    PENCERE 14 GÜN (2027-01-01, Z24): faz ataması `TAKVIM_KAYITLARI`'ndan gelir ve artık
    `sinav_oncesi_pencere_gun = 14`. TABLO 2'nin payları bu yüzden 2026-12-31'dekinden
    DÜŞÜK görünür — pay düştüğü için değil, PAYDA (fazın kendisi) iki katına çıktığı için.

    Bu betik ilk yazıldığında yalnızca `materyal_erisim_log` kullanıyordu, çünkü gün modeli de
    öyle yapıyordu. O gün gün modeli `mat_sin_birlestir()`'e geçirildi (gerekçe: yardımcının
    kendi docblock'u onun "zamanlama modeli için" yazıldığını söylüyor; tetikleyicileri besleyen
    `ogrenci_erisim_ozeti.py` ve dilim modeli öteden beri birleştiriyor; `KARARLAR.md`'de aksine
    karar yok) ve betik de onu izliyor.

    İLKE: ölçüm, üretimin gerçekte ne gördüğünü ölçmeli. Betik üretimden ayrı bir olay kümesine
    bakarsa, ürettiği tablolar başka bir sistemin tablosu olur.

    ETKİSİ ÖLÇÜLDÜ VE KÜÇÜK: sınav olaylarının hafta günü dağılımı materyal erişiminkiyle
    neredeyse aynı (en büyük fark 1,6 puan; sınav olayları birleşik kümenin %9,2'si).
    """
    takvim = pipeline.TAKVIM_KAYITLARI.get((yil, donem))
    if takvim is None:
        raise SystemExit(f"({yil}, {donem}) için TAKVIM_KAYITLARI'nda kayıt yok — FAZ atanamaz.")

    mat, sin, _dem = pipeline.veriyi_yukle(engine, yil=yil, donem=donem)
    olay = pipeline.mat_sin_birlestir(mat, sin)
    ol = pipeline.oznitelik_olustur(olay, takvim, sinav_gunlerini_haric_tut=sinav_gunleri_haric)
    ol = ol.copy()
    ol['hafta_gunu'] = ol['islem_zamani'].dt.dayofweek
    ol['gun_ad'] = ol['hafta_gunu'].map(lambda i: GUN_ADLARI[i])
    ol['gun'] = ol['islem_zamani'].dt.normalize()
    ol['sinav_gunu'] = takvim.sinav_gunu_mu(ol['islem_zamani'])
    return ol, takvim


# =====================================================================
# TABLO 1 — HAFTA GÜNÜ YOĞUNLAŞMASI
# =====================================================================

def tablo1_yogunlasma(olaylar):
    """Öğrencinin etkinliği hafta günlerine ne kadar yoğunlaşıyor?

    Saat ekseninde F1'in karşılığı. Oradaki soru "modal DİLİM etkinliğin yüzde kaçını kapsıyor"
    idi (cevap: %48, şans %25); buradaki "en sık GÜN yüzde kaçını kapsıyor" (şans %14,3 = 1/7).

    ŞANS DÜZEYİ: tekdüze dağılımda top-1 = 1/7 = %14,3, top-3 = 3/7 = %42,9. Yoğunlaşma
    oranı bu tabana GÖRE okunmalı; çıplak yüzde yanıltır (top-3 %62,9 kulağa yüksek gelir
    ama 3/7 zaten %42,9'dur).

    Yalnızca `normal_hafta` — sınav fazlarının kendi gün deseni var (TABLO 2/3).
    """
    nh = olaylar[olaylar.FAZ == 'normal_hafta']
    # Birim = ayrı (öğrenci, gün) çifti. Olay sayısı DEĞİL: günde 40 kez giren öğrenci bir
    # birim üretir, yoksa yoğunlaşma tıklama sayısını ölçerdi.
    b = nh.drop_duplicates(['ogrenci_no', 'gun'])[['ogrenci_no', 'hafta_gunu']]

    satirlar = []
    for esik in YOGUNLASMA_ESIKLERI:
        say = b.groupby('ogrenci_no').size()
        uygun = say[say >= esik].index
        alt = b[b.ogrenci_no.isin(uygun)]
        if alt.empty:
            continue

        g = alt.groupby(['ogrenci_no', 'hafta_gunu']).size().unstack(fill_value=0)
        tp = np.sort(g.values, axis=1)[:, ::-1]
        toplam = tp.sum(1)
        top1 = tp[:, 0] / toplam
        top3 = tp[:, :3].sum(1) / toplam

        satirlar.append({
            'esik': esik, 'ogrenci': len(uygun),
            'top1': float(top1.mean()), 'top3': float(top3.mean()),
            'yogun_top3': float((top3 >= YOGUN_ESIGI).mean()),
        })

    return pd.DataFrame(satirlar), len(b), b['ogrenci_no'].nunique()


# =====================================================================
# TABLO 2 — SINAV GÜNÜ KİRLİLİĞİ
# =====================================================================

def tablo2_sinav_kirliligi(olaylar_dahil):
    """Sınav öncesi fazlarında etkinliğin ne kadarı sınav GÜNLERİNDE, ve çıkarılınca gün
    dağılımı nasıl değişiyor?

    NİÇİN ÖNEMLİ: `Phase::SinavGunu` gereği o günlerde HİÇBİR proaktif mesaj gitmiyor, yani
    o günler gönderim gününü bilgilendirmemeli — sıralama asla gönderim yapılmayacak
    günlerden besleniyordu.

    SİSTEMATİK, RASTGELE DEĞİL: 2024/2'de dört sınav gününün HEPSİ Cumartesi/Pazar. Saat
    ekseninde kirlilik dilimi kaydırıyordu; burada haftanın GÜNÜNDE sistematik bir sapma var.

    NASIL HESAPLANDI (pay):
        pay(faz) = sınav GÜNLERİNE düşen olay / o fazın tüm olayı
    Birim = tek bir olay satırı (öğrenci-olay), öğrenci-gün değil. Faz ataması
    `pipeline.oznitelik_olustur()`'dan gelir ve sınav gününün KENDİSİ "sınav öncesi"
    penceresinin içindedir (`faz_ata()`); pencere 2024/2'de 7 gün. "Sınav günü"
    `takvim.sinav_gunu_mu()` ile işaretlenir — sınav GÜNÜ, sınav OLAYI değil.

    PAY İKİ KÜMEDE DE BASILIR — bu bir tarih kazası değil, gereklilik (2026-12-31):
      * materyal + sınav olayı = **üretimin gördüğü küme** (gün modeli, güncel sürüm) → TEZDE GEÇECEK
      * yalnız materyal                                                        → karşılaştırma
    İkisi aynı gün sırayla üretimdeydi ve iki ayrı sayı verdi (%26,6/%27,7 ↔ %27,2/%28,6);
    hangi sayının nereden geldiği kayıtlarda bir kez karıştı. Betik artık ikisini de basıyor ki
    bir daha karışmasın.
    """
    satirlar, dagilimlar = [], {}

    for faz in ('ara_sinav_oncesi', 'final_oncesi'):
        f = olaylar_dahil[olaylar_dahil.FAZ == faz]
        if f.empty:
            continue

        # `etkinlik_tipi` `mat_sin_birlestir()`'den gelir ('materyal' / 'sinav').
        yalniz_mat = f[f.etkinlik_tipi == 'materyal'] if 'etkinlik_tipi' in f.columns else f
        satirlar.append({
            'faz': faz, 'olay': len(f),
            'sinav_gunu_olay': int(f.sinav_gunu.sum()),
            'pay': float(f.sinav_gunu.mean()),
            'olay_mat': len(yalniz_mat),
            'pay_mat': float(yalniz_mat.sinav_gunu.mean()) if len(yalniz_mat) else float('nan'),
        })

        a = f.gun_ad.value_counts(normalize=True)
        b = f[~f.sinav_gunu].gun_ad.value_counts(normalize=True)
        k = pd.DataFrame({'dahil': a, 'haric': b}).reindex(GUN_ADLARI).fillna(0.0)
        k['fark'] = k.dahil - k.haric
        dagilimlar[faz] = k

    return pd.DataFrame(satirlar), dagilimlar


# =====================================================================
# TABLO 3 — POPÜLASYON GÜN SIRALAMASI
# =====================================================================

def tablo3_populasyon_siralamasi(conn, yil, donem):
    """Popülasyonun top-7 gün sıralaması — ÜRETİMİN KENDİ ÇIKTISINDAN okunur.

    2026-12-31 DÜZELTMESİ: bu tablo önce sıralamayı ham (öğrenci, gün) birimlerinden YENİDEN
    HESAPLIYORDU ve "üretim çıktısı" diye sunuluyordu. Yanlıştı: gün modeli sıralamayı önce
    öğrenci başına top-N çıkarıp sonra toplayarak kuruyor, ham birim sayımıyla aynı sonucu
    vermiyor — 2. ve 3. sıralar uyuşmuyordu (ham: Cumartesi·Pazar·Cuma, üretim:
    Cumartesi·Cuma·Pazar). Artık `gun_tahmini_gecmisi`'nin `secenek_a_fallback` satırları
    okunuyor, yani modelin GERÇEKTEN yazdığı sıra.

    Bu sıralama öğrencilerin %57,3'ü için olduğu gibi kullanılıyor (bireysel sırası
    olmayanlar) ve kalan herkes için 4.-7. sıraları ondan dolduruluyor.

    SÜRÜM KARŞILAŞTIRMASI 2026-12-31'DE DONDURULDU. Bu tablo iki `hesap_surumu`'nü yan yana
    gösterecek biçimde yazılmıştı (1 = sınav günleri dâhil · 2 = hariç · 3 = + sınav olayı).
    O gün sürüm 1 ve 2'nin satırları SİLİNDİ (kullanıcı kararı: "sadece sürüm 3 üzerinden
    gideceğiz"; tablo 850 MB → 176 MB). Betik artık tek sürüm gösterir — düşmez, yalnızca
    karşılaştırma satırı kalmaz.

    Karşılaştırmanın kendisi silinmeden ÖNCE donduruldu ve tablodan YENİDEN ÜRETİLEMEZ:
    `arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md` — üç sürümün faz bazında tam
    gün sıralaması (1→2'de Cumartesi 1.→7.), bireysel satır payı (%16,9 → %14,4 → %14,8) ve
    sıra bazında ham özet. Yeni bir yöntem değişikliği (sürüm 4) olursa karşılaştırma
    kendiliğinden geri gelir; o yüzden kod sadeleştirilmedi.
    """
    with conn.cursor() as cursor:
        cursor.execute(
            """SELECT DISTINCT hesap_surumu, faz, gun_sira, tahmini_gun
                 FROM gun_tahmini_gecmisi
                WHERE yil = %s AND donem = %s AND yontem = 'secenek_a_fallback'
             ORDER BY hesap_surumu, faz, gun_sira""",
            (yil, donem))
        satirlar = cursor.fetchall()

    if not satirlar:
        return pd.DataFrame()

    df = pd.DataFrame(satirlar)
    out = []
    for (surum, faz), grup in df.groupby(['hesap_surumu', 'faz'], sort=False):
        out.append({
            'hesap_surumu': int(surum), 'faz': faz,
            'sira': list(grup.sort_values('gun_sira')['tahmini_gun']),
        })
    return pd.DataFrame(out)


# =====================================================================
# TABLO 4 — BİREYSEL/POPÜLASYON PAYI, SIRA BAZINDA
# =====================================================================

def tablo4_sira_bazinda_kaynak(conn, yil, donem):
    """`gun_tahmini_gecmisi`'nden: her liste sırasında satırların kaçı BİREYSEL?

    TASARIM GEREĞİ 4.–7. SIRALAR HİÇ BİREYSEL DEĞİLDİR: `KISISEL_GUN_SAYISI` normal haftada 3,
    sınav fazlarında 4; ötesi HER ZAMAN popülasyondan tamamlanıyor. Betiğin kendi notu, 4.–7.
    günü bireysel veriden sıralamanın popülasyon tabanını hiçbir n'de geçemediğini söylüyor
    (`kalibrasyon/gun_esik.py`, top_n=7).

    SÜRÜM KARŞILAŞTIRMASI ARTIK BOŞ ÇIKAR (2026-12-31). Aşağıdaki faz bazlı özet ve sıra
    kırılımı birden çok `hesap_surumu`'nü yan yana göstermek için yazılmıştı — sürüm kolonunun
    (tuzak T1) beklenmedik bir yan faydasıydı. Sürüm 1 ve 2 o gün silindi; karşılaştırma
    `arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md`'de dondurulmuş hâlde duruyor
    ve bu tablodan yeniden üretilemez. Bkz. {@see tablo3_populasyon_siralamasi}.
    """
    with conn.cursor() as cursor:
        cursor.execute(
            """SELECT hesap_surumu, faz, gun_sira,
                      SUM(yontem = 'secenek_b_bireysel')                   AS bireysel,
                      SUM(yontem = 'secenek_b_populasyonla_tamamlanmis')   AS tamamlanmis,
                      SUM(yontem = 'secenek_a_fallback')                   AS populasyon,
                      COUNT(*)                                             AS toplam
                 FROM gun_tahmini_gecmisi
                WHERE yil = %s AND donem = %s
             GROUP BY hesap_surumu, faz, gun_sira
             ORDER BY hesap_surumu, faz, gun_sira""",
            (yil, donem))
        satirlar = cursor.fetchall()

    if not satirlar:
        return pd.DataFrame()

    df = pd.DataFrame(satirlar)
    for k in ('bireysel', 'tamamlanmis', 'populasyon', 'toplam'):
        df[k] = df[k].astype(int)
    df['bireysel_pay'] = df['bireysel'] / df['toplam']
    return df


# =====================================================================

def main():
    ap = argparse.ArgumentParser(
        description="Gün ekseni ölçümleri — yoğunlaşma, sınav günü kirliliği, sıralama, kaynak payı")
    ap.add_argument("--yil", type=int, default=2024,
                    help="akademik yılın BAŞLANGIÇ yılı — ÖNKOŞUL: o dönem için "
                         "pipeline.TAKVIM_KAYITLARI'nda takvim kaydı OLMALI, yoksa FAZ atanamaz")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--csv", dest="csv_yolu", default=None)
    a = ap.parse_args()

    _ortak.sentetik_donem_uyarisi(a.yil, a.donem)
    engine = get_engine()

    print(f"Veri yükleniyor ({a.yil}/{a.donem})... [gün modeli gibi: materyal + sınav birleşik]")
    dahil, takvim = olaylari_hazirla(engine, a.yil, a.donem, sinav_gunleri_haric=False)
    haric, _ = olaylari_hazirla(engine, a.yil, a.donem, sinav_gunleri_haric=True)

    print(f"\nSınav günleri: {takvim.ara_sinav_baslangic.date()}/{takvim.ara_sinav_bitis.date()} "
          f"ve {takvim.final_baslangic.date()}/{takvim.final_bitis.date()}")
    sg = dahil[dahil.sinav_gunu].gun_ad.unique()
    print(f"Sınav günlerinin HAFTA GÜNLERİ: {', '.join(sorted(set(sg), key=GUN_ADLARI.index))}")

    # ---------------- TABLO 1 ----------------
    print("\n" + "=" * 78)
    print("TABLO 1 — Hafta günü yoğunlaşması (normal_hafta, sınav günleri hariç)")
    print("=" * 78)
    t1, birim_sayisi, ogrenci_sayisi = tablo1_yogunlasma(haric)
    print(f"  Gün-birimi: {vir(birim_sayisi, 0)} · öğrenci: {vir(ogrenci_sayisi, 0)}\n")
    if t1.empty:
        print("  Yeterli veri yok.")
    else:
        g1 = pd.DataFrame({
            "asgari birim": t1["esik"], "öğrenci": t1["ogrenci"].map(lambda v: vir(v, 0)),
            "en sık 1 gün": t1["top1"].map(yuzde), "en sık 3 gün": t1["top3"].map(yuzde),
            f"top-3 >= %{int(YOGUN_ESIGI * 100)}": t1["yogun_top3"].map(yuzde),
        })
        print(g1.to_string(index=False))
        print("\n  ŞANS DÜZEYİ: en sık 1 gün %14,3 (1/7) · en sık 3 gün %42,9 (3/7).")
        print("  Yoğunlaşma bu tabana GÖRE okunmalı — çıplak yüzde yanıltır.")

    # ---------------- TABLO 2 ----------------
    print("\n" + "=" * 78)
    print("TABLO 2 — Sınav günü kirliliği (sınav öncesi fazları)")
    print("=" * 78)
    t2, dagilimlar = tablo2_sinav_kirliligi(dahil)
    if t2.empty:
        print("  Sınav öncesi fazında veri yok.")
    else:
        g2 = pd.DataFrame({
            "faz": t2["faz"], "olay": t2["olay"].map(lambda v: vir(v, 0)),
            "sınav günü olayı": t2["sinav_gunu_olay"].map(lambda v: vir(v, 0)),
            "pay (ÜRETİM: mat+sınav)": t2["pay"].map(yuzde),
            "olay (yalnız mat)": t2["olay_mat"].map(lambda v: vir(v, 0)),
            "pay (yalnız mat)": t2["pay_mat"].map(yuzde),
        })
        print(g2.to_string(index=False))
        print("\n  PAY = sınav GÜNLERİNE düşen olay / o fazın tüm olayı. Birim tek olay satırı.")
        print(f"  TEZDE GEÇECEK SÜTUN 'ÜRETİM: mat+sınav'tır — gün modeli (sürüm "
              f"{gun_surumu}) o kümeyi")
        print("  görüyor. 'Yalnız mat' sütunu, model birleştirmeye geçmeden önceki rakamdır ve")
        print("  yalnızca karşılaştırma içindir (2026-12-31'de kayıtlarda bir kez karıştı).")
        print("  Aşağıdaki gün dağılımı ÜRETİM kümesinden hesaplanır.")

        for faz, k in dagilimlar.items():
            print(f"\n  --- {faz}: gün dağılımı")
            gg = pd.DataFrame({
                "gün": k.index, "dahil": k["dahil"].map(yuzde), "hariç": k["haric"].map(yuzde),
                "fark": k["fark"].map(lambda v: f"{v * 100:+.1f} puan"),
            })
            print(gg.to_string(index=False))

    # ---------------- TABLO 3 ----------------
    print("\n" + "=" * 78)
    print("TABLO 3 — Popülasyon gün sıralaması (gun_tahmini_gecmisi'nden)")
    print("=" * 78)
    with get_connection() as conn:
        t3 = tablo3_populasyon_siralamasi(conn, a.yil, a.donem)

    if t3.empty:
        print("  gun_tahmini_gecmisi'nde kayıt yok (önce mesaj_zamanlamasi_gun_hibrit.py koşmalı).")
    else:
        for faz in ('normal_hafta', 'ara_sinav_oncesi', 'final_oncesi'):
            alt = {int(r.hesap_surumu): r.sira for r in t3[t3.faz == faz].itertuples(index=False)}
            if not alt:
                continue
            degisti = "  <-- DEĞİŞTİ" if len(set(map(tuple, alt.values()))) > 1 else ""
            print(f"\n  {faz}{degisti}")
            for surum in sorted(alt):
                etiket = {1: "sg dâhil", 2: "yalnız mat", 3: "mat+sınav",
                          4: "+pencere 14"}.get(surum, str(surum))
                print(f"    sürüm {surum} ({etiket:<5}): {' · '.join(alt[surum])}")
        print("\n  Bu sıralama ÜRETİMİN KENDİ ÇIKTISIDIR (modelin yazdığı satırlar, yeniden")
        print("  hesap değil): öğrencilerin %57,3'ü için olduğu gibi kullanılıyor, kalan")
        print("  herkes için 4.-7. sıralar ondan dolduruluyor.")
        if 1 == t3["hesap_surumu"].nunique():
            print("\n  TEK SÜRÜM: sürüm karşılaştırması 2026-12-31'de donduruldu "
                  "(sürüm 1-2 silindi) —")
            print("  bkz. arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md")

    # ---------------- TABLO 4 ----------------
    print("\n" + "=" * 78)
    print("TABLO 4 — Bireysel/popülasyon payı, liste sırası bazında")
    print("=" * 78)
    with get_connection() as conn:
        t4 = tablo4_sira_bazinda_kaynak(conn, a.yil, a.donem)

    if t4.empty:
        print("  gun_tahmini_gecmisi'nde bu dönem için kayıt yok "
              "(önce mesaj_zamanlamasi_gun_hibrit.py koşmalı).")
    else:
        # ÖNCE FAZ BAZINDA ÖZET — sürüm farkı yalnızca burada görünür.
        #
        # NİÇİN: sınav günleri TANIM GEREĞİ yalnızca sınav fazlarında (`faz_ata()` o aralıkları
        # "sınav öncesi" penceresinin içine koyuyor), dolayısıyla `normal_hafta` iki sürümde de
        # BİREBİR AYNI. Yalnızca normal_hafta gösterilirse "hiçbir şey değişmemiş" izlenimi
        # doğar — oysa sınav fazlarında bireysel pay düşmüştür (daha az öğrenci
        # GUN_MIN_FAZ_GOZLEM_ESIGI eşiğini geçiyor).
        ozet = (t4.groupby(['hesap_surumu', 'faz'])[['bireysel', 'toplam']].sum().reset_index())
        ozet['pay'] = ozet['bireysel'] / ozet['toplam']
        gz = ozet.pivot(index='faz', columns='hesap_surumu', values='pay')
        gz.columns = [f"sürüm {c}" for c in gz.columns]
        print("\n  Faz bazında BİREYSEL satır payı (1: sg dâhil · 2: yalnız materyal · 3: mat+sınav):")
        print(gz.map(yuzde).to_string())
        if 'sürüm 1' in gz.columns and 'sürüm 2' in gz.columns:
            f12 = (gz['sürüm 2'] - gz['sürüm 1']) * 100
            print("\n  1 → 2 (sınav GÜNLERİ çıkarıldı): "
                  + " · ".join(f"{i} {v:+.1f}" for i, v in f12.items()))
            print("  normal_hafta'nın DEĞİŞMEMESİ beklenen: sınav günleri o fazda yok.")
        if 'sürüm 2' in gz.columns and 'sürüm 3' in gz.columns:
            f23 = (gz['sürüm 3'] - gz['sürüm 2']) * 100
            print("\n  2 → 3 (sınav OLAYLARI eklendi): "
                  + " · ".join(f"{i} {v:+.1f}" for i, v in f23.items()))
            print("  Artış beklenen: daha çok öğrenci GUN_MIN_FAZ_GOZLEM_ESIGI eşiğini geçiyor.")

        if 1 == t4["hesap_surumu"].nunique():
            print("\n  TEK SÜRÜM: sürüm karşılaştırması 2026-12-31'de donduruldu "
                  "(sürüm 1-2 silindi) —")
            print("  bkz. arsiv/gun_tahmini_gecmisi-surum-karsilastirmasi-20261231.md")

        for surum in sorted(t4["hesap_surumu"].unique()):
            etiket = {1: "sınav günü DÂHİL, materyal", 2: "sınav günü hariç, materyal",
                      3: "sınav günü hariç, materyal+sınav",
                      4: "+ sınav öncesi pencere 14 gün, kişisel gün 4"}.get(surum, "?")
            print(f"\n  --- hesap_surumu = {surum} ({etiket}) · normal_hafta, sıra bazında")
            alt = t4[(t4.hesap_surumu == surum) & (t4.faz == 'normal_hafta')]
            g4 = pd.DataFrame({
                "sıra": alt["gun_sira"],
                "bireysel": alt["bireysel"].map(lambda v: vir(v, 0)),
                "tamamlanmış": alt["tamamlanmis"].map(lambda v: vir(v, 0)),
                "popülasyon": alt["populasyon"].map(lambda v: vir(v, 0)),
                "bireysel payı": alt["bireysel_pay"].map(yuzde),
            })
            print(g4.to_string(index=False))
        print("\n  4.-7. SIRALAR TASARIM GEREĞİ %0 BİREYSEL: KISISEL_GUN_SAYISI normal haftada 3,")
        print("  ötesi her zaman popülasyondan tamamlanıyor. Bireysel veriden 7'yi sıralamak")
        print("  DENENDİ (kalibrasyon/gun_esik.py, top_n=7) ve popülasyon tabanını hiçbir n'de geçemedi.")

    # ---------------- CSV ----------------
    # DOSYA ADI DÖNEMİ İÇERİR (2026-12-31 düzeltmesi): önce sabit `gun_ekseni.csv` idi ve
    # ikinci bir dönem koşulduğunda ilkinin ÜSTÜNE YAZIYORDU. Dönem karşılaştırması
    # (`method.md` §3 taşınabilirlik) tam olarak iki dönemin yan yana durmasını gerektiriyor;
    # sessizce silinen bir çıktı o karşılaştırmayı imkânsız kılardı.
    hedef = (_ortak.rapor_dizini(__file__) / f"gun_ekseni_{a.yil}_{a.donem}.csv") if not a.csv_yolu \
        else __import__("pathlib").Path(a.csv_yolu)
    hedef.parent.mkdir(parents=True, exist_ok=True)
    with hedef.open("w", encoding="utf-8", newline="") as f:
        y = csv.writer(f)
        y.writerow(["tablo", "anahtar", "sutun", "deger"])
        for r in t1.itertuples(index=False):
            for s in ("ogrenci", "top1", "top3", "yogun_top3"):
                y.writerow(["TABLO 1", f"esik={r.esik}", s, getattr(r, s)])
        for r in t2.itertuples(index=False):
            for s in ("olay", "sinav_gunu_olay", "pay", "olay_mat", "pay_mat"):
                y.writerow(["TABLO 2", r.faz, s, getattr(r, s)])
        for faz, k in dagilimlar.items():
            for gun, sat in k.iterrows():
                for s in ("dahil", "haric", "fark"):
                    y.writerow(["TABLO 2 dağılım", f"{faz}/{gun}", s, sat[s]])
        for r in t3.itertuples(index=False):
            y.writerow(["TABLO 3", f"s{r.hesap_surumu}/{r.faz}", "sira", " · ".join(r.sira)])
        if not t4.empty:
            for r in t4.itertuples(index=False):
                y.writerow(["TABLO 4", f"s{r.hesap_surumu}/{r.faz}/{r.gun_sira}",
                            "bireysel_pay", r.bireysel_pay])
        y.writerow(["META", "donem", "yil_donem", f"{a.yil}/{a.donem}"])
        y.writerow(["META", "parametre", "yogun_esigi", YOGUN_ESIGI])
    print(f"\nCSV yazıldı: {hedef}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
