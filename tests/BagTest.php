<?php

/** @noinspection JsonEncodingApiUsageInspection */

namespace Tests;

use Laragear\Alerts\Bag;
use Laragear\Alerts\Facades\Alert;
use Tests\Fixtures\TestAlert;

class BagTest extends TestCase
{
    protected Bag $bag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bag = $this->app[Bag::class];
    }

    public function test_bag_starts_without_persisted_keys(): void
    {
        static::assertSame([], $this->bag->getPersisted());
    }

    public function test_fake_bag_starts_without_persisted_keys_even_with_tags_config(): void
    {
        $this->app['config']->set('alerts.tags', ['foo']);

        static::assertSame([], Alert::fake()->getPersisted());
    }

    public function test_adds_new_alert_to_bag(): void
    {
        $alert = TestAlert::push();

        static::assertSame($alert, $this->bag->collect()[0]);
    }

    public function test_abandons_persisted_alert(): void
    {
        TestAlert::push()->persistAs('foo');

        static::assertCount(1, $this->bag->collect());

        static::assertFalse($this->bag->abandon('bar'));
        static::assertTrue($this->bag->abandon('foo'));
        static::assertFalse($this->bag->abandon('foo'));

        static::assertEmpty($this->bag->collect());
    }

    public function test_flushes_all_alerts(): void
    {
        TestAlert::push()->persistAs('foo');
        TestAlert::push();

        static::assertCount(2, $this->bag->collect());

        $this->bag->flush();

        static::assertEmpty($this->bag->collect());
    }

    public function test_check_has_persistent(): void
    {
        TestAlert::push()->persistAs('foo');
        TestAlert::push();

        static::assertTrue($this->bag->hasPersistent('foo'));
        static::assertFalse($this->bag->hasPersistent('bar'));
    }

    public function test_flush_forgets_persisted_keys(): void
    {
        TestAlert::push()->persistAs('foo');

        $this->bag->flush();

        $other = TestAlert::push();

        static::assertFalse($this->bag->hasPersistent('foo'));
        static::assertSame([], $this->bag->getPersisted());
        static::assertFalse($this->bag->abandon('foo'));
        static::assertSame($other, $this->bag->collect()[0]);
    }

    public function test_persisting_with_same_key_twice_keeps_alert(): void
    {
        TestAlert::push()->persistAs('foo')->persistAs('foo');

        static::assertCount(1, $this->bag->collect());
        static::assertTrue($this->bag->hasPersistent('foo'));
    }

    public function test_persisting_with_new_key_forgets_old_key(): void
    {
        $alert = TestAlert::push()->persistAs('foo')->persistAs('bar');

        static::assertFalse($this->bag->hasPersistent('foo'));
        static::assertFalse($this->bag->abandon('foo'));
        static::assertSame($alert, $this->bag->collect()[0]);
        static::assertTrue($this->bag->hasPersistent('bar'));
    }

    public function test_persists_with_falsy_key(): void
    {
        $bag = new Bag();

        $bag->add(unserialize(serialize(TestAlert::make()->persistAs('0'))));

        static::assertTrue($bag->hasPersistent('0'));
    }

    public function test_persists_alert_before_adding_it_to_bag(): void
    {
        $alert = TestAlert::make()->persistAs('foo');

        static::assertNull($alert->getAlertBag());
        static::assertFalse($this->bag->hasPersistent('foo'));

        $alert->pushToBag();

        static::assertTrue($this->bag->hasPersistent('foo'));
        static::assertSame($alert, $this->bag->collect()[0]);

        $alert->abandon('foo');
    }

    public function test_abandons_alert_before_adding_it_to_bag(): void
    {
        $alert = TestAlert::make()->persistAs('foo')->abandon('foo')->pushToBag();

        static::assertFalse($this->bag->hasPersistent('foo'));
        static::assertNull($alert->getPersistenceKey());
    }
}
