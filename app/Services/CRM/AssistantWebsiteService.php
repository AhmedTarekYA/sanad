<?php

namespace App\Services\CRM;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AssistantWebsiteService
{
    public function read(string $url): string
    {
        for ($redirect = 0; $redirect <= 2; $redirect++) {
            $host = parse_url($url, PHP_URL_HOST);
            $scheme = parse_url($url, PHP_URL_SCHEME);
            $port = parse_url($url, PHP_URL_PORT);
            if (! is_string($host) || ! in_array($scheme, ['https', 'http'], true)
                || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null
                || ($port !== null && $port !== ($scheme === 'https' ? 443 : 80))) {
                throw new RuntimeException('Invalid website URL.');
            }
            $addresses = $this->addresses($host);
            if ($addresses === []) {
                throw new RuntimeException('Website has no public address.');
            }
            foreach ($addresses as $address) {
                if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new RuntimeException('Website address is not public.');
                }
            }
            $response = Http::connectTimeout(2)->timeout(5)->withoutRedirecting()
                ->withOptions([
                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => [$host.':'.($scheme === 'https' ? 443 : 80).':'.$addresses[0]]],
                    'progress' => static function (int $total, int $downloaded): void {
                        if ($total > 1048576 || $downloaded > 1048576) {
                            throw new RuntimeException('Website is too large.');
                        }
                    },
                ])->get($url);
            if ($response->redirect()) {
                $location = $response->header('Location');
                if ($location === '') {
                    break;
                }
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($location));

                continue;
            }
            $response->throw();
            if (! $response->successful() || strlen($response->body()) > 1048576) {
                break;
            }
            $type = strtolower($response->header('Content-Type'));
            if (str_contains($type, 'text/plain')) {
                return mb_substr($response->body(), 0, 20000);
            }
            if (! str_contains($type, 'text/html') && ! str_contains($type, 'application/xhtml+xml')) {
                break;
            }
            $document = new DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                $document->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $xpath = new DOMXPath($document);
                foreach ($xpath->query('//script|//style|//noscript|//svg|//template') as $node) {
                    $node->parentNode->removeChild($node);
                }

                return mb_substr(trim(preg_replace('/\s+/u', ' ', $document->textContent) ?? ''), 0, 20000);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }

        throw new RuntimeException('Website content unavailable.');
    }

    /** @return array<int, string> */
    protected function addresses(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }
}
