<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Message;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\NewPortalMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_manager_sends_to_selected_employees_who_see_it_in_their_inbox(): void
    {
        $manager = User::factory()->manager()->create();
        [$a, $b, $c] = User::factory()->count(3)->create()->all();

        $this->actingAs($manager)->post(route('manager.outbox.store'), [
            'audience' => 'selected', 'recipients' => [$a->id, $b->id],
            'subject' => 'Rooster kerst', 'body' => 'Check je rooster voor de kerstdagen.', 'important' => 1, 'notify' => 1,
        ])->assertRedirect();

        $message = Message::sole();
        $this->assertSame($manager->id, $message->sender_id);
        $this->assertStringNotContainsString('kerstdagen', (string) $message->getRawOriginal('body'), 'Inhoud moet versleuteld zijn');
        Notification::assertSentTo([$a, $b], NewPortalMessage::class);
        Notification::assertNotSentTo($c, NewPortalMessage::class);

        $this->actingAs($a)->get(route('inbox.index'))->assertOk()->assertSee('Rooster kerst');
        $this->assertSame(1, $a->unreadMessageCount());
        $this->actingAs($a)->get(route('inbox.show', $message))->assertOk()->assertSee('kerstdagen');
        $this->assertSame(0, $a->fresh()->unreadMessageCount());

        // Niet-ontvanger: 404 (geen IDOR).
        $this->actingAs($c)->get(route('inbox.show', $message))->assertNotFound();
        $this->actingAs($c)->get(route('inbox.index'))->assertDontSee('Rooster kerst');
    }

    public function test_audience_all_and_by_location(): void
    {
        $manager = User::factory()->manager()->create();
        $employees = User::factory()->count(3)->create();
        User::factory()->inactive()->create();
        $location = Location::factory()->create();
        Shift::factory()->create(['user_id' => $employees[0]->id, 'location_id' => $location->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(8)]);

        $this->actingAs($manager)->post(route('manager.outbox.store'), ['audience' => 'all', 'subject' => 'Iedereen', 'body' => 'Hallo allemaal']);
        $this->assertSame(3, Message::where('subject', 'Iedereen')->sole()->recipients()->count());

        $this->actingAs($manager)->post(route('manager.outbox.store'), ['audience' => 'location', 'location_id' => $location->id, 'subject' => 'Locatie', 'body' => 'Alleen deze locatie']);
        $this->assertSame([$employees[0]->id], Message::where('subject', 'Locatie')->sole()->recipients()->pluck('users.id')->all());
    }

    public function test_employee_can_reply_but_not_compose(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('manager.outbox.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('manager.outbox.store'), ['audience' => 'all', 'subject' => 'x', 'body' => 'y'])->assertForbidden();

        $this->actingAs($manager)->post(route('manager.outbox.store'), ['audience' => 'selected', 'recipients' => [$employee->id], 'subject' => 'Vraag', 'body' => 'Kun je zaterdag?']);
        $message = Message::sole();

        $this->actingAs($employee)->post(route('inbox.reply', $message), ['body' => 'Ja, dat lukt.'])->assertRedirect();

        $reply = Message::where('parent_id', $message->id)->sole();
        $this->assertSame($employee->id, $reply->sender_id);
        $this->assertTrue($reply->isRecipient($manager));
        $this->actingAs($manager)->get(route('manager.outbox.show', $message))->assertOk()->assertSee('Ja, dat lukt.');
    }

    public function test_outsiders_cannot_reply_and_sent_view_is_private(): void
    {
        $manager = User::factory()->manager()->create();
        $otherManager = User::factory()->manager()->create();
        $employee = User::factory()->create();
        $outsider = User::factory()->create();

        $this->actingAs($manager)->post(route('manager.outbox.store'), ['audience' => 'selected', 'recipients' => [$employee->id], 'subject' => 'Privé', 'body' => 'Alleen voor jou']);
        $message = Message::sole();

        $this->actingAs($outsider)->post(route('inbox.reply', $message), ['body' => 'Hack'])->assertNotFound();
        $this->actingAs($otherManager)->get(route('manager.outbox.show', $message))->assertNotFound();
        $this->assertSame(1, Message::count());
    }

    public function test_message_body_is_escaped(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->actingAs($manager)->post(route('manager.outbox.store'), ['audience' => 'selected', 'recipients' => [$employee->id], 'subject' => 'Test', 'body' => '<script>alert(1)</script>']);

        $this->actingAs($employee)->get(route('inbox.show', Message::sole()))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
