<?php

namespace Automatio\Laravel\Jobs;

use Automatio\AutomatioException;
use Automatio\Laravel\Automatio;
use Automatio\Laravel\Events\TaskFinished;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Starts a task, then looks at it every few seconds in a job of its own until it ends.
 */
class FollowTask implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 6;

    public int $timeout = 60;

    /**
     * @param  array<string, mixed>  $context
     * @param  array{conversationId?: string, model?: string}  $options
     */
    public function __construct(
        public readonly string $goal,
        public readonly string $key,
        public readonly array $context = [],
        public readonly array $options = [],
        public readonly ?string $taskId = null,
        public readonly ?int $since = null,
    ) {
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 60, 120, 300];
    }

    public function handle(Automatio $automatio): void
    {
        try {
            // The idempotency key makes a repeated start safe: Automatio answers with the same task.
            $task = $this->taskId === null
                ? $automatio->startTask($this->goal, $this->key, $this->options)
                : $automatio->getTask($this->taskId);
            if ($this->taskId === null && $task->hasEnded()) {
                $task = $automatio->getTask($task->id);
            }
        } catch (AutomatioException $e) {
            // A refusal (a wrong key, no credits) does not get better by trying again.
            if ($e->wasRefused() && $e->getStatus() !== 429) {
                $this->fail($e);

                return;
            }
            throw $e;
        }

        if ($task->hasEnded()) {
            event(new TaskFinished($task, $this->context, $this->key));

            return;
        }
        $since = $this->since ?? time();
        if (time() - $since > config('automatio.give_up_after') * 60) {
            $this->fail(new AutomatioException('The task '.$task->id.' still runs. Your app stopped looking at it.', 408));

            return;
        }
        // A new job for the next look, so that a long task does not use up the tries of this one.
        self::dispatch($this->goal, $this->key, $this->context, $this->options, $task->id, $since)
            ->onConnection($this->connection)
            ->onQueue($this->queue)
            ->delay((int) config('automatio.poll'));
    }
}
