<?php

namespace Automatio\Laravel\Tests;

use Automatio\Laravel\AutomatioServiceProvider;
use Automatio\Laravel\Events\TaskFinished;
use Automatio\Laravel\Facades\Automatio;
use Automatio\Laravel\Jobs\FollowTask;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Orchestra\Testbench\TestCase;

class AutomatioTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [AutomatioServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('automatio.key', 'test-key');
        $app['config']->set('queue.default', 'sync');
    }

    public function test_a_task_ends_in_an_event_with_the_answer_and_the_context(): void
    {
        Event::fake([TaskFinished::class]);
        Http::fakeSequence('automatio.ai/api/v1/agent*')
            ->push(['jobId' => 'job-1', 'status' => 'running'])
            ->push(['status' => 'running'])
            ->push(['status' => 'completed', 'result' => "# Done\n\n<b>x</b>", 'creditsSpent' => 12]);

        $key = Automatio::dispatch('Compare the prices.', ['post_id' => 7]);

        Event::assertDispatched(TaskFinished::class, fn (TaskFinished $event) => $event->context === ['post_id' => 7]
            && $event->key === $key
            && $event->task->isCompleted()
            && $event->task->id === 'job-1'
            && ! str_contains($event->html(), '<b>'));
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_a_running_task_is_looked_at_later_in_a_new_job(): void
    {
        Http::fake(['automatio.ai/*' => Http::response(['jobId' => 'job-1', 'status' => 'running'])]);
        Queue::fake();

        (new FollowTask('Goal', 'key-1', ['a' => 1]))->handle(app(\Automatio\Laravel\Automatio::class));

        Queue::assertPushed(FollowTask::class, fn (FollowTask $job) => $job->taskId === 'job-1'
            && $job->key === 'key-1' && $job->context === ['a' => 1] && $job->delay === 15);
    }

    public function test_a_refusal_fails_the_job_at_once(): void
    {
        Http::fake(['automatio.ai/*' => Http::response(['error' => 'Insufficient credits'], 402)]);
        Event::fake([TaskFinished::class]);
        $status = null;
        Queue::failing(function (JobFailed $failed) use (&$status) {
            $status = $failed->exception->getStatus();
        });

        Automatio::dispatch('Goal');

        $this->assertSame(402, $status);
        Http::assertSentCount(1);
        Event::assertNotDispatched(TaskFinished::class);
    }

    public function test_search_and_the_command(): void
    {
        Http::fake([
            'automatio.ai/api/v1/tools/web_search' => Http::response(['data' => ['results' => [['title' => 'One', 'url' => 'https://example.com']]]]),
            'automatio.ai/api/v1/agent' => Http::response(['jobId' => 'job-2', 'status' => 'completed']),
            'automatio.ai/api/v1/agent/job-2' => Http::response(['status' => 'completed', 'result' => 'The answer.']),
        ]);

        $this->assertSame('One', Automatio::search('heat pumps')[0]['title']);
        $this->artisan('automatio:ask', ['goal' => 'A question'])->expectsOutput('The answer.')->assertSuccessful();
    }

    public function test_a_lost_connection_is_an_error_of_the_client(): void
    {
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timed out'));
        $this->artisan('automatio:ask', ['goal' => 'A question'])->assertFailed();
    }
}
