# -*- coding: utf-8 -*-
"""
Doz Değişimleri — ölçüm serisi
================================
Öğrencinin kendi hamlesiyle mesaj sıklığını değiştirmesi: düşürme, yükseltme, salınım
(jüri oturumu 01, S1/S2).

NİYE BU BETİK VAR
-----------------
Sistem öğrenciye bir doz merdiveni sunuyor (rakam yazarak 1-7 gün, M1'de "Haftada 1
oturum", 1/2 hafta ara, süresiz sessizlik) ama bu basamakların kullanımı ÖLÇÜLMÜYORDU.
Oysa dozunu düşürmek, çıkıştan ÖNCE ateşleyen bir rahatsızlık sinyalidir — öğrenci hâlâ
sistemdeyken "böyle olmuyor" demenin en yumuşak biçimi.

KAYNAK: `profil_degisiklik_gecmisi` (2026-12-26'da kuruldu). Niye olay tablosu, niye
`student_profile`'da sütun değil: `migrations/Version20261226130000.php`. Özeti — tek sütun
yalnızca SON değişimi tutar, oysa "kaç kez değişti", "İLK düşüş ne zamandı" ve "geri
yükseltti mi" sorularının üçü de seriye bakar.

`kaynak='anket'` DIŞARIDA BIRAKILIR: o toplu içe aktarımdır (dönem başında herkese bir kez),
öğrencinin hamlesi değil. Dahil edilirse dönem 1. haftası 53 binlik sahte bir "değişim"
gösterir.

NE ÖLÇER, NE ÖLÇMEZ
-------------------
Ölçtüğü: dozu değiştirme davranışı. Ölçmediği: niçin değiştirdiği. Düşürme rahatsızlıkla da
yoğun bir dönemle de açıklanabilir; bu betik ikisini AYIRT ETMEZ. Ayrıca merdivenin varlığı
öğrenciye duyurulmadığı için (T0 yalnızca çıkış ifadesini duyuruyor) düşük kullanım, düşük
rahatsızlığın kanıtı DEĞİLDİR — erişilebilirlik sorunuyla karışır.

KULLANIM:
    docker compose exec python python doz_degisikligi_raporu.py
"""

from __future__ import annotations

import datetime as dt

import pandas as pd

from db import get_engine
from kosum import kosum
from olcum_ortak import ayristirici, csv_yaz, dogrula_donem_baslangici, hafta_no, kapsam, tablo_bas

# WeeklyHoursAvailable'ın gün sayısı karşılıkları (src/Enum/WeeklyHoursAvailable.php).
# "Düşürme mi yükseltme mi" ancak sıralı bir ölçekle söylenebilir; enum'un kendisi dizgi.
GUN_SAYISI = {'1 gün': 1, '2 gün': 2, '3 gün': 3, '4 gün': 4, '5 gün': 5, '6 gün': 6, 'Her gün': 7}


def olaylari_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7)
    return pd.read_sql(
        """
        SELECT student_id, alan, eski_deger, yeni_deger, kaynak, olusturulan_at
        FROM profil_degisiklik_gecmisi
        WHERE olusturulan_at >= %(baslangic)s AND olusturulan_at < %(bitis)s
        """,
        engine, params={'baslangic': donem_baslangici, 'bitis': bitis},
    )


def _yon(satir: pd.Series) -> str:
    eski, yeni = GUN_SAYISI.get(satir['eski_deger']), GUN_SAYISI.get(satir['yeni_deger'])
    if eski is None or yeni is None:
        # İlk kez değer atanması (eski NULL) düşürme/yükseltme değildir.
        return 'ilk_atama'
    if yeni < eski:
        return 'dusurme'
    return 'yukseltme' if yeni > eski else 'degismedi'


def tablo_doz(olaylar: pd.DataFrame, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    """TABLO 5 — hafta × (düşüren, yükselten, salınan, ilk düşüş medyan haftası)."""
    doz = olaylar[(olaylar['alan'] == 'weekly_hours_available') & (olaylar['kaynak'] != 'anket')].copy()
    if not doz.empty:
        doz['hafta'] = hafta_no(doz['olusturulan_at'], donem_baslangici)
        doz['yon'] = doz.apply(_yon, axis=1)

    satirlar = []
    for hafta in range(1, son_hafta + 1):
        h = doz[doz['hafta'] == hafta] if not doz.empty else doz
        if h.empty:
            satirlar.append({'hafta': hafta, 'dusuren': 0, 'yukselten': 0, 'ilk_atama': 0,
                             'salinan_kumulatif': 0, 'ilk_dusus_medyan_hafta': None})
            continue

        # Salınım kümülatiftir: dönem başından bu haftaya kadar ≥2 değişim yapan öğrenci.
        buraya_kadar = doz[doz['hafta'] <= hafta]
        salinan = int((buraya_kadar.groupby('student_id').size() >= 2).sum())

        dusenler = doz[doz['yon'] == 'dusurme']
        ilk_dusus = dusenler.groupby('student_id')['hafta'].min() if not dusenler.empty else pd.Series(dtype=float)

        satirlar.append({
            'hafta': hafta,
            'dusuren': int(h['student_id'][h['yon'] == 'dusurme'].nunique()),
            'yukselten': int(h['student_id'][h['yon'] == 'yukseltme'].nunique()),
            'ilk_atama': int(h['student_id'][h['yon'] == 'ilk_atama'].nunique()),
            'salinan_kumulatif': salinan,
            'ilk_dusus_medyan_hafta': float(ilk_dusus.median()) if not ilk_dusus.empty else None,
        })

    return pd.DataFrame(satirlar)


def tablo_sessizlik(olaylar: pd.DataFrame) -> pd.DataFrame:
    """TABLO 6 — sessizlik olaylarının kaynak kırılımı.

    4.4'ün tek tanımsız "çıkış oranı" göstergesinin yerini alan tablo budur: geçici ara,
    süresiz sessizlik ve mutlak çıkış AYRI AYRI sayılır (bkz. SessizlikKaynagi).
    """
    s = olaylar[olaylar['alan'] == 'silence_until'].copy()
    if s.empty:
        return pd.DataFrame(columns=['kaynak', 'olay', 'ogrenci', 'tur'])

    def _tur(satir: pd.Series) -> str:
        if pd.isna(satir['yeni_deger']) or satir['yeni_deger'] is None:
            return 'kaldirma'
        gun = (pd.to_datetime(satir['yeni_deger']) - pd.to_datetime(satir['olusturulan_at']).normalize()).days
        if gun > 3650:
            return 'suresiz'
        return 'gecici_{}_gun'.format(gun)

    s['tur'] = s.apply(_tur, axis=1)
    return (s.groupby(['kaynak', 'tur'], dropna=False)
            .agg(olay=('student_id', 'size'), ogrenci=('student_id', 'nunique'))
            .reset_index())


def tablolar(engine, donem_baslangici: dt.date, son_hafta: int) -> dict[str, pd.DataFrame]:
    olaylar = olaylari_oku(engine, donem_baslangici, son_hafta)
    return {
        'doz_hafta': tablo_doz(olaylar, donem_baslangici, son_hafta),
        'doz_sessizlik': tablo_sessizlik(olaylar),
    }


def main() -> None:
    argumanlar = ayristirici(__doc__).parse_args()
    donem_baslangici, son_hafta = kapsam(argumanlar)
    dogrula_donem_baslangici()

    with kosum('olcum_doz_degisikligi') as k:
        t = tablolar(get_engine(), donem_baslangici, son_hafta)

        tablo_bas(
            'TABLO 5 — Doz değişimleri (öğrencinin kendi hamlesi; anket import\'u hariç)',
            "profil_degisiklik_gecmisi, alan='weekly_hours_available', kaynak<>'anket'",
            t['doz_hafta'],
            'Niçin değiştirdiğini ölçmez; merdiven duyurulmadığı için düşük kullanım, '
            'düşük rahatsızlığın kanıtı değildir.',
        )
        tablo_bas(
            'TABLO 6 — Sessizlik olayları (kaynak × tür)',
            "profil_degisiklik_gecmisi, alan='silence_until'",
            t['doz_sessizlik'],
            '4.4\'ün "çıkış oranı" göstergesi bu tablodur; tek bir oran olarak okunamaz.',
        )

        for ad, tablo in t.items():
            csv_yaz(tablo, '{}.csv'.format(ad))

        k.detay(hafta=son_hafta, doz_olayi=int(t['doz_hafta']['dusuren'].sum()))

    print()
    print('CSV: python/var/olcum/doz_*.csv')


if __name__ == '__main__':
    main()
