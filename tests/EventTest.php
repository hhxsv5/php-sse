<?php

use Hhxsv5\SSE\Event;
use Hhxsv5\SSE\StopSSEException;
use PHPUnit\Framework\TestCase;

class EventTest extends TestCase
{
    public function testFormatsAllFieldsInOrder()
    {
        $event = new Event(function () {
            return ['id' => '42', 'event' => 'ping', 'data' => 'hello', 'comment' => 'keep alive'];
        }, 'news', 1000);

        $this->assertSame($event, $event->fill());
        $this->assertSame(": keep alive\nid: 42\nretry: 1000\nevent: ping\ndata: hello\n\n", (string) $event);
    }

    public function testScalarDataGetsAnIdAndDefaultEvent()
    {
        $event = new Event(function () { return 'hello'; }, 'news');
        $event->fill();
        $this->assertSame(1, preg_match('/^id: [a-z0-9]+\nretry: 5000\nevent: news\ndata: hello\n\n$/', (string) $event));
    }

    public function testFalseClearsPreviousValuesAndRestoresInitialEvent()
    {
        $results = [
            ['id' => 'old', 'event' => 'temporary', 'data' => 'message', 'comment' => 'old'],
            false,
            ['id' => 'new', 'data' => 'next'],
        ];
        $event = new Event(function () use (&$results) { return array_shift($results); }, 'news', 0);
        $event->fill();
        $event->fill();
        $this->assertSame(": no data\nevent: news\n\n", (string) $event);
        $event->fill();
        $this->assertSame("id: new\nevent: news\ndata: next\n\n", (string) $event);
    }

    public function testEmptyFieldsAreOmittedButZeroDataIsIncluded()
    {
        $event = new Event(function () { return ['id' => '', 'data' => 0]; }, '', -1);
        $event->fill();
        $this->assertSame("data: 0\n\n", (string) $event);
    }

    public function testStopExceptionPropagates()
    {
        $event = new Event(function () { throw new StopSSEException('stop'); });
        $this->expectException(StopSSEException::class);
        $event->fill();
    }

    public function testMultilineDataAndCommentsAreEncodedAsSeparateFields()
    {
        $event = new Event(function () {
            return ['id' => '1', 'data' => "first\r\nsecond\rthird\n", 'comment' => "one\ntwo\rthree"];
        }, '', 0);
        $event->fill();
        $this->assertSame(": one\n: two\n: three\nid: 1\ndata: first\ndata: second\ndata: third\ndata: \n\n", (string) $event);
    }

    public function testIdAndEventCannotInjectFields()
    {
        $event = new Event(function () {
            return ['id' => "one\r\nid: injected\0", 'event' => "news\ndata: injected", 'data' => 'safe'];
        }, '', 0);
        $event->fill();
        $this->assertSame("id: oneid: injected\nevent: newsdata: injected\ndata: safe\n\n", (string) $event);
    }

}
