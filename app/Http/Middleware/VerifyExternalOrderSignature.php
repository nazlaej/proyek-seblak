<?php

namespace App\Http\Middleware;

use App\Support\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyExternalOrderSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $channel = $request->header('X-Order-Channel');
        if (! is_string($channel) || ! in_array($channel, ['whatsapp', 'gofood'], true)) {
            return ApiProblem::response(401, 'Autentikasi gagal', 'Kanal integrasi tidak valid.', '/'.$request->path());
        }

        $secret = config('external_orders.secrets.'.$channel);
        if (! is_string($secret) || strlen($secret) < 32) {
            return ApiProblem::response(503, 'Integrasi tidak tersedia', 'Secret kanal belum dikonfigurasi dengan aman.', '/'.$request->path());
        }

        $timestamp = $request->header('X-Order-Timestamp');
        $idempotencyKey = $request->header('Idempotency-Key');
        if (! is_string($timestamp) || ! ctype_digit($timestamp)
            || abs(now()->timestamp - (int) $timestamp) > (int) config('external_orders.signature_ttl', 300)
            || ! is_string($idempotencyKey)
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/', $idempotencyKey)) {
            return ApiProblem::response(401, 'Autentikasi gagal', 'Timestamp atau Idempotency-Key tidak valid.', '/'.$request->path());
        }

        $signature = $request->header('X-Order-Signature');
        if (is_string($signature) && str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }

        $signedContent = $timestamp."\n".$channel."\n".$idempotencyKey."\n".$request->getContent();
        $expected = hash_hmac('sha256', $signedContent, $secret);
        if (! is_string($signature) || ! hash_equals($expected, strtolower($signature))) {
            return ApiProblem::response(401, 'Autentikasi gagal', 'Tanda tangan request tidak valid.', '/'.$request->path());
        }

        if ($request->input('sumber_pesanan') !== $channel) {
            return ApiProblem::response(422, 'Sumber pesanan tidak sesuai', 'sumber_pesanan harus sama dengan kanal yang menandatangani request.', '/'.$request->path());
        }

        $request->attributes->set('external_order_channel', $channel);
        $request->attributes->set('external_idempotency_key', $idempotencyKey);
        $canonicalPayload = $this->canonicalize($request->json()->all());
        $request->attributes->set(
            'external_payload_hash',
            hash('sha256', json_encode($canonicalPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
        );

        return $next($request);
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
