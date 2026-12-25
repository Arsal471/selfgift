{{-- The signed-in person's picture. It follows a change made on the profile page. --}}
<img src="{{ auth()->user()->avatarUrl() }}" alt="" x-data x-on:avatar-changed.window="$el.src = $event.detail.url" {{ $attributes->class('shrink-0 rounded-full object-cover')->merge(['data-test' => 'user-avatar']) }}>
