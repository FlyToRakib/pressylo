<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Tool extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'Tool';

    /**
     * @return \Pressylo\Library\McpSchema\Record\MetaObject|\stdClass|null
     */
    public function getMeta()
    {
        /** @var \Pressylo\Library\McpSchema\Record\MetaObject|\stdClass|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\ToolAnnotations|null
     */
    public function getAnnotations(): ?\Pressylo\Library\McpSchema\Record\ToolAnnotations
    {
        /** @var \Pressylo\Library\McpSchema\Record\ToolAnnotations|null $value */
        $value = $this->declaredValue('annotations');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getDescription(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('description');

        return $value;
    }

    /**
     * Declared in: 2025-11-25.
     *
     * @return \Pressylo\Library\McpSchema\Record\ToolExecution|null
     */
    public function getExecution(): ?\Pressylo\Library\McpSchema\Record\ToolExecution
    {
        /** @var \Pressylo\Library\McpSchema\Record\ToolExecution|null $value */
        $value = $this->declaredValue('execution');

        return $value;
    }

    /**
     * @return array<int, \Pressylo\Library\McpSchema\Record\Icon>|null
     */
    public function getIcons(): ?array
    {
        /** @var array<int, \Pressylo\Library\McpSchema\Record\Icon>|null $value */
        $value = $this->declaredValue('icons');

        return $value;
    }

    /**
     * @return \stdClass
     */
    public function getInputSchema(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('inputSchema');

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
     * @return \stdClass|null
     */
    public function getOutputSchema(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('outputSchema');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getTitle(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('title');

        return $value;
    }
}
