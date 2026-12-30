<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class InitializeRequestParams extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'InitializeRequestParams';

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
     * @return \Pressylo\Library\McpSchema\Record\ClientCapabilities
     */
    public function getCapabilities(): \Pressylo\Library\McpSchema\Record\ClientCapabilities
    {
        /** @var \Pressylo\Library\McpSchema\Record\ClientCapabilities $value */
        $value = $this->declaredValue('capabilities');

        return $value;
    }

    /**
     * @return \Pressylo\Library\McpSchema\Record\Implementation
     */
    public function getClientInfo(): \Pressylo\Library\McpSchema\Record\Implementation
    {
        /** @var \Pressylo\Library\McpSchema\Record\Implementation $value */
        $value = $this->declaredValue('clientInfo');

        return $value;
    }

    /**
     * @return string
     */
    public function getProtocolVersion(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('protocolVersion');

        return $value;
    }
}
