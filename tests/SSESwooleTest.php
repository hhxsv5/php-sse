<?php

use Hhxsv5\SSE\Event;
use Hhxsv5\SSE\SSESwoole;
use Hhxsv5\SSE\StopSSEException;
use PHPUnit\Framework\TestCase;
use Swoole\Http\Request;
use Swoole\Http\Response;

class SSESwooleTest extends TestCase
{
    public function testEndsResponseWhenWriteFails()
    {
        $event = new Event(function () { return ['id' => '1', 'data' => 'hello']; }, '', 0);
        $request = $this->getMockBuilder(Request::class)->disableOriginalConstructor()->getMock();
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()->getMock();
        $response->expects($this->once())->method('write')->with($this->callback(function ($value) {
            return (string) $value === "id: 1\ndata: hello\n\n";
        }))->willReturn(false);
        $response->expects($this->once())->method('end');
        (new SSESwoole($event, $request, $response))->start(0);
    }

    public function testEndsResponseWhenCallbackStops()
    {
        $event = new Event(function () { throw new StopSSEException(); });
        $request = $this->getMockBuilder(Request::class)->disableOriginalConstructor()->getMock();
        $response = $this->getMockBuilder(Response::class)->disableOriginalConstructor()->getMock();
        $response->expects($this->never())->method('write');
        $response->expects($this->once())->method('end');
        (new SSESwoole($event, $request, $response))->start(0);
    }
}
