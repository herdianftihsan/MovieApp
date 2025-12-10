<x-mail::message>
#Hello!

Your Membership Has Expired

Expired Date : {{ $expiredDate }}

<x-mail::button :url="$renewUrl">
Renew Membership
</x-mail::button>


Thanks,<br>
{{ config('app.name') }}
</x-mail::message>