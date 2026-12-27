<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

/** The default transport, on ext-curl. */
final class CurlTransport implements Transport
{
    public function send(string $method, string $url, array $headers, ?string $body, int $timeoutMs): TransportResponse
    {
        if ($method === '' || $url === '') {
            throw new \InvalidArgumentException('A request needs a method and a URL');
        }
        $lines = ['Expect:'];
        foreach ($headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }
        $responseHeaders = [];
        $content = '';
        $tooLarge = false;
        $handle = curl_init();
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$content, &$tooLarge): int {
                if (strlen($content) + strlen($chunk) > TransportResponse::MAX_BODY_BYTES) {
                    $tooLarge = true;
                    return 0;
                }
                $content .= $chunk;
                return strlen($chunk);
            },
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => $timeoutMs,
            // Without it, a build using the system resolver ignores timeouts under one second.
            CURLOPT_NOSIGNAL => true,
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders): int {
                $trimmed = trim($line);
                if (str_starts_with($trimmed, 'HTTP/')) {
                    $responseHeaders = [];
                } elseif (($colon = strpos($trimmed, ':')) !== false) {
                    $name = strtolower(substr($trimmed, 0, $colon));
                    $value = trim(substr($trimmed, $colon + 1));
                    $responseHeaders[$name] = isset($responseHeaders[$name]) ? "{$responseHeaders[$name]}, {$value}" : $value;
                }
                return strlen($line);
            },
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($handle, $options);

        if (curl_exec($handle) === false) {
            if ($tooLarge) {
                throw new TransportException(
                    'The answer is larger than ' . TransportResponse::MAX_BODY_BYTES . ' bytes',
                    tooLarge: true,
                    status: (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
                );
            }
            throw new TransportException(curl_error($handle), curl_errno($handle) === CURLE_OPERATION_TIMEDOUT);
        }
        /** @var array<string, string> $responseHeaders */
        return new TransportResponse((int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), $responseHeaders, $content);
    }
}
