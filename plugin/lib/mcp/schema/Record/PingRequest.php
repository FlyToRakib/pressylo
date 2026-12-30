<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PingRequest extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientRequest, \Pressylo\Library\McpSchema\Contract\ServerRequest
{
    public const DEFINITION = 'PingRequest';

    /**
     * @return float|int|string
     */
    public function getId()
    {
        /** @var float|int|string $value */
        $value = $this->declaredValue('id');

        return $value;
    }

    /**
     * @return '2.0'
     */
    public function getJsonrpc(): string
    {
        /** @var '2.0' $value */
        $value = $this->declaredValue('jsonrpc');

        return $value;
    }

    /**
     * @return 'ping'
     */
    public function getMethod(): string
    {
        /** @var 'ping' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\RequestParams|null
     */
    public function getParams(): ?\Pressylo\Library\McpSchema\Record\RequestParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\RequestParams|null $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
