<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TaskStatusNotification extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientNotification, \Pressylo\Library\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'TaskStatusNotification';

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
     * @return 'notifications/tasks/status'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/tasks/status' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\TaskStatusNotificationParams
     */
    public function getParams(): \Pressylo\Library\McpSchema\Record\TaskStatusNotificationParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\TaskStatusNotificationParams $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
