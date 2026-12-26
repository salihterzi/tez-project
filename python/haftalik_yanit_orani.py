# -*- coding: utf-8 -*-
"""
Haftalık Yanıt Oranı ve Gecikme — ölçüm serisi
================================================
Proaktif mesajların hafta hafta yanıtlanma oranı ve yanıt gecikmesi
(jüri oturumu 01, S3 — mesaj yorgunluğu/aşınma).

NİYE BU BETİK VAR
-----------------
`Degerlendirme_Tasarimi` 4.4 yanıt oranını DÖNEM MEDYANI olarak raporluyor; 14 hafta
boyunca hafta hafta nasıl seyrettiği analiz planında YOK. Oysa etkisi ilk haftalarda
yoğunlaşan bir müdahale, dönem ortalamasında erimiş görünür. Bu betik seriyi üretir —
ama tek başına aşınma İDDİASI kurmaz, bkz. aşağıdaki uyarı.

NİYE `sent_message_log` DEĞİL
-----------------------------
İki ayrı sebeple yanıltıcı olurdu:
  1. `sent_at` KARAR ANI'dır (02:30'daki değerlendirme), gerçek gönderim anı değil —
     mesaj öğrencinin tercih saatinde (ör. 19:00) gidiyor. Gecikme oradan hesaplanırsa
     kuyruk bekleme süresi yanıt gecikmesine eklenir.
  2. `replied_at`, öğrenciden GELEN HERHANGİ bir mesajla işaretleniyor (bkz.
     WhatsAppWebhookController'ın ilgili docblock'u: "eşleşip eşleşmediğine bakılmaksızın
     TÜM kayıtları"), yani o tetikleyiciye verilen yanıt olmak zorunda değil.
  3. Tablo yalnızca TETİKLEYİCİLERİ tutuyor; Günlük Kontrol / hatırlatma / sınav günü yok.

Bu yüzden kaynak `scheduled_message` (gerçek `sent_at`, beş kanal) + `oturum_mesaji`
(`yon='gelen'`).

ATFETME KURALI
--------------
Her GELEN mesaj, kendisinden ÖNCEKİ en yakın proaktif gönderime atfedilir ve atıf penceresi
24 SAAT'tir (tezin birincil sonuç penceresiyle aynı, 4.1). Bir gönderim, kendisine en az bir
gelen mesaj atfedildiyse "yanıtlandı" sayılır. Günlük Kontrol kanalı günde bir
gönderebildiği için "en yakın önceki" kuralı şart: aksi halde tek bir yanıt iki gönderime
birden sayılırdı.

NE ÖLÇER, NE ÖLÇMEZ
-------------------
Ölçtüğü: yanıt davranışı. Ölçmediği: aşınma. Düşen bir seri, mesaj yorgunluğunun KANITI
DEĞİLDİR — `mesaj_günü × hafta` etkileşimi analiz planına (Bölüm 6) yazılmadan bu seri
yalnızca betimleyicidir; veri görüldükten sonra eklenen bir etkileşim terimi Bölüm 1'in
birinci ilkesini ihlal eder.

KULLANIM:
    docker compose exec python python haftalik_yanit_orani.py
"""

from __future__ import annotations

import datetime as dt

import pandas as pd

from db import get_engine
from kosum import kosum
from olcum_ortak import ayristirici, csv_yaz, dogrula_donem_baslangici, hafta_no, kapsam, tablo_bas

ATIF_PENCERESI = pd.Timedelta(hours=24)


def gonderimleri_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7)
    return pd.read_sql(
        """
        SELECT id, student_id, kind, sent_at
        FROM scheduled_message
        WHERE sent_at IS NOT NULL AND sent_at >= %(baslangic)s AND sent_at < %(bitis)s
        """,
        engine, params={'baslangic': donem_baslangici, 'bitis': bitis},
    )


def gelenleri_oku(engine, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    # Atıf penceresi 24 saat olduğu için bitiş bir gün GENİŞ alınır: dönemin son gününde
    # gönderilen mesajın yanıtı ertesi güne taşabilir.
    bitis = donem_baslangici + dt.timedelta(days=son_hafta * 7 + 1)
    return pd.read_sql(
        """
        SELECT ogrenci_no AS student_id, olusturulan_at
        FROM oturum_mesaji
        WHERE yon = 'gelen' AND olusturulan_at >= %(baslangic)s AND olusturulan_at < %(bitis)s
        """,
        engine, params={'baslangic': donem_baslangici, 'bitis': bitis},
    )


def yanitlari_atfet(gonderimler: pd.DataFrame, gelenler: pd.DataFrame) -> pd.DataFrame:
    """Her gönderime, 24 saat içindeki İLK yanıtın gecikmesini ekler (yoksa NaT)."""
    g = gonderimler.assign(sent_at=pd.to_datetime(gonderimler['sent_at']))
    if gelenler.empty:
        return g.assign(ilk_yanit_at=pd.NaT, gecikme_dk=pd.NA)

    gl = gelenler.assign(olusturulan_at=pd.to_datetime(gelenler['olusturulan_at']))

    # Her GELEN mesajı, kendisinden önceki en yakın gönderime bağla (24 saat toleransla).
    eslesme = pd.merge_asof(
        gl.sort_values('olusturulan_at'),
        g.sort_values('sent_at')[['id', 'student_id', 'sent_at']],
        left_on='olusturulan_at', right_on='sent_at', by='student_id',
        direction='backward', tolerance=ATIF_PENCERESI,
    ).dropna(subset=['id'])

    ilk = eslesme.groupby('id')['olusturulan_at'].min().rename('ilk_yanit_at')
    g = g.merge(ilk, how='left', left_on='id', right_index=True)
    g['gecikme_dk'] = (g['ilk_yanit_at'] - g['sent_at']).dt.total_seconds() / 60
    return g


def tablo_yanit(atifli: pd.DataFrame, donem_baslangici: dt.date, son_hafta: int) -> pd.DataFrame:
    """TABLO 3 — hafta × (gönderilen, yanıtlanan, oran, gecikme medyanı)."""
    satirlar = []
    if not atifli.empty:
        atifli = atifli.assign(hafta=hafta_no(atifli['sent_at'], donem_baslangici))

    for hafta in range(1, son_hafta + 1):
        h = atifli[atifli['hafta'] == hafta] if not atifli.empty else atifli
        gonderilen = int(len(h))
        yanitlanan = int(h['ilk_yanit_at'].notna().sum()) if gonderilen else 0
        satirlar.append({
            'hafta': hafta,
            'gonderilen': gonderilen,
            'yanitlanan': yanitlanan,
            'oran_yuzde': round(yanitlanan / gonderilen * 100, 1) if gonderilen else None,
            'gecikme_medyan_dk': round(float(h.loc[h['ilk_yanit_at'].notna(), 'gecikme_dk'].median()), 1)
            if yanitlanan else None,
        })

    return pd.DataFrame(satirlar)


def tablo_kanal(atifli: pd.DataFrame) -> pd.DataFrame:
    """Kanal başına yanıt oranı — hangi kanalın gerçekten karşılık bulduğu."""
    if atifli.empty:
        return pd.DataFrame(columns=['kanal', 'gonderilen', 'yanitlanan', 'oran_yuzde'])

    k = atifli.groupby('kind').agg(
        gonderilen=('id', 'size'),
        yanitlanan=('ilk_yanit_at', lambda s: int(s.notna().sum())),
    ).reset_index().rename(columns={'kind': 'kanal'})
    k['oran_yuzde'] = (k['yanitlanan'] / k['gonderilen'] * 100).round(1)
    return k.sort_values('kanal')


def tablolar(engine, donem_baslangici: dt.date, son_hafta: int) -> dict[str, pd.DataFrame]:
    atifli = yanitlari_atfet(
        gonderimleri_oku(engine, donem_baslangici, son_hafta),
        gelenleri_oku(engine, donem_baslangici, son_hafta),
    )
    return {
        'yanit_hafta': tablo_yanit(atifli, donem_baslangici, son_hafta),
        'yanit_kanal': tablo_kanal(atifli),
    }


def main() -> None:
    argumanlar = ayristirici(__doc__).parse_args()
    donem_baslangici, son_hafta = kapsam(argumanlar)
    dogrula_donem_baslangici()

    with kosum('olcum_yanit_orani') as k:
        t = tablolar(get_engine(), donem_baslangici, son_hafta)

        tablo_bas(
            'TABLO 3 — Yanıt oranı ve gecikme (hafta bazında)',
            'scheduled_message.sent_at + oturum_mesaji (yon=gelen), 24 saatlik atıf penceresi',
            t['yanit_hafta'],
            'Aşınmayı ölçmez: düşen seri, mesaj yorgunluğunun kanıtı DEĞİLDİR.',
        )
        tablo_bas(
            'TABLO 3b — Kanal başına yanıt oranı',
            'aynı kaynak, kanal kırılımı',
            t['yanit_kanal'],
        )

        for ad, tablo in t.items():
            csv_yaz(tablo, '{}.csv'.format(ad))

        k.detay(hafta=son_hafta, gonderim=int(t['yanit_hafta']['gonderilen'].sum()))

    print()
    print('CSV: python/var/olcum/yanit_*.csv')


if __name__ == '__main__':
    main()
