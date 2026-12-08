<?php
namespace RobustTools\Resala\Response;

use Psr\Http\Message\ResponseInterface;
use RobustTools\Resala\Contracts\SMSDriverResponseInterface;

/**
 * BrandEncode answers HTTP 200 "OK" for rejected messages too and puts the real
 * result in a JSON body, e.g.:
 *   {"code":"0","message":"success","smsid":"..."}
 *   {"code":"-1","message":"Invalid Credentials","smsid":"..."}
 * Success is therefore decided by the body's code, not by the HTTP status line.
 */
final class BrandEncodeResponse implements SMSDriverResponseInterface
{
    private const SUCCESS_CODE = '0';

    private const MAX_BODY_LENGTH = 255;

    private int $statusCode;

    private string $reasonPhrase;

    private string $rawBody;

    /**
     * @var array|null
     */
    private $json;

    /**
     * @param  ResponseInterface $response
     */
    public function __construct(ResponseInterface $response)
    {
        $this->statusCode = $response->getStatusCode();
        $this->reasonPhrase = $response->getReasonPhrase();
        $this->rawBody = (string) $response->getBody();

        $decoded = json_decode($this->rawBody, true);
        $this->json = is_array($decoded) ? $decoded : null;
    }

    /**
     * @inheritDoc
     */
    public function success(): bool
    {
        return $this->statusCode >= 200
            && $this->statusCode < 300
            && $this->json !== null
            && isset($this->json['code'])
            && (string) $this->json['code'] === self::SUCCESS_CODE;
    }

    /**
     * @inheritDoc
     */
    public function body(): string
    {
        if ($this->json !== null && isset($this->json['message'])) {
            $body = (string) $this->json['message'];

            if (isset($this->json['code']) && !$this->success()) {
                $body .= ' (code ' . $this->json['code'] . ')';
            }

            return $this->truncate($body);
        }

        $body = trim($this->statusCode . ' ' . $this->reasonPhrase);

        if ($this->rawBody !== '') {
            $body .= ': ' . $this->rawBody;
        }

        return $this->truncate($body);
    }

    private function truncate(string $value): string
    {
        return mb_strlen($value) > self::MAX_BODY_LENGTH
            ? mb_substr($value, 0, self::MAX_BODY_LENGTH - 3) . '...'
            : $value;
    }
}
