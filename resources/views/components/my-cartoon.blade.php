@props(['pose'])

{{-- The person's own cartoon. It stands on whatever comes below it and leads to the avatar maker. --}}
<a href="{{ route('avatar.edit') }}" wire:navigate {{ $attributes->class('relative flex shrink-0 flex-col items-center gap-1 rounded-lg focus-visible:outline-2 focus-visible:outline-accent') }} aria-label="{{ __('My avatar') }}" data-test="my-cartoon">
    @unless (auth()->user()->cartoon)
        <span class="rounded-full bg-accent/10 px-2 py-0.5 text-xs font-medium text-accent-content">{{ __('Make it you') }}</span>
    @endunless
    <img src="{{ auth()->user()->cartoonUrl($pose) }}" alt="" width="240" height="440" class="cartoon-enter h-36 w-auto sm:h-40">
    <span class="cartoon-hi pointer-events-none absolute end-full {{ auth()->user()->cartoon ? '-top-6' : '-top-10' }} -me-6 rounded-2xl rounded-ee-none bg-zinc-900 px-3 py-1.5 text-sm font-medium whitespace-nowrap text-white shadow-lg dark:bg-white dark:text-zinc-900" data-test="hi">{{ __('Hi, :name!', ['name' => Str::of(auth()->user()->name)->trim()->before(' ')->limit(14)]) }}</span>
</a>
