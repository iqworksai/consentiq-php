<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** An RFC 9457 problem details body. Its HTTP status always matches errorCode. */
final readonly class Problem
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['detail', 'error', 'errorCode', 'status', 'success', 'title', 'type'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['detail', 'error', 'errorCode', 'status', 'success', 'title', 'type'];

    /**
     * @param string $detail What went wrong, in a sentence.
     * @param string $error The same text as detail, kept for clients that read it, or an ErrorReason.
     * @param string $errorCode A stable code to branch on.
     * @param int $status The HTTP status code.
     * @param string $title The HTTP status phrase, for example Not Found.
     * @param string|null $field The request field at fault, when there is one.
     */
    public function __construct(
        public string $detail,
        public string $error,
        public string $errorCode,
        public int $status,
        public bool $success,
        public string $title,
        public string $type,
        public ?string $code = null,
        public ?string $field = null,
    ) {
    }

    /**
     * Decodes a JSON object. Unlike json_decode(..., true), an empty {} in an untyped field stays an object, so it is sent back as {}.
     *
     * @throws \JsonException when the text is not JSON
     * @throws \InvalidArgumentException when it is not an object or a required field is missing
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        if (!$data instanceof \stdClass) {
            throw new \InvalidArgumentException('Problem expects a JSON object');
        }
        return self::fromArray(get_object_vars($data));
    }

    /**
     * @param array<string, mixed> $data A decoded JSON object.
     * @throws \InvalidArgumentException when a required field is missing
     */
    public static function fromArray(array $data): self
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            if (!array_key_exists($key, $data)) {
                throw new \InvalidArgumentException('Problem needs the field ' . $key);
            }
        }
        return new self(
            detail: $data['detail'],
            error: $data['error'],
            errorCode: $data['errorCode'],
            status: $data['status'],
            success: $data['success'],
            title: $data['title'],
            type: $data['type'],
            code: $data['code'] ?? null,
            field: $data['field'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'detail' => $this->detail,
            'error' => $this->error,
            'errorCode' => $this->errorCode,
            'status' => $this->status,
            'success' => $this->success,
            'title' => $this->title,
            'type' => $this->type,
        ];
        if ($this->code !== null) {
            $out['code'] = $this->code;
        }
        if ($this->field !== null) {
            $out['field'] = $this->field;
        }
        return $out;
    }
}
