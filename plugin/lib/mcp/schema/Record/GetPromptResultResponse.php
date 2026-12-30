<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GetPromptResultResponse extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'GetPromptResultResponse';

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
     * @return \Pressylo\Library\McpSchema\Record\GetPromptResult|\Pressylo\Library\McpSchema\Record\InputRequiredResult
     */
    public function getResult()
    {
        /** @var \Pressylo\Library\McpSchema\Record\GetPromptResult|\Pressylo\Library\McpSchema\Record\InputRequiredResult $value */
        $value = $this->declaredValue('result');

        return $value;
    }
}
