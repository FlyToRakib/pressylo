<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SubscriptionsListenResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'SubscriptionsListenResult';

    /**
     * @return \Pressylo\Library\McpSchema\Record\SubscriptionsListenResultMetaObject
     */
    public function getMeta(): \Pressylo\Library\McpSchema\Record\SubscriptionsListenResultMetaObject
    {
        /** @var \Pressylo\Library\McpSchema\Record\SubscriptionsListenResultMetaObject $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return string
     */
    public function getResultType(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('resultType');

        return $value;
    }
}
