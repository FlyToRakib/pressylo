<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CallToolRequest extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientRequest
{
    public const DEFINITION = 'CallToolRequest';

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
     * @return 'tools/call'
     */
    public function getMethod(): string
    {
        /** @var 'tools/call' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\CallToolRequestParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\CallToolRequestParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\CallToolRequestParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
