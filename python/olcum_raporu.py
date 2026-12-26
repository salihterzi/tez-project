# -*- coding: utf-8 -*-
"""
Ölçüm Raporu Derleyicisi
==========================
Ölçüm betiklerinin tablolarını tek bir Markdown raporunda toplar:
`olcum/hafta-<NN>-<YYYYAAGG>.md` (jüri oturumu 01).

NİYE AYRI BİR DERLEYİCİ
-----------------------
Betiklerin stdout'u cron tarafından log dosyasına ekleniyor ve CSV'ler `python/var/`
altında — ikisi de `.gitignore`'da, yani tez tablosu versiyonlanmıyor ve "untracked
dosyalar kayboluyor" kuralına giriyor. Rapor TRACKED bir dizine yazılır: açılır okunur,
hafta hafta `git diff` ile karşılaştırılır, ve tezdeki tablo oradan alınır — kaynağı belli.

CSV'LERİ OKUMAZ, SORGULARI YENİDEN KOŞAR: her betiğin `tablolar()` fonksiyonunu import edip
çağırır. CSV'yi ara katman yapmak, betik ile rapor arasına sessizce bayatlayabilen bir dosya
koyardı (betik koşmadıysa rapor eski CSV'yi gerçek sanırdı).

İDEMPOTENT: aynı hafta için ikinci koşum AYNI dosyayı üretir (overwrite, append değil).
Dosya değiştiyse ya veri ya betik değişmiştir — ikisi de bilinmesi gereken şey.

KULLANIM:
    docker compose exec python python olcum_raporu.py
    docker compose exec python python olcum_raporu.py --hafta 2
"""

from __future__ import annotations

import datetime as dt
import importlib

import pandas as pd

from db import get_engine
from kosum import kosum
from olcum_ortak import (RAPOR_DIZINI, ayristirici, dogrula_donem_baslangici, hafta_araligi,
                         kapsam)

# (modül adı, koşum kaydındaki iş adı) — sıra rapordaki tablo sırasını belirler.
KAYNAKLAR = (
    ('ogrenci_haftalik_yuk', 'olcum_haftalik_yuk'),
    ('haftalik_yanit_orani', 'olcum_yanit_orani'),
    ('destek_talebi_orani', 'olcum_destek_talebi'),
    ('doz_degisikligi_raporu', 'olcum_doz_degisikligi'),
)

# Rapordaki başlık ve açıklamalar. Anahtar, betiklerin `tablolar()` sözlüğündeki addır.
BASLIKLAR = {
    'yuk_dagilimi': ('TABLO 1 — Gerçekleşen haftalık proaktif yük (öğrenci başına)',
                     'scheduled_message (sent_at IS NOT NULL), dönem haftası',
                     'Öğrencinin GÖRDÜĞÜNÜ ölçmez: teslim edilmeyen mesaj da "gönderildi" sayılır; '
                     'Meta kategori tavanı düşük etkileşimli alıcıları elediği için gerçek maruziyet '
                     'bundan DÜŞÜK ve yanlıdır.'),
    'yuk_kanal': ('TABLO 2 — Yükün kanal kırılımı (son hafta)',
                  'scheduled_message.kind',
                  'Haftalık tavan yalnızca m1/variant kanallarını bağlar; Günlük Kontrol, '
                  'hatırlatma ve sınav günü tavan DIŞIDIR.'),
    'yanit_hafta': ('TABLO 3 — Yanıt oranı ve gecikme',
                    'scheduled_message.sent_at + oturum_mesaji (yon=gelen), 24 saatlik atıf penceresi',
                    'Aşınmayı ölçmez: düşen seri mesaj yorgunluğunun KANITI DEĞİLDİR. '
                    '`mesaj_günü × hafta` etkileşimi Bölüm 6\'ya yazılmadan bu seri betimleyicidir.'),
    'yanit_kanal': ('TABLO 3b — Kanal başına yanıt oranı', 'aynı kaynak, kanal kırılımı', None),
    'destek_hafta': ('TABLO 4 — Destek talebi oranı',
                     'oturum_mesaji (metin="Destek lazım") / destek butonu taşıyan gönderimler',
                     'Kaygıyı ölçmez. Düşük oran, düşük zararın kanıtı DEĞİLDİR — alt sınırdır. '
                     'T1 dalındaki öğrenciler paydada yoktur (o dalda buton yok).'),
    'doz_hafta': ('TABLO 5 — Doz değişimleri (öğrencinin kendi hamlesi)',
                  "profil_degisiklik_gecmisi, alan='weekly_hours_available', kaynak<>'anket'",
                  'Niçin değiştirdiğini ölçmez; merdiven öğrenciye duyurulmadığı için düşük '
                  'kullanım, düşük rahatsızlığın kanıtı değildir.'),
    'doz_sessizlik': ('TABLO 6 — Sessizlik olayları (kaynak × tür)',
                      "profil_degisiklik_gecmisi, alan='silence_until'",
                      '`Degerlendirme_Tasarimi` 4.4\'ün "çıkış oranı" göstergesi BU TABLODUR; '
                      'tek bir oran olarak okunamaz — geçici ara, süresiz sessizlik ve mutlak '
                      'çıkış ayrı kategorilerdir.'),
}

# Kişi bazlı ham kırılımlar rapora girmez (53 bin satır), yalnızca CSV'de durur.
RAPORA_GIRMEZ = ('yuk_kisi',)


def _hucre(deger) -> str:
    """Markdown hücresi.

    `None` içeren bir sütun pandas'ta float'a döndüğü için tam sayılar "1.0" diye basılıyordu;
    tam değerli float'lar tam sayı olarak yazılır. Boş hücre görünmez kalmasın diye tire.
    """
    if deger is None or pd.isna(deger):
        return '—'
    if isinstance(deger, float) and deger.is_integer():
        return str(int(deger))
    return str(deger)


def _markdown_tablo(tablo: pd.DataFrame) -> str:
    if tablo.empty:
        return '_(veri yok)_'

    basliklar = list(tablo.columns)
    satirlar = ['| ' + ' | '.join(str(b) for b in basliklar) + ' |',
                '|' + '|'.join(['---'] * len(basliklar)) + '|']
    for _, satir in tablo.iterrows():
        satirlar.append('| ' + ' | '.join(_hucre(d) for d in satir.tolist()) + ' |')
    return '\n'.join(satirlar)


def rapor_uret(engine, donem_baslangici: dt.date, son_hafta: int) -> str:
    ilk_gun, son_gun = hafta_araligi(donem_baslangici, son_hafta)
    parcalar = [
        '# Ölçüm raporu — hafta {:02d} ({} … {})'.format(son_hafta, ilk_gun, son_gun),
        '',
        'Dönem başlangıcı: {} · Üretim: {:%Y-%m-%d %H:%M}'.format(
            donem_baslangici, dt.datetime.now()),
        '',
        '> Bu dosya `python/olcum_raporu.py` tarafından ÜRETİLİR — elle düzenlenmez.',
        '> Aynı hafta için yeniden koşum aynı dosyayı üretir; `git diff` boş değilse ya veri',
        '> ya betik değişmiştir.',
        '',
    ]

    for modul_adi, _ in KAYNAKLAR:
        modul = importlib.import_module(modul_adi)
        for ad, tablo in modul.tablolar(engine, donem_baslangici, son_hafta).items():
            if ad in RAPORA_GIRMEZ:
                continue
            baslik, kaynak, ne_olcmez = BASLIKLAR.get(ad, (ad, '(kaynak belirtilmedi)', None))
            parcalar += ['## {}'.format(baslik), '',
                         'Kaynak: `{}`'.format(kaynak), '',
                         _markdown_tablo(tablo), '']
            if ne_olcmez:
                parcalar += ['**Ne ölçmez:** {}'.format(ne_olcmez), '']

    parcalar += [
        '## Muhafız — eşik aşımları',
        '',
        '_Henüz kurulmadı._ Olumsuz sonuç izleme protokolü (`python/olumsuz_sonuc_izleme.py`)',
        '`weekly_hours_available = null` varsayılanı kararına bağlı: anket boşken sistem 7 gün',
        'gönderdiği için "haftalık toplam ≥5" eşiği şu an HER öğrenci için ateşlerdi',
        '(jüri oturumu 01, S2 — jürinin yakaladığı çelişki). Varsayılan kararı verilmeden eşik',
        'sabitlenemez.',
        '',
        '## Koşum kaydı',
        '',
        'Bu raporu üreten betiklerin son koşumları: `make durum-kosum`',
        '(tablo: `kosum_gecmisi`, iş adları: {}).'.format(
            ', '.join('`{}`'.format(is_adi) for _, is_adi in KAYNAKLAR)),
        '',
    ]

    return '\n'.join(parcalar)


def main() -> None:
    argumanlar = ayristirici(__doc__).parse_args()
    donem_baslangici, son_hafta = kapsam(argumanlar)
    dogrula_donem_baslangici()

    with kosum('olcum_raporu') as k:
        metin = rapor_uret(get_engine(), donem_baslangici, son_hafta)

        RAPOR_DIZINI.mkdir(parents=True, exist_ok=True)
        _, son_gun = hafta_araligi(donem_baslangici, son_hafta)
        yol = RAPOR_DIZINI / 'hafta-{:02d}-{:%Y%m%d}.md'.format(son_hafta, son_gun)
        yol.write_text(metin, encoding='utf-8')

        k.detay(hafta=son_hafta, dosya=yol.name)

    print('Rapor yazıldı: olcum/{}'.format(yol.name))
    print('COMMIT EDİLMELİ — untracked dosyalar bu projede kayboluyor (CLAUDE.md).')


if __name__ == '__main__':
    main()
