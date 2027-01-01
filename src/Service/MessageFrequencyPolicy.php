<?php

namespace App\Service;

use App\Enum\EngagementTrigger;
use App\Enum\TriggerPriority;

/**
 * Haftalık tetikleyici-kaynaklı (M1/varyant) mesaj sıklığı üst sınırı: SABİT "haftada en
 * fazla 1" (2026-10-19, kullanıcı kararı — "her hafta 1 trigger olsun"). `weekly_hours_available`
 * (YBS Soru 5) bu sayıyı ARTIK ETKİLEMİYOR — eskiden (2026-10-06 kararı) öğrencinin kendi
 * beyanı tetikleyici sayısını da belirliyordu, ama bu, haftada 4+ gün seçen bir öğrenciye
 * aynı "ne oldu" sorusunun haftada birden çok kez sorulmasına yol açıyordu (bkz. proje
 * notları). Artık `weekly_hours_available`'ın rolü SADECE {@see MessageDispatchScheduler}'ın
 * GÜN seçimi VE {@see \App\Enum\ScheduledMessageKind::GunlukKontrol} (hatırlatma/övgü) kanalının
 * sıklığı — tetikleyici (bu sınıf) ve hatırlatma artık BAĞIMSIZ iki bütçe.
 *
 * M1 "zamanım yok" dalında öğrenci "Haftada 1 kısa oturum" seçerse
 * ({@see \App\Service\EngagementFlowService::zamanHaftadaBirSecildi()}) `weekly_hours_available`
 * güncellenir — bu artık TETİKLEYİCİ sıklığını değil, hatırlatma kanalının gün sayısını etkiler.
 *
 * Not: Bölüm 6'nın "yüksek öncelikte mümkünse eğitmen/danışman imzalı" önerisi kullanıcı
 * kararıyla tamamen kaldırıldı ("eğitmen imzalı mesaj olmayacak") — {@see TriggerPriority}
 * yalnızca loglama amaçlı dahili bir önem sınıflaması (bkz. {@see self::oncelik()}),
 * gönderen kimliğiyle ya da sıklık kararıyla ilgisi yok.
 *
 * Zorunlu bilgilendirmeler (sınav günü, teslim hatırlatmaları — bkz. {@see MessageChannel})
 * bu sınıfın kapsamı DIŞINDADIR: ayrı bir kanal olduğu için hiçbir zaman `siklikUygunMu()`'ya
 * sorulmamalı ve `messages_sent_this_week`'i etkilememelidir.
 *
 * Not: `messages_sent_this_week`'in gerçek gönderimde nasıl güncelleneceği için bkz.
 * {@see \App\Entity\StudentProfile::recordMessageSent()} — bu politika sınıfı yalnızca
 * "gönderilsin mi" kararını verir, sayacı kendisi ARTIRMAZ.
 */
final class MessageFrequencyPolicy
{
    private const int HAFTALIK_UST_SINIR = 1;

    /**
     * Bir öğrenciye **OTURUM-GÜN** başına gidebilecek toplam mesaj sayısı (gelen + giden,
     * proaktif + reaktif — bkz. {@see \App\Entity\StudentProfile::$dailyMessageCount}).
     * Haftalık TETİKLEYİCİ sınırından ({@see self::HAFTALIK_UST_SINIR}) bağımsızdır.
     *
     * BİRİM İKİ SINIRLA BİRDEN SIFIRLANIR (2027-01-01'de netleştirildi). Adı "GÜNLÜK" olduğu
     * için yalnızca gün sanılıyordu; sayaç aslında iki yerde sıfırlanıyor:
     *
     *   1. {@see \App\Entity\StudentProfile::gunlukMesajSayisi()} gün değişince **0 döndürür**
     *      (`daily_message_at` tarih karşılaştırması; gece yarısı ayrı bir sıfırlama işi yok),
     *   2. {@see \App\Entity\StudentProfile::oturumuBaslat()} her proaktif gönderimde sayacı
     *      **1'e çeker** (2026-10-28 kararı: "Sınır oturumda 10 mesaj").
     *
     * Yani etkin sınır "oturum-gün başına 10"tur; hangi sınır önce gelirse. Bu docblock önceden
     * yalnızca GÜNÜ, `KARARLAR.md`'nin 2026-10-28 kaydı ise yalnızca OTURUMU söylüyordu —
     * ikisi de yarım doğruydu. Alan/sabit adı birimi eksik anlatmaya devam ediyor; yeniden
     * adlandırma migration gerektirdiği için yapılmadı (`degisken_kararlari.md` md. 11, sınırlılık 3).
     *
     * DEĞER KALİBRE EDİLMEMİŞTİR — kategori **H**, kullanıcı kararı 2027-01-01 ("muhakeme
     * yeter"). Tam kayıt `degisken_kararlari.md` madde 11; tartışma `method.md` §7.5.
     *
     * DESTEKLEYİCİ GÖZLEM, TÜRETME DEĞİL (§10 kural 1): `oturum_mesaji`'nden ölçüldü — 23
     * oturum-gün, tek öğrenci, test verisi. **En uzun oturum-gün tam 10** ve o akış sınır
     * tarafından kesilmeden kendi kapanışıyla bitti; ayrıştırması temiz akış **7** mesaj +
     * öğrencinin hatalı adımları **3**. Yani sınır bir GÜVENLİK VALFİ DEĞİL, en uzun meşru
     * akışın üstüne üç hatalı adım payı bırakan DAR bir tavandır. Pilotta kesilme görülürse
     * yükseltilmelidir.
     *
     * 2026-10-28 TAŞINMA HİKÂYESİ (ve aynı gün geri alınan kısmı): sabit önce
     * {@see \App\Controller\WhatsAppWebhookController}'ın özel sabitiydi ve yalnızca webhook'un
     * gelen mesaj yolunda kontrol ediliyordu; proaktif gönderim sayacı artırıyor ama kontrol
     * etmiyordu. Sabit buraya taşındı — ama dispatcher kontrolü **aynı gün kaldırıldı**
     * ("Proaktif mesaj günlük sınırdan muaf: oturumu BAŞLATAN mesaj, önceki oturumun sayacıyla
     * engellenmemeli"). Bugün {@see \App\Command\DispatchScheduledMessagesCommand}
     * {@see self::gunlukSiklikUygunMu()}'yu ÇAĞIRMAZ; sınırı yalnızca webhook uygular.
     */
    public const int GUNLUK_UST_SINIR = 10;

    public function siklikUygunMu(int $buHaftaGonderilen): bool
    {
        return $buHaftaGonderilen < self::HAFTALIK_UST_SINIR;
    }

    /**
     * Bugün bu öğrenciye daha mesaj gönderilebilir mi? `$bugunGonderilen`, gönderimden ÖNCEKİ
     * sayaçtır ({@see \App\Entity\StudentProfile::gunlukMesajSayisi()}); bu yüzden sınırın
     * kendisi dahil değildir — sayaç {@see self::GUNLUK_UST_SINIR}'a ulaştıysa artık
     * gönderilmez, böylece günde en fazla o kadar mesaj gider.
     *
     * Sınav günü mesajı ve 72 saat hatırlatması bu sınırın DIŞINDADIR (zorunlu/tek seferlik
     * kanallar; günlük sayacı da artırmazlar — bkz. {@see \App\Enum\ScheduledMessageKind}).
     */
    public function gunlukSiklikUygunMu(int $bugunGonderilen): bool
    {
        return $bugunGonderilen < self::GUNLUK_UST_SINIR;
    }

    /**
     * Düşük öncelik (T3, T4) — Yüksek öncelik (T1, T2, özellikle 2+ hafta pasiflik).
     */
    public function oncelik(EngagementTrigger $trigger): TriggerPriority
    {
        return in_array($trigger, [EngagementTrigger::T1, EngagementTrigger::T2], true)
            ? TriggerPriority::Yuksek
            : TriggerPriority::Dusuk;
    }
}
