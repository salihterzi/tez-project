# -*- coding: utf-8 -*-
"""
Gerçekleşen Haftalık Proaktif Yük — ölçüm serisi
=================================================
Öğrenci başına, dönem haftası başına FİİLEN GÖNDERİLMİŞ proaktif mesaj sayısı
(jüri oturumu 01, S3).

NİYE BU BETİK VAR
-----------------
Elimizde yalnızca KODUN İZİN VERDİĞİ tavan vardı: haftada 6 Günlük Kontrol + 1 tetikleyici
+ 1 hatırlatma = 8, artı sınav günü mesajları. Gerçekte ne teslim edildiğini kimse
bilmiyordu; `Degerlendirme_Tasarimi` 4.4 maliyet göstergesi vaat ediyor ama üretecek hiçbir
şey yoktu. Etik metindeki "haftada en fazla bir tetikleyici" sözü de yalnızca TETİKLEYİCİ
kanalını bağlıyor — tavan dışı kanallar sayılmadan o söz yanıltıcı.

KAYNAK NİYE `scheduled_message`
-------------------------------
`sent_message_log` YETMEZ: yalnızca tetikleyicileri (T1-T4) tutuyor, Günlük Kontrol /
hatırlatma / sınav günü orada YOK. `scheduled_message` beş kanalın beşini de taşıyor
(`kind`) ve `sent_at IS NOT NULL` gerçekten gönderilmiş olanı veriyor.

NE ÖLÇER, NE ÖLÇMEZ
-------------------
Ölçtüğü: bizim gönderdiğimiz. Ölçmediği: öğrencinin GÖRDÜĞÜ. Teslim edilmeyen mesaj burada
"gönderildi" sayılır ve Meta'nın kategori tavanı düşük etkileşimli alıcıları elediği için
gerçek maruziyet bu sayıdan DÜŞÜK ve YANLIDIR. Reaktif (webhook) yanıtlar da kapsam dışı —
onlar öğrencinin kendi başlattığı diyaloğun devamı, proaktif yük değil.

KULLANIM:
    docker compose exec python python ogrenci_haftalik_yuk.py
    docker compose exec python python ogrenci_haftalik_yuk.py --hafta 2
"""

from __future__ import annotations

import datetime as dt

import pandas as pd

from db import get_engine
from kosum import kosum
from olcum_ortak import ayristirici, csv_yaz, dogrula_donem_baslangici, hafta_no, kapsam, tablo_bas

# ScheduledMessageKind ile AYNI sıra ve değerler (src/Enum/ScheduledMessageKind.php).
# Yeni bir kanal eklenirse buraya da eklenmeli — eksik kalırsa o kanal yükte GÖRÜNMEZ.
KANALLAR = ('gunluk_kontrol', 'm1', 'variant', 'reminder', 'sinav_gunu')

# MessageFrequencyPolicy::HAFTALIK_UST_SINIR yalnızca bu ikisini bağlıyor.
TAVANA_DAHIL = ('m1', 'variant')


def gonderimleri_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    sql = """
        SELECT student_id, kind, sent_at
        FROM scheduled_message
        WHERE sent_at IS NOT NULL
          AND sent_at >= %(baslangic)s
          AND sent_at < %(bitis)s
    """
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7)
    return pd.read_sql(sql, engine, params={'baslangic': donem_baslangici, 'bitis': bitis})


def tablo_1_dagilim(gonderimler: pd.DataFrame, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    """TABLO 1 — hafta × (mesaj alan öğrenci, medyan, %90, maksimum)."""
    satirlar = []
    if not gonderimler.empty:
        gonderimler = gonderimler.assign(hafta=hafta_no(gonderimler['sent_at'], donem_baslangici))

    for hafta in range(1, son_hafta + 1):
        h = gonderimler[gonderimler['hafta'] == hafta] if not gonderimler.empty else gonderimler
        if h.empty:
            satirlar.append({'hafta': hafta, 'mesaj_alan_ogrenci': 0, 'medyan': 0,
                             'yuzde_90': 0, 'maksimum': 0, 'toplam_gonderim': 0})
            continue

        kisi_basina = h.groupby('student_id').size()
        satirlar.append({
            'hafta': hafta,
            'mesaj_alan_ogrenci': int(kisi_basina.size),
            'medyan': float(kisi_basina.median()),
            'yuzde_90': float(kisi_basina.quantile(0.90)),
            'maksimum': int(kisi_basina.max()),
            'toplam_gonderim': int(len(h)),
        })

    return pd.DataFrame(satirlar)


def tablo_2_kanal(gonderimler: pd.DataFrame, donem_baslangici: dt.date, hafta: int) -> pd.DataFrame:
    """TABLO 2 — verilen haftanın kanal kırılımı."""
    if gonderimler.empty:
        h = gonderimler
    else:
        g = gonderimler.assign(hafta=hafta_no(gonderimler['sent_at'], donem_baslangici))
        h = g[g['hafta'] == hafta]

    satirlar = []
    for kanal in KANALLAR:
        k = h[h['kind'] == kanal] if not h.empty else h
        satirlar.append({
            'kanal': kanal,
            'gonderim': int(len(k)),
            'mesaj_alan_ogrenci': int(k['student_id'].nunique()) if not k.empty else 0,
            'haftalik_tavana_dahil': 'evet' if kanal in TAVANA_DAHIL else 'hayir',
        })

    return pd.DataFrame(satirlar)


def tablo_3_kisi_bazli(gonderimler: pd.DataFrame, donem_baslangici: dt.date) -> pd.DataFrame:
    """Öğrenci × hafta × kanal ham kırılımı — CSV'ye gider, rapora özet olarak girer."""
    if gonderimler.empty:
        return pd.DataFrame(columns=['student_id', 'hafta', 'kind', 'gonderim'])

    g = gonderimler.assign(hafta=hafta_no(gonderimler['sent_at'], donem_baslangici))
    return (g.groupby(['student_id', 'hafta', 'kind']).size()
            .reset_index(name='gonderim')
            .sort_values(['student_id', 'hafta', 'kind']))


def tablolar(engine, donem_baslangici: dt.date, son_hafta: int) -> dict[str, pd.DataFrame]:
    """Rapor derleyicisinin ({@see olcum_raporu}) çağırdığı tek giriş noktası."""
    gonderimler = gonderimleri_oku(engine, donem_baslangici, son_hafta)
    return {
        'yuk_dagilimi': tablo_1_dagilim(gonderimler, donem_baslangici, son_hafta),
        'yuk_kanal': tablo_2_kanal(gonderimler, donem_baslangici, son_hafta),
        'yuk_kisi': tablo_3_kisi_bazli(gonderimler, donem_baslangici),
    }


def main() -> None:
    argumanlar = ayristirici(__doc__).parse_args()
    donem_baslangici, son_hafta = kapsam(argumanlar)
    dogrula_donem_baslangici()

    with kosum('olcum_haftalik_yuk') as k:
        engine = get_engine()
        t = tablolar(engine, donem_baslangici, son_hafta)

        tablo_bas(
            'TABLO 1 — Gerçekleşen haftalık proaktif yük (öğrenci başına)',
            'scheduled_message (sent_at IS NOT NULL), dönem haftası',
            t['yuk_dagilimi'],
            'Öğrencinin GÖRDÜĞÜNÜ ölçmez: teslim edilmeyen mesaj da "gönderildi" sayılır.',
        )
        tablo_bas(
            'TABLO 2 — Yükün kanal kırılımı (hafta {})'.format(son_hafta),
            'scheduled_message.kind',
            t['yuk_kanal'],
            'Haftalık tavan yalnızca m1/variant kanallarını bağlar; diğer üçü tavan DIŞIDIR.',
        )

        for ad, tablo in t.items():
            csv_yaz(tablo, '{}.csv'.format(ad))

        k.detay(hafta=son_hafta, satir=int(len(t['yuk_kisi'])))

    print()
    print('CSV: python/var/olcum/yuk_*.csv')


if __name__ == '__main__':
    main()
