# -*- coding: utf-8 -*-
"""Gözlenen gönderim saati — MODAL DİLİM + BEŞ KADEMELİ ZİNCİR (2026-12-30).

Tasarım ve gerekçeler: `reports/zamanlama-dilim-plani.md`
Değişken kararları:     `reports/degisken_kararlari.md` (md. Y1, Y2, Y3, Y4, 10)
Uygulama listesi:       `reports/zamanlama-uygulama-listesi.md` (İP-A, İP-G, T1, T2, T3)

`mesaj_zamanlamasi_hibrit.py`'NİN YERİNE GEÇER. O dosya SİLİNMEDİ (üretimdeki mevcut
`observed_time_window_*` değerlerini o üretti, tezde yöntem karşılaştırması için gerekli)
ama CRON'DAN ÇIKARILDI — iki betik aynı kolonlara yazarsa hangisinin kazandığı koşum
sırasına kalır.

===========================================================================
NİÇİN SÜREKLİ KESTİRİM BIRAKILDI
===========================================================================
Eski yöntem dairesel (sin/cos) karma etkiler modeliyle sürekli bir SAAT kestiriyordu.
İki sorun ölçüldü:

  * K6 — iki tepeli öğrencide dairesel ortalama tepelerin ARASINA düşüyor. Örnek
    (204206244): tahmin 06:13, oysa kütlesi 00-06 VE 12-17'de. Hiçbir tepeye değmiyor.
  * F1 — öğrencilerin baskın bir zaman dilimi YOK: modal dilim, öğrencinin etkinliğinin
    yalnızca %48'ini (sınav fazlarında %42) kapsıyor. Dakika hassasiyetinde bir saat
    kestirmek, taşımadığı bir kesinlik iddia etmek demek.

Dilim KATEGORİKTİR ve sayımla bulunur: ortalama alınmadığı için dairesel ortalama
sapmasına bağışıktır. Gönderim saati dilimin BAŞIDIR (plan §2.1).

===========================================================================
ZİNCİR (plan §2.3) — HARMAN DEĞİL, İLK UYGUN KADEME ALINIR
===========================================================================
    GEÇEN YIL KAYDI VAR MI?  (aynı dönem · aynı faz · yöntem = BİREYSEL)
    │
    ├─ VAR  ──► bu dönem birim >= GECMIS_BIRAKMA_ESIGI (= 4) ?
    │             EVET  -> [A] bu dönemin kendi dilimi
    │             HAYIR -> [B] geçen yılın dilimi
    │
    └─ YOK  ──► bu dönem birim >= 1 ?
                  EVET  -> [A] bu dönemin kendi dilimi      <- EŞİK UYGULANMAZ
                  HAYIR -> [C] popülasyon dilimi -> 12:00

    [A] = bu fazda birim varsa O FAZIN dilimi, yoksa bu dönemin dilimi (diğer fazlardan)

EŞİK KOŞULLUDUR — yalnızca karşılaştırılacak bir geçmiş varken uygulanır. Koşulsuz bir
eşik, geçmişi olmayan öğrenciyi 1-3 birimle gereksiz yere popülasyona iterdi; ölçülmüş
kayıpla: %46,0 yerine %37,3 (plan F2).

[A]'nın İÇİNDEKİ SIRA ÖLÇÜLDÜ (plan §3.5, TABLO 5): hacim eşlendiğinde öğrencinin kendi
fazından gelen veri, eşit sayıda dış-faz verisini normal haftada 3,7 puan geçiyor
(McNemar p = 0,001). Yani "faz önce, dönem geneli yedek" sırası muhakeme değil, ölçüm
temellidir. Sınav fazlarında fark yok (p = 0,33 / 0,59) ama kaldırmak da isabeti
artırmıyor, yalnızca yapıyı fazlar arası tutarsızlaştırıyor.

===========================================================================
BİRİM NEDİR (plan F2b)
===========================================================================
Birim = ayrı bir (öğrenci, faz, GÜN, DİLİM) çifti — olay sayısı DEĞİL. Aynı gün iki
farklı dilimde giren öğrenci o günden İKİ birim üretir; aynı dilimde 40 kez tıklayan
BİR birim üretir. Sayım faz boyunca KÜMÜLATİFTİR (kayan pencere değil): öğrenci eşiği
bir kez geçtiğinde kalıcı olarak üstünde kalır.

===========================================================================
KULLANIM
===========================================================================
    docker compose exec python python mesaj_zamanlamasi_dilim.py
"""

from __future__ import annotations

import argparse
import importlib.util
import pathlib

import numpy as np
import pandas as pd

from db import get_connection, get_engine
from dilim import DILIM_ADLARI, DILIM_BASLANGIC, VARSAYILAN_DILIM, baslangic_saati, dilim_kodla
from kosum import kosum

# Modül adı tire içerdiği için doğrudan import edilemiyor (hibrit betiğindeki aynı sebep).
_pipeline_path = pathlib.Path(__file__).parent / "mesaj_zamanlamasi_pipeline-v2.py"
_spec = importlib.util.spec_from_file_location("mesaj_zamanlamasi_pipeline_v2", _pipeline_path)
pipeline = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(pipeline)

FAZLAR = pipeline.FAZLAR

# ---------------------------------------------------------------------
# SABİTLER — her birinin türetmesi `reports/degisken_kararlari.md`'de
# ---------------------------------------------------------------------

# Y2 · Bu dönemin verisi, geçen yılın kestirimini BIRAKACAK kadar kaç birimde birikir?
# Dönem-içi kayma VEKİL ölçümünden (dilim_kayma.py, plan §3.4): 3-5 aralığı, ortası
# seçildi. Üç yanlılık belirlendi, net yön belirsiz — bu yüzden ne alt ne üst sınır,
# "aynı mertebeden bir tahmin". YALNIZCA geçen yıl kaydı varken uygulanır.
# DEĞİŞTİRİLECEK: Şubat-Haziran 2026 verisi gelince vekile gerek kalmadan hesaplanmalı.
GECMIS_BIRAKMA_ESIGI = 4

# Y1 · Gözlem, beyanı ezme ÖNERİSİ yapacak kadar güvenilir mi? %60 isabet hedefinden
# (dilim_esigi.py, plan F3). Veri bir eşik DAYATMIYOR (eğri monoton, dirsek yok) —
# beyan edilmiş bir işletim noktasıdır. Yalnızca normal_hafta: sınav fazlarında hiçbir n
# %60'a ulaşmıyor (maks %55), o yüzden orada sorma KAPALI.
SORMA_MIN_BIRIM = 10
SORMA_FAZI = 'normal_hafta'

# İP-E · Dönem başına en fazla kaç kez sapma sorusu sorulur. Kalibre edilmiş bir eşik DEĞİL,
# beyan edilmiş bir ETİK TAVAN (kategori H): eşik isabet için ayarlanır, tavan en kötü durumu
# sınırlar. Sonuçtan bağımsız, her soruda artar. Tavanı güvenli kılan şey yeteneğin her Günlük
# Kontrol mesajında ilan ediliyor olmasıdır (İP-H) — iki kez kabul edip üçüncü kez sapan
# öğrenci dilimini kendi yazabilir. Bkz. App\Enum\ZamanGuncellemeDurumu.
SAPMA_SORUSU_TAVANI = 2

# T1 · Yöntem sürümü. `gecmis_donem_var_mi()` artık "bu dönem için satır var mı" değil,
# "bu dönem için BU SÜRÜMLE hesaplanmış satır var mı" diye sorar. Yöntem değişince
# artırılır; eski satırlar SİLİNMEZ, yok sayılır. TRUNCATE değil, çünkü silme eski
# yöntemin ne ürettiğinin kaydını yok eder ve yeniden hesap yarıda kalırsa elde hiçbir
# şey kalmaz.
HESAP_SURUMU = 2

GECMIS_TABLOSU = 'dilim_tahmini_gecmisi'

# T2 · `yontem` artık zincirin HANGİ KADEMESİNİN ürettiğini gösterir. Eski anlamı
# ("n >= MIN_FAZ_GOZLEM_ESIGI (4), λ formülünden") 2026-12-30'da bırakıldı; mevcut iki
# değer YENİDEN TANIMLANMADI, küme genişletildi. PHP tarafı: App\Enum\GozlemYontemi.
YONTEM_FAZ      = 'secenek_b_bireysel'   # [A] bu dönem, BU FAZDAKİ dilim
YONTEM_DONEM    = 'secenek_b_donem'      # [A] bu dönem, diğer fazlardan
YONTEM_ONCEKI   = 'secenek_b_onceki'     # [B] geçen yılın aynı dönemi
YONTEM_FALLBACK = 'secenek_a_fallback'   # [C] popülasyon dilimi / varsayılan

# Beyanı ezme ÖNERİSİ yapabilen kademeler: yalnızca öğrencinin KENDİ bu dönemki verisi.
# Geçen yılın dilimi ([B]) öneri yapamaz — beyan bu döneme ait, kanıt geçen yıla.
BIREYSEL_YONTEMLER = (YONTEM_FAZ, YONTEM_DONEM)

# Y4/İP-G · Dilim her gece HESAPLANIR ama `student_profile`'a yalnızca PAZARTESİ yazılır.
# Gerekçe (T8): dönem içi görünür kaymanın üçte ikisi KOMŞU dilime, yalnızca %10,9'u
# karşı dilimedir — gecelik yazım bu gürültüyü doğrudan öğrencinin telefonuna taşırdı.
# 14 haftalık dönemde gönderim saati gecelik yazımda en fazla ~98 kez, haftalık yazımda
# en fazla 14 kez değişir. Haftalık tetikleyici tavanı da (sabit 1) pazartesi kadansında.
# BEDELİ: gerçekten değişen desen gönderime en fazla 6 gün gecikmeli yansır.
YAZIM_GUNU = 1   # ISO hafta günü: 1 = Pazartesi


# =====================================================================
# 1. BİRİMLER
# =====================================================================

def birimleri_cikar(olaylar: pd.DataFrame) -> pd.DataFrame:
    """Olay günlüğü → ayrı (öğrenci, faz, gün, dilim) birimleri.

    `olaylar`'ın `islem_zamani` ve `FAZ` kolonları dolu olmalı (`oznitelik_olustur()`
    sonrası). Dönen çerçeve her satırda BİR birim taşır; aynı (öğrenci, gün, dilim)
    birden çok olay içeriyorsa tek satıra iner (`drop_duplicates`).
    """
    b = olaylar[['ogrenci_no', 'FAZ', 'islem_zamani']].copy()
    saat = b['islem_zamani'].dt.hour + b['islem_zamani'].dt.minute / 60
    b['dilim_kod'] = dilim_kodla(saat.to_numpy())
    b['gun'] = b['islem_zamani'].dt.normalize()
    b = b.drop_duplicates(subset=['ogrenci_no', 'FAZ', 'gun', 'dilim_kod'])
    return b[['ogrenci_no', 'FAZ', 'gun', 'dilim_kod']]


def _mod(kodlar: np.ndarray) -> int:
    """Kip (en sık) dilim kodu. BERABERLİKTE EN KÜÇÜK KOD kazanır — keyfî ama
    belirlenimli bir kural; `np.bincount` + `argmax` bunu doğal olarak yapar.
    Beraberliğin isabet eğrisinde küçük bir artefakt ürettiği ölçüldü (plan §8 md. 8)."""
    return int(np.bincount(kodlar, minlength=4).argmax())


def modal_dilimleri_hesapla(birimler: pd.DataFrame) -> tuple[pd.DataFrame, pd.DataFrame]:
    """(öğrenci, faz) ve (öğrenci) düzeyinde modal dilim + birim sayısı.

    Döner: `faz_df[ogrenci_no, FAZ, dilim_kod, n_birim]`,
           `donem_df[ogrenci_no, dilim_kod, n_birim]`
    """
    faz_df = (birimler.groupby(['ogrenci_no', 'FAZ'], sort=False)['dilim_kod']
              .agg(dilim_kod=lambda s: _mod(s.to_numpy()), n_birim='size')
              .reset_index())
    donem_df = (birimler.groupby('ogrenci_no', sort=False)['dilim_kod']
                .agg(dilim_kod=lambda s: _mod(s.to_numpy()), n_birim='size')
                .reset_index())
    return faz_df, donem_df


# =====================================================================
# 2. GEÇMİŞ TABLOSU (Python'un kendi yönettiği şema)
# =====================================================================
# `saat_tahmini_gecmisi` / `gun_tahmini_gecmisi` ile AYNI desen: Doctrine şemasının
# parçası değil, PHP hiç okumuyor/yazmıyor, PHP migration'ına ihtiyaç YOK.
# AYRI TABLO olmasının sebebi T1: `saat_tahmini_gecmisi` eski yöntemin (sürekli saat)
# çıktısını taşıyor ve veri ŞEKLİ farklı; ikisi yan yana durabilsin diye karıştırılmadı.

def _gecmis_tablosunu_hazirla(conn) -> None:
    with conn.cursor() as cursor:
        cursor.execute(f"""
            CREATE TABLE IF NOT EXISTS {GECMIS_TABLOSU} (
                ogrenci_no        INT          NOT NULL,
                yil               SMALLINT     NOT NULL,
                donem             SMALLINT     NOT NULL,
                faz               VARCHAR(32)  NOT NULL,
                hesap_surumu      SMALLINT     NOT NULL,
                n_birim           INT          NOT NULL,
                tahmini_dilim     VARCHAR(16)  NOT NULL,
                yontem            VARCHAR(32)  NOT NULL,
                hesaplanma_tarihi DATETIME     NOT NULL,
                PRIMARY KEY (ogrenci_no, yil, donem, faz, hesap_surumu),
                INDEX idx_donem_surum (yil, donem, hesap_surumu)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        """)
    conn.commit()


def gecmis_donem_var_mi(conn, yil: int, donem: int) -> bool:
    """T1 ÇÖZÜMÜ: varlık kontrolü SÜRÜME bağlı. Eski sürümle hesaplanmış satırlar
    "var" saymaz, yeniden hesaplanır."""
    with conn.cursor() as cursor:
        cursor.execute(
            f"SELECT 1 FROM {GECMIS_TABLOSU} "
            f"WHERE yil=%s AND donem=%s AND hesap_surumu=%s LIMIT 1",
            (yil, donem, HESAP_SURUMU))
        return cursor.fetchone() is not None


def gecmis_donemi_yaz(conn, sonuc_df: pd.DataFrame, yil: int, donem: int) -> int:
    satirlar = [
        (int(r.ogrenci_no), yil, donem, r.FAZ, HESAP_SURUMU,
         int(r.n_birim), r.dilim, r.yontem)
        for r in sonuc_df.itertuples(index=False)
    ]
    with conn.cursor() as cursor:
        cursor.executemany(
            f"""INSERT INTO {GECMIS_TABLOSU}
                    (ogrenci_no, yil, donem, faz, hesap_surumu,
                     n_birim, tahmini_dilim, yontem, hesaplanma_tarihi)
                VALUES (%s,%s,%s,%s,%s,%s,%s,%s,NOW())
                ON DUPLICATE KEY UPDATE
                    n_birim           = VALUES(n_birim),
                    tahmini_dilim     = VALUES(tahmini_dilim),
                    yontem            = VALUES(yontem),
                    hesaplanma_tarihi = VALUES(hesaplanma_tarihi)""",
            satirlar)
    conn.commit()
    return len(satirlar)


def onceki_yilin_ayni_donemini_getir(conn, yil: int, donem: int) -> dict[tuple[int, str], str]:
    """Zincirin 3. kademesi: ÖNCEKİ YILIN AYNI DÖNEMİ — bir önceki dönem DEĞİL.

    `(yil - 1, donem)`. Projenin mevsim eşleşmesi ilkesiyle tutarlı (`saptanabilir_etki.py`;
    `method.md` §3.3): bahar dönemi baharla kıyaslanır.

    ETİKET TUZAĞI: `yil` akademik yılın BAŞLANGIÇ yılıdır. Pilot (2026, 2) = Şubat-Haziran
    2027; önceki yılın aynı dönemi (2025, 2) = Şubat-Haziran 2026 — veri talebinin 1
    numaralı kalemi. Gelmezse elde yalnızca (2024, 2) = Şubat-Haziran 2025 kalır ve bu İKİ
    yıl öncesidir; aynı mevsim ama bitişik değil.

    YALNIZCA BİREYSEL satırlar devralınır: önceki dönem de popülasyona düştüyse
    devralınacak bilgi yoktur → 4. kademe.

    Döner: {(ogrenci_no, faz): dilim_adi}
    """
    with conn.cursor() as cursor:
        cursor.execute(
            f"SELECT ogrenci_no, faz, tahmini_dilim FROM {GECMIS_TABLOSU} "
            f"WHERE yil=%s AND donem=%s AND hesap_surumu=%s AND yontem IN (%s, %s)",
            (yil - 1, donem, HESAP_SURUMU, YONTEM_FAZ, YONTEM_DONEM))
        # `get_connection()` DictCursor kullanıyor (db.py:30) — satırlar dict.
        return {(int(r["ogrenci_no"]), r["faz"]): r["tahmini_dilim"]
                for r in cursor.fetchall()}


# =====================================================================
# 3. ZİNCİR
# =====================================================================

def zinciri_uygula(faz_df, donem_df, onceki_yil, ogrenci_nolar, beyanlar=None) -> pd.DataFrame:
    """Her (öğrenci, faz) için zinciri koşturur — bkz. modül docblock'undaki şema.

    `ogrenci_nolar`: profil yazılacak TÜM öğrenciler (bu dönem hiç verisi olmayanlar
    dâhil; onlar [C]'ye düşer ve yine de bir gönderim saatine ihtiyaç duyar).

    `beyanlar`: {ogrenci_no: preferred_study_time} — `sorma_onerisi` bayrağı için GEREKLİ.

    Döner: `[ogrenci_no, FAZ, dilim, yontem, n_birim, n_birim_donem, sorma_onerisi]`
    """
    beyanlar = beyanlar or {}
    faz_haritasi = {(int(r.ogrenci_no), r.FAZ): (int(r.dilim_kod), int(r.n_birim))
                    for r in faz_df.itertuples(index=False)}
    donem_haritasi = {int(r.ogrenci_no): (int(r.dilim_kod), int(r.n_birim))
                      for r in donem_df.itertuples(index=False)}

    satirlar = []
    for ogrenci_no in ogrenci_nolar:
        bu_donem = donem_haritasi.get(ogrenci_no)
        n_donem = bu_donem[1] if bu_donem else 0

        for faz in FAZLAR:
            bu_faz = faz_haritasi.get((ogrenci_no, faz))
            gecen_yil = onceki_yil.get((ogrenci_no, faz))

            # --- kademe seçimi ---
            if gecen_yil is not None and n_donem < GECMIS_BIRAKMA_ESIGI:
                dilim, yontem = gecen_yil, YONTEM_ONCEKI          # [B]
            elif bu_faz is not None:
                dilim, yontem = DILIM_ADLARI[bu_faz[0]], YONTEM_FAZ      # [A] faz
            elif bu_donem is not None:
                dilim, yontem = DILIM_ADLARI[bu_donem[0]], YONTEM_DONEM  # [A] dönem
            elif gecen_yil is not None:
                # n_donem = 0 ama geçen yıl kaydı var: eşik zaten aşılamaz, [B] kalır.
                dilim, yontem = gecen_yil, YONTEM_ONCEKI
            else:
                dilim, yontem = VARSAYILAN_DILIM, YONTEM_FALLBACK        # [C]

            # --- beyanı gözden geçirme ÖNERİSİ bayrağı (kalıcılaştırma İP-E) ---
            #
            # 2026-12-31 DÜZELTMESİ: bayrak BEYANLA KARŞILAŞTIRMA YAPMIYORDU — yalnızca
            # "≥ SORMA_MIN_BIRIM birim + bireysel kademe" diyordu. O hâliyle anlamı "sorulmaya
            # DEĞECEK kadar verisi var" idi, "sorulması GEREKİYOR" değil; raporlanan 10.615
            # sayısı da bu yüzden aday HAVUZUYDU, sorulacak öğrenci sayısı değil.
            #
            # Dört koşul birden aranır:
            #   (1) faz = normal_hafta — eşik yalnızca onun için türetildi (plan F3: sınav
            #       fazlarında hiçbir n %60 isabet hedefine ulaşmıyor, maks %55)
            #   (2) kademe BİREYSEL — popülasyon dilimi öğrenciye özgü değil, geçen yılınki
            #       bu döneme ait değil (bkz. GozlemYontemi::beyanaOneriYapabilirMi())
            #   (3) bu fazda >= SORMA_MIN_BIRIM birim
            #   (4) BEYAN VAR ve gözlenen dilimden FARKLI  <-- eksik olan buydu
            #
            # "Değişken" beyanı sapma ÜRETMEZ: öğrenci "beni bir dilime sabitleme" demiştir,
            # yani çelişecek bir dilim yok ve ona "zamanını güncelleyelim mi" demek anlamsız
            # (plan §2.3). Beyanı hiç olmayana da sorulmaz — çelişecek bir şey yok.
            n_faz = bu_faz[1] if bu_faz else 0
            beyan = beyanlar.get(ogrenci_no)
            sorma = (faz == SORMA_FAZI
                     and yontem in BIREYSEL_YONTEMLER
                     and n_faz >= SORMA_MIN_BIRIM
                     and beyan is not None
                     and beyan not in ('Değişken',)
                     and beyan != dilim)

            satirlar.append({'ogrenci_no': ogrenci_no, 'FAZ': faz, 'dilim': dilim,
                             'yontem': yontem, 'n_birim': n_faz,
                             'n_birim_donem': n_donem, 'sorma_onerisi': sorma})

    return pd.DataFrame(satirlar)


# =====================================================================
# 4. YAZMA: student_profile.observed_time_window_*
# =====================================================================

FAZ_TO_KOLON = {
    'normal_hafta': 'observed_time_window_normal',
    'ara_sinav_oncesi': 'observed_time_window_ara_sinav_oncesi',
    'final_oncesi': 'observed_time_window_final_oncesi',
}


def student_profile_yaz(sonuc_df: pd.DataFrame, bugun: pd.Timestamp,
                        zorla: bool = False) -> tuple[int, bool]:
    """Üç TIME kolonuna dilimin BAŞLANGIÇ SAATİNİ + üç `*_yontem` kolonuna kademeyi yazar.

    HAFTALIK KAPI (Y4/İP-G): pazartesi değilse yalnızca kolonu HENÜZ BOŞ olan satırlar
    yazılır. Dönem başı istisnası: ilk yazımın pazartesiye kadar beklememesi gerekir,
    yoksa dönemin ilk günlerinde kolon boş kalır ve PHP `VARSAYILAN_SAAT`'e düşer.
    Kısıt yalnızca DEĞİŞİKLİKLERE uygulanır.

    `zorla=True` (`--zorla`) KAPIYI AÇAR. Niçin gerekli: haftalık kapı "kolon boş mu" diye
    bakıyor, "değer HANGİ YÖNTEMLE üretilmiş" diye bakmıyor. Yöntem değiştiğinde (sürekli
    saat → modal dilim) kolonlar DOLU ama EMEKLİ yöntemin çıktısıyla dolu; kapı kapalı
    kalırsa üretim bir haftaya kadar eski değerlerle devam eder. Bu bayrak YALNIZCA yöntem
    geçişi için, ELLE, bir kez kullanılır — cron ASLA `--zorla` ile çağrılmamalıdır, yoksa
    haftalık kadans sessizce iptal olur ve T8'deki flip-flop riski geri gelir.

    Döner: (yazılan satır sayısı, kapı_açık_mı)
    """
    yazim_gunu_mu = zorla or bugun.isoweekday() == YAZIM_GUNU

    saat_genis = sonuc_df.pivot(index='ogrenci_no', columns='FAZ', values='dilim') \
                         .map(lambda d: baslangic_saati(d) if isinstance(d, str) else None)
    yontem_genis = sonuc_df.pivot(index='ogrenci_no', columns='FAZ', values='yontem')

    def _d(genis, ogrenci_no, faz):
        if faz not in genis.columns:
            return None
        v = genis.at[ogrenci_no, faz]
        return v if pd.notna(v) else None

    satirlar = [
        (int(o),
         _d(saat_genis, o, 'normal_hafta'), _d(saat_genis, o, 'ara_sinav_oncesi'),
         _d(saat_genis, o, 'final_oncesi'),
         _d(yontem_genis, o, 'normal_hafta'), _d(yontem_genis, o, 'ara_sinav_oncesi'),
         _d(yontem_genis, o, 'final_oncesi'))
        for o in saat_genis.index
    ]

    if yazim_gunu_mu:
        guncelle = """
            observed_time_window_normal = VALUES(observed_time_window_normal),
            observed_time_window_ara_sinav_oncesi = VALUES(observed_time_window_ara_sinav_oncesi),
            observed_time_window_final_oncesi = VALUES(observed_time_window_final_oncesi),
            observed_time_window_normal_yontem = VALUES(observed_time_window_normal_yontem),
            observed_time_window_ara_sinav_oncesi_yontem = VALUES(observed_time_window_ara_sinav_oncesi_yontem),
            observed_time_window_final_oncesi_yontem = VALUES(observed_time_window_final_oncesi_yontem)
        """
    else:
        # Yalnızca BOŞ kolonlar doldurulur; dolu olanlara dokunulmaz.
        guncelle = """
            observed_time_window_normal = IF(observed_time_window_normal IS NULL,
                VALUES(observed_time_window_normal), observed_time_window_normal),
            observed_time_window_ara_sinav_oncesi = IF(observed_time_window_ara_sinav_oncesi IS NULL,
                VALUES(observed_time_window_ara_sinav_oncesi), observed_time_window_ara_sinav_oncesi),
            observed_time_window_final_oncesi = IF(observed_time_window_final_oncesi IS NULL,
                VALUES(observed_time_window_final_oncesi), observed_time_window_final_oncesi),
            observed_time_window_normal_yontem = IF(observed_time_window_normal_yontem IS NULL,
                VALUES(observed_time_window_normal_yontem), observed_time_window_normal_yontem),
            observed_time_window_ara_sinav_oncesi_yontem = IF(observed_time_window_ara_sinav_oncesi_yontem IS NULL,
                VALUES(observed_time_window_ara_sinav_oncesi_yontem), observed_time_window_ara_sinav_oncesi_yontem),
            observed_time_window_final_oncesi_yontem = IF(observed_time_window_final_oncesi_yontem IS NULL,
                VALUES(observed_time_window_final_oncesi_yontem), observed_time_window_final_oncesi_yontem)
        """

    sorgu = f"""
        INSERT INTO student_profile
            (student_id, current_state, messages_sent_this_week, updated_at,
             observed_time_window_normal, observed_time_window_ara_sinav_oncesi,
             observed_time_window_final_oncesi, observed_time_window_normal_yontem,
             observed_time_window_ara_sinav_oncesi_yontem, observed_time_window_final_oncesi_yontem)
        VALUES (%s, 'YENİ', 0, NOW(), %s, %s, %s, %s, %s, %s)
        ON DUPLICATE KEY UPDATE {guncelle}
    """
    with get_connection() as conn, conn.cursor() as cursor:
        cursor.executemany(sorgu, satirlar)
        conn.commit()

    return len(satirlar), yazim_gunu_mu



def kolon_bekcisi() -> list[str]:
    """BEKÇİ SORGUSU (T3, çözüm 3): `observed_time_window_*` kolonlarında dört dilim
    başlangıcından BAŞKA bir değer var mı.

    Niçin gerekli: sınırların tek sahibi `python/dilim.py`, ama kolonlara yazan tek yer bu
    betik DEĞİL — emekli `mesaj_zamanlamasi_hibrit.py` de aynı kolonlara yazıyor ve yanlışlıkla
    çalıştırılırsa dakika hassasiyetli değerler (15:47 gibi) geri gelir. PHP tarafındaki eş
    bekçi `tests/Enum/PreferredStudyTimeTest::testBaslangicSaatleriPythonIleAyni()`'dir;
    ikisi birlikte, hangi taraf saparsa sapsın yakalar.

    Döner: uyarı satırları (boşsa sorun yok).
    """
    gecerli = sorted(DILIM_BASLANGIC.values())
    yer_tutucu = ", ".join(["%s"] * len(gecerli))
    uyarilar = []

    with get_connection() as conn, conn.cursor() as cursor:
        for kolon in FAZ_TO_KOLON.values():
            cursor.execute(
                f"SELECT {kolon} AS deger, COUNT(*) AS n FROM student_profile "
                f"WHERE {kolon} IS NOT NULL "
                f"  AND DATE_FORMAT({kolon}, '%%H:%%i') NOT IN ({yer_tutucu}) "
                f"GROUP BY 1 ORDER BY n DESC LIMIT 5",
                gecerli)
            kotuler = cursor.fetchall()
            if kotuler:
                ornek = ", ".join(f"{r['deger']} ({r['n']:,})" for r in kotuler)
                uyarilar.append(f"{kolon}: dilim dışı değer var -> {ornek}")
    return uyarilar


# =====================================================================
# 5. GEÇMİŞ DÖNEM TARAMASI
# =====================================================================

def _bir_donemi_hesapla(engine, yil, donem):
    """Tek bir dönemin (öğrenci, faz) dilimlerini hesaplar. Zincirin kendisini
    UYGULAMAZ — geçmiş dönem kaydı, o dönemde öğrencinin KENDİ verisinin ne söylediğini
    taşımalı; yoksa geçen yılın geçen yılı zincirleme devralınır ve kayıt kendi
    kendini besler."""
    takvim = pipeline.TAKVIM_KAYITLARI.get((yil, donem))
    if takvim is None:
        return None

    mat, sin, _dem = pipeline.veriyi_yukle(engine, yil=yil, donem=donem)
    if mat.empty and sin.empty:
        return None
    olaylar = pipeline.mat_sin_birlestir(mat, sin)
    olaylar = pipeline.oznitelik_olustur(olaylar, takvim, sinav_gunlerini_haric_tut=True)
    if olaylar.empty:
        return None

    birimler = birimleri_cikar(olaylar)
    faz_df, donem_df = modal_dilimleri_hesapla(birimler)

    faz_haritasi = {(int(r.ogrenci_no), r.FAZ): (int(r.dilim_kod), int(r.n_birim))
                    for r in faz_df.itertuples(index=False)}
    donem_haritasi = {int(r.ogrenci_no): (int(r.dilim_kod), int(r.n_birim))
                      for r in donem_df.itertuples(index=False)}

    satirlar = []
    for ogrenci_no in donem_haritasi:
        for faz in FAZLAR:
            bu_faz = faz_haritasi.get((ogrenci_no, faz))
            if bu_faz is not None:
                dilim, yontem, n = DILIM_ADLARI[bu_faz[0]], YONTEM_FAZ, bu_faz[1]
            else:
                kod, n = donem_haritasi[ogrenci_no]
                dilim, yontem = DILIM_ADLARI[kod], YONTEM_DONEM
            satirlar.append({'ogrenci_no': ogrenci_no, 'FAZ': faz,
                             'dilim': dilim, 'yontem': yontem, 'n_birim': n})
    return pd.DataFrame(satirlar)


def gecmis_donemleri_hesapla_ve_yaz(engine, conn, aktif_yil, aktif_donem) -> None:
    for yil, donem in pipeline.tum_donem_kombinasyonlarini_bul(engine):
        if (yil, donem) == (aktif_yil, aktif_donem):
            continue
        if gecmis_donem_var_mi(conn, yil, donem):
            continue
        df = _bir_donemi_hesapla(engine, yil, donem)
        if df is None or df.empty:
            print(f"    ({yil}/{donem}) atlandı (takvim kaydı ya da veri yok)")
            continue
        n = gecmis_donemi_yaz(conn, df, yil, donem)
        print(f"    ({yil}/{donem}) hesaplandı ve yazıldı: {n} satır")


# =====================================================================
# ANA AKIŞ
# =====================================================================

def main(yil=2024, donem=2, bugun=None, yaz=True, zorla=False):
    bugun = pd.Timestamp(bugun) if bugun is not None else pd.Timestamp.now().normalize()
    engine = get_engine()

    with get_connection() as conn:
        _gecmis_tablosunu_hazirla(conn)

        print(f"0) Geçmiş dönemler taranıyor (sürüm {HESAP_SURUMU}'de eksik olanlar)...")
        gecmis_donemleri_hesapla_ve_yaz(engine, conn, yil, donem)

        print(f"0b) Zincirin 3. kademesi okunuyor: önceki yılın aynı dönemi ({yil - 1}/{donem})...")
        onceki_yil = onceki_yilin_ayni_donemini_getir(conn, yil, donem)
        print(f"    {len({o for o, _ in onceki_yil})} öğrenci için devralınabilir kayıt bulundu.")

        print(f"1) Veri yükleniyor ({yil}/{donem})...")
        takvim = pipeline.TAKVIM_KAYITLARI.get((yil, donem), pipeline.BAHAR_2024_TAKVIMI)
        mat, sin, _dem = pipeline.veriyi_yukle(engine, yil=yil, donem=donem)
        olaylar = pipeline.mat_sin_birlestir(mat, sin)

        print("2) Öznitelikler (sınav günleri hariç — İP-F)...")
        olaylar = pipeline.oznitelik_olustur(olaylar, takvim, sinav_gunlerini_haric_tut=True)

        print("3) Birimler çıkarılıyor (öğrenci, faz, gün, dilim)...")
        birimler = birimleri_cikar(olaylar)
        print(f"    {len(birimler):,} birim, {birimler['ogrenci_no'].nunique():,} öğrenci")

        pop_kod = _mod(birimler['dilim_kod'].to_numpy())
        pop_dilim = DILIM_ADLARI[pop_kod]
        print(f"    Bu dönemin popülasyon dilimi (İZLEME): {pop_dilim}")
        if pop_dilim != VARSAYILAN_DILIM:
            print(f"    !! UYARI: VARSAYILAN_DILIM = {VARSAYILAN_DILIM!r} ile UYUŞMUYOR. "
                  f"Sabit dönem başına bir kez ELLE güncellenir (plan §6); gecelik "
                  f"hesaplanmaz. Bu uyarı sürerse sabit gözden geçirilmeli.")

        print("4) Modal dilimler hesaplanıyor...")
        faz_df, donem_df = modal_dilimleri_hesapla(birimler)

        print("5) Zincir uygulanıyor...")
        ogrenci_nolar = _profil_ogrencileri(conn, birimler)
        beyanlar = _beyanlari_getir(conn)
        sonuc_df = zinciri_uygula(faz_df, donem_df, onceki_yil, ogrenci_nolar, beyanlar)

        dagilim = sonuc_df['yontem'].value_counts()
        print("\nKademe dağılımı (öğrenci x faz satırı):")
        for k, v in dagilim.items():
            print(f"  {k:<22} {v:>8,}  (%{100 * v / len(sonuc_df):.1f})")
        print(f"\nSapma sorusu adayı (beyan VAR + farklı dilim + n >= {SORMA_MIN_BIRIM}, "
              f"{SORMA_FAZI}): {int(sonuc_df['sorma_onerisi'].sum()):,} öğrenci "
              f"(beyanı olan toplam: {len(beyanlar):,})")
        print("  (yalnızca rapor — kalıcılaştırılması İP-E'nin "
              "`zaman_guncelleme_durumu` kolonunu gerektirir)")

        if yaz:
            print(f"\n6) Bu dönemin ({yil}/{donem}) sonucu {GECMIS_TABLOSU}'ne yazılıyor...")
            gecmis_donemi_yaz(conn, sonuc_df, yil, donem)

            print("6b) Sapma sorusu durumları güncelleniyor (İP-E)...")
            d = sapma_durumlarini_yaz(conn, sonuc_df, beyanlar)
            print(f"    onerilecek yazıldı: {d['onerilecek_yazildi']:,} · "
                  f"ret yeniden açıldı: {d['ret_yeniden_acildi']:,} · "
                  f"tavan ({SAPMA_SORUSU_TAVANI}) dolu: {d['tavan_doldu']:,}")
        else:
            print(f"\n6) KURU KOŞUM: {GECMIS_TABLOSU}'ne de YAZILMADI.")

    if not yaz:
        print("\n7) KURU KOŞUM (--dry-run): student_profile'a YAZILMADI.")
        print(sonuc_df.head(12).to_string(index=False))
        return

    print("\n7) student_profile.observed_time_window_* yazılıyor...")
    yazilan, yazim_gunu_mu = student_profile_yaz(sonuc_df, bugun, zorla)
    if yazim_gunu_mu:
        etiket = "ZORLA (yöntem geçişi)" if zorla else "PAZARTESİ"
        print(f"    {etiket} — tüm değerler güncellendi: {yazilan:,} öğrenci satırı.")
    else:
        print(f"    Pazartesi DEĞİL ({bugun.date()}, ISO gün {bugun.isoweekday()}) — "
              f"yalnızca BOŞ kolonlar dolduruldu (dönem başı istisnası). "
              f"Dokunulan satır adayı: {yazilan:,}. Gerekçe: Y4/T8, haftalık kadans.")

    print("\n8) Bekçi sorgusu (T3): kolonlarda dilim dışı değer var mı...")
    uyarilar = kolon_bekcisi()
    if uyarilar:
        print("    !! DİLİM DIŞI DEĞER BULUNDU:")
        for u in uyarilar:
            print(f"       {u}")
        print("    Olası sebep: emekli `mesaj_zamanlamasi_hibrit.py` çalıştırıldı, ya da")
        print("    haftalık kapı yüzünden eski yöntemin değerleri henüz üzerine yazılmadı")
        print("    (yöntem geçişinde `--zorla` ile bir kez koşulmalı).")
    else:
        print("    Temiz — yalnızca dört dilim başlangıcı var.")


def sapma_durumlarini_yaz(conn, sonuc_df, beyanlar) -> dict[str, int]:
    """`student_profile.zaman_guncelleme_durumu`'nu günceller (İP-E, 2026-12-31).

    İKİ GEÇİŞ YAPAR, BAŞKA HİÇBİRİNİ YAPMAZ:

      (1) `yok` + sapma var + tavan dolmamış  ->  `onerilecek`
      (2) `reddedildi` + gözlenen dilim, REDDEDİLEN dilimden FARKLI  ->  `yok`

    `soruldu`'YA ASLA DOKUNULMAZ. Bu kural kritiktir: tetikleyicilerin aksine bu durum tek
    seferliktir ve Python her gece sıfırdan koşuyor — dokunulsaydı "bir kez sorulur" kuralı
    her gece sıfırlanır ve sistem aynı soruyu her hafta sorardı. Yanıt vermeyen öğrenci
    `soruldu`'da kalır; sessizliği "görmemiş olmalı" diye yorumlamak, verilmiş sözün üstüne
    gitmenin yumuşak biçimi olurdu.

    (2)'de MESAFE KAPISI YOKTUR (2026-12-31 kararı): önce "yalnızca KARŞI dilime geçerse"
    (çevrimsel mesafe 2) önerilmişti, ama **Sabah ↔ Gece mesafesi 1'dir** (Gece 22:00-09:00
    olduğu için saat ekseninde komşu) ve kapı gündüz/gece vardiyası arasında dönen öğrenciyi —
    en çok ihtiyacı olanı — hiç sormamaya mahkûm ederdi. Sınırı tavan koyuyor.

    `onerilecek` durumuna BURADA dokunulmaz (ne yazılır ne silinir) — PHP gönderim anında
    yeniden doğruluyor ve bayatsa kendisi kapatıyor; iki taraf aynı alanı yarıştırmamalı.

    Döner: {'onerilecek_yazildi': n, 'ret_yeniden_acildi': n, 'tavan_doldu': n}
    """
    # Sapması olan öğrenciler (bayrak zaten dört koşulu birden arıyor — bkz. zinciri_uygula)
    sapanlar = {int(r.ogrenci_no): r.dilim
                for r in sonuc_df[sonuc_df['sorma_onerisi']].itertuples(index=False)}

    with conn.cursor() as cursor:
        cursor.execute(
            "SELECT student_id, zaman_guncelleme_durumu, zaman_onerisi_dilim, zaman_onerisi_sayisi "
            "FROM student_profile WHERE zaman_guncelleme_durumu <> 'soruldu'")
        satirlar = cursor.fetchall()

    onerilecek, yeniden, tavan = [], [], 0

    for r in satirlar:
        ogrenci_no = int(r["student_id"])
        durum = r["zaman_guncelleme_durumu"]
        sapma_dilimi = sapanlar.get(ogrenci_no)

        if durum == "reddedildi":
            # (2) Reddedilen dilimden FARKLI bir dilime kaydıysa ret geçersizleşir.
            # `dilim_tahmini_gecmisi`'ndeki değil, BU KOŞUMUN ürettiği dilim karşılaştırılır.
            guncel = next((r2.dilim for r2 in sonuc_df.itertuples(index=False)
                           if int(r2.ogrenci_no) == ogrenci_no and r2.FAZ == SORMA_FAZI), None)
            if guncel is not None and guncel != r["zaman_onerisi_dilim"]:
                yeniden.append(ogrenci_no)
            continue

        if durum == "yok" and sapma_dilimi is not None:
            if int(r["zaman_onerisi_sayisi"]) >= SAPMA_SORUSU_TAVANI:
                tavan += 1
                continue
            onerilecek.append(ogrenci_no)

    with conn.cursor() as cursor:
        if onerilecek:
            cursor.executemany(
                "UPDATE student_profile SET zaman_guncelleme_durumu = 'onerilecek' "
                "WHERE student_id = %s AND zaman_guncelleme_durumu = 'yok'",
                [(o,) for o in onerilecek])
        if yeniden:
            # Ret geçersizleşti: `yok`'a çekilir ve ÖNERİLEN DİLİM TEMİZLENİR. Aynı koşumda
            # tekrar `onerilecek` YAPILMAZ — bir sonraki gece normal yoldan değerlendirilsin,
            # böylece tavan kontrolü tek yerde kalır.
            cursor.executemany(
                "UPDATE student_profile SET zaman_guncelleme_durumu = 'yok', "
                "zaman_onerisi_dilim = NULL "
                "WHERE student_id = %s AND zaman_guncelleme_durumu = 'reddedildi'",
                [(o,) for o in yeniden])
    conn.commit()

    return {'onerilecek_yazildi': len(onerilecek),
            'ret_yeniden_acildi': len(yeniden),
            'tavan_doldu': tavan}


def _beyanlari_getir(conn) -> dict[int, str]:
    """{ogrenci_no: preferred_study_time} — `sorma_onerisi` bayrağının 4. koşulu için.

    PHP enum değerleriyle AYNI dizgiler döner ('Sabah', 'Öğle', 'Akşam', 'Gece', 'Değişken');
    karşılaştırma `DILIM_ADLARI` ile yapıldığı için 'Öğle' ↔ 'Öğleden sonra' eşlemesi
    aşağıda açıkça ele alınıyor — iki taraf tarihsel sebeplerle farklı adlandırıyor
    (`PreferredStudyTime::Ogle = 'Öğle'`, `dilim.py` 'Öğleden sonra'; enum değerini
    değiştirmek migration + mevcut satırların dönüşümü demekti, bkz. o enum'un docblock'u).
    """
    with conn.cursor() as cursor:
        cursor.execute(
            "SELECT student_id, preferred_study_time FROM student_profile "
            "WHERE preferred_study_time IS NOT NULL")
        ham = {int(r["student_id"]): r["preferred_study_time"] for r in cursor.fetchall()}

    # PHP enum değeri -> dilim.py adı. ESKİ SAPMA TUZAĞI: eşleme yapılmazsa 'Öğle' beyan eden
    # öğrencinin gözlemi 'Öğleden sonra' çıktığında SAPMA sanılır ve her seferinde gereksiz
    # soru üretilirdi.
    es = {"Öğle": "Öğleden sonra"}
    return {o: es.get(d, d) for o, d in ham.items()}


def _profil_ogrencileri(conn, birimler) -> list[int]:
    """Zincire sokulacak öğrenci kümesi: `student_profile`'daki TÜM öğrenciler birleşik
    bu dönem verisi olanlar. Profili olanlar da dâhildir çünkü bu dönem hiç verisi
    olmayan öğrencinin de bir gönderim saatine ihtiyacı var ([C] kademesi)."""
    with conn.cursor() as cursor:
        cursor.execute("SELECT student_id FROM student_profile")
        profil = {int(r["student_id"]) for r in cursor.fetchall()}
    return sorted(profil | set(birimler['ogrenci_no'].astype(int).unique()))


if __name__ == "__main__":
    ap = argparse.ArgumentParser(description="Gözlenen gönderim dilimi — modal dilim + zincir")
    ap.add_argument("--yil", type=int, default=2024, help="akademik yılın BAŞLANGIÇ yılı")
    ap.add_argument("--donem", type=int, default=2)
    ap.add_argument("--bugun", default=None,
                    help="haftalık yazım kapısı için 'bugün' (YYYY-AA-GG); testte sabitlenir")
    ap.add_argument("--dry-run", dest="kuru", action="store_true",
                    help="student_profile'a YAZMA — hesapla ve raporla")
    ap.add_argument("--zorla", action="store_true",
                    help="haftalık yazım kapısını AÇ (yalnızca yöntem geçişi için, ELLE; "
                         "cron asla bu bayrakla çağrılmamalı)")
    _a = ap.parse_args()

    # `kosum` kaydı yalnızca GERÇEK koşumda tutulur; kuru koşum gece hattının
    # sağlık kaydını kirletmemeli.
    if _a.kuru:
        main(_a.yil, _a.donem, _a.bugun, yaz=False, zorla=_a.zorla)
    else:
        with kosum("mesaj_zamanlamasi_dilim"):
            main(_a.yil, _a.donem, _a.bugun, yaz=True, zorla=_a.zorla)
