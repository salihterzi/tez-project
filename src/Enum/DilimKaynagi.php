<?php

namespace App\Enum;

/**
 * `student_profile.preferred_study_time` değerinin NEREDEN geldiği (2026-12-30).
 *
 * {@see WeeklyHoursKaynagi} ile AYNI desen ve aynı gerekçe: alanın kendisi yalnızca SON
 * değeri tutuyor, yani "zamanını kendi değiştiren öğrenci" sorgulanamıyor. Değişimler
 * `profil_degisiklik_gecmisi` tablosunda olay olarak tutuluyor
 * ({@see \App\Service\ProfilDegisiklikGecmisi::dilimKaydet()}) ve bu enum o satırların
 * `kaynak` sütununun sözlüğüdür.
 *
 * KAYNAK AYRIMI ŞART: beyanı yazan üç yerden biri 53 binlik anket içe aktarımıdır; kaynak
 * yazılmazsa öğrencinin kendi hamlesi ile toplu içe aktarım aynı torbaya düşer. Tezin
 * "öğrenci zamanını kendi ayarladı mı" sorusu tam olarak bu ayrıma bakıyor.
 *
 * - `anket`: YBS kayıt anketinin Soru 6'sı, toplu içe aktarımla yazıldı
 *   ({@see \App\Command\ImportYbsAnketiCommand}). Öğrencinin bir HAMLESİ değildir — dönem
 *   başında bir kez yazılır.
 * - `buton`: M1 "Zamanım yok → haftada 1 kısa oturum" dalındaki saat sorusunun butonu
 *   ({@see \App\Service\EngagementFlowService::zamanSaatYanitiIsle()}). Üç buton sunulur
 *   (Sabah/Öğle/Akşam); `Gece` buton olarak sunulamıyor (WhatsApp'ın şablon başına 3 buton
 *   sınırı) ve oturum hakkını TÜKETMEZ.
 * - `yazarak`: öğrenci boştayken WhatsApp'a tek başına bir dilim adı yazdı
 *   ({@see \App\Controller\WhatsAppWebhookController::zamanDiliminiGuncelle()}). Oturum
 *   başına bir kez kullanılabilir; dozdaki `rakam` kaynağının aynısı.
 *
 * Yalnızca `buton` ve `yazarak` öğrencinin kendi hamlesidir; `anket` başlangıç değeridir.
 */
enum DilimKaynagi: string
{
    case Anket = 'anket';
    case Buton = 'buton';
    case Yazarak = 'yazarak';
}
