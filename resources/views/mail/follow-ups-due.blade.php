<x-mail::message>
# Follow-ups due

@foreach ($contactMessages as $contactMessage)
**{{ $contactMessage->name }}** ({{ $contactMessage->email }}), due {{ $contactMessage->follow_up_on->format('j M Y') }}<br>
{{ \Illuminate\Support\Str::limit($contactMessage->message, 120) }}<br>
[Open in the inbox]({{ route('admin.messages.show', $contactMessage) }})

@endforeach
<x-mail::button :url="route('admin.messages.index', ['sort' => 'follow-up'])">
Open the inbox
</x-mail::button>
</x-mail::message>
