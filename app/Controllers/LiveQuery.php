<?php

namespace App\Controllers;

class LiveQuery extends BaseController
{
    public function index()
    {
        return view('live_query', ['menu' => 'live']);
    }

    public function run()
    {
        $query = trim((string) $this->request->getPost('query'));

        if ($query === '') {
            return $this->reply(['error' => 'Query masih kosong.']);
        }

        // Buang string & komentar dulu, lalu tolak perintah yang mengubah data
        $cek = preg_replace('~\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"|//[^\n]*|/\*.*?\*/~s', ' ', $query);
        if (preg_match('/\b(CREATE|MERGE|DELETE|DETACH|SET|REMOVE|DROP|LOAD|FOREACH|CALL|ALTER|GRANT|REVOKE|DENY)\b/i', $cek)) {
            return $this->reply(['error' => 'Halaman ini hanya untuk query baca (MATCH ... RETURN).']);
        }

        $url = rtrim(env('NEO4J_HTTP_URL'), '/') . '/db/' . env('NEO4J_DB') . '/query/v2';
        $mulai = microtime(true);

        try {
            $res = \Config\Services::curlrequest()->post($url, [
                'auth'        => [env('NEO4J_USER'), env('NEO4J_PASS')],
                'headers'     => ['Accept' => 'application/json'],
                'json'        => ['statement' => $query, 'accessMode' => 'Read'],
                'http_errors' => false,
                'timeout'     => 20,
            ]);
        } catch (\Throwable $e) {
            return $this->reply(['error' => 'Gagal terhubung: ' . $e->getMessage()]);
        }

        $body = json_decode($res->getBody(), true);

        if (! empty($body['errors'])) {
            return $this->reply(['error' => $body['errors'][0]['message']]);
        }
        if (! isset($body['data'])) {
            return $this->reply(['error' => 'Respons tidak dikenali (HTTP ' . $res->getStatusCode() . ').']);
        }

        return $this->reply([
            'fields' => $body['data']['fields'],
            'values' => $body['data']['values'],
            'ms'     => round((microtime(true) - $mulai) * 1000),
        ]);
    }

    private function reply(array $data)
    {
        $data['csrf'] = csrf_hash();
        return $this->response->setJSON($data);
    }
}