<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** One endpoint of the ConsentIQ server API. */
final readonly class Operation
{
    /**
     * @param string $path With {name} placeholders for its path parameters.
     * @param list<string> $pathParams
     * @param list<string> $queryParams
     * @param bool $idempotent True when the operation takes an Idempotency-Key header.
     * @param string|null $auth bearer for a property API key, signature for a body signed with the endpoint's secret.
     * @param list<int> $successStatuses
     * @param list<string> $errorCodes
     */
    public function __construct(
        public string $operationId,
        public string $method,
        public string $path,
        public array $pathParams,
        public array $queryParams,
        public bool $idempotent,
        public ?string $auth,
        public ?string $requestBody,
        public ?string $response,
        public array $successStatuses,
        public array $errorCodes,
    ) {
    }

    /**
     * The path with each parameter percent-encoded as one path segment.
     * @param array<string, string> $params
     * @throws \InvalidArgumentException when one is missing, empty, blank, "." or ".."
     */
    public function buildPath(array $params): string
    {
        $path = $this->path;
        foreach ($this->pathParams as $name) {
            if (!isset($params[$name]) || trim((string) $params[$name]) === '' || in_array((string) $params[$name], ['.', '..'], true)) {
                throw new \InvalidArgumentException(sprintf('%s needs the path parameter %s', $this->operationId, $name));
            }
            $path = str_replace('{' . $name . '}', rawurlencode((string) $params[$name]), $path);
        }
        return $path;
    }
}
