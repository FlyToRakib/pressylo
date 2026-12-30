<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GetPromptRequest extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientRequest
{
    public const DEFINITION = 'GetPromptRequest';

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
     * @return 'prompts/get'
     */
    public function getMethod(): string
    {
        /** @var 'prompts/get' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\GetPromptRequestParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\GetPromptRequestParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\GetPromptRequestParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
