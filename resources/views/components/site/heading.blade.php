{{-- The title of a page (h1) or of a section (h2), between two roses. --}}
@props(['level' => 2])
<h{{ $level }} class="heading">{{ $slot }}</h{{ $level }}>
