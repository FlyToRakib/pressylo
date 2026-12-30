<?php

/**
 * This file is generated. Do not edit it directly.
 */

declare(strict_types=1);

namespace Pressylo\Library\McpSchema\Internal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TypeRegistry
{
    /**
     * @return array<class-string, array{definition: string, versions: array<int, string>}>
     */
    public static function records(): array
    {
        return [
            'Pressylo\\Library\\McpSchema\\Record\\Annotations' => [
                'definition' => 'Annotations',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\AudioContent' => [
                'definition' => 'AudioContent',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\BaseMetadata' => [
                'definition' => 'BaseMetadata',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\BlobResourceContents' => [
                'definition' => 'BlobResourceContents',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\BooleanSchema' => [
                'definition' => 'BooleanSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CacheableResult' => [
                'definition' => 'CacheableResult',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CallToolRequest' => [
                'definition' => 'CallToolRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CallToolRequestParams' => [
                'definition' => 'CallToolRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CallToolResult' => [
                'definition' => 'CallToolResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CallToolResultResponse' => [
                'definition' => 'CallToolResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CancelledNotification' => [
                'definition' => 'CancelledNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CancelledNotificationParams' => [
                'definition' => 'CancelledNotificationParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CancelTaskRequest' => [
                'definition' => 'CancelTaskRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CancelTaskResult' => [
                'definition' => 'CancelTaskResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ClientCapabilities' => [
                'definition' => 'ClientCapabilities',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ClientNotification' => [
                'definition' => 'ClientNotification',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ClientResult' => [
                'definition' => 'ClientResult',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CompleteRequest' => [
                'definition' => 'CompleteRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CompleteRequestParams' => [
                'definition' => 'CompleteRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CompleteResult' => [
                'definition' => 'CompleteResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CompleteResultResponse' => [
                'definition' => 'CompleteResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CreateMessageRequest' => [
                'definition' => 'CreateMessageRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CreateMessageRequestParams' => [
                'definition' => 'CreateMessageRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CreateMessageResult' => [
                'definition' => 'CreateMessageResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\CreateTaskResult' => [
                'definition' => 'CreateTaskResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\DiscoverRequest' => [
                'definition' => 'DiscoverRequest',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\DiscoverResult' => [
                'definition' => 'DiscoverResult',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\DiscoverResultResponse' => [
                'definition' => 'DiscoverResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ElicitationCompleteNotification' => [
                'definition' => 'ElicitationCompleteNotification',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ElicitRequest' => [
                'definition' => 'ElicitRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ElicitRequestFormParams' => [
                'definition' => 'ElicitRequestFormParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ElicitRequestURLParams' => [
                'definition' => 'ElicitRequestURLParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ElicitResult' => [
                'definition' => 'ElicitResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\EmbeddedResource' => [
                'definition' => 'EmbeddedResource',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\EmptyResult' => [
                'definition' => 'EmptyResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Error' => [
                'definition' => 'Error',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetPromptRequest' => [
                'definition' => 'GetPromptRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetPromptRequestParams' => [
                'definition' => 'GetPromptRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetPromptResult' => [
                'definition' => 'GetPromptResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetPromptResultResponse' => [
                'definition' => 'GetPromptResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetTaskPayloadRequest' => [
                'definition' => 'GetTaskPayloadRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetTaskPayloadResult' => [
                'definition' => 'GetTaskPayloadResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetTaskRequest' => [
                'definition' => 'GetTaskRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\GetTaskResult' => [
                'definition' => 'GetTaskResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\HeaderMismatchError' => [
                'definition' => 'HeaderMismatchError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Icon' => [
                'definition' => 'Icon',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Icons' => [
                'definition' => 'Icons',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ImageContent' => [
                'definition' => 'ImageContent',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Implementation' => [
                'definition' => 'Implementation',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InitializedNotification' => [
                'definition' => 'InitializedNotification',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InitializeRequest' => [
                'definition' => 'InitializeRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InitializeRequestParams' => [
                'definition' => 'InitializeRequestParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InitializeResult' => [
                'definition' => 'InitializeResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InputRequests' => [
                'definition' => 'InputRequests',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InputRequiredResult' => [
                'definition' => 'InputRequiredResult',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InputResponseRequestParams' => [
                'definition' => 'InputResponseRequestParams',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InputResponses' => [
                'definition' => 'InputResponses',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InternalError' => [
                'definition' => 'InternalError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InvalidParamsError' => [
                'definition' => 'InvalidParamsError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\InvalidRequestError' => [
                'definition' => 'InvalidRequestError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\JSONObject' => [
                'definition' => 'JSONObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\JSONRPCErrorResponse' => [
                'definition' => 'JSONRPCErrorResponse',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\JSONRPCNotification' => [
                'definition' => 'JSONRPCNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\JSONRPCRequest' => [
                'definition' => 'JSONRPCRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\JSONRPCResultResponse' => [
                'definition' => 'JSONRPCResultResponse',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\LegacyTitledEnumSchema' => [
                'definition' => 'LegacyTitledEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListPromptsRequest' => [
                'definition' => 'ListPromptsRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListPromptsResult' => [
                'definition' => 'ListPromptsResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListPromptsResultResponse' => [
                'definition' => 'ListPromptsResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourcesRequest' => [
                'definition' => 'ListResourcesRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourcesResult' => [
                'definition' => 'ListResourcesResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourcesResultResponse' => [
                'definition' => 'ListResourcesResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourceTemplatesRequest' => [
                'definition' => 'ListResourceTemplatesRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourceTemplatesResult' => [
                'definition' => 'ListResourceTemplatesResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListResourceTemplatesResultResponse' => [
                'definition' => 'ListResourceTemplatesResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListRootsRequest' => [
                'definition' => 'ListRootsRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListRootsResult' => [
                'definition' => 'ListRootsResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListTasksRequest' => [
                'definition' => 'ListTasksRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListTasksResult' => [
                'definition' => 'ListTasksResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListToolsRequest' => [
                'definition' => 'ListToolsRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListToolsResult' => [
                'definition' => 'ListToolsResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ListToolsResultResponse' => [
                'definition' => 'ListToolsResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\LoggingMessageNotification' => [
                'definition' => 'LoggingMessageNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\LoggingMessageNotificationParams' => [
                'definition' => 'LoggingMessageNotificationParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\MetaObject' => [
                'definition' => 'MetaObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\MethodNotFoundError' => [
                'definition' => 'MethodNotFoundError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\MissingRequiredClientCapabilityError' => [
                'definition' => 'MissingRequiredClientCapabilityError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ModelHint' => [
                'definition' => 'ModelHint',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ModelPreferences' => [
                'definition' => 'ModelPreferences',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Notification' => [
                'definition' => 'Notification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\NotificationMetaObject' => [
                'definition' => 'NotificationMetaObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\NotificationParams' => [
                'definition' => 'NotificationParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\NumberSchema' => [
                'definition' => 'NumberSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PaginatedRequest' => [
                'definition' => 'PaginatedRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PaginatedRequestParams' => [
                'definition' => 'PaginatedRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PaginatedResult' => [
                'definition' => 'PaginatedResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ParseError' => [
                'definition' => 'ParseError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PingRequest' => [
                'definition' => 'PingRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ProgressNotification' => [
                'definition' => 'ProgressNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ProgressNotificationParams' => [
                'definition' => 'ProgressNotificationParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Prompt' => [
                'definition' => 'Prompt',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PromptArgument' => [
                'definition' => 'PromptArgument',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PromptListChangedNotification' => [
                'definition' => 'PromptListChangedNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PromptMessage' => [
                'definition' => 'PromptMessage',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\PromptReference' => [
                'definition' => 'PromptReference',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ReadResourceRequest' => [
                'definition' => 'ReadResourceRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ReadResourceRequestParams' => [
                'definition' => 'ReadResourceRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ReadResourceResult' => [
                'definition' => 'ReadResourceResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ReadResourceResultResponse' => [
                'definition' => 'ReadResourceResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\RelatedTaskMetadata' => [
                'definition' => 'RelatedTaskMetadata',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Request' => [
                'definition' => 'Request',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\RequestMetaObject' => [
                'definition' => 'RequestMetaObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\RequestParams' => [
                'definition' => 'RequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Resource' => [
                'definition' => 'Resource',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceContents' => [
                'definition' => 'ResourceContents',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceLink' => [
                'definition' => 'ResourceLink',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceListChangedNotification' => [
                'definition' => 'ResourceListChangedNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceRequestParams' => [
                'definition' => 'ResourceRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceTemplate' => [
                'definition' => 'ResourceTemplate',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceTemplateReference' => [
                'definition' => 'ResourceTemplateReference',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceUpdatedNotification' => [
                'definition' => 'ResourceUpdatedNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResourceUpdatedNotificationParams' => [
                'definition' => 'ResourceUpdatedNotificationParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Result' => [
                'definition' => 'Result',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ResultMetaObject' => [
                'definition' => 'ResultMetaObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Root' => [
                'definition' => 'Root',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\RootsListChangedNotification' => [
                'definition' => 'RootsListChangedNotification',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SamplingMessage' => [
                'definition' => 'SamplingMessage',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ServerCapabilities' => [
                'definition' => 'ServerCapabilities',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SetLevelRequest' => [
                'definition' => 'SetLevelRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SetLevelRequestParams' => [
                'definition' => 'SetLevelRequestParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\StringSchema' => [
                'definition' => 'StringSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscribeRequest' => [
                'definition' => 'SubscribeRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscribeRequestParams' => [
                'definition' => 'SubscribeRequestParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionFilter' => [
                'definition' => 'SubscriptionFilter',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsAcknowledgedNotification' => [
                'definition' => 'SubscriptionsAcknowledgedNotification',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsAcknowledgedNotificationParams' => [
                'definition' => 'SubscriptionsAcknowledgedNotificationParams',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsListenRequest' => [
                'definition' => 'SubscriptionsListenRequest',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsListenRequestParams' => [
                'definition' => 'SubscriptionsListenRequestParams',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsListenResult' => [
                'definition' => 'SubscriptionsListenResult',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsListenResultMetaObject' => [
                'definition' => 'SubscriptionsListenResultMetaObject',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\SubscriptionsListenResultResponse' => [
                'definition' => 'SubscriptionsListenResultResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Task' => [
                'definition' => 'Task',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TaskAugmentedRequestParams' => [
                'definition' => 'TaskAugmentedRequestParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TaskMetadata' => [
                'definition' => 'TaskMetadata',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TaskStatusNotification' => [
                'definition' => 'TaskStatusNotification',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TaskStatusNotificationParams' => [
                'definition' => 'TaskStatusNotificationParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TextContent' => [
                'definition' => 'TextContent',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TextResourceContents' => [
                'definition' => 'TextResourceContents',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TitledMultiSelectEnumSchema' => [
                'definition' => 'TitledMultiSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\TitledSingleSelectEnumSchema' => [
                'definition' => 'TitledSingleSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\Tool' => [
                'definition' => 'Tool',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolAnnotations' => [
                'definition' => 'ToolAnnotations',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolChoice' => [
                'definition' => 'ToolChoice',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolExecution' => [
                'definition' => 'ToolExecution',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolListChangedNotification' => [
                'definition' => 'ToolListChangedNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolResultContent' => [
                'definition' => 'ToolResultContent',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\ToolUseContent' => [
                'definition' => 'ToolUseContent',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\UnsubscribeRequest' => [
                'definition' => 'UnsubscribeRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\UnsubscribeRequestParams' => [
                'definition' => 'UnsubscribeRequestParams',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\UnsupportedProtocolVersionError' => [
                'definition' => 'UnsupportedProtocolVersionError',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\UntitledMultiSelectEnumSchema' => [
                'definition' => 'UntitledMultiSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\UntitledSingleSelectEnumSchema' => [
                'definition' => 'UntitledSingleSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Record\\URLElicitationRequiredError' => [
                'definition' => 'URLElicitationRequiredError',
                'versions' => [
                    '2025-11-25',
                ],
            ],
        ];
    }

    /**
     * @return array<class-string, array{definition: string, versions: array<int, string>}>
     */
    public static function contracts(): array
    {
        return [
            'Pressylo\\Library\\McpSchema\\Contract\\ClientNotification' => [
                'definition' => 'ClientNotification',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ClientRequest' => [
                'definition' => 'ClientRequest',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ClientResult' => [
                'definition' => 'ClientResult',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ContentBlock' => [
                'definition' => 'ContentBlock',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ElicitRequestParams' => [
                'definition' => 'ElicitRequestParams',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\EnumSchema' => [
                'definition' => 'EnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\InputRequest' => [
                'definition' => 'InputRequest',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\InputResponse' => [
                'definition' => 'InputResponse',
                'versions' => [
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\JSONRPCMessage' => [
                'definition' => 'JSONRPCMessage',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\JSONRPCResponse' => [
                'definition' => 'JSONRPCResponse',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\MultiSelectEnumSchema' => [
                'definition' => 'MultiSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\PrimitiveSchemaDefinition' => [
                'definition' => 'PrimitiveSchemaDefinition',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\SamplingMessageContentBlock' => [
                'definition' => 'SamplingMessageContentBlock',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ServerNotification' => [
                'definition' => 'ServerNotification',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ServerRequest' => [
                'definition' => 'ServerRequest',
                'versions' => [
                    '2025-11-25',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\ServerResult' => [
                'definition' => 'ServerResult',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
            'Pressylo\\Library\\McpSchema\\Contract\\SingleSelectEnumSchema' => [
                'definition' => 'SingleSelectEnumSchema',
                'versions' => [
                    '2025-11-25',
                    '2026-07-28',
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function schemaKeywords(): array
    {
        return [
            '$ref',
            'additionalProperties',
            'allOf',
            'anyOf',
            'const',
            'description',
            'enum',
            'format',
            'items',
            'maxItems',
            'maximum',
            'minimum',
            'properties',
            'required',
            'type',
        ];
    }
}
