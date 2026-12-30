<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PaginatedRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'PaginatedRequestParams';

    /**
     * @return \Pressylo\Library\McpSchema\Record\RequestMetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \Pressylo\Library\McpSchema\Record\RequestMetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getCursor(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('cursor');

        return $value;
    }
}
