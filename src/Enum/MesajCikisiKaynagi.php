<?php

namespace App\Enum;

/**
 * Öğrencinin "mesaj göndermeyin" talebinin HANGİ BAĞLAMDA geldiği (2026-11-26, kullanıcı
 * kararı). {@see \App\Entity\StudentProfile::$mesajCikisiAt} ile birlikte yazılır.
 *
 * NİYE AYRI BİR KOLON: aynı ifade iki farklı anlam taşıyor ve sonuçları farklı. Bağlam
 * bilgisi olmadan ikisi ayırt edilemiyordu — `pending_flow_step` boş olduğu için hem T0'a
 * yanıt veren hem dönem ortasında kendiliğinden yazan öğrenci aynı görünüyordu.
 *
 * BAĞLAM `pending_flow_step` İLE TUTULAMAZ: o kolon `findStudentIdsWithPendingFlow()`
 * üzerinden {@see \App\Command\EvaluateDailyTriggersCommand}'e besleniyor ve dolu olan
 * öğrenciyi gece kararından TAMAMEN dışlıyor. T0'a hiç yanıt vermeyen öğrencilerde adım
 * askıda kalır ve dönem boyunca T1-T4/M1 hiç gönderilmezdi. Bu yüzden T0 bağlamı ayrı bir
 * işaretçiyle ({@see \App\Entity\StudentProfile::$tanitimYanitiBekleniyorAt}) tutuluyor.
 *
 * Tez için de ayrı bilgi: ilk temasta çıkanların sayısı ile dönem ortasında çıkanların
 * sayısı farklı şeyler anlatıyor ve ayrı raporlanmalı.
 */
enum MesajCikisiKaynagi: string
{
    /**
     * Tanıtım (T0) mesajına verilen yanıt — öğrenci sistemi hiç görmeden, ilk temasta
     * istemediğini söyledi. **GERİ DÖNÜŞ YOK** (2026-11-26, kullanıcı kararı): "Merhaba"
     * yeniden etkinleştirme dalı bu kaynağı REDDEDER ve kod başka bir geri alma yolu da
     * SUNMAZ — operatör komutu yoktur, bilinçli olarak eklenmedi.
     *
     * Bilinen bedeli, karar alınırken açıkça kabul edildi: T0 iki butonlu ve öğrencinin
     * gördüğü ilk mesaj; yanlışlıkla basan öğrenci dönem boyunca dışarıda kalır ve bunu
     * kendisi düzeltemez. (Veritabanına doğrudan erişen biri kolonu yine boşaltabilir —
     * kod bunu engelleyemez; ama bu, kayda geçmiş kararın dışına çıkmak olur.)
     */
    case Tanitim = 'tanitim';

    /**
     * Akış dışında, kendiliğinden yazılmış çıkış talebi (dönem ortası). Geri dönüş MÜMKÜN:
     * öğrenci "Merhaba" yazarak mesajları yeniden başlatabilir ve çıkış onay metni bu sözü
     * verir ({@see \App\Service\EngagementFlowMessages::cikisKapanis()}).
     */
    case Serbest = 'serbest';

    /** Bu kaynaktan çıkan öğrenci "Merhaba" ile geri dönebilir mi. */
    public function donusMumkunMu(): bool
    {
        return self::Serbest === $this;
    }
}
