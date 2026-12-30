<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JSONRPCResultResponse extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\JSONRPCMessage, \Pressylo\Library\McpSchema\Contract\JSONRPCResponse
{
    public const DEFINITION = 'JSONRPCResultResponse';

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
     * @return \Pressylo\Library\McpSchema\Record\Result
     */
    public function getResult(): \Pressylo\Library\McpSchema\Record\Result
    {
        /** @var \Pressylo\Library\McpSchema\Record\Result $value */
        $value = $this->declaredValue('result');

        return $value;
    }
}
