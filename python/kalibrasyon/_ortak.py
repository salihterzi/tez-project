# -*- coding: utf-8 -*-
"""Eşik türetme betiklerinin ortak iskeleti (2026-12-29).

NİYE ORTAK MODÜL: günlük erişim matrisi, dönem başlangıcı ve hafta numaralandırması
`t3_dusus_orani.py` ve `t4_kohort_orani.py`'de birden geçiyor. İkisine ayrı ayrı
yazılsaydı biri değiştiğinde diğeri SESSİZCE saparcdı — bu projede elle kopyalanan
değerlerin kaynağından sapması üç kez yaşandı (bkz. `python/olcum_ortak.py`'nin aynı
gerekçesi). Üretim semantiğini taşıyan her şey BURADA tek kopya tutulur.

`olcum_ortak.py`'den FARKI: o, dönem İÇİ ölçüm hattının (`make olcum`) iskeleti ve pilot
dönemine bakar. Bu modül GEÇMİŞ dönem verisiyle eşik kalibrasyonu yapan betikler içindir;
ikisi farklı dönemlere, farklı tablolara ve farklı çıktı dizinlerine bakar.
"""

from __future__ import annotations

import datetime as dt
import importlib.util
import pathlib
import sys

import numpy as np
import pandas as pd

PYTHON_KOKU = pathlib.Path(__file__).resolve().parent.parent
if str(PYTHON_KOKU) not in sys.path:
    sys.path.insert(0, str(PYTHON_KOKU))

_spec = importlib.util.spec_from_file_location(
    "mesaj_zamanlamasi_pipeline_v2", PYTHON_KOKU / "mesaj_zamanlamasi_pipeline-v2.py")
pipeline = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(pipeline)

VAR_DIZINI = PYTHON_KOKU / "var"


def tez_metni_yaz(betik_dosyasi: str, dosya_adi: str, baslik: str,
                  paragraflar: list[str], *, bas: bool = True) -> pathlib.Path:
    """Betiğin ÖLÇTÜĞÜ sayılardan üretilmiş tez paragraflarını hem ekrana basar hem
    `raporlar/<dosya_adi>.md` olarak yazar (2027-01-01, kullanıcı isteği:
    *"betik çalıştığında sonucu cümleye de dökebilir miyiz"*).

    NİÇİN BETİK ÜRETİYOR, ELLE YAZILMIYOR: bu projede elle taşınan sayı dört kez kaynağından
    saptı (CLAUDE.md; ayrıca 2026-12-31'de sınav günü payı iki farklı kümeden iki farklı sayı
    olarak dolaşıma girdi). Cümle, ölçümün yanında değil ÖLÇÜMDEN üretilirse sapamaz —
    betik yeniden koşulduğunda cümle de kendiliğinden güncellenir.

    `paragraflar` f-string ile kurulmalı, yani sayılar çağıranın kendi değişkenlerinden
    gelmeli. Sabit metin gömülürse bu yardımcının bütün anlamı kalkar.

    ÜSLUP: tez metni TDK + APA-7 esaslıdır (CLAUDE.md) ve "dürtme/nudge" ASLA kullanılmaz;
    "yönlendirme mesajı" kullanılır. Paragraflar üçüncü tekil ve edilgen kurulur.
    """
    d = rapor_dizini(betik_dosyasi)
    yol = d / f"{dosya_adi}.md"
    betik = pathlib.Path(betik_dosyasi).name
    govde = (
        f"# {baslik}\n\n"
        f"> **Bu dosya ELLE YAZILMADI.** `{betik}` koşulduğunda ölçtüğü sayılardan üretilir;\n"
        f"> betik yeniden koşulunca bu metin de güncellenir. Elle düzenlenmemelidir —\n"
        f"> düzeltme gerekiyorsa betikteki paragraf şablonu düzeltilmelidir.\n>\n"
        f"> Üretim tarihi: {dt.date.today().isoformat()} · Üretici: `{betik}`\n\n"
        + "\n\n".join(paragraflar) + "\n"
    )
    yol.write_text(govde, encoding="utf-8")

    if bas:
        print("\n" + "=" * 78)
        print("TEZE YAZILACAK METİN (bu betiğin ölçtüğü sayılardan üretildi)")
        print("=" * 78)
        for par in paragraflar:
            print()
            for satir in par.split("\n"):
                print("  " + satir)
        print(f"\n  Dosya: {yol}")
    return yol


def rapor_dizini(betik_dosyasi: str) -> pathlib.Path:
    """Betiğin KENDİ klasöründeki `raporlar/` dizini — yoksa oluşturur.

    2026-12-31, kullanıcı kararı: *"kalibrasyon ve gerekçe raporları da kendi klasörlerinde
    olmalı."* Önceden hepsi `python/var/` altına yığılıyordu; orası cron loglarını, ölçüm
    hattı çıktılarını ve simülasyon JSON'unu da tutuyor, yani hangi dosyanın hangi betikten
    çıktığı dizinden okunamıyordu.

    YOL BETİĞİN KENDİSİNDEN TÜRETİLİR (`__file__` geçilir), sabit yazılmaz: betik bir klasörden
    diğerine taşındığında (bu projede iki kez oldu — `kohort_n_esik.py` kalibrasyon → gerekçe)
    çıktı dizini kendiliğinden onunla gider. Elle yazılmış yol sapardı.

    `python/var/`'ın AKSİNE bu dizinler **gitignore'da DEĞİLDİR.** Gerekçe: dosyalar küçük
    (hepsi < 7 KB) ve tezde geçecek tabloları taşıyor; dahası `t4_*.csv`, üreticisi KAYBOLMUŞ
    bir betiğin tek kalan çıktısıdır (`method.md` §7.2). Bu projede izlenmeyen dosyalar
    kayboluyor (CLAUDE.md).
    """
    d = pathlib.Path(betik_dosyasi).resolve().parent / "raporlar"
    d.mkdir(parents=True, exist_ok=True)
    return d

# Dönem RESMÎ başlangıç tarihleri. Hafta numaralandırması buradan sayılır, verinin ilk
# satırından DEĞİL — 2024/2'de veri 2025-02-03'te başlıyor ama resmî ders başlangıcı
# 2025-02-10 (reports/method.md §2.2: "resmî ders başlangıcı 2025-02-10'a göre hafta
# 4/8/12"). İkisi karıştırılırsa kontrol noktaları bir hafta kayar.
#
# Pilot dönemi için tek kaynak App\Service\DailyTriggerEvaluator::TERM_START_DATE'tir
# (2027-02-23); PHP sabiti Python'dan okunamadığı için burada TEKRARLANIYOR, yeni dönemde
# ikisi BİRLİKTE güncellenmeli (olcum_ortak.py'deki aynı uyarı).
DONEM_BASLANGICLARI: dict[tuple[int, int], dt.date] = {
    (2024, 2): dt.date(2025, 2, 10),
    (2026, 2): dt.date(2027, 2, 23),   # pilot — TERM_START_DATE ile aynı olmalı
}


# =====================================================================
# ZAMAN DİLİMLERİ — ÜRETİMDEN OKUNUR, BURADA TANIMLANMAZ
# =====================================================================
# 2026-12-30: sınırlar `python/dilim.py`'ye (üretim modülü) taşındı ve buradan
# SİLİNDİ. Yön kasıtlıdır: kalibrasyon üretimin ne yaptığını ölçer, tersi değil
# (`reports/zamanlama-uygulama-listesi.md` T3, çözüm 2). Önceden burada duran kopya,
# üretim dilim hesabına geçtiğinde sessizce sapacaktı.
from dilim import (                                    # noqa: E402  (sys.path yukarıda kuruluyor)
    DILIMLER,
    DILIM_ADLARI,
    DILIM_BASLANGIC,
    VARSAYILAN_DILIM,
    baslangic_saati,
    dilim_kodla,
    dilim_mesafesi,
)

__all_dilim__ = [
    "DILIMLER", "DILIM_ADLARI", "DILIM_BASLANGIC", "VARSAYILAN_DILIM",
    "baslangic_saati", "dilim_kodla", "dilim_mesafesi",
]


def donem_baslangici(yil: int, donem: int, elle: str | None = None) -> pd.Timestamp:
    """Dönem başlangıcı; bilinmeyen dönemde açık hata verir, sessizce tahmin ETMEZ."""
    if elle:
        return pd.Timestamp(elle)
    anahtar = (yil, donem)
    if anahtar not in DONEM_BASLANGICLARI:
        raise SystemExit(
            f"({yil}, {donem}) için resmî dönem başlangıcı bilinmiyor. "
            "--donem-baslangici ile verin ya da _ortak.DONEM_BASLANGICLARI'na ekleyin. "
            "Tahmin edilmiyor: hafta numaralandırması buna bağlı.")
    return pd.Timestamp(DONEM_BASLANGICLARI[anahtar])


def hafta_no(gun: pd.Timestamp, baslangic: pd.Timestamp) -> int:
    """Dönem başından itibaren 1-indeksli hafta numarası.

    `DailyTriggerEvaluator::evaluateAll()`'dan BİREBİR kopya:
        $termGunSayisi = $termBaslangici->diff($today)->days;
        $mevcutHafta    = intdiv($termGunSayisi, 7) + 1;

    Yani 0-6. günler 1. hafta, 21-27. günler 4. haftadır — her kontrol noktası 7 GÜNLÜK
    bir penceredir ve üretim o pencerenin HER GÜNÜ değerlendirme yapar. Dönem
    başlangıcından önceki günlerde PHP `$termGunSayisi = 0` sayar (1. hafta).
    """
    gun_sayisi = max(0, (gun.normalize() - baslangic.normalize()).days)
    return gun_sayisi // 7 + 1


def gunluk_matris(mat, sin):
    """Öğrenci × gün erişim sayısı matrisi + öğrenci ve gün eksenleri.

    Her hücre o öğrencinin o GÜNDEKİ olay sayısıdır (materyal erişimi + sınav erişimi,
    `pipeline.mat_sin_birlestir` ile birleşik — üretimdeki `ogrenci_erisim_ozeti` de aynı
    iki kaynağı sayar). Ders ayrımı YAPILMAZ: T1-T4 üretimde öğrenci-bazlı toplamlardır.

    Matris yoğun tutulur: ~49 bin öğrenci × ~150 gün = ~7,4M hücre, int32'de ~30 MB.
    Kayan/kümülatif pencereler bunun üzerinde tek çıkarmayla gelir; gün gün groupby
    yapmak yüz kat yavaş olurdu.

    DİKKAT — yalnızca VERİDE GÖRÜNEN öğrenciler satır olur. Üretim ise `ogrenci`
    tablosundaki TÜM öğrencileri değerlendirir ve erişim özeti olmayana 0 verir
    (`DailyTriggerEvaluator.php:196-200`, `?? 0`). Kohort medyanı gibi POPÜLASYON
    istatistikleri bu farktan etkilenir; çağıran betik bunu beyan etmelidir.
    """
    olaylar = pipeline.mat_sin_birlestir(mat, sin)[["ogrenci_no", "islem_zamani"]].copy()
    olaylar["tarih"] = olaylar["islem_zamani"].dt.normalize()

    sayim = olaylar.groupby(["ogrenci_no", "tarih"]).size().rename("n").reset_index()
    gunler = pd.date_range(sayim["tarih"].min(), sayim["tarih"].max(), freq="D")

    matris = (sayim.pivot(index="ogrenci_no", columns="tarih", values="n")
                   .reindex(columns=gunler)
                   .fillna(0)
                   .astype(np.int32))
    return matris.to_numpy(), matris.index.to_numpy(), gunler


def prefix_toplam(sayac):
    """`kum[:, i]` = 0..i-1 günlerinin toplamı (sona göre DIŞLAYICI prefix).

    [a, b) aralığı tek çıkarmayla gelir: `kum[:, b] - kum[:, a]`. Üretimde de pencereler
    `islem_zamani < bugun` ile DIŞLAYICIDIR — gece 02:30'da koşan iş bugünün henüz
    oluşmamış erişimini sayamaz.
    """
    n_ogrenci, n_gun = sayac.shape
    kum = np.zeros((n_ogrenci, n_gun + 1), dtype=np.int64)
    np.cumsum(sayac, axis=1, out=kum[:, 1:])
    return kum


def vir(x, basamak=1, binlik=False):
    """Ondalık ayracı virgül (TDK). Tezde geçecek tabloların tamamı böyle.

    `binlik=True` ayrıca binlik ayracı olarak NOKTA koyar (TDK: 505.223) — varsayılan
    `False`, çünkü tablo sütunlarında ayraç hizayı bozuyor ve mevcut tabloların tamamı
    ayraçsız biçime göre yazıldı. Tez DÜZYAZISINDA `True` kullanılır (2027-01-01).
    """
    if x is None or (isinstance(x, float) and np.isnan(x)):
        return "—"
    if binlik:
        return f"{x:,.{basamak}f}".replace(",", "\x00").replace(".", ",").replace("\x00", ".")
    return f"{x:.{basamak}f}".replace(".", ",")


def yuzde(x, basamak=1):
    """Yüzde biçimi; tanımsız değer "%—" DEĞİL, düpedüz "—" basılmalı (ilk sürümde
    `"%" + vir(nan)` birleşimi "%—" üretiyordu — sayı yokken yüzde işareti yanıltıcı)."""
    if x is None or (isinstance(x, float) and np.isnan(x)):
        return "—"
    return "%" + vir(100 * x, basamak)


def sentetik_donem_uyarisi(yil: int, donem: int) -> None:
    """(2027, 1) sentetiktir — eşik türetmesinde KULLANILMAMALIDIR."""
    if (yil, donem) == (2027, 1):
        print("UYARI: (2027, 1) SENTETİK bir dönemdir — 2024/2'nin 750 gün kaydırılmış\n"
              "kopyası, üstüne 301 öğrencilik arketip simülasyonu yazılmış. Buradan çıkan\n"
              "değer davranışı değil kaydırma artığını ölçer (reports/method.md §3.5).\n"
              "Tezde geçecek bir sayı için KULLANILMAMALIDIR.\n", file=sys.stderr)
