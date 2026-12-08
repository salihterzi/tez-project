<?php

namespace App\Enum;

/**
 * "Mesaj göndermeyi durdur" talebinden sonra sorulan onayın yanıtı (2026-11-26, kullanıcı
 * kararı). Çıkış artık İKİ ADIMLI: öğrenci ifadeyi yazar, sistem emin olup olmadığını sorar,
 * ancak onaylanırsa uygulanır.
 *
 * NİYE İKİ ADIM: çıkışın sonucu ağır — mutlak sessizlik, ve tanıtım bağlamında GERİ
 * DÖNÜŞSÜZ ({@see MesajCikisiKaynagi::Tanitim}). Tek adımlı çıkışta yanlışlıkla yazılmış ya da
 * yanlış anlaşılmış bir mesaj öğrenciyi dönem boyunca dışarıda bırakabiliyordu. Onay adımı,
 * daha önce "telafisi yok" diye kabul edilmiş riski büyük ölçüde kapatıyor.
 *
 * BUTON METİNLERİ KASITLI OLARAK AYRIK: düz "Evet"/"Hayır" KULLANILMADI, çünkü o metinler
 * başka buton setlerinde geçiyor ({@see WhatsAppTemplate::Hatirlatma72Saat},
 * `T3SinavOncesiV1`, `T4SinavOncesiV1`). Onay dalı router'dan ÖNCE çalıştığı için teknik bir
 * çakışma doğmazdı, ama aynı dizginin iki anlama gelmesi bu projede defalarca hataya yol
 * açtı — ayrık tutmak hem kodu hem logu okunur kılıyor.
 *
 * Onay sorusu TEPKİSEL gönderiliyor (öğrencinin kendi mesajına karşılık, 24 saat penceresi
 * içinde) ve gerçek interaktif butonlarla gidiyor
 * ({@see \App\Service\WhatsAppClient::sendInteractiveButtonsMessage()}) — Meta şablonu
 * GEREKMEZ, onay beklemeden canlıya girer.
 */
enum CikisOnayi: string
{
    case Evet = 'evet';
    case Hayir = 'hayir';

    /** Onay sorusunun buton metinleri — sıra önemli, ilki olumlu yanıt. */
    public const array BUTONLAR = ['Evet, durdur', 'Hayır, devam'];

    public static function fromButonMetni(string $metin): ?self
    {
        return match ($metin) {
            'Evet, durdur' => self::Evet,
            'Hayır, devam' => self::Hayir,
            default => null,
        };
    }
}
