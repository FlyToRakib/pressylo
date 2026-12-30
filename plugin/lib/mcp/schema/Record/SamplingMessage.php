<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SamplingMessage extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'SamplingMessage';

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
     * @return 'assistant'|'user'
     */
    public function getRole(): string
    {
        /** @var 'assistant'|'user' $value */
        $value = $this->declaredValue('role');

        return $value;
    }
}
