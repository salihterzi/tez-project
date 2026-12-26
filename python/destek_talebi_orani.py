# -*- coding: utf-8 -*-
"""
Destek Talebi Oranı — olumsuz sonuç izleme sinyali 1/3
======================================================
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
taksonomisinin dördüncü dal boşluğunu (Flake ve ark., 2015) kapatmaz, yalnızca gözlenebilir
bir yakınsağını verir.

ÇIKARIM TUZAĞI (tezde ÖNCEDEN beyan edilmeli)
---------------------------------------------
"Kimse destek istemedi → zarar yok" demek, "kimse çıkmadı → razıydı" demekle AYNI hatadır.
Düşük oran, düşük zararın kanıtı DEĞİLDİR; bu oran yalnızca bir ALT SINIR'dır — butonu
görmeyen, basmayan ya da T1'de olduğu için hiç butonu olmayan öğrenci burada görünmez.

T1 KÖRLÜĞÜ: "Destek lazım" butonu yalnızca T2/T3 Normal şablonlarında var. T1 (dönem başından
beri hiç girmemiş, yani en yüksek öncelikli mesajı alan) öğrencinin butonları
['Şimdi başla', 'Daha sonra'] — destek kapısı YOK. Bu betiğin paydası bu yüzden "mesaj alan
tüm öğrenciler" değil, "destek butonu GÖREN öğrenciler"dir; iki oran ayrı raporlanır.

DONMUŞ SÖZLÜK: aşağıdaki dizgi `KapanisKodu::fromButonMetni()` ile aynı olmalı. Metin
değişirse bu betik hata vermez, SESSİZCE sıfır sayar — ona karşı
`tests/Enum/KapanisKoduTest.php` metni bu sözlüğe bağlar. Biri değişirse önce o test kırılır.

KULLANIM (python container'ı içinde):
    docker compose exec python python destek_talebi_orani.py
    docker compose exec python python destek_talebi_orani.py --donem-baslangici 2027-02-23
"""

import argparse
import datetime as dt
import pathlib

import pandas as pd

from db import get_engine

# --- Donmuş sözlük: tests/Enum/KapanisKoduTest.php ile BİRLİKTE güncellenmeli -------------
DESTEK_IFADELERI = ('Destek lazım',)

# Destek butonunu TAŞIYAN tetikleyiciler (T2/T3) — paydanın tanımı.
# Kaynak: src/Enum/WhatsAppTemplate.php::butonlar() ve TriggerMessageCatalog.
#
# KABUL EDİLEN YAKLAŞIKLIK: buton yalnızca T2/T3'ün NORMAL FAZ varyantlarında var, ama
# `sent_message_log` faz bilgisi TUTMUYOR (kolonlar: student_id, trigger, variant_no, sent_at,
# replied_at, reminder_sent_at). Bu yüzden payda, sınav öncesi fazlarda T2/T3 alan öğrencileri
# de içerir ve GERÇEĞİNDEN BÜYÜKTÜR — yani raporlanan oran gerçek oranın ALT SINIRI'dır.
# Fazla kırılım gerekirse `term_phases` ile tarih üzerinden join edilmeli.
DESTEK_BUTONLU_TETIKLEYICILER = ('T2', 'T3')

VAR_DIZINI = pathlib.Path(__file__).parent / 'var'


def _hafta_no(tarih: pd.Series, donem_baslangici: dt.date) -> pd.Series:
    """Dönem başlangıcına göre 1'den başlayan hafta numarası."""
    gun_farki = (pd.to_datetime(tarih).dt.normalize() - pd.Timestamp(donem_baslangici)).dt.days
    return (gun_farki // 7) + 1


def destek_taleplerini_oku(engine, donem_baslangici: dt.date) -> pd.DataFrame:
    """`oturum_mesaji`'ndeki gelen destek talebi satırları."""
    kosullar = ' OR '.join(['metin = %(ifade_{})s'.format(i) for i in range(len(DESTEK_IFADELERI))])
    params = {'baslangic': donem_baslangici}
    for i, ifade in enumerate(DESTEK_IFADELERI):
        params['ifade_{}'.format(i)] = ifade

    sql = """
        SELECT ogrenci_no, oturum_id, olusturulan_at
        FROM oturum_mesaji
        WHERE yon = 'gelen'
          AND olusturulan_at >= %(baslangic)s
          AND ({kosullar})
    """.format(kosullar=kosullar)

    return pd.read_sql(sql, engine, params=params)


def destek_butonu_goren_ogrenciler(engine, donem_baslangici: dt.date) -> pd.DataFrame:
    """Destek butonu TAŞIYAN bir proaktif mesaj gerçekten gönderilmiş öğrenci-hafta çiftleri.

    Paydanın doğru tanımı budur: butonu hiç görmemiş öğrenci (T1 dalındakiler dahil) oranın
    paydasında yer almamalı, yoksa oran mekanik olarak küçülür.
    """
    yer_tutucular = ', '.join(['%(trigger_{})s'.format(i) for i in range(len(DESTEK_BUTONLU_TETIKLEYICILER))])
    params = {'baslangic': donem_baslangici}
    for i, tetikleyici in enumerate(DESTEK_BUTONLU_TETIKLEYICILER):
        params['trigger_{}'.format(i)] = tetikleyici

    sql = """
        SELECT student_id AS ogrenci_no, sent_at AS olusturulan_at
        FROM sent_message_log
        WHERE sent_at >= %(baslangic)s
          AND `trigger` IN ({yer_tutucular})
    """.format(yer_tutucular=yer_tutucular)

    return pd.read_sql(sql, engine, params=params)


def tablo_kur(talepler: pd.DataFrame, gorenler: pd.DataFrame, donem_baslangici: dt.date) -> pd.DataFrame:
    """TABLO 1 — hafta × (destek butonu gören öğrenci, destek isteyen öğrenci, oran)."""
    if not gorenler.empty:
        gorenler = gorenler.assign(hafta=_hafta_no(gorenler['olusturulan_at'], donem_baslangici))
        payda = gorenler.groupby('hafta')['ogrenci_no'].nunique().rename('butonu_goren')
    else:
        payda = pd.Series(dtype='int64', name='butonu_goren')

    if not talepler.empty:
        talepler = talepler.assign(hafta=_hafta_no(talepler['olusturulan_at'], donem_baslangici))
        pay = talepler.groupby('hafta')['ogrenci_no'].nunique().rename('destek_isteyen')
    else:
        pay = pd.Series(dtype='int64', name='destek_isteyen')

    tablo = pd.concat([payda, pay], axis=1).fillna(0).astype(int).sort_index()
    tablo['oran_yuzde'] = (tablo['destek_isteyen'] / tablo['butonu_goren'].replace(0, pd.NA) * 100).round(1)
    return tablo.reset_index().rename(columns={'index': 'hafta'})


def main():
    ayristirici = argparse.ArgumentParser(description=__doc__)
    ayristirici.add_argument(
        '--donem-baslangici',
        default='2027-02-23',
        help='Dönem başlangıç tarihi (YYYY-AA-GG). Varsayılan, '
             'DailyTriggerEvaluator::TERM_START_DATE ile aynı olmalı.',
    )
    argumanlar = ayristirici.parse_args()
    donem_baslangici = dt.date.fromisoformat(argumanlar.donem_baslangici)

    engine = get_engine()
    talepler = destek_taleplerini_oku(engine, donem_baslangici)
    gorenler = destek_butonu_goren_ogrenciler(engine, donem_baslangici)
    tablo = tablo_kur(talepler, gorenler, donem_baslangici)

    print('TABLO 1 — Destek talebi oranı (hafta bazında)')
    print('Dönem başlangıcı: {}  ·  Donmuş sözlük: {}'.format(donem_baslangici, DESTEK_IFADELERI))
    print('Payda: destek butonu TAŞIYAN bir mesaj gerçekten gönderilmiş öğrenciler '
          '(T1 dalındakiler hariç — o dalda buton yok).')
    print()
    print(tablo.to_string(index=False) if not tablo.empty else '(veri yok)')
    print()
    print('UYARI: düşük oran, düşük zararın kanıtı DEĞİLDİR — bu bir ALT SINIR ölçüsüdür.')

    VAR_DIZINI.mkdir(exist_ok=True)
    cikti = VAR_DIZINI / 'tablo_1_destek_talebi_orani.csv'
    tablo.to_csv(cikti, index=False)
    print('Kaydedildi: {}'.format(cikti))


if __name__ == '__main__':
    main()
