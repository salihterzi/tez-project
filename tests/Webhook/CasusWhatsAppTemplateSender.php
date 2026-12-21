<?php

namespace App\Tests\Webhook;

use App\Service\WhatsAppTemplateSender;

/**
 * Hiçbir şey göndermeyen, gönderilenleri kaydeden {@see WhatsAppTemplateSender} yerine geçer —
 * {@see CasusWhatsAppClient}'ın PROAKTİF (şablonlu) karşılığı (2026-12-10).
 *
 * İki yerde gerekli: dispatcher'ın `--simdi` zaman yolculuğunu gerçek bir kuyruk satırıyla
 * doğrulamak ({@see \App\Tests\Command\DispatchZamanYolculuguTest}) ve dönem simülasyonu
 * harness'ı — 14 haftalık bir koşum aksi halde yüzlerce GERÇEK WhatsApp mesajı atardı.
 *
 * `parent::__construct()` BİLEREK çağrılmıyor: jeton/telefon kimliği gerekmiyor ve testin
 * yanlışlıkla Meta'ya gitmesi imkânsız olmalı (aynı gerekçe {@see CasusWhatsAppClient}'ta).
 */
final class CasusWhatsAppTemplateSender extends WhatsAppTemplateSender
{
    /** @var list<array{to: string, sablon: string, dil: string, parametreler: list<string>}> */
    public array $gonderilenler = [];

    /** `true` ise gönderim başarısız taklidi yapar — dispatcher'ın yeniden deneme dalı için. */
    public bool $basarisizlikTaklitEt = false;

    public function __construct()
    {
    }

    public function sendTemplateMessage(
        string $to,
        string $templateName,
        string $languageCode,
        array $bodyParameters = [],
    ): array {
        $this->gonderilenler[] = [
            'to' => $to,
            'sablon' => $templateName,
            'dil' => $languageCode,
            'parametreler' => array_values($bodyParameters),
        ];

        if ($this->basarisizlikTaklitEt) {
            return ['error' => ['code' => 0, 'message' => 'casus: gönderim başarısız taklidi']];
        }

        return ['messages' => [['id' => 'wamid.casus.sablon.'.count($this->gonderilenler)]]];
    }

    public function sayi(): int
    {
        return count($this->gonderilenler);
    }

    /** @return array{to: string, sablon: string, dil: string, parametreler: list<string>}|null */
    public function son(): ?array
    {
        return $this->gonderilenler[count($this->gonderilenler) - 1] ?? null;
    }

    public function sifirla(): void
    {
        $this->gonderilenler = [];
    }
}
