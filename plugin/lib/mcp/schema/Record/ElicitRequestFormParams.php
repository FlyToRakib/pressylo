<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ElicitRequestFormParams extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ElicitRequestParams
{
    public const DEFINITION = 'ElicitRequestFormParams';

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
     * @return string
     */
    public function getMessage(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('message');

        return $value;
    }

    /**
     * @return 'form'|null
     */
    public function getMode(): ?string
    {
        /** @var 'form'|null $value */
        $value = $this->declaredValue('mode');

        return $value;
    }

    /**
     * @return \stdClass
     */
    public function getRequestedSchema(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('requestedSchema');

        return $value;
    }

    /**
     * Declared in: 2025-11-25.
     *
     * @return \Pressylo\Library\McpSchema\Record\TaskMetadata|null
     */
    public function getTask(): ?\Pressylo\Library\McpSchema\Record\TaskMetadata
    {
        /** @var \Pressylo\Library\McpSchema\Record\TaskMetadata|null $value */
        $value = $this->declaredValue('task');

        return $value;
    }
}
