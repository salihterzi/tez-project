# -*- coding: utf-8 -*-
"""Zaman dilimleri — ÜRETİMDEKİ TEK SAHİP (2026-12-30).

Tasarım ve gerekçeler: `reports/zamanlama-dilim-plani.md` §2.1.

NİÇİN AYRI MODÜL. Dilim sınırları hem üretim hattının (`mesaj_zamanlamasi_hibrit.py`)
hem kalibrasyon betiklerinin (`python/kalibrasyon/*`) ihtiyacı. İki kopya tutulsaydı
saparlardı — bu projede elle yazılmış değerlerin kaynağından sapması ÜÇ kez yaşandı
(CLAUDE.md). Yön önemlidir: **kalibrasyon üretimi okur, tersi değil**
(`zamanlama-uygulama-listesi.md` T3, çözüm 2). `python/kalibrasyon/_ortak.py` buradan
import eder.

PHP BU SINIRLARI BİLMEZ. PHP yalnızca dört BAŞLANGIÇ SAATİNİ bilir
(`App\\Enum\\PreferredStudyTime::baslangicSaati()`) ve iki saati doğrudan karşılaştırır;
"13:30 hangi dilime düşer" sorusunu hiç sormaz. Ortak sözleşme dört *aralık* değil
dört *saat*'tir — sapma yüzeyi böylece 8 sayıdan 4'e iner (T3, çözüm 1).

SINIRLAR: yarı açık [başlangıç, bitiş). Dördü saatin TAMAMINI boşluksuz kaplar
(3 + 5 + 5 + 11 = 24). Sıra ZAMAN SIRASIDIR — `dilim_mesafesi()` buna dayanır.

GECE 11 SAAT GENİŞLİĞİNDEDİR ve bu beyan edilmiş bir sınırlılıktır (plan §8 md. 4):
06:00-09:00 arası çalışan öğrenci (gözlem bazında 558 kişi, %1,0) bir önceki akşam
22:00'de mesaj alır. 09:00'daki gönderim onlar için seanstan SONRA varacağı için
22:00 muhtemelen daha isabetlidir.

DİKKAT — ANKET ETİKETLERİYLE HENÜZ HİZALI DEĞİL: form bugün "Sabah (06:00-12:00)"
diyor, tasarım 09:00-12:00. Hizalama ayrı iş kalemidir (plan İP-D).
"""

from __future__ import annotations

import numpy as np

DILIMLER: list[tuple[str, float, float]] = [
    ("Sabah", 9.0, 12.0),
    ("Öğleden sonra", 12.0, 17.0),
    ("Akşam", 17.0, 22.0),
    ("Gece", 22.0, 9.0),      # 22:00-24:00 + 00:00-09:00
]

DILIM_ADLARI: list[str] = [ad for ad, _, _ in DILIMLER]

# Gönderim saati = dilimin BAŞI (plan §2.1). `student_profile.observed_time_window_*`
# kolonlarına yazılan değer kümesi tam olarak budur; PHP tarafındaki
# `PreferredStudyTime::baslangicSaati()` aynı dört saati döndürmek ZORUNDADIR.
DILIM_BASLANGIC: dict[str, str] = {
    "Sabah": "09:00",
    "Öğleden sonra": "12:00",
    "Akşam": "17:00",
    "Gece": "22:00",
}

# Zincirin son kademesi (plan §2.3, karar 10). 2025 Bahar havuzunun modal dilimi;
# 51 kesitte (20 haftalık kümülatif + 3 faz + 28 faz-içi günlük) liderliği HİÇ
# değişmedi. Önceki değer 10:00'dı ve gerekçesi "gün içi, makul bir an"dı — gerekçe
# değildi. Dönem başına bir kez, önceki tamamlanmış dönemin havuz modundan elle
# güncellenir; gecelik HESAPLANMAZ (plan §6).
VARSAYILAN_DILIM = "Öğleden sonra"


def dilim_kodla(saat):
    """Ondalık saat (0-24) → dilim kodu (0..3). Dizi ya da skaler kabul eder.

    Gece gece yarısını aştığı için ayrı bir aralık testiyle değil, `else` dalıyla
    (varsayılan 3) ele alınır: ilk üç dilim gün içinde bitişik olduğundan, hiçbirine
    düşmeyen her saat Gece'dir.
    """
    kod = np.full(np.shape(saat), 3, dtype=np.int8)      # varsayılan Gece
    for i, (_, bas, bit) in enumerate(DILIMLER[:3]):     # ilk üçü bitişik ve gün içinde
        kod[(saat >= bas) & (saat < bit)] = i
    return kod


def dilim_mesafesi(a: int, b: int) -> int:
    """İki dilim kodu arasındaki DAİRESEL mesafe: 0, 1 ya da 2.

    Dilimler gün içinde çevrimseldir (Sabah → Öğle → Akşam → Gece → Sabah), bu yüzden
    Gece ile Sabah KOMŞUDUR (mesafe 1), karşıt değil. Mesafe 2 olan tek çiftler
    Sabah↔Akşam ve Öğle↔Gece'dir.
    """
    fark = abs(int(a) - int(b))
    return min(fark, 4 - fark)


def baslangic_saati(dilim: str) -> str:
    """Dilim adı → "HH:MM" gönderim saati. Bilinmeyen adda sessizce varsayılana
    DÜŞMEZ, açık hata verir — sessiz düşüş bu projede üç kez veri sapmasına yol açtı."""
    if dilim not in DILIM_BASLANGIC:
        raise KeyError(f"bilinmeyen dilim: {dilim!r} (beklenen: {DILIM_ADLARI})")
    return DILIM_BASLANGIC[dilim]
