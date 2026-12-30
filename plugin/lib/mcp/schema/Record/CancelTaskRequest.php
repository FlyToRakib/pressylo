<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CancelTaskRequest extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientRequest, \Pressylo\Library\McpSchema\Contract\ServerRequest
{
    public const DEFINITION = 'CancelTaskRequest';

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
     * @return 'tasks/cancel'
     */
    public function getMethod(): string
    {
        /** @var 'tasks/cancel' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \stdClass
     */
    public function getParams(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
