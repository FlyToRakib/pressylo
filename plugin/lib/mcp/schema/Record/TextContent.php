<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TextContent extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ContentBlock, \Pressylo\Library\McpSchema\Contract\SamplingMessageContentBlock
{
    public const DEFINITION = 'TextContent';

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
     * @return \Pressylo\Library\McpSchema\Record\Annotations|null
     */
    public function getAnnotations(): ?\Pressylo\Library\McpSchema\Record\Annotations
    {
        /** @var \Pressylo\Library\McpSchema\Record\Annotations|null $value */
        $value = $this->declaredValue('annotations');

        return $value;
    }

    /**
     * @return string
     */
    public function getText(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('text');

        return $value;
    }

    /**
     * @return 'text'
     */
    public function getType(): string
    {
        /** @var 'text' $value */
        $value = $this->declaredValue('type');

        return $value;
    }
}
