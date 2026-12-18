<?php

use App\Enums\BudgetBand;
use App\Enums\ProjectType;
use App\Mail\FollowUpsDue;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-17 10:00:00', 'Europe/London'));
});

function inboxAdmin(): User
{
    return User::factory()->create(['is_admin' => true]);
}

/**
 * Create a message quietly, so no notification emails are queued up.
 *
 * @param  array<string, mixed>  $attributes
 */
function leadMessage(array $attributes = []): ContactMessage
{
    return ContactMessage::withoutEvents(fn () => ContactMessage::factory()->create($attributes));
}

dataset('inbox pages', [
    'inbox' => fn () => route('admin.messages.index'),
    'message' => fn () => route('admin.messages.show', leadMessage()),
]);

it('sends guests to the sign in page', function (string $url) {
    $this->get($url)->assertRedirect(route('admin.login'));
})->with('inbox pages');

it('forbids signed-in users who are not admins', function (string $url) {
    $this->actingAs(User::factory()->create(['is_admin' => false]))->get($url)->assertForbidden();
})->with('inbox pages');

it('shows admins the inbox and message pages without secrets in the URL or referrers', function (string $url) {
    expect($url)->not->toContain('token');

    $this->actingAs(inboxAdmin())->get($url)
        ->assertSuccessful()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<meta name="referrer" content="no-referrer">', false);
})->with('inbox pages');

it('lists messages newest first, 20 to a page', function () {
    foreach (range(1, 21) as $number) {
        leadMessage(['name' => "Sender {$number}", 'created_at' => now()->subDays(30 - $number)]);
    }

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.messages')
        ->assertSeeInOrder(['Sender 21', 'Sender 20'])
        ->assertDontSee('>Sender 1</a>', false)
        ->assertSee('Page 1 of 2')
        ->call('nextPage')
        ->assertSee('>Sender 1</a>', false)
        ->assertDontSee('Sender 21');
});

it('filters by status, project type and budget', function () {
    leadMessage(['name' => 'Actioned Website', 'status' => 'actioned', 'project_type' => ProjectType::Website, 'budget' => BudgetBand::UnderOneThousand]);
    leadMessage(['name' => 'New Shop', 'status' => 'new', 'project_type' => ProjectType::OnlineShop, 'budget' => BudgetBand::OverTenThousand]);
    leadMessage(['name' => 'New Website', 'status' => 'new', 'project_type' => ProjectType::Website, 'budget' => BudgetBand::OverTenThousand]);

    $component = Livewire::actingAs(inboxAdmin())->test('pages::admin.messages');

    $component->set('status', 'actioned')
        ->assertSee('Actioned Website')->assertDontSee('New Shop')->assertDontSee('New Website');

    $component->set('status', '')->set('projectType', 'website')
        ->assertSee('Actioned Website')->assertSee('New Website')->assertDontSee('New Shop');

    $component->set('budget', '10k-plus')
        ->assertSee('New Website')->assertDontSee('Actioned Website')->assertDontSee('New Shop');

    $component->call('clearFilters')
        ->assertSee('Actioned Website')->assertSee('New Shop')->assertSee('New Website');
});

it('searches by name, email or message', function () {
    leadMessage(['name' => 'Priya Patel', 'email' => 'priya@example.com', 'message' => 'A booking system']);
    leadMessage(['name' => 'Tom Jones', 'email' => 'tom@bakery.example', 'message' => 'A website for my bakery']);

    $component = Livewire::actingAs(inboxAdmin())->test('pages::admin.messages');

    $component->set('search', 'priya')->assertSee('Priya Patel')->assertDontSee('Tom Jones');
    $component->set('search', 'bakery.example')->assertSee('Tom Jones')->assertDontSee('Priya Patel');
    $component->set('search', 'booking')->assertSee('Priya Patel')->assertDontSee('Tom Jones');
    $component->set('search', 'nobody')->assertSee('No messages match these filters.');
});

it('keeps the filters in the URL', function () {
    $this->actingAs(inboxAdmin())
        ->get(route('admin.messages.index', ['status' => 'ignored', 'q' => 'shop']))
        ->assertSuccessful()
        ->assertSee('Clear filters');
});

it('sorts by follow-up date, soonest first, with undated messages last', function () {
    leadMessage(['name' => 'No Date', 'created_at' => now()]);
    leadMessage(['name' => 'Later', 'follow_up_on' => '2026-12-30', 'created_at' => now()->subDays(3)]);
    leadMessage(['name' => 'Sooner', 'follow_up_on' => '2026-12-20', 'created_at' => now()->subDays(2)]);

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.messages')
        ->assertSeeInOrder(['No Date', 'Sooner', 'Later'])
        ->set('sort', 'follow-up')
        ->assertSeeInOrder(['Sooner', 'Later', 'No Date']);
});

it('flags messages whose follow-up is due', function () {
    $due = leadMessage(['follow_up_on' => '2026-12-17']);
    $overdue = leadMessage(['follow_up_on' => '2026-12-10']);
    $future = leadMessage(['follow_up_on' => '2026-12-18']);
    $repliedSince = leadMessage(['follow_up_on' => '2026-12-10', 'replied_at' => now()->subDay()]);
    $repliedBefore = leadMessage(['follow_up_on' => '2026-12-10', 'replied_at' => now()->subDays(10)]);
    $ignored = leadMessage(['follow_up_on' => '2026-12-10', 'status' => 'ignored']);

    expect(ContactMessage::query()->followUpDue()->pluck('id')->sort()->values()->all())
        ->toBe([$due->id, $overdue->id, $repliedBefore->id]);

    foreach ([$due, $overdue, $repliedBefore] as $message) {
        expect($message->isFollowUpDue())->toBeTrue();
    }

    foreach ([$future, $repliedSince, $ignored] as $message) {
        expect($message->isFollowUpDue())->toBeFalse();
    }

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.messages')
        ->assertSee('3 follow-ups due')
        ->assertSee('Follow up due');
});

it('shows the full message with a reply link', function () {
    $message = leadMessage(['name' => 'Priya', 'email' => 'priya@example.com', 'message' => "Line one\nLine two", 'budget' => BudgetBand::OverTenThousand]);

    $this->actingAs(inboxAdmin())->get(route('admin.messages.show', $message))
        ->assertSuccessful()
        ->assertSee("Line one\nLine two")
        ->assertSee('£10k+')
        ->assertSee('href="mailto:priya@example.com?subject=Re%3A%20your%20enquiry%20to%20Glacial%20Studio"', false);
});

it('saves the status, notes and follow-up date', function () {
    $message = leadMessage();

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.message', ['contactMessage' => $message])
        ->set('status', 'actioned')
        ->set('notes', 'Sent a quote for £2,400.')
        ->set('followUpOn', '2026-12-24')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Saved.');

    $message->refresh();

    expect($message->status)->toBe('actioned')
        ->and($message->notes)->toBe('Sent a quote for £2,400.')
        ->and($message->follow_up_on->toDateString())->toBe('2026-12-24');

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.message', ['contactMessage' => $message])
        ->assertSet('followUpOn', '2026-12-24')
        ->set('followUpOn', '')
        ->set('notes', '')
        ->call('save');

    expect($message->fresh())->follow_up_on->toBeNull()->notes->toBeNull();
});

it('validates the status and follow-up date', function () {
    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.message', ['contactMessage' => leadMessage()])
        ->set('status', 'archived')
        ->set('followUpOn', 'next week')
        ->call('save')
        ->assertHasErrors(['status', 'followUpOn']);
});

it('marks a message replied and can undo it', function () {
    $message = leadMessage(['follow_up_on' => '2026-12-17']);

    expect($message->isFollowUpDue())->toBeTrue();

    $component = Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.message', ['contactMessage' => $message])
        ->call('markReplied')
        ->assertSee('Marked as replied.');

    expect($message->fresh()->replied_at->equalTo(now()))->toBeTrue()
        ->and($message->fresh()->isFollowUpDue())->toBeFalse();

    $component->call('clearReplied');

    expect($message->fresh()->replied_at)->toBeNull();
});

it('deletes a message and goes back to the inbox', function () {
    $message = leadMessage();

    Livewire::actingAs(inboxAdmin())
        ->test('pages::admin.message', ['contactMessage' => $message])
        ->call('delete')
        ->assertRedirect(route('admin.messages.index'));

    $this->assertModelMissing($message);
});

it('does not prune messages with a follow-up still to come', function () {
    config(['legal.contact_message_retention_months' => 24]);

    $stale = leadMessage();
    $staleWithFutureFollowUp = leadMessage(['follow_up_on' => '2027-01-10']);
    $staleWithFollowUpToday = leadMessage(['follow_up_on' => '2026-12-17']);
    $staleWithPastFollowUp = leadMessage(['follow_up_on' => '2025-01-10']);

    foreach ([$stale, $staleWithFutureFollowUp, $staleWithFollowUpToday, $staleWithPastFollowUp] as $message) {
        $message->forceFill(['updated_at' => now()->subMonths(25)])->saveQuietly();
    }

    $this->artisan('contact-messages:prune')->assertSuccessful();

    expect(ContactMessage::query()->pluck('id')->sort()->values()->all())
        ->toBe([$staleWithFutureFollowUp->id, $staleWithFollowUpToday->id]);
});

it('emails the admin the follow-ups due today', function () {
    config(['services.admin_notify.email' => 'owner@example.com']);
    leadMessage(['name' => 'Due Lead', 'follow_up_on' => '2026-12-17']);
    leadMessage(['name' => 'Future Lead', 'follow_up_on' => '2026-12-20']);

    $this->artisan('contact-messages:follow-ups')->assertSuccessful();

    Mail::assertSent(FollowUpsDue::class, function (FollowUpsDue $mail): bool {
        $html = $mail->render();

        expect($mail->envelope()->subject)->toBe('1 enquiry to follow up today')
            ->and($html)->toContain('Due Lead')
            ->and($html)->not->toContain('Future Lead');

        return $mail->hasTo('owner@example.com');
    });
});

it('sends no follow-up email when none are due or no admin email is set', function () {
    config(['services.admin_notify.email' => 'owner@example.com']);
    leadMessage(['follow_up_on' => '2026-12-20']);

    $this->artisan('contact-messages:follow-ups')->assertSuccessful();

    config(['services.admin_notify.email' => null]);
    leadMessage(['follow_up_on' => '2026-12-17']);

    $this->artisan('contact-messages:follow-ups')->assertSuccessful();

    Mail::assertNothingSent();
});

it('schedules the follow-up reminder daily', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('contact-messages:follow-ups')
        ->assertSuccessful();
});
