# `kurtarilan/` — üreticisi KAYIP ölçümlerin tek kalan çıktıları

**2027-01-01'de geçici dizinden kurtarıldı.** Bu dosyalar, o gün üreticisi kayıp sayılan
ölçümlerin elde kalan tek iziydi.

## DURUM DEĞİŞTİ (2027-01-02) — ama dosyalar YİNE DE SİLİNMEDİ

Üretici betikler (`t3_dusus_orani.py`, `t4_kohort_orani.py`) 2027-01-01'de geri geldi ve
`python/kalibrasyon/` altına alındı. İlk bakışta bu, buradaki dosyaları gereksiz kılıyor gibi
göründü — **ama doğrulama tersini gösterdi.** Restore edilen betikler aynı TABLO yapısını
üretiyor, **aynı değerleri üretmiyor**:

| | Buradaki dosya | Restore betiğin bugünkü çıktısı |
|---|---|---|
| t4 TABLO 1, hafta 4 medyan | `1,0 / 1,0 / 4,0` | `0,0 / 0,0 / 0,0` |
| t3 TABLO 1, tetiklenen öğrenci-günü | **4.641** | **254.958** |

t4 farkı açıklanabilir: buradaki dosya `--ogrenci-sayisi` **olmadan** koşulmuş (49.440 satır,
medyan 1 — docblock'un "8. haftada 1" notuyla uyumlu). Ama t3'teki **iki mertebelik** fark
açıklanamadı; o koşumun parametreleri bilinmiyor.

**Sonuç: bu dosyalar yeniden üretilemez** — yapıları üretilebilir, o KOŞUMLAR üretilemez.
Bu yüzden `raporlar/` altındaki diğer CSV'ler gitignore'a alınırken **bu klasör kapsam dışı
bırakıldı** ve izlenmeye devam ediyor.

| Dosya | Kayıp üretici | Ne taşıyor |
|---|---|---|
| `t4_kohort_medyani_haftalik.csv` | `t4_kohort_orani.py` (kayıp) | T4 kohort medyanının hafta bazında serisi — `method.md` §7.9'un ikinci borcu |
| `t3_dusus_orani_taramasi.csv` | `t3_dusus_orani.py` (kayıp) | T3 oran taraması (0,40 · 0,50 · …) — tek ↔ iki ardışık yarılanma karşılaştırması |
| `t3_tek_yarilanma.csv` | aynı | tek yarılanma kuralının tetiklenme sayıları |
| `surum_ozet.tsv` | — | sürüm karşılaştırması ham özeti |

## ⚠ KAYBEDİLENLER GERİ GELMEDİ

2026-12-31'de `python/var/`'dan buraya taşınan **`t4_kohort_orani.csv`, `t4_genis.csv` ve
`t4_medyan.csv` 2027-01-01'de dizinden SİLİNDİ** ve hiçbir yerde kopyası bulunamadı (tüm disk
tarandı). Onlar `T4_KOHORT_ORANI` = 0,50 oran taramasının (tetiklenen pay / kaldıraç /
duyarlılık tablosu) tek kalan çıktısıydı. Üretici de kayıp olduğu için **o ölçüm artık
yeniden üretilemez**; `degisken_kararlari.md` madde 2'deki tablo yalnızca o dosyadaki
sayılardan aktarılmış haliyle duruyor.

Yukarıdaki dört dosya aynı akıbete uğramasın diye **derhal commit edilmelidir.**
