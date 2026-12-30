<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LoggingMessageNotification extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'LoggingMessageNotification';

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
     * @return 'notifications/message'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/message' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\LoggingMessageNotificationParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\LoggingMessageNotificationParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\LoggingMessageNotificationParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
