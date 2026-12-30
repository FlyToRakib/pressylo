<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ListRootsRequest extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\InputRequest, \Pressylo\Library\McpSchema\Contract\ServerRequest
{
    public const DEFINITION = 'ListRootsRequest';

    /**
     * Declared in: 2025-11-25.
     *
     * @return float|int|null|string
     */
    public function getId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('id');

        return $value;
    }

    /**
     * Declared in: 2025-11-25.
     *
     * @return '2.0'|null
     */
    public function getJsonrpc(): ?string
    {
        /** @var '2.0'|null $value */
        $value = $this->declaredValue('jsonrpc');

        return $value;
    }

    /**
     * @return 'roots/list'
     */
    public function getMethod(): string
    {
        /** @var 'roots/list' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\RequestParams|\stdClass|null
     */
    public function getParams()
    {
        /** @var \Pressylo\Library\McpSchema\Record\RequestParams|\stdClass|null $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
