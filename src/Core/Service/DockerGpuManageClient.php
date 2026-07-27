<?php

namespace App\Core\Service;

use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

readonly class DockerGpuManageClient
{
    public function __construct(private HttpClientInterface $httpClient) {}

    public function isEnabled(): bool
    {
        return $this->baseUrl() !== '' && $this->apiKey() !== '';
    }

    public function createOrder(array $data): array
    {
        return $this->request('POST', '/integration/orders', $data);
    }

    public function getOrder(int $id): array
    {
        return $this->request('GET', '/integration/orders/' . $id);
    }

    public function applyAction(int $id, string $action): array
    {
        return $this->request('POST', '/integration/orders/action', ['id' => $id, 'action' => $action]);
    }

    private function request(string $method, string $path, array $data = []): array
    {
        $options = ['headers' => ['X-Integration-Key' => $this->apiKey(), 'Accept' => 'application/json']];
        if ($data !== []) {
            $options['json'] = $data;
        }
        $payload = $this->httpClient->request($method, $this->baseUrl() . $path, $options)->toArray(false);
        if (($payload['code'] ?? -1) !== 0) {
            throw new RuntimeException($payload['msg'] ?? 'Docker GPU Manage request failed');
        }
        return $payload['data'] ?? [];
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($_ENV['DGM_API_URL'] ?? getenv('DGM_API_URL') ?: ''), '/');
    }

    private function apiKey(): string
    {
        return (string) ($_ENV['DGM_API_KEY'] ?? getenv('DGM_API_KEY') ?: '');
    }
}
