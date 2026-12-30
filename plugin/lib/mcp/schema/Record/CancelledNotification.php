<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CancelledNotification extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientNotification, \Pressylo\Library\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'CancelledNotification';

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
     * @return 'notifications/cancelled'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/cancelled' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\CancelledNotificationParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\CancelledNotificationParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\CancelledNotificationParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
