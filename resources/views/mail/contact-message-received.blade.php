<x-mail::message>
# Thanks, {{ $contactMessage->name }}

Your message has arrived safely. I'll reply {{ $replyTime }}.

{{ $availabilityLine }}

**Here's what you sent:**

<x-mail::panel>
{{ \Illuminate\Support\Str::limit($contactMessage->message, 500) }}
</x-mail::panel>

@foreach ($details as $label => $answer)
**{{ $label }}:** {{ $answer }}<br>
@endforeach

If you didn't send this message, you can ignore this email.

Anders<br>
Glacial Studio
</x-mail::message>
