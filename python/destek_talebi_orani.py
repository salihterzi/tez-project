# -*- coding: utf-8 -*-
"""
Destek Talebi Oranı — ölçüm serisi
====================================
"Destek lazım" butonuna basan öğrencilerin hafta hafta oranı (jüri oturumu 01, S2).

NİYE BU BETİK VAR
-----------------
Sistemin öğrenciye sunduğu korumalar kodda VAR ama veri ÜRETMİYOR. `KapanisKodu` hiçbir
yerde saklanmıyor — kapanış mesajını seçmek için anlık hesaplanıp atılıyor. Buna karşılık
butona basışın kendisi `oturum_mesaji`'ne (yon='gelen') ham metin olarak yazılıyor, yani
per-olay satır ZATEN var. Bu betik seriyi o satırlardan kurar; şema değişikliği gerekmez ve
GERİYE DÖNÜK de çalışır.

NE ÖLÇER, NE ÖLÇMEZ
-------------------
Ölçtüğü: öğrencinin "böyle olmuyor, yardım lazım" deme sıklığı — öğrenci HÂLÂ SİSTEMDEYKEN,
yani çıkıştan ÖNCE ateşleyen bir sinyal.
Ölçmediği: KAYGI. "Destek lazım" bir yardım talebidir, kaygı göstergesi değil; engel
taksonomisinin dördüncü dal boşluğunu (Flake ve ark., 2015) kapatmaz.

ÇIKARIM TUZAĞI (tezde ÖNCEDEN beyan edilmeli)
---------------------------------------------
"Kimse destek istemedi → zarar yok" demek, "kimse çıkmadı → razıydı" demekle AYNI hatadır.
Düşük oran, düşük zararın kanıtı DEĞİLDİR; bu oran yalnızca bir ALT SINIR'dır.

T1 KÖRLÜĞÜ: "Destek lazım" butonu yalnızca T2/T3 şablonlarında var. T1 (dönem başından beri
hiç girmemiş, yani en yüksek öncelikli mesajı alan) öğrencinin butonları
['Şimdi başla', 'Daha sonra'] — destek kapısı YOK. Paydanın tanımı bu yüzden "mesaj alan tüm
öğrenciler" değil, "destek butonu GÖREN öğrenciler"dir.

DONMUŞ SÖZLÜK: aşağıdaki dizgi `KapanisKodu::fromButonMetni()` ile aynı olmalı. Metin
değişirse bu betik hata vermez, SESSİZCE sıfır sayar — ona karşı
`tests/Enum/KapanisKoduTest.php` metni bu sözlüğe bağlar. Biri değişirse önce o test kırılır.

KULLANIM:
    docker compose exec python python destek_talebi_orani.py
"""

from __future__ import annotations

import datetime as dt

import pandas as pd

from db import get_engine
from kosum import kosum
from olcum_ortak import ayristirici, csv_yaz, dogrula_donem_baslangici, hafta_no, kapsam, tablo_bas

# tests/Enum/KapanisKoduTest.php ile BİRLİKTE güncellenmeli.
DESTEK_IFADELERI = ('Destek lazım',)

# Destek butonunu TAŞIYAN tetikleyiciler (src/Enum/WhatsAppTemplate.php::butonlar()).
# KABUL EDİLEN YAKLAŞIKLIK: buton yalnızca T2/T3'ün NORMAL FAZ varyantlarında var, ama
# `scheduled_message` faz bilgisi tutmuyor. Payda bu yüzden sınav öncesi fazlarda T2/T3 alan
# öğrencileri de içerir, yani GERÇEĞİNDEN BÜYÜKTÜR — raporlanan oran gerçek oranın ALT
# SINIRI'dır. Faz kırılımı gerekirse `term_phases` ile tarih üzerinden join edilmeli.
DESTEK_BUTONLU_TETIKLEYICILER = ('T2', 'T3')


def talepleri_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7)
    yer = ', '.join('%(ifade_{})s'.format(i) for i in range(len(DESTEK_IFADELERI)))
    params = {'baslangic': donem_baslangici, 'bitis': bitis}
    for i, ifade in enumerate(DESTEK_IFADELERI):
        params['ifade_{}'.format(i)] = ifade

    return pd.read_sql(
        """
        SELECT ogrenci_no AS student_id, olusturulan_at
        FROM oturum_mesaji
        WHERE yon = 'gelen'
          AND olusturulan_at >= %(baslangic)s AND olusturulan_at < %(bitis)s
          AND metin IN ({yer})
        """.format(yer=yer),
        engine, params=params,
    )


def butonu_gorenleri_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    """Destek butonu taşıyan bir mesaj GERÇEKTEN gönderilmiş öğrenci-hafta çiftleri."""
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7)
    yer = ', '.join('%(t_{})s'.format(i) for i in range(len(DESTEK_BUTONLU_TETIKLEYICILER)))
    params = {'baslangic': donem_baslangici, 'bitis': bitis}
    for i, t in enumerate(DESTEK_BUTONLU_TETIKLEYICILER):
        params['t_{}'.format(i)] = t

    return pd.read_sql(
        """
        SELECT student_id, sent_at AS olusturulan_at
        FROM scheduled_message
        WHERE sent_at IS NOT NULL
          AND sent_at >= %(baslangic)s AND sent_at < %(bitis)s
          AND `trigger` IN ({yer})
        """.format(yer=yer),
        engine, params=params,
    )


def tablo_destek(talepler: pd.DataFrame, gorenler: pd.DataFrame,
                 donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    """TABLO 4 — hafta × (butonu gören, destek isteyen, oran)."""
    if not gorenler.empty:
        gorenler = gorenler.assign(hafta=hafta_no(gorenler['olusturulan_at'], donem_baslangici))
    if not talepler.empty:
        talepler = talepler.assign(hafta=hafta_no(talepler['olusturulan_at'], donem_baslangici))

    satirlar = []
    for hafta in range(1, son_hafta + 1):
        payda = int(gorenler.loc[gorenler['hafta'] == hafta, 'student_id'].nunique()) if not gorenler.empty else 0
        pay = int(talepler.loc[talepler['hafta'] == hafta, 'student_id'].nunique()) if not talepler.empty else 0
        satirlar.append({
            'hafta': hafta,
            'butonu_goren': payda,
            'destek_isteyen': pay,
            'oran_yuzde': round(pay / payda * 100, 1) if payda else None,
        })

    return pd.DataFrame(satirlar)


def tablolar(engine, donem_baslangici: dt.date, son_hafta: int) -> dict[str, pd.DataFrame]:
    return {
        'destek_hafta': tablo_destek(
            talepleri_oku(engine, donem_baslangici, son_hafta),
            butonu_gorenleri_oku(engine, donem_baslangici, son_hafta),
            donem_baslangici, son_hafta,
        ),
    }


def main() -> None:
    argumanlar = ayristirici(__doc__).parse_args()
    donem_baslangici, son_hafta = kapsam(argumanlar)
    dogrula_donem_baslangici()

    with kosum('olcum_destek_talebi') as k:
        t = tablolar(get_engine(), donem_baslangici, son_hafta)

        tablo_bas(
            'TABLO 4 — Destek talebi oranı',
            "oturum_mesaji (yon=gelen, metin={}) / scheduled_message (trigger IN {})"
            .format(DESTEK_IFADELERI, DESTEK_BUTONLU_TETIKLEYICILER),
            t['destek_hafta'],
            'Kaygıyı ölçmez. Düşük oran, düşük zararın kanıtı DEĞİLDİR — bu bir alt sınırdır. '
            'T1 dalındaki öğrenciler paydada yoktur (o dalda buton yok).',
        )

        for ad, tablo in t.items():
            csv_yaz(tablo, '{}.csv'.format(ad))

        k.detay(hafta=son_hafta, talep=int(t['destek_hafta']['destek_isteyen'].sum()))

    print()
    print('CSV: python/var/olcum/destek_*.csv')


if __name__ == '__main__':
    main()
