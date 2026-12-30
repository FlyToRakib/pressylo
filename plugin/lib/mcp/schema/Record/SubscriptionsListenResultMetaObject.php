<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SubscriptionsListenResultMetaObject extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'SubscriptionsListenResultMetaObject';

    /**
     * @return \Pressylo\Library\McpSchema\Record\Implementation|null
     */
    public function getIoModelcontextprotocolServerInfo(): ?\Pressylo\Library\McpSchema\Record\Implementation
    {
        /** @var \Pressylo\Library\McpSchema\Record\Implementation|null $value */
        $value = $this->declaredValue('io.modelcontextprotocol/serverInfo');

        return $value;
    }

    /**
     * @return float|int|string
     */
    public function getIoModelcontextprotocolSubscriptionId()
    {
        /** @var float|int|string $value */
        $value = $this->declaredValue('io.modelcontextprotocol/subscriptionId');

        return $value;
    }
}
