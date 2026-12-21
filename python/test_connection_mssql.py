"""MSSQL sahanlık bağlantısını ve Türkçe karakter aktarımını doğrular.

    docker compose --profile veri exec aktarim python test_connection_mssql.py

`test_connection.py`'nin MSSQL karşılığı. Sürüm bilgisinin yanında Türkçe
karakter testi de yapıyor: bağlantı "çalışıyor" görünüp kodlamanın sessizce
bozulması bu projede MySQL tarafında yaşanmış bir hata sınıfı.
"""

from __future__ import annotations

from db_mssql import mssql_baglantisi


def main() -> None:
    beklenen = "ÖĞRENCİ İşÇĞÜıöşçğü"

    with mssql_baglantisi() as conn:
        cursor = conn.cursor()

        cursor.execute("SELECT @@VERSION")
        print("MSSQL bağlantısı başarılı.")
        print(cursor.fetchone()[0].splitlines()[0])

        # N öneki ZORUNLU: onsuz literal VARCHAR olur ve Türkçe karakterler
        # sunucunun code page'ine göre "?" olarak düşer.
        cursor.execute("SELECT CAST(N'ÖĞRENCİ İşÇĞÜıöşçğü' AS NVARCHAR(50))")
        gelen = cursor.fetchone()[0]

        if gelen == beklenen:
            print(f"Türkçe karakter aktarımı doğru: {gelen}")
        else:
            raise SystemExit(
                f"KODLAMA BOZUK — beklenen {beklenen!r}, gelen {gelen!r}. "
                "db_mssql.py'deki setdecoding ayarları gözden geçirilmeli."
            )


if __name__ == "__main__":
    main()
