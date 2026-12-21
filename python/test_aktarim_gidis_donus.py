# -*- coding: utf-8 -*-
"""Aktarım boru hattının uçtan uca doğrulaması — gidiş-dönüş (2026-12-19).

    docker compose --profile veri exec aktarim python test_aktarim_gidis_donus.py

NE YAPAR: mevcut MySQL verisinden örnek satırları `kym_db.dbo.*`e iter (sanki kurumsal
çıkarım gelmiş gibi), `mssql_aktarim.py`'yi koşturur, sonra MySQL'e GERİ dönenin aslıyla
birebir aynı olduğunu doğrular.

NİYE ŞART: üniversite sunucusu/linked server henüz yok. Bu test, kaynak gelmeden önce
boru hattının tamamını sınar — kapsam silme, Türkçe karakter aktarımı, tip dönüşümleri ve
İDEMPOTENS (iki ardışık koşumun aynı sonucu vermesi). İkincisi projede tekrar eden bir hata
sınıfı: `app:import-ornek-veri` docblock'u "aynı dosya iki kez içe aktarılırsa satırlar
yinelenir" diyor ve 2026-12-11'de dönem simülasyonu aynı kusuru yaşadı.

GÜVENLİ: yalnızca `(TEST_YIL, TEST_DONEM)` kapsamına ve 999999xxx öğrenci numaralarına
dokunur; gerçek `(2024,2)` verisine ve gerçek öğrencilere DOKUNMAZ. Sonunda temizler.
"""
from __future__ import annotations

import sys

import mssql_aktarim
from db import get_connection
from db_mssql import mssql_baglantisi

TEST_YIL, TEST_DONEM = 2026, 2          # gerçek veride olmayan kapsam
TEST_NO_BASI = 999_999_000
ORNEK = 500


def _ms_temizle(ms):
    c = ms.cursor()
    for t in ("materyal_erisim", "deneme_sinav", "ogrenci"):
        c.execute(f"DELETE FROM dbo.{t}")
    ms.commit()


def _my_temizle(my):
    with my.cursor() as c:
        c.execute("DELETE FROM materyal_erisim_log WHERE yil = %s AND donem = %s", (TEST_YIL, TEST_DONEM))
        c.execute("DELETE FROM sinav_sonucu WHERE yil = %s AND donem = %s", (TEST_YIL, TEST_DONEM))
        c.execute("DELETE FROM ogrenci WHERE ogrenci_no >= %s", (TEST_NO_BASI,))
    my.commit()


def tohumla(ms, my) -> dict:
    """Gerçek MySQL verisinden örnek alıp `ham`'a iter."""
    _ms_temizle(ms)
    _my_temizle(my)
    c = ms.cursor()

    # --- ogrenci: Türkçe karakterli künye (kaynakta ad/soyad/telefon VAR) -------------
    ogrenciler = [
        (str(TEST_NO_BASI + 1), "Ayşe", "Çağlayan", "+905550000001", "YBS",
         "Yönetim Bilişim Sistemleri Bölümü", "Örgün", "ÖSYM", 3, 6, 22, "K"),
        (str(TEST_NO_BASI + 2), "İsmail", "Güngör", "+905550000002", "SOS",
         "Sosyoloji Bölümü", "Açıköğretim", "Dikey Geçiş", 3, 5, 67, "E"),
        (str(TEST_NO_BASI + 3), "Öznur", "Şahin", None, "IKT",
         "İktisat Bölümü", "Örgün", "ÖSYM", 2, 4, 30, "Kadın"),  # farklı cinsiyet kodlaması
    ]
    c.executemany(
        """INSERT INTO dbo.ogrenci (takma_kimlik, ad, soyad, telefon, bolum_kodu, bolum_adi,
                                    ogrenci_tipi, kayit_turu, sinif, yariyil, yas, cinsiyet)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?)""", ogrenciler)

    # --- materyal_erisim: GERÇEK veriden örnek (Türkçe materyal_tipi değerleriyle) ----
    with my.cursor() as mc:
        mc.execute(
            """SELECT ogrenci_no, ders_kodu, materyal_tipi, unite_no, islem_zamani
               FROM materyal_erisim_log WHERE yil = 2024 AND donem = 2 LIMIT %s""", (ORNEK,))
        mat = mc.fetchall()
        mc.execute(
            """SELECT ogrenci_no, ders_kodu, uniteler, islem_zamani
               FROM sinav_sonucu WHERE yil = 2024 AND donem = 2 LIMIT %s""", (ORNEK,))
        sin = mc.fetchall()

    c.executemany(
        """INSERT INTO dbo.materyal_erisim (id, takma_kimlik, bolum_kodu, yil, donem,
               ders_kodu, etkilesim_tipi, materyal_tipi, unite_no, islem_zamani)
           VALUES (?,?,?,?,?,?,?,?,?,?)""",
        [(i, str(r["ogrenci_no"]), "YBS", TEST_YIL, TEST_DONEM, r["ders_kodu"],
          r["materyal_tipi"], r["materyal_tipi"], str(r["unite_no"]), r["islem_zamani"])
         for i, r in enumerate(mat, start=1)])

    c.executemany(
        """INSERT INTO dbo.deneme_sinav (id, takma_kimlik, bolum_kodu, yil, donem,
               ders_kodu, etkilesim_tipi, materyal_tipi, unite_no, islem_zamani)
           VALUES (?,?,?,?,?,?,?,?,?,?)""",
        [(i, str(r["ogrenci_no"]), "YBS", TEST_YIL, TEST_DONEM, r["ders_kodu"],
          "Deneme Sınavı", "Deneme Sınavı", r["uniteler"], r["islem_zamani"])
         for i, r in enumerate(sin, start=1)])

    ms.commit()
    return {"ogrenci": len(ogrenciler), "materyal": len(mat), "sinav": len(sin)}


def say(my) -> dict:
    """DİKKAT — `my.commit()` ilk satırda ŞART (2026-12-19, çalıştırarak bulundu).

    MySQL'in varsayılan yalıtımı REPEATABLE READ ve PyMySQL `autocommit=False`. Bu bağlantı
    ilk SELECT'te bir anlık görüntü açıyor; `mssql_aktarim` KENDİ bağlantısından commit etse
    bile bu bağlantı eski görüntüyü okumaya devam ediyor. Commit olmadan test "aktarım
    eklenen=500 diyor ama tabloda 0 satır var" diye YANLIŞ bir kusur raporluyordu.
    """
    my.commit()
    with my.cursor() as c:
        c.execute("SELECT COUNT(*) n FROM materyal_erisim_log WHERE yil=%s AND donem=%s",
                  (TEST_YIL, TEST_DONEM))
        mat = c.fetchone()["n"]
        c.execute("SELECT COUNT(*) n FROM sinav_sonucu WHERE yil=%s AND donem=%s",
                  (TEST_YIL, TEST_DONEM))
        sin = c.fetchone()["n"]
        c.execute("SELECT COUNT(*) n FROM ogrenci WHERE ogrenci_no >= %s", (TEST_NO_BASI,))
        ogr = c.fetchone()["n"]
    return {"ogrenci": ogr, "materyal": mat, "sinav": sin}


def main() -> int:
    hatalar = []

    def kontrol(ad, gercek, beklenen):
        isaret = "✓" if gercek == beklenen else "✗"
        print(f"  {isaret} {ad}: {gercek}" + ("" if gercek == beklenen else f" (beklenen {beklenen})"))
        if gercek != beklenen:
            hatalar.append(ad)

    with mssql_baglantisi() as ms, get_connection() as my:
        print("1) Tohumlama (gerçek MySQL verisinden ham'a)")
        tohum = tohumla(ms, my)
        print(f"  dbo.ogrenci={tohum['ogrenci']} dbo.materyal_erisim={tohum['materyal']} "
              f"dbo.deneme_sinav={tohum['sinav']}")

        print("\n2) KURU koşum — hiçbir şey yazmamalı")
        mssql_aktarim.main(["--yil", str(TEST_YIL), "--donem", str(TEST_DONEM), "--dry-run"])
        mssql_aktarim.main(["--tablo", "ogrenci", "--dry-run"])
        s = say(my)
        kontrol("kuru koşum sonrası materyal", s["materyal"], 0)
        kontrol("kuru koşum sonrası sınav", s["sinav"], 0)
        kontrol("kuru koşum sonrası öğrenci", s["ogrenci"], 0)

        print("\n3) Gerçek aktarım")
        mssql_aktarim.main(["--tablo", "ogrenci"])
        mssql_aktarim.main(["--yil", str(TEST_YIL), "--donem", str(TEST_DONEM)])
        s1 = say(my)
        kontrol("materyal satırı", s1["materyal"], tohum["materyal"])
        kontrol("sınav satırı", s1["sinav"], tohum["sinav"])
        kontrol("öğrenci satırı", s1["ogrenci"], tohum["ogrenci"])

        print("\n4) Türkçe karakter ve alan eşlemesi")
        my.commit()  # taze anlık görüntü (bkz. say() docstring'i)
        with my.cursor() as c:
            c.execute("""SELECT ad, soyad, bolum_adi, sinif, yas, cinsiyet, dogum_tarihi
                         FROM ogrenci WHERE ogrenci_no = %s""", (TEST_NO_BASI + 2,))
            o = c.fetchone()
        kontrol("ad", o["ad"], "İsmail")
        kontrol("soyad", o["soyad"], "Güngör")
        kontrol("bolum_adi", o["bolum_adi"], "Sosyoloji Bölümü")
        kontrol("sinif", o["sinif"], 3)
        kontrol("yas", o["yas"], 67)
        kontrol("cinsiyet", o["cinsiyet"], "E")
        kontrol("dogum_tarihi (kaynak vermiyor)", o["dogum_tarihi"], None)

        with my.cursor() as c:
            c.execute("SELECT cinsiyet FROM ogrenci WHERE ogrenci_no = %s", (TEST_NO_BASI + 3,))
            kontrol('cinsiyet "Kadın" → K', c.fetchone()["cinsiyet"], "K")
            c.execute("""SELECT COUNT(*) n FROM materyal_erisim_log
                         WHERE yil=%s AND donem=%s AND materyal_tipi LIKE %s""",
                      (TEST_YIL, TEST_DONEM, "%İ%"))
            print(f"  · Türkçe 'İ' içeren materyal_tipi satırı: {c.fetchone()['n']}")
            c.execute("""SELECT puan, sure, dogru, uniteler FROM sinav_sonucu
                         WHERE yil=%s AND donem=%s LIMIT 1""", (TEST_YIL, TEST_DONEM))
            sr = c.fetchone()
        kontrol("sinav.puan (kaynakta yok)", sr["puan"], None)
        kontrol("sinav.sure (kaynakta yok)", sr["sure"], None)
        print(f"  · uniteler örneği: {sr['uniteler']}")

        print("\n5) İDEMPOTENS — ikinci koşum satır sayısını DEĞİŞTİRMEMELİ")
        mssql_aktarim.main(["--tablo", "ogrenci"])
        mssql_aktarim.main(["--yil", str(TEST_YIL), "--donem", str(TEST_DONEM)])
        s2 = say(my)
        kontrol("materyal (2. koşum)", s2["materyal"], s1["materyal"])
        kontrol("sınav (2. koşum)", s2["sinav"], s1["sinav"])
        kontrol("öğrenci (2. koşum)", s2["ogrenci"], s1["ogrenci"])

        print("\n6) Kapsam yalıtımı — gerçek (2024,2) verisine dokunulmamalı")
        my.commit()
        with my.cursor() as c:
            c.execute("SELECT COUNT(*) n FROM materyal_erisim_log WHERE yil=2024 AND donem=2")
            kontrol("gerçek (2024,2) materyal", c.fetchone()["n"], 3_778_335)

        print("\n7) Alım defteri")
        my.commit()
        with my.cursor() as c:
            c.execute("""SELECT tablo, silinen, eklenen, atlanan, durum FROM aktarim_gecmisi
                         ORDER BY id DESC LIMIT 4""")
            for r in c.fetchall():
                print(f"  · {r['tablo']:<22} silinen={r['silinen']:>6} eklenen={r['eklenen']:>6} "
                      f"atlanan={r['atlanan']:>4} {r['durum']}")

        print("\n8) Temizlik")
        _my_temizle(my)
        _ms_temizle(ms)
        with my.cursor() as c:
            c.execute("DELETE FROM aktarim_gecmisi")
        my.commit()
        print("  temizlendi")

    print("\n" + ("BAŞARISIZ: " + ", ".join(hatalar) if hatalar else "TÜM KONTROLLER GEÇTİ"))
    return 1 if hatalar else 0


if __name__ == "__main__":
    sys.exit(main())
