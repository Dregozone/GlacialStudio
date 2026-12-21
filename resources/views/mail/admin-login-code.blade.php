<x-mail::message>
# Your sign-in code

Enter this code to finish signing in to the Glacial Studio admin:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

It works once and expires in {{ $minutes }} minutes.

If you didn't just sign in, someone has your admin password: change it with `php artisan admin:password {{ $admin->email }}`.
</x-mail::message>
