<?php

namespace App\Enum;

/**
 * Öğrenciden GELEN bir mesajın ne türde olduğu — `oturum_mesaji.yanit_tipi` (2026-12-27,
 * kullanıcı kararı).
 *
 * NİYE VAR: `sent_message_log.replied_at` tek bir alanla İKİ ayrı soruya cevap veriyordu.
 * Operasyonel soru ("bu öğrenciye ulaşabiliyor muyuz?") için içerikten bağımsız olması
 * DOĞRU — bir şey yazan öğrenci sessiz değildir. Ama aynı alan araştırma göstergesi olarak
 * da kullanılınca ("mesaja cevap verdi mi?") içerik tam olarak önemli hâle geliyor ve
 * ölçüm bozuluyor: çıkış denemesi yanıt olarak sayılıyor, bayat buton basışı yanıt olarak
 * sayılıyor, yanıt oranı şişiyor. Bu enum ikinci soruyu birinciden AYIRIR; `replied_at`'in
 * davranışına hiç dokunmaz.
 *
 * SEÇİM ÖLÇÜTÜ — başka hiçbir tabloda kayıtlı olmayanı yakala. Başarılı eylemler zaten
 * kayıtlı: doz değişimi `profil_degisiklik_gecmisi`'nde, mutlak çıkış `mesaj_cikisi_at`'te,
 * susturmanın kalkması yine olay tablosunda. Kayıtlı olmayan şey DENEMELER, özellikle de
 * sonuçsuz kalanlar. Bu yüzden "Merhaba ile geri dönüş" gibi başka yerde izi olan olaylara
 * ayrı değer verilmedi.
 *
 * NULL = SINIFLANDIRILMAMIŞ, bir kategori DEĞİL: `yon='giden'` satırlar ve migration'dan
 * önceki tüm satırlar null kalır. Analizde `serbest_metin` ile BİRLEŞTİRİLMEMELİ (dünkü
 * `weekly_hours_kaynagi = NULL` ile aynı tuzak).
 */
enum YanitTipi: string
{
    /** Metin, mesaj geldiği anda AÇIK olan akış adımının buton kümesinde — yönlendirildi. */
    case GecerliSecenek = 'gecerli_secenek';

    /**
     * Bilinen bir buton metni, ama açık adıma ait DEĞİL — öğrenci sohbette yukarı kaydırıp
     * geçmiş bir mesajın butonuna basmış. Bugün sessizce düşüyor ve hiçbir yerde kayıtlı
     * değil; bu değerin varlık sebebi o.
     */
    case BayatButon = 'bayat_buton';

    /**
     * Bayat basış VE metin durdurma/ara verme sözlüğünde. `bayat_buton`'dan ayrı tutuluyor
     * çünkü S1'in (jüri oturumu 01) asıl ölçüsü bu: kaç öğrenci eski bir çıkış butonuna
     * bastı ve hiçbir karşılık alamadı. `bayat_buton` içinde erirse o sayı görünmez.
     */
    case BayatCikisNiyeti = 'bayat_cikis_niyeti';

    /**
     * Çıkış ifadesiyle (`mesaj göndermeyi durdur`) tam eşleşme — onay sorusu gönderildi.
     * TAMAMLANMAMIŞ çıkışları yakalar: onay beklenirken tanınmayan bir metin gelirse onay
     * sessizce düşüyor ve geriye hiçbir iz kalmıyor.
     */
    case CikisIfadesi = 'cikis_ifadesi';

    /**
     * Tek rakam 1–7. Kabul edilip edilmediğine bakılmaz — reddedilen deneme
     * (oturumun sayı hakkı tükenmişse) hiçbir yerde kayıtlı değil, ve bu aynı zamanda doz
     * merdiveninin kullanım ölçüsü.
     */
    case DozRakami = 'doz_rakami';

    /** Hiçbirine uymayan serbest metin. */
    case SerbestMetin = 'serbest_metin';
}
