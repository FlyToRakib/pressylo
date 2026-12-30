<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JSONRPCErrorResponse extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\JSONRPCMessage, \Pressylo\Library\McpSchema\Contract\JSONRPCResponse
{
    public const DEFINITION = 'JSONRPCErrorResponse';

    /**
     * @return \Pressylo\Library\McpSchema\Record\Error
     */
    public function getError(): \Pressylo\Library\McpSchema\Record\Error
    {
        /** @var \Pressylo\Library\McpSchema\Record\Error $value */
        $value = $this->declaredValue('error');

        return $value;
    }

    /**
     * @return float|int|null|string
     */
    public function getId()
    {
        /** @var float|int|null|string $value */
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
}
