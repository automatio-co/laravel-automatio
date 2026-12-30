<?php

namespace Automatio\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string dispatch(string $goal, array $context = [], ?string $key = null, array $options = [])
 * @method static \Automatio\Task run(string $goal, int $maxSeconds = 600)
 * @method static \Automatio\Task startTask(string $goal, string $idempotencyKey, array $options = [])
 * @method static \Automatio\Task getTask(string $id)
 * @method static array search(string $query, array $options = [])
 * @method static array readPage(string $url)
 * @method static array screenshot(string $url, array $options = [])
 * @method static array key()
 * @method static \Automatio\Client client()
 *
 * @see \Automatio\Laravel\Automatio
 */
class Automatio extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Automatio\Laravel\Automatio::class;
    }
}
