<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CreateTaskResult extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'CreateTaskResult';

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
     * @return \Pressylo\Library\McpSchema\Record\Task
     */
    public function getTask(): \Pressylo\Library\McpSchema\Record\Task
    {
        /** @var \Pressylo\Library\McpSchema\Record\Task $value */
        $value = $this->declaredValue('task');

        return $value;
    }
}
