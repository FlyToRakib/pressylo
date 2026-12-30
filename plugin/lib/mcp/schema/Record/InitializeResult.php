<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class InitializeResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ServerResult
{
    public const DEFINITION = 'InitializeResult';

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
     * @return \Pressylo\Library\McpSchema\Record\ServerCapabilities
     */
    public function getCapabilities(): \Pressylo\Library\McpSchema\Record\ServerCapabilities
    {
        /** @var \Pressylo\Library\McpSchema\Record\ServerCapabilities $value */
        $value = $this->declaredValue('capabilities');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getInstructions(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('instructions');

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

    /**
     * @return \Pressylo\Library\McpSchema\Record\Implementation
     */
    public function getServerInfo(): \Pressylo\Library\McpSchema\Record\Implementation
    {
        /** @var \Pressylo\Library\McpSchema\Record\Implementation $value */
        $value = $this->declaredValue('serverInfo');

        return $value;
    }
}
