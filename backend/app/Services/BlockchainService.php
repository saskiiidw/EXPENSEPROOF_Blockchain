<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class BlockchainService
{
    private function client(): PendingRequest
    {
        $request = Http::baseUrl(rtrim((string) config('blockchain.url'), '/'))
            ->acceptJson()
            ->timeout((int) config('blockchain.timeout', 15));

        $apiKey = (string) config('blockchain.api_key', '');
        if ($apiKey !== '') {
            $request = $request->withHeaders(['X-API-Key' => $apiKey]);
        }

        return $request;
    }

    public function health(): array
    {
        try {
            $response = $this->client()->get('/api/health');
            $json = $response->json() ?? [];
            $data = $json['data'] ?? [];

            return [
                'serviceReachable' => true,
                'rpcConnected' => (bool) ($data['rpcConnected'] ?? false),
                'contractDeployed' => (bool) ($data['contractDeployed'] ?? false),
                'status' => $data['status'] ?? ($response->successful() ? 'connected' : 'disconnected'),
                'chainId' => $data['chainId'] ?? null,
                'blockNumber' => $data['blockNumber'] ?? null,
                'contractAddress' => $data['contractAddress'] ?? null,
                'totalOnChainTransactions' => $data['totalOnChainTransactions'] ?? 0,
                'error' => $data['error'] ?? null,
            ];
        } catch (ConnectionException $e) {
            return [
                'serviceReachable' => false,
                'rpcConnected' => false,
                'contractDeployed' => false,
                'status' => 'service_offline',
                'chainId' => null,
                'blockNumber' => null,
                'contractAddress' => null,
                'totalOnChainTransactions' => 0,
                'error' => 'Layanan Node.js blockchain tidak dapat dihubungi: ' . $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'serviceReachable' => false,
                'rpcConnected' => false,
                'contractDeployed' => false,
                'status' => 'error',
                'chainId' => null,
                'blockNumber' => null,
                'contractAddress' => null,
                'totalOnChainTransactions' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function registerTransaction(string $transactionCode, string $dataHash): array
    {
        try {
            $response = $this->client()->post('/api/transactions', [
                'transactionId' => $transactionCode,
                'dataHash' => $dataHash,
            ]);

            $json = $response->json() ?? [];
            if ($response->successful() && ($json['success'] ?? false)) {
                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'data' => $json['data'] ?? [],
                    'error' => null,
                    'errorCode' => null,
                ];
            }

            return [
                'ok' => false,
                'status' => $response->status(),
                'data' => null,
                'error' => $json['message'] ?? 'Registrasi ke blockchain ditolak.',
                'errorCode' => $json['error'] ?? 'BLOCKCHAIN_ERROR',
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'status' => 503,
                'data' => null,
                'error' => 'Tidak dapat menghubungi layanan blockchain: ' . $e->getMessage(),
                'errorCode' => 'SERVICE_UNREACHABLE',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 500,
                'data' => null,
                'error' => $e->getMessage(),
                'errorCode' => 'UNEXPECTED_ERROR',
            ];
        }
    }

    public function getTransaction(string $transactionCode): array
    {
        try {
            $response = $this->client()->get('/api/transactions/' . urlencode($transactionCode));
            $json = $response->json() ?? [];

            if ($response->status() === 404) {
                return [
                    'ok' => true,
                    'found' => false,
                    'data' => null,
                    'error' => null,
                ];
            }

            if ($response->successful() && ($json['success'] ?? false)) {
                return [
                    'ok' => true,
                    'found' => true,
                    'data' => $json['data'] ?? null,
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'found' => false,
                'data' => null,
                'error' => $json['message'] ?? 'Gagal mengambil data transaksi dari blockchain.',
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'found' => false,
                'data' => null,
                'error' => 'Tidak dapat menghubungi layanan blockchain: ' . $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'found' => false,
                'data' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getExplorer(): array
    {
        try {
            $response = $this->client()->get('/api/explorer');
            $json = $response->json() ?? [];

            if ($response->successful() && ($json['success'] ?? false)) {
                return [
                    'ok' => true,
                    'data' => $json['data'] ?? ['records' => [], 'total' => 0],
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'data' => ['records' => [], 'total' => 0],
                'error' => $json['message'] ?? 'Gagal memuat data Blockchain Explorer.',
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'data' => ['records' => [], 'total' => 0],
                'error' => 'Tidak dapat menghubungi layanan blockchain: ' . $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'data' => ['records' => [], 'total' => 0],
                'error' => $e->getMessage(),
            ];
        }
    }
}
