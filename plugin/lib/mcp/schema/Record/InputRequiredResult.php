<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class InputRequiredResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'InputRequiredResult';

    /**
     * @return \Pressylo\Library\McpSchema\Record\ResultMetaObject|null
     */
    public function getMeta(): ?\Pressylo\Library\McpSchema\Record\ResultMetaObject
    {
        /** @var \Pressylo\Library\McpSchema\Record\ResultMetaObject|null $value */
        $value = $this->declaredValue('_meta');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\InputRequests|null
     */
    public function getInputRequests(): ?\Pressylo\Library\McpSchema\Record\InputRequests
    {
        /** @var \Pressylo\Library\McpSchema\Record\InputRequests|null $value */
        $value = $this->declaredValue('inputRequests');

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

    /**
     * @return string
     */
    public function getResultType(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('resultType');

        return $value;
    }
}
