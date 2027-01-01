# `python/kalibrasyon/raporlar/`

Kalibrasyon betiklerinin **CSV çıktıları**. Dizin, betiğin kendi konumundan türetilir
(`_ortak.rapor_dizini(__file__)`) — betik taşınırsa çıktı dizini onunla gider.

**`python/var/`'ın AKSİNE burası gitignore'da DEĞİL.** Dosyalar küçük (< 7 KB) ve tezde geçecek
tabloları taşıyor; bu projede izlenmeyen dosyalar kayboluyor (CLAUDE.md).

| Dosya | Üretici | Ne taşıyor |
|---|---|---|
| `dilim_esigi_gun.csv` · `dilim_esigi_14gun.csv` · `dilim_esigi_14gun_sinavsiz.csv` | `dilim_esigi.py` | Kip sınıfı tutarlılığı eğrisi (`SORMA_MIN_BIRIM` = 10) — üç birim/pencere varyantı |
| `dilim_kayma.csv` · `_v2` · `_v3` · `_min5` | `dilim_kayma.py` | Yarı-bölme isabet eğrisi (`GECMIS_BIRAKMA_ESIGI` = 4) |
| `t4_kohort_orani.csv` · `t4_genis.csv` · `t4_medyan.csv` | ~~`t4_kohort_orani.py`~~ **KAYIP** | `T4_KOHORT_ORANI` = 0,50 oran taraması |

## ⚠ `t4_*.csv` YERİNE KONAMAZ

Üreticisi `t4_kohort_orani.py` yazıldı, gerçek veriyle koşuldu, **commit edilmediği için diskten
kayboldu** (`reports/method.md` §7.2 — hâlâ açık borç). Bu üç dosya o ölçümün **tek kalan
çıktısıdır**. `/olcum` kuralı gereği tezde ancak üretici geri yazılırsa kullanılabilirler, ama
silinirlerse ölçüm bütünüyle gider.

Yöntem adları ve formüller: her betiğin docblock'undaki **YÖNTEMİN ADI** bloğu; toplu döküm
`reports/method.md` §4.3.

## CSV'ler İZLENMİYOR (2027-01-02)

`python/kalibrasyon/raporlar/*.csv` **gitignore'da** — kullanıcı kararı: *"betik çalıştırınca tekrar
oluşturamaz mıyız?"* Evet, oluşturulabiliyor; korunması gereken şey **çıktı değil, üretici +
tam çağrı** ve ikisi de commit'li.

Niçin: commit edilen her türetilmiş dosya ileride kaynağıyla **sessizce çelişme** riski taşıyor
— bu projede üç kez yaşandı (sınav günü payı, T3 sayıları, sürüm etiketi). Ayrıca CRLF uyarısı
da bundan doğuyordu: `csv.writer` RFC 4180 gereği `\r\n` yazar, deponun geri kalanı LF.

**İZLENMEYE DEVAM EDENLER:** `*.md` (teze girecek düzyazı — diff'te değişmesini görmek
istiyoruz), `OKUBENI.md` (elle yazılmış), ve `kurtarilan/` (koşum parametreleri bilinmiyor,
yeniden üretilemez).
