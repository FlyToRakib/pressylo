<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PromptListChangedNotification extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerNotification
{
    public const DEFINITION = 'PromptListChangedNotification';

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
     * @return 'notifications/prompts/list_changed'
     */
    public function getMethod(): string
    {
        /** @var 'notifications/prompts/list_changed' $value */
        $value = $this->declaredValue('method');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\NotificationParams|null
     */
    public function getParams(): ?\Pressylo\Library\McpSchema\Record\NotificationParams
    {
        /** @var \Pressylo\Library\McpSchema\Record\NotificationParams|null $value */
        $value = $this->declaredValue('params');

        return $value;
    }
}
