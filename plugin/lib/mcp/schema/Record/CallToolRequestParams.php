<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CallToolRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'CallToolRequestParams';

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
     * @return \stdClass|null
     */
    public function getArguments(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('arguments');

        return $value;
    }

    /**
     * Declared in: 2026-07-28.
     *
     * @return \Pressylo\Library\McpSchema\Record\InputResponses|null
     */
    public function getInputResponses(): ?\Pressylo\Library\McpSchema\Record\InputResponses
    {
        /** @var \Pressylo\Library\McpSchema\Record\InputResponses|null $value */
        $value = $this->declaredValue('inputResponses');

        return $value;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('name');

        return $value;
    }

    /**
     * Declared in: 2026-07-28.
     *
     * @return null|string
     */
    public function getRequestState(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('requestState');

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
