{{-- resources/views/partials/notification-bell.blade.php
     Cloche des notifications (style du template MediGest V2). Affichée dans l'en-tête avec @includeIf (étape A15). --}}
@auth
    @php($unread = auth()->user()->userNotifications()->where('is_read', false)->count())
    <a href="{{ route('notification.index') }}" class="glass relative grid size-11 place-items-center rounded-full"
       aria-label="Notifications ({{ $unread }} non lues)">
        <i data-lucide="bell" class="size-5"></i>
        @if ($unread > 0)
            <span class="absolute -right-1 -top-1 grid size-5 place-items-center rounded-full bg-[#fb923c] text-[10px] font-bold text-white ring-2 ring-white">
                {{ $unread > 9 ? '9+' : $unread }}
            </span>
        @endif
    </a>
@endauth
