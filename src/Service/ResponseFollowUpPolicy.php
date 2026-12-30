<?php

namespace App\Service;

use App\Entity\SentMessageLog;

/**
 * 72 saat yanıtsızlık mantığı — tetikleyici başına TEK hatırlatma.
 *
 * `Zamanlama_Kisisellestirme_Karar_Mantigi.docx` Bölüm 4'teki "sonra o tetikleyici için sessize
 * alınır" ifadesi 2026-12-28'de belgede düzeltildi (tablo 2, tablo 7 ve Bölüm 4 notu) — susturma
 * kaldırıldığı için cümlenin ikinci yarısı geçersizdi.
 *
 * Saf karar mantığı — gerçek "yanıt geldi mi" bilgisi WhatsApp webhook'undan gelir (bkz.
 * {@see \App\Controller\WhatsAppWebhookController::markUnansweredRepliesIfAny()}); bu sınıf
 * yalnızca {@see SentMessageLog}'daki repliedAt/reminderSentAt alanlarına bakarak karar verir,
 * kendisi mesaj GÖNDERMEZ ve repliedAt/reminderSentAt'ı KENDİSİ SET ETMEZ — çağıran taraf
 * (gerçek gönderim/webhook) kararına göre {@see SentMessageLog::markReminderSent()}/`markReplied()`
 * çağırmalı.
 *
 * SUSTURMA KALDIRILDI (2026-12-27, kullanıcı kararı). Bu sınıf eskiden ikinci bir iş daha
 * yapıyordu: hatırlatmadan sonra 72 saat daha yanıt gelmezse o (öğrenci, tetikleyici) çiftini
 * "sessize alıyordu" (`tetikleyiciSessizeAlinmaliMi()`). Yerini küresel sessizlik kuralı aldı
 * ({@see \App\Service\DailyTriggerEvaluator} `SESSIZLIK_ESIGI_GUN` = 7 gün), çünkü:
 *
 *   - İki kural da "yanıt yoksa sus" diyordu; eskisi 6., yenisi 7. günde ateşliyor ve yenisi
 *     eskisini KAPSIYOR. Marjinal değeri en fazla bir mesajdı (haftalık sayaç pencere içinde
 *     sıfırlanırsa çıkacak ikinci tetikleyici).
 *   - Girdisi `sent_message_log`'du ve o tabloyu senaryo betikleri her koşumda temizliyor
 *     (`test-senaryolari/s4.sh` vd.) — yani yüklem sık sık girdisiz kalıyordu.
 *   - Hiçbir testi yoktu.
 *   - En önemlisi: YALNIZCA tetikleyici kanalını kapatıp Günlük Kontrol kanalını açık
 *     bırakıyordu. Jüri oturumu 01'in S3'ünde bulunan asimetrinin kaynağı buydu — öğrenci
 *     tetikleyici almayı kesiyor ama günde bir hatırlatma almaya devam ediyordu.
 *
 * `reminder_sent_at` ve {@see self::hatirlatmaGerekiyorMu()} KORUNDU: hatırlatmanın tetikleyici
 * başına yalnızca BİR KEZ gönderilmesini o ikisi sağlıyor.
 */
final class ResponseFollowUpPolicy
{
    /**
     * Yanıtsızlık eşiği (saat) — bu kadar süre yanıt gelmezse tetikleyici başına TEK hatırlatma.
     *
     * MUHAKEMEYE DAYANANDIR, KALİBRE EDİLMEMİŞTİR (2026-12-29, kullanıcı kararı; kategori
     * D → H). Özgün türetme aritmetikti ve ARTIK GEÇERSİZDİR: döngü iki aşamalıyken
     * (hatırlatma + sessize alma, her biri 72 saat) toplam 144 saat, haftalık sıklık
     * penceresine (168 saat) sığıyordu — yani 72, "bir hafta içinde iki aşama tamamlanabilsin"
     * kısıtından çıkıyordu. İkinci aşama 2026-12-27'de kaldırılıp yerini küresel sessizlik
     * alınca o kısıt BAĞLAMAZ oldu; değer kaldı, gerekçesi gitti. Tezde 144 ≤ 168 aritmetiğine
     * dayandırılırsa OLGUSAL OLARAK YANLIŞ olur.
     *
     * YÜRÜRLÜKTEKİ GEREKÇE — aritmetik değil, KADANS TUTARLILIĞI: 72 saat (üç gün), nominal
     * haftalık kadansın yarısından azdır; böylece hatırlatma olağan akışta kendi
     * tetikleyicisiyle aynı hafta içinde kalır ve öğrenciye yanıt için dört gün bırakır.
     * {@see \App\Service\DailyTriggerEvaluator}'ın `SESSIZLIK_ESIGI_GUN` gerekçesiyle aynı
     * sınıftan bir hizalama argümanıdır: zayıf ama dürüst.
     *
     * BU GEREKÇENİN SINIRI AÇIKÇA BELİRTİLMELİ: haftalık sayaç kayan 168 saatlik bir pencere
     * DEĞİL, ISO takvim haftasıdır ({@see \App\Entity\StudentProfile::recordMessageSent()}).
     * Dolayısıyla iki tetikleyici arasındaki asgari boşluk 168 saat olarak garanti edilmez;
     * "pencerenin yarısı" ifadesi nominal kadans için doğrudur, güvence altına alınmış kadans
     * için değildir. Aritmetik ZORUNLULUK olarak sunulmamalıdır.
     *
     * NE BELİRLER: yalnızca "bir kez daha hatırlat" kararını değil, öğrenciye ARA VERME ve
     * DURDURMA seçeneğinin ne kadar çabuk sunulacağını da — hatırlatma şablonunun butonları
     * "Evet / 1 hafta sonra / Mesaj göndermeyin"dir
     * ({@see \App\Enum\WhatsAppTemplate::Hatirlatma72Saat}). Dürtme etiğindeki "kaçınmak ucuz
     * olmalı" ölçütünün (Thaler ve Sunstein, 2008) işletimsel karşılığı.
     *
     * KALİBRASYONU PİLOTTAN ÖNCE MÜMKÜN DEĞİL: türetme, gönderilmiş mesaj ve gelen yanıt
     * geçmişi gerektirir; geçmiş dönem verisinde hiç mesaj yoktur. Dönem sonunda yanıt
     * gecikmesi dağılımından yeniden değerlendirilecek — ölçüm aracı hazır
     * (`python/haftalik_yanit_orani.py`).
     */
    public const int YANITSIZLIK_ESIGI_SAAT = 72;

    /**
     * Son gönderilen mesaja 72 saattir yanıt yoksa VE daha önce hatırlatma gönderilmemişse
     * true — tek seferlik hatırlatmanın gönderilmesi GEREKTİĞİ anlamına gelir.
     */
    public function hatirlatmaGerekiyorMu(SentMessageLog $sonKayit, \DateTimeImmutable $simdi): bool
    {
        if (null !== $sonKayit->getRepliedAt() || null !== $sonKayit->getReminderSentAt()) {
            return false;
        }

        return $this->saatFarki($sonKayit->getSentAt(), $simdi) >= self::YANITSIZLIK_ESIGI_SAAT;
    }

    private function saatFarki(\DateTimeImmutable $baslangic, \DateTimeImmutable $simdi): float
    {
        return ($simdi->getTimestamp() - $baslangic->getTimestamp()) / 3600;
    }
}
