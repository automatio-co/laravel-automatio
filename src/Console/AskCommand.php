<?php

namespace Automatio\Laravel\Console;

use Automatio\AutomatioException;
use Automatio\Laravel\Automatio;
use Illuminate\Console\Command;

class AskCommand extends Command
{
    protected $signature = 'automatio:ask {goal : What the agent should do} {--wait=600 : How many seconds to wait at most}';

    protected $description = 'Hand a task to the Automatio agent and print its answer';

    public function handle(Automatio $automatio): int
    {
        try {
            $task = $automatio->run((string) $this->argument('goal'), (int) $this->option('wait'));
        } catch (AutomatioException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }
        if ($task->isCompleted()) {
            $this->line((string) $task->result);

            return self::SUCCESS;
        }
        $this->components->warn($task->question() ?? "The task {$task->id} has the status {$task->status}.");

        return self::FAILURE;
    }
}
