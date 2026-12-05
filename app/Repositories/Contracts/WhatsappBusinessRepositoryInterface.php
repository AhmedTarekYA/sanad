<?php

namespace App\Repositories\Contracts;

interface WhatsappBusinessRepositoryInterface
{
    /** @return array<int, array<string, mixed>> */
    public function getMessageTemplates(string $apiVersion, string $businessAccountId, string $accessToken): array;

    /** @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createMessageTemplate(string $apiVersion, string $businessAccountId, string $accessToken, array $payload): array;

    public function sendMessage(string $apiVersion, string $phoneNumberId, string $accessToken, array $payload): array;

    public function markAsRead(string $apiVersion, string $phoneNumberId, string $accessToken, string $messageId): array;

    public function uploadMedia(
        string $apiVersion,
        string $phoneNumberId,
        string $accessToken,
        string $filePath,
        string $mimeType,
        string $fileName
    ): array;

    public function getMediaInfo(string $apiVersion, string $accessToken, string $mediaId): array;

    public function downloadMedia(string $accessToken, string $url): string;
}
