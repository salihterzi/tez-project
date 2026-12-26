---
name: juri
description: Jüri oturumu provası. Davranışsal müdahale literatürüne hâkim bir jüri üyesi 5 soru sorar, tez sahibi adına cevaplanır (kod kanıtıyla), jüri cevapları puanlar ve oturum raporu yazılır. Çalışmanın öğrenciye faydası iddiasını sınamak için kullanılır.
---

# Jüri oturumu

Bir oturum = **5 soru**. Üç agent sırayla çalışır, sonunda `savunma-oturumlari/` altına bir
rapor düşer. `/savunma`'dan farkı: bu bir **diyalog** — soru, cevap ve cevabın puanı birlikte
kayda geçer, ve bir sonraki oturum geçen oturumun açıklarından devam eder.

## Agent'lar

| Agent | Rolü |
|---|---|
| `juri-uyesi` | Soruyu üretir, sonra cevapları puanlar (dürtme/JITAI/BCT literatürü) |
| `tez-savunucusu` | Tez sahibi adına cevaplar; kod davranışı için `kod-denetcisi`'ne sorar |
| `kod-denetcisi` | Sistemin gerçekte ne yaptığını `dosya:satır` kanıtıyla doğrular |

## Oturumun akışı

1. **Oturum numarasını bul** — `ls savunma-oturumlari/` (ilk oturumsa 01).
2. **Soruları al.** `juri-uyesi`'ni SORU MODU'nda çağır. Brifinge: oturum numarası + varsa
   kullanıcının daralttığı konu ("bu oturum etik üzerine") + geçmiş raporları okuyup
   **tekrar etmemesi** talimatı.
3. **Soruları kullanıcıya göster** — numaralı, kısa. Cevaplar beklenirken o görünsün.
4. **Cevapları al.** `tez-savunucusu`'nu çağır; brifinge beş sorunun TAM metnini ve her
   birinin KABUL ÖLÇÜTÜ'nü koy (ölçütü görmeyen savunucu yanlış şeye cevap verir).
5. **Puanlat.** Aynı `juri-uyesi`'ne `SendMessage` ile cevapları gönder (bağlamı korunsun
   diye yeni agent açma — şema için `ToolSearch("select:SendMessage")`). DEĞERLENDİRME
   MODU'nda puan ister.
6. **Raporu yaz** — aşağıdaki biçimde, `savunma-oturumlari/oturum-<NN>-<YYYYAAGG>.md`.
7. **Özeti sohbete bas**: puan tablosu + kapatılacaklar listesi. Rapor dosyasının yolunu ver.

Adım 2 ve 4 sıralıdır (cevap soruya bağlı), paralel çağırma. Kullanıcı "soruları ben
cevaplayayım" derse 4'ü atla, cevaplarını al, 5'ten devam et.

## Rapor biçimi

```markdown
# Jüri oturumu <NN> — <YYYY-AA-GG>

Odak: <konu ya da "serbest">  ·  Önceki oturum: <NN-1 / yok>

## Puan özeti

| # | Eksen | Soru (kısa) | Puan |
|---|---|---|---|

## S1 — <eksen>

**Soru.** <tam metin>
**Kabul ölçütü.** <jürinin ölçütü>
**Cevabımız.** <iddia / dayanak / gücü / sınırı>
**Puan.** <KARŞILANDI | KISMEN | KARŞILANMADI | SAVUNULAMAZ> — <gerekçe>
**Kapatmak için.** <somut iş, ya da "gerekmiyor">

[S2–S5 aynı]

## Kapatılacaklar

| İş | Niçin | Nereye dokunur |
|---|---|---|

## Bu oturumda değişen
<önceki oturuma göre kapanan/açılan maddeler; ilk oturumsa "ilk oturum">
```

## Kurallar

- **Puanı yumuşatma.** Rapor kötü görünsün diye KARŞILANMADI'yı KISMEN yapmak oturumu
  değersizleştirir; raporun tek işi savunma öncesi kapatılacakları bulmak.
- **Kod iddiası kanıtsız rapora girmez.** `tez-savunucusu` `dosya:satır` getirmediyse o
  cümleyi rapora "doğrulanmadı" diye yaz.
- **Sayı geçiyorsa betiği belli olacak** (`/olcum`). Betiksiz sayı rapora girerse o sayı
  kapatılacaklar listesinin bir maddesidir.
- Rapordan bir **tasarım kararı** çıktıysa oturumu `/karar` ile kapat; doküman iddiası
  etkilendiyse `/tutarlilik`.
- Rapor dosyası untracked başlar — **commit edilmeli** (proje kuralı: untracked dosyalar
  kayboluyor).
