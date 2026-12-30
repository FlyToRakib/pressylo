<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class InputResponseRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'InputResponseRequestParams';

    /**
     * @return \Pressylo\Library\McpSchema\Record\RequestMetaObject
     */
    public function getMeta(): \Pressylo\Library\McpSchema\Record\RequestMetaObject
    {
        /** @var \Pressylo\Library\McpSchema\Record\RequestMetaObject $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\InputResponses|null
     */
    public function getInputResponses(): ?\Pressylo\Library\McpSchema\Record\InputResponses
    {
        /** @var \Pressylo\Library\McpSchema\Record\InputResponses|null $value */
        $value = $this->declaredValue('inputResponses');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getRequestState(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('requestState');

        return $value;
    }
}
