<?php

namespace App\Tests\Webhook;

use App\Service\WhatsAppClient;

/**
 * Hiçbir şey göndermeyen, gönderilenleri kaydeden {@see WhatsAppClient} yerine geçer.
 *
 * `parent::__construct()` BİLEREK çağrılmıyor: jeton/telefon kimliği gerekmiyor ve testin
 * yanlışlıkla Meta'ya gitmesi imkânsız olmalı. Gerçek istemcinin yapılandırmasına hiç
 * dokunulmadığı için bir yapılandırma hatası sessizce gerçek gönderime dönüşemez.
 */
final class CasusWhatsAppClient extends WhatsAppClient
{
    /** @var list<array{tip: string, metin: string, butonlar: list<string>}> */
    public array $gonderilenler = [];

    public function __construct()
    {
    }

    public function sendTextMessage(string $to, string $message): array
    {
        $this->gonderilenler[] = ['tip' => 'metin', 'metin' => $message, 'butonlar' => []];

        return ['messages' => [['id' => 'wamid.casus.'.count($this->gonderilenler)]]];
    }

    public function sendInteractiveButtonsMessage(string $to, string $bodyText, array $buttonLabels): array
    {
        $this->gonderilenler[] = ['tip' => 'buton', 'metin' => $bodyText, 'butonlar' => array_values($buttonLabels)];

        return ['messages' => [['id' => 'wamid.casus.'.count($this->gonderilenler)]]];
    }

    public function sifirla(): void
    {
        $this->gonderilenler = [];
    }

    public function sayi(): int
    {
        return count($this->gonderilenler);
    }

    public function sonMetin(): string
    {
        return $this->gonderilenler[count($this->gonderilenler) - 1]['metin'] ?? '';
    }

    public function ilk(): array
    {
        return $this->gonderilenler[0] ?? ['tip' => '', 'metin' => '', 'butonlar' => []];
    }
}
