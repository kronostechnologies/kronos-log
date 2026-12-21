<?php

namespace Kronos\Log\Factory;

use Psr\Log\LoggerInterface;
use Sentry;
use Sentry\ClientInterface;
use Sentry\Dsn;
use Sentry\HttpClient\HttpClientInterface;
use Sentry\Integration\IntegrationInterface;
use Sentry\SentrySdk;
use Sentry\Transport\TransportInterface;

class SentryFactory
{
    /** Closest to the sentry/sentry 4 behavior with send_default_pii = false. */
    private const array RESTRICTIVE_DATA_COLLECTION = [
        'user_info' => false,
        'cookies' => ['mode' => 'off'],
        'http_bodies' => ['incomingRequest'],
        'gen_ai' => ['inputs' => false, 'outputs' => false],
        'database_query_data' => false,
        'queues' => false,
    ];

    /**
     * @param array{
     *     attach_stacktrace?: bool,
     *     before_breadcrumb?: callable,
     *     before_send?: callable,
     *     before_send_check_in?: callable,
     *     before_send_log?: callable,
     *     before_send_metric?: callable,
     *     before_send_transaction?: callable,
     *     capture_silenced_errors?: bool,
     *     data_collection?: array<string, mixed>|\Sentry\DataCollection\DataCollectionOptions,
     *     default_integrations?: bool,
     *     dsn?: string|bool|Dsn|null,
     *     environment?: string|null,
     *     error_types?: int|null,
     *     http_client?: HttpClientInterface|null,
     *     http_compression?: bool,
     *     http_connect_timeout?: int|float,
     *     http_proxy?: string|null,
     *     http_proxy_authentication?: string|null,
     *     http_ssl_verify_peer?: bool,
     *     http_timeout?: int|float,
     *     http_enable_curl_share_handle?: bool,
     *     ignore_exceptions?: array<string>,
     *     ignore_transactions?: array<string>,
     *     in_app_exclude?: array<string>,
     *     in_app_include?: array<string>,
     *     integrations?: IntegrationInterface[]|callable(IntegrationInterface[]): IntegrationInterface[],
     *     logger?: LoggerInterface|null,
     *     max_breadcrumbs?: int,
     *     max_request_body_size?: "never"|"small"|"medium"|"always",
     *     max_value_length?: int|null,
     *     org_id?: int|null,
     *     prefixes?: array<string>,
     *     profiles_sample_rate?: int|float|null,
     *     release?: string|null,
     *     sample_rate?: float|int,
     *     server_name?: string,
     *     spotlight?: bool|string|null,
     *     strict_trace_continuation?: bool,
     *     tags?: array<string, string>,
     *     trace_propagation_targets?: array<string>|null,
     *     trace_ignore_status_codes?: array<int|array{int, int}>,
     *     traces_sample_rate?: float|int|null,
     *     traces_sampler?: callable|null,
     *     transport?: TransportInterface|null,
     * } $options The client options
     */
    public function createClient(
        string $key,
        string $projectId,
        array $options = []
    ): ClientInterface {
        $options['dsn'] = 'https://' . $key . '@sentry.io/' . $projectId;
        // send_default_pii was removed in sentry/sentry 5 and is ignored; data_collection replaces it.
        $options = array_diff_key($options, ['send_default_pii' => true]);
        $options['data_collection'] ??= self::RESTRICTIVE_DATA_COLLECTION;
        /** @psalm-suppress ArgumentTypeCoercion data_collection is validated by the SDK */
        Sentry\init($options);
        return SentrySdk::getClient();
    }
}
