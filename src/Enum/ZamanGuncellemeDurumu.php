<?php

namespace App\Enum;

/**
 * Sapma sorusunun durum makinesi (2026-12-31, İP-E) —
 * `student_profile.zaman_guncelleme_durumu`.
 *
 * NİÇİN VAR: gözlem artık beyanı sessizce EZMİYOR
 * ({@see \App\Service\MessageTimePriorityResolver}); yerine sistem **bir kez** soruyor ve
 * kararı öğrenci veriyor. Bu alan o sorunun nerede olduğunu tutar — ve "bir kez"in gerçekten
 * bir kez olmasını sağlayan tek şey budur.
 *
 * ```
 * yok ──(Python: sapma + >=10 birim)──► onerilecek ──(PHP: gönderildi)──► soruldu
 *                                                                           │
 *                                        ┌──────────────────┬───────────────┤
 *                                   dilim adı yazdı     "kalsın" yazdı   yanıt yok
 *                                        │                  │               │
 *                                        ▼                  ▼               ▼
 *                                       yok            reddedildi        KALIR
 *                                 (beyan güncellendi)  (+ önerilen      (bir daha
 *                                        │              dilim saklanır)  sorulmaz)
 *                                        │                  │
 *                                        └────► yok ◄───────┘
 *                                          (Python: dilim DEĞİŞTİ)
 * ```
 *
 * BİLEREK KURULAN ASİMETRİ (2026-12-31, kullanıcı kararı):
 *
 * | Öğrenci ne yaptı | Tekrar sorulur mu |
 * |---|---|
 * | Kabul etti (dilim yazdı) | ✅ yeni sapmada |
 * | **Açıkça reddetti ("kalsın")** | ✅ **dilimi değişirse** |
 * | **Hiç yanıt vermedi** | ❌ **asla** |
 *
 * İlk bakışta ters görünüyor ("reddeden neden sorulsun da sessiz kalan sorulmasın?") ama
 * ikisi de KATILIM sinyalidir: reddeden okudu, düşündü, cevap verdi — kanal işliyor. Sessiz
 * kalanı tekrar dürtmek, tüm bu yeniden tasarımı doğuran şeyin ta kendisi olurdu.
 *
 * RET, KANALI DEĞİL O İDDİAYI REDDEDER: öğrenci *"erişimin Akşam'ı işaret ediyor"* iddiasını
 * reddetmiştir, *"bana bir şey söyleme"* dememiştir. Dilimi sonradan başka bir şeye kayarsa
 * bu YENİ bir iddiadır ve reddedilmemiştir — bu yüzden {@see self::Reddedildi} yeniden
 * kurulabilir. Reddedilen dilim `zaman_onerisi_dilim`'de saklanır ki "değişti mi" sorusu
 * yanıtlanabilsin.
 *
 * MESAFE KAPISI YOK (2026-12-31): önce "yalnızca KARŞI dilime geçerse yeniden sor" (çevrimsel
 * mesafe 2) önerilmişti — dönem içi kaymanın %34,0'ının komşu dilime olduğu ve büyük kısmının
 * kestirim gürültüsü sayıldığı ölçümüne dayanıyordu (plan §3.4). KALDIRILDI: **Sabah ↔ Gece
 * mesafesi 1'dir** (Gece 22:00-09:00 olduğu için saat ekseninde komşu), yani kapı gündüz/gece
 * vardiyası arasında dönen öğrenciyi — en çok ihtiyacı olanı — HİÇ sormamaya mahkûm ederdi.
 * Yerine tavan konuldu.
 *
 * TAVAN: dönem başına en fazla **2 soru** (`zaman_onerisi_sayisi`). Kalibre edilmiş bir eşik
 * DEĞİL, beyan edilmiş bir **etik tavan** — kategori H, ve tezde öyle yazılır. Eşik isabet
 * için ayarlanır, tavan en kötü durumu sınırlar: *"hiçbir öğrenciye dönemde ikiden fazla
 * sorulmamıştır"* cümlesi savunulabilir, tavansız bir zincirin en kötü durumu hakkında hiçbir
 * şey söylenemez. Sayaç SONUÇTAN BAĞIMSIZ, her soruda artar.
 *
 * TAVANI GÜVENLİ KILAN ŞEY İP-H'DİR: iki kez kabul edip üçüncü kez sapan öğrenciye sorulmaz,
 * ama yeteneğin kendisi artık HER Günlük Kontrol mesajında ilan ediliyor — o öğrenci dilimini
 * kendi yazabilir. Kalıcı ilan olmasaydı tavan sessiz bir yoksunluk üretirdi.
 */
enum ZamanGuncellemeDurumu: string
{
    /** Bekleyen bir öneri yok — ya hiç sapma yok, ya da öğrenci kabul edip kapattı. */
    case Yok = 'yok';

    /**
     * Python sapma tespit etti ve eşiği geçti; sıradaki Günlük Kontrol mesajı sapma varyantı
     * olarak gidecek. PHP gönderim anında **yeniden doğrular** (bkz.
     * {@see \App\Command\EvaluateDailyTriggersCommand}): öğrenci bu arada M1 akışından yeniden
     * beyan etmiş olabilir ve gözlem artık uyuşuyor olabilir; bayat bir bayrakla soru sormak
     * saçma olurdu.
     */
    case Onerilecek = 'onerilecek';

    /**
     * Soru GÖNDERİLDİ. Yanıt gelmezse bu durumda KALIR ve bir daha sorulmaz — Python bu değere
     * ASLA dokunmaz. Sessizliği "görmemiş olmalı" diye yorumlamak, verilmiş sözün üstüne
     * gitmenin yumuşak biçimi olurdu.
     */
    case Soruldu = 'soruldu';

    /**
     * Öğrenci "kalsın" yazdı — beyanı korunuyor. Reddedilen dilim `zaman_onerisi_dilim`'de
     * saklanır; gözlenen dilim ondan farklı bir şeye kayarsa Python bu durumu
     * {@see self::Yok}'a çeker ve soru (tavan izin veriyorsa) yeniden kurulur.
     */
    case Reddedildi = 'reddedildi';
}
