{{-- «استيراد» beside «تصدير» (Leen, 30-12-2026), on the five lists that SET-08 can import: it opens SET-08 with the
     list's kind chosen. Shown only to the roles that may open SET-08. --}}
@props(['kind'])
@if (in_array(auth()->user()?->role?->value, App\Support\Navigation::rolesFor('SET-08'), true))
    <a href="{{ route(App\Support\Navigation::routeName('SET-08'), ['type' => $kind]) }}" {{ $attributes->class(['btn', 'o']) }} data-import-list><x-icon name="up" /> استيراد</a>
@endif
