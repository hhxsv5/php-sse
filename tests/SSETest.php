<?php

use Hhxsv5\SSE\Event;
use Hhxsv5\SSE\SSE;
use Hhxsv5\SSE\StopSSEException;
use PHPUnit\Framework\TestCase;

class SSETest extends TestCase
{
    public function testStreamsEventsUntilCallbackStops()
    {
        $calls = 0;
        $event = new Event(function () use (&$calls) {
            if (++$calls === 2) {
                throw new StopSSEException();
            }
            return ['id' => '1', 'data' => 'hello'];
        }, '', 0);

        $output = '';
        ob_start(function ($chunk) use (&$output) { $output .= $chunk; return ''; });
        try {
            (new SSE($event))->start(0);
        } finally {
            ob_end_clean();
        }
        $this->assertSame("id: 1\ndata: hello\n\n", $output);
        $this->assertSame(2, $calls);
    }
}
