<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CreateMessageResult extends \Pressylo\Library\McpSchema\Record implements \Pressylo\Library\McpSchema\Contract\ClientResult, \Pressylo\Library\McpSchema\Contract\InputResponse
{
    public const DEFINITION = 'CreateMessageResult';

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
     * @return \Pressylo\Library\McpSchema\Record\AudioContent|\Pressylo\Library\McpSchema\Record\ImageContent|\Pressylo\Library\McpSchema\Record\TextContent|\Pressylo\Library\McpSchema\Record\ToolResultContent|\Pressylo\Library\McpSchema\Record\ToolUseContent|array<int, \Pressylo\Library\McpSchema\Contract\SamplingMessageContentBlock>
     */
    public function getContent()
    {
        /** @var \Pressylo\Library\McpSchema\Record\AudioContent|\Pressylo\Library\McpSchema\Record\ImageContent|\Pressylo\Library\McpSchema\Record\TextContent|\Pressylo\Library\McpSchema\Record\ToolResultContent|\Pressylo\Library\McpSchema\Record\ToolUseContent|array<int, \Pressylo\Library\McpSchema\Contract\SamplingMessageContentBlock> $value */
        $value = $this->declaredValue('content');

        return $value;
    }

    /**
     * @return string
     */
    public function getModel(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('model');

        return $value;
    }

    /**
     * @return 'assistant'|'user'
     */
    public function getRole(): string
    {
        /** @var 'assistant'|'user' $value */
        $value = $this->declaredValue('role');

        return $value;
    }

    /**
     * @return null|string
     */
    public function getStopReason(): ?string
    {
        /** @var null|string $value */
        $value = $this->declaredValue('stopReason');

        return $value;
    }
}
