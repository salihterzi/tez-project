"""
Öğrenci Erişim Özeti — Günlük Toplayıcı
====================================================
`DailyTriggerEvaluator`'ın (PHP, T1-T4 karar motoru) OKUDUĞU `ogrenci_erisim_ozeti`
tablosunu, `materyal_erisim_log`/`sinav_sonucu`'ndan (aktif `(yil, donem)` için) türetip
yazar. `OgrenciErisimOzeti` entity'sinin docblock'u bu scripti ZATEN varsayıyordu
("Python tarafında çalışan bir pipeline... günlük... TOPTAN yeniler") ama hiçbir zaman
yazılmamıştı (2026-10-18'de fark edildi) — DB'deki satırlar o güne kadar tek seferlik/elle
yazılmış, bir daha hiç güncellenmeyen bir kopyaydı.

Gün/saat pipeline'larından (`mesaj_zamanlamasi_hibrit.py` / `_gun_hibrit.py`) FARKLI olarak:
  - Seçenek A/B/C gibi bir kişiselleştirme kararı YOK — sadece ham sayma/MIN/MAX, hiç
    mixedlm/top-N yok.
  - Çıktı `student_profile`'a değil, Doctrine'in YÖNETTİĞİ `ogrenci_erisim_ozeti` tablosuna
    yazılır — bu tablo PHP'nin (okuyan tarafın) ŞEMASINI tanımladığı bir entity,
    `saat_tahmini_gecmisi`/`gun_tahmini_gecmisi`'nin aksine (onlar PHP'nin hiç bilmediği,
    Python'un kendi yönettiği tablolar) — bu script tabloyu OLUŞTURMAZ, zaten migration'la
    var olduğunu varsayar.
  - "Bugün"e göre KAYAN PENCERE (bu_hafta/geçen_hafta/kümülatif) olduğu için, PHP'nin
    `app:degerlendir-gunluk-tetikleyiciler`'ı ile AYNI "bugün"le (gerçek ya da simüle
    `--tarih`) çalıştırılmalı — bkz. `main()`'in `bugun` parametresi. Üretimde bu script
    PHP job'ından HEMEN ÖNCE (aynı güne ait) çalışmalı.

KULLANIM (python container'ı içinde):
    docker compose exec python python ogrenci_erisim_ozeti.py

    # Simüle bir "bugün" ile (PHP'nin --tarih'iyle AYNI tarih verilmeli):
    docker compose exec python python -c "
    import ogrenci_erisim_ozeti as o
    o.main(yil=2024, donem=2, bugun='2025-05-01')
    "
"""

import importlib.util
import pathlib
import warnings

import pandas as pd

from db import get_connection, get_engine
from kosum import kosum

warnings.filterwarnings('ignore')

_pipeline_path = pathlib.Path(__file__).parent / "mesaj_zamanlamasi_pipeline-v2.py"
_spec = importlib.util.spec_from_file_location("mesaj_zamanlamasi_pipeline_v2", _pipeline_path)
pipeline = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(pipeline)


# =====================================================================
# ÖZET HESABI
# =====================================================================

def ozet_hesapla(mat, sin, dem, bugun):
    """Her öğrenci için (dem'deki TÜM kayıtlı öğrenciler, mat/sin'de hiç satırı olmayanlar
    DAHİL -- T1'in "hiç erişim yok" durumunu doğal olarak kapsasın diye, ayrı bir cold-start
    adımına gerek kalmadan) ilk/son erişim ve bu hafta/geçen hafta/kümülatif erişim sayısını
    hesaplar.

    `bugun` HARİÇ tutulur (yalnızca `islem_zamani < bugun` olan olaylar sayılır) --
    `DailyTriggerEvaluator::evaluateAll()`'ın `$today->setTime(0,0)` ile aynı "bugünün
    başlangıcına kadarki geçmiş" semantiğiyle hizalı olsun diye (gece 02:30 çalışan job,
    bugünün henüz oluşmamış erişimini zaten sayamaz).

    ÜÇ haftalık pencere hesaplanır (2026-11-06, kullanıcı kararı):
      bu_hafta     = [bugun-7,  bugun)
      gecen_hafta  = [bugun-14, bugun-7)
      onceki_hafta = [bugun-21, bugun-14)   <-- T3'ün İKİNCİ yarılanma karşılaştırması için

    `onceki_hafta` niye eklendi: T3 eskiden yalnızca bu_hafta < gecen_hafta * 0.5 soruyordu.
    2024-2025 bahar verisinde bu kural öğrenci-günlerin %55.4'ünde, öğrencilerin %95.1'inde
    tetikleniyordu -- yani "yarılanma" bu popülasyonda anomali degil olagan haftalik
    dalgalanma. Tek bir karsilastirma, gecici bir dusus ile kalici bir egilimi ayirt edemiyor.
    Iki ardisik yarilanma sarti tetiklenmeyi %12.1 gun / %41.7 ogrenciye indiriyor ve ileri
    yonlu isabeti de artiriyor (tetiklenme sonrasi 7 gun sessizlik kaldiraci 1.37x -> 1.71x).

    Döner: {ogrenci_no: {'ilk_erisim', 'son_erisim', 'bu_hafta', 'gecen_hafta',
                         'onceki_hafta', 'kumulatif'}}.
    """
    # SINAV GÜNLERİ BİLEREK ELENMİYOR (2026-12-31, kullanıcı kararı). Zamanlama
    # modellerinde eleniyor (`oznitelik_olustur(..., sinav_gunlerini_haric_tut=True)`,
    # İP-F/Z15) — burada ELENMEMELİ, çünkü iki hat farklı soru soruyor: zamanlama
    # "mesajı ne zaman göndereyim" (sınav günü verisi kullanılamaz, o günlerde hiç
    # mesaj gitmiyor), tetikleyiciler "öğrenci kopuyor mu" (sınav günü girişi GERÇEK
    # bir etkileşim kanıtı).
    #
    # Elenseydi ölçüldü (`gerekce/sinav_gunu_tetikleyici.py` TABLO 3): 2.402 öğrencinin
    # `son_erisim`'i NULL olur ve T1'in "hiç erişim yok" kümesine girerdi; 11.086
    # öğrencininki geriye kayardı, 2.702'sinde >= 7 gün — tek başına T2 eşiğini geçirir.
    # Yani sınav günü sisteme GİREN öğrenciye "hiç giriş yapmamışsınız" denirdi.
    #
    # KABUL EDİLEN BEDEL: T3 tetiklenmelerinin %14,2'si (ayrı öğrenci-hafta) sınav
    # haftası şişmesinin yapaylığı — bkz. `DailyTriggerEvaluator::T3_DUSUS_ORANI`.
    # BURAYA SÜZGEÇ EKLEMEYİN: T3'ü düzeltirken T1/T2'yi bozar.
    olaylar = pipeline.mat_sin_birlestir(mat, sin)[['ogrenci_no', 'islem_zamani']]

    bu_hafta_baslangic = bugun - pd.Timedelta(days=7)
    gecen_hafta_baslangic = bugun - pd.Timedelta(days=14)
    onceki_hafta_baslangic = bugun - pd.Timedelta(days=21)

    kumulatif_olaylar = olaylar[olaylar['islem_zamani'] < bugun]
    bu_hafta_olaylar = kumulatif_olaylar[kumulatif_olaylar['islem_zamani'] >= bu_hafta_baslangic]
    gecen_hafta_olaylar = kumulatif_olaylar[
        (kumulatif_olaylar['islem_zamani'] >= gecen_hafta_baslangic)
        & (kumulatif_olaylar['islem_zamani'] < bu_hafta_baslangic)
    ]
    onceki_hafta_olaylar = kumulatif_olaylar[
        (kumulatif_olaylar['islem_zamani'] >= onceki_hafta_baslangic)
        & (kumulatif_olaylar['islem_zamani'] < gecen_hafta_baslangic)
    ]

    ilk_erisim = kumulatif_olaylar.groupby('ogrenci_no')['islem_zamani'].min()
    son_erisim = kumulatif_olaylar.groupby('ogrenci_no')['islem_zamani'].max()
    bu_hafta_sayim = bu_hafta_olaylar.groupby('ogrenci_no').size()
    gecen_hafta_sayim = gecen_hafta_olaylar.groupby('ogrenci_no').size()
    onceki_hafta_sayim = onceki_hafta_olaylar.groupby('ogrenci_no').size()
    kumulatif_sayim = kumulatif_olaylar.groupby('ogrenci_no').size()

    sonuc = {}
    for ogrenci_no in dem['ogrenci_no']:
        sonuc[int(ogrenci_no)] = {
            'ilk_erisim': ilk_erisim.get(ogrenci_no),
            'son_erisim': son_erisim.get(ogrenci_no),
            'bu_hafta': int(bu_hafta_sayim.get(ogrenci_no, 0)),
            'gecen_hafta': int(gecen_hafta_sayim.get(ogrenci_no, 0)),
            'onceki_hafta': int(onceki_hafta_sayim.get(ogrenci_no, 0)),
            'kumulatif': int(kumulatif_sayim.get(ogrenci_no, 0)),
        }

    return sonuc


# =====================================================================
# YAZMA: ogrenci_erisim_ozeti (PHP tarafının okuduğu, Doctrine-yönetimli tablo)
# =====================================================================

def erisim_ozetini_yaz(ozet):
    """Hesaplanan özeti `ogrenci_erisim_ozeti`'ye yazar (upsert, PK=student_id) -- CSV'ye
    YAZMAZ (diğer pipeline çıktılarıyla aynı kullanıcı kararı). `saat_tahmini_gecmisi`/
    `gun_tahmini_gecmisi`'nin aksine bu tablonun ŞEMASINI yönetmiyoruz -- zaten migration'la
    var, burada sadece upsert yapılıyor.

    Döner: yazılan öğrenci satırı sayısı.
    """
    simdi = pd.Timestamp.now().to_pydatetime()

    satirlar = [
        (
            ogrenci_no,
            deger['ilk_erisim'].to_pydatetime() if pd.notna(deger['ilk_erisim']) else None,
            deger['son_erisim'].to_pydatetime() if pd.notna(deger['son_erisim']) else None,
            deger['bu_hafta'],
            deger['gecen_hafta'],
            deger['onceki_hafta'],
            deger['kumulatif'],
            simdi,
        )
        for ogrenci_no, deger in ozet.items()
    ]

    sorgu = """
        INSERT INTO ogrenci_erisim_ozeti
            (student_id, ilk_erisim_tarihi, son_erisim_tarihi, bu_hafta_erisim_sayisi,
             gecen_hafta_erisim_sayisi, onceki_hafta_erisim_sayisi,
             donem_kumulatif_erisim_sayisi, guncellenme_tarihi)
        VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE
            ilk_erisim_tarihi = VALUES(ilk_erisim_tarihi),
            son_erisim_tarihi = VALUES(son_erisim_tarihi),
            bu_hafta_erisim_sayisi = VALUES(bu_hafta_erisim_sayisi),
            gecen_hafta_erisim_sayisi = VALUES(gecen_hafta_erisim_sayisi),
            onceki_hafta_erisim_sayisi = VALUES(onceki_hafta_erisim_sayisi),
            donem_kumulatif_erisim_sayisi = VALUES(donem_kumulatif_erisim_sayisi),
            guncellenme_tarihi = VALUES(guncellenme_tarihi)
    """
    with get_connection() as conn, conn.cursor() as cursor:
        cursor.executemany(sorgu, satirlar)
        conn.commit()

    return len(satirlar)


# =====================================================================
# ANA AKIŞ
# =====================================================================

def main(yil=2024, donem=2, bugun=None):
    """`bugun`: PHP'nin `app:degerlendir-gunluk-tetikleyiciler --tarih`'iyle AYNI (gerçek ya
    da simüle) tarih verilmeli -- bu_hafta/geçen_hafta/kümülatif tamamen bu tarihe göre kayan
    pencerelerdir. `None` ise gerçek bugünün tarihi kullanılır (saat kısmı sıfırlanır, PHP'nin
    `setTime(0,0)`'ıyla hizalı)."""
    bugun = (pd.Timestamp(bugun) if bugun is not None else pd.Timestamp.now()).normalize()

    engine = get_engine()

    print(f"1) Veri yükleniyor ({yil}/{donem}), bugün={bugun.date()}...")
    mat, sin, dem = pipeline.veriyi_yukle(engine, yil=yil, donem=donem)

    print("2) Özet hesaplanıyor (ilk/son erişim, bu hafta/geçen hafta/kümülatif erişim)...")
    ozet = ozet_hesapla(mat, sin, dem, bugun)

    hic_erisimi_olmayan = sum(1 for d in ozet.values() if d['ilk_erisim'] is None)
    print(f"   {len(ozet)} öğrenci işlendi, {hic_erisimi_olmayan} tanesinin "
          f"(bugüne kadar) hiç erişimi yok (T1 adayı).")

    print("3) ogrenci_erisim_ozeti yazılıyor...")
    yazilan = erisim_ozetini_yaz(ozet)
    print(f"Yazıldı: {yazilan} öğrenci satırı.")


if __name__ == "__main__":
    # Koşum kaydı (2026-12-20): gece hattının sessizce durup durmadığını `kosum_gecmisi`
    # tablosundan görebilmek için. İş mantığına DOKUNMUYOR — yalnızca main()'i sarıyor.
    with kosum("ogrenci_erisim_ozeti"):
        main()
