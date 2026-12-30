<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class EmbeddedResource extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ContentBlock
{
    public const DEFINITION = 'EmbeddedResource';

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
     * @return \Pressylo\Library\McpSchema\Record\BlobResourceContents|\Pressylo\Library\McpSchema\Record\TextResourceContents
     */
    public function getResource()
    {
        /** @var \Pressylo\Library\McpSchema\Record\BlobResourceContents|\Pressylo\Library\McpSchema\Record\TextResourceContents $value */
        $value = $this->declaredValue('resource');

        return $value;
    }

    /**
     * @return 'resource'
     */
    public function getType(): string
    {
        /** @var 'resource' $value */
        $value = $this->declaredValue('type');

        return $value;
    }
}
