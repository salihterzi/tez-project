# -*- coding: utf-8 -*-
"""MSSQL ham veri sahanlığından (`kym_db.dbo.*`) MySQL'e aktarım (2026-12-19).

    docker compose --profile veri exec aktarim python mssql_aktarim.py --dry-run
    docker compose --profile veri exec aktarim python mssql_aktarim.py --yil 2026 --donem 2
    docker compose --profile veri exec aktarim python mssql_aktarim.py --tablo materyal_erisim --gun 2026-03-15

NİYE PYTHON, PHP DEĞİL (kullanıcı kararı): (1) ODBC sürücüsü yalnızca `aktarim`
konteynerinde — PHP'ye `pdo_sqlsrv` koymamak bilinçli bir karardı, prod imajı şişmesin diye;
(2) materyal erişimi 3,8 milyon satır, Doctrine ORM bu iş için yanlış araç; (3) bu tabloları
tüketen `ogrenci_erisim_ozeti.py` de Python.

İDEMPOTENS (kullanıcı kararı: "kapsam silme"):
  - Log tabloları (`materyal_erisim_log`, `sinav_sonucu`): parametre kapsamındaki satırlar
    SİLİNİR, sonra yeniden yazılır. Bu tablolarda doğal benzersiz anahtar YOK
    (`app:import-ornek-veri` docblock'u bunu itiraf ediyor: "aynı dosya iki kez içe
    aktarılırsa satırlar yinelenir"), bu yüzden upsert mümkün değil.
  - `ogrenci`: SİLİNMEZ, UPSERT edilir. İki sebep: kapsam kolonu yok (yil/donem taşımıyor),
    ve `student_profile` ona FK ile bağlı — silme denemesi zaten reddedilir.

`yil`/`donem` AYNEN YAZILIR (2026-12-19, kullanıcı kararı): kaynak ne diyorsa o. DİKKAT —
mevcut `(2024,2)` satırları akademik yıl BAŞLANGICI kodlamasında (Şubat-Haziran 2025) ve
kaynak takvim yılı veriyor; iki kodlama bir arada duruyor. Eşleştirme/DiD mantığı bunu
bilmek zorunda. Burada sessiz bir dönüşüm YAPILMIYOR, çünkü gizli bir `-1` savunulamaz —
tutarsızlık varsa kaynakta düzeltilir.
"""
from __future__ import annotations

import argparse
import datetime as dt
import json
import sys

from db import get_connection
from db_mssql import mssql_baglantisi
from kosum import kosum

# Okuma/yazma parça boyutu. 3,8M satır tek seferde belleğe alınamaz; pyodbc'den parça parça
# çekilip MySQL'e `executemany` ile toplu yazılıyor.
PARCA = 20_000

TABLOLAR = ("ogrenci", "materyal_erisim", "deneme_sinav")

# Kaynak -> hedef tablo adı
HEDEF = {
    "ogrenci": "ogrenci",
    "materyal_erisim": "materyal_erisim_log",
    "deneme_sinav": "sinav_sonucu",
}

# `cinsiyet` eşlemesi. Kaynak kodlaması TEYİT EDİLMEDİ; bilinen biçimler tanınıyor,
# TANINMAYAN DEĞER SESSİZCE GEÇİLMEZ -> hata. Yanlış cinsiyet sessizce yazılırsa
# fark edilmez (persona artık cinsiyete bakmıyor ama alan NOT NULL ve veri yanlış kalır).
CINSIYET = {
    "k": "K", "kadin": "K", "kadın": "K", "f": "K", "female": "K", "2": "K",
    "e": "E", "erkek": "E", "m": "E", "male": "E", "1": "E",
}


# =====================================================================
# YARDIMCILAR
# =====================================================================

def _ogrenci_no(takma_kimlik: str | int | None) -> int | None:
    """`takma_kimlik` -> `ogrenci_no` (int).

    Mevcut `ogrenci` tablosu ZATEN takma kimlik tutuyor (53.431 satırın yalnızca 2'sinde ad
    var), yani bu yeni bir eşleme değil — kullanılan eşlemenin aynısı. Sayıya çevrilemeyen
    kimlik atlanır ve sayılır; sessizce 0 yazmak veriyi tek bir öğrencide toplardı.
    """
    if takma_kimlik is None:
        return None
    try:
        return int(str(takma_kimlik).strip())
    except (TypeError, ValueError):
        return None


def _cinsiyet(ham: str | None) -> str | None:
    if ham is None:
        return None
    return CINSIYET.get(str(ham).strip().lower())


def _unite_no_sayi(ham: str | None) -> int | None:
    """materyal_erisim.unite_no (varchar) -> materyal_erisim_log.unite_no (smallint).

    Kaynakta varchar; "3" gibi tek sayı bekleniyor. "3,4" ya da "Ünite 3" gibi değerler
    ÇEVRİLEMEZ ve None döner (satır atlanır, sayılır) — tahmini bir ayrıştırma yapıp yanlış
    üniteye yazmaktansa görünür biçimde düşmesi yeğ.
    """
    if ham is None:
        return None
    metin = str(ham).strip()
    try:
        return int(metin)
    except ValueError:
        return None


def _uniteler_json(ham: str | None) -> str:
    """deneme_sinav.unite_no (JSON olabilir) -> sinav_sonucu.uniteler (json, NOT NULL).

    `uniteler` NOT NULL olduğu için boş değer `[]` olarak yazılır — kolonu nullable yapmak
    yerine boş liste tercih edildi, çünkü "ünite bilgisi yok" ile "hiç ünite yok" arasındaki
    fark bu tabloda kullanılmıyor (T1-T4 yalnızca ogrenci_no + islem_zamani okuyor).
    """
    if ham is None:
        return "[]"
    metin = str(ham).strip()
    if not metin:
        return "[]"
    try:
        cozulen = json.loads(metin)
        return json.dumps(cozulen if isinstance(cozulen, list) else [cozulen])
    except json.JSONDecodeError:
        tek = _unite_no_sayi(metin)
        return json.dumps([tek] if tek is not None else [])


def _kapsam_wheresi(yil, donem, gun, *, alan="islem_zamani"):
    """Kapsam -> (SQL parçası, parametreler). Hem SİLME hem OKUMA için aynı kapsam kullanılır
    — ikisi ayrışırsa silinmeyen satırın üstüne yenisi yazılır ve veri ikiye katlanır.

    `gun` YARI AÇIK aralık: [gun, gun+1). Kapalı aralık (`<= 23:59:59`) saniye altı
    değerleri dışarıda bırakıyor; bu hata sınıfı projede 2026-12-11'de simülasyon
    penceresinde bir kez yaşandı.
    """
    kosullar, parametreler = [], []
    if yil is not None:
        kosullar.append("yil = %s")
        parametreler.append(yil)
    if donem is not None:
        kosullar.append("donem = %s")
        parametreler.append(donem)
    if gun is not None:
        kosullar.append(f"{alan} >= %s AND {alan} < %s")
        parametreler.extend([gun, gun + dt.timedelta(days=1)])
    return (" AND ".join(kosullar) if kosullar else "1=1"), parametreler


# =====================================================================
# ALIM DEFTERİ
# =====================================================================

# Doctrine'in BİLMEDİĞİ Python-yönetimli tablo — `gun_tahmini_gecmisi` deseni.
# NİYE DOCTRINE DEĞİL: aktarım PHP'den hiç çağrılmıyor ve entity eklemek
# `doctrine:schema:validate` çıktısına kalıcı gürültü katardı.
DEFTER_DDL = """
CREATE TABLE IF NOT EXISTS aktarim_gecmisi (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    baslangic_at  DATETIME     NOT NULL,
    bitis_at      DATETIME     NULL,
    kaynak        VARCHAR(255) NOT NULL,
    tablo         VARCHAR(64)  NOT NULL,
    kapsam_yil    SMALLINT     NULL,
    kapsam_donem  SMALLINT     NULL,
    kapsam_gun    DATE         NULL,
    silinen       INT          NOT NULL DEFAULT 0,
    eklenen       INT          NOT NULL DEFAULT 0,
    atlanan       INT          NOT NULL DEFAULT 0,
    durum         VARCHAR(16)  NOT NULL,
    hata_detay    TEXT         NULL,
    KEY idx_aktarim_gecmisi_tablo (tablo, baslangic_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
"""


def defteri_hazirla(conn) -> None:
    with conn.cursor() as cursor:
        cursor.execute(DEFTER_DDL)
    conn.commit()


def deftere_yaz(conn, kayit: dict) -> None:
    """Alım defterine bir satır. Kullanıcı kararı: 'aktarım tamamlanınca log atılırsa ona göre
    tekrar çağırılıp çağırılmayacağına karar verilebilir.' Ayrıca `/olcum` kuralının gereği —
    savunmada 'bu sayı hangi günün verisi' sorusu kesin gelir.
    """
    with conn.cursor() as cursor:
        cursor.execute(
            """INSERT INTO aktarim_gecmisi
                 (baslangic_at, bitis_at, kaynak, tablo, kapsam_yil, kapsam_donem,
                  kapsam_gun, silinen, eklenen, atlanan, durum, hata_detay)
               VALUES (%(baslangic_at)s, %(bitis_at)s, %(kaynak)s, %(tablo)s, %(kapsam_yil)s,
                       %(kapsam_donem)s, %(kapsam_gun)s, %(silinen)s, %(eklenen)s,
                       %(atlanan)s, %(durum)s, %(hata_detay)s)""",
            kayit,
        )
    conn.commit()


def eksik_gunler(conn, gun_sayisi: int, hedefler: set[str]) -> list[dt.date]:
    """Son `gun_sayisi` günde BAŞARILI alım kaydı olmayan günler (dünden geriye).

    Kullanıcı kararı: "aktarım tamamlanınca log atılırsa ona göre tekrar çağırılıp
    çağırılmayacağına karar verilebilir." Bu, o kararın kodu — gece koşumu kaynağa
    erişemediyse (`durum='hatali'`) ya da konteyner kapalı olduğu için hiç koşmadıysa
    (kayıt YOK), ertesi gece o gün telafi edilir.

    "Kayıt yok" ile "kayıt hatalı" aynı muamele görüyor: ikisinde de o günün verisi
    MySQL'de eksik.
    """
    bitis = dt.date.today() - dt.timedelta(days=1)
    baslangic = bitis - dt.timedelta(days=gun_sayisi - 1)

    with conn.cursor() as cursor:
        cursor.execute(
            """SELECT DISTINCT kapsam_gun, tablo FROM aktarim_gecmisi
               WHERE durum = 'basarili' AND kapsam_gun BETWEEN %s AND %s""",
            (baslangic, bitis),
        )
        basarili = {(r["kapsam_gun"], r["tablo"]) for r in cursor.fetchall()}

    eksik, gun = [], baslangic
    while gun <= bitis:
        if any((gun, hedef) not in basarili for hedef in hedefler):
            eksik.append(gun)
        gun += dt.timedelta(days=1)
    return eksik


# =====================================================================
# TABLO AKTARIMLARI
# =====================================================================

def ogrenci_aktar(ms, my, *, kuru: bool) -> tuple[int, int, int]:
    """`dbo.ogrenci` -> `ogrenci`. UPSERT; HİÇBİR SATIR SİLİNMEZ.

    `dogum_tarihi` YAZILMAZ: kaynak vermiyor ve kolon artık nullable
    (Version20261219140000). Mevcut satırların doğum tarihi KORUNUR — upsert o kolona
    dokunmuyor. Persona `yas`tan türetiliyor (bkz. PersonaResolver, 2026-12-19).

    `telefon` YAZILMAZ (2026-12-19, kullanıcı kararı — DEMO KOŞUMUNDA YAŞANDIKTAN SONRA):
    `ogrenci.telefon_numarasi` GERÇEK WhatsApp gönderimini yönlendiren kolon. Bir demo
    koşumu bu tabloya 89 uydurma `+9055...` numarası yazdı ve gerçek pilot numarasıyla
    (ve `905000000000` test numaralarıyla) aynı tabloda yan yana durdular; dispatcher
    bunlardan birini alsaydı rastgele bir numaraya gerçek mesaj giderdi.
    Numara YALNIZCA onam veren anketten gelir (`app:import-ybs-anketi`) — kurumsal
    toplu çıkarımdan DEĞİL. Veri talebi belgesi de bunu söylüyor: "Ad, soyad, iletişim
    bilgisi ve T.C. kimlik numarası talep edilmemektedir."
    `SELECT`te duruyor ki kaynakta dolu mu görülebilsin, ama hedefe GEÇMİYOR.
    """
    okuma = ms.cursor()
    okuma.execute("""
        SELECT takma_kimlik, ad, soyad, telefon, bolum_kodu, bolum_adi,
               ogrenci_tipi, kayit_turu, sinif, yariyil, yas, cinsiyet
        FROM dbo.ogrenci
    """)

    # `telefon_numarasi` bu listede YOK ve olmamalı (bkz. docstring). Mevcut satırların
    # numarası da KORUNUR: upsert o kolona hiç dokunmadığı için anketten gelmiş gerçek
    # numaralar kurumsal tazelemede silinmez.
    sorgu = """
        INSERT INTO ogrenci
            (ogrenci_no, cinsiyet, ad, soyad, bolum_kodu, bolum_adi,
             ogrenci_tipi, kayit_turu, sinif, yariyil, yas)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE
            cinsiyet = VALUES(cinsiyet), ad = VALUES(ad), soyad = VALUES(soyad),
            bolum_kodu = VALUES(bolum_kodu),
            bolum_adi = VALUES(bolum_adi), ogrenci_tipi = VALUES(ogrenci_tipi),
            kayit_turu = VALUES(kayit_turu), sinif = VALUES(sinif),
            yariyil = VALUES(yariyil), yas = VALUES(yas)
    """

    eklenen = atlanan = 0
    while True:
        parca = okuma.fetchmany(PARCA)
        if not parca:
            break
        satirlar = []
        for r in parca:
            no = _ogrenci_no(r[0])
            cins = _cinsiyet(r[11])
            # `cinsiyet` hedefte NOT NULL; tanınmayan kodlama atlanır (bkz. CINSIYET sözlüğü).
            if no is None or cins is None:
                atlanan += 1
                continue
            # r[3] = telefon — BİLEREK ATLANIYOR (bkz. docstring).
            satirlar.append((no, cins, r[1], r[2], r[4], r[5], r[6], r[7],
                             r[8], r[9], r[10]))
        if satirlar and not kuru:
            with my.cursor() as cursor:
                cursor.executemany(sorgu, satirlar)
            my.commit()
        eklenen += len(satirlar)

    return 0, eklenen, atlanan


def log_aktar(ms, my, kaynak_tablo: str, *, yil, donem, gun, kuru: bool) -> tuple[int, int, int]:
    """`dbo.materyal_erisim` / `dbo.deneme_sinav` -> log tabloları. KAPSAM SİLME + EKLEME."""
    hedef = HEDEF[kaynak_tablo]
    silinen = eklenen = atlanan = 0

    # 1) Kapsamı sil. Okuma ile AYNI kapsam (bkz. _kapsam_wheresi docstring'i).
    where_my, par_my = _kapsam_wheresi(yil, donem, gun)
    if not kuru:
        with my.cursor() as cursor:
            cursor.execute(f"DELETE FROM {hedef} WHERE {where_my}", par_my)
            silinen = cursor.rowcount
        my.commit()
    else:
        with my.cursor() as cursor:
            cursor.execute(f"SELECT COUNT(*) FROM {hedef} WHERE {where_my}", par_my)
            silinen = cursor.fetchone()["COUNT(*)"]

    # 2) Kaynaktan oku. MSSQL yer tutucusu `?`, MySQL'inki `%s` — kapsam iki kez kurulur.
    ms_kosul, ms_par = [], []
    if yil is not None:
        ms_kosul.append("yil = ?")
        ms_par.append(yil)
    if donem is not None:
        ms_kosul.append("donem = ?")
        ms_par.append(donem)
    if gun is not None:
        ms_kosul.append("islem_zamani >= ? AND islem_zamani < ?")
        ms_par.extend([gun, gun + dt.timedelta(days=1)])
    ms_where = " AND ".join(ms_kosul) if ms_kosul else "1=1"

    okuma = ms.cursor()
    okuma.execute(
        f"""SELECT takma_kimlik, yil, donem, ders_kodu, etkilesim_tipi, materyal_tipi,
                   unite_no, islem_zamani
            FROM dbo.{kaynak_tablo} WHERE {ms_where}""",
        *ms_par,
    )

    if hedef == "materyal_erisim_log":
        sorgu = """INSERT INTO materyal_erisim_log
                     (ogrenci_no, ders_kodu, yil, donem, materyal_tipi, unite_no, islem_zamani)
                   VALUES (%s, %s, %s, %s, %s, %s, %s)"""
    else:
        # puan/sure/dogru/yanlis/bos/soru_sayisi kaynakta YOK -> NULL
        # (Version20261219140000 ile nullable yapıldı).
        sorgu = """INSERT INTO sinav_sonucu
                     (ogrenci_no, ders_kodu, yil, donem, uniteler, islem_zamani)
                   VALUES (%s, %s, %s, %s, %s, %s)"""

    while True:
        parca = okuma.fetchmany(PARCA)
        if not parca:
            break
        satirlar = []
        for r in parca:
            no = _ogrenci_no(r[0])
            if no is None:
                atlanan += 1
                continue
            # `etkilesim_tipi` = `materyal_tipi` demek (kullanıcı, 2026-12-19) — hangisi
            # doluysa o kullanılır. İkisi de boşsa hedef kolon NOT NULL olduğu için atlanır.
            tip = r[5] or r[4]
            if hedef == "materyal_erisim_log":
                unite = _unite_no_sayi(r[6])
                if tip is None or unite is None:
                    atlanan += 1
                    continue
                satirlar.append((no, r[3], r[1], r[2], tip, unite, r[7]))
            else:
                satirlar.append((no, r[3], r[1], r[2], _uniteler_json(r[6]), r[7]))

        if satirlar and not kuru:
            with my.cursor() as cursor:
                cursor.executemany(sorgu, satirlar)
            my.commit()
        eklenen += len(satirlar)

    # TAZELİK UYARISI (2026-12-20) — kaynak BİZE YAZIYOR (push), biz çekmiyoruz.
    # Çekerken bağlantı hatası görünür; yazarken veri SESSİZCE gelmeyebilir ve
    # "0 satır" iki ayrı şey anlamına gelir:
    #   (a) o gün gerçekten erişim yok      → normal
    #   (b) kaynak o günü hiç yazmadı       → SORUN, ama sessiz
    # Ayırt etmek için kaynaktaki EN SON kayda bakılıyor: istenen günden eskiyse
    # kaynağın geride kaldığı anlaşılır.
    if eklenen == 0 and gun is not None:
        try:
            tazelik = ms.cursor()
            tazelik.execute(f"SELECT MAX(islem_zamani) FROM dbo.{kaynak_tablo}")
            son = tazelik.fetchone()[0]
            if son is None:
                print(f"UYARI: dbo.{kaynak_tablo} TAMAMEN BOŞ — kaynak hiç yazmamış.",
                      file=sys.stderr)
            elif son.date() < gun:
                print(f"UYARI: dbo.{kaynak_tablo} içindeki en son kayıt {son.date()}, "
                      f"istenen gün {gun} — kaynak {(gun - son.date()).days} gün geride.",
                      file=sys.stderr)
        except Exception as hata:  # noqa: BLE001 — uyarı üretememek aktarımı düşürmez
            print(f"UYARI: tazelik denetimi yapılamadı ({hata})", file=sys.stderr)

    return silinen, eklenen, atlanan


# =====================================================================
# ANA AKIŞ
# =====================================================================

def _tarih(deger: str) -> dt.date:
    """KATI biçim: `Y-m-d`. Serbest ayrıştırma (`"dün"`, `"+1 day"`) bu seçenek için tuzak —
    `app:zamanlanmis-mesajlari-gonder --simdi`'de aynı gerekçeyle katı biçim seçilmişti
    (KARARLAR.md 2026-12-10).
    """
    try:
        return dt.datetime.strptime(deger, "%Y-%m-%d").date()
    except ValueError:
        raise argparse.ArgumentTypeError(
            f'--gun biçimi geçersiz: {deger!r}. Beklenen "YYYY-MM-DD" (ör. 2026-03-15).'
        )


def main(argv=None) -> int:
    ap = argparse.ArgumentParser(
        description="MSSQL ham sahanlığından (kym_db.dbo.*) MySQL'e aktarım.",
        epilog="Parametresiz koşum TÜM kapsamı yeniden yazar ve onay sorar.",
    )
    ap.add_argument("--tablo", choices=TABLOLAR, action="append",
                    help="Aktarılacak tablo (birden çok kez verilebilir). Varsayılan: hepsi.")
    ap.add_argument("--yil", type=int, help="Kapsam: yıl. Kaynak ne diyorsa o yazılır.")
    ap.add_argument("--donem", type=int, help="Kapsam: dönem.")
    ap.add_argument("--gun", type=_tarih, help="Kapsam: tek gün (YYYY-MM-DD).")
    ap.add_argument("--dun", action="store_true",
                    help="Kapsam: DÜN. Gece cron'u için — `--gun` ile birlikte verilemez. "
                         "Serbest tarih ifadesi (\"yesterday\") BİLEREK desteklenmiyor; "
                         "katı biçim kuralı `--simdi`'den geliyor (KARARLAR.md 2026-12-10).")
    ap.add_argument("--telafi", type=int, metavar="GUN",
                    help="Son GUN gün içinde alım defterinde BAŞARILI kaydı olmayan günleri "
                         "sırayla aktarır (gece koşumu kaçmış/hata vermişse telafi eder). "
                         "`--gun`/`--dun` ile birlikte verilemez.")
    ap.add_argument("--dry-run", action="store_true",
                    help="Hiçbir şey yazmaz; kaç satır silinecek/eklenecek raporlar.")
    ap.add_argument("--force", action="store_true",
                    help="Parametresiz koşumdaki onay sorusunu atlar.")
    a = ap.parse_args(argv)

    if sum(bool(x) for x in (a.gun, a.dun, a.telafi)) > 1:
        ap.error("--gun, --dun ve --telafi birlikte kullanılamaz.")
    if a.dun:
        a.gun = dt.date.today() - dt.timedelta(days=1)

    tablolar = tuple(dict.fromkeys(a.tablo)) if a.tablo else TABLOLAR

    # `ogrenci`de kapsam kolonu YOK (yil/donem/islem_zamani taşımıyor). Kapsam verilmişken
    # onu da aktarmak, kullanıcının "şu dönemi tazele" niyetiyle çelişir — SESSİZCE tüm
    # künyeyi upsert ederdi. Açıkça istenmedikçe dışarıda bırakılıyor.
    kapsamli = any(x is not None for x in (a.yil, a.donem, a.gun)) or bool(a.telafi)
    if kapsamli and "ogrenci" in tablolar and not a.tablo:
        tablolar = tuple(t for t in tablolar if t != "ogrenci")
        print("NOT: kapsam verildiği için `ogrenci` atlandı (kapsam kolonu yok). "
              "Künyeyi de tazelemek için: --tablo ogrenci")

    # Parametresiz koşum = TÜM kapsamı sil ve yeniden yaz. 3,8M satır için bu geri alınamaz
    # bir iş; onay istenir. `app:simule-webhook-yaniti`'nin onay SORMAMASI projede bir tuzak
    # olarak kayıtlı (CLAUDE.md) — aynı hata tekrarlanmıyor.
    #
    # YALNIZCA SİLME YAPILACAKSA SORULUR (2026-12-19, çalıştırarak bulundu): `ogrenci`
    # upsert ediliyor, hiçbir satır silinmiyor — onun için onay istemek, listesi BOŞ bir
    # uyarı basıp kullanıcıyı sebepsiz durduruyordu (`--tablo ogrenci` tek başına verildiğinde).
    silinecek = [t for t in tablolar if t != "ogrenci"]
    if silinecek and not kapsamli and not a.dry_run and not a.force:
        print("UYARI: kapsam verilmedi — şu tabloların TÜM satırları silinip yeniden yazılacak:")
        for t in silinecek:
            print(f"  - {HEDEF[t]}")
        if input('Devam etmek için "evet" yazın: ').strip().lower() != "evet":
            print("İptal edildi.")
            return 1

    import os
    kaynak = f'{os.environ.get("MSSQL_HOST", "?")}/{os.environ.get("MSSQL_DATABASE", "?")}'

    with mssql_baglantisi() as ms, get_connection() as my:
        if not a.dry_run:
            defteri_hazirla(my)

        # TELAFİ: defterde başarılı kaydı olmayan günleri sırayla aktarır. Tek bir gün
        # listesi üretip aşağıdaki döngüyü o liste üzerinde tekrarlıyoruz — `ogrenci`
        # (kapsamsız) için liste `[None]` olur ve davranış değişmez.
        if a.telafi:
            hedefler = {HEDEF[t] for t in tablolar if t != "ogrenci"}
            gunler = eksik_gunler(my, a.telafi, hedefler)
            if not gunler:
                print(f"Son {a.telafi} günde eksik alım yok.")
                return 0
            print(f"Telafi edilecek {len(gunler)} gün: "
                  f"{', '.join(g.isoformat() for g in gunler)}")
        else:
            gunler = [a.gun]

        toplam_hata = 0
        for gun in gunler:
          for tablo in tablolar:
              baslangic = dt.datetime.now()
              kayit = {
                  "baslangic_at": baslangic, "bitis_at": None, "kaynak": kaynak,
                  "tablo": HEDEF[tablo], "kapsam_yil": a.yil, "kapsam_donem": a.donem,
                  "kapsam_gun": gun, "silinen": 0, "eklenen": 0, "atlanan": 0,
                  "durum": "basarili", "hata_detay": None,
              }
              try:
                  if tablo == "ogrenci":
                      silinen, eklenen, atlanan = ogrenci_aktar(ms, my, kuru=a.dry_run)
                  else:
                      silinen, eklenen, atlanan = log_aktar(
                          ms, my, tablo, yil=a.yil, donem=a.donem, gun=gun, kuru=a.dry_run)
                  kayit.update(silinen=silinen, eklenen=eklenen, atlanan=atlanan)
              except Exception as hata:  # noqa: BLE001 — defterde durması ASIL amaç
                  kayit.update(durum="hatali", hata_detay=f"{type(hata).__name__}: {hata}")
                  toplam_hata += 1
                  print(f"HATA  {HEDEF[tablo]}: {kayit['hata_detay']}", file=sys.stderr)
              finally:
                  kayit["bitis_at"] = dt.datetime.now()
                  sure = (kayit["bitis_at"] - baslangic).total_seconds()
                  onek = "[KURU] " if a.dry_run else ""
                  etiket = f"{HEDEF[tablo]}" + (f" {gun}" if gun else "")
                  print(f"{onek}{etiket:<34} silinen={kayit['silinen']:>9,} "
                        f"eklenen={kayit['eklenen']:>9,} atlanan={kayit['atlanan']:>7,} "
                        f"süre={sure:.1f}s durum={kayit['durum']}")
                  # Defter KURU koşumda yazılmaz: dry-run bir aktarım değil, kayda da geçmemeli.
                  if not a.dry_run:
                      deftere_yaz(my, kayit)

    if a.dry_run:
        print("\nKURU KOŞUM — hiçbir şey yazılmadı.")
    return 1 if toplam_hata else 0


if __name__ == "__main__":
    # Koşum kaydı (2026-12-20). `aktarim_gecmisi`den AYRI: o bir ALAN defteri
    # (kapsam, silinen/eklenen, `--telafi` onu sorguluyor), bu ise OPERASYON kaydı
    # ("koştu mu"). Tüketicileri farklı olduğu için ikisi birden yazılıyor.
    with kosum("mssql_aktarim") as _k:
        _cikis = main()
        _k.detay(cikis_kodu=_cikis)
    sys.exit(_cikis)
