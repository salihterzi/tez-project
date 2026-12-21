"""MSSQL ham veri sahanlığına bağlantı yardımcıları (2026-12-19).

NİYE `db.py`'DEN AYRI: `db.py`'yi gece veri hattının betikleri import ediyor
(`ogrenci_erisim_ozeti.py`, `mesaj_zamanlamasi_*.py`) ve o betikler PROD'daki
`python` konteynerinde koşuyor — orada pyodbc KURULU DEĞİL. `db.py`'ye bir
`import pyodbc` eklemek, prod'daki üç cron işini de ImportError ile düşürürdü.
Bu modül yalnızca `aktarim` konteynerinde (hedef: `python_mssql`) import edilir.

Bağlantı bilgileri `MSSQL_*` ortam değişkenlerinden okunur. NEREYE bağlanıldığını
ORTAM belirler, kod değil (2026-12-19):
  - dev  → yerel sahanlık konteyneri (compose.override.yaml `environment:`)
  - prod → kurumsal MSSQL sunucusu (compose.prod.yaml `env_file: deploy/veri.env`)

Tek isim takımı kullanılmasının sebebi: aktarım betiğinin kaynağın nerede olduğunu
bilmesi GEREKMİYOR. İki ayrı değişken takımı (MSSQL_* / MSSQL_KAYNAK_*) olsaydı
betiğin hangisini kullanacağına karar vermesi gerekirdi ve prod'da yanlış olanı
seçmek sessiz bir hata olurdu.
"""

from __future__ import annotations

import os

import pyodbc

# ODBC 18 VARSAYILAN OLARAK ŞİFRELEME İSTER ve sertifikayı doğrular. Sahanlık
# konteyneri kendi imzalı sertifika üretiyor; `TrustServerCertificate=yes`
# olmadan bağlantı "SSL Provider: certificate verify failed" ile reddedilir.
# Uzak sunucu için bu ayar ÇAĞRIDA ayrıca düşünülmeli (gerçek sertifika varsa
# kapatılmalı) — bu yüzden parametre, sabit değil.
_SURUCU = "ODBC Driver 18 for SQL Server"


def _baglanti_dizgisi(
    host: str,
    port: str,
    database: str,
    user: str,
    password: str,
    *,
    sertifikaya_guven: bool,
) -> str:
    return (
        f"DRIVER={{{_SURUCU}}};"
        f"SERVER={host},{port};"
        f"DATABASE={database};"
        f"UID={user};"
        f"PWD={password};"
        f"Encrypt=yes;"
        f"TrustServerCertificate={'yes' if sertifikaya_guven else 'no'};"
    )


def _baglan(dizgi: str) -> pyodbc.Connection:
    conn = pyodbc.connect(dizgi)

    # TÜRKÇE KARAKTER TUZAĞI: SQL Server `NVARCHAR` kolonları UTF-16LE kullanır.
    # Bu üç satır olmadan pyodbc bazı platformlarda yanlış çözerek "Ö/ğ/ş/İ"
    # karakterlerini bozuyor — ve hata vermiyor, SESSİZCE bozuyor. Projede
    # MySQL tarafında `--default-character-set=utf8mb4`'ün karşılığı budur.
    #
    # YAZMA YÖNÜ DE UTF-16LE OLMALI (2026-12-19, çalıştırarak bulundu): burada önce
    # `setencoding("utf-8")` yazılmıştı ve OKUMADA sorun çıkarmıyordu — gidiş-dönüş testi
    # Türkçe adları doğru getiriyordu. Kusur yalnızca `fast_executemany` ile TOPLU YAZMADA
    # ortaya çıktı: pyodbc parametreleri SQL_WVARCHAR olarak bağlıyor, utf-8 baytları
    # UTF-16 sanılıyor ve farklı değerler aynı çöpe dönüşüyor. Somut belirti, PK çakışması
    # olarak gelen CJK karakterliydi: "duplicate key value is (〲㘱㔶㘲)".
    conn.setdecoding(pyodbc.SQL_CHAR, encoding="utf-8")
    conn.setdecoding(pyodbc.SQL_WCHAR, encoding="utf-16le")
    conn.setencoding(encoding="utf-16le")

    return conn


def mssql_baglantisi() -> pyodbc.Connection:
    """Kaynak MSSQL'e bağlanır — dev'de yerel sahanlık, prod'da kurumsal sunucu.

    Eksik yapılandırmada AÇIK hata verir: boş bir host ile bağlanmak anlaşılmaz bir
    ODBC hatası üretiyor, `MSSQL_PASSWORD` yoksa da ham `KeyError`.
    """
    if not os.environ.get("MSSQL_HOST"):
        raise RuntimeError(
            "MSSQL_HOST tanımsız. Dev'de compose.override.yaml bunu `mssql` olarak verir; "
            "prod'da deploy/veri.env doldurulmalı (şablon: deploy/veri.env.example)."
        )
    return _baglan(
        _baglanti_dizgisi(
            host=os.environ["MSSQL_HOST"],
            port=os.environ.get("MSSQL_PORT", "1433"),
            database=os.environ.get("MSSQL_DATABASE", "kym_db"),
            user=os.environ.get("MSSQL_USER", "sa"),
            password=os.environ["MSSQL_PASSWORD"],
            # Yerel sahanlık KENDİ İMZALI sertifika üretiyor, bu yüzden varsayılan
            # "güven". Kurumsal sunucuda geçerli sertifika varsa
            # MSSQL_SERTIFIKA_DOGRULA=1 ile doğrulama açılabilir.
            sertifikaya_guven=os.environ.get("MSSQL_SERTIFIKA_DOGRULA", "0") != "1",
        )
    )
