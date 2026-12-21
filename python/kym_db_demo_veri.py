# -*- coding: utf-8 -*-
"""`kym_db` sahanlığını GERÇEKÇİ demo veriyle doldurur (2026-12-19).

    docker compose --profile veri exec aktarim python kym_db_demo_veri.py
    docker compose --profile veri exec aktarim python kym_db_demo_veri.py --ogrenci 2000

NİYE: kurumsal çıkarım/linked server henüz bağlı değil. Bu betik, mevcut MySQL'deki
GERÇEK (2024,2) verisinden örnekleyip `kym_db.dbo.*`e yazar — yani ders kodları (280 ders),
Türkçe materyal tipleri (30 çeşit: "Etkileşimli İçerik", "Çıkmış Sınav Soruları AÖF Yaz
Okulu"...), ünite aralığı (0-12) ve zaman dağılımı GERÇEK. Uydurma dağılım üretmiyor.

TARİH ÖTELEME: kaynak satırlar Şubat-Haziran 2025'te; demo bir yıl ileri ötelenir ve
`(yil=2026, donem=2)` olarak etiketlenir — "Şubat-Haziran 2026 çıkarımı gelmiş" senaryosu.
`yil` AYNEN yazılacağı için (kullanıcı kararı) MySQL'e de 2026 olarak geçecek.

KAYNAKTA OLUP BİZDE OLMAYAN ALANLAR uydurulur, çünkü gerçek veride karşılıkları yok:
ad/soyad (Türkçe karakterli), bolum_kodu/bolum_adi, ogrenci_tipi, kayit_turu, sinif,
yariyil, yas. Bunlar DEMO — gerçek çıkarım geldiğinde üzerine yazılır.

TELEFON ÜRETİLMEZ: `ogrenci.telefon_numarasi` gerçek gönderimi yönlendiriyor; uydurma
numara oraya düşerse dispatcher rastgele bir numaraya gerçek mesaj atabilir. Aktarım da
telefonu hiç yazmıyor (bkz. mssql_aktarim.ogrenci_aktar docstring'i).

TEMİZLEMEZ: test betiğinin aksine veriyi bırakır (`test_aktarim_gidis_donus.py` sınar ve
siler; bu betik doldurur ve bırakır). Her koşumda `kym_db` tabloları önce boşaltılır.
"""
from __future__ import annotations

import argparse
import datetime as dt
import random
import sys

from db import get_connection
from db_mssql import mssql_baglantisi

HEDEF_YIL, HEDEF_DONEM = 2026, 2
OTELEME = dt.timedelta(days=365)
PARCA = 10_000

# Türkçe karakter kapsaması bilinçli: İ, ı, ş, ğ, ç, ö, ü hepsi geçiyor —
# aktarımda kodlama bozulursa demo veride GÖRÜNÜR olsun diye.
ADLAR = ["Ayşe", "İsmail", "Öznur", "Çağla", "Gülşah", "Şükrü", "İlknur", "Özge",
         "Uğur", "Çetin", "Şeyma", "İbrahim", "Gökçe", "Müge", "Ömer", "Zeynep"]
SOYADLAR = ["Çağlayan", "Güngör", "Şahin", "Öztürk", "Yıldırım", "Şimşek", "Çelik",
            "Gümüş", "İnce", "Köseoğlu", "Ağaoğlu", "Düzgün", "Şenol", "Bıçakçı"]
BOLUMLER = [
    ("YBS", "Yönetim Bilişim Sistemleri Bölümü"),
    ("IKT", "İktisat Bölümü"),
    ("SOS", "Sosyoloji Bölümü"),
    ("TAR", "Tarih Bölümü"),
    ("HUK", "Adalet Bölümü"),
    ("BIL", "Bilgisayar Programcılığı Bölümü"),
]
OGRENCI_TIPLERI = ["Örgün", "Açıköğretim", "İkinci Öğretim"]
KAYIT_TURLERI = ["ÖSYM", "Dikey Geçiş", "Yatay Geçiş", "Af Kapsamında"]


def _temizle(ms) -> None:
    c = ms.cursor()
    for t in ("materyal_erisim", "deneme_sinav", "ogrenci_aktiflik", "ogrenci"):
        c.execute(f"DELETE FROM dbo.{t}")
    ms.commit()


def doldur(ms, my, *, ogrenci_sayisi: int, olay_sayisi: int, tohum: int,
           gun: dt.date | None = None) -> dict:
    rastgele = random.Random(tohum)  # YENİDEN ÜRETİLEBİLİR: aynı tohum → aynı demo
    _temizle(ms)
    c = ms.cursor()
    c.fast_executemany = True  # 100k+ satırda tek tek göndermek dakikalar sürüyor

    # --- 1) Öğrenci havuzunu gerçek veriden seç ---------------------------------
    with my.cursor() as mc:
        mc.execute(
            """SELECT ogrenci_no FROM materyal_erisim_log
               WHERE yil = 2024 AND donem = 2
               GROUP BY ogrenci_no ORDER BY COUNT(*) DESC LIMIT %s""",
            (ogrenci_sayisi,),
        )
        ogrenci_nolar = [r["ogrenci_no"] for r in mc.fetchall()]

    if not ogrenci_nolar:
        raise SystemExit("Kaynak MySQL'de (2024,2) verisi yok — demo üretilemez.")

    ogrenciler, aktiflik = [], []
    for no in ogrenci_nolar:
        kod, adi = rastgele.choice(BOLUMLER)
        sinif = rastgele.choices([1, 2, 3, 4], weights=[25, 25, 35, 15])[0]
        ogrenciler.append((
            str(no),
            rastgele.choice(ADLAR),
            rastgele.choice(SOYADLAR),
            # TELEFON ÜRETİLMEZ (2026-12-19, kullanıcı kararı). Bu betiğin ilk koşumu
            # `ogrenci.telefon_numarasi`ya 89 uydurma numara yazdı — o kolon GERÇEK
            # WhatsApp gönderimini yönlendiriyor ve uydurma numaralar gerçek pilot
            # numarasının yanına düştü. Aktarım artık telefonu hiç yazmıyor, demo da
            # üretmiyor: iki katman birden.
            None,
            kod, adi,
            rastgele.choice(OGRENCI_TIPLERI),
            rastgele.choice(KAYIT_TURLERI),
            sinif,
            sinif * 2 - rastgele.choice([0, 1]),
            # Yaş dağılımı persona kademelerinin ÜÇÜNÜ de kapsıyor (≤24 / 25-64 / ≥65),
            # yoksa PersonaResolver'ın dalları demoda görünmez.
            rastgele.choices(
                [rastgele.randint(18, 24), rastgele.randint(25, 64), rastgele.randint(65, 78)],
                weights=[35, 60, 5])[0],
            rastgele.choice(["K", "E"]),
        ))
        # Aktiflik: çoğu aktif, bir kısmı dönem içinde pasife düşüyor (kayıt dondurma).
        aktiflik.append((str(no), dt.date(2026, 2, 23), 1))
        if rastgele.random() < 0.07:
            aktiflik.append((str(no), dt.date(2026, 4, 15), 0))

    c.executemany(
        """INSERT INTO dbo.ogrenci (takma_kimlik, ad, soyad, telefon, bolum_kodu, bolum_adi,
                                    ogrenci_tipi, kayit_turu, sinif, yariyil, yas, cinsiyet)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?)""", ogrenciler)
    c.executemany(
        "INSERT INTO dbo.ogrenci_aktiflik (takma_kimlik, durum_tarihi, aktif_mi) VALUES (?,?,?)",
        aktiflik)
    ms.commit()

    # --- 2) Olay satırlarını gerçek veriden kopyala, tarihleri ötele -------------
    sayac = {"ogrenci": len(ogrenciler), "aktiflik": len(aktiflik),
             "materyal_erisim": 0, "deneme_sinav": 0}
    yer_tutucu = ",".join(["%s"] * len(ogrenci_nolar))

    for kaynak, hedef, kolonlar in (
        ("materyal_erisim_log", "materyal_erisim",
         "ogrenci_no, ders_kodu, materyal_tipi, unite_no, islem_zamani"),
        ("sinav_sonucu", "deneme_sinav",
         "ogrenci_no, ders_kodu, NULL AS materyal_tipi, uniteler AS unite_no, islem_zamani"),
    ):
        with my.cursor() as mc:
            mc.execute(
                f"""SELECT {kolonlar} FROM {kaynak}
                    WHERE yil = 2024 AND donem = 2 AND ogrenci_no IN ({yer_tutucu})
                    LIMIT {int(olay_sayisi)}""",
                ogrenci_nolar,
            )
            sira = 0
            while True:
                parca = mc.fetchmany(PARCA)
                if not parca:
                    break
                satirlar = []
                for r in parca:
                    sira += 1
                    tip = r["materyal_tipi"] or "Deneme Sınavı"
                    satirlar.append((
                        sira, str(r["ogrenci_no"]),
                        next(b for b, _ in [rastgele.choice(BOLUMLER)]),
                        HEDEF_YIL, HEDEF_DONEM, r["ders_kodu"],
                        tip,                      # etkilesim_tipi = materyal_tipi (kullanıcı)
                        tip,
                        str(r["unite_no"]),
                        # `gun` verildiyse olayın SAATİ korunur, GÜNÜ o tarihe çekilir —
                        # gece cron'unu (`--dun`) sınamak için kaynakta o güne ait satır
                        # bulunması şart. Verilmediyse bir yıl ötelenir (varsayılan senaryo).
                        (dt.datetime.combine(gun, r["islem_zamani"].time())
                         if gun else r["islem_zamani"] + OTELEME),
                    ))
                c.executemany(
                    f"""INSERT INTO dbo.{hedef} (id, takma_kimlik, bolum_kodu, yil, donem,
                            ders_kodu, etkilesim_tipi, materyal_tipi, unite_no, islem_zamani)
                        VALUES (?,?,?,?,?,?,?,?,?,?)""", satirlar)
                ms.commit()
                sayac[hedef] += len(satirlar)
                print(f"  dbo.{hedef}: {sayac[hedef]:,}", end="\r", flush=True)
            print()

    return sayac


def main(argv=None) -> int:
    ap = argparse.ArgumentParser(description="kym_db sahanlığını gerçekçi demo veriyle doldurur.")
    ap.add_argument("--ogrenci", type=int, default=100,
                    help="Kaç öğrenci üretilsin (varsayılan 100).")
    ap.add_argument("--olay", type=int, default=100,
                    help="Tablo başına kaç olay satırı kopyalansın (varsayılan 100). "
                         "Hacim sınaması için büyütülebilir, ör. --olay 500000.")
    ap.add_argument("--tohum", type=int, default=20261219,
                    help="Rastgelelik tohumu — aynı tohum aynı demoyu üretir.")
    ap.add_argument("--gun", type=lambda v: dt.datetime.strptime(v, "%Y-%m-%d").date(),
                    help="Tüm olayları bu güne yerleştirir (saatler korunur). "
                         "Gece cron'unu sınamak için.")
    ap.add_argument("--dun", action="store_true",
                    help="Tüm olayları DÜNE yerleştirir — `mssql_aktarim.py --dun` akışını "
                         "uçtan uca sınamak için.")
    a = ap.parse_args(argv)

    if a.dun and a.gun:
        ap.error("--gun ve --dun birlikte kullanılamaz.")
    gun = (dt.date.today() - dt.timedelta(days=1)) if a.dun else a.gun

    with mssql_baglantisi() as ms, get_connection() as my:
        nerede = f"gün={gun}" if gun else "tarihler +1 yıl ötelenmiş"
        print(f"Demo veri üretiliyor (öğrenci={a.ogrenci}, "
              f"hedef={HEDEF_YIL}/{HEDEF_DONEM}, {nerede})...")
        sayac = doldur(ms, my, ogrenci_sayisi=a.ogrenci, olay_sayisi=a.olay,
                       tohum=a.tohum, gun=gun)

    print("\nkym_db.dbo doldu:")
    for ad, n in sayac.items():
        print(f"  {ad:<18} {n:>10,}")
    print("\nSıradaki adım:")
    print(f"  python mssql_aktarim.py --tablo ogrenci --dry-run")
    print(f"  python mssql_aktarim.py --yil {HEDEF_YIL} --donem {HEDEF_DONEM} --dry-run")
    return 0


if __name__ == "__main__":
    sys.exit(main())
