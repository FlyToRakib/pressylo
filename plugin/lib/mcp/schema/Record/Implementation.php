<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Implementation extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'Implementation';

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
     * @return array<int, \Pressylo\Library\McpSchema\Record\Icon>|null
     */
    public function getIcons(): ?array
    {
        /** @var array<int, \Pressylo\Library\McpSchema\Record\Icon>|null $value */
        $value = $this->declaredValue('icons');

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
     * @return null|string
     */
    public function getTitle(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('title');

        return $value;
    }

    /**
     * @return string
     */
    public function getVersion(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('version');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getWebsiteUrl(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('websiteUrl');

        return $value;
    }
}
