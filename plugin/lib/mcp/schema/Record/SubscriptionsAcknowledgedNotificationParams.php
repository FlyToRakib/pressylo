<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SubscriptionsAcknowledgedNotificationParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'SubscriptionsAcknowledgedNotificationParams';

    /**
     * @return \Pressylo\Library\McpSchema\Record\NotificationMetaObject|null
     */
    public function getMeta(): ?\Pressylo\Library\McpSchema\Record\NotificationMetaObject
    {
        /** @var \Pressylo\Library\McpSchema\Record\NotificationMetaObject|null $value */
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
