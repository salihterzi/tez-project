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

 1. `T3_DUSUS_ORANI` = 0,5 — T3'ün yapısı ölçüldü, oranın kendisi ölçülmedi
 2. `T4_KOHORT_ORANI` = 0,70 — türetme yok
 3. `YANITSIZLIK_ESIGI_SAAT` = 72 — özgün aritmetik gerekçe (144 ≤ 168) geçersiz kaldı
 4. `SESSIZLIK_ESIGI_GUN` = 7 — kodda "kalibre edilmemiş" diye etiketli
 5. `HAFTALIK_UST_SINIR` = 1 — müdahale dozunun tamamı buna bağlı
 6. `GENC_UST_SINIR` = 24 — kodda devralındığı itiraf edilmiş (65'in aksine)
 7. `FARK_ESIGI_SAAT` = 4,0 — veri var, ölçülebilir
 8. `DENEME_PENCERESI_GUN` = 14
 9. `KISISEL_GUN_SAYISI` = 4 — 7 günlük pencerede türetildi, 14 günlük fazda kullanılıyor
10. `VARSAYILAN_SAAT` = 10:00
11. `GUNLUK_UST_SINIR` = 10 — güvenlik valfi mi, doz kararı mı
12. `PASIF_ESIGI_GUN` = 14 — `current_state` analizde kullanılacak mı
13. `MIN_GOZLEM_ESIGI` = 4 — `MIN_FAZ_GOZLEM_ESIGI` ile aynı değer, farklı güç
14. `Q_ORANI` = 1/3 — ikinci gerçek dönem yok (bkz. method.md §3.5)
15. `r` = 0,65 — iki ön-dönem gerekiyor, bir tane var
16. `T1_MIN_DAYS_SINCE_TERM_START` = 7
17. `YAPISKAN_SON_VARYANT` (yalnızca T1)
18. `YENIDEN_ETKINLESTIRME_KELIMESI` = "merhaba"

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
