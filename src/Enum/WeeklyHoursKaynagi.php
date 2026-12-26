<?php

namespace App\Enum;

/**
 * `student_profile.weekly_hours_available` değerinin NEREDEN geldiği (2026-12-26, jüri
 * oturumu 01'in S2 bulgusu).
 *
 * NİYE VAR: alanın kendisi yalnızca SON değeri tutuyordu, yani "dozunu kendi düşüren
 * öğrenci" sorgulanamıyordu. Kaynak ayrımı olmadan damga da yetmez: setter'ı üç yer
 * çağırıyor ve biri 53 binlik anket import'u ({@see \App\Command\ImportYbsAnketiCommand}) —
 * kaynak yazılmazsa öğrencinin kendi hamlesi ile toplu içe aktarım aynı torbaya düşer ve
 * ayrıştırılamaz.
 *
 * {@see \App\Enum\MesajCikisiKaynagi} ile aynı desen: "ne zaman" ({@see
 * \App\Entity\StudentProfile::$weeklyHoursSetAt}) + "nereden" (bu alan) birlikte anlam taşır.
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
