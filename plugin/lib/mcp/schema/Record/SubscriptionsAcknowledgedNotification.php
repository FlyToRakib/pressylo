<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SubscriptionsAcknowledgedNotification extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'SubscriptionsAcknowledgedNotification';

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
     * @return 'notifications/subscriptions/acknowledged'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/subscriptions/acknowledged' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\SubscriptionsAcknowledgedNotificationParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\SubscriptionsAcknowledgedNotificationParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\SubscriptionsAcknowledgedNotificationParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
