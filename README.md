# Automatio for Laravel

Hand research and web tasks to the [Automatio](https://automatio.ai) agent from your queue and get an event with the answer. The agent searches the web, opens pages, reads and compares them, and answers in Markdown with its sources.

```bash
composer require automatio/laravel-automatio
```

Laravel 11, 12 and 13, PHP 8.2 or newer.

## Set up

Make an API key at [automatio.ai/integrations](https://automatio.ai/integrations?tab=api-keys), switch on agent runs for it and give it a credit limit. New accounts start with 1,000 free credits, without a card.

```
AUTOMATIO_API_KEY=aut_...
```

## A task from the queue

```php
use Automatio\Laravel\Facades\Automatio;

Automatio::dispatch(
    "Find three public reviews of {$product->name} and sum up what buyers praise and criticise. Name your sources.",
    ['product_id' => $product->id],
);
```

When the task ends, your listener gets the answer and your own values:

```php
use Automatio\Laravel\Events\TaskFinished;

class SaveReviewSummary
{
    public function handle(TaskFinished $event): void
    {
        if (! $event->task->isCompleted() || ! isset($event->context['product_id'])) {
            return;
        }
        Product::find($event->context['product_id'])?->update([
            'review_summary' => $event->task->result,   // Markdown
            'review_html' => $event->html(),            // escaped, safe to show
        ]);
    }
}
```

A task takes from ten seconds to many minutes. No worker waits for it: a short job looks at the task, and a new one is queued for the next look (every 15 seconds, for at most two hours; see `config/automatio.php`). You need a running queue worker.

Pass your own idempotency key as the third argument, for example `"reviews-{$product->id}-2026-12"`, and the same work is never started twice. A refusal, such as a wrong key or an account without credits, fails the job at once with a message that says what to do.

## Search, read, screenshot

```php
$results = Automatio::search('open source heat pump controllers', ['country' => 'de']);
$page = Automatio::readPage('https://example.com');            // title and Markdown
$shot = Automatio::screenshot('https://example.com', ['fullPage' => true]);
```

All methods of the [PHP client](https://github.com/automatio-co/automatio-php) are there, also by injection of `Automatio\Client`.

## On the command line

```bash
php artisan automatio:ask "Which PHP versions still get security fixes? Name the source."
```

## In your tests

Requests go through Laravel's HTTP client, so `Http::fake()` works:

```php
Http::fake([
    'automatio.ai/api/v1/agent' => Http::response(['jobId' => 'job-1', 'status' => 'completed']),
    'automatio.ai/api/v1/agent/job-1' => Http::response(['status' => 'completed', 'result' => 'The answer.']),
]);
```

Publish the configuration with `php artisan vendor:publish --tag=automatio-config`.

An AI writes the answers, so check what you publish. Calls spend credits of the key's owner; prices are in the [API documentation](https://automatio.ai/api-docs). Questions: support@automatio.ai.
