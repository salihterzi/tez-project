# -*- coding: utf-8 -*-
"""Ölçüm betiklerinin ortak iskeleti (2026-12-27).

NİYE ORTAK MODÜL: dönem başlangıcı, hafta numaralandırması ve çıktı dizini üç betikte
birden geçiyor. Üçüne ayrı ayrı yazılsaydı, biri değiştiğinde diğerleri sessizce sapardı —
bu projede elle kopyalanan değerlerin kaynağından sapması üç kez yaşandı.

DÖNEM BAŞLANGICI tek kaynaktan gelmeli: `App\\Service\\DailyTriggerEvaluator::TERM_START_DATE`.
PHP sabiti Python'dan okunamadığı için burada TEKRARLANIYOR; yeni dönemde ikisi BİRLİKTE
güncellenmeli. Uyuşmazlığı yakalamak için {@see dogrula_donem_baslangici} çağrılabilir —
betikler açılışta uyarı basar, iş durmaz.
"""

from __future__ import annotations

import argparse
import datetime as dt
import os
import pathlib
import re

import pandas as pd

# App\Service\DailyTriggerEvaluator::TERM_START_DATE ile AYNI olmalı.
DONEM_BASLANGICI = dt.date(2027, 2, 23)

PROJE_KOKU = pathlib.Path(__file__).resolve().parent.parent
CSV_DIZINI = pathlib.Path(__file__).resolve().parent / 'var' / 'olcum'

# Rapor dizini ORTAM DEĞİŞKENİYLE geliyor çünkü konteynerde proje kökü GÖRÜNMÜYOR:
# `./python:/app` mount'u yalnızca python dizinini bağlıyor, yani `PROJE_KOKU` orada `/`
# oluyor ve rapor konteynerin kök dizinine yazılıp konteyner silinince kayboluyordu
# (2026-12-27'de ilk koşumda tam bu yaşandı). compose.override.yaml ve compose.prod.yaml
# `OLCUM_RAPOR_DIZINI=/olcum` verir ve `./olcum` oraya mount edilir.
# Ana makinede doğrudan `python3 python/...` koşulursa varsayılan proje kökündeki olcum/.
RAPOR_DIZINI = pathlib.Path(os.environ.get('OLCUM_RAPOR_DIZINI') or (PROJE_KOKU / 'olcum'))


def ayristirici(aciklama: str) -> argparse.ArgumentParser:
    """Üç betiğin de kabul ettiği ortak argümanlar."""
    p = argparse.ArgumentParser(description=aciklama)
    p.add_argument(
        '--donem-baslangici',
        default=DONEM_BASLANGICI.isoformat(),
        help='Dönem başlangıç tarihi (YYYY-AA-GG). DailyTriggerEvaluator::TERM_START_DATE ile aynı olmalı.',
    )
    p.add_argument(
        '--hafta',
        type=int,
        default=None,
        help='Yalnızca bu dönem haftasına kadar ölç (varsayılan: bugünü içeren hafta). '
             'Geçmiş bir haftayı yeniden üretmek için kullanılır.',
    )
    return p


def kapsam(argumanlar: argparse.Namespace) -> tuple[dt.date, int]:
    """(dönem başlangıcı, son hafta numarası) — betiklerin ortak kapsamı."""
    baslangic = dt.date.fromisoformat(argumanlar.donem_baslangici)
    if argumanlar.hafta is not None:
        return baslangic, argumanlar.hafta

    gun_farki = (dt.date.today() - baslangic).days
    # Dönem başlamadıysa hafta 0 döner; betikler boş tablo basar, bu bilinçli:
    # "henüz veri yok" ile "betik bozuldu" ayırt edilebilsin.
    return baslangic, max(0, gun_farki // 7 + 1)


def hafta_no(tarih_serisi: pd.Series, donem_baslangici: dt.date) -> pd.Series:
    """Dönem başlangıcına göre 1'den başlayan hafta numarası (ISO değil, DÖNEM haftası).

    NİYE ISO DEĞİL: dönem Salı başlıyor (2027-02-23) ve ISO haftası Pazartesi başladığı
    için ilk dönem haftası ISO'da ikiye bölünürdü. Tezdeki "4./8./12. hafta" eşikleri de
    ({@see App\\Service\\DailyTriggerEvaluator}) dönem haftasıyla sayılıyor.
    """
    gun = (pd.to_datetime(tarih_serisi).dt.normalize() - pd.Timestamp(donem_baslangici)).dt.days
    return (gun // 7) + 1


def hafta_araligi(donem_baslangici: dt.date, hafta: int) -> tuple[dt.date, dt.date]:
    """Bir dönem haftasının ilk ve son günü (ikisi de dahil)."""
    ilk = donem_baslangici + dt.timedelta(days=(hafta - 1) * 7)
    return ilk, ilk + dt.timedelta(days=6)


def csv_yaz(tablo: pd.DataFrame, ad: str) -> pathlib.Path:
    """Ham tabloyu `python/var/olcum/` altına yazar (gitignore'da — yeniden üretilebilir)."""
    CSV_DIZINI.mkdir(parents=True, exist_ok=True)
    yol = CSV_DIZINI / ad
    tablo.to_csv(yol, index=False)
    return yol


def tablo_bas(baslik: str, kaynak: str, tablo: pd.DataFrame, ne_olcmez: str | None = None) -> None:
    """Numaralı tabloyu stdout'a basar — `/olcum` kuralının istediği biçim."""
    print()
    print(baslik)
    print('Kaynak: {}'.format(kaynak))
    print()
    print(tablo.to_string(index=False) if not tablo.empty else '(veri yok)')
    if ne_olcmez:
        print()
        print('Ne ölçmez: {}'.format(ne_olcmez))


def dogrula_donem_baslangici() -> None:
    """PHP'deki TERM_START_DATE ile buradaki sabit uyuşuyor mu — uyuşmazsa UYARI basar.

    İş durdurulmaz: ölçüm betiği, kod okuyamadığı için ölçümü reddetmemeli. Ama sessiz
    kalmamalı da — bu projenin bilinen arıza biçimi bayat sabitle sessizce devam etmek.
    """
    kaynak = PROJE_KOKU / 'src' / 'Service' / 'DailyTriggerEvaluator.php'
    try:
        metin = kaynak.read_text(encoding='utf-8')
    except OSError:
        return

    eslesme = re.search(r"TERM_START_DATE\s*=\s*'(\d{4}-\d{2}-\d{2})'", metin)
    if eslesme and eslesme.group(1) != DONEM_BASLANGICI.isoformat():
        print('UYARI: DONEM_BASLANGICI ({}) ile DailyTriggerEvaluator::TERM_START_DATE ({}) '
              'UYUŞMUYOR — ölçüm yanlış dönemi kapsıyor olabilir.'
              .format(DONEM_BASLANGICI.isoformat(), eslesme.group(1)))
