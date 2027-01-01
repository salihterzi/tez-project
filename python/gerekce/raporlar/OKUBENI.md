# `python/gerekce/raporlar/`

Gerekçelendirme betiklerinin **CSV çıktıları** — tezde geçecek numaralı tablolar. Dizin, betiğin
kendi konumundan türetilir (`_ortak.rapor_dizini(__file__)`).

**Gitignore'da DEĞİL** (bkz. `kalibrasyon/raporlar/OKUBENI.md`'deki aynı gerekçe).

| Dosya | Üretici | Tablolar |
|---|---|---|
| `gun_ekseni_{yil}_{donem}.csv` | `gun_ekseni.py` | TABLO 1–4: hafta günü yoğunlaşması · sınav günü kirliliği · popülasyon gün sıralaması · sıra bazında bireysel/popülasyon payı |
| `ipf_sinav_gunu_elemesi_{yil}_{donem}.csv` | `ipf_sinav_gunu_elemesi.py` | TABLO 1–5: düşen hacim · dilim dağılımı · popülasyon dilimi dâhil↔hariç · sınav olayının kirletici olmadığı · bedeli |
| `saptanabilir_etki.csv` / `.md` | `saptanabilir_etki.py` | TABLO 1–5: MDE, güç, r duyarlılık bandı, gönüllü sayısına göre MDE. **Dönem adı içermez** — girdisi dönem verisi değil, tasarım parametreleri |
| `sinav_oncesi_pencere_{yil}_{donem}.csv` | `sinav_oncesi_pencere.py` | TABLO 1–3: olaya hizalanmış bloklar · blok oranları · hafta günü tuzağı kontrolü |
| `kisisel_gun_sayisi_{yil}_{donem}_p{pencere}.csv` | `kisisel_gun_sayisi.py` | TABLO 1–4: veri yeterliliği · N'e özgü taban · (N × n) taraması · karar |
| `sinav_gunu_tetikleyici_{yil}_{donem}.csv` | `sinav_gunu_tetikleyici.py` | TABLO 1–3: pencere payı · T3 tetiklenmesi dâhil↔hariç · eleme yapılsaydı T1/T2 zararı |

## `.md` dosyaları — teze yazılacak metin

CSV'nin yanındaki `<ad>.md` dosyaları **elle yazılmadı**: betik koşulduğunda ölçtüğü
sayılardan üretiliyor (`_ortak.tez_metni_yaz()`, 2027-01-01 kullanıcı isteği). Betik yeniden
koşulunca metin de güncelleniyor. **Elle düzenlenmemeli** — düzeltme gerekiyorsa betikteki
paragraf şablonu düzeltilmeli.

Niçin böyle: bu projede elle taşınan sayı dört kez kaynağından saptı; 2026-12-31'de sınav günü
payı iki farklı kümeden iki farklı sayı olarak dolaşıma bile girdi. Cümle ölçümün YANINDA değil
ölçümDEN üretilirse sapamaz.

Üslup TDK + APA-7: ondalık virgül, binlik nokta, edilgen kuruluş, **"dürtme/nudge" asla**.

**DOSYA ADI DÖNEMİ İÇERİR** — ikinci bir dönem koşumu ilkinin üstüne yazmasın diye (bu bir kez
yaşandı, `gun_ekseni.py` 2026-12-31'de düzeltildi).

## Çıktısı olmayan üç betik

`kohort_n_esik.py` (gerekce) ile `gun_esik.py` ve `t2_esik.py` (kalibrasyon) **CSV yazmaz, yalnızca
ekrana basar.** Çıktıları bu dizinde aranmamalı. `/olcum` kuralı açısından bu bir boşluktur:
tabloları tezde geçecekse kalıcı bir dosyaya yazmaları gerekir (`TODO.md`).

Yöntem adları ve formüller: `reports/method.md` §4.3.

## CSV'ler İZLENMİYOR (2027-01-02)

`python/gerekce/raporlar/*.csv` **gitignore'da** — kullanıcı kararı: *"betik çalıştırınca tekrar
oluşturamaz mıyız?"* Evet, oluşturulabiliyor; korunması gereken şey **çıktı değil, üretici +
tam çağrı** ve ikisi de commit'li.

Niçin: commit edilen her türetilmiş dosya ileride kaynağıyla **sessizce çelişme** riski taşıyor
— bu projede üç kez yaşandı (sınav günü payı, T3 sayıları, sürüm etiketi). Ayrıca CRLF uyarısı
da bundan doğuyordu: `csv.writer` RFC 4180 gereği `\r\n` yazar, deponun geri kalanı LF.

**İZLENMEYE DEVAM EDENLER:** `*.md` (teze girecek düzyazı — diff'te değişmesini görmek
istiyoruz), `OKUBENI.md` (elle yazılmış), ve `kurtarilan/` (koşum parametreleri bilinmiyor,
yeniden üretilemez).
