<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ToolUseContent extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\SamplingMessageContentBlock
{
    public const DEFINITION = 'ToolUseContent';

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
     * @return string
     */
    public function getId(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('id');

        return $value;
    }

    /**
     * @return \stdClass
     */
    public function getInput(): \stdClass
    {
        /** @var \stdClass $value */
        $value = $this->declaredValue('input');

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
     * @return 'tool_use'
     */
    public function getType(): string
    {
        /** @var 'tool_use' $value */
        $value = $this->declaredValue('type');

        return $value;
    }
}
