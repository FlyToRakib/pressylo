<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CompleteRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'CompleteRequestParams';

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
     * @return \stdClass
     */
    public function getArgument(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('argument');

        return $value;
    }

    /**
     * @return \stdClass|null
     */
    public function getContext(): ?\stdClass
    {
        /** @var \stdClass|null $value */
        $value = $this->declaredValue('context');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\PromptReference|\Pressylo\Library\McpSchema\Record\ResourceTemplateReference
     */
    public function getRef()
    {
        /** @var \Pressylo\Library\McpSchema\Record\PromptReference|\Pressylo\Library\McpSchema\Record\ResourceTemplateReference $value */
        $value = $this->declaredValue('ref');

        return $value;
    }
}
