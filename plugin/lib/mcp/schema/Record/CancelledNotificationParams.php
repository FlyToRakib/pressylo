<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CancelledNotificationParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'CancelledNotificationParams';

    /**
     * @return \Pressylo\Library\McpSchema\Record\NotificationMetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \Pressylo\Library\McpSchema\Record\NotificationMetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getReason(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('reason');

        return $value;
    }

    /**
     * @return float|int|null|string
     */
    public function getRequestId()
    {
        /** @var float|int|null|string $value */
        $value = $this->declaredValue('requestId');

        return $value;
    }
}
