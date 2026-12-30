<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Record;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical record available in: 2026-07-28.
 *
 * The same short name is also used by \Pressylo\Library\McpSchema\Contract\ClientResult,
 * a canonical union construction root available in: 2025-11-25.
 */
final class ClientResult extends \Pressylo\Library\McpSchema\Record
{
    public const DEFINITION = 'ClientResult';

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
     * @return string
     */
    public function getResultType(): string
    {
        /** @var string $value */
        $value = $this->declaredValue('resultType');

        return $value;
    }
}
