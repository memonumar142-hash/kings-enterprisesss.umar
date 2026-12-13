<?php

namespace App\Contracts;

interface KingsAssistant
{
    /**
     * Respond to a visitor message.
     *
     * @return array{
     *     reply: string,
     *     quick_replies?: array<int, array{label: string, message?: string, url?: string}>,
     *     actions?: array<int, array{label: string, url: string}>
     * }
     */
    public function respond(string $message): array;
}
