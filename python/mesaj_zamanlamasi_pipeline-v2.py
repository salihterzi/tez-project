"""
Mesaj Zamanlaması Tahmin Pipeline'ı
=====================================
Metodoloji: mesaj_zamanlamasi_metodoloji_README.md dosyasındaki Adım 1-8'i uygular.

KULLANIM (python container'ı içinde):
    docker compose up -d python
    docker compose exec python python mesaj_zamanlamasi_pipeline-v2.py

Veritabanı bağlantısı elle girilmez — `db.py`'deki `get_engine()` üzerinden, compose.yaml'ın
`python` servisine enjekte ettiği DATABASE_URL ortam değişkeninden okunur (python/README.md'ye
bakın). Yeni bağımlılık gerekiyorsa python/requirements.txt'e ekleyip imajı yeniden build edin.
"""

import argparse
import pandas as pd
import numpy as np
import patsy
import warnings

from dataclasses import dataclass
from db import get_engine

warnings.filterwarnings('ignore')

# =====================================================================
# KONFIGÜRASYON
# =====================================================================

@dataclass(frozen=True)
class DonemTakvimi:
    """Bir dönemin sınav takvimi. Her dönemin sınav tarihleri farklı olduğundan
    (kademeli güncelleme: yeni dönem başladıkça pipeline o dönemin kendi takvimiyle
    yeniden çalıştırılır), bu artık modül sabiti değil, main()'e parametre olarak
    geçilen bir değerdir.
    """
    ara_sinav_baslangic: pd.Timestamp
    ara_sinav_bitis: pd.Timestamp
    final_baslangic: pd.Timestamp
    final_bitis: pd.Timestamp

    # Sınav öncesi penceresinin kaç gün sürdüğü. **VARSAYILANI YOK** (2027-01-01, Z24):
    # her dönem bu değeri AÇIKÇA vermek zorunda.
    #
    # NİÇİN VARSAYILAN KALDIRILDI: kusurun kaynağı tam olarak sessiz mirastı. Alan
    # `= 7` varsayılanıyla tanımlıydı, `BAHAR_2024_TAKVIMI` onu hiç vermiyordu ve
    # dolayısıyla TÜM kalibrasyon 7 günlük pencerede koştu; oysa üretimin `term_phases`
    # tablosu (TERM_ID = 1) Ara_Sinav_Oncesi/Final_Oncesi'yi **14 gün** tanımlıyor
    # (`reports/method.md` §7.14). Varsayılan kaldıkça aynı sapma yeni dönemde
    # tekrarlanırdı; artık vermeyen kod DÜŞER.
    #
    # DEĞERİN KENDİSİ ÖLÇÜLDÜ: `gerekce/sinav_oncesi_pencere.py` — sınava hizalanmış
    # 7 günlük bloklarda son hafta ara sınavda 1,85x / finalde 1,84x; ikinci hafta ara
    # sınavda arka plan sürüklenmesinin 2,61 katı (finalde 1,05 — ayırt edilemiyor).
    # Yani sınav hazırlığı rejimi iki hafta önce başlıyor; kanıt ASİMETRİK, esas olarak
    # ara sınavdan geliyor ve tezde böyle beyan edilmeli.
    sinav_oncesi_pencere_gun: int

    @property
    def ara_sinav_oncesi_baslangic(self):
        # sınav öncesi pencere: sınav gününün kendisi "öncesi" penceresine dahildir,
        # sınav SONRASI ayrı bir faz değil, normal_hafta'nın parçası sayılır.
        return self.ara_sinav_baslangic - pd.Timedelta(days=self.sinav_oncesi_pencere_gun)

    @property
    def final_oncesi_baslangic(self):
        return self.final_baslangic - pd.Timedelta(days=self.sinav_oncesi_pencere_gun)

    def sinav_gunu_mu(self, t):
        """`t` (Timestamp ya da Timestamp Serisi) sınav GÜNLERİNDEN birine mi düşüyor.

        Sınav günleri `ara_sinav_baslangic..ara_sinav_bitis` ve `final_baslangic..
        final_bitis` aralıklarıdır; `faz_ata()` bunları "sınav öncesi" penceresinin
        İÇİNDE sayar (sınav gününün kendisi öncesi penceresine dahildir). Bu metot
        onları ayrıca işaretleyebilmek içindir — bkz. `oznitelik_olustur()`'un
        `sinav_gunlerini_haric_tut` parametresi.
        """
        return (((t >= self.ara_sinav_baslangic) & (t <= self.ara_sinav_bitis))
                | ((t >= self.final_baslangic) & (t <= self.final_bitis)))


# 2024/2 bahar dönemi (DB'deki mevcut veri) — varsayılan/geriye dönük uyumluluk
BAHAR_2024_TAKVIMI = DonemTakvimi(
    ara_sinav_baslangic=pd.Timestamp('2025-04-19'),
    ara_sinav_bitis=pd.Timestamp('2025-04-20 23:59:59'),
    final_baslangic=pd.Timestamp('2025-05-24'),
    final_bitis=pd.Timestamp('2025-05-25 23:59:59'),
    # 2027-01-01 (Z24): 7 → 14. Önceden bu satır YOKTU ve varsayılan 7 sessizce miras
    # alınıyordu; pencere ölçüldü ve 14 çıktı (yukarıdaki alan notuna bakın). Bu tek
    # satır FAZ atamasını değiştirir, dolayısıyla gün ve dilim modellerinin çıktısını
    # da — ikisi de yeni `HESAP_SURUMU` ile yeniden koşuldu.
    sinav_oncesi_pencere_gun=14,
)

# 2027/1 bahar dönemi — yeni dönem simülasyonu (2026-10-18, kullanıcı kararı). Sınav günleri
# `term_phases` tablosundaki (TERM_ID=1) GERÇEK Sinav_Gunu aralıklarıyla birebir aynı
# (2027-04-10/11 ara, 2027-05-29/30 final); sinav_oncesi_pencere_gun=14 de aynı tablodaki
# Ara_Sinav_Oncesi/Final_Oncesi aralıklarının (14 gün) başlangıcını TAM olarak üretir.
BAHAR_2027_TAKVIMI = DonemTakvimi(
    ara_sinav_baslangic=pd.Timestamp('2027-04-10'),
    ara_sinav_bitis=pd.Timestamp('2027-04-11 23:59:59'),
    final_baslangic=pd.Timestamp('2027-05-29'),
    final_bitis=pd.Timestamp('2027-05-30 23:59:59'),
    sinav_oncesi_pencere_gun=14,
)

# Dönem takvimi kaydı: yeni bir dönem eklendiğinde (materyal_erisim_log/sinav_sonucu'na
# o dönemin verisi girdiğinde) buraya (yil, donem) -> DonemTakvimi eklenmeli. Gün modelinin
# (mesaj_zamanlamasi_gun_hibrit.py) aktif dönem DIŞINDAKİ geçmiş dönemleri otomatik DB'den
# hesaplayıp önsel (Seçenek C) olarak kullanabilmesi için, her geçmiş dönemin kendi FAZ
# atamasına ihtiyacı var -- takvim kaydı olmayan bir dönem atlanır (bkz. o script'in
# gecmis_donemleri_hesapla_ve_yaz() fonksiyonu).
TAKVIM_KAYITLARI = {
    (2024, 2): BAHAR_2024_TAKVIMI,
    (2027, 1): BAHAR_2027_TAKVIMI,
}

FAZLAR = ['normal_hafta', 'ara_sinav_oncesi', 'final_oncesi']


def tum_donem_kombinasyonlarini_bul(engine):
    """`materyal_erisim_log` ve `sinav_sonucu`'nda görülen tüm (yil, donem) çiftlerini
    (en yeniden en eskiye sıralı) döner. Gün modelinin geçmiş dönem taramasında
    ("aktif dönem dışındaki dönemler için de hesaplama yapılmalı" -- kullanıcı kararı)
    kullanılır.
    """
    sorgu = """
        SELECT DISTINCT yil, donem FROM (
            SELECT yil, donem FROM materyal_erisim_log
            UNION
            SELECT yil, donem FROM sinav_sonucu
        ) t
        ORDER BY yil DESC, donem DESC
    """
    df = pd.read_sql(sorgu, engine)
    return list(df[['yil', 'donem']].itertuples(index=False, name=None))

MIN_GOZLEM_ESIGI = 4          # bireysel modele dahil olmak için min. materyal erişimi

# =====================================================================
# 1. VERİ YÜKLEME (Adım 1)
# =====================================================================

def veriyi_yukle(engine, yil, donem):
    materyal_sorgu = f"""
        SELECT ogrenci_no, ders_kodu, yil, donem, materyal_tipi, unite_no, islem_zamani
        FROM materyal_erisim_log
        WHERE yil = {yil} AND donem = {donem}
    """
    sinav_sorgu = f"""
        SELECT ogrenci_no, ders_kodu, yil, donem, puan, sure, islem_zamani
        FROM sinav_sonucu
        WHERE yil = {yil} AND donem = {donem}
    """
    demografik_sorgu = """
        SELECT ogrenci_no, cinsiyet, dogum_tarihi
        FROM ogrenci
    """
    mat = pd.read_sql(materyal_sorgu, engine)
    sin = pd.read_sql(sinav_sorgu, engine)
    dem = pd.read_sql(demografik_sorgu, engine)

    mat['islem_zamani'] = pd.to_datetime(mat['islem_zamani'])
    sin['islem_zamani'] = pd.to_datetime(sin['islem_zamani'])
    return mat, sin, dem


def mat_sin_birlestir(mat, sin):
    """Materyal erişimi (materyal_erisim_log) ve sınav erişimini (sinav_sonucu)
    TEK bir davranışsal olay günlüğünde birleştirir — zamanlama modeli için
    ikisi de "öğrencinin platformla ne zaman etkileşime girdiği" sinyali
    sayılır. Ortak olmayan kolonlar (materyal_tipi/unite_no vs puan/sure)
    zamanlama analizinde hiç kullanılmadığı için atılır; hangi kaynaktan
    geldiği 'etkinlik_tipi' kolonuyla korunur (izlenebilirlik için).

    Bilinçli varsayım: sinav_sonucu.islem_zamani sınavın ÇÖZÜLDÜĞÜ an anlamına
    gelir — materyal erişiminden farklı olarak bu, öğrencinin tamamen serbestçe
    seçtiği bir zaman olmayabilir (sınav belirli bir pencerede açık olabilir).
    Bu varsayım tezde açıkça belirtilmelidir; iki kaynak "ne zaman platforma
    dokunuyor" anlamında birleştiriliyor, "ne zaman gönüllü çalışıyor"
    anlamında birebir eşdeğer sayılmıyor.
    """
    ortak_kolonlar = ['ogrenci_no', 'ders_kodu', 'yil', 'donem', 'islem_zamani']
    mat_ = mat[ortak_kolonlar].copy()
    mat_['etkinlik_tipi'] = 'materyal'
    sin_ = sin[ortak_kolonlar].copy()
    sin_['etkinlik_tipi'] = 'sinav'
    return pd.concat([mat_, sin_], ignore_index=True)


# =====================================================================
# 2. ÖZNİTELİK MÜHENDİSLİĞİ (Adım 1 devamı — göreli zaman + faz)
# =====================================================================

def oznitelik_olustur(mat, takvim, sinav_gunlerini_haric_tut=False):
    """Göreli zaman + FAZ öznitelikleri.

    `sinav_gunlerini_haric_tut` (2026-12-30, İP-F — plan F4): sınav GÜNLERİNE düşen
    olaylar düşürülür. NİÇİN: dört sınav günü dönemin tüm etkinliğinin **%13,9'unu**
    taşıyor (577.274 olay, diğer günlerin günlük ortalamasının **5,8 katı**) ve saat
    deseni geceye kayık; dâhil edildiklerinde sınav öncesi fazının popülasyon dilimini
    tek başlarına **Gece**'ye çekiyorlar, hariç tutulunca **Öğleden sonra** oluyor —
    ON SAATLİK fark.

    MODELİN GÖRDÜĞÜ PAY DAHA DÜŞÜK: %13,9 HAM OLAY payıdır; dilim modelinin kendi
    biriminde (ayrı öğrenci-faz-gün-dilim) düşen pay **%11,4**'tür (91.718 / 801.771).
    Fark, sınav gününde aynı dilimde arka arkaya yenilenen sayfaların tek birime
    inmesinden geliyor. Tezde birim düzeyi pay kullanılmalı — karar birimler üzerinden
    veriliyor.

    Beş tablonun tamamı: `python/gerekce/ipf_sinav_gunu_elemesi.py` (düşen hacim · sınav
    günlerinin dilim dağılımı · faz bazında popülasyon dilimi dâhil↔hariç · sınav olayının
    kirletici OLMADIĞI · bedeli). Gün ekseninin karşılığı `gerekce/gun_ekseni.py` TABLO 2-3.
    Üretimde o günlerde zaten HİÇ proaktif mesaj gitmiyor (`Phase::SinavGunu`),
    dolayısıyla o günler gönderim saatini bilgilendirmemeli.

    VARSAYILAN `False` — geriye dönük davranış DEĞİŞMEZ. Yalnızca saat/dilim modeli
    (`mesaj_zamanlamasi_hibrit.py`) açıkça `True` geçer; `pipeline-v2.py`'nin kendi
    `main()`'i ve gün modeli dokunulmadan kalır (gün modelinde sınav günü etkisi ayrıca
    sınanmalı — `TODO.md`).

    DİKKAT: bu filtre sınav *OLAYLARINI* değil sınav *GÜNLERİNİ* eler. Sınav olaylarının
    kendisi kirletici DEĞİLDİR (plan F5: `sinav_sonucu`'nun dilim dağılımı %13,4/%30,4/
    %26,8/%29,3, aynı penceredeki materyal erişimi %13,0/%28,4/%28,3/%30,3 — neredeyse
    birebir). Kirleten şey o günlerdeki genel etkinlik yoğunluğudur.

    O DÖRTLÜLER HAM OLAY payıdır. Aynı karşılaştırma modelin kendi biriminde yeniden
    koşuldu (`gerekce/ipf_sinav_gunu_elemesi.py` TABLO 4): materyal %16,1/%26,4/%27,7/%29,8,
    sınav olayı %17,6/%25,6/%25,3/%31,6 — en büyük fark **2,5 puan**. Mutlak sayılar birim
    tanımıyla değişiyor, SONUÇ değişmiyor: iki dağılım birbirine yakın, dolayısıyla filtrenin
    günü eliyor olması (olayı değil) doğru tasarımdır.
    """
    mat = mat.copy()

    if sinav_gunlerini_haric_tut:
        once = len(mat)
        mat = mat.loc[~takvim.sinav_gunu_mu(mat['islem_zamani'])].copy()
        print(f"    [İP-F] sınav günleri elendi: {once - len(mat):,} olay düştü "
              f"({100 * (once - len(mat)) / once:.1f}%), kalan {len(mat):,}")
    mat['saat'] = mat['islem_zamani'].dt.hour + mat['islem_zamani'].dt.minute / 60
    mat['gun_index'] = mat['islem_zamani'].dt.dayofweek  # 0=Pazartesi

    # dairesel saat bileşenleri (23:00-01:00 yakınlığını korumak için)
    saat_rad = mat['saat'] / 24 * 2 * np.pi
    mat['saat_sin'] = np.sin(saat_rad)
    mat['saat_cos'] = np.cos(saat_rad)

    def faz_ata(t):
        if takvim.ara_sinav_oncesi_baslangic <= t <= takvim.ara_sinav_bitis:
            return 'ara_sinav_oncesi'
        elif takvim.final_oncesi_baslangic <= t <= takvim.final_bitis:
            return 'final_oncesi'
        return 'normal_hafta'

    mat['FAZ'] = mat['islem_zamani'].apply(faz_ata)
    return mat


def demografik_hazirla(dem):
    dem = dem.copy()
    dem['dogum_tarihi'] = pd.to_datetime(dem['dogum_tarihi'])
    dem['yas'] = ((pd.Timestamp.now() - dem['dogum_tarihi']).dt.days / 365.25).round(1)
    return dem


# =====================================================================
# MODELLEME YARISI SİLİNDİ (2026-12-31)
# =====================================================================
# Bu modül 2026-12-31'e kadar hem VERİ (yükleme + öznitelik) hem MODEL (mixedlm/BLUP, cold
# start, Seçenek A/B) taşıyordu. Modelleme yarısının tek kullanıcısı emekli saat modeliydi
# (`arsiv/mesaj_zamanlamasi_hibrit-emekli-20261231.py`); üretimdeki dilim ve gün modelleri
# buradan YALNIZCA şunları okuyor:
#
#   TAKVIM_KAYITLARI · BAHAR_* · FAZLAR · MIN_GOZLEM_ESIGI
#   veriyi_yukle() · mat_sin_birlestir() · oznitelik_olustur() · demografik_hazirla()
#   tum_donem_kombinasyonlarini_bul()
#
# SİLİNENLER: `MIN_FAZ_GOZLEM_ESIGI` · `COLD_START_ALPHA` · `PRIOR_AGIRLIK_MANUEL` ·
# `icc_hesapla()` · `devamlilik_raporu()` · `rastgele_egim_icin_veri_yeterli_mi()` ·
# `model_kur_ve_tahmin_et_secenek_b()` · `_sabit_etki_terimlerini_sec()` ·
# `model_kur_ve_tahmin_et()` · `cold_start_tahmin()` · `ondalik_saat_to_hhmm()` · `main()`
#
# NİÇİN: kullanıcı kararı — *"emekli olanları kaldırmalıyız, kafa karıştırıyor."* Ölü kodun
# canlı bir modülün içinde durması, okuyanın hangi yöntemin yürürlükte olduğunu ayırt
# edememesine yol açıyordu. `statsmodels` import'u da bu temizlikle düştü; artık bu modülü
# import eden her betik biraz daha hızlı açılıyor.
#
# Eski hâli: `arsiv/` ve git geçmişi. Modelin ne ürettiği `saat_tahmini_gecmisi` tablosunda.
