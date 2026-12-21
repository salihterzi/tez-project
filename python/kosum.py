# -*- coding: utf-8 -*-
"""Python betiklerinin koşum kaydı — `kosum_gecmisi` tablosu (2026-12-20).

    from kosum import kosum

    with kosum("ogrenci_erisim_ozeti") as k:
        sonuc = main()
        k.detay(guncellenen=sonuc["satir"])

PHP tarafının karşılığı: orada Symfony Console olay dinleyicisi
({@see App\\EventSubscriber\\KosumKaydiSubscriber}) `app:*` komutlarını otomatik
yakalıyor. Python'da çerçeve olayı olmadığı için bağlam yöneticisi kullanılıyor —
betik başına TEK satır, iş mantığına dokunmadan.

SATIR BAŞTA AÇILIR, SONDA KAPANIR. Yalnızca bitişte yazsaydı, yazamayacak kadar sert
ölen bir koşum (OOM killer, konteyner durdu) hiç iz bırakmaz ve "hiç başlamadı" ile
aynı görünürdü. Üç durum ayırt edilir:
    durum='basarili' + bitis_at dolu      → koştu, bitti
    durum='calisiyor' + eski baslangic_at → ÇÖKTÜ ya da asıldı
    satır YOK                             → HİÇ BAŞLAMADI (cron tetiklemedi)

AYRI BAĞLANTI kullanılır: betiğin kendi bağlantısı bir transaction içinde geri alınırsa
başlangıç satırı da onunla gider — kayıt tam da en çok gerektiği anda kaybolurdu.

KAYIT TUTAMAMAK İŞİ DÜŞÜRMEZ: veritabanına yazılamıyorsa uyarı basılır ve iş sürer.
Koşum kaydı bir teşhis aracı; işin kendisini engellememeli.
"""
from __future__ import annotations

import datetime as dt
import json
import sys
import traceback

from db import get_connection


class _Kosum:
    def __init__(self, is_adi: str) -> None:
        self.is_adi = is_adi
        self._id: int | None = None
        self._detay: dict = {}
        self._conn = None

    # --- bağlam yöneticisi ---------------------------------------------------
    def __enter__(self) -> "_Kosum":
        try:
            self._conn = get_connection()
            with self._conn.cursor() as c:
                c.execute(
                    """INSERT INTO kosum_gecmisi (is_adi, baslangic_at, durum)
                       VALUES (%s, %s, 'calisiyor')""",
                    (self.is_adi, dt.datetime.now()),
                )
                self._id = c.lastrowid
            self._conn.commit()
        except Exception as hata:  # noqa: BLE001 — işi düşürmemek ASIL amaç
            print(f"UYARI: koşum kaydı açılamadı ({hata})", file=sys.stderr)
            self._id = None
        return self

    def __exit__(self, tip, deger, iz) -> bool:
        if self._id is None:
            self._kapat_baglanti()
            return False  # istisnayı YUTMA

        basarili = tip is None
        hata_detay = None
        if not basarili:
            # Tam yığın izi: hangi satırda patladığı log'da olmayabilir
            # (cron stdout'u ayrı dosyaya gidiyor ve rotasyona uğruyor).
            hata_detay = "".join(traceback.format_exception(tip, deger, iz))[:65000]

        try:
            with self._conn.cursor() as c:
                c.execute(
                    """UPDATE kosum_gecmisi
                       SET bitis_at = %s, durum = %s, cikis_kodu = %s,
                           detay = %s, hata_detay = %s
                       WHERE id = %s""",
                    (
                        dt.datetime.now(),
                        "basarili" if basarili else "hatali",
                        0 if basarili else 1,
                        json.dumps(self._detay, ensure_ascii=False) if self._detay else None,
                        hata_detay,
                        self._id,
                    ),
                )
            self._conn.commit()
        except Exception as hata:  # noqa: BLE001
            print(f"UYARI: koşum kaydı kapatılamadı ({hata})", file=sys.stderr)
        finally:
            self._kapat_baglanti()

        return False  # istisna yukarı çıkmaya devam etsin

    def _kapat_baglanti(self) -> None:
        if self._conn is not None:
            try:
                self._conn.close()
            except Exception:  # noqa: BLE001, S110
                pass
            self._conn = None

    # --- işe özgü sayılar ----------------------------------------------------
    def detay(self, **alanlar) -> None:
        """İşe özgü sayıları `detay` JSON kolonuna ekler (ör. kaç satır güncellendi).

        Birden çok kez çağrılabilir; alanlar birikir.
        """
        self._detay.update(alanlar)


def kosum(is_adi: str) -> _Kosum:
    return _Kosum(is_adi)
