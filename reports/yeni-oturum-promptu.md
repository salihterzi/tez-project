# Yeni oturum promptu — değişken gerekçelerini karara bağlama

Aşağıdaki bloğu yeni bir sohbete olduğu gibi yapıştır. Oturumun amacı kod yazmak değil,
`reports/method.md` §7'deki açık maddeleri **karara bağlamaktır**.

Oturum ilerledikçe §8'deki "Alınan kararlar" tablosunu doldur — böylece oturum yarıda
kalırsa nereden devam edileceği belli olur.

---

```
Tez projesindeyim (CLAUDE.md'yi oku). Bu oturumda KOD YAZMAYACAĞIZ — eşik ve sabit
değerlerin gerekçelerini tek tek karara bağlayacağız.

## Önce oku

- `reports/method.md` — sistemdeki her sabitin envanteri, gerekçe kategorileri (A–J),
  §3 geçmiş verinin taşınabilirliği, §7 izi sürülemeyen 15 madde.
- `reports/mesaj-gonderim-sureci-kuramsal-cozumleme.md` — aynı sistemin dürtme /
  Münscher taksonomisi / JITAI / ARCS çerçevelerindeki karşılığı; "bu değişken hangi
  iddiayı taşıyor" sorusunun cevabı burada.
- `KARARLAR.md` — geçmiş kararlar. YENİDEN YAZILMAZ, yalnızca üstüne eklenir.

## Oturumun yöntemi

Değişkenleri **sırayla, teker teker** geçeceğiz. Her değişken için senden tam olarak
şunu istiyorum — kısa, maddeli, en fazla yarım sayfa:

1. **Değer ve yeri** — `dosya:satır`, ve bugün ne yapıyor (bir cümle).
2. **Nereden geldi** — koddaki/karar defterindeki ize göre, uydurmadan. İz yoksa
   "iz yok" yaz.
3. **Hangi iddiayı taşıyor** — bu değişken olmasaydı tezin hangi cümlesi
   savunulamaz hâle gelirdi? Kuramsal rapordaki çerçevelerden birine bağla
   (ör. "JITAI'nin alıcılık bileşeni", "Münscher'in hatırlatma tekniği",
   "ARCS Doyum", "dürtmenin ucuz kaçınma ölçütü").
4. **Vazgeçilebilir mi** — üç seçenek: (a) tamamen kaldırılabilir, (b) sabitlenip
   tezde hiç anılmayabilir, (c) kalmalı ve gerekçelendirilmeli. Hangisi, niçin.
5. **Muhakemeye dayanan olarak bırakılırsa ne kaybederiz** — somut: hangi jüri
   sorusu açık kalır, hangi sonuç o eşiğe duyarlı olur.
6. **Senin önerin** — tek cümle, net. "Bence X" de, seçenek listesi sunma.

Sonra DURACAKSIN ve benim kararımı bekleyeceksin. Ben şu üç yanıttan birini
vereceğim:

- **"muhakeme yeter"** → kategori H olarak kalsın, tezde "kalibre edilmemiştir"
  diye raporlansın.
- **"türetilmeli"** → kapatılacaklar listesine girsin; hangi betik/veri gerektiğini yaz.
- **"vazgeçiyoruz"** → değişkenin kaldırılması/sabitlenmesi kapatılacaklara girsin.

Kararımı aldıktan sonra tek satırlık bir not tut ve **bir sonraki değişkene geç**.
Birden fazla değişkeni aynı anda sunma, toplu tablo yapma.

## Sıra

Tezdeki iddiaya etkisi en yüksek olandan başlıyoruz:

> **DURUM (2026-12-31).** Gündemin 1-8, 10 ve 14. maddeleri karara bağlandı; kararlar
> `reports/degisken_kararlari.md`'de madde numaralarıyla duruyor. `CLAUDE.md` kuralı gereği
> `method.md` §7'deki karşılıkları da aynı anda kapatıldı. Kalan **sekiz** madde aşağıda
> işaretli.

 1. ✅ `T3_DUSUS_ORANI` = **0,50** → `degisken_kararlari` md. 1 · kategori **I → D** (tanımsal:
    "yarılanma"nın aritmetik karşılığı; oran taraması tezde raporlanmayacak) · `method.md` §7.1
 2. ✅ `T4_KOHORT_ORANI` = **0,50** *(0,70'ten düşürüldü)* → md. 2 · **I → C** (taranmış eğri
    üzerinde beyan edilmiş işletim noktası) · §7.2. **Kalan borç:** üretici betik kayıp + tarama
    havuz medyanıyla koşuldu, kohort artık bölüm
 3. ✅ `YANITSIZLIK_ESIGI_SAAT` = 72 → md. 3 · **D → H** (gerekçe kadans tutarlılığı olarak
    yeniden yazıldı; ISO hafta sınırı beyan edildi) · §7.3
 4. ✅ `SESSIZLIK_ESIGI_GUN` = 7 → md. 4
 5. ✅ `HAFTALIK_UST_SINIR` = 1 → md. 5
 6. ✅ `GENC_UST_SINIR` = **25** *(24'ten)* → md. 6 · **I → F** (Arnett, 2000, s. 469) · §7.8.
    Ayrıca md. 6b: `ILERI_YAS_ALT_SINIR` = 65 kademesi bu popülasyonda **boş** (en büyük yaş 57)
 7. ✅ `FARK_ESIGI_SAAT` → md. 7 · **SABİT KODDAN SİLİNDİ** (2026-12-30) · §7.6
 8. ✅ `DENEME_PENCERESI_GUN` → md. 8 · **SABİT KODDAN SİLİNDİ** (2026-12-30) · §7.6
 9. ✅ `KISISEL_GUN_SAYISI` → **tek değer 4** (faz ayrımı kaldırılıyor) → `degisken_kararlari`
    md. 9 · kategori **I → A** · üretici `gerekce/kisisel_gun_sayisi.py` (yeni). Önceki izin
    DÖNGÜSEL olduğu ortaya çıktı: `gun_esik.py` değeri girdi olarak okuyor, üretmiyor.
    n = 10'da N\* = 4, üç fazda da. **Sabit henüz değiştirilmedi** (TODO Z24). Ek bulgu:
    (N, n) bağımsız seçilemez; faz ayrımı bir basamak yukarıda (N = 5) gerekçeli
10. ✅ `VARSAYILAN_SAAT` = **12:00** *(10:00'dan)* → md. 10 · varsayılan dilimin başlangıcı ·
    §7.7. Kategori **I** kaldı; kalan soru pilotta kaç öğrencinin beşinci kademeye düştüğü
11. ✅ `GUNLUK_UST_SINIR` = 10 → md. 11 · kategori **I → H** ("muhakeme yeter") · §7.5.
    **Güvenlik valfi DEĞİLMİŞ:** ölçümde en uzun oturum-gün tam 10 çıktı (temiz akış 7 +
    üç hatalı adım). Birim de düzeltildi: oturum-gün (iki sıfırlama birden)
12. ✅ `PASIF_ESIGI_GUN` = 14 → md. 12 · kategori **I → H** ("muhakeme yeter") · §7.4.
    Maddenin sorusu cevaplandı: `current_state` analizde KULLANILMIYOR ve eşiğin **hiçbir
    davranışa etkisi yok** (T2 eşiği 7 olduğu için 14'e ulaşan zaten `Yavaslayan` olurdu;
    tek okuyucu kapı `!= AKTİF` diye bakıyor). **Koşullu yeniden açma:** sonuç değişkeni
    olarak kullanılırsa ölçüm tanımına dönüşür
13. ✅ `MIN_GOZLEM_ESIGI` = 4 → md. 13 · kategori **I → H** ("muhakeme yeter") · §7.12.
    **Çıktıya duyarsız (ölçüldü):** eşik 1→10'da havuz 47.038→33.192 ama popülasyon top-7
    sıralaması üç fazda da AYNI. İkiz sabit `MIN_FAZ_GOZLEM_ESIGI` üretimden çıkmıştı;
    envanterden/sayımdan/yorumlardan "emekli" diye işaretlendi (kavram karmaşası giderildi)
14. ✅ `Q_ORANI` = 1/3 — **tasarımdan çıktı** (§7.15, 2026-12-31): harman yerine zincir geldi,
    ağırlık gerekmiyor. Emekli saat modelinde hâlâ tanımlı ve orada **H** kalıyor
15. ✅ `r` = 0,65 → md. 15 · kategori **H** · §7.11. Karar: *muhakeme yeter* + tezde
    **nokta değil BANT** (60 gönüllü/1:3 → MDE 0,42 / 0,35 / 0,26). **Müdahaleye etkisi YOK**
    (hiçbir üretim kodu okumuyor); tasarım sıralaması r'den bağımsız; r güce etki eder,
    yanlılığa etmez. Betik `python/gerekce/` altına taşındı, çıktısı mount DIŞINA yazıyordu
16. ✅ `T1_MIN_DAYS_SINCE_TERM_START` = 7 → md. 16 · kategori **D** (değişmedi) · §5.4.
    **Değer ve kod dokunulmadı**, yalnızca §5.4'teki yanlış iddia düzeltildi: 7. günde
    öğrencilerin %99,3'ü hiç erişmemiş, yani eşik ayırt ETMİYOR. Doğru çerçeve: ayırt etmeyi
    üç basamaklı varyant merdiveni yapıyor (4. haftada engel sorusu, md. 17)
17. ✅ `YAPISKAN_SON_VARYANT` → md. 17 · kategori **E** (H değil!) · §7.13'ten **§5.6**'ya
    taşındı. **Bir eşik değil küme üyeliği** — kalibre edilecek ölçek yok. T1'in 3. iletisi
    geçmişe atıf yaptığı için ("birkaç kez yazdık") başa dönmek metnin kendi iddiasıyla
    çelişir → taksonomik zorunluluk. "Alternatifi denenmedi" çerçevesi geçersiz: denenebilir
    değil. §8'de E sayımı 4 → 5
18. ✅ `YENIDEN_ETKINLESTIRME_KELIMESI` = "merhaba" → md. 18 · kategori **H** · §7.13.
    Sözcük öğrenciye AÇIKÇA söyleniyor ("Fikriniz değişirse Merhaba yazmanız yeterli"), yani
    düşük sürtünme bilinçli bir **geri alınabilirlik** tercihi; bedeli kazara etkinleştirme ve
    bir kez gerçekleşti (2026-12-10, öğrenci 2572). **Pilot ölçüm kalemi eklendi**

## Kurallar

- **Kod esastır.** Her iddian `dosya:satır` kanıtlı olsun; emin değilsen
  `kod-denetcisi` agent'ına sor, tahmin etme.
- **Kategori yükseltme.** Bir sayının yanında ölçüm olması o sayının o ölçümden
  çıktığı anlamına gelmez (method.md §10, kural 1).
- **Hiçbir dosyayı değiştirme**, ben söylemeden. Oturum sonunda: kararları
  `KARARLAR.md`'ye tek bir günlük girdisi olarak ekle, kapatılacakları
  `reports/method.md` §7'ye işle, `TODO.md`'ye gereken maddeleri yaz.
- **Commit etme**, ben ederim.
- Terminoloji: "yönlendirme mesajı" — "dürtme/nudge" yalnızca kuramsal atıfta.

İlk değişkenle başla.
```

---

## Prompt'u niçin böyle kurdum

**"Kod yazmayacağız" en başta.** Yeni oturum `method.md`'i okuduğunda kapatılacaklar
listesini görecek ve eksik betikleri yazmaya başlamak isteyecektir. Oysa hangi betiğin
gerektiği, hangi değişkende "muhakeme yeter" dediğine bağlı — sıralama tersine dönerse
gereksiz betik yazılır.

**Dördüncü madde ("vazgeçilebilir mi") asıl soru.** Envanterde en az üç aday var ve
bunlar türetmeyle değil **kaldırmayla** kapanır:

| Aday | Niçin kaldırılabilir |
|---|---|
| `PASIF_ESIGI_GUN` = 14 | `current_state` analiz planında kullanılmıyorsa eşik tezde hiç geçmez |
| `GUNLUK_UST_SINIR` = 10 | Haftalık tavan 1 + Günlük Kontrol ≤ 7 iken normal akışta erişilemez → güvenlik valfi, doz kararı değil |
| `VARSAYILAN_SAAT` = 10:00 | Popülasyon fallback'i (Seçenek A) zaten daha iyi bir varsayılan; değişken tamamen gereksiz olabilir |

**Üç yanıt seçeneği sabit.** "Muhakeme yeter / türetilmeli / vazgeçiyoruz" — üçü de
`method.md`'deki kategori şemasına doğrudan eşleniyor (H / A-B-C / kaldırma), yani
oturumun çıktısı envantere mekanik olarak işlenebilir.

**Sıra iddiaya etkiye göre.** İlk dördü doğrudan tetikleyici davranışını belirliyor;
son dördü (16–18) büyük olasılıkla tek cümlede kapanacak.

---

## Alınan kararlar

Oturum ilerledikçe doldurulacak.

| # | Değişken | Karar | Tarih |
|---|---|---|---|
| 1 | `T3_DUSUS_ORANI` | — | — |
| 2 | `T4_KOHORT_ORANI` | — | — |
| 3 | `YANITSIZLIK_ESIGI_SAAT` | — | — |
| 4 | `SESSIZLIK_ESIGI_GUN` | — | — |
| 5 | `HAFTALIK_UST_SINIR` | — | — |
| 6 | `GENC_UST_SINIR` | — | — |
| 7 | `FARK_ESIGI_SAAT` | — | — |
| 8 | `DENEME_PENCERESI_GUN` | — | — |
| 9 | `KISISEL_GUN_SAYISI` | — | — |
| 10 | `VARSAYILAN_SAAT` | — | — |
| 11 | `GUNLUK_UST_SINIR` | — | — |
| 12 | `PASIF_ESIGI_GUN` | — | — |
| 13 | `MIN_GOZLEM_ESIGI` | — | — |
| 14 | `Q_ORANI` | — | — |
| 15 | `r` | — | — |
| 16 | `T1_MIN_DAYS_SINCE_TERM_START` | — | — |
| 17 | `YAPISKAN_SON_VARYANT` | — | — |
| 18 | `YENIDEN_ETKINLESTIRME_KELIMESI` | — | — |
