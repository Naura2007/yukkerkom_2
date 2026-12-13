<?php
namespace App\Libraries;

class Neo4jClient
{
    public function run(string $cypher, array $params = []): array
    {
        $ch = curl_init(rtrim(env('NEO4J_HTTP_URL'), '/') . '/db/' . env('NEO4J_DB') . '/query/v2');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERPWD        => env('NEO4J_USER') . ':' . env('NEO4J_PASS'),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS     => json_encode(['statement' => $cypher, 'parameters' => (object) $params]),
        ]);
        $body = curl_exec($ch);
        if ($body === false) {
            throw new \RuntimeException('Koneksi Neo4j gagal: ' . curl_error($ch));
        }
        curl_close($ch);
        $res = json_decode($body, true);
        if (!is_array($res)) {
            throw new \RuntimeException('Respons Neo4j tidak valid. Cek NEO4J_HTTP_URL, NEO4J_USER, NEO4J_PASS.');
        }
        if (!empty($res['errors'])) {
            throw new \RuntimeException($res['errors'][0]['message']);
        }
        $f = $res['data']['fields'] ?? [];
        return array_map(fn($v) => array_combine($f, $v), $res['data']['values'] ?? []);
    }
}
