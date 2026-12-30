<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical record available in: 2026-07-28.
 *
 * The same short name is also used by \Pressylo\Library\McpSchema\Contract\ClientNotification,
 * a canonical union construction root available in: 2025-11-25.
 */
final class ClientNotification extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'ClientNotification';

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
