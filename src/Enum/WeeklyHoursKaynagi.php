<?php

namespace App\Enum;

/**
 * `student_profile.weekly_hours_available` değerinin NEREDEN geldiği (2026-12-26, jüri
 * oturumu 01'in S2 bulgusu).
 *
 * NİYE VAR: alanın kendisi yalnızca SON değeri tutuyor, yani "dozunu kendi düşüren öğrenci"
 * sorgulanamıyordu. Değişimler artık `profil_degisiklik_gecmisi` tablosunda olay olarak
 * tutuluyor ({@see \App\Service\ProfilDegisiklikGecmisi}) ve bu enum o satırların `kaynak`
 * sütununun sözlüğüdür. Kaynak ayrımı şart: dozu yazan üç yerden biri 53 binlik anket
 * import'u ({@see \App\Command\ImportYbsAnketiCommand}) — kaynak yazılmazsa öğrencinin kendi
 * hamlesi ile toplu içe aktarım aynı torbaya düşer ve ayrıştırılamaz.
 *
 * NİYE SÜTUN DEĞİL OLAY TABLOSU: ilk tasarım `student_profile`'a `weekly_hours_set_at` +
 * `weekly_hours_kaynagi` sütunları koyuyordu; kullanıcı itirazıyla geri alındı — tek sütun
 * yalnızca SON değişimi tutar, oysa "kaç kez değişti", "İLK düşüş ne zamandı" ve "geri
 * yükseltti mi" sorularının üçü de seriye bakar. Gerekçenin tamamı:
 * `migrations/Version20261226130000.php`.
 *
 * - `anket`: YBS kayıt anketinin Soru 5'i, toplu içe aktarımla yazıldı. Öğrencinin bir
 *   HAMLESİ değildir — dönem başında herkese bir kez yazılır.
 * - `rakam`: öğrenci boştayken WhatsApp'a tek bir rakam (1-7) yazdı
 *   ({@see \App\Controller\WhatsAppWebhookController::gunSayisiniGuncelle()}). Oturum başına
 *   bir kez kullanılabilir.
 * - `buton`: M1 "Zamanım yok" dalında "Haftada 1 oturum" butonu
 *   ({@see \App\Service\EngagementFlowService::zamanHaftadaBirSecildi()}). Sabit `BirGun`
 *   yazar ve oturum hakkını TÜKETMEZ (bkz. o metodun yorumu).
 *
 * Yalnızca `rakam` ve `buton` bir doz düşürme SİNYALİDİR; `anket` başlangıç değeridir.
 */
enum WeeklyHoursKaynagi: string
{
    case Anket = 'anket';
    case Rakam = 'rakam';
    case Buton = 'buton';
}
