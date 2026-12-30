<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SubscriptionsListenRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'SubscriptionsListenRequestParams';

    /**
     * @return \Pressylo\Library\McpSchema\Record\RequestMetaObject
     */
    public function getMeta(): \Pressylo\Library\McpSchema\Record\RequestMetaObject
    {
        /** @var \Pressylo\Library\McpSchema\Record\RequestMetaObject $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\SubscriptionFilter
     */
    public function getNotifications(): \Pressylo\Library\McpSchema\Record\SubscriptionFilter
    {
        /** @var \Pressylo\Library\McpSchema\Record\SubscriptionFilter $value */
        $value = $this->declaredValue('notifications');

        return $value;
    }
}
