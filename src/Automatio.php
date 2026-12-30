<?php

namespace Automatio\Laravel;

use Automatio\Client;
use Automatio\Laravel\Jobs\FollowTask;
use Automatio\Task;
use Illuminate\Contracts\Config\Repository;

/**
 * Every method of the PHP client, and dispatch() for work that takes minutes.
 *
 * @mixin Client
 */
class Automatio
{
    public function __construct(private readonly Client $client, private readonly Repository $config)
    {
    }

    /**
     * Hands a goal to the agent from the queue. When the task ends, the event TaskFinished is fired with
     * the answer and your $context. No worker waits for the task: the job looks, and comes back later.
     *
     * @param  array<string, mixed>  $context  Your own small values, for example ['post_id' => 7].
     * @param  array{conversationId?: string, model?: string}  $options
     * @return string The idempotency key. The same key never starts a second task.
     */
    public function dispatch(string $goal, array $context = [], ?string $key = null, array $options = []): string
    {
        $key ??= Client::newIdempotencyKey();
        FollowTask::dispatch($goal, $key, $context, $options)
            ->onConnection($this->config->get('automatio.connection'))
            ->onQueue($this->config->get('automatio.queue'));

        return $key;
    }

    /** Runs a goal and waits for the answer. For a console command or your own job, not for a web request. */
    public function run(string $goal, int $maxSeconds = 600): Task
    {
        return $this->client->runTask($goal, $maxSeconds);
    }

    public function client(): Client
    {
        return $this->client;
    }

    /** @param array<int, mixed> $arguments */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->client->{$method}(...$arguments);
    }
}
