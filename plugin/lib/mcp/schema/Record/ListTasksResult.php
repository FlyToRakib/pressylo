<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ListTasksResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientResult, \Pressylo\Library\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'ListTasksResult';

    /**
     * @return \stdClass|null
     */
    public function getMeta(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getNextCursor(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('nextCursor');

        return $value;
    }

    /**
     * @return array<int, \Pressylo\Library\McpSchema\Record\Task>
     */
    public function getTasks(): array
    {
        /** @var array<int, \Pressylo\Library\McpSchema\Record\Task> $value */
        $value = $this->declaredValue('tasks');

        return $value;
    }
}
