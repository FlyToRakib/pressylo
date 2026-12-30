<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ListRootsResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientResult, \Pressylo\Library\McpSchema\Contract\InputResponse
{
    public const DEFINITION = 'ListRootsResult';

    /**
     * Declared in: 2025-11-25.
     *
     * @return \stdClass|null
     */
    public function getMeta(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return array<int, \Pressylo\Library\McpSchema\Record\Root>
     */
    public function getRoots(): array
    {
        /** @var array<int, \Pressylo\Library\McpSchema\Record\Root> $value */
        $value = $this->declaredValue('roots');

        return $value;
    }
}
