<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ResultMetaObject extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'ResultMetaObject';

    /**
     * @return \Pressylo\Library\McpSchema\Record\Implementation|null
     */
    public function getIoModelcontextprotocolServerInfo(): ?\Pressylo\Library\McpSchema\Record\Implementation
    {
        /** @var \Pressylo\Library\McpSchema\Record\Implementation|null $value */
        $value = $this->declaredValue('io.modelcontextprotocol/serverInfo');

        return $value;
    }
}
