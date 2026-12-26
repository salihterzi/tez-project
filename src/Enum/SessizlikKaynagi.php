<?php

namespace App\Enum;

/**
 * `student_profile.silence_until` değerinin HANGİ DALDAN yazıldığı (2026-12-26, jüri
 * oturumu 01'in S1/S2 bulgusu).
 *
 * NİYE VAR: `silence_until` dört ayrı yerden yazılıyor ve hangisinden geldiği kayıtsızdı.
 * Bu yüzden `Degerlendirme_Tasarimi` 4.4'ün "çıkış oranı" göstergesi tanımsız kalıyordu:
 * bir hafta ara veren öğrenci ile süresiz susturan öğrenci aynı sayıya giriyordu. Bu enum
 * `profil_degisiklik_gecmisi` satırlarının `kaynak` sütununun sözlüğüdür
 * ({@see \App\Service\ProfilDegisiklikGecmisi}); 4.4 artık tek bir oran yerine DÖRT
 * KATEGORİLİ bir tablo olarak raporlanabilir (kaynak × süre; süre
 * `yeni_deger - olusturulan_at` farkından çıkar).
 *
 * Profilde bir `silence_kaynagi` SÜTUNU yok ve bilerek yok: tek sütun yalnızca son susturmayı
 * tutardı, oysa bir hafta ara verip dönen ve sonra tekrar ara veren öğrencinin ilk arası da
 * sayılmalı. Gerekçenin tamamı: `migrations/Version20261226130000.php`.
 *
 * `mesaj_cikisi_at`'in YERİNE GEÇMEZ. O alan MUTLAK SESSİZLİĞİN kapısıdır ve yalnızca
 * boştayken yapılan açık çıkış talebinde yazılır; akış içi "Mesaj göndermeyin" butonunun onu
 * yazmaması 2026-11-26 kullanıcı kararıdır ve bilinçlidir (bkz. {@see
 * \App\Entity\StudentProfile::$mesajCikisiAt} docblock'undaki bağlam ayrımı). Bu enum o kararı
 * DEĞİŞTİRMEZ, yalnızca kararın ürettiği durumları birbirinden ayırt edilebilir kılar.
 *
 * - `zaman_dali`: M1 "Zamanım yok" → "Ara vermek istiyorum" → dönüş süresi (7 / 14 / süresiz)
 * - `hatirlatma_72`: 72 saat hatırlatmasının erteleme dalı (7 / süresiz)
 * - `serbest_cikis`: boştayken yazılan açık çıkış talebi — `mesaj_cikisi_at` ile BİRLİKTE
 * - `arastirmaci`: araştırmacı kararıyla susturma. Şu an bunu yazan bir yol YOK; değer
 *   önceden konuldu ki olumsuz sonuç izleme protokolünün susturma komutu eklendiğinde yeni
 *   bir migration gerekmesin (jüri oturumu 01, S2 kapatılacaklar listesi).
 */
enum SessizlikKaynagi: string
{
    case ZamanDali = 'zaman_dali';
    case Hatirlatma72 = 'hatirlatma_72';
    case SerbestCikis = 'serbest_cikis';
    case Arastirmaci = 'arastirmaci';
}
